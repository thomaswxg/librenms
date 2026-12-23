<?php

declare(strict_types=1);

namespace LibreNMS\Tests\Feature\Http;

use App\Jobs\ImportDeviceRowJob;
use App\Models\DeviceImportTask;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use LibreNMS\Tests\DBTestCase;
use Spatie\Permission\Models\Permission;

final class DeviceImportControllerTest extends DBTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('device.create');
    }

    public function testUnauthorizedUserCannotAccessDeviceImport(): void
    {
        $user = User::factory()->create(['enabled' => 1]);

        $this->actingAs($user)
            ->get(route('devices.import.index'))
            ->assertForbidden();
    }

    public function testAdminCanDownloadTemplateAndPreviewCsv(): void
    {
        $admin = User::factory()->admin()->create(['enabled' => 1]);

        $this->actingAs($admin)
            ->get(route('devices.import.template'))
            ->assertOk();

        $csv = "hostname,display,snmp_version,poller_group,force_add\n"
            . "192.168.10.1,Core Switch,default,0,0\n"
            . "invalid host!,Bad Row,ping,0,0\n";
        $file = UploadedFile::fake()->createWithContent('devices.csv', $csv);

        $this->actingAs($admin)
            ->postJson(route('devices.import.preview'), ['file' => $file])
            ->assertOk()
            ->assertJson([
                'filename' => 'devices.csv',
                'total' => 2,
                'valid_count' => 1,
                'invalid_count' => 1,
            ]);
    }

    public function testAdminCanQueueBatchImportAndViewTaskIsolation(): void
    {
        Queue::fake();

        $admin = User::factory()->admin()->create(['enabled' => 1]);
        $otherUser = User::factory()->create(['enabled' => 1]);
        $otherUser->givePermissionTo('device.create');

        $response = $this->actingAs($admin)
            ->postJson(route('devices.import.store'), [
                'filename' => 'batch.csv',
                'rows' => [
                    [
                        'hostname' => '192.168.10.1',
                        'display' => 'Core Switch',
                        'snmp_version' => 'ping',
                        'poller_group' => 0,
                        'force_add' => true,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonStructure(['task_id', 'status', 'total_rows']);

        $taskId = (int) $response->json('task_id');
        Queue::assertPushed(ImportDeviceRowJob::class, 1);

        $this->assertDatabaseHas('device_import_tasks', [
            'id' => $taskId,
            'user_id' => $admin->user_id,
            'total_rows' => 1,
        ]);

        // Another non-admin user cannot view this task
        $this->actingAs($otherUser)
            ->getJson(route('devices.import.show', ['task' => $taskId]))
            ->assertForbidden();

        // Owner can view this task
        $this->actingAs($admin)
            ->getJson(route('devices.import.show', ['task' => $taskId]))
            ->assertOk()
            ->assertJson(['id' => $taskId, 'total_rows' => 1]);
    }
}

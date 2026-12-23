<?php

declare(strict_types=1);

namespace LibreNMS\Tests\Feature\Http;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LibreNMS\Tests\DBTestCase;
use Spatie\Permission\Models\Permission;

final class CockpitControllerTest extends DBTestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('dashboard.view');
    }

    public function testGuestCannotAccessCockpitSummary(): void
    {
        $this->getJson(route('cockpit.summary'))
            ->assertUnauthorized();
    }

    public function testAuthenticatedAdminCanFetchCockpitSummary(): void
    {
        $admin = User::factory()->admin()->create(['enabled' => 1]);
        Device::factory()->create(['status' => 1, 'disabled' => 0, 'ignore' => 0]);

        $this->actingAs($admin)
            ->getJson(route('cockpit.summary'))
            ->assertOk()
            ->assertJsonStructure([
                'generated_at',
                'cache_ttl',
                'kpi' => [
                    'devices' => ['total', 'up', 'down', 'ignored', 'disabled'],
                    'ports' => ['total', 'up', 'down', 'errored', 'disabled'],
                    'alerts' => ['total', 'active', 'acknowledged', 'critical', 'warning'],
                    'availability_24h',
                    'traffic' => ['total_in_bps', 'total_out_bps', 'total_bps', 'active_ports'],
                ],
                'device_status',
                'alert_summary',
                'top_traffic',
                'top_devices',
                'event_timeline',
                'topology_preview' => ['links_count', 'maps', 'links'],
                'port_groups',
            ]);
    }

    public function testCockpitSummaryValidatesPortGroupId(): void
    {
        $admin = User::factory()->admin()->create(['enabled' => 1]);

        $this->actingAs($admin)
            ->getJson(route('cockpit.summary', ['port_group_id' => 'invalid']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('port_group_id');
    }
}

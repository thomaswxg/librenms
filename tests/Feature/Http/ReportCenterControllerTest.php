<?php

declare(strict_types=1);

namespace LibreNMS\Tests\Feature\Http;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LibreNMS\Tests\DBTestCase;

final class ReportCenterControllerTest extends DBTestCase
{
    use DatabaseTransactions;

    public function testGuestCannotAccessReportCenter(): void
    {
        $this->get(route('reports.index'))->assertRedirect();
        $this->getJson(route('reports.data', ['type' => 'devices']))->assertUnauthorized();
        $this->get(route('reports.export', ['type' => 'devices']))->assertRedirect();
    }

    public function testAdminCanViewAndQueryReports(): void
    {
        $admin = User::factory()->admin()->create(['enabled' => 1]);
        Device::factory()->create(['status' => 1]);

        $this->actingAs($admin)
            ->get(route('reports.index'))
            ->assertOk();

        foreach (['devices', 'ports', 'alerts'] as $type) {
            $this->actingAs($admin)
                ->getJson(route('reports.data', ['type' => $type]))
                ->assertOk()
                ->assertJsonStructure(['summary', 'rows']);
        }
    }

    public function testAdminCanExportReportCsvWithUtf8Bom(): void
    {
        $admin = User::factory()->admin()->create(['enabled' => 1]);
        Device::factory()->create(['hostname' => 'sw-core-01.example.com', 'status' => 1]);

        $response = $this->actingAs($admin)
            ->get(route('reports.export', ['type' => 'devices']));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('sw-core-01.example.com', $content);
    }

    public function testReportDataValidatesReportType(): void
    {
        $admin = User::factory()->admin()->create(['enabled' => 1]);

        $this->actingAs($admin)
            ->getJson(route('reports.data', ['type' => 'unknown']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }
}

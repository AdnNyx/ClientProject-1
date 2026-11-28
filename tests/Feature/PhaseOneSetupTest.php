<?php

declare(strict_types=1);

namespace Tests\Feature;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseOneSetupTest extends TestCase
{
    public function test_environment_timezone_and_mysql_utf8mb4_configuration(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('mysql', config('database.default'));
        $this->assertSame('utf8mb4', config('database.connections.mysql.charset'));
        $this->assertSame('utf8mb4_unicode_ci', config('database.connections.mysql.collation'));
        $this->assertSame('InnoDB', config('database.connections.mysql.engine'));

        $pdo = DB::connection()->getPdo();
        $this->assertNotNull($pdo);

        $charsetRow = DB::selectOne("SHOW VARIABLES LIKE 'character_set_connection'");
        $this->assertNotNull($charsetRow);
        $this->assertSame('utf8mb4', $charsetRow->Value);
    }

    public function test_dompdf_and_required_php_extensions_are_ready(): void
    {
        $this->assertTrue(extension_loaded('gd'), 'PHP extension gd must be enabled.');
        $this->assertTrue(extension_loaded('mbstring'), 'PHP extension mbstring must be enabled.');

        $pdfOutput = Pdf::loadHTML('<h1>UPT PKB Test PDF</h1>')->output();
        $this->assertStringStartsWith('%PDF-', $pdfOutput);
    }

    public function test_vite_build_manifest_contains_required_assets(): void
    {
        $manifestPath = public_path('build/manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertArrayHasKey('resources/css/app.css', $manifest);
        $this->assertArrayHasKey('resources/css/print.css', $manifest);
        $this->assertArrayHasKey('resources/js/app.js', $manifest);
    }

    public function test_master_layouts_and_reusable_components_render_cleanly(): void
    {
        $darkLayout = view('layouts.app', ['surface' => 'dark'])->render();
        $this->assertStringContainsString('bg-canvas-dark', $darkLayout);
        $this->assertStringContainsString('bg-surface-soft-light', $darkLayout);

        $lightLayout = view('layouts.app', ['surface' => 'light'])->render();
        $this->assertStringContainsString('bg-canvas-light', $lightLayout);

        $guestLayout = view('layouts.guest')->render();
        $this->assertStringContainsString('bg-canvas-dark', $guestLayout);

        $printLayout = view('layouts.print')->render();
        $this->assertStringContainsString('print-sheet', $printLayout);

        $badgesHtml = Blade::render('
            <x-status-badge status="LAYAK" surface="dark" />
            <x-status-badge status="PERLU_PERHATIAN" surface="light" />
            <x-status-badge status="TIDAK_LAYAK" surface="dark" size="lg" />
            <x-kpi-card title="Total Pengujian" value="128" tone="layak" subtitle="94.5% Layak" />
            <x-alert type="warning" surface="light">Standar perlu diperbarui.</x-alert>
            <x-confirm-modal name="delete-item" title="Hapus Data" message="Lanjutkan?" />
        ');

        $this->assertStringContainsString('LAYAK', $badgesHtml);
        $this->assertStringContainsString('PERLU PERHATIAN', $badgesHtml);
        $this->assertStringContainsString('TIDAK LAYAK', $badgesHtml);
        $this->assertStringContainsString('font-mono-num', $badgesHtml);
        $this->assertStringContainsString('Total Pengujian', $badgesHtml);
        $this->assertStringContainsString('Standar perlu diperbarui.', $badgesHtml);
        $this->assertStringContainsString('open-confirm-delete-item', $badgesHtml);
    }
}

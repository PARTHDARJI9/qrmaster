<?php

namespace Tests\Feature\QRMASTER;

use App\Livewire\Qr\CreateQrWizard;
use App\Models\QRCode;
use App\Models\QRDesign;
use App\Models\QRTemplate;
use App\Models\User;
use App\Services\QR\QRGeneratorService;
use App\Services\QR\QRScannabilityAnalyzer;
use App\Services\QR\QRTemplateManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class Phase5DesignStudioTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
    }

    /**
     * Test scannability analyzer accurately calculates high contrast for dark on light.
     */
    public function test_scannability_analyzer_calculates_high_contrast_for_dark_on_light(): void
    {
        $analyzer = new QRScannabilityAnalyzer();

        $result = $analyzer->analyze([
            'foreground_color' => '#000000',
            'background_color' => '#ffffff',
            'margin' => 2,
            'error_correction' => 'M',
            'has_logo' => false,
        ]);

        $this->assertSame(21.0, $result['contrast_ratio']);
        $this->assertSame('excellent', $result['grade']);
        $this->assertTrue($result['is_scannable']);
        $this->assertEmpty($result['warnings']);
    }

    /**
     * Test scannability analyzer flags low contrast warning.
     */
    public function test_scannability_analyzer_flags_low_contrast_warning(): void
    {
        $analyzer = new QRScannabilityAnalyzer();

        // Light gray on white = extremely low contrast
        $result = $analyzer->analyze([
            'foreground_color' => '#d4d4d8',
            'background_color' => '#ffffff',
            'margin' => 2,
            'error_correction' => 'M',
        ]);

        $this->assertLessThan(2.5, $result['contrast_ratio']);
        $this->assertSame('poor', $result['grade']);
        $this->assertFalse($result['is_scannable']);
        $this->assertNotEmpty($result['warnings']);
        $this->assertStringContainsString('Critical low contrast', $result['warnings'][0]);
    }

    /**
     * Test scannability analyzer flags oversized logos that jeopardize data recovery.
     */
    public function test_scannability_analyzer_flags_oversized_logo(): void
    {
        $analyzer = new QRScannabilityAnalyzer();

        $result = $analyzer->analyze([
            'foreground_color' => '#1e293b',
            'background_color' => '#ffffff',
            'has_logo' => true,
            'logo_size_percent' => 35, // Exceeds safe 30% limit
            'error_correction' => 'L',
        ]);

        $this->assertNotEmpty($result['warnings']);
        $this->assertTrue(collect($result['warnings'])->contains(fn ($w) => str_contains($w, 'more than 30%')));
        $this->assertTrue(collect($result['warnings'])->contains(fn ($w) => str_contains($w, 'High (H - 30%) is strongly recommended')));
    }

    /**
     * Test template manager provides curated designer presets.
     */
    public function test_template_manager_returns_curated_presets(): void
    {
        $manager = new QRTemplateManager();
        $presets = $manager->getPresets();

        $this->assertArrayHasKey('modern_slate', $presets);
        $this->assertArrayHasKey('royal_indigo', $presets);
        $this->assertArrayHasKey('emerald_business', $presets);
        $this->assertArrayHasKey('ruby_social', $presets);
        $this->assertArrayHasKey('monochrome_minimal', $presets);
        $this->assertArrayHasKey('violet_card', $presets);
    }

    /**
     * Test template manager persists, retrieves, toggles favorite, and deletes user templates.
     */
    public function test_template_manager_can_save_find_and_delete_user_template(): void
    {
        $manager = new QRTemplateManager();

        $template = $manager->saveTemplate('Studio Brand Theme', [
            'foreground_color' => '#0f172a',
            'background_color' => '#ffffff',
            'module_shape' => 'dots',
            'frame_type' => 'scan_me',
        ], 'Official brand style');

        $this->assertDatabaseHas('qr_templates', [
            'id' => $template->id,
            'name' => 'Studio Brand Theme',
        ]);

        $found = $manager->findTemplate($template->id);
        $this->assertNotNull($found);
        $this->assertSame('dots', $found->design_config['module_shape']);

        $updated = $manager->toggleFavorite($template->id);
        $this->assertTrue($updated->is_favorite);

        $deleted = $manager->deleteTemplate($template->id);
        $this->assertTrue($deleted);
        $this->assertDatabaseMissing('qr_templates', ['id' => $template->id]);
    }

    /**
     * Test QRGeneratorService applies card frame, top banner, and typography.
     */
    public function test_generator_service_applies_card_frame_and_typography(): void
    {
        $generator = app(QRGeneratorService::class);

        $svgCard = $generator->generateSvg('https://example.com/card', [
            'frame_type' => 'card',
            'frame_text' => 'SCAN TO VISIT',
            'frame_bg_color' => '#6d28d9',
            'frame_font' => 'Poppins, sans-serif',
        ]);

        $this->assertStringContainsString('<svg', $svgCard);
        $this->assertStringContainsString('SCAN TO VISIT', $svgCard);
        $this->assertStringContainsString('Poppins, sans-serif', $svgCard);

        $svgTopBanner = $generator->generateSvg('https://example.com/banner', [
            'frame_type' => 'top_banner',
            'frame_text' => 'SPECIAL OFFER',
            'frame_bg_color' => '#dc2626',
        ]);

        $this->assertStringContainsString('<svg', $svgTopBanner);
        $this->assertStringContainsString('SPECIAL OFFER', $svgTopBanner);
    }

    /**
     * Test Livewire wizard applies curated preset and updates active design state.
     */
    public function test_wizard_applies_preset_and_updates_live_preview(): void
    {
        Livewire::actingAs($this->owner)
            ->test(CreateQrWizard::class)
            ->set('step', 3)
            ->call('applyPreset', 'royal_indigo')
            ->assertSet('foregroundColor', '#4338ca')
            ->assertSet('moduleShape', 'rounded')
            ->assertSet('eyeShape', 'circle')
            ->assertSet('frameType', 'scan_me')
            ->assertSet('frameText', 'SCAN ME');
    }

    /**
     * Test Livewire wizard can save active design configuration as a reusable template.
     */
    public function test_wizard_can_save_custom_template(): void
    {
        Livewire::actingAs($this->owner)
            ->test(CreateQrWizard::class)
            ->set('step', 3)
            ->set('foregroundColor', '#047857')
            ->set('moduleShape', 'dots')
            ->set('saveTemplateName', 'Emerald Drops')
            ->set('saveTemplateDesc', 'Custom green dots')
            ->call('saveAsTemplate');

        $this->assertDatabaseHas('qr_templates', [
            'name' => 'Emerald Drops',
        ]);
    }

    /**
     * Test Livewire wizard resetDesign restores clean standard defaults.
     */
    public function test_wizard_reset_design_restores_defaults(): void
    {
        Livewire::actingAs($this->owner)
            ->test(CreateQrWizard::class)
            ->set('step', 3)
            ->set('foregroundColor', '#e11d48')
            ->set('moduleShape', 'dots')
            ->set('frameType', 'card')
            ->call('resetDesign')
            ->assertSet('foregroundColor', '#1e293b')
            ->assertSet('backgroundColor', '#ffffff')
            ->assertSet('moduleShape', 'square')
            ->assertSet('frameType', 'none');
    }

    /**
     * Test Livewire wizard saves static QR code with design specifications and frame.
     */
    public function test_wizard_saves_qr_code_with_design_record_and_frame(): void
    {
        Livewire::actingAs($this->owner)
            ->test(CreateQrWizard::class)
            ->set('step', 1)
            ->set('type', 'url')
            ->set('mode', 'static')
            ->set('step', 2)
            ->set('name', 'Studio Homepage')
            ->set('url', 'https://studiomaster.local')
            ->set('step', 3)
            ->set('foregroundColor', '#4338ca')
            ->set('moduleShape', 'rounded')
            ->set('frameType', 'scan_me')
            ->set('frameText', 'EXPLORE')
            ->call('saveQrCode')
            ->assertSet('step', 5);

        $this->assertDatabaseHas('qr_codes', [
            'name' => 'Studio Homepage',
            'type' => 'url',
            'mode' => 'static',
        ]);

        $this->assertDatabaseHas('qr_designs', [
            'foreground_color' => '#4338ca',
            'module_shape' => 'rounded',
            'frame_type' => 'scan_me',
            'frame_text' => 'EXPLORE',
        ]);
    }

    /**
     * Test all 8 module patterns and 8 corner eye styles render valid SVGs and PNGs without errors.
     */
    public function test_all_module_patterns_and_corner_eye_styles_render_valid_svgs_and_pngs(): void
    {
        $generator = app(QRGeneratorService::class);
        $exporter = app(\App\Services\QR\QRExportService::class);

        foreach (array_keys(QRGeneratorService::moduleShapes()) as $moduleShape) {
            foreach (array_keys(QRGeneratorService::eyeShapes()) as $eyeShape) {
                $svg = $generator->generateSvg('https://qrmaster.local/style-check', [
                    'module_shape' => $moduleShape,
                    'eye_shape' => $eyeShape,
                    'eye_color' => '#1d4ed8',
                    'size' => 240,
                ]);

                $this->assertStringContainsString('<svg', $svg, "Failed SVG check for {$moduleShape}/{$eyeShape}");
                $this->assertStringContainsString('<path', $svg, "Missing paths for {$moduleShape}/{$eyeShape}");
            }

            $png = $exporter->renderRaster('https://qrmaster.local/raster-check', 'png', [
                'module_shape' => $moduleShape,
                'eye_shape' => 'leaf',
                'size' => 300,
            ]);
            $this->assertStringStartsWith("\x89PNG", $png, "Invalid PNG bytes for {$moduleShape}");
        }
    }
}

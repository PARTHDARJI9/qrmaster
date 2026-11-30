<?php

namespace Tests\Feature\QRMASTER;

use App\Models\QRCode as QRCodeModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class Phase12LocalizationAndPolishTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected QRCodeModel $qrCode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'email' => 'owner@qrmaster.local',
        ]);

        $this->qrCode = QRCodeModel::create([
            'public_id' => 'LOC-TEST-01',
            'name' => 'Localization Test QR',
            'type' => 'url',
            'is_dynamic' => true,
            'destination_url' => 'https://qrmaster.local/gujarati',
            'status' => 'active',
        ]);
    }

    public function test_english_locale_returns_correct_translations(): void
    {
        App::setLocale('en');

        $this->assertSame('Create QR', __('Create QR'));
        $this->assertSame('Export & Print Center', __('Export & Print Center'));
        $this->assertSame('Dynamic QR', __('Dynamic QR'));
        $this->assertSame('Total Scans', __('Total Scans'));
    }

    public function test_gujarati_locale_returns_correct_translations(): void
    {
        App::setLocale('gu');

        $this->assertSame('ક્યૂઆર બનાવો', __('Create QR'));
        $this->assertSame('એક્સપોર્ટ અને પ્રિન્ટ સેન્ટર', __('Export & Print Center'));
        $this->assertSame('ડાયનેમિક ક્યૂઆર', __('Dynamic QR'));
        $this->assertSame('સ્ટેટિક ક્યૂઆર', __('Static QR'));
        $this->assertSame('કુલ સ્કેન', __('Total Scans'));
    }

    public function test_locale_switch_route_updates_session(): void
    {
        // Switch to Gujarati
        $responseGu = $this->get(route('locale.switch', 'gu'));
        $responseGu->assertRedirect();
        $responseGu->assertSessionHas('locale', 'gu');

        // Switch to English
        $responseEn = $this->get(route('locale.switch', 'en'));
        $responseEn->assertRedirect();
        $responseEn->assertSessionHas('locale', 'en');

        // Unsupported locale is ignored
        $responseInvalid = $this->withSession(['locale' => 'gu'])
            ->get(route('locale.switch', 'fr'));
        $responseInvalid->assertSessionHas('locale', 'gu');
    }

    public function test_set_locale_middleware_applies_session_locale_to_application(): void
    {
        $this->actingAs($this->owner)
            ->withSession(['locale' => 'gu'])
            ->get(route('dashboard'));

        $this->assertSame('gu', App::getLocale());
    }

    public function test_dashboard_loads_cleanly_with_gujarati_locale(): void
    {
        $response = $this->actingAs($this->owner)
            ->withSession(['locale' => 'gu'])
            ->get(route('dashboard'));

        $response->assertStatus(200);
    }

    public function test_qr_library_loads_cleanly_with_gujarati_locale(): void
    {
        $response = $this->actingAs($this->owner)
            ->withSession(['locale' => 'gu'])
            ->get(route('qr.library'));

        $response->assertStatus(200);
    }

    public function test_qr_export_loads_cleanly_with_gujarati_locale(): void
    {
        $response = $this->actingAs($this->owner)
            ->withSession(['locale' => 'gu'])
            ->get(route('qr.export.show', $this->qrCode));

        $response->assertStatus(200);
    }
}

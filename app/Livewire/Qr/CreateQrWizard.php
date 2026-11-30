<?php

namespace App\Livewire\Qr;

use App\Models\QRCode as QRCodeModel;
use App\Models\QRCodeContent;
use App\Models\QRDesign;
use App\Services\QR\QRGeneratorService;
use App\Services\QR\QRPayloadBuilder;
use App\Services\QR\QRScannabilityAnalyzer;
use App\Services\QR\QRTemplateManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

class CreateQrWizard extends Component
{
    use WithFileUploads;
    /**
     * Active wizard step (1 to 5).
     */
    public int $step = 1;

    /**
     * Creation mode ('static' or 'dynamic').
     */
    public string $mode = 'static';

    /**
     * Selected QR code payload type.
     */
    public string $type = 'url';

    /**
     * Category filter for Step 1.
     */
    public string $typeCategory = 'all';

    // --------------------------------------------------
    // Content Fields (Step 2)
    // --------------------------------------------------

    public string $name = 'My QR Code';

    // URL
    public string $url = 'https://qrmaster.local';

    // Plain Text
    public string $text = 'Hello from QRMASTER Studio!';

    // Phone
    public string $phone = '+91 98765 43210';

    // SMS
    public string $smsPhone = '+91 98765 43210';
    public string $smsMessage = 'Hello, interested in your services!';

    // Email
    public string $emailAddress = 'contact@qrmaster.local';
    public string $emailSubject = 'Inquiry from QR Code';
    public string $emailBody = 'Hello, I scanned your QR code and would like to connect.';

    // Wi-Fi
    public string $wifiSsid = 'Home-Office-5G';
    public string $wifiPassword = '';
    public string $wifiEncryption = 'WPA';
    public bool $wifiHidden = false;

    // vCard Contact
    public string $vcardFirstName = 'Alex';
    public string $vcardLastName = 'Patel';
    public string $vcardOrganization = 'Studio Master';
    public string $vcardTitle = 'Creative Director';
    public string $vcardPhoneMobile = '+91 98765 43210';
    public string $vcardPhoneWork = '';
    public string $vcardEmail = 'alex@qrmaster.local';
    public string $vcardWebsite = 'https://qrmaster.local';
    public string $vcardStreet = '';
    public string $vcardCity = 'Surat';
    public string $vcardState = 'Gujarat';
    public string $vcardPostalCode = '395007';
    public string $vcardCountry = 'India';
    public string $vcardNote = '';

    // WhatsApp
    public string $whatsappPhone = '+91 98765 43210';
    public string $whatsappMessage = 'Hi! Saw your QR code.';

    // UPI Payment
    public string $upiVpa = 'studio@upi';
    public string $upiPayeeName = 'QRMASTER Studio';
    public string $upiAmount = '500';
    public string $upiNote = 'Payment';

    // Google Maps / Geo
    public string $locationQuery = 'Surat, Gujarat, India';
    public string $locationLat = '21.1702';
    public string $locationLng = '72.8311';

    // File Upload (PDF, Image, Document)
    public $fileUpload = null;

    // Calendar Event
    public string $eventTitle = 'Studio Launch Showcase';
    public string $eventStartDate = '';
    public string $eventEndDate = '';
    public string $eventLocation = 'Virtual / Surat';
    public string $eventDescription = 'Live showcase of personal QR codes.';

    // Social Media
    public string $socialPlatform = 'instagram';
    public string $socialHandle = 'qrmaster';

    // --------------------------------------------------
    // Design & Styling Fields (Step 3)
    // --------------------------------------------------

    public string $foregroundColor = '#1e293b';
    public string $backgroundColor = '#ffffff';
    public bool $transparentBg = false;
    public string $moduleShape = 'square'; // square, rounded, dots
    public string $eyeShape = 'square'; // square, rounded, circle
    public string $eyeColor = '';
    public string $errorCorrection = 'M'; // L, M, Q, H
    public int $margin = 2;
    public int $size = 300;
    public string $frameType = 'none'; // none, scan_me, banner, card, top_banner
    public string $frameText = 'SCAN ME';
    public string $frameColor = '#ffffff';
    public string $frameBgColor = '#2563eb';
    public string $frameFont = 'Inter, -apple-system, sans-serif';

    // Logo embedding
    public $logoFile = null;
    public ?string $logoPath = null;
    public int $logoSizePercent = 20;

    // Preview mode: 'canvas', 'desktop', 'print'
    public string $previewMode = 'canvas';

    // Template management
    public string $saveTemplateName = '';
    public string $saveTemplateDesc = '';

    // --------------------------------------------------
    // Persisted State (Step 5)
    // --------------------------------------------------

    public ?int $savedQrCodeId = null;
    public ?string $savedPublicId = null;

    /**
     * Mount lifecycle hook.
     */
    public function mount(): void
    {
        $this->eventStartDate = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->eventEndDate = now()->addDays(7)->addHours(2)->format('Y-m-d\TH:i');
    }

    /**
     * Select a QR code type.
     */
    public function selectType(string $type): void
    {
        $this->type = $type;
        $this->name = $this->getDefaultNameForType($type);
    }

    /**
     * Switch category filter for Step 1.
     */
    public function setTypeCategory(string $category): void
    {
        $this->typeCategory = $category;
    }

    /**
     * Navigate between wizard steps with validation.
     */
    public function setStep(int $step): void
    {
        if ($step > $this->step) {
            $this->validateCurrentStep();
        }

        $this->step = max(1, min(5, $step));
    }

    /**
     * Advance to the next step.
     */
    public function nextStep(): void
    {
        $this->validateCurrentStep();
        $this->step = min(5, $this->step + 1);
    }

    /**
     * Return to the previous step.
     */
    public function prevStep(): void
    {
        $this->step = max(1, $this->step - 1);
    }

    /**
     * Handle logo file upload and auto-upgrade error correction to H.
     */
    public function updatedLogoFile(): void
    {
        $this->validate([
            'logoFile' => 'image|max:2048', // 2MB max
        ]);

        $disk = config('qrmaster.storage.disk', 'public');
        $path = $this->logoFile->store('qrmaster/logos', $disk);

        $this->logoPath = $path;
        $this->errorCorrection = 'H'; // High 30% error correction required with center logo
    }

    /**
     * Remove center logo.
     */
    public function removeLogo(): void
    {
        $this->logoFile = null;
        $this->logoPath = null;
    }

    /**
     * Apply a designer curated color preset or full template preset.
     */
    public function applyPreset(string $presetKey): void
    {
        $manager = app(QRTemplateManager::class);
        $presets = $manager->getPresets();

        if (isset($presets[$presetKey])) {
            $config = $presets[$presetKey];
            $this->foregroundColor = $config['foreground_color'] ?? $this->foregroundColor;
            $this->backgroundColor = $config['background_color'] ?? $this->backgroundColor;
            $this->transparentBg = (bool) ($config['transparent_bg'] ?? false);
            $this->moduleShape = $config['module_shape'] ?? $this->moduleShape;
            $this->eyeShape = $config['eye_shape'] ?? $this->eyeShape;
            $this->eyeColor = $config['eye_color'] ?? $this->eyeColor;
            $this->frameType = $config['frame_type'] ?? $this->frameType;
            $this->frameText = $config['frame_text'] ?? $this->frameText;
            $this->frameColor = $config['frame_color'] ?? $this->frameColor;
            $this->frameBgColor = $config['frame_bg_color'] ?? $this->frameBgColor;
            $this->errorCorrection = $config['error_correction'] ?? $this->errorCorrection;
            $this->margin = (int) ($config['margin'] ?? $this->margin);
        }
    }

    /**
     * Apply a saved custom user template.
     */
    public function applyUserTemplate(int $templateId): void
    {
        $manager = app(QRTemplateManager::class);
        $template = $manager->findTemplate($templateId);

        if ($template && is_array($template->design_config)) {
            $config = $template->design_config;
            $this->foregroundColor = $config['foreground_color'] ?? $this->foregroundColor;
            $this->backgroundColor = $config['background_color'] ?? $this->backgroundColor;
            $this->transparentBg = (bool) ($config['transparent_bg'] ?? false);
            $this->moduleShape = $config['module_shape'] ?? $this->moduleShape;
            $this->eyeShape = $config['eye_shape'] ?? $this->eyeShape;
            $this->eyeColor = $config['eye_color'] ?? $this->eyeColor;
            $this->frameType = $config['frame_type'] ?? $this->frameType;
            $this->frameText = $config['frame_text'] ?? $this->frameText;
            $this->frameColor = $config['frame_color'] ?? $this->frameColor;
            $this->frameBgColor = $config['frame_bg_color'] ?? $this->frameBgColor;
            $this->errorCorrection = $config['error_correction'] ?? $this->errorCorrection;
            $this->margin = (int) ($config['margin'] ?? $this->margin);
        }
    }

    /**
     * Save the active design configuration as a new reusable template.
     */
    public function saveAsTemplate(): void
    {
        $this->validate([
            'saveTemplateName' => 'required|string|max:100',
            'saveTemplateDesc' => 'nullable|string|max:255',
        ]);

        $config = [
            'foreground_color' => $this->foregroundColor,
            'background_color' => $this->backgroundColor,
            'transparent_bg' => $this->transparentBg,
            'module_shape' => $this->moduleShape,
            'eye_shape' => $this->eyeShape,
            'eye_color' => $this->eyeColor,
            'frame_type' => $this->frameType,
            'frame_text' => $this->frameText,
            'frame_color' => $this->frameColor,
            'frame_bg_color' => $this->frameBgColor,
            'error_correction' => $this->errorCorrection,
            'margin' => $this->margin,
            'logo_size_percent' => $this->logoSizePercent,
        ];

        $manager = app(QRTemplateManager::class);
        $manager->saveTemplate($this->saveTemplateName, $config, $this->saveTemplateDesc);

        $this->saveTemplateName = '';
        $this->saveTemplateDesc = '';

        session()->flash('template_success', 'Template saved to library!');
    }

    /**
     * Delete a saved custom user template.
     */
    public function deleteUserTemplate(int $templateId): void
    {
        $manager = app(QRTemplateManager::class);
        $manager->deleteTemplate($templateId);
    }

    /**
     * Reset design back to clean standard defaults.
     */
    public function resetDesign(): void
    {
        $this->foregroundColor = '#1e293b';
        $this->backgroundColor = '#ffffff';
        $this->transparentBg = false;
        $this->moduleShape = 'square';
        $this->eyeShape = 'square';
        $this->eyeColor = '';
        $this->errorCorrection = 'M';
        $this->margin = 2;
        $this->frameType = 'none';
        $this->frameText = 'SCAN ME';
        $this->frameColor = '#ffffff';
        $this->frameBgColor = '#2563eb';
        $this->frameFont = 'Inter, -apple-system, sans-serif';
        $this->logoFile = null;
        $this->logoPath = null;
        $this->logoSizePercent = 20;
    }

    /**
     * Apply a designer curated color preset.
     */
    public function applyColorPreset(string $preset): void
    {
        if ($preset === 'royal') {
            $this->foregroundColor = '#2563eb';
            $this->backgroundColor = '#ffffff';
            $this->frameBgColor = '#2563eb';
            return;
        }

        $alias = match ($preset) {
            'emerald' => 'emerald_business',
            'indigo' => 'royal_indigo',
            'crimson' => 'ruby_social',
            'slate' => 'modern_slate',
            default => $preset,
        };

        $this->applyPreset($alias);
    }

    /**
     * Validate inputs based on active step and selected type.
     */
    public function validateCurrentStep(): void
    {
        if ($this->step === 1) {
            $this->validate([
                'type' => 'required|string',
                'mode' => 'required|in:static,dynamic',
            ]);
        } elseif ($this->step === 2) {
            $rules = [
                'name' => 'required|string|max:100',
            ];

            match ($this->type) {
                'url' => $rules['url'] = 'required|string',
                'text' => $rules['text'] = 'required|string|max:2500',
                'phone' => $rules['phone'] = 'required|string|min:4',
                'sms' => $rules['smsPhone'] = 'required|string|min:4',
                'email' => $rules['emailAddress'] = 'required|email',
                'wifi' => $rules['wifiSsid'] = 'required|string|max:64',
                'vcard' => $rules['vcardFirstName'] = 'required_without:vcardOrganization|string|nullable',
                'whatsapp' => $rules['whatsappPhone'] = 'required|string|min:6',
                'upi' => $rules['upiVpa'] = 'required|string|min:4',
                'location', 'maps' => $rules['locationQuery'] = 'required|string|min:2',
                'event' => [
                    $rules['eventTitle'] = 'required|string|max:100',
                    $rules['eventStartDate'] = 'required|string',
                ],
                'social' => [
                    $rules['socialPlatform'] = 'required|string',
                    $rules['socialHandle'] = 'required|string|min:1',
                ],
                'pdf', 'image', 'document', 'file' => $rules['fileUpload'] = 'required|file|max:262144',
                default => null,
            };

            $this->validate($rules);
        }
    }

    /**
     * Build the raw content payload string based on current type and fields.
     */
    public function getPayloadProperty(): string
    {
        try {
            return match ($this->type) {
                'url' => QRPayloadBuilder::url($this->url),
                'text' => QRPayloadBuilder::text($this->text),
                'phone' => QRPayloadBuilder::phone($this->phone),
                'sms' => QRPayloadBuilder::sms($this->smsPhone, $this->smsMessage),
                'email' => QRPayloadBuilder::email($this->emailAddress, $this->emailSubject, $this->emailBody),
                'wifi' => QRPayloadBuilder::wifi($this->wifiSsid, $this->wifiPassword, $this->wifiEncryption, $this->wifiHidden),
                'vcard' => QRPayloadBuilder::vcard([
                    'first_name' => $this->vcardFirstName,
                    'last_name' => $this->vcardLastName,
                    'organization' => $this->vcardOrganization,
                    'title' => $this->vcardTitle,
                    'phone_mobile' => $this->vcardPhoneMobile,
                    'phone_work' => $this->vcardPhoneWork,
                    'email' => $this->vcardEmail,
                    'website' => $this->vcardWebsite,
                    'street' => $this->vcardStreet,
                    'city' => $this->vcardCity,
                    'state' => $this->vcardState,
                    'postal_code' => $this->vcardPostalCode,
                    'country' => $this->vcardCountry,
                    'note' => $this->vcardNote,
                ]),
                'whatsapp' => QRPayloadBuilder::whatsapp($this->whatsappPhone, $this->whatsappMessage),
                'upi' => QRPayloadBuilder::upi(
                    $this->upiVpa,
                    $this->upiPayeeName,
                    (float) ($this->upiAmount ?: 0),
                    $this->upiNote
                ),
                'location' => is_numeric($this->locationLat) && is_numeric($this->locationLng)
                    ? QRPayloadBuilder::geo((float) $this->locationLat, (float) $this->locationLng)
                    : QRPayloadBuilder::googleMaps($this->locationQuery),
                'maps' => QRPayloadBuilder::googleMaps($this->locationQuery),
                'event' => QRPayloadBuilder::event(
                    $this->eventTitle,
                    $this->eventStartDate ?: now()->toIso8601String(),
                    $this->eventEndDate ?: now()->addHours(2)->toIso8601String(),
                    $this->eventLocation,
                    $this->eventDescription
                ),
                'social' => QRPayloadBuilder::social($this->socialPlatform, $this->socialHandle),
                default => QRPayloadBuilder::text($this->text ?: 'QRMASTER'),
            };
        } catch (\Throwable $e) {
            return 'QRMASTER Studio';
        }
    }

    /**
     * Real-time computed property returning the live SVG rendering.
     */
    public function getPreviewSvgProperty(): string
    {
        $generator = app(QRGeneratorService::class);
        $payload = $this->payload;

        $options = [
            'size' => 280,
            'margin' => $this->margin,
            'foreground_color' => $this->foregroundColor,
            'background_color' => $this->backgroundColor,
            'transparent_bg' => $this->transparentBg,
            'module_shape' => $this->moduleShape,
            'eye_shape' => $this->eyeShape,
            'eye_color' => $this->eyeColor ?: null,
            'error_correction' => $this->errorCorrection,
            'frame_type' => $this->frameType,
            'frame_text' => $this->frameText,
            'frame_color' => $this->frameColor,
            'frame_bg_color' => $this->frameBgColor,
            'frame_font' => $this->frameFont,
            'logo_path' => $this->logoPath,
            'logo_size_percent' => $this->logoSizePercent,
        ];

        try {
            return $generator->generateSvg($payload, $options);
        } catch (\Throwable $e) {
            return '<svg width="280" height="280" viewBox="0 0 280 280"><rect width="280" height="280" fill="#f8fafc"/><text x="140" y="140" text-anchor="middle" fill="#64748b" font-family="sans-serif" font-size="14">Configuring QR...</text></svg>';
        }
    }

    /**
     * Real-time computed property returning scannability metrics and warnings.
     *
     * @return array<string, mixed>
     */
    public function getScannabilityProperty(): array
    {
        $analyzer = app(QRScannabilityAnalyzer::class);

        return $analyzer->analyze([
            'foreground_color' => $this->foregroundColor,
            'background_color' => $this->backgroundColor,
            'transparent_bg' => $this->transparentBg,
            'margin' => $this->margin,
            'error_correction' => $this->errorCorrection,
            'has_logo' => ! empty($this->logoPath),
            'logo_size_percent' => $this->logoSizePercent,
            'module_shape' => $this->moduleShape,
            'eye_shape' => $this->eyeShape,
        ]);
    }

    /**
     * Get designer curated presets.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getPresetsProperty(): array
    {
        return app(QRTemplateManager::class)->getPresets();
    }

    /**
     * Get user-saved custom templates.
     */
    public function getUserTemplatesProperty(): Collection
    {
        return app(QRTemplateManager::class)->getUserTemplates();
    }

    /**
     * Persist the newly configured QR code and design to the database.
     */
    public function saveQrCode(): void
    {
        try {
            // Validate content step
            $currentStep = $this->step;
            $this->step = 2;
            $this->validateCurrentStep();
            $this->step = $currentStep;

            $payload = $this->payload;

            $uploadedFileModel = null;
            if ($this->fileUpload && in_array($this->type, ['pdf', 'image', 'document', 'file'])) {
                $fileStorageService = app(\App\Services\QR\QRFileStorageService::class);
                $uploadedFileModel = $fileStorageService->storeFile($this->fileUpload, null, 'public');
                $payload = route('qr.file.serve', $uploadedFileModel->uuid);
            }

            // 1. Create Design Record
            $design = QRDesign::create([
                'foreground_color' => $this->foregroundColor,
                'background_color' => $this->backgroundColor,
                'transparent_bg' => $this->transparentBg,
                'module_shape' => $this->moduleShape,
                'eye_shape' => $this->eyeShape,
                'eye_color' => $this->eyeColor ?: null,
                'frame_type' => $this->frameType,
                'frame_text' => $this->frameText,
                'frame_color' => $this->frameColor,
                'frame_bg_color' => $this->frameBgColor,
                'frame_font' => $this->frameFont,
                'logo_path' => $this->logoPath,
                'logo_size_percent' => $this->logoSizePercent,
                'error_correction' => $this->errorCorrection,
                'margin' => $this->margin,
            ]);

            $isDynamic = ($this->mode === 'dynamic');

            // 2. Create QR Code Record
            $qrCode = QRCodeModel::create([
                'name' => $this->name,
                'type' => $this->type,
                'mode' => $isDynamic ? 'dynamic' : 'static',
                'destination_url' => $isDynamic ? $payload : ($uploadedFileModel ? $payload : null),
                'content_payload' => $isDynamic ? null : $payload,
                'status' => 'active',
                'design_id' => $design->id,
                'format' => 'svg',
                'file_path' => null,
            ]);

            if ($uploadedFileModel) {
                $uploadedFileModel->update(['qr_code_id' => $qrCode->id]);
                $qrCode->update(['destination_url' => $payload]);
            }

            $design->update(['qr_code_id' => $qrCode->id]);

            // 3. Create Structured Content Record
            QRCodeContent::create([
                'qr_code_id' => $qrCode->id,
                'type' => $this->type,
                'fields' => $this->gatherContentFields(),
                'normalized_payload' => $payload,
            ]);

            // 4. Render and Cache Master SVG in Storage
            $generator = app(QRGeneratorService::class);
            $svgContent = $generator->generateForModel($qrCode);
            $storagePath = "qrmaster/qrcodes/{$qrCode->public_id}.svg";
            Storage::disk('public')->put($storagePath, $svgContent);

            $qrCode->update(['file_path' => $storagePath]);

            // Save reference and transition to Step 5 (Success & Download)
            $this->savedQrCodeId = $qrCode->id;
            $this->savedPublicId = $qrCode->public_id;
            $this->step = 5;

            session()->flash('success', "QR code '{$qrCode->name}' created and saved successfully!");
        } catch (ValidationException $e) {
            $this->step = 2;
            throw $e;
        } catch (\Throwable $e) {
            session()->flash('error', "Failed to create QR code: " . $e->getMessage());
        }
    }

    /**
     * Gather structured array of fields for the content table.
     */
    protected function gatherContentFields(): array
    {
        return match ($this->type) {
            'url' => ['url' => $this->url],
            'text' => ['text' => $this->text],
            'phone' => ['phone' => $this->phone],
            'sms' => ['phone' => $this->smsPhone, 'message' => $this->smsMessage],
            'email' => ['email' => $this->emailAddress, 'subject' => $this->emailSubject, 'body' => $this->emailBody],
            'wifi' => ['ssid' => $this->wifiSsid, 'encryption' => $this->wifiEncryption, 'hidden' => $this->wifiHidden],
            'vcard' => [
                'first_name' => $this->vcardFirstName,
                'last_name' => $this->vcardLastName,
                'organization' => $this->vcardOrganization,
                'title' => $this->vcardTitle,
                'phone_mobile' => $this->vcardPhoneMobile,
                'email' => $this->vcardEmail,
                'website' => $this->vcardWebsite,
            ],
            'whatsapp' => ['phone' => $this->whatsappPhone, 'message' => $this->whatsappMessage],
            'upi' => ['vpa' => $this->upiVpa, 'payee_name' => $this->upiPayeeName, 'amount' => $this->upiAmount, 'note' => $this->upiNote],
            'location', 'maps' => ['query' => $this->locationQuery, 'lat' => $this->locationLat, 'lng' => $this->locationLng],
            'event' => ['title' => $this->eventTitle, 'start' => $this->eventStartDate, 'end' => $this->eventEndDate],
            'social' => ['platform' => $this->socialPlatform, 'handle' => $this->socialHandle],
            default => ['payload' => $this->text],
        };
    }

    /**
     * Helper to return default human name for a given type.
     */
    protected function getDefaultNameForType(string $type): string
    {
        return match ($type) {
            'url' => 'Website QR',
            'text' => 'Note QR',
            'phone' => 'Contact Call QR',
            'sms' => 'SMS Action QR',
            'email' => 'Email Inquiry QR',
            'wifi' => 'Office Wi-Fi QR',
            'vcard' => 'Personal Contact Card QR',
            'whatsapp' => 'WhatsApp Chat QR',
            'upi' => 'UPI Payment QR',
            'location', 'maps' => 'Location Pin QR',
            'event' => 'Calendar Invitation QR',
            'social' => 'Social Profile QR',
            default => 'My QR Code',
        };
    }

    /**
     * Render the Livewire component view.
     */
    public function render(): View
    {
        return view('livewire.qr.create-qr-wizard', [
            'previewSvg' => $this->previewSvg,
            'payload' => $this->payload,
            'scannability' => $this->scannability,
            'presets' => $this->presets,
            'userTemplates' => $this->userTemplates,
        ]);
    }
}

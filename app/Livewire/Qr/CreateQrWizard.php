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
     * Creation mode ('dynamic' by default for tracking & editing, or 'static').
     */
    public string $mode = 'dynamic';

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
    // Persisted State (Step 5) & Edit Mode
    // --------------------------------------------------

    public ?int $editingQrCodeId = null;
    public ?int $savedQrCodeId = null;
    public ?string $savedPublicId = null;

    /**
     * Mount lifecycle hook.
     */
    public function mount(?int $editQrId = null): void
    {
        $this->eventStartDate = now()->addDays(7)->format('Y-m-d\TH:i');
        $this->eventEndDate = now()->addDays(7)->addHours(2)->format('Y-m-d\TH:i');

        $targetEditId = $editQrId ?? (request()->query('edit') ? (int) request()->query('edit') : null);
        if ($targetEditId) {
            $qr = QRCodeModel::with(['design', 'content'])->find($targetEditId);
            if ($qr) {
                $this->loadQrForEditing($qr);
                return;
            }
        }

        $queryType = request()->query('type');
        if (is_string($queryType) && $queryType !== '') {
            $allowed = ['url', 'text', 'phone', 'sms', 'email', 'wifi', 'vcard', 'whatsapp', 'upi', 'location', 'maps', 'event', 'social', 'file', 'pdf', 'image', 'document'];
            if (in_array($queryType, $allowed, true)) {
                $this->selectType($queryType);
                $this->step = 2;
            }
        }
    }

    /**
     * Load an existing QR code into the wizard for editing.
     */
    protected function loadQrForEditing(QRCodeModel $qr): void
    {
        $this->editingQrCodeId = $qr->id;
        $this->savedQrCodeId = $qr->id;
        $this->savedPublicId = $qr->public_id;
        $this->name = $qr->name;
        $this->type = $qr->type ?: 'url';
        $this->mode = $qr->mode ?: 'dynamic';
        $this->step = 2;

        // Hydrate structured content fields if present
        $fields = $qr->content?->fields ?? [];
        if (is_array($fields)) {
            $this->url = (string) ($fields['url'] ?? $qr->destination_url ?? $qr->content_payload ?? $this->url);
            $this->text = (string) ($fields['text'] ?? $fields['payload'] ?? $qr->content_payload ?? $this->text);
            $this->phone = (string) ($fields['phone'] ?? $this->phone);
            $this->smsPhone = (string) ($fields['phone'] ?? $this->smsPhone);
            $this->smsMessage = (string) ($fields['message'] ?? $this->smsMessage);
            $this->emailAddress = (string) ($fields['email'] ?? $this->emailAddress);
            $this->emailSubject = (string) ($fields['subject'] ?? $this->emailSubject);
            $this->emailBody = (string) ($fields['body'] ?? $this->emailBody);
            $this->wifiSsid = (string) ($fields['ssid'] ?? $this->wifiSsid);
            $this->wifiEncryption = (string) ($fields['encryption'] ?? $this->wifiEncryption);
            $this->wifiHidden = (bool) ($fields['hidden'] ?? $this->wifiHidden);
            $this->vcardFirstName = (string) ($fields['first_name'] ?? $this->vcardFirstName);
            $this->vcardLastName = (string) ($fields['last_name'] ?? $this->vcardLastName);
            $this->vcardOrganization = (string) ($fields['organization'] ?? $this->vcardOrganization);
            $this->vcardTitle = (string) ($fields['title'] ?? $this->vcardTitle);
            $this->vcardPhoneMobile = (string) ($fields['phone_mobile'] ?? $this->vcardPhoneMobile);
            $this->vcardEmail = (string) ($fields['email'] ?? $this->vcardEmail);
            $this->vcardWebsite = (string) ($fields['website'] ?? $this->vcardWebsite);
            $this->whatsappPhone = (string) ($fields['phone'] ?? $this->whatsappPhone);
            $this->whatsappMessage = (string) ($fields['message'] ?? $this->whatsappMessage);
            $this->upiVpa = (string) ($fields['vpa'] ?? $this->upiVpa);
            $this->upiPayeeName = (string) ($fields['payee_name'] ?? $this->upiPayeeName);
            $this->upiAmount = (string) ($fields['amount'] ?? $this->upiAmount);
            $this->upiNote = (string) ($fields['note'] ?? $this->upiNote);
            $this->locationQuery = (string) ($fields['query'] ?? $this->locationQuery);
            $this->locationLat = (string) ($fields['lat'] ?? $this->locationLat);
            $this->locationLng = (string) ($fields['lng'] ?? $this->locationLng);
            $this->eventTitle = (string) ($fields['title'] ?? $this->eventTitle);
            if (! empty($fields['start'])) {
                $this->eventStartDate = (string) $fields['start'];
            }
            if (! empty($fields['end'])) {
                $this->eventEndDate = (string) $fields['end'];
            }
            $this->socialPlatform = (string) ($fields['platform'] ?? $this->socialPlatform);
            $this->socialHandle = (string) ($fields['handle'] ?? $this->socialHandle);
        } elseif ($qr->destination_url || $qr->content_payload) {
            $raw = (string) ($qr->destination_url ?: $qr->content_payload);
            if ($this->type === 'url') {
                $this->url = $raw;
            } elseif ($this->type === 'text') {
                $this->text = $raw;
            }
        }

        // Hydrate design options
        if ($qr->design) {
            $d = $qr->design;
            $this->foregroundColor = $d->foreground_color ?: '#1e293b';
            $this->backgroundColor = $d->background_color ?: '#ffffff';
            $this->transparentBg = (bool) $d->transparent_bg;
            $this->moduleShape = $d->module_shape ?: 'square';
            $this->eyeShape = $d->eye_shape ?: 'square';
            $this->eyeColor = (string) ($d->eye_color ?? '');
            $this->frameType = $d->frame_type ?: 'none';
            $this->frameText = $d->frame_text ?: 'SCAN ME';
            $this->frameColor = $d->frame_color ?: '#ffffff';
            $this->frameBgColor = $d->frame_bg_color ?: '#2563eb';
            $this->frameFont = $d->frame_font ?: 'Inter, -apple-system, sans-serif';
            $this->logoPath = $d->logo_path;
            $this->logoSizePercent = (int) ($d->logo_size_percent ?: 20);
            $this->errorCorrection = $d->error_correction ?: 'M';
            $this->margin = (int) ($d->margin ?? 2);
        }
    }

    /**
     * Automatically keep trackable HTTP-based formats Dynamic by default,
     * and native protocol formats (Wi-Fi, UPI, vCard, Tel) Static by default.
     */
    public function updatedType(string $value): void
    {
        if (! $this->editingQrCodeId) {
            $dynamicFriendly = ['url', 'whatsapp', 'social', 'maps', 'location', 'file', 'pdf', 'image', 'document'];
            $this->mode = in_array($value, $dynamicFriendly, true) ? 'dynamic' : 'static';
        }
    }

    /**
     * Select a QR code type.
     */
    public function selectType(string $type): void
    {
        $this->type = $type;
        if (! $this->editingQrCodeId) {
            $this->name = $this->getDefaultNameForType($type);
            $this->updatedType($type);
        }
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
                'pdf', 'image', 'document', 'file' => $this->editingQrCodeId ? null : ($rules['fileUpload'] = 'required|file|max:262144'),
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

        // On Step 5 for Dynamic QRs, encode the live trackable redirect URL (/r/{public_id})
        // so scanning straight from the Step 5 screen records scans immediately!
        if ($this->step === 5 && $this->mode === 'dynamic' && $this->savedQrCodeId) {
            $savedQr = QRCodeModel::find($this->savedQrCodeId);
            if ($savedQr) {
                $payload = $savedQr->getEffectivePayload();
            } elseif ($this->savedPublicId) {
                $payload = url('/r/' . $this->savedPublicId);
            }
        }

        if (empty($payload)) {
            $payload = ($this->mode === 'dynamic') ? 'https://qrmaster.onrender.com' : 'QRMASTER Studio';
        }

        $options = [
            'size' => 280,
            'margin' => $this->margin,
            'foreground_color' => $this->foregroundColor ?: '#1d68f2',
            'background_color' => $this->backgroundColor ?: '#ffffff',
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
            // Always return a real, beautiful, working QR code SVG
            try {
                return $generator->generateSvg($payload ?: 'https://qrmaster.onrender.com', [
                    'size' => 280,
                    'foreground_color' => $this->foregroundColor ?: '#1d68f2',
                    'background_color' => $this->backgroundColor ?: '#ffffff',
                    'margin' => 2,
                ]);
            } catch (\Throwable $fallbackEx) {
                return $generator->generateSvg('https://qrmaster.onrender.com', ['size' => 280]);
            }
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
            } elseif ($this->editingQrCodeId && in_array($this->type, ['pdf', 'image', 'document', 'file'])) {
                $existingQr = QRCodeModel::find($this->editingQrCodeId);
                if ($existingQr && $existingQr->destination_url) {
                    $payload = $existingQr->destination_url;
                }
            }

            $designAttributes = [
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
            ];

            $isDynamic = ($this->mode === 'dynamic');

            if ($this->editingQrCodeId) {
                $qrCode = QRCodeModel::with(['design', 'content'])->findOrFail($this->editingQrCodeId);

                if ($qrCode->design) {
                    $qrCode->design->update($designAttributes);
                    $design = $qrCode->design;
                } else {
                    $design = QRDesign::create(array_merge($designAttributes, ['qr_code_id' => $qrCode->id]));
                }

                $newDestination = $isDynamic ? $payload : ($uploadedFileModel ? $payload : $qrCode->destination_url);

                // Audit destination change if dynamic and destination URL changed
                if ($isDynamic && $qrCode->destination_url && $newDestination && $qrCode->destination_url !== $newDestination && preg_match('/^https?:\/\//i', $newDestination)) {
                    try {
                        app(\App\Services\QR\QRDestinationManager::class)->updateDestination($qrCode, $newDestination);
                    } catch (\Throwable) {
                        // Fallback to direct update if custom scheme
                    }
                }

                $qrCode->update([
                    'name' => $this->name,
                    'type' => $this->type,
                    'mode' => $isDynamic ? 'dynamic' : 'static',
                    'destination_url' => $newDestination,
                    'content_payload' => $isDynamic ? null : $payload,
                    'design_id' => $design->id,
                ]);

                if ($uploadedFileModel) {
                    $uploadedFileModel->update(['qr_code_id' => $qrCode->id]);
                    $qrCode->update(['destination_url' => $payload]);
                }

                if ($qrCode->content) {
                    $qrCode->content->update([
                        'type' => $this->type,
                        'fields' => $this->gatherContentFields(),
                        'normalized_payload' => $payload,
                    ]);
                } else {
                    QRCodeContent::create([
                        'qr_code_id' => $qrCode->id,
                        'type' => $this->type,
                        'fields' => $this->gatherContentFields(),
                        'normalized_payload' => $payload,
                    ]);
                }
            } else {
                // 1. Create Design Record
                $design = QRDesign::create($designAttributes);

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
            }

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

            $actionWord = $this->editingQrCodeId ? 'updated' : 'created and saved';
            session()->flash('success', "QR code '{$qrCode->name}' {$actionWord} successfully!");
        } catch (ValidationException $e) {
            $this->step = 2;
            throw $e;
        } catch (\Throwable $e) {
            session()->flash('error', "Failed to save QR code: " . $e->getMessage());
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
     * Live scan stats for the newly saved/edited QR code on Step 5.
     *
     * @return array<string, mixed>|null
     */
    public function getSavedQrLiveStatsProperty(): ?array
    {
        if ($this->step !== 5 || ! $this->savedQrCodeId) {
            return null;
        }

        $qr = QRCodeModel::find($this->savedQrCodeId);
        if (! $qr) {
            return null;
        }

        $uniquePeople = \App\Models\QRScan::where('qr_code_id', $qr->id)
            ->distinct('visitor_hash')
            ->count('visitor_hash');

        $latestScan = \App\Models\QRScan::where('qr_code_id', $qr->id)
            ->orderByDesc('scanned_at')
            ->first();

        return [
            'scan_count' => (int) $qr->scan_count,
            'unique_people' => (int) $uniquePeople,
            'redirect_url' => $qr->redirect_url,
            'latest_scan' => $latestScan ? [
                'device' => ucfirst($latestScan->device_category ?? 'Mobile'),
                'os' => $latestScan->os ?? 'Unknown',
                'browser' => $latestScan->browser ?? 'Browser',
                'country' => $latestScan->country_code,
                'time_ago' => $latestScan->scanned_at?->diffForHumans() ?? 'Just now',
            ] : null,
        ];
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
            'savedQrLiveStats' => $this->savedQrLiveStats,
        ]);
    }
}

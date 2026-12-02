<div>
    <!-- Wizard Header & Breadcrumbs -->
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fs-8">
                    {{ $editingQrCodeId ? 'Studio Editor' : 'Studio Generator' }}
                </span>
                <span class="badge bg-light text-secondary border rounded-pill px-2.5 py-1 fs-8 font-monospace">
                    Mode: {{ strtoupper($mode) }}
                </span>
                @if ($editingQrCodeId && $savedPublicId)
                    <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2.5 py-1 fs-8 font-monospace">
                        /r/{{ $savedPublicId }}
                    </span>
                @endif
            </div>
            <h3 class="fw-bold text-dark mb-0">{{ $editingQrCodeId ? 'Edit QR Code' : 'Create QR Code' }}</h3>
        </div>

        <!-- Quick Wizard Navigation Controls -->
        <div class="d-flex align-items-center gap-2">
            @if ($step > 1 && $step < 5)
                <button type="button" wire:click="prevStep" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5 shadow-xs">
                    <i class="bi bi-arrow-left"></i>
                    <span>Back</span>
                </button>
            @endif

            @if ($step < 4)
                <button type="button" wire:click="nextStep" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-xs">
                    <span>Next Step</span>
                    <i class="bi bi-arrow-right"></i>
                </button>
            @elseif ($step === 4)
                <button type="button" wire:click="saveQrCode" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1.5 shadow-xs">
                    <i class="bi bi-check2-circle"></i>
                    <span>Save &amp; Generate QR</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Wizard Step Progress Bar -->
    <div class="card shadow-sm border bg-white mb-4">
        <div class="card-body p-3">
            <div class="row g-2 text-center">
                @php
                    $steps = [
                        1 => ['title' => 'Select Type', 'icon' => 'bi-grid-fill'],
                        2 => ['title' => 'Enter Content', 'icon' => 'bi-pencil-square'],
                        3 => ['title' => 'Design & Style', 'icon' => 'bi-palette-fill'],
                        4 => ['title' => 'Preview', 'icon' => 'bi-eye-fill'],
                        5 => ['title' => 'Download', 'icon' => 'bi-download'],
                    ];
                @endphp

                @foreach ($steps as $stepNum => $stepData)
                    <div class="col">
                        <button
                            type="button"
                            wire:click="setStep({{ $stepNum }})"
                            @disabled($step < $stepNum && $step !== 5)
                            class="btn w-100 p-2 text-start border-0 rounded-3 d-flex align-items-center gap-2.5 transition-all
                                @if($step === $stepNum) bg-primary text-white shadow-sm @elseif($step > $stepNum) bg-light text-success fw-medium @else bg-light text-muted opacity-75 @endif"
                            style="cursor: @if($step >= $stepNum || $step === 5) pointer @else not-allowed @endif;"
                        >
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0
                                @if($step === $stepNum) bg-white text-primary @elseif($step > $stepNum) bg-success-subtle text-success @else bg-white text-muted @endif"
                                style="width: 28px; height: 28px; font-size: 0.85rem;"
                            >
                                @if ($step > $stepNum)
                                    <i class="bi bi-check-lg fw-bold"></i>
                                @else
                                    <i class="bi {{ $stepData['icon'] }}"></i>
                                @endif
                            </div>
                            <div class="min-width-0 d-none d-md-block text-truncate">
                                <small class="d-block lh-1 text-uppercase fw-semibold" style="font-size: 0.65rem; opacity: 0.8;">Step {{ $stepNum }}</small>
                                <span class="fs-8 fw-semibold text-truncate">{{ $stepData['title'] }}</span>
                            </div>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Main Workspace Grid -->
    <div class="row g-4">
        <!-- Left Column: Form & Step Workspace -->
        <div class="col-lg-7 col-xl-8">

            {{-- STEP 1: SELECT QR TYPE & MODE --}}
            @if ($step === 1)
                <div class="card shadow-sm border bg-white mb-4" x-data="{ activeMode: @js($mode) }" x-init="$watch('$wire.mode', v => activeMode = v)">
                    <div class="card-header bg-white py-3 px-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 border-bottom">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Choose What You Want to Encode</h5>
                            <small class="text-muted">Select an appropriate payload format for your QR code</small>
                        </div>
                        <!-- Mode Selector Pill (Instant Alpine + Background Livewire Sync) -->
                        <div class="btn-group btn-group-sm bg-light p-1 rounded-pill border" role="group">
                            <button type="button"
                                @click="activeMode = 'static'; $wire.set('mode', 'static')"
                                :class="activeMode === 'static' ? 'btn-primary shadow-xs' : 'btn-light border-0 text-muted'"
                                class="btn btn-sm rounded-pill px-3">
                                Static QR
                            </button>
                            <button type="button"
                                @click="activeMode = 'dynamic'; $wire.set('mode', 'dynamic')"
                                :class="activeMode === 'dynamic' ? 'btn-primary shadow-xs' : 'btn-light border-0 text-muted'"
                                class="btn btn-sm rounded-pill px-3">
                                Dynamic QR
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <!-- Mode Explainer Banner -->
                        <div class="p-3 mb-4 rounded-3 border"
                             :class="activeMode === 'static' ? 'bg-primary-subtle border-primary-subtle text-primary-emphasis' : 'bg-info-subtle border-info-subtle text-info-emphasis'">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi fs-5 flex-shrink-0" :class="activeMode === 'static' ? 'bi-info-circle-fill' : 'bi-lightning-charge-fill'"></i>
                                <div class="small">
                                    <span x-show="activeMode === 'static'" @if($mode !== 'static') style="display: none;" @endif>
                                        <strong>Static QR Code:</strong> Content is baked directly into the QR code matrix. Works forever without server dependencies. Cannot be updated once printed.
                                    </span>
                                    <span x-show="activeMode === 'dynamic'" @if($mode !== 'dynamic') style="display: none;" @endif>
                                        <strong>Dynamic QR Code:</strong> Routed through a short redirect link (<code>{{ url('/r/...') }}</code>). Destination can be updated anytime without reprinting.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Category Filter Pills -->
                        <div class="d-flex flex-wrap gap-1.5 mb-4">
                            @php
                                $categories = [
                                    'all' => 'All Formats',
                                    'basic' => 'Basic',
                                    'personal' => 'Personal',
                                    'social' => 'Social Media',
                                    'business' => 'Business & UPI',
                                ];
                            @endphp
                            @foreach ($categories as $catKey => $catLabel)
                                <button
                                    type="button"
                                    wire:click="setTypeCategory('{{ $catKey }}')"
                                    class="btn btn-sm rounded-pill px-3 {{ $typeCategory === $catKey ? 'btn-primary' : 'btn-light border text-secondary' }}"
                                >
                                    {{ $catLabel }}
                                </button>
                            @endforeach
                        </div>

                        <!-- Type Selection Cards Grid -->
                        @php
                            $typesCatalog = [
                                // Basic
                                ['id' => 'url', 'name' => 'Website URL', 'desc' => 'Open webpage, article or web link', 'icon' => 'bi-globe2', 'cat' => 'basic', 'popular' => true],
                                ['id' => 'text', 'name' => 'Plain Text', 'desc' => 'Display custom notes or text snippet', 'icon' => 'bi-fonts', 'cat' => 'basic'],
                                ['id' => 'phone', 'name' => 'Phone Call', 'desc' => 'Instant phone dialer call', 'icon' => 'bi-telephone-fill', 'cat' => 'basic'],
                                ['id' => 'sms', 'name' => 'SMS Message', 'desc' => 'Pre-filled text message to phone', 'icon' => 'bi-chat-dots-fill', 'cat' => 'basic'],
                                ['id' => 'email', 'name' => 'Email Message', 'desc' => 'Direct email with subject and body', 'icon' => 'bi-envelope-fill', 'cat' => 'basic'],

                                // Personal
                                ['id' => 'vcard', 'name' => 'vCard Contact', 'desc' => 'Save complete contact directly into phonebook', 'icon' => 'bi-person-badge-fill', 'cat' => 'personal', 'popular' => true],
                                ['id' => 'wifi', 'name' => 'Wi-Fi Network', 'desc' => 'One-tap seamless Wi-Fi auto connect', 'icon' => 'bi-wifi', 'cat' => 'personal', 'popular' => true],
                                ['id' => 'whatsapp', 'name' => 'WhatsApp Chat', 'desc' => 'Direct WhatsApp conversation link', 'icon' => 'bi-whatsapp', 'cat' => 'personal'],
                                ['id' => 'location', 'name' => 'Geo Location', 'desc' => 'Latitude and longitude coordinates', 'icon' => 'bi-geo-alt-fill', 'cat' => 'personal'],
                                ['id' => 'maps', 'name' => 'Google Maps', 'desc' => 'Direct Google Maps pin or location search', 'icon' => 'bi-map-fill', 'cat' => 'personal'],
                                ['id' => 'event', 'name' => 'Calendar Event', 'desc' => 'Add appointment to digital calendar', 'icon' => 'bi-calendar-event-fill', 'cat' => 'personal'],

                                // Social Media
                                ['id' => 'social', 'name' => 'Social Profile', 'desc' => 'Instagram, YouTube, LinkedIn, X, Telegram', 'icon' => 'bi-share-fill', 'cat' => 'social', 'popular' => true],

                                // Business & Payments
                                ['id' => 'upi', 'name' => 'UPI Payment (INR)', 'desc' => 'Google Pay, PhonePe, Paytm, BHIM instant pay', 'icon' => 'bi-cash-coin', 'cat' => 'business', 'popular' => true],
                                ['id' => 'file', 'name' => 'PDF / Document', 'desc' => 'Share PDF brochure, menu, image or document', 'icon' => 'bi-file-earmark-pdf-fill', 'cat' => 'business'],
                            ];
                        @endphp

                        <div class="row g-3">
                            @foreach ($typesCatalog as $item)
                                @if ($typeCategory === 'all' || $typeCategory === $item['cat'])
                                    <div class="col-sm-6 col-md-4">
                                        <div
                                            wire:click="selectType('{{ $item['id'] }}')"
                                            class="card h-100 border p-3 rounded-3 transition-all cursor-pointer position-relative
                                                {{ $type === $item['id'] ? 'border-primary bg-primary-subtle shadow-sm' : 'bg-white hover-shadow' }}"
                                            style="cursor: pointer;"
                                        >
                                            @if ($type === $item['id'])
                                                <span class="position-absolute top-0 end-0 mt-2 me-2 badge bg-primary rounded-circle p-1">
                                                    <i class="bi bi-check-lg text-white" style="font-size: 0.75rem;"></i>
                                                </span>
                                            @elseif (!empty($item['popular']))
                                                <span class="position-absolute top-0 end-0 mt-2 me-2 badge bg-light text-primary border rounded-pill fs-8">
                                                    Popular
                                                </span>
                                            @endif

                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <div class="d-inline-flex align-items-center justify-content-center rounded-3 p-2 {{ $type === $item['id'] ? 'bg-primary text-white' : 'bg-light text-primary' }}" style="width: 36px; height: 36px;">
                                                    <i class="bi {{ $item['icon'] }} fs-5"></i>
                                                </div>
                                                <h6 class="fw-bold mb-0 text-dark">{{ $item['name'] }}</h6>
                                            </div>
                                            <p class="text-secondary small mb-0 lh-sm">{{ $item['desc'] }}</p>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        <!-- Continue Button -->
                        <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                            <button type="button" wire:click="nextStep" class="btn btn-primary px-4 py-2 d-inline-flex align-items-center gap-2 shadow-xs">
                                <span>Continue to Content</span>
                                <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- STEP 2: ENTER CONTENT FORM --}}
            @if ($step === 2)
                <div class="card shadow-sm border bg-white mb-4">
                    <div class="card-header bg-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Configure Content: {{ strtoupper($type) }}</h5>
                            <small class="text-muted">Fill in the required information for your {{ $type }} payload</small>
                        </div>
                        <div class="d-flex align-items-center gap-2" x-data="{ activeMode: @js($mode) }" x-init="$watch('$wire.mode', v => activeMode = v)">
                            <div class="btn-group btn-group-sm bg-light p-1 rounded-pill border" role="group">
                                <button type="button"
                                    @click="activeMode = 'dynamic'; $wire.set('mode', 'dynamic')"
                                    :class="activeMode === 'dynamic' ? 'btn-primary' : 'btn-light border-0 text-muted'"
                                    class="btn btn-xs px-2.5">
                                    Dynamic
                                </button>
                                <button type="button"
                                    @click="activeMode = 'static'; $wire.set('mode', 'static')"
                                    :class="activeMode === 'static' ? 'btn-primary' : 'btn-light border-0 text-muted'"
                                    class="btn btn-xs px-2.5">
                                    Static
                                </button>
                            </div>
                            <button type="button" wire:click="setStep(1)" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                                <i class="bi bi-arrow-left-short"></i>
                                <span>Change Type</span>
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <!-- General Name -->
                        <div class="mb-4">
                            <label for="name" class="form-label fw-semibold small text-dark">QR Code Title / Label <span class="text-danger">*</span></label>
                            <input type="text" id="name" wire:model.live.debounce.300ms="name" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Summer Campaign vCard">
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <small class="text-muted">Internal label for organizing in your personal library</small>
                        </div>

                        <!-- Type: URL -->
                        @if ($type === 'url')
                            <div class="mb-3">
                                <label for="url" class="form-label fw-semibold small text-dark">Website URL <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-link-45deg"></i></span>
                                    <input type="text" id="url" wire:model.live.debounce.400ms="url" class="form-control @error('url') is-invalid @enderror" placeholder="https://example.com">
                                </div>
                                @error('url') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                        <!-- Type: Plain Text -->
                        @elseif ($type === 'text')
                            <div class="mb-3">
                                <label for="text" class="form-label fw-semibold small text-dark">Text Content <span class="text-danger">*</span></label>
                                <textarea id="text" wire:model.live.debounce.400ms="text" rows="4" class="form-control @error('text') is-invalid @enderror" placeholder="Type any raw text or markdown..."></textarea>
                                @error('text') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                <div class="d-flex justify-content-between small text-muted mt-1">
                                    <span>Supports plain text, instructions, serial numbers</span>
                                    <span>{{ strlen($text) }} chars</span>
                                </div>
                            </div>

                        <!-- Type: Phone -->
                        @elseif ($type === 'phone')
                            <div class="mb-3">
                                <label for="phone" class="form-label fw-semibold small text-dark">Phone Number <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted"><i class="bi bi-telephone"></i></span>
                                    <input type="text" id="phone" wire:model.live.debounce.400ms="phone" class="form-control @error('phone') is-invalid @enderror" placeholder="+91 98765 43210">
                                </div>
                                @error('phone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                        <!-- Type: SMS -->
                        @elseif ($type === 'sms')
                            <div class="mb-3">
                                <label for="smsPhone" class="form-label fw-semibold small text-dark">Recipient Phone <span class="text-danger">*</span></label>
                                <input type="text" id="smsPhone" wire:model.live.debounce.400ms="smsPhone" class="form-control @error('smsPhone') is-invalid @enderror" placeholder="+91 98765 43210">
                                @error('smsPhone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="smsMessage" class="form-label fw-semibold small text-dark">Pre-filled Message</label>
                                <textarea id="smsMessage" wire:model.live.debounce.400ms="smsMessage" rows="3" class="form-control" placeholder="Hello, I want to book an appointment..."></textarea>
                            </div>

                        <!-- Type: Email -->
                        @elseif ($type === 'email')
                            <div class="mb-3">
                                <label for="emailAddress" class="form-label fw-semibold small text-dark">Recipient Email <span class="text-danger">*</span></label>
                                <input type="email" id="emailAddress" wire:model.live.debounce.400ms="emailAddress" class="form-control @error('emailAddress') is-invalid @enderror" placeholder="contact@domain.com">
                                @error('emailAddress') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="emailSubject" class="form-label fw-semibold small text-dark">Subject Line</label>
                                <input type="text" id="emailSubject" wire:model.live.debounce.400ms="emailSubject" class="form-control" placeholder="Product Inquiry">
                            </div>
                            <div class="mb-3">
                                <label for="emailBody" class="form-label fw-semibold small text-dark">Default Body Text</label>
                                <textarea id="emailBody" wire:model.live.debounce.400ms="emailBody" rows="3" class="form-control" placeholder="Hello..."></textarea>
                            </div>

                        <!-- Type: Wi-Fi -->
                        @elseif ($type === 'wifi')
                            <div class="mb-3">
                                <label for="wifiSsid" class="form-label fw-semibold small text-dark">Network SSID (Name) <span class="text-danger">*</span></label>
                                <input type="text" id="wifiSsid" wire:model.live.debounce.400ms="wifiSsid" class="form-control @error('wifiSsid') is-invalid @enderror" placeholder="Home-Network-5G">
                                @error('wifiSsid') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="wifiEncryption" class="form-label fw-semibold small text-dark">Encryption Type</label>
                                    <select id="wifiEncryption" wire:model.live="wifiEncryption" class="form-select">
                                        <option value="WPA">WPA / WPA2 / WPA3 (Default)</option>
                                        <option value="WEP">WEP (Legacy)</option>
                                        <option value="nopass">None (Open Network)</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="wifiPassword" class="form-label fw-semibold small text-dark">Network Password</label>
                                    <input type="text" id="wifiPassword" wire:model.live.debounce.400ms="wifiPassword" class="form-control" placeholder="Wi-Fi Password" @disabled($wifiEncryption === 'nopass')>
                                </div>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="wifiHidden" wire:model.live="wifiHidden">
                                <label class="form-check-label small text-secondary" for="wifiHidden">
                                    This network is hidden (SSID broadcast disabled)
                                </label>
                            </div>

                        <!-- Type: vCard -->
                        @elseif ($type === 'vcard')
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="vcardFirstName" class="form-label fw-semibold small text-dark">First Name <span class="text-danger">*</span></label>
                                    <input type="text" id="vcardFirstName" wire:model.live.debounce.400ms="vcardFirstName" class="form-control @error('vcardFirstName') is-invalid @enderror" placeholder="Jane">
                                    @error('vcardFirstName') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="vcardLastName" class="form-label fw-semibold small text-dark">Last Name</label>
                                    <input type="text" id="vcardLastName" wire:model.live.debounce.400ms="vcardLastName" class="form-control" placeholder="Doe">
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="vcardOrganization" class="form-label fw-semibold small text-dark">Company / Organization</label>
                                    <input type="text" id="vcardOrganization" wire:model.live.debounce.400ms="vcardOrganization" class="form-control" placeholder="Acme Studio">
                                </div>
                                <div class="col-md-6">
                                    <label for="vcardTitle" class="form-label fw-semibold small text-dark">Job Title</label>
                                    <input type="text" id="vcardTitle" wire:model.live.debounce.400ms="vcardTitle" class="form-control" placeholder="Managing Director">
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="vcardPhoneMobile" class="form-label fw-semibold small text-dark">Mobile Phone</label>
                                    <input type="text" id="vcardPhoneMobile" wire:model.live.debounce.400ms="vcardPhoneMobile" class="form-control" placeholder="+91 98765 43210">
                                </div>
                                <div class="col-md-6">
                                    <label for="vcardEmail" class="form-label fw-semibold small text-dark">Email Address</label>
                                    <input type="email" id="vcardEmail" wire:model.live.debounce.400ms="vcardEmail" class="form-control" placeholder="jane@example.com">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="vcardWebsite" class="form-label fw-semibold small text-dark">Website URL</label>
                                <input type="text" id="vcardWebsite" wire:model.live.debounce.400ms="vcardWebsite" class="form-control" placeholder="https://example.com">
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label for="vcardCity" class="form-label fw-semibold small text-dark">City</label>
                                    <input type="text" id="vcardCity" wire:model.live.debounce.400ms="vcardCity" class="form-control" placeholder="Surat">
                                </div>
                                <div class="col-md-4">
                                    <label for="vcardState" class="form-label fw-semibold small text-dark">State</label>
                                    <input type="text" id="vcardState" wire:model.live.debounce.400ms="vcardState" class="form-control" placeholder="Gujarat">
                                </div>
                                <div class="col-md-4">
                                    <label for="vcardCountry" class="form-label fw-semibold small text-dark">Country</label>
                                    <input type="text" id="vcardCountry" wire:model.live.debounce.400ms="vcardCountry" class="form-control" placeholder="India">
                                </div>
                            </div>

                        <!-- Type: WhatsApp -->
                        @elseif ($type === 'whatsapp')
                            <div class="mb-3">
                                <label for="whatsappPhone" class="form-label fw-semibold small text-dark">WhatsApp Number (with country code) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-success"><i class="bi bi-whatsapp"></i></span>
                                    <input type="text" id="whatsappPhone" wire:model.live.debounce.400ms="whatsappPhone" class="form-control @error('whatsappPhone') is-invalid @enderror" placeholder="919876543210">
                                </div>
                                @error('whatsappPhone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="mb-3">
                                <label for="whatsappMessage" class="form-label fw-semibold small text-dark">Pre-filled Chat Message</label>
                                <textarea id="whatsappMessage" wire:model.live.debounce.400ms="whatsappMessage" rows="3" class="form-control" placeholder="Hello! I would like to inquire about..."></textarea>
                            </div>

                        <!-- Type: UPI Payment -->
                        @elseif ($type === 'upi')
                            <div class="p-3 mb-3 rounded-3 bg-light border">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <i class="bi bi-currency-rupee text-primary fs-5"></i>
                                    <span class="fw-bold text-dark">Instant UPI Payment (INR)</span>
                                </div>
                                <small class="text-muted">Compatible with GPay, PhonePe, Paytm, BHIM, Cred, and all UPI banking apps.</small>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="upiVpa" class="form-label fw-semibold small text-dark">UPI ID / VPA <span class="text-danger">*</span></label>
                                    <input type="text" id="upiVpa" wire:model.live.debounce.400ms="upiVpa" class="form-control @error('upiVpa') is-invalid @enderror" placeholder="username@upi">
                                    @error('upiVpa') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="upiPayeeName" class="form-label fw-semibold small text-dark">Payee Display Name</label>
                                    <input type="text" id="upiPayeeName" wire:model.live.debounce.400ms="upiPayeeName" class="form-control" placeholder="Store Name">
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="upiAmount" class="form-label fw-semibold small text-dark">Fixed Amount (₹, optional)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted">₹</span>
                                        <input type="number" step="0.01" id="upiAmount" wire:model.live.debounce.400ms="upiAmount" class="form-control" placeholder="Leave empty for payer choice">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="upiNote" class="form-label fw-semibold small text-dark">Payment Note / Remark</label>
                                    <input type="text" id="upiNote" wire:model.live.debounce.400ms="upiNote" class="form-control" placeholder="Invoice #1042">
                                </div>
                            </div>

                        <!-- Type: Maps / Location -->
                        @elseif ($type === 'location' || $type === 'maps')
                            <div class="mb-3">
                                <label for="locationQuery" class="form-label fw-semibold small text-dark">Location Query / Address <span class="text-danger">*</span></label>
                                <input type="text" id="locationQuery" wire:model.live.debounce.400ms="locationQuery" class="form-control @error('locationQuery') is-invalid @enderror" placeholder="e.g. Surat, Gujarat, India">
                                @error('locationQuery') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="locationLat" class="form-label fw-semibold small text-dark">Latitude (optional)</label>
                                    <input type="text" id="locationLat" wire:model.live.debounce.400ms="locationLat" class="form-control" placeholder="21.1702">
                                </div>
                                <div class="col-md-6">
                                    <label for="locationLng" class="form-label fw-semibold small text-dark">Longitude (optional)</label>
                                    <input type="text" id="locationLng" wire:model.live.debounce.400ms="locationLng" class="form-control" placeholder="72.8311">
                                </div>
                            </div>

                        <!-- Type: Calendar Event -->
                        @elseif ($type === 'event')
                            <div class="mb-3">
                                <label for="eventTitle" class="form-label fw-semibold small text-dark">Event Title <span class="text-danger">*</span></label>
                                <input type="text" id="eventTitle" wire:model.live.debounce.400ms="eventTitle" class="form-control @error('eventTitle') is-invalid @enderror" placeholder="Product Launch Meetup">
                                @error('eventTitle') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="eventStartDate" class="form-label fw-semibold small text-dark">Start Date &amp; Time <span class="text-danger">*</span></label>
                                    <input type="datetime-local" id="eventStartDate" wire:model.live="eventStartDate" class="form-control @error('eventStartDate') is-invalid @enderror">
                                    @error('eventStartDate') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="eventEndDate" class="form-label fw-semibold small text-dark">End Date &amp; Time</label>
                                    <input type="datetime-local" id="eventEndDate" wire:model.live="eventEndDate" class="form-control">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="eventLocation" class="form-label fw-semibold small text-dark">Event Location / URL</label>
                                <input type="text" id="eventLocation" wire:model.live.debounce.400ms="eventLocation" class="form-control" placeholder="Conference Hall or Zoom URL">
                            </div>

                        <!-- Type: Social Media -->
                        @elseif ($type === 'social')
                            <div class="row g-3 mb-3">
                                <div class="col-md-5">
                                    <label for="socialPlatform" class="form-label fw-semibold small text-dark">Social Platform <span class="text-danger">*</span></label>
                                    <select id="socialPlatform" wire:model.live="socialPlatform" class="form-select">
                                        <option value="instagram">Instagram</option>
                                        <option value="facebook">Facebook</option>
                                        <option value="youtube">YouTube</option>
                                        <option value="linkedin">LinkedIn</option>
                                        <option value="x">X / Twitter</option>
                                        <option value="telegram">Telegram</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label for="socialHandle" class="form-label fw-semibold small text-dark">Handle or Profile URL <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted">@</span>
                                        <input type="text" id="socialHandle" wire:model.live.debounce.400ms="socialHandle" class="form-control @error('socialHandle') is-invalid @enderror" placeholder="username">
                                    </div>
                                    @error('socialHandle') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                </div>
                            </div>

                        <!-- Type: PDF / Image / Document File -->
                        @elseif (in_array($type, ['pdf', 'image', 'document', 'file']))
                            <div class="mb-3">
                                <label for="fileUploadInput" class="form-label fw-semibold small text-dark">
                                    Upload File (PDF, Image, or Document) <span class="text-danger">*</span>
                                </label>
                                <input type="file" id="fileUploadInput" wire:model="fileUpload" class="form-control @error('fileUpload') is-invalid @enderror" accept=".pdf,.jpg,.jpeg,.png,.webp,.svg,.doc,.docx,.xls,.xlsx,.txt">
                                @error('fileUpload') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                <div wire:loading wire:target="fileUpload" class="text-primary small mt-1">
                                    <span class="spinner-border spinner-border-sm me-1"></span> Uploading &amp; preparing file...
                                </div>
                                <small class="text-muted fs-9 mt-1 d-block">
                                    Allowed formats: PDF, JPEG, PNG, WebP, SVG, Word, Excel, Text (Max 25MB). Controlled file URLs ensure safety and tracking.
                                </small>
                            </div>
                        @endif

                        <!-- Wizard Step Actions -->
                        <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                            <button type="button" wire:click="prevStep" class="btn btn-outline-secondary px-3 py-2 d-inline-flex align-items-center gap-1.5">
                                <i class="bi bi-arrow-left"></i>
                                <span>Back</span>
                            </button>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" wire:click="saveQrCode" class="btn btn-outline-success px-3 py-2 d-inline-flex align-items-center gap-1.5 shadow-xs">
                                    <i class="bi bi-check2-circle"></i>
                                    <span>Quick Generate QR</span>
                                </button>
                                <button type="button" wire:click="nextStep" class="btn btn-primary px-4 py-2 d-inline-flex align-items-center gap-1.5 shadow-xs">
                                    <span>Continue to Design</span>
                                    <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- STEP 3: DESIGN & STYLE STUDIO --}}
            @if ($step === 3)
                <div class="card shadow-sm border bg-white mb-4">
                    <div class="card-header bg-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom">
                        <div>
                            <h5 class="fw-bold text-dark mb-0">Design Studio &amp; Customization</h5>
                            <small class="text-muted">Personalize colors, module geometry, center logo, frames and typography</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" wire:click="resetDesign" class="btn btn-xs btn-outline-secondary py-1 px-2.5 d-inline-flex align-items-center gap-1" title="Reset all design attributes to default">
                                <i class="bi bi-arrow-counterclockwise"></i>
                                <span>Reset Design</span>
                            </button>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <!-- Presets & Saved Templates Bar -->
                        <div class="mb-4 p-3 bg-light rounded-3 border">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <span class="small fw-bold text-dark"><i class="bi bi-palette-fill text-primary me-1"></i>Curated Design Presets</span>
                                <button type="button" class="btn btn-xs btn-outline-primary py-0.5 px-2" data-bs-toggle="collapse" data-bs-target="#saveTemplateBox">
                                    <i class="bi bi-bookmark-plus me-1"></i>Save as Template
                                </button>
                            </div>
                            
                            <!-- Preset Buttons -->
                            <div class="d-flex flex-wrap gap-2 mb-2">
                                @foreach ($presets as $key => $preset)
                                    <button
                                        type="button"
                                        wire:click="applyPreset('{{ $key }}')"
                                        class="btn btn-sm btn-white border shadow-xs d-inline-flex align-items-center gap-1.5 py-1 px-2.5 rounded-pill"
                                    >
                                        <span class="rounded-circle d-inline-block" style="width: 12px; height: 12px; background: {{ $preset['foreground_color'] }};"></span>
                                        <span class="fs-8 fw-semibold">{{ $preset['name'] }}</span>
                                    </button>
                                @endforeach
                            </div>

                            <!-- User Saved Templates (if any) -->
                            @if ($userTemplates->count() > 0)
                                <div class="mt-2 pt-2 border-top">
                                    <small class="text-muted fw-semibold d-block mb-1 fs-8">My Saved Templates:</small>
                                    <div class="d-flex flex-wrap gap-1.5">
                                        @foreach ($userTemplates as $tpl)
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" wire:click="applyUserTemplate({{ $tpl->id }})" class="btn btn-xs btn-outline-dark py-0.5 px-2">
                                                    {{ $tpl->name }}
                                                </button>
                                                <button type="button" wire:click="deleteUserTemplate({{ $tpl->id }})" class="btn btn-xs btn-outline-danger py-0.5 px-1.5" title="Delete template">
                                                    &times;
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Save Template Inline Box -->
                            <div class="collapse mt-3" id="saveTemplateBox" wire:ignore.self>
                                <div class="p-3 bg-white rounded-3 border">
                                    <h6 class="fs-8 fw-bold text-dark mb-2">Save Active Configuration as Reusable Template</h6>
                                    <div class="row g-2">
                                        <div class="col-sm-5">
                                            <input type="text" wire:model="saveTemplateName" class="form-control form-control-sm" placeholder="Template Name (e.g. Dark Minimal)">
                                        </div>
                                        <div class="col-sm-5">
                                            <input type="text" wire:model="saveTemplateDesc" class="form-control form-control-sm" placeholder="Description (optional)">
                                        </div>
                                        <div class="col-sm-2">
                                            <button type="button" wire:click="saveAsTemplate" class="btn btn-sm btn-primary w-100">Save</button>
                                        </div>
                                    </div>
                                    @if (session()->has('template_success'))
                                        <div class="text-success small mt-1 fs-8"><i class="bi bi-check-lg me-1"></i>{{ session('template_success') }}</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- 1. Colors & Contrast -->
                        <h6 class="fw-bold text-dark mb-3"><i class="bi bi-paint-bucket me-1.5 text-primary"></i>1. Colors &amp; Contrast</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-sm-4">
                                <label for="foregroundColor" class="form-label small fw-semibold text-dark">Foreground (Modules)</label>
                                <div class="input-group">
                                    <input type="color" id="foregroundColor" wire:model.live="foregroundColor" class="form-control form-control-color" style="width: 48px;">
                                    <input type="text" wire:model.live.debounce.300ms="foregroundColor" class="form-control font-monospace text-uppercase" maxlength="7">
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <label for="backgroundColor" class="form-label small fw-semibold text-dark">Background</label>
                                <div class="input-group">
                                    <input type="color" id="backgroundColor" wire:model.live="backgroundColor" class="form-control form-control-color" style="width: 48px;" @disabled($transparentBg)>
                                    <input type="text" wire:model.live.debounce.300ms="backgroundColor" class="form-control font-monospace text-uppercase" maxlength="7" @disabled($transparentBg)>
                                </div>
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="transparentBg" wire:model.live="transparentBg">
                                    <label class="form-check-label small text-secondary" for="transparentBg">Transparent background</label>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <label for="eyeColor" class="form-label small fw-semibold text-dark">Corner Eyes Color (Optional)</label>
                                <div class="input-group">
                                    <input type="color" id="eyeColor" wire:model.live="eyeColor" class="form-control form-control-color" style="width: 48px;">
                                    <input type="text" wire:model.live.debounce.300ms="eyeColor" class="form-control font-monospace text-uppercase" placeholder="Same as module" maxlength="7">
                                </div>
                                <span class="fs-8 text-muted mt-1 d-block">Leave blank to match foreground</span>
                            </div>
                        </div>

                        <!-- 2. Shapes & Geometry -->
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-grid-3x3-gap-fill me-1.5 text-primary"></i>2. Geometry &amp; Module Shapes</h6>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fs-9 px-2.5 py-1">8 Patterns · 8 Eye Styles</span>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-dark d-flex align-items-center justify-content-between mb-2">
                                <span>Module Pattern</span>
                                <span class="text-muted fw-normal fs-9">Choose how QR data dots look</span>
                            </label>
                            <div class="row row-cols-2 row-cols-sm-4 g-2">
                                @php
                                    $moduleOptions = [
                                        'square' => ['label' => 'Classic', 'svg' => '<rect x="3" y="3" width="11" height="11"/><rect x="18" y="3" width="11" height="11"/><rect x="3" y="18" width="11" height="11"/><rect x="18" y="18" width="11" height="11"/>'],
                                        'rounded' => ['label' => 'Rounded', 'svg' => '<rect x="3" y="3" width="11" height="11" rx="3.2"/><rect x="18" y="3" width="11" height="11" rx="3.2"/><rect x="3" y="18" width="11" height="11" rx="3.2"/><rect x="18" y="18" width="11" height="11" rx="3.2"/>'],
                                        'extra-rounded' => ['label' => 'Fluid', 'svg' => '<path d="M4 9C4 5 7 3 11 3H21C25 3 28 5 28 9C28 13 25 14 21 14H15C14 14 14 18 14 21C14 25 12 28 8 28C5 28 3 25 3 21V11C3 10 3.5 9.5 4 9ZM19 19H27V27H19V19Z"/>'],
                                        'dots' => ['label' => 'Dots', 'svg' => '<circle cx="8.5" cy="8.5" r="5"/><circle cx="23.5" cy="8.5" r="5"/><circle cx="8.5" cy="23.5" r="5"/><circle cx="23.5" cy="23.5" r="5"/>'],
                                        'classy' => ['label' => 'Classy', 'svg' => '<path d="M3 3H9.5A4.5 4.5 0 0 1 14 7.5V14H7.5A4.5 4.5 0 0 1 3 9.5V3ZM18 3H24.5A4.5 4.5 0 0 1 29 7.5V14H22.5A4.5 4.5 0 0 1 18 9.5V3ZM3 18H9.5A4.5 4.5 0 0 1 14 22.5V29H7.5A4.5 4.5 0 0 1 3 24.5V18ZM18 18H24.5A4.5 4.5 0 0 1 29 22.5V29H22.5A4.5 4.5 0 0 1 18 24.5V18Z"/>'],
                                        'diamond' => ['label' => 'Diamond', 'svg' => '<polygon points="8.5,2.5 14.5,8.5 8.5,14.5 2.5,8.5"/><polygon points="23.5,2.5 29.5,8.5 23.5,14.5 17.5,8.5"/><polygon points="8.5,17.5 14.5,23.5 8.5,29.5 2.5,23.5"/><polygon points="23.5,17.5 29.5,23.5 23.5,29.5 17.5,23.5"/>'],
                                        'star' => ['label' => 'Sparkle', 'svg' => '<polygon points="8.5,2 10.7,6.3 15,8.5 10.7,10.7 8.5,15 6.3,10.7 2,8.5 6.3,6.3"/><polygon points="23.5,2 25.7,6.3 30,8.5 25.7,10.7 23.5,15 21.3,10.7 17,8.5 21.3,6.3"/><polygon points="8.5,17 10.7,21.3 15,23.5 10.7,25.7 8.5,30 6.3,25.7 2,23.5 6.3,21.3"/><polygon points="23.5,17 25.7,21.3 30,23.5 25.7,25.7 23.5,30 21.3,25.7 17,23.5 21.3,21.3"/>'],
                                        'bars-h' => ['label' => 'Bars', 'svg' => '<rect x="3" y="4" width="26" height="6.5" rx="3.25"/><rect x="3" y="13" width="15" height="6.5" rx="3.25"/><rect x="21" y="13" width="8" height="6.5" rx="3.25"/><rect x="10" y="22" width="19" height="6.5" rx="3.25"/>'],
                                    ];
                                @endphp
                                @foreach($moduleOptions as $shapeKey => $meta)
                                    <div class="col">
                                        <button type="button"
                                                wire:click="$set('moduleShape', '{{ $shapeKey }}')"
                                                class="btn btn-sm w-100 py-2.5 px-2 border rounded-3 d-flex flex-column align-items-center justify-content-center gap-1 {{ $moduleShape === $shapeKey ? 'btn-primary shadow-sm border-primary' : 'btn-light bg-white text-dark' }}">
                                            <svg width="28" height="28" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true">
                                                {!! $meta['svg'] !!}
                                            </svg>
                                            <span class="fw-semibold fs-9">{{ $meta['label'] }}</span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-dark d-flex align-items-center justify-content-between mb-2">
                                <span>Corner Eye Style</span>
                                <span class="text-muted fw-normal fs-9">Customize the 3 corner finder eyes</span>
                            </label>
                            <div class="row row-cols-2 row-cols-sm-4 g-2">
                                @php
                                    $eyeOptions = [
                                        'square' => ['label' => 'Square', 'svg' => '<path fill-rule="evenodd" d="M3 3H29V29H3V3ZM7.5 7.5V24.5H24.5V7.5H7.5Z"/><rect x="11" y="11" width="10" height="10"/>'],
                                        'soft-rounded' => ['label' => 'Squircle', 'svg' => '<path fill-rule="evenodd" d="M9 3H23A6 6 0 0 1 29 9V23A6 6 0 0 1 23 29H9A6 6 0 0 1 3 23V9A6 6 0 0 1 9 3ZM10.5 7.5A3 3 0 0 0 7.5 10.5V21.5A3 3 0 0 0 10.5 24.5H21.5A3 3 0 0 0 24.5 21.5V10.5A3 3 0 0 0 21.5 7.5H10.5Z"/><rect x="11" y="11" width="10" height="10" rx="3"/>'],
                                        'circle' => ['label' => 'Circle', 'svg' => '<path fill-rule="evenodd" d="M16 3A13 13 0 1 1 15.99 3ZM16 7.5A8.5 8.5 0 1 0 16.01 7.5Z"/><circle cx="16" cy="16" r="5"/>'],
                                        'rounded' => ['label' => 'Drop', 'svg' => '<path fill-rule="evenodd" d="M3 29V15A12 12 0 0 1 15 3H29V29H3ZM16 7.5A8.5 8.5 0 1 0 16.01 7.5Z"/><circle cx="16" cy="16" r="5"/>'],
                                        'leaf' => ['label' => 'Leaf', 'svg' => '<path fill-rule="evenodd" d="M12 3H29V20A9 9 0 0 1 20 29H3V12A9 9 0 0 1 12 3ZM12.5 7.5A5 5 0 0 0 7.5 12.5V24.5H19.5A5 5 0 0 0 24.5 19.5V7.5H12.5Z"/><path d="M14.5 11H21V17.5A3.5 3.5 0 0 1 17.5 21H11V14.5A3.5 3.5 0 0 1 14.5 11Z"/>'],
                                        'diamond' => ['label' => 'Diamond', 'svg' => '<path fill-rule="evenodd" d="M10 3H22L29 10V22L22 29H10L3 22V10L10 3ZM11.5 7.5L7.5 11.5V20.5L11.5 24.5H20.5L24.5 20.5V11.5L20.5 7.5H11.5Z"/><polygon points="16,10.5 21.5,16 16,21.5 10.5,16"/>'],
                                        'dot-box' => ['label' => 'Box + Dot', 'svg' => '<path fill-rule="evenodd" d="M3 3H29V29H3V3ZM7.5 7.5V24.5H24.5V7.5H7.5Z"/><circle cx="16" cy="16" r="5"/>'],
                                        'shield' => ['label' => 'Tech', 'svg' => '<path fill-rule="evenodd" d="M7.5 3H24.5L29 7.5V24.5L24.5 29H7.5L3 24.5V7.5L7.5 3ZM9.5 7.5L7.5 9.5V22.5L9.5 24.5H22.5L24.5 22.5V9.5L22.5 7.5H9.5Z"/><polygon points="13,11 19,11 21,13 21,19 19,21 13,21 11,19 11,13"/>'],
                                    ];
                                @endphp
                                @foreach($eyeOptions as $eyeKey => $meta)
                                    <div class="col">
                                        <button type="button"
                                                wire:click="$set('eyeShape', '{{ $eyeKey }}')"
                                                class="btn btn-sm w-100 py-2.5 px-2 border rounded-3 d-flex flex-column align-items-center justify-content-center gap-1 {{ $eyeShape === $eyeKey ? 'btn-primary shadow-sm border-primary' : 'btn-light bg-white text-dark' }}">
                                            <svg width="28" height="28" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true">
                                                {!! $meta['svg'] !!}
                                            </svg>
                                            <span class="fw-semibold fs-9">{{ $meta['label'] }}</span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- 3. Center Logo Placement -->
                        <h6 class="fw-bold text-dark mb-3"><i class="bi bi-image me-1.5 text-primary"></i>3. Center Logo Placement</h6>
                        <div class="p-3 bg-light rounded-3 border mb-4">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-7">
                                    <label class="form-label small fw-semibold text-dark mb-1">Upload Brand Logo</label>
                                    <input type="file" wire:model="logoFile" accept="image/png,image/jpeg,image/svg+xml,image/webp" class="form-control form-control-sm">
                                    <div wire:loading wire:target="logoFile" class="text-primary small mt-1">
                                        <span class="spinner-border spinner-border-sm me-1"></span>Uploading logo...
                                    </div>
                                    <small class="text-muted fs-8 d-block mt-1">
                                        Supports PNG, JPG, SVG, WebP (Max 2MB). Automatically upgrades Error Correction to Level H (30%).
                                    </small>
                                </div>
                                <div class="col-md-5">
                                    @if ($logoPath)
                                        <div class="d-flex align-items-center gap-2 p-2 bg-white rounded-3 border">
                                            <img src="{{ Storage::disk(config('qrmaster.storage.disk', 'public'))->url($logoPath) }}" alt="Logo" style="width: 44px; height: 44px; object-fit: contain;" class="rounded border p-1">
                                            <div class="flex-grow-1">
                                                <div class="fw-bold fs-8 text-dark text-truncate">Active Logo</div>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle fs-8">EC Level H</span>
                                            </div>
                                            <button type="button" wire:click="removeLogo" class="btn btn-xs btn-outline-danger py-1 px-2" title="Remove Logo">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    @else
                                        <div class="text-center p-3 text-muted border border-dashed rounded-3 fs-8 bg-white">
                                            <i class="bi bi-cloud-upload fs-4 d-block text-secondary mb-1"></i>
                                            <span>No custom logo selected</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @if ($logoPath)
                                <div class="mt-3 pt-3 border-top">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="logoSizePercent" class="form-label small fw-semibold text-dark mb-0">Logo Scale (% of QR Size)</label>
                                        <span class="badge bg-primary fs-8">{{ $logoSizePercent }}%</span>
                                    </div>
                                    <input type="range" id="logoSizePercent" wire:model.live="logoSizePercent" min="15" max="30" step="1" class="form-range">
                                    <div class="d-flex justify-content-between text-muted fs-8">
                                        <span>15% (Compact)</span>
                                        <span>20% (Standard)</span>
                                        <span>30% (Max Safe Size)</span>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- 4. Frames & Typography -->
                        <h6 class="fw-bold text-dark mb-3"><i class="bi bi-aspect-ratio me-1.5 text-primary"></i>4. Visual Frames &amp; Typography</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold text-dark">Frame Layout</label>
                                <select wire:model.live="frameType" class="form-select form-select-sm">
                                    <option value="none">No Frame (Clean)</option>
                                    <option value="scan_me">Bottom CTA Badge ("SCAN ME")</option>
                                    <option value="top_banner">Top Header Banner</option>
                                    <option value="card">Modern Showcase Card</option>
                                </select>
                            </div>
                            @if ($frameType !== 'none')
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-dark">Call-To-Action Text</label>
                                    <input type="text" wire:model.live.debounce.300ms="frameText" class="form-control form-control-sm" placeholder="SCAN ME" maxlength="30">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-dark">Banner Color</label>
                                    <div class="input-group input-group-sm">
                                        <input type="color" wire:model.live="frameBgColor" class="form-control form-control-color" style="width: 40px;">
                                        <input type="text" wire:model.live.debounce.300ms="frameBgColor" class="form-control font-monospace" maxlength="7">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-dark">Frame Font</label>
                                    <select wire:model.live="frameFont" class="form-select form-select-sm">
                                        <option value="Inter, -apple-system, sans-serif">Inter (Clean Modern)</option>
                                        <option value="Poppins, sans-serif">Poppins (Geometric)</option>
                                        <option value="monospace">Courier (Monospace)</option>
                                    </select>
                                </div>
                            @endif
                        </div>

                        <!-- 5. Error Correction & Margins -->
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="errorCorrection" class="form-label small fw-semibold text-dark">Error Correction Level</label>
                                <select id="errorCorrection" wire:model.live="errorCorrection" class="form-select form-select-sm" @disabled($logoPath !== null)>
                                    <option value="L">Level L (7% recovery, smallest matrix)</option>
                                    <option value="M">Level M (15% recovery, recommended)</option>
                                    <option value="Q">Level Q (25% recovery, high durability)</option>
                                    <option value="H">Level H (30% recovery, best with logos)</option>
                                </select>
                                @if ($logoPath)
                                    <small class="text-primary fs-8 mt-1 d-block"><i class="bi bi-info-circle me-1"></i>Locked to H (30%) because center logo is active.</small>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label for="margin" class="form-label small fw-semibold text-dark">Quiet Zone Margin (Modules)</label>
                                <select id="margin" wire:model.live="margin" class="form-select form-select-sm">
                                    <option value="1">1 Module (Compact)</option>
                                    <option value="2">2 Modules (Standard Recommended)</option>
                                    <option value="4">4 Modules (Standard QR Print Specification)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Wizard Step Actions -->
                        <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                            <button type="button" wire:click="prevStep" class="btn btn-outline-secondary px-3 py-2 d-inline-flex align-items-center gap-1.5">
                                <i class="bi bi-arrow-left"></i>
                                <span>Back</span>
                            </button>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" wire:click="saveQrCode" class="btn btn-success px-3 py-2 d-inline-flex align-items-center gap-1.5 shadow-xs">
                                    <i class="bi bi-check2-circle"></i>
                                    <span>Save &amp; Generate QR</span>
                                </button>
                                <button type="button" wire:click="nextStep" class="btn btn-primary px-4 py-2 d-inline-flex align-items-center gap-1.5 shadow-xs">
                                    <span>Review Preview</span>
                                    <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- STEP 4: PREVIEW & VERIFY --}}
            @if ($step === 4)
                <div class="card shadow-sm border bg-white mb-4">
                    <div class="card-header bg-white py-3 px-4 border-bottom">
                        <h5 class="fw-bold text-dark mb-0">Review &amp; Verify</h5>
                        <small class="text-muted">Confirm details before saving into your personal studio library</small>
                    </div>

                    <div class="card-body p-4">
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <div class="p-3 bg-light rounded-3 border">
                                    <small class="text-muted d-block mb-1">QR Title</small>
                                    <div class="fw-bold text-dark">{{ $name }}</div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-3 bg-light rounded-3 border">
                                    <small class="text-muted d-block mb-1">Format &amp; Mode</small>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-primary rounded-pill px-2.5">{{ strtoupper($type) }}</span>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5">{{ strtoupper($mode) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Encoded Payload Inspection Card -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-dark">Exact Encoded QR Payload</label>
                            <div class="p-3 bg-light rounded-3 border font-monospace small text-break text-secondary" style="max-height: 140px; overflow-y: auto;">
                                {{ $payload }}
                            </div>
                            <small class="text-muted mt-1 d-block">
                                <i class="bi bi-shield-check text-success me-1"></i>Valid UTF-8 format &middot; {{ strlen($payload) }} characters encoded
                            </small>
                        </div>

                        <!-- Save & Finish Button -->
                        <div class="d-flex justify-content-between pt-3 border-top">
                            <button type="button" wire:click="prevStep" class="btn btn-outline-secondary px-3 py-2 d-inline-flex align-items-center gap-1.5">
                                <i class="bi bi-arrow-left"></i>
                                <span>Adjust Design</span>
                            </button>
                            <button type="button" wire:click="saveQrCode" class="btn btn-success px-4 py-2 d-inline-flex align-items-center gap-2 shadow-sm fw-semibold">
                                <i class="bi bi-cloud-arrow-up-fill"></i>
                                <span>Save &amp; Continue to Download</span>
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- STEP 5: DOWNLOAD & SUCCESS HUB --}}
            @if ($step === 5)
                <div class="card shadow-sm border bg-white mb-4">
                    <div class="card-body p-4 p-md-5 text-center">
                        <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-circle p-3 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-check-circle-fill fs-2"></i>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">QR Code Created Successfully!</h4>
                        <p class="text-secondary mb-3">
                            @if ($mode === 'dynamic')
                                Your <span class="badge bg-primary rounded-pill px-2.5 py-1">Dynamic Trackable QR</span> <strong>{{ $name }}</strong> is ready! Scans will be tracked and graphed in your analytics in real-time.
                            @else
                                Your <span class="badge bg-secondary rounded-pill px-2.5 py-1">Static QR</span> <strong>{{ $name }}</strong> is ready for instant offline download and printing.
                            @endif
                        </p>

                        @if ($mode === 'dynamic' && $savedPublicId)
                            <div wire:poll.2s class="p-3.5 bg-light rounded-4 border mb-4 text-start" style="max-width: 600px; margin: 0 auto;">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                    <span class="fs-8 fw-bold text-dark"><i class="bi bi-broadcast text-primary me-1"></i> Public Scan Redirect URL:</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle fs-9 d-inline-flex align-items-center gap-1">
                                        <span class="rounded-circle bg-success d-inline-block" style="width: 6px; height: 6px;"></span>
                                        Live Scan Tracking Active
                                    </span>
                                </div>
                                <div class="font-monospace small text-primary fw-bold text-truncate mb-3">
                                    {{ $savedQrLiveStats['redirect_url'] ?? url('/r/' . $savedPublicId) }}
                                </div>

                                <!-- Real-Time Live Scan Counter Box -->
                                <div class="row g-2 mb-3">
                                    <div class="col-6">
                                        <div class="bg-white rounded-3 border p-2.5 text-center shadow-xs">
                                            <div class="fs-9 text-muted text-uppercase fw-bold">Total Scans</div>
                                            <div class="h4 fw-bold text-primary mb-0">{{ number_format($savedQrLiveStats['scan_count'] ?? 0) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bg-white rounded-3 border p-2.5 text-center shadow-xs">
                                            <div class="fs-9 text-muted text-uppercase fw-bold">Unique People</div>
                                            <div class="h4 fw-bold text-success mb-0">{{ number_format($savedQrLiveStats['unique_people'] ?? 0) }}</div>
                                        </div>
                                    </div>
                                </div>

                                @if (!empty($savedQrLiveStats['latest_scan']))
                                    <div class="p-2 bg-white rounded-3 border mb-3 fs-8 d-flex align-items-center justify-content-between">
                                        <span class="text-success fw-semibold">
                                            <i class="bi bi-check-circle-fill me-1"></i>
                                            Last Scan: {{ $savedQrLiveStats['latest_scan']['device'] }} &middot; {{ $savedQrLiveStats['latest_scan']['os'] }} &middot; {{ $savedQrLiveStats['latest_scan']['browser'] }}
                                            @if ($savedQrLiveStats['latest_scan']['country'])
                                                ({{ $savedQrLiveStats['latest_scan']['country'] }})
                                            @endif
                                        </span>
                                        <small class="text-muted">{{ $savedQrLiveStats['latest_scan']['time_ago'] }}</small>
                                    </div>
                                @endif

                                @if (str_contains(url('/'), '127.0.0.1') || str_contains(url('/'), 'localhost'))
                                    <div class="p-2 bg-warning-subtle border border-warning-subtle rounded-3 mb-3 fs-9 text-dark">
                                        <i class="bi bi-phone me-1 text-warning-emphasis"></i>
                                        <strong>Localhost Note:</strong> This QR encodes <code>127.0.0.1</code> (only accessible on this PC). Use "Test Scan Link" below on this PC, or scan on <strong>qrmaster.onrender.com</strong> with your mobile phone!
                                    </div>
                                @endif

                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <a href="{{ $savedQrLiveStats['redirect_url'] ?? url('/r/' . $savedPublicId) }}" target="_blank" class="btn btn-xs btn-primary shadow-xs d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-box-arrow-up-right"></i>
                                        <span>Test Scan Link (Record Scan Now)</span>
                                    </a>
                                    @if ($savedQrCodeId)
                                        <a href="{{ route('qr.analytics.show', $savedQrCodeId) }}" class="btn btn-xs btn-outline-secondary shadow-xs d-inline-flex align-items-center gap-1">
                                            <i class="bi bi-graph-up"></i>
                                            <span>View Live Analytics</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="p-2.5 bg-light-subtle rounded-3 border mb-4 text-start fs-8 text-muted" style="max-width: 580px; margin: 0 auto;">
                                <i class="bi bi-info-circle text-primary me-1"></i><strong>Static QR Note:</strong> Static QR codes encode content directly into the image. To track scan analytics, unique visitors and update links later, create a <strong>Dynamic QR</strong> instead.
                            </div>
                        @endif

                        <!-- Download Actions -->
                        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
                            @if ($savedQrCodeId)
                                <a href="{{ route('qr.download.file', ['qrCode' => $savedQrCodeId, 'format' => 'svg']) }}" class="btn btn-primary d-inline-flex align-items-center gap-2 px-3 py-2 shadow-xs">
                                    <i class="bi bi-file-earmark-code"></i>
                                    <span>Download Vector SVG</span>
                                </a>
                                <a href="{{ route('qr.download.file', ['qrCode' => $savedQrCodeId, 'format' => 'png']) }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2 px-3 py-2 shadow-xs bg-white">
                                    <i class="bi bi-file-earmark-image"></i>
                                    <span>Download High-Res</span>
                                </a>
                                <a href="{{ route('qr.export.show', ['qrCode' => $savedQrCodeId]) }}" class="btn btn-outline-dark d-inline-flex align-items-center gap-2 px-3 py-2 shadow-xs bg-white">
                                    <i class="bi bi-printer"></i>
                                    <span>Print Sheets & Custom Formats</span>
                                </a>
                            @endif

                            <button type="button" onclick="navigator.clipboard.writeText(`{{ addslashes($payload) }}`); alert('QR payload copied to clipboard!');" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2">
                                <i class="bi bi-clipboard"></i>
                                <span>Copy Payload</span>
                            </button>
                        </div>

                        <!-- Reset / Create Another -->
                        <div class="pt-3 border-top">
                            <button type="button" wire:click="$set('step', 1)" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1.5">
                                <i class="bi bi-plus-lg"></i>
                                <span>Create Another QR Code</span>
                            </button>
                            <a href="{{ route('qr.library') }}" class="btn btn-sm btn-light border ms-2">
                                <span>View QR Library</span>
                            </a>
                        </div>
                    </div>
                </div>
            @endif

        </div>

        <!-- Right Column: Sticky Live QR Preview Card -->
        <div class="col-lg-5 col-xl-4">
            <div class="sticky-top" style="top: 1.25rem; z-index: 10;" x-data="{ previewMode: 'canvas' }">
                <div class="card shadow-sm border bg-white overflow-hidden">
                    <div class="card-header bg-white p-3 border-bottom">
                        <!-- Row 1: Title Badge + Scannability Status -->
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2.5">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fs-8">
                                <i class="bi bi-eye-fill me-1"></i>Live Preview
                            </span>

                            <!-- Scannability Badge -->
                            @if ($scannability['grade'] === 'excellent')
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fs-8 text-nowrap">
                                    <i class="bi bi-check-circle-fill me-1"></i>Excellent ({{ $scannability['contrast_ratio'] }}:1)
                                </span>
                            @elseif ($scannability['grade'] === 'good')
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fs-8 text-nowrap">
                                    <i class="bi bi-check-circle me-1"></i>Good ({{ $scannability['contrast_ratio'] }}:1)
                                </span>
                            @elseif ($scannability['grade'] === 'caution')
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1 fs-8 text-nowrap">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Caution ({{ $scannability['contrast_ratio'] }}:1)
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fs-8 text-nowrap">
                                    <i class="bi bi-x-circle-fill me-1"></i>Poor Contrast
                                </span>
                            @endif
                        </div>

                        <!-- Row 2: Full-width Clean Mode Tabs (Instant Client-Side Switching) -->
                        <div class="btn-group btn-group-sm w-100 bg-light p-1 rounded-pill border" role="group">
                            <button type="button" @click="previewMode = 'canvas'" :class="previewMode === 'canvas' ? 'btn-primary shadow-xs' : 'btn-light border-0 text-secondary'" class="btn btn-xs flex-fill text-nowrap py-1.5">
                                <i class="bi bi-qr-code me-1"></i>Canvas
                            </button>
                            <button type="button" @click="previewMode = 'desktop'" :class="previewMode === 'desktop' ? 'btn-primary shadow-xs' : 'btn-light border-0 text-secondary'" class="btn btn-xs flex-fill text-nowrap py-1.5">
                                <i class="bi bi-display me-1"></i>Screen
                            </button>
                            <button type="button" @click="previewMode = 'print'" :class="previewMode === 'print' ? 'btn-primary shadow-xs' : 'btn-light border-0 text-secondary'" class="btn btn-xs flex-fill text-nowrap py-1.5">
                                <i class="bi bi-printer me-1"></i>Print
                            </button>
                        </div>
                    </div>

                    <!-- Warnings Callout if Scannability is Degraded -->
                    @if (!empty($scannability['warnings']))
                        <div class="p-2.5 bg-warning-subtle border-bottom small fs-8 text-dark">
                            <div class="fw-bold text-warning-emphasis mb-0.5"><i class="bi bi-exclamation-triangle-fill me-1"></i>Scannability Warning:</div>
                            <div class="text-secondary">{{ $scannability['warnings'][0] }}</div>
                        </div>
                    @endif

                    <!-- Preview Rendering Area -->
                    <div class="card-body p-4 text-center bg-light d-flex flex-column align-items-center justify-content-center" style="min-height: 330px;">
                        <!-- Desktop Screen Mockup -->
                        <div x-show="previewMode === 'desktop'" style="display: none;" class="w-100 d-flex justify-content-center">
                            <div class="w-100 bg-white rounded-3 shadow-sm border overflow-hidden" style="max-width: 320px;">
                                <div class="bg-light px-2.5 py-1.5 border-bottom d-flex align-items-center gap-1.5">
                                    <span class="rounded-circle bg-danger d-inline-block" style="width: 8px; height: 8px;"></span>
                                    <span class="rounded-circle bg-warning d-inline-block" style="width: 8px; height: 8px;"></span>
                                    <span class="rounded-circle bg-success d-inline-block" style="width: 8px; height: 8px;"></span>
                                    <span class="mx-auto font-monospace fs-8 text-muted">qrmaster.local/preview</span>
                                </div>
                                <div class="p-3 text-center">
                                    <div class="qrm-svg-preview">
                                        {!! $previewSvg !!}
                                    </div>
                                    <div class="small fw-bold text-dark mt-2">{{ $name }}</div>
                                </div>
                            </div>
                        </div>

                        <!-- Print A4 Sheet Mockup -->
                        <div x-show="previewMode === 'print'" style="display: none;" class="w-100 d-flex justify-content-center">
                            <div class="bg-white p-4 shadow-sm border text-center" style="width: 260px; max-width: 100%; min-height: 320px; border: 1px dashed #cbd5e1 !important;">
                                <div class="text-muted fs-8 text-uppercase letter-spacing-1 mb-2">Print Preview &middot; Cut Lines</div>
                                <div class="qrm-svg-preview p-1 border border-1 border-dashed mb-2">
                                    {!! $previewSvg !!}
                                </div>
                                <div class="fs-8 fw-bold text-dark">{{ $name }}</div>
                                <div class="fs-8 text-muted font-monospace mt-1">Standard A4 Sheet Layout</div>
                            </div>
                        </div>

                        <!-- Canvas Mode -->
                        <div x-show="previewMode === 'canvas'" class="bg-white p-3 rounded-3 shadow-xs border qrm-svg-preview">
                            {!! $previewSvg !!}
                        </div>
                    </div>

                    <div class="card-footer bg-white border-top p-3">
                        <div class="d-flex align-items-center justify-content-between small text-muted mb-2">
                            <span>Format: Vector SVG</span>
                            <span>Payload: {{ strlen($payload) }} chars</span>
                        </div>
                        <div class="progress" style="height: 4px;">
                            <div class="progress-bar {{ $scannability['is_scannable'] ? 'bg-success' : 'bg-warning' }}" role="progressbar" style="width: {{ $scannability['score'] }}%;" aria-valuenow="{{ $scannability['score'] }}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <small class="text-muted d-block text-center mt-2" style="font-size: 0.75rem;">
                            Scan with any smartphone camera to test immediately
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

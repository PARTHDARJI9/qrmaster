@props(['size' => 36])

<div class="d-inline-flex align-items-center justify-content-center rounded-3 overflow-hidden flex-shrink-0" style="width: {{ $size }}px; height: {{ $size }}px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border: 1.5px solid #93c5fd; box-shadow: 0 2px 6px rgba(29, 104, 242, 0.15);">
    <svg width="{{ (int)($size * 0.85) }}" height="{{ (int)($size * 0.85) }}" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
        <!-- Head -->
        <circle cx="50" cy="50" r="42" fill="url(#mini_bird)" />
        <!-- Belly -->
        <ellipse cx="50" cy="72" rx="26" ry="18" fill="#ffffff" />
        <!-- Eyes -->
        <ellipse cx="38" cy="45" rx="9" ry="12" fill="#ffffff" />
        <circle cx="40" cy="45" r="5.5" fill="#0f172a" />
        <circle cx="42" cy="43" r="2" fill="#ffffff" />

        <ellipse cx="62" cy="45" rx="9" ry="12" fill="#ffffff" />
        <circle cx="60" cy="45" r="5.5" fill="#0f172a" />
        <circle cx="62" cy="43" r="2" fill="#ffffff" />

        <!-- Cheeks -->
        <circle cx="28" cy="54" r="4.5" fill="#f43f5e" fill-opacity="0.35" />
        <circle cx="72" cy="54" r="4.5" fill="#f43f5e" fill-opacity="0.35" />

        <!-- Beak -->
        <path d="M44 50C44 50 50 47 56 50C58 56 53 62 50 62C47 62 42 56 44 50Z" fill="#f97316" />

        <!-- Goggles -->
        <rect x="28" y="24" width="18" height="13" rx="5" fill="#78350f" stroke="#d97706" stroke-width="2" />
        <rect x="30" y="26" width="14" height="9" rx="3" fill="#38bdf8" />
        <rect x="54" y="24" width="18" height="13" rx="5" fill="#78350f" stroke="#d97706" stroke-width="2" />
        <rect x="56" y="26" width="14" height="9" rx="3" fill="#38bdf8" />
        <rect x="46" y="28" width="8" height="3" fill="#78350f" />

        <defs>
            <linearGradient id="mini_bird" x1="20" y1="20" x2="80" y2="80" gradientUnits="userSpaceOnUse">
                <stop stop-color="#38bdf8" />
                <stop offset="0.6" stop-color="#2563eb" />
                <stop offset="1" stop-color="#1d4ed8" />
            </linearGradient>
        </defs>
    </svg>
</div>

@props(['size' => 200, 'animate' => true])

<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" class="{{ $animate ? 'qrm-mascot-float' : '' }}">
    <!-- Soft Drop Shadow on Ground -->
    <ellipse cx="100" cy="180" rx="55" ry="12" fill="#0f172a" fill-opacity="0.12" />

    <!-- Backpack Behind -->
    <rect x="135" y="95" width="28" height="42" rx="10" fill="#ea580c" />
    <rect x="140" y="105" width="18" height="24" rx="6" fill="#c2410c" />
    <path d="M142 95C142 85 130 85 130 95" stroke="#9a3412" stroke-width="4" stroke-linecap="round" />

    <!-- Bird Feet (Orange) -->
    <ellipse cx="80" cy="172" rx="14" ry="7" fill="#f97316" />
    <ellipse cx="120" cy="172" rx="14" ry="7" fill="#ea580c" />

    <!-- Main Body & Head (Plump Cute Blue Bird) -->
    <ellipse cx="100" cy="115" rx="58" ry="60" fill="url(#bird_gradient)" />

    <!-- Left Wing (Resting) -->
    <path d="M48 108C42 120 46 142 62 148C68 140 72 125 66 112C62 105 52 100 48 108Z" fill="#1d4ed8" />

    <!-- Right Wing (Cheerfully Waving Up in Air) -->
    <g class="qrm-wing-wave">
        <path d="M145 105C158 92 178 72 182 62C172 65 158 75 148 85C140 92 138 98 145 105Z" fill="#2563eb" />
        <!-- Wing Feathers -->
        <path d="M172 64C180 52 188 45 186 42C178 44 170 54 165 62" stroke="#60a5fa" stroke-width="4" stroke-linecap="round" />
    </g>

    <!-- White Belly Patch (Soft Heart/Oval Shape) -->
    <path d="M72 125C72 105 85 95 100 95C115 95 128 105 128 125C128 152 116 168 100 168C84 168 72 152 72 125Z" fill="#ffffff" />
    <!-- Yellow Scarf / Collar -->
    <path d="M75 100C88 106 112 106 125 100C128 108 122 114 100 114C78 114 72 108 75 100Z" fill="#facc15" />
    <path d="M118 104L136 124C138 126 135 130 131 128L112 110" fill="#eab308" />

    <!-- Friendly Big Eyes -->
    <!-- Left Eye -->
    <ellipse cx="82" cy="78" rx="14" ry="18" fill="#ffffff" />
    <ellipse cx="85" cy="78" rx="8" ry="11" fill="#0f172a" />
    <circle cx="88" cy="74" r="3.5" fill="#ffffff" />
    <circle cx="82" cy="83" r="1.5" fill="#ffffff" />

    <!-- Right Eye -->
    <ellipse cx="118" cy="78" rx="14" ry="18" fill="#ffffff" />
    <ellipse cx="115" cy="78" rx="8" ry="11" fill="#0f172a" />
    <circle cx="118" cy="74" r="3.5" fill="#ffffff" />
    <circle cx="112" cy="83" r="1.5" fill="#ffffff" />

    <!-- Pink Cheeks -->
    <ellipse cx="68" cy="92" rx="7" ry="4.5" fill="#f43f5e" fill-opacity="0.3" />
    <ellipse cx="132" cy="92" rx="7" ry="4.5" fill="#f43f5e" fill-opacity="0.3" />

    <!-- Cute Smiling Orange Beak -->
    <path d="M92 84C92 84 100 80 108 84C112 92 105 102 100 102C95 102 88 92 92 84Z" fill="#f97316" />
    <path d="M95 86C98 87 102 87 105 86" stroke="#c2410c" stroke-width="1.5" stroke-linecap="round" />

    <!-- Aviator Goggles on Forehead -->
    <g transform="translate(0, -6)">
        <rect x="68" y="44" width="28" height="20" rx="9" fill="#78350f" stroke="#d97706" stroke-width="3" />
        <rect x="71" y="47" width="22" height="14" rx="6" fill="#38bdf8" fill-opacity="0.65" />
        <path d="M74 49L80 57" stroke="#ffffff" stroke-width="2" stroke-linecap="round" opacity="0.8" />

        <rect x="104" y="44" width="28" height="20" rx="9" fill="#78350f" stroke="#d97706" stroke-width="3" />
        <rect x="107" y="47" width="22" height="14" rx="6" fill="#38bdf8" fill-opacity="0.65" />
        <path d="M110 49L116 57" stroke="#ffffff" stroke-width="2" stroke-linecap="round" opacity="0.8" />

        <!-- Goggle Bridge -->
        <rect x="94" y="51" width="12" height="5" rx="2" fill="#78350f" />
        <!-- Goggle Strap -->
        <path d="M68 53C54 55 48 62 46 68" stroke="#78350f" stroke-width="4" stroke-linecap="round" />
        <path d="M132 53C146 55 152 62 154 68" stroke="#78350f" stroke-width="4" stroke-linecap="round" />
    </g>

    <!-- Tiny Feather Tuft on Top -->
    <path d="M96 42C92 30 84 26 80 24C88 24 96 30 98 36" fill="#38bdf8" />
    <path d="M102 42C106 30 114 26 118 24C110 24 102 30 100 36" fill="#60a5fa" />

    <!-- Definitions for Rich Gradients -->
    <defs>
        <linearGradient id="bird_gradient" x1="60" y1="55" x2="140" y2="170" gradientUnits="userSpaceOnUse">
            <stop stop-color="#38bdf8" />
            <stop offset="0.45" stop-color="#2563eb" />
            <stop offset="1" stop-color="#1e40af" />
        </linearGradient>
    </defs>
</svg>

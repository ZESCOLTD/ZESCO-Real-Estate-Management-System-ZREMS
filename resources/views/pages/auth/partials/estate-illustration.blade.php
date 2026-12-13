<svg class="estate-login__art" viewBox="0 0 640 380" aria-hidden="true" focusable="false">
    <defs>
        <pattern id="estate-grid" width="24" height="24" patternUnits="userSpaceOnUse">
            <path d="M24 0H0v24" fill="none" stroke="#fff" stroke-opacity=".13"/>
        </pattern>
        <pattern id="estate-windows" width="32" height="32" patternUnits="userSpaceOnUse">
            <rect x="5" y="5" width="18" height="16" rx="2" fill="#c7d7df" fill-opacity=".2"/>
        </pattern>
    </defs>
    <rect x="14" y="14" width="612" height="352" rx="20" fill="url(#estate-grid)" stroke="#fff" stroke-opacity=".22"/>
    <path d="M30 298H609M30 310H609" stroke="#d4e1e8" stroke-opacity=".32"/>
    <path d="M60 278h52V132l54-29 54 29v146h36V76l63-26 76 32v196h41"
          fill="none" stroke="#fff" stroke-opacity=".35" stroke-dasharray="4 7"/>
    <g stroke="#a9becb" stroke-width="1.5" stroke-linejoin="round">
        <path d="M73 298V168l57-22 53 26v126z" fill="#344c5d"/>
        <path d="M73 168l57-22v152H73z" fill="#496375"/>
        <path d="M84 180h35v96H84z" fill="url(#estate-windows)" stroke="none"/>
        <path d="M142 174h31v104h-31z" fill="url(#estate-windows)" stroke="none"/>
        <path d="M160 298V108l89-37 83 38v189z" fill="#2a4050"/>
        <path d="M160 108l89-37v227h-89z" fill="#466072"/>
        <path d="M174 111h65v162h-65zM258 111h67v164h-67z" fill="url(#estate-windows)" stroke="none"/>
        <path d="M205 298v-39h30v39" fill="#233744"/>
        <path d="M263 284h54M263 278h54" stroke-opacity=".55"/>
    </g>
    <g class="estate-login__window-lights" fill="var(--estate-orange)">
        <g style="--estate-room-phase: 0" opacity=".7">
            <rect x="101" y="197" width="18" height="16" rx="2"/>
            <rect x="101" y="229" width="18" height="16" rx="2" opacity=".65"/>
        </g>
        <g style="--estate-room-phase: 1" opacity=".25">
            <rect x="197" y="133" width="18" height="16" rx="2"/>
            <rect x="229" y="133" width="10" height="16" rx="2" opacity=".75"/>
        </g>
        <g style="--estate-room-phase: 2" opacity=".85">
            <rect x="261" y="133" width="18" height="16" rx="2"/>
            <rect x="293" y="133" width="18" height="16" rx="2" opacity=".8"/>
        </g>
        <g style="--estate-room-phase: 3" opacity=".2">
            <rect x="261" y="165" width="18" height="16" rx="2"/>
            <rect x="293" y="165" width="18" height="16" rx="2" opacity=".7"/>
        </g>
        <g style="--estate-room-phase: 4" opacity=".8">
            <rect x="197" y="197" width="18" height="16" rx="2"/>
            <rect x="229" y="197" width="10" height="16" rx="2" opacity=".8"/>
        </g>
        <g style="--estate-room-phase: 5" opacity=".3">
            <rect x="261" y="229" width="18" height="16" rx="2" opacity=".75"/>
            <rect x="293" y="229" width="18" height="16" rx="2"/>
        </g>
    </g>
    <g stroke="var(--estate-orange)" stroke-width="1.5" fill="none" stroke-dasharray="4 5">
        <path d="M322 178h46l30-31h40"/>
        <circle cx="322" cy="178" r="8"/>
    </g>
    <g class="estate-login__furniture" stroke-linecap="round" stroke-linejoin="round">
        <rect x="388" y="111" width="202" height="174" rx="12" fill="#304858" stroke="#9eb5c3" stroke-opacity=".6"/>
        <path d="M404 264h168" stroke="#9eb5c3" stroke-opacity=".45"/>
        <path d="M412 193h101v9H412zM420 202v59m86-59v59" stroke="#c6d7df" stroke-width="3"/>
        <rect x="433" y="151" width="43" height="28" rx="3" fill="#243948" stroke="#c6d7df" stroke-width="2"/>
        <path d="M454 179v13m-10 0h20m22-38h14l-4 26h-5z" stroke="var(--estate-orange)" stroke-width="2" fill="none"/>
        <path d="M527 231h22l9-39h11l-8 47h-35q-5 0-5-4t6-4z" fill="var(--estate-orange)" stroke="#ffd595" stroke-width="1.5"/>
        <path d="M545 239v15m-15 7 15-7 16 7" stroke="#c6d7df" stroke-width="2.5" fill="none"/>
        <circle cx="530" cy="261" r="2" fill="#c6d7df"/>
        <circle cx="561" cy="261" r="2" fill="#c6d7df"/>
    </g>
    <g font-size="15" font-weight="600" fill="#e2edf2">
        <circle cx="72" cy="334" r="4" fill="var(--estate-orange)"/>
        <text x="85" y="339">{{ __('Buildings') }}</text>
        <circle cx="391" cy="334" r="4" fill="var(--estate-orange)"/>
        <text x="404" y="339">{{ __('Office furniture') }}</text>
    </g>
</svg>

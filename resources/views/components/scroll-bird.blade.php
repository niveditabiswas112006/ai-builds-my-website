{{-- Original animated scroll-story songbird companion --}}
<div id="scroll-bird-trail-layer" aria-hidden="true" class="fixed inset-0 z-30 pointer-events-none overflow-hidden"></div>

<div id="scroll-story-bird"
     aria-hidden="true"
     data-bird-state="flying"
     data-bird-facing="left"
     class="fixed top-0 left-0 z-40 pointer-events-none select-none will-change-transform opacity-100">
    <div class="bird-rig relative w-[72px] h-[72px]">
        {{-- Tiny musical / sparkle notes shown during FAQ curious idle habit --}}
        <svg class="bird-chirp absolute -top-3 -right-2 w-7 h-7 text-pink-500 opacity-0" viewBox="0 0 32 32" fill="currentColor">
            <path d="M12 6v12.5a3.5 3.5 0 1 1-2-3.16V9.2l10-2.4v9.7a3.5 3.5 0 1 1-2-3.16V9.4L12 10.8z"/>
        </svg>

        <svg viewBox="0 0 120 120" class="w-full h-full drop-shadow-lg overflow-visible">
            <defs>
                <linearGradient id="birdBodyGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#a78bfa"/>
                    <stop offset="55%" stop-color="#7c3aed"/>
                    <stop offset="100%" stop-color="#211942"/>
                </linearGradient>
                <linearGradient id="birdBellyGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#fcf9f3"/>
                    <stop offset="100%" stop-color="#fbcfe8"/>
                </linearGradient>
                <linearGradient id="birdWingGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#f472b6"/>
                    <stop offset="100%" stop-color="#6d28d9"/>
                </linearGradient>
            </defs>

            {{-- Little perched feet --}}
            <g class="bird-feet" stroke="#d97706" stroke-width="2.6" stroke-linecap="round" fill="none">
                <path d="M52 88 L50 98 M50 98 L45 100 M50 98 L54 100"/>
                <path d="M64 88 L64 98 M64 98 L59 100 M64 98 L68 100"/>
            </g>

            {{-- Tail feathers --}}
            <g class="bird-tail" style="transform-origin: 78px 74px;">
                <path d="M76 72 L106 62 L102 72 L78 78 Z" fill="#4c1d95"/>
                <path d="M76 75 L108 75 L100 84 L74 80 Z" fill="#7c3aed"/>
            </g>

            {{-- Back wing (visible when flying) --}}
            <path class="bird-wing-back" style="transform-origin: 58px 58px;"
                  d="M52 58 C66 26, 94 24, 96 42 C84 54, 68 62, 54 64 Z"
                  fill="#5b21b6" opacity="0.85"/>

            {{-- Plump songbird torso --}}
            <g class="bird-torso">
                <ellipse cx="58" cy="70" rx="24" ry="20" fill="url(#birdBodyGrad)"/>
                <path d="M36 70 C36 84, 52 90, 68 86 C64 74, 52 64, 38 66 Z" fill="url(#birdBellyGrad)"/>
            </g>

            {{-- Head + crest + beak + blinking eye --}}
            <g class="bird-head" style="transform-origin: 42px 54px;">
                {{-- Soft crown crest --}}
                <path d="M40 36 C44 26, 54 26, 56 35 C50 36, 46 37, 40 36 Z" fill="#f472b6"/>
                <circle cx="44" cy="48" r="16" fill="url(#birdBodyGrad)"/>
                {{-- Rosy cheek --}}
                <ellipse cx="42" cy="53" rx="4.5" ry="2.6" fill="#f9a8d4" opacity="0.75"/>
                {{-- Expressive eye --}}
                <g class="bird-eye" style="transform-origin: 39px 46px;">
                    <circle cx="39" cy="46" r="3.6" fill="#141029"/>
                    <circle cx="37.8" cy="44.8" r="1.3" fill="#ffffff"/>
                </g>
                {{-- Cute golden beak --}}
                <path d="M29 47 L19 51 L30 54 Z" fill="#fbbf24"/>
            </g>

            {{-- Front animated wing --}}
            <path class="bird-wing-front" style="transform-origin: 58px 64px;"
                  d="M50 62 C64 38, 92 42, 88 58 C78 68, 62 74, 48 70 Z"
                  fill="url(#birdWingGrad)"/>
        </svg>
    </div>
</div>

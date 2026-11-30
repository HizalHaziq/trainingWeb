<miros-login-background class="miros-background" aria-hidden="true">
    <div class="miros-ambient"></div>
    <div class="miros-grid"></div>

    <svg class="miros-network" viewBox="0 0 1440 1000" preserveAspectRatio="xMidYMid slice" focusable="false">
        <g fill="none" stroke="currentColor" stroke-width="0.7">
            <path d="M0 340H150L245 245H380M0 750H180L270 840H430M1440 300H1280L1190 390H1100M1440 790H1260L1170 880H1050" />
            <path d="M150 340V480L225 555M1280 300V150H1090M180 750V640H85M1260 790V620L1340 540" opacity="0.4" />
            <circle cx="245" cy="245" r="4" />
            <circle cx="270" cy="840" r="4" />
            <circle cx="1190" cy="390" r="4" />
            <circle cx="1170" cy="880" r="4" />
        </g>
        <g fill="currentColor">
            <circle cx="380" cy="245" r="2" />
            <circle cx="430" cy="840" r="2" />
            <circle cx="1100" cy="390" r="2" />
            <circle cx="1050" cy="880" r="2" />
        </g>
    </svg>

    <div class="miros-stage" data-miros-stage>
        <div class="miros-float">
            <div class="miros-tilt" data-miros-tilt>
                <svg class="miros-word" viewBox="0 0 880 210" focusable="false">
                    <defs>
                        <text id="miros-lettering" x="16" y="163" textLength="844" lengthAdjust="spacingAndGlyphs">MIROS</text>
                        <clipPath id="miros-letter-clip"><use href="#miros-lettering" /></clipPath>
                        <radialGradient id="miros-reflection">
                            <stop offset="0" stop-color="#fff0c1" stop-opacity="0.7" />
                            <stop offset="0.45" stop-color="#FDB61A" stop-opacity="0.2" />
                            <stop offset="1" stop-color="#FDB61A" stop-opacity="0" />
                        </radialGradient>
                        <linearGradient id="miros-sheen">
                            <stop stop-color="#FDB61A" stop-opacity="0" />
                            <stop offset="0.5" stop-color="#fff0c1" stop-opacity="0.65" />
                            <stop offset="1" stop-color="#FDB61A" stop-opacity="0" />
                        </linearGradient>
                        <filter id="miros-edge-glow" x="-10%" y="-30%" width="120%" height="160%">
                            <feGaussianBlur stdDeviation="2.5" />
                        </filter>
                    </defs>
                    <use class="miros-extrusion" href="#miros-lettering" transform="translate(5 7)" />
                    <use class="miros-glow" href="#miros-lettering" filter="url(#miros-edge-glow)" />
                    <use class="miros-outline" href="#miros-lettering" />
                    <use class="miros-active-outline" href="#miros-lettering" />
                    <g clip-path="url(#miros-letter-clip)">
                        <ellipse class="miros-reflection" data-miros-reflection cx="0" cy="0" rx="210" ry="150" fill="url(#miros-reflection)" />
                        <rect class="miros-sheen" x="-240" y="0" width="220" height="210" fill="url(#miros-sheen)" />
                    </g>
                </svg>
            </div>
        </div>
    </div>

    @foreach ([[12, 22], [26, 17], [81, 19], [91, 43], [8, 64], [24, 81], [77, 85], [89, 71]] as [$x, $y])
        <span class="miros-node" style="left: {{ $x }}%; top: {{ $y }}%" data-miros-node>
            <span style="animation-delay: -{{ $loop->index }}s"></span>
        </span>
    @endforeach
</miros-login-background>

<button class="miros-motion-toggle" type="button" data-miros-motion-toggle aria-pressed="false" hidden>
    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
        <path d="M5.5 3v10M10.5 3v10" />
    </svg>
    <span data-miros-motion-label>Pause motion</span>
</button>

<script src="{{ asset('js/miros-login-background.js') }}?v={{ filemtime(public_path('js/miros-login-background.js')) }}" defer data-navigate-once></script>

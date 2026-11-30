<div {{ $attributes->class(['appearance-dropdown']) }} data-appearance-dropdown>
    <button
        type="button"
        class="appearance-trigger"
        data-appearance-trigger
        aria-haspopup="true"
        aria-expanded="false"
        aria-label="Appearance"
        title="Appearance"
    >
        <svg class="appearance-icon appearance-icon-light" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
            <circle cx="10" cy="10" r="3.5"/>
            <path stroke-linecap="round" d="M10 2.5v2M10 15.5v2M2.5 10h2M15.5 10h2M4.7 4.7l1.4 1.4M13.9 13.9l1.4 1.4M15.3 4.7l-1.4 1.4M6.1 13.9l-1.4 1.4"/>
        </svg>
        <svg class="appearance-icon appearance-icon-dark" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.5 12.8A6.5 6.5 0 0 1 7.2 4.5a6.5 6.5 0 1 0 8.3 8.3Z"/>
        </svg>
        <svg class="appearance-icon appearance-icon-system" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
            <rect x="2.75" y="3.5" width="14.5" height="9.5" rx="1.5"/>
            <path stroke-linecap="round" d="M7 16.5h6M10 13v3.5"/>
        </svg>
    </button>

    <div class="appearance-menu" data-appearance-menu hidden role="region" aria-label="Appearance settings">
        <div class="appearance-menu-section">
            <p class="appearance-menu-heading" id="appearance-theme-heading">Appearance</p>
            <div role="group" aria-labelledby="appearance-theme-heading" class="appearance-theme-list">
                <button type="button" class="appearance-menu-item" data-theme-choice="light" aria-pressed="false">
                    <span class="appearance-item-main">
                        <svg class="appearance-item-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
                            <circle cx="10" cy="10" r="3.5"/>
                            <path stroke-linecap="round" d="M10 2.5v2M10 15.5v2M2.5 10h2M15.5 10h2M4.7 4.7l1.4 1.4M13.9 13.9l1.4 1.4M15.3 4.7l-1.4 1.4M6.1 13.9l-1.4 1.4"/>
                        </svg>
                        <span>Light</span>
                    </span>
                    <svg class="appearance-item-check" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3.5 8.5 3 3 6-6.5"/>
                    </svg>
                </button>
                <button type="button" class="appearance-menu-item" data-theme-choice="dark" aria-pressed="false">
                    <span class="appearance-item-main">
                        <svg class="appearance-item-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.5 12.8A6.5 6.5 0 0 1 7.2 4.5a6.5 6.5 0 1 0 8.3 8.3Z"/>
                        </svg>
                        <span>Dark</span>
                    </span>
                    <svg class="appearance-item-check" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3.5 8.5 3 3 6-6.5"/>
                    </svg>
                </button>
                <button type="button" class="appearance-menu-item" data-theme-choice="system" aria-pressed="false">
                    <span class="appearance-item-main">
                        <svg class="appearance-item-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
                            <rect x="2.75" y="3.5" width="14.5" height="9.5" rx="1.5"/>
                            <path stroke-linecap="round" d="M7 16.5h6M10 13v3.5"/>
                        </svg>
                        <span>System</span>
                    </span>
                    <svg class="appearance-item-check" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3.5 8.5 3 3 6-6.5"/>
                    </svg>
                </button>
            </div>
        </div>

        <div class="appearance-menu-divider" role="separator"></div>

        <div class="appearance-menu-section">
            <p class="appearance-menu-heading" id="appearance-scale-heading">Text size</p>
            <div role="group" aria-labelledby="appearance-scale-heading" class="appearance-font-row">
                <button type="button" class="appearance-font-btn" data-font-choice="normal" aria-pressed="false">Normal</button>
                <button type="button" class="appearance-font-btn" data-font-choice="large" aria-pressed="false">Large</button>
                <button type="button" class="appearance-font-btn" data-font-choice="extra" aria-pressed="false">Extra large</button>
            </div>
        </div>
    </div>
</div>

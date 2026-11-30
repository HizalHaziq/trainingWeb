(() => {
    if (window.trainingAppearance) { window.trainingAppearance.apply(); return; }

    // Supply in-memory fallback when the browser denies localStorage.
    let storage;
    try {
        storage = window.localStorage;
        storage.setItem('training:storage-check', '1');
        storage.removeItem('training:storage-check');
    } catch {
        const values = new Map();
        storage = {
            getItem: (key) => values.get(String(key)) ?? null,
            setItem: (key, value) => values.set(String(key), String(value)),
            removeItem: (key) => values.delete(String(key)),
            clear: () => values.clear(),
            key: (index) => [...values.keys()][index] ?? null,
            get length() { return values.size; },
        };
        try { Object.defineProperty(window, 'localStorage', { value: storage, configurable: true }); } catch {}
    }

    const read = (key) => { try { return storage.getItem(key); } catch { return null; } };
    const write = (key, value) => { try { storage.setItem(key, value); } catch {} };
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    const themes = ['light', 'dark', 'system'];
    const fonts = ['normal', 'large', 'extra'];
    const themeLabels = { light: 'Light', dark: 'Dark', system: 'System' };
    let tableHintSequence = 0;

    const closeAllMenus = (restoreTriggerFocus = false) => {
        document.querySelectorAll('[data-appearance-dropdown]').forEach((dropdown) => {
            const trigger = dropdown.querySelector('[data-appearance-trigger]');
            const menu = dropdown.querySelector('[data-appearance-menu]');
            if (menu && !menu.hidden) {
                menu.hidden = true;
                trigger?.setAttribute('aria-expanded', 'false');
                if (restoreTriggerFocus) {
                    trigger?.focus();
                }
            }
        });
    };

    const enhanceTables = () => {
        document.querySelectorAll('.fi-ta-content-ctn, .overflow-x-auto').forEach((region) => {
            let hint = region.previousElementSibling?.matches('[data-reading-scroll-hint]') ? region.previousElementSibling : null;
            if (region.scrollWidth > region.clientWidth + 2) {
                if (!hint) {
                    hint = document.createElement('p');
                    hint.id = `reading-scroll-hint-${++tableHintSequence}`;
                    hint.className = 'table-scroll-hint';
                    hint.dataset.readingScrollHint = 'true';
                    hint.textContent = 'More columns: swipe sideways, or Tab to this table and use the arrow keys.';
                    region.before(hint);
                }
                region.tabIndex = 0;
                region.setAttribute('role', 'region');
                region.setAttribute('aria-describedby', hint.id);
                const heading = region.closest('.fi-ta')?.querySelector('.fi-ta-header-heading')?.textContent?.trim();
                region.setAttribute('aria-label', heading ? `Scrollable ${heading}` : 'Scrollable data table');
                region.dataset.readingScroll = 'true';
            } else if (region.dataset.readingScroll) {
                hint?.remove();
                region.removeAttribute('tabindex');
                region.removeAttribute('role');
                region.removeAttribute('aria-label');
                region.removeAttribute('aria-describedby');
                delete region.dataset.readingScroll;
            }
        });
    };

    let theme = themes.includes(read('filament:theme:mode')) ? read('filament:theme:mode') : 'system';
    let font = fonts.includes(read('training:font-size')) ? read('training:font-size') : 'normal';

    const apply = () => {
        const resolved = theme === 'system' ? (media.matches ? 'dark' : 'light') : theme;
        document.documentElement.classList.toggle('dark', resolved === 'dark');
        document.documentElement.dataset.theme = theme;
        document.documentElement.dataset.fontSize = font;
        window.theme = theme;
        if (window.Alpine?.store('theme') !== undefined) {
            window.Alpine.store('theme', resolved);
        }
        document.querySelectorAll('[data-appearance-trigger]').forEach((trigger) => {
            trigger.setAttribute('aria-label', `Appearance (${themeLabels[theme] || 'System'})`);
        });
        document.querySelectorAll('[data-theme-choice]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.themeChoice === theme));
        });
        document.querySelectorAll('[data-font-choice]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.fontChoice === font));
        });
        requestAnimationFrame(enhanceTables);
    };

    window.trainingAppearance = {
        apply,
        closeAllMenus,
        setTheme(value) {
            if (themes.includes(value)) {
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: value }));
            }
        },
        setFont(value) {
            if (!fonts.includes(value)) { return; }
            font = value;
            write('training:font-size', font);
            apply();
        },
    };

    window.addEventListener('theme-changed', (event) => {
        if (!themes.includes(event.detail)) { return; }
        theme = event.detail;
        write('filament:theme:mode', theme);
        apply();
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-appearance-trigger]');
        if (trigger) {
            const dropdown = trigger.closest('[data-appearance-dropdown]');
            const menu = dropdown?.querySelector('[data-appearance-menu]');
            if (!menu) { return; }
            const willOpen = menu.hidden;
            closeAllMenus(false);
            menu.hidden = !willOpen;
            trigger.setAttribute('aria-expanded', String(willOpen));
            return;
        }

        const choice = event.target.closest('[data-theme-choice], [data-font-choice]');
        if (choice) {
            if (choice.dataset.themeChoice) {
                window.trainingAppearance.setTheme(choice.dataset.themeChoice);
            }
            if (choice.dataset.fontChoice) {
                window.trainingAppearance.setFont(choice.dataset.fontChoice);
            }
            closeAllMenus(false);
            return;
        }

        if (!event.target.closest('[data-appearance-dropdown]')) {
            closeAllMenus(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeAllMenus(true);
            return;
        }

        const dropdown = event.target.closest('[data-appearance-dropdown]');
        if (!dropdown) { return; }
        const trigger = dropdown.querySelector('[data-appearance-trigger]');
        const menu = dropdown.querySelector('[data-appearance-menu]');
        if (!menu) { return; }

        if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && event.target === trigger) {
            event.preventDefault();
            if (menu.hidden) {
                closeAllMenus(false);
                menu.hidden = false;
                trigger.setAttribute('aria-expanded', 'true');
            }
            const items = [...menu.querySelectorAll('button:not([disabled])')];
            if (items.length) {
                (event.key === 'ArrowUp' ? items[items.length - 1] : items[0]).focus();
            }
            return;
        }

        if (!menu.hidden && (event.key === 'ArrowDown' || event.key === 'ArrowUp')) {
            const items = [...menu.querySelectorAll('button:not([disabled])')];
            const index = items.indexOf(document.activeElement);
            if (index !== -1) {
                event.preventDefault();
                const nextIndex = event.key === 'ArrowDown'
                    ? (index + 1) % items.length
                    : (index - 1 + items.length) % items.length;
                items[nextIndex]?.focus();
            }
        }
    });

    window.addEventListener('storage', (event) => {
        if (event.key === 'filament:theme:mode' || event.key === null) {
            theme = themes.includes(read('filament:theme:mode')) ? read('filament:theme:mode') : 'system';
        }
        if (event.key === 'training:font-size' || event.key === null) {
            font = fonts.includes(read('training:font-size')) ? read('training:font-size') : 'normal';
        }
        apply();
    });

    media.addEventListener('change', apply);
    document.addEventListener('DOMContentLoaded', apply);
    document.addEventListener('livewire:navigated', apply);
    document.addEventListener('livewire:navigating', (event) => event.detail?.onSwap?.(apply));
    document.addEventListener('DOMContentLoaded', () => {
        let scheduled = false;
        new MutationObserver(() => {
            if (scheduled) { return; }
            scheduled = true;
            requestAnimationFrame(() => { scheduled = false; enhanceTables(); });
        }).observe(document.body, { childList: true, subtree: true });
        document.fonts?.ready.then(enhanceTables);
    });
    window.addEventListener('resize', enhanceTables);
    apply();
})();

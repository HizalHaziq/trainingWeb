import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

Alpine.data('privateRegistrationAccess', () => ({
    message: '',
    init() {
        window.addEventListener('pagehide', () => this.$root.remove(), { once: true });
    },
    async copy() {
        const reference = this.$refs.reference.textContent.trim();
        const code = this.$refs.code.textContent.trim();

        try {
            await navigator.clipboard.writeText('Registration reference: ' + reference + '\nPrivate access code: ' + code);
            this.message = 'Access details copied.';
        } catch {
            this.message = 'Copy is unavailable. Select and copy the reference and code above.';
        }
    },
}));

Alpine.data('bannerCarousel', (count) => ({
    index: 0,
    count,
    playing: false,
    hovered: false,
    focused: false,
    timer: null,
    reducedMotion: false,
    motionQuery: null,
    onMotionChange: null,
    init() {
        this.motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.reducedMotion = this.motionQuery.matches;
        this.onMotionChange = (event) => {
            this.reducedMotion = event.matches;
            if (this.reducedMotion) this.pause();
        };
        this.motionQuery.addEventListener('change', this.onMotionChange);
    },
    destroy() {
        clearInterval(this.timer);
        this.motionQuery?.removeEventListener('change', this.onMotionChange);
    },
    next() { this.index = (this.index + 1) % this.count; },
    previous() { this.index = (this.index - 1 + this.count) % this.count; },
    goTo(index) { if (index >= 0 && index < this.count) this.index = index; },
    pause() { this.playing = false; clearInterval(this.timer); },
    togglePlayback() {
        if (this.playing) return this.pause();
        if (!this.reducedMotion && this.count > 1) { this.playing = true; this.schedule(); }
    },
    interact(state, value) { this[state] = value; this.schedule(); },
    schedule() {
        clearInterval(this.timer);
        if (this.playing && !this.reducedMotion && !this.hovered && !this.focused && this.count > 1) {
            this.timer = setInterval(() => this.next(), 7000);
        }
    },
}));

Livewire.start();

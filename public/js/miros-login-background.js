(() => {
    if (customElements.get('miros-login-background')) {
        return;
    }

    customElements.define('miros-login-background', class extends HTMLElement {
        connectedCallback() {
            this.stage = this.querySelector('[data-miros-stage]');
            this.tilt = this.querySelector('[data-miros-tilt]');
            this.reflection = this.querySelector('[data-miros-reflection]');
            this.nodes = [...this.querySelectorAll('[data-miros-node]')];
            this.toggle = this.parentElement.querySelector('[data-miros-motion-toggle]');
            this.motion = matchMedia('(prefers-reduced-motion: reduce)');
            this.pointer = matchMedia('(hover: hover) and (pointer: fine) and (min-width: 641px)');
            this.controller = new AbortController();
            this.current = { x: 0, y: 0, presence: 0, lightX: 440, lightY: 100 };
            this.target = { ...this.current };
            this.nodeCurrent = this.nodes.map(() => ({ x: 0, y: 0 }));
            this.nodeTarget = this.nodes.map(() => ({ x: 0, y: 0 }));
            this.frame = null;
            this.lastTime = null;
            this.userPaused = false;
            const options = { signal: this.controller.signal, passive: true };

            this.updateBounds = () => {
                this.bounds = this.stage.getBoundingClientRect();
                this.nodePositions = this.nodes.map((node) => ({ x: node.offsetLeft, y: node.offsetTop }));
                this.reset();
            };
            this.updatePreferences = () => {
                this.toggle.hidden = this.motion.matches;
                this.syncPlayback();
            };
            this.motion.addEventListener('change', this.updatePreferences, options);
            this.pointer.addEventListener('change', this.updatePreferences, options);
            window.addEventListener('pointermove', (event) => this.move(event), options);
            document.documentElement.addEventListener('pointerleave', () => this.reset(), options);
            window.addEventListener('blur', () => this.reset(), options);
            window.addEventListener('resize', this.updateBounds, options);
            document.addEventListener('visibilitychange', () => this.syncPlayback(), options);
            this.toggle.addEventListener('click', () => {
                this.userPaused = !this.userPaused;
                this.toggle.setAttribute('aria-pressed', String(this.userPaused));
                this.toggle.querySelector('[data-miros-motion-label]').textContent = this.userPaused ? 'Resume motion' : 'Pause motion';
                this.syncPlayback();
            }, { signal: this.controller.signal });
            this.resizeObserver = new ResizeObserver(this.updateBounds);
            this.resizeObserver.observe(this.stage);
            this.updateBounds();
            this.updatePreferences();
        }

        get interactive() {
            return !this.motion.matches && this.pointer.matches && !this.userPaused && !document.hidden;
        }

        syncPlayback() {
            this.toggleAttribute('data-paused', this.userPaused || this.motion.matches || document.hidden);
            if (!this.interactive) {
                cancelAnimationFrame(this.frame);
                this.frame = null;
                this.lastTime = null;
                this.reset(true);
            }
        }

        move(event) {
            if (!this.interactive || event.pointerType === 'touch') {
                return;
            }

            if (event.target.closest('.fi-simple-main, .miros-motion-toggle')) {
                this.reset();
                return;
            }

            const { left, top, width, height } = this.bounds;
            const x = (event.clientX - left) / width;
            const y = (event.clientY - top) / height;
            const distance = Math.hypot(Math.max(-x, 0, x - 1) * width, Math.max(-y, 0, y - 1) * height);
            const presence = Math.max(0, 1 - distance / 240);
            const hovered = Boolean(event.target.closest('[data-miros-tilt]'));
            const strength = hovered ? 1 : 0.6;
            this.toggleAttribute('data-hovered', hovered);
            this.target = {
                x: Math.max(-1, Math.min(1, (x - 0.5) * 2)) * presence * strength,
                y: Math.max(-1, Math.min(1, (y - 0.5) * 2)) * presence * strength,
                presence: presence * (hovered ? 0.9 : 0.5),
                lightX: Math.max(0, Math.min(880, x * 880)),
                lightY: Math.max(0, Math.min(210, y * 210)),
            };
            this.nodeTarget = this.nodePositions.map((node) => {
                const dx = node.x - event.clientX;
                const dy = node.y - event.clientY;
                const distance = Math.hypot(dx, dy);
                const force = Math.max(0, 1 - distance / 200) * 18;
                return { x: dx / (distance || 1) * force, y: dy / (distance || 1) * force };
            });
            this.schedule();
        }

        reset(immediate = false) {
            this.removeAttribute('data-hovered');
            Object.assign(this.target, { x: 0, y: 0, presence: 0 });
            this.nodeTarget = this.nodes.map(() => ({ x: 0, y: 0 }));
            if (immediate) {
                Object.assign(this.current, this.target);
                this.nodeCurrent = this.nodes.map(() => ({ x: 0, y: 0 }));
                this.render();
            } else if (this.interactive) {
                this.schedule();
            }
        }

        schedule() {
            if (this.frame === null) {
                this.frame = requestAnimationFrame((time) => this.animate(time));
            }
        }

        animate(time) {
            this.frame = null;
            if (!this.interactive) {
                return;
            }

            const delta = Math.min(64, this.lastTime === null ? 16.67 : time - this.lastTime);
            const easing = 1 - Math.exp(-delta / 140);
            let unsettled = false;
            for (const key of Object.keys(this.current)) {
                const difference = this.target[key] - this.current[key];
                this.current[key] += difference * easing;
                unsettled ||= Math.abs(difference) > 0.001;
            }
            this.nodeCurrent.forEach((node, index) => {
                for (const key of ['x', 'y']) {
                    const difference = this.nodeTarget[index][key] - node[key];
                    node[key] += difference * easing;
                    unsettled ||= Math.abs(difference) > 0.01;
                }
            });
            this.render();
            this.lastTime = unsettled ? time : null;
            if (unsettled) {
                this.schedule();
            }
        }

        render() {
            const { x, y, presence, lightX, lightY } = this.current;
            this.tilt.style.transform = `translate3d(${x * 9}px, ${y * 6}px, 0) rotateX(${-y * 6}deg) rotateY(${x * 8}deg)`;
            this.tilt.style.setProperty('--miros-presence', presence.toFixed(4));
            this.reflection.setAttribute('transform', `translate(${lightX.toFixed(2)} ${lightY.toFixed(2)})`);
            this.nodes.forEach((node, index) => {
                const { x, y } = this.nodeCurrent[index];
                node.style.transform = `translate3d(${x.toFixed(2)}px, ${y.toFixed(2)}px, 0)`;
            });
        }

        disconnectedCallback() {
            this.controller.abort();
            this.resizeObserver.disconnect();
            cancelAnimationFrame(this.frame);
        }
    });
})();

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('copyText', (value = '') => ({
    value,
    copied: false,
    async copy() {
        if (!this.value) {
            return;
        }

        try {
            await navigator.clipboard.writeText(this.value);
            this.copied = true;
            setTimeout(() => {
                this.copied = false;
            }, 2000);
        } catch {
            this.copied = false;
        }
    },
}));

Alpine.start();

function initScrollReveal() {
    const targets = document.querySelectorAll('[data-reveal]');
    if (!targets.length) {
        return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion || typeof IntersectionObserver === 'undefined') {
        targets.forEach((el) => el.classList.add('is-revealed'));
        return;
    }

    document.documentElement.classList.add('reveal-enabled');

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                const el = entry.target;
                const delay = Number(el.getAttribute('data-reveal-delay') || 0);
                if (delay > 0) {
                    el.style.transitionDelay = `${delay}ms`;
                }

                el.classList.add('is-revealed');
                observer.unobserve(el);
            });
        },
        {
            threshold: 0.12,
            rootMargin: '0px 0px -28px 0px',
        },
    );

    targets.forEach((el) => observer.observe(el));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScrollReveal, { once: true });
} else {
    initScrollReveal();
}

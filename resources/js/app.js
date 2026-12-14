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

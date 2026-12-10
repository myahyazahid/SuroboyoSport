// Daftarkan service worker untuk PWA (hanya di HTTPS atau localhost).
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

// Kartu QRIS: simpan / bagikan kode sebagai PNG, supaya pemain bisa bayar dari HP yang sama.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('qrisCard', (filename) => ({
        canShare: false,
        failed: false,

        init() {
            const probe = new File([''], filename, { type: 'image/png' });
            this.canShare = Boolean(navigator.canShare?.({ files: [probe] }));
        },

        async toFile() {
            const size = 1024;
            const svg = this.$refs.qr.querySelector('svg').cloneNode(true);
            svg.setAttribute('width', size);
            svg.setAttribute('height', size);

            const image = new Image();
            image.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(new XMLSerializer().serializeToString(svg));
            await image.decode();

            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = size;
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, size, size);
            ctx.drawImage(image, 0, 0, size, size);

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
            return new File([blob], filename, { type: 'image/png' });
        },

        async download() {
            this.failed = false;
            try {
                const url = URL.createObjectURL(await this.toFile());
                const link = Object.assign(document.createElement('a'), { href: url, download: filename });
                link.click();
                setTimeout(() => URL.revokeObjectURL(url), 1000);
            } catch {
                this.failed = true;
            }
        },

        async share() {
            this.failed = false;
            try {
                await navigator.share({ files: [await this.toFile()], title: 'QRIS Suroboyo Sport' });
            } catch (e) {
                // Pemain menutup lembar bagikan: bukan kegagalan.
                this.failed = e.name !== 'AbortError';
            }
        },
    }));
});

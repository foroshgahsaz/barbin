(function () {
    const loadScript = (src) =>
        new Promise((resolve, reject) => {
            if (document.querySelector(`script[src="${src}"]`)) {
                resolve();
                return;
            }
            const script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = () => resolve();
            script.onerror = () => reject(new Error('بارگذاری کتابخانه اسکن ناموفق بود.'));
            document.head.appendChild(script);
        });

    const register = () => {
        if (typeof Alpine === 'undefined') {
            return;
        }

        Alpine.data('barbinBarcodeCamera', (config) => ({
            open: false,
            busy: false,
            error: null,
            scanner: null,
            regionId: null,
            wireModel: config.wireModel ?? 'serial',
            afterScan: config.afterScan ?? null,
            label: config.label ?? 'اسکن با دوربین',

            init() {
                this.regionId = this.$id('barcode-camera-region');
            },

            async toggle() {
                if (this.open) {
                    await this.stop();
                    return;
                }
                await this.start();
            },

            async ensureLibrary() {
                if (typeof Html5Qrcode !== 'undefined') {
                    return;
                }
                await loadScript('https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js');
            },

            async start() {
                this.error = null;
                this.busy = true;
                try {
                    if (!window.isSecureContext) {
                        throw new Error('برای دوربین باید از HTTPS استفاده شود.');
                    }
                    await this.ensureLibrary();
                    this.open = true;
                    await this.$nextTick();
                    const region = document.getElementById(this.regionId);
                    if (!region) {
                        throw new Error('ناحیه دوربین پیدا نشد.');
                    }
                    region.innerHTML = '';
                    this.scanner = new Html5Qrcode(this.regionId);
                    const formats =
                        typeof Html5QrcodeSupportedFormats !== 'undefined'
                            ? [Html5QrcodeSupportedFormats.CODE_128]
                            : undefined;
                    await this.scanner.start(
                        { facingMode: 'environment' },
                        {
                            fps: 12,
                            qrbox: (width, height) => ({
                                width: Math.min(width * 0.92, 420),
                                height: Math.min(height * 0.38, 140),
                            }),
                            ...(formats ? { formatsToSupport: formats } : {}),
                        },
                        (decodedText) => this.onDecoded(decodedText),
                        () => {},
                    );
                } catch (e) {
                    this.error = e?.message ?? 'شروع دوربین ممکن نشد.';
                    this.open = false;
                    await this.stop();
                } finally {
                    this.busy = false;
                }
            },

            async stop() {
                this.open = false;
                if (this.scanner) {
                    try {
                        if (this.scanner.isScanning) {
                            await this.scanner.stop();
                        }
                        await this.scanner.clear();
                    } catch (_) {
                        /* ignore teardown errors */
                    }
                    this.scanner = null;
                }
            },

            async onDecoded(text) {
                const value = String(text ?? '').trim();
                if (value === '') {
                    return;
                }
                await this.stop();
                if (this.$wire && this.wireModel) {
                    await this.$wire.set(this.wireModel, value);
                    if (this.afterScan) {
                        await this.$wire.call(this.afterScan);
                    }
                }
            },
        }));
    };

    document.addEventListener('alpine:init', register);
    if (typeof Alpine !== 'undefined') {
        register();
    }
})();
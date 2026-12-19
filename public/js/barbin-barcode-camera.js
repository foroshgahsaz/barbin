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

    const pickCamera = async () => {
        const devices = await Html5Qrcode.getCameras();
        if (!devices || devices.length === 0) {
            throw new Error('دوربینی پیدا نشد. از مرورگر موبایل با HTTPS استفاده کنید.');
        }
        const back = devices.find((d) => /back|rear|environment/i.test(d.label));
        return (back ?? devices[devices.length - 1]).id;
    };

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

            clearRegion() {
                const region = document.getElementById(this.regionId);
                if (region) {
                    region.innerHTML = '';
                }
            },

            async start() {
                this.error = null;
                this.busy = true;
                this.clearRegion();
                try {
                    if (!window.isSecureContext) {
                        throw new Error('برای دوربین باید از HTTPS استفاده شود.');
                    }
                    if (!navigator.mediaDevices?.getUserMedia) {
                        throw new Error('این مرورگر/دستگاه از دوربین پشتیبانی نمی‌کند — سریال را دستی وارد کنید.');
                    }
                    await this.ensureLibrary();
                    await this.$nextTick();
                    const region = document.getElementById(this.regionId);
                    if (!region) {
                        throw new Error('ناحیه دوربین پیدا نشد.');
                    }
                    this.scanner = new Html5Qrcode(this.regionId);
                    const cameraId = await pickCamera();
                    const formats =
                        typeof Html5QrcodeSupportedFormats !== 'undefined'
                            ? [Html5QrcodeSupportedFormats.CODE_128]
                            : undefined;
                    this.open = true;
                    await this.scanner.start(
                        cameraId,
                        {
                            fps: 10,
                            qrbox: { width: 280, height: 100 },
                            aspectRatio: 1.777,
                            ...(formats ? { formatsToSupport: formats } : {}),
                        },
                        (decodedText) => this.onDecoded(decodedText),
                        () => {},
                    );
                } catch (e) {
                    this.error = e?.message ?? 'شروع دوربین ممکن نشد.';
                    this.open = false;
                    this.clearRegion();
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
                this.clearRegion();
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
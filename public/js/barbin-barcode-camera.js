(function () {
    const resolveZxingLib = () => {
        const lib = window.ZXingBrowser ?? window.ZXing;
        if (lib?.BrowserMultiFormatReader) {
            return lib;
        }

        return null;
    };

    const loadScript = (src) =>
        new Promise((resolve, reject) => {
            const existing = resolveZxingLib();
            if (existing) {
                resolve(existing);
                return;
            }

            const base = src.split('?')[0];
            const tag = document.querySelector(`script[src^="${base}"]`);

            const settle = () => {
                const lib = resolveZxingLib();
                if (lib) {
                    resolve(lib);
                    return;
                }
                reject(new Error('کتابخانه ZXing بارگذاری نشد.'));
            };

            if (tag) {
                tag.addEventListener('load', settle, { once: true });
                tag.addEventListener('error', () => reject(new Error('بارگذاری ZXing از سرور ناموفق بود.')), {
                    once: true,
                });
                return;
            }

            const script = document.createElement('script');
            script.src = src;
            script.async = true;
            script.onload = settle;
            script.onerror = () => reject(new Error('بارگذاری ZXing از سرور ناموفق بود.'));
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
            regionId: null,
            mediaStream: null,
            videoEl: null,
            detectRaf: null,
            zxingControls: null,
            zxingReader: null,
            wireModel: config.wireModel ?? 'serial',
            afterScan: config.afterScan ?? null,
            label: config.label ?? 'اسکن با دوربین',
            zxingScript: config.zxingScript ?? '/js/zxing-browser.min.js',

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

            clearRegion() {
                const region = document.getElementById(this.regionId);
                if (region) {
                    region.innerHTML = '';
                }
            },

            normalizeSerial(text) {
                let value = String(text ?? '').trim().toUpperCase();
                if (value === '') {
                    return '';
                }
                value = value.split(/\s/)[0].replace(/[^A-Z0-9-]/g, '');
                if (value.startsWith('BRB-')) {
                    return value;
                }
                const match = value.match(/BRB-[A-Z0-9-]+/);
                return match ? match[0] : value;
            },

            async ensureZxing() {
                if (this.zxingReader) {
                    return this.zxingReader;
                }
                const ZXing = await loadScript(this.zxingScript);
                this.zxingReader = new ZXing.BrowserMultiFormatReader(undefined, 300);

                return this.zxingReader;
            },

            async scanImageFile(file) {
                if (!file) {
                    return;
                }
                this.error = null;
                this.busy = true;
                try {
                    const reader = await this.ensureZxing();
                    const url = URL.createObjectURL(file);
                    try {
                        const img = new Image();
                        img.decoding = 'async';
                        await new Promise((resolve, reject) => {
                            img.onload = () => resolve();
                            img.onerror = () => reject(new Error('خواندن تصویر ناموفق بود.'));
                            img.src = url;
                        });
                        const result = await reader.decodeFromImageElement(img);
                        const raw = this.normalizeSerial(result.getText());
                        if (!raw) {
                            throw new Error('بارکدی در تصویر شناخته نشد.');
                        }
                        await this.onDecoded(raw);
                    } finally {
                        URL.revokeObjectURL(url);
                    }
                } catch (e) {
                    this.error = e?.message ?? 'اسکن از عکس ناموفق بود.';
                } finally {
                    this.busy = false;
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
                        throw new Error('دوربین در دسترس نیست — از «عکس از بارکد» استفاده کنید.');
                    }
                    await this.$nextTick();
                    const region = document.getElementById(this.regionId);
                    if (region) {
                        const video = document.createElement('video');
                        video.setAttribute('playsinline', 'true');
                        video.setAttribute('muted', 'true');
                        video.className = 'barbin-camera-video';
                        region.appendChild(video);
                        this.videoEl = video;

                        this.mediaStream = await navigator.mediaDevices.getUserMedia({
                            audio: false,
                            video: {
                                facingMode: { ideal: 'environment' },
                                width: { ideal: 1920 },
                                height: { ideal: 1080 },
                            },
                        });
                        video.srcObject = this.mediaStream;
                        await video.play();
                        this.open = true;

                        const startedNative = await this.tryBarcodeDetector(video);
                        if (!startedNative) {
                            await this.startZxing(video);
                        }
                    } else {
                        throw new Error('ناحیه دوربین پیدا نشد.');
                    }
                } catch (e) {
                    this.error = e?.message ?? 'شروع دوربین ممکن نشد.';
                    this.open = false;
                    await this.stop();
                } finally {
                    this.busy = false;
                }
            },

            async tryBarcodeDetector(video) {
                if (typeof BarcodeDetector === 'undefined') {
                    return false;
                }
                try {
                    const supported = await BarcodeDetector.getSupportedFormats();
                    const formats = ['qr_code', 'code_128', 'code_39'].filter((f) => supported.includes(f));
                    if (formats.length === 0) {
                        return false;
                    }
                    const detector = new BarcodeDetector({ formats });

                    const tick = async () => {
                        if (!this.open || !this.videoEl) {
                            return;
                        }
                        if (video.readyState < 2) {
                            this.detectRaf = requestAnimationFrame(tick);
                            return;
                        }
                        try {
                            const detected = await detector.detect(video);
                            if (detected?.length) {
                                const raw = this.normalizeSerial(detected[0].rawValue);
                                if (raw) {
                                    await this.onDecoded(raw);
                                    return;
                                }
                            }
                        } catch (_) {
                            /* skip frame */
                        }
                        this.detectRaf = requestAnimationFrame(tick);
                    };
                    this.detectRaf = requestAnimationFrame(tick);

                    return true;
                } catch (_) {
                    return false;
                }
            },

            async startZxing(video) {
                try {
                    const reader = await this.ensureZxing();
                    this.zxingControls = await reader.decodeFromVideoElement(video, (result) => {
                        if (!this.open || !result) {
                            return;
                        }
                        const raw = this.normalizeSerial(result.getText());
                        if (raw) {
                            this.onDecoded(raw);
                        }
                    });
                } catch (e) {
                    this.error =
                        (e?.message ?? 'اسکن زنده ناموفق بود.') +
                        ' — دکمه «عکس از بارکد» را امتحان کنید.';
                    await this.stop();
                }
            },

            async stop() {
                this.open = false;
                if (this.detectRaf) {
                    cancelAnimationFrame(this.detectRaf);
                    this.detectRaf = null;
                }
                if (this.zxingControls) {
                    try {
                        this.zxingControls.stop();
                    } catch (_) {
                        /* ignore */
                    }
                    this.zxingControls = null;
                }
                if (this.mediaStream) {
                    this.mediaStream.getTracks().forEach((track) => track.stop());
                    this.mediaStream = null;
                }
                this.videoEl = null;
                this.clearRegion();
            },

            async onDecoded(text) {
                const value = this.normalizeSerial(text);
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
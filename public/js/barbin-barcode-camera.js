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
            detectTimer: null,
            zxingControls: null,
            zxingReader: null,
            decoding: false,
            lastDecodeAt: 0,
            wireModel: config.wireModel ?? 'serial',
            afterScan: config.afterScan ?? null,
            label: config.label ?? 'اسکن با دوربین',
            zxingScript: config.zxingScript ?? '/js/zxing-browser.min.js',
            autoStart: config.autoStart !== false,

            init() {
                this.regionId = this.$id('barcode-camera-region');
                if (this.autoStart) {
                    this.$nextTick(() => {
                        this.start();
                    });
                }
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
                this.zxingReader = new ZXing.BrowserMultiFormatReader(undefined, 250);

                return this.zxingReader;
            },

            async pickBackCameraDeviceId() {
                if (!navigator.mediaDevices?.enumerateDevices) {
                    return undefined;
                }
                try {
                    const devices = await navigator.mediaDevices.enumerateDevices();
                    const videoInputs = devices.filter((d) => d.kind === 'videoinput');
                    const back = videoInputs.find((d) => /back|rear|environment/i.test(d.label));
                    return (back ?? videoInputs[videoInputs.length - 1])?.deviceId;
                } catch (_) {
                    return undefined;
                }
            },

            async start() {
                if (this.busy || this.open) {
                    return;
                }
                this.error = null;
                this.busy = true;
                this.open = true;
                this.clearRegion();
                try {
                    if (!window.isSecureContext) {
                        throw new Error('برای دوربین باید از HTTPS استفاده شود.');
                    }
                    if (!navigator.mediaDevices?.getUserMedia) {
                        throw new Error('دوربین در این مرورگر پشتیبانی نمی‌شود.');
                    }
                    await this.$nextTick();
                    const region = document.getElementById(this.regionId);
                    if (!region) {
                        throw new Error('ناحیه دوربین پیدا نشد.');
                    }

                    const video = document.createElement('video');
                    video.setAttribute('playsinline', 'true');
                    video.setAttribute('webkit-playsinline', 'true');
                    video.setAttribute('muted', 'true');
                    video.setAttribute('autoplay', 'true');
                    video.className = 'barbin-camera-video';
                    region.appendChild(video);
                    this.videoEl = video;

                    const deviceId = await this.pickBackCameraDeviceId();
                    const videoConstraints = deviceId
                        ? { deviceId: { exact: deviceId }, width: { ideal: 1920 }, height: { ideal: 1080 } }
                        : {
                              facingMode: { ideal: 'environment' },
                              width: { ideal: 1920 },
                              height: { ideal: 1080 },
                          };

                    this.mediaStream = await navigator.mediaDevices.getUserMedia({
                        audio: false,
                        video: videoConstraints,
                    });
                    video.srcObject = this.mediaStream;
                    await video.play();

                    const startedNative = await this.tryBarcodeDetector(video);
                    if (!startedNative) {
                        await this.startZxing(video, deviceId);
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
                    const formats = ['qr_code', 'code_128', 'code_39', 'ean_13'].filter((f) =>
                        supported.includes(f),
                    );
                    if (formats.length === 0) {
                        return false;
                    }
                    const detector = new BarcodeDetector({ formats });

                    const tick = async () => {
                        if (!this.open || !this.videoEl) {
                            return;
                        }
                        if (video.readyState < 2 || this.decoding) {
                            this.detectTimer = window.setTimeout(tick, 120);
                            return;
                        }
                        this.decoding = true;
                        try {
                            const detected = await detector.detect(video);
                            if (detected?.length) {
                                for (const item of detected) {
                                    const raw = this.normalizeSerial(item.rawValue);
                                    if (raw && raw.startsWith('BRB-')) {
                                        await this.onDecoded(raw);
                                        return;
                                    }
                                }
                            }
                        } catch (_) {
                            /* skip frame */
                        } finally {
                            this.decoding = false;
                        }
                        this.detectTimer = window.setTimeout(tick, 180);
                    };
                    this.detectTimer = window.setTimeout(tick, 200);

                    return true;
                } catch (_) {
                    return false;
                }
            },

            async startZxing(video, deviceId) {
                try {
                    const reader = await this.ensureZxing();
                    const onResult = (result) => {
                        if (!this.open || !result || this.decoding) {
                            return;
                        }
                        const now = Date.now();
                        if (now - this.lastDecodeAt < 800) {
                            return;
                        }
                        const raw = this.normalizeSerial(result.getText());
                        if (raw && raw.startsWith('BRB-')) {
                            this.lastDecodeAt = now;
                            this.onDecoded(raw);
                        }
                    };

                    if (deviceId && reader.decodeFromVideoDevice) {
                        this.zxingControls = await reader.decodeFromVideoDevice(deviceId, video, onResult);
                    } else {
                        this.zxingControls = await reader.decodeFromVideoElement(video, onResult);
                    }
                } catch (e) {
                    this.error = e?.message ?? 'اسکن زنده ناموفق بود.';
                    await this.stop();
                }
            },

            async stop() {
                this.open = false;
                if (this.detectTimer) {
                    clearTimeout(this.detectTimer);
                    this.detectTimer = null;
                }
                if (this.zxingControls) {
                    try {
                        this.zxingControls.stop();
                    } catch (_) {
                        /* ignore */
                    }
                    this.zxingControls = null;
                }
                if (this.zxingReader) {
                    try {
                        this.zxingReader.reset();
                    } catch (_) {
                        /* ignore */
                    }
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
                if (value === '' || !value.startsWith('BRB-')) {
                    return;
                }
                if (this.decoding && this.lastDecodeAt && Date.now() - this.lastDecodeAt < 500) {
                    return;
                }
                this.lastDecodeAt = Date.now();
                this.decoding = true;
                await this.stop();
                if (this.$wire && this.wireModel) {
                    await this.$wire.set(this.wireModel, value);
                    if (this.afterScan) {
                        await this.$wire.call(this.afterScan);
                    }
                }
                this.decoding = false;
            },
        }));
    };

    document.addEventListener('alpine:init', register);
    if (typeof Alpine !== 'undefined') {
        register();
    }
})();
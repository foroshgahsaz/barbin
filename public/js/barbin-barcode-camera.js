(function () {
    const ZXING_BROWSER = 'https://esm.sh/@zxing/browser@0.1.5';
    const ZXING_LIBRARY = 'https://esm.sh/@zxing/library@0.21.3';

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

            clearRegion() {
                const region = document.getElementById(this.regionId);
                if (region) {
                    region.innerHTML = '';
                }
            },

            normalizeSerial(text) {
                const value = String(text ?? '').trim();
                if (value === '') {
                    return '';
                }
                const upper = value.toUpperCase();
                const match = upper.match(/BRB-[A-Z0-9]+-[A-Z0-9]+-[SLN]/);
                return match ? match[0] : value;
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
                        throw new Error('این مرورگر از دوربین پشتیبانی نمی‌کند — سریال را دستی وارد کنید.');
                    }
                    await this.$nextTick();
                    const region = document.getElementById(this.regionId);
                    if (!region) {
                        throw new Error('ناحیه دوربین پیدا نشد.');
                    }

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
                    const formats = ['code_128', 'code_39', 'ean_13'].filter((f) => supported.includes(f));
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
                const browserMod = await import(ZXING_BROWSER);
                const libMod = await import(ZXING_LIBRARY);
                const reader = new browserMod.BrowserMultiFormatReader();
                const hints = new Map();
                hints.set(libMod.DecodeHintType.POSSIBLE_FORMATS, [libMod.BarcodeFormat.CODE_128]);
                hints.set(libMod.DecodeHintType.TRY_HARDER, true);
                reader.setHints(hints);

                this.zxingControls = await reader.decodeFromVideoElement(video, (result) => {
                    if (!this.open || !result) {
                        return;
                    }
                    const raw = this.normalizeSerial(result.getText());
                    if (raw) {
                        this.onDecoded(raw);
                    }
                });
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
(function () {
    const cfg = window.barbinZebraConfig || {};

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.content) {
            return meta.content;
        }

        const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
        return match ? decodeURIComponent(match[1]) : '';
    }

    function waitForQz(maxAttempts = 80) {
        return new Promise((resolve, reject) => {
            let attempts = 0;
            const tick = () => {
                if (window.qz) {
                    resolve(window.qz);
                    return;
                }
                attempts += 1;
                if (attempts >= maxAttempts) {
                    reject(new Error('QZ Tray لود نشد. برنامه QZ Tray را اجرا کنید (آیکن کنار ساعت ویندوز).'));

                    return;
                }
                setTimeout(tick, 125);
            };
            tick();
        });
    }

    async function connectQz(qz) {
        if (qz.websocket.isActive()) {
            return;
        }

        await qz.websocket.connect();
    }

    function normalizePrinterName(name) {
        return String(name || '')
            .trim()
            .replace(/ZDdesigner/gi, 'ZDesigner');
    }

    async function resolvePrinterName(qz) {
        let requested = normalizePrinterName(cfg.printerName || '');
        const all = await qz.printers.find();

        if (requested === '') {
            const defaultPrinter = await qz.printers.getDefault();
            if (defaultPrinter) {
                return defaultPrinter;
            }
            const zebraLike = all.find((p) => /zdesigner|zebra|gk888/i.test(p));
            if (zebraLike) {
                return zebraLike;
            }

            throw new Error(
                'پرینتر پیش‌فرض ویندوز مشخص نیست. در تنظیمات برچسب نام دقیق پرینتر را از Control Panel کپی کنید.\nموجود: '+all.slice(0, 8).join(' | '),
            );
        }

        const exact = all.find((p) => p === requested);
        if (exact) {
            return exact;
        }

        const ci = all.find((p) => p.toLowerCase() === requested.toLowerCase());
        if (ci) {
            return ci;
        }

        const partial = all.find((p) => p.toLowerCase().includes(requested.toLowerCase())
            || requested.toLowerCase().includes(p.toLowerCase()));
        if (partial) {
            return partial;
        }

        throw new Error(
            'پرینتر «'+requested+'» پیدا نشد.\n'
            +'نام درست را از «لیست پرینترهای QZ» بگیرید (تنظیمات برچسب).\n'
            +'موجود: '+all.join(' | '),
        );
    }

    async function printZpl(qz, zpl) {
        const printerName = await resolvePrinterName(qz);
        const config = qz.configs.create(printerName);

        await qz.print(config, [{
            type: 'raw',
            format: 'plain',
            data: zpl,
        }]);

        return printerName;
    }

    function zplRoute(template, token) {
        const t = String(template || '');
        if (t.includes('__TOKEN__')) {
            return t.replace('__TOKEN__', encodeURIComponent(token));
        }
        const base = t.replace(/\/+$/, '') || '/warehouse/labels/zpl/job';

        return base + '/' + encodeURIComponent(token);
    }

    async function markPrinted(token) {
        let printedUrl = cfg.printedUrlTemplate
            ? zplRoute(cfg.printedUrlTemplate, token)
            : null;
        if (! printedUrl) {
            printedUrl = zplRoute(cfg.printedUrlBase || '/warehouse/labels/zpl/job', token) + '/printed';
        }
        const markResponse = await fetch(printedUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': csrfToken(),
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: '{}',
        });

        if (! markResponse.ok) {
            let detail = '';
            try {
                const payload = await markResponse.json();
                if (payload && payload.message) {
                    detail = String(payload.message);
                }
            } catch (ignore) {
                detail = await markResponse.text();
            }
            const status = markResponse.status;
            throw new Error(
                'چاپ انجام شد ولی ثبت «چاپ شده» در سامانه ناموفق بود.'
                + (detail ? '\n'+detail : '')
                + (status ? '\n(HTTP '+status+')' : ''),
            );
        }

        return markResponse.json();
    }

    async function runZebraJob(zpl, token) {
        const qz = await waitForQz();
        await connectQz(qz);
        const usedPrinter = await printZpl(qz, zpl);

        const marked = await markPrinted(token);

        if (window.Livewire && typeof window.Livewire.dispatch === 'function') {
            window.Livewire.dispatch('barbin-zebra-printed');
        }

        return { usedPrinter, marked };
    }

    function alertZebraError(error) {
        const message = error && error.message ? error.message : String(error);
        window.dispatchEvent(new CustomEvent('barbin-fullscreen-alert', {
            detail: {
                title: 'چاپ Zebra',
                body: message,
            },
        }));
    }

    window.barbinZebraListPrinters = async function () {
        try {
            const qz = await waitForQz();
            await connectQz(qz);
            const all = await qz.printers.find();
            const def = await qz.printers.getDefault();
            window.alert(
                'پیش‌فرض ویندوز:\n'+(def || '(خالی)')+'\n\n'
                +'همه پرینترها (همین نام را در تنظیمات برچسب بگذارید):\n'
                +all.join('\n'),
            );

            return { default: def, printers: all };
        } catch (error) {
            alertZebraError(error);
            throw error;
        }
    };

    window.barbinZebraPrintInline = async function (job) {
        try {
            if (! job || ! job.zpl || ! job.token) {
                throw new Error('داده چاپ ناقص است.');
            }

            return await runZebraJob(job.zpl, job.token);
        } catch (error) {
            alertZebraError(error);
            throw error;
        }
    };

    window.barbinZebraPrintFromToken = async function (token) {
        const jobUrl = cfg.jobUrlTemplate
            ? zplRoute(cfg.jobUrlTemplate, token)
            : zplRoute(cfg.jobUrlBase || '/warehouse/labels/zpl/job/', token);

        try {
            const zplResponse = await fetch(jobUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'text/plain' },
            });

            if (! zplResponse.ok) {
                if (zplResponse.status === 404) {
                    throw new Error(
                        'فایل چاپ روی سرور پیدا نشد. یک‌بار php artisan migrate روی سرور و دیپلوی آخر را چک کنید.',
                    );
                }

                throw new Error('دریافت فایل ZPL ناموفق بود (کد '+zplResponse.status+').');
            }

            const zpl = await zplResponse.text();

            return await runZebraJob(zpl, token);
        } catch (error) {
            alertZebraError(error);
            throw error;
        }
    };
})();
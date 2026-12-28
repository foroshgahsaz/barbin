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

    async function printZpl(qz, zpl) {
        const printerName = (cfg.printerName || '').trim();
        const config = printerName !== ''
            ? qz.configs.create(printerName)
            : qz.configs.create(null);

        await qz.print(config, [{
            type: 'raw',
            format: 'plain',
            data: zpl,
        }]);
    }

    async function markPrinted(token) {
        const printedUrl = (cfg.printedUrlBase || '/warehouse/labels/zpl/job/') + encodeURIComponent(token) + '/printed';
        const markResponse = await fetch(printedUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: '{}',
        });

        if (! markResponse.ok) {
            throw new Error('چاپ انجام شد ولی ثبت «چاپ شده» در سامانه ناموفق بود.');
        }

        return markResponse.json();
    }

    async function runZebraJob(zpl, token) {
        const qz = await waitForQz();
        await connectQz(qz);
        await printZpl(qz, zpl);

        return markPrinted(token);
    }

    function alertZebraError(error) {
        const message = error && error.message ? error.message : String(error);
        window.alert('چاپ Zebra: '+message+'\n\nQZ Tray باید روی همین PC اجرا باشد. نام پرینتر را در «تنظیمات برچسب» چک کنید.');
    }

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
        const jobUrl = (cfg.jobUrlBase || '/warehouse/labels/zpl/job/') + encodeURIComponent(token);

        try {
            const zplResponse = await fetch(jobUrl, {
                credentials: 'same-origin',
                headers: { Accept: 'text/plain' },
            });

            if (! zplResponse.ok) {
                if (zplResponse.status === 404) {
                    throw new Error(
                        'فایل چاپ روی سرور پیدا نشد. یک‌بار `php artisan migrate` روی سرور و دیپلوی آخر را چک کنید.',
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
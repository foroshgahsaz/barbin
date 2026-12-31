(function () {
    let boundKeydown = null;
    let modalEl = null;

    function ensureModal() {
        if (modalEl) {
            return modalEl;
        }

        modalEl = document.createElement('div');
        modalEl.id = 'barbin-fs-alert';
        modalEl.className = 'barbin-fs-alert';
        modalEl.setAttribute('role', 'alertdialog');
        modalEl.setAttribute('aria-modal', 'true');
        modalEl.hidden = true;
        modalEl.innerHTML = ''
            + '<div class="barbin-fs-alert__backdrop" data-barbin-fs-close></div>'
            + '<div class="barbin-fs-alert__panel">'
            + '  <header class="barbin-fs-alert__header">'
            + '    <h2 class="barbin-fs-alert__title" id="barbin-fs-alert-title"></h2>'
            + '    <button type="button" class="barbin-fs-alert__close" data-barbin-fs-close aria-label="بستن">&times;</button>'
            + '  </header>'
            + '  <div class="barbin-fs-alert__body">'
            + '    <p class="barbin-fs-alert__message" id="barbin-fs-alert-body"></p>'
            + '    <p class="barbin-fs-alert__hint">برای بستن کلید <kbd>*</kbd> را بزنید.</p>'
            + '  </div>'
            + '  <footer class="barbin-fs-alert__footer">'
            + '    <button type="button" class="barbin-fs-alert__btn" data-barbin-fs-close>بستن (*)</button>'
            + '  </footer>'
            + '</div>';

        modalEl.querySelectorAll('[data-barbin-fs-close]').forEach((node) => {
            node.addEventListener('click', closeBarbinFullscreenAlert);
        });

        document.body.appendChild(modalEl);

        return modalEl;
    }

    function normalizeDetail(detail) {
        if (detail == null) {
            return { title: 'خطا', body: '' };
        }
        if (Array.isArray(detail)) {
            return normalizeDetail(detail[0]);
        }
        if (typeof detail === 'object') {
            return {
                title: detail.title != null ? String(detail.title) : 'خطا',
                body: detail.body != null ? String(detail.body) : '',
            };
        }

        return { title: 'خطا', body: String(detail) };
    }

    function bindKeys() {
        if (boundKeydown) {
            return;
        }
        boundKeydown = (event) => {
            if (! modalEl || modalEl.hidden) {
                return;
            }
            if (event.key === '*' || event.key === 'Escape' || event.code === 'NumpadMultiply') {
                event.preventDefault();
                closeBarbinFullscreenAlert();
            }
        };
        window.addEventListener('keydown', boundKeydown, true);
    }

    function unbindKeys() {
        if (! boundKeydown) {
            return;
        }
        window.removeEventListener('keydown', boundKeydown, true);
        boundKeydown = null;
    }

    function openBarbinFullscreenAlert(detail) {
        const { title, body } = normalizeDetail(detail);
        const el = ensureModal();
        el.querySelector('#barbin-fs-alert-title').textContent = title;
        el.querySelector('#barbin-fs-alert-body').textContent = body;
        el.hidden = false;
        document.documentElement.classList.add('barbin-fs-alert-open');
        bindKeys();
    }

    function closeBarbinFullscreenAlert() {
        if (! modalEl) {
            return;
        }
        modalEl.hidden = true;
        document.documentElement.classList.remove('barbin-fs-alert-open');
        unbindKeys();
    }

    window.barbinOpenFullscreenAlert = openBarbinFullscreenAlert;
    window.barbinCloseFullscreenAlert = closeBarbinFullscreenAlert;

    window.addEventListener('barbin-fullscreen-alert', (event) => {
        openBarbinFullscreenAlert(event.detail);
    });

    document.addEventListener('livewire:init', () => {
        if (typeof Livewire === 'undefined' || typeof Livewire.on !== 'function') {
            return;
        }
        Livewire.on('barbin-fullscreen-alert', (payload) => {
            openBarbinFullscreenAlert(payload);
        });
    });
})();
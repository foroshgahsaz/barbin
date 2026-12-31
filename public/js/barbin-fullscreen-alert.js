(function () {
    function barbinFullscreenAlert() {
        return {
            visible: false,
            title: 'خطا',
            body: '',
            boundKeydown: null,
            show(detail) {
                const d = detail && typeof detail === 'object' ? detail : {};
                this.title = d.title ? String(d.title) : 'خطا';
                this.body = d.body ? String(d.body) : '';
                this.visible = true;
                document.documentElement.classList.add('barbin-fs-alert-open');
                this.bindKeys();
            },
            close() {
                this.visible = false;
                document.documentElement.classList.remove('barbin-fs-alert-open');
                this.unbindKeys();
            },
            bindKeys() {
                if (this.boundKeydown) {
                    return;
                }
                this.boundKeydown = (event) => {
                    if (! this.visible) {
                        return;
                    }
                    if (event.key === '*' || event.key === 'Escape' || event.code === 'NumpadMultiply') {
                        event.preventDefault();
                        this.close();
                    }
                };
                window.addEventListener('keydown', this.boundKeydown, true);
            },
            unbindKeys() {
                if (! this.boundKeydown) {
                    return;
                }
                window.removeEventListener('keydown', this.boundKeydown, true);
                this.boundKeydown = null;
            },
        };
    }

    window.barbinFullscreenAlert = barbinFullscreenAlert;
})();
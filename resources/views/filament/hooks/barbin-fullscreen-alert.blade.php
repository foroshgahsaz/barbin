<div
    x-data="barbinFullscreenAlert()"
    x-on:barbin-fullscreen-alert.window="show($event.detail)"
    x-show="visible"
    x-cloak
    x-transition.opacity.duration.200ms
    @class(['barbin-fs-alert'])
    role="alertdialog"
    aria-modal="true"
    :aria-hidden="! visible"
    style="display: none;"
>
    <div class="barbin-fs-alert__backdrop" @click="close()"></div>
    <div class="barbin-fs-alert__panel" @click.stop>
        <header class="barbin-fs-alert__header">
            <h2 class="barbin-fs-alert__title" x-text="title"></h2>
            <button type="button" class="barbin-fs-alert__close" @click="close()" aria-label="بستن">
                <span aria-hidden="true">&times;</span>
            </button>
        </header>
        <div class="barbin-fs-alert__body">
            <p class="barbin-fs-alert__message" x-text="body"></p>
            <p class="barbin-fs-alert__hint">برای بستن کلید <kbd>*</kbd> را بزنید.</p>
        </div>
        <footer class="barbin-fs-alert__footer">
            <button type="button" class="barbin-fs-alert__btn" @click="close()">بستن (*)</button>
        </footer>
    </div>
</div>
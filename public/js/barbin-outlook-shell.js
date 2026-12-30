(function () {
    'use strict';

    function syncChromeHeight() {
        var chrome = document.querySelector('.barbin-outlook-chrome');
        var height = chrome ? chrome.offsetHeight : 0;
        document.documentElement.style.setProperty('--barbin-outlook-chrome-height', height + 'px');
    }

    function tableSearchInput() {
        return document.querySelector('.fi-ta-search-field input, .fi-ta input[type="search"]');
    }

    function bindSearch() {
        var input = document.querySelector('[data-barbin-outlook-search]');
        if (!input || input.dataset.bound === '1') {
            return;
        }

        input.dataset.bound = '1';
        input.addEventListener('input', function () {
            var target = tableSearchInput();
            if (!target) {
                return;
            }

            target.value = input.value;
            target.dispatchEvent(new Event('input', { bubbles: true }));
        });
    }

    function ensureShellAssets() {
        document.documentElement.classList.add('barbin-outlook');

        if (!document.querySelector('link[href*="barbin-filament-admin.css"]')) {
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = '/css/barbin-filament-admin.css?v=20261230-outlook12';
            link.setAttribute('data-navigate-track', '');
            document.head.appendChild(link);
        }
    }

    function boot() {
        ensureShellAssets();
        syncChromeHeight();
        bindSearch();
    }

    document.addEventListener('DOMContentLoaded', boot);
    document.addEventListener('livewire:navigating', ensureShellAssets);
    document.addEventListener('livewire:navigated', boot);
    window.addEventListener('resize', syncChromeHeight);
})();

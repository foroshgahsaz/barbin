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

    function boot() {
        syncChromeHeight();
        bindSearch();
    }

    document.addEventListener('DOMContentLoaded', boot);
    document.addEventListener('livewire:navigated', boot);
    window.addEventListener('resize', syncChromeHeight);
})();

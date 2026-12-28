(function () {
  'use strict';

  var STORAGE_KEY = 'barbinOutlookNavGroup';
  var HOME = '__home__';

  function normalizeGroupLabel(label) {
    return (label || '').replace(/\s+/g, ' ').trim();
  }

  function tagSidebarGroups() {
    document.querySelectorAll('.fi-sidebar-group').forEach(function (group) {
      var labelEl = group.querySelector('.fi-sidebar-group-label');
      var label = normalizeGroupLabel(labelEl ? labelEl.textContent : '');
      if (label) {
        group.dataset.barbinGroup = label;
      }
    });
  }

  function setActiveRailButton(key) {
    document.querySelectorAll('.barbin-app-rail__btn').forEach(function (btn) {
      var active = btn.getAttribute('data-barbin-nav-group') === key;
      btn.classList.toggle('is-active', active);
    });
  }

  function applyGroupFilter(key) {
    var root = document.documentElement;
    if (!key || key === HOME) {
      root.removeAttribute('data-barbin-active-group');
    } else {
      root.setAttribute('data-barbin-active-group', key);
    }
    setActiveRailButton(key || HOME);
    try {
      if (!key || key === HOME) {
        localStorage.removeItem(STORAGE_KEY);
      } else {
        localStorage.setItem(STORAGE_KEY, key);
      }
    } catch (e) {
      /* ignore */
    }
  }

  function bindRail() {
    var rail = document.getElementById('barbin-app-rail');
    if (!rail) {
      return;
    }

    rail.addEventListener('click', function (event) {
      var btn = event.target.closest('.barbin-app-rail__btn');
      if (!btn) {
        return;
      }
      applyGroupFilter(btn.getAttribute('data-barbin-nav-group') || HOME);
    });
  }

  function restoreGroup() {
    var stored = HOME;
    try {
      stored = localStorage.getItem(STORAGE_KEY) || HOME;
    } catch (e) {
      stored = HOME;
    }
    applyGroupFilter(stored);
  }

  function init() {
    tagSidebarGroups();
    bindRail();
    restoreGroup();
  }

  document.addEventListener('DOMContentLoaded', init);
  document.addEventListener('livewire:navigated', function () {
    tagSidebarGroups();
  });
})();
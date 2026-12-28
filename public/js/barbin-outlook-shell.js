(function () {
  'use strict';

  var STORAGE_KEY = 'barbinOutlookNavGroup';

  function persistGroup(key) {
    try {
      if (key) {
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
      var link = event.target.closest('[data-barbin-nav-group]');
      if (!link) {
        return;
      }
      persistGroup(link.getAttribute('data-barbin-nav-group') || '');
    });
  }

  document.addEventListener('DOMContentLoaded', bindRail);
})();
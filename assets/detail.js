(function () {
  'use strict';
  if (!window.TC) return;
  var C = window.TC, root = document.documentElement;
  var saved = C.storageGet('thanks-theme');
  if (saved === 'light' || saved === 'dark') C.legacyTheme(saved);
  else {
    var initial = C.attr(root, 'data-theme', 'system');
    if (initial === 'system') {
      var dark = false;
      if (window.matchMedia) dark = window.matchMedia('(prefers-color-scheme: dark)').matches;
      C.toggleClass(root, dark ? 'theme-dark' : 'theme-light', true);
    } else C.legacyTheme(initial);
  }
  var toggle = document.getElementById('themeToggle');
  if (toggle) C.on(toggle, 'click', function () {
    var current = C.attr(root, 'data-theme', 'system');
    var darkNow = current === 'dark' || C.hasClass(root, 'theme-dark') ||
      (current === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    var nextTheme = darkNow ? 'light' : 'dark';
    C.legacyTheme(nextTheme); C.storageSet('thanks-theme', nextTheme);
  });
})();

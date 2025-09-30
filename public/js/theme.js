/* ============================================================
   Origin Driving School — Theme Toggle
   - Remembers user choice in localStorage ('theme': 'light'|'dark'|'auto')
   - Applies `data-theme="dark"` on <html> when needed
   - Exposes tiny API on window.ODSTheme for other scripts
   ============================================================ */

(function () {
  const STORAGE_KEY = 'ods_theme';
  const html = document.documentElement;

  function systemPrefersDark() {
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  }

  function applyTheme(mode) {
    // mode: 'light' | 'dark' | 'auto'
    let dark = false;
    if (mode === 'dark') dark = true;
    else if (mode === 'light') dark = false;
    else dark = systemPrefersDark();

    if (dark) html.setAttribute('data-theme', 'dark');
    else html.removeAttribute('data-theme');
  }

  function currentMode() {
    return localStorage.getItem(STORAGE_KEY) || 'auto';
  }

  function setMode(mode) {
    localStorage.setItem(STORAGE_KEY, mode);
    applyTheme(mode);
    updateUI(mode);
  }

  function cycleMode() {
    const order = ['auto', 'light', 'dark'];
    const idx = order.indexOf(currentMode());
    const next = order[(idx + 1) % order.length];
    setMode(next);
  }

  function iconFor(mode) {
    switch (mode) {
      case 'light': return '☀️';
      case 'dark':  return '🌙';
      default:      return '🖥️';
    }
  }

  function labelFor(mode) {
    switch (mode) {
      case 'light': return 'Light';
      case 'dark':  return 'Dark';
      default:      return 'Auto';
    }
  }

  function updateUI(mode) {
    const btn = document.querySelector('[data-theme-toggle]');
    if (!btn) return;
    btn.setAttribute('aria-label', `Theme: ${labelFor(mode)} (click to change)`);
    const iconEl = btn.querySelector('[data-theme-icon]');
    const textEl = btn.querySelector('[data-theme-text]');
    if (iconEl) iconEl.textContent = iconFor(mode);
    if (textEl) textEl.textContent = labelFor(mode);
  }

  // react to OS changes when in 'auto'
  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
      if (currentMode() === 'auto') applyTheme('auto');
    });
  }

  // init
  const initial = currentMode();
  applyTheme(initial);

  // expose
  window.ODSTheme = { currentMode, setMode, cycleMode };

  // DOM ready: bind button
  document.addEventListener('DOMContentLoaded', () => {
    const btn = document.querySelector('[data-theme-toggle]');
    if (btn) {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        cycleMode();
      });
      updateUI(currentMode());
    }
  });
})();

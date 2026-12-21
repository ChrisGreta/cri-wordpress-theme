(function () {
  'use strict';
  var root = document.documentElement;
  var storageKey = 'criAccessibility';
  var sizes = [90, 100, 110, 120, 130, 140];
  var state = { text: 100, contrast: false, links: false, motion: false };
  try {
    var saved = JSON.parse(window.localStorage.getItem(storageKey) || '{}');
    if (saved && typeof saved === 'object') {
      state.text = Number(saved.text) || 100;
      state.contrast = !!saved.contrast;
      state.links = !!saved.links;
      state.motion = !!saved.motion;
    }
  } catch (e) {}
  if (sizes.indexOf(state.text) === -1) state.text = 100;
  var textButtons = document.querySelectorAll('[data-cri-text]');
  var textValue = document.querySelector('[data-cri-text-value]');
  var contrastButton = document.querySelector('[data-cri-contrast]');
  var linksButton = document.querySelector('[data-cri-links]');
  var motionButton = document.querySelector('[data-cri-motion]');
  var widget = document.querySelector('[data-cri-a11y]');
  var toggleButton = document.querySelector('.a11y-toggle');
  var panel = document.getElementById('cri-a11y-panel');
  var closeButton = document.querySelector('[data-cri-a11y-close]');
  function save() {
    try { window.localStorage.setItem(storageKey, JSON.stringify(state)); } catch (e) {}
  }
  function applyText() {
    root.style.fontSize = state.text === 100 ? '' : state.text + '%';
    if (textValue) textValue.textContent = state.text + ' %';
    var index = sizes.indexOf(state.text);
    textButtons.forEach(function (button) {
      var action = button.getAttribute('data-cri-text');
      if (action === 'down') button.disabled = index <= 0;
      if (action === 'up') button.disabled = index >= sizes.length - 1;
    });
  }
  function applyToggle(button, className, value) {
    if (button) button.setAttribute('aria-pressed', value ? 'true' : 'false');
    root.classList.toggle(className, !!value);
  }
  function applyAll() {
    applyText();
    applyToggle(contrastButton, 'cri-contrast', state.contrast);
    applyToggle(linksButton, 'cri-underline-links', state.links);
    applyToggle(motionButton, 'cri-reduce-motion', state.motion);
  }
  textButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      var action = button.getAttribute('data-cri-text');
      var index = sizes.indexOf(state.text);
      if (action === 'up') index = Math.min(sizes.length - 1, index + 1);
      else if (action === 'down') index = Math.max(0, index - 1);
      else index = sizes.indexOf(100);
      state.text = sizes[index];
      applyText();
      save();
    });
  });
  if (contrastButton) contrastButton.addEventListener('click', function () { state.contrast = !state.contrast; applyAll(); save(); });
  if (linksButton) linksButton.addEventListener('click', function () { state.links = !state.links; applyAll(); save(); });
  if (motionButton) motionButton.addEventListener('click', function () { state.motion = !state.motion; applyAll(); save(); });
  function setPanelOpen(open, returnFocus) {
    if (!widget || !toggleButton || !panel) return;
    panel.hidden = !open;
    toggleButton.setAttribute('aria-expanded', open ? 'true' : 'false');
    widget.classList.toggle('is-open', open);
    if (!open && returnFocus) toggleButton.focus();
  }
  if (toggleButton && panel) {
    toggleButton.addEventListener('click', function () { setPanelOpen(panel.hidden, false); });
  }
  if (closeButton && panel) {
    closeButton.addEventListener('click', function () { setPanelOpen(false, true); });
  }
  document.addEventListener('keydown', function (event) {
    if (!panel || panel.hidden) return;
    if (event.key === 'Escape' || event.key === 'Esc') {
      event.preventDefault();
      setPanelOpen(false, true);
    }
  });
  document.addEventListener('click', function (event) {
    if (!panel || panel.hidden || !widget) return;
    if (!widget.contains(event.target)) setPanelOpen(false, false);
  });
  document.querySelectorAll('.site-branding .custom-logo-link').forEach(function (link) {
    link.addEventListener('contextmenu', function (event) { event.preventDefault(); });
    link.addEventListener('dragstart', function (event) { event.preventDefault(); });
    link.addEventListener('selectstart', function (event) { event.preventDefault(); });
  });
  applyAll();
})();

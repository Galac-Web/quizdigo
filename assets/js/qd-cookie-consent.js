/*!
 * QuizDigo – consimțământ cookie-uri (GDPR / Legea RM privind protecția datelor).
 *
 * Categorii:
 *   necessary   – sesiune + securitate (mereu active, necesare pentru conectare și funcțiile site-ului)
 *   preferences – preferințe (limbă, temă, volum) – opțional, bifat de utilizator
 *   analytics   – statistică anonimă – opțional, bifat de utilizator
 *   marketing   – NU folosim cookie-uri de marketing (nu există opțiune)
 *
 * Alegerea se salvează în cookie-ul „qd_consent” (12 luni). Utilizatorul o poate schimba oricând
 * din linkul „Setări cookie-uri” (orice element cu atributul data-qd-cookie-settings).
 *
 * API pentru alte scripturi:
 *   QDConsent.has('analytics')  -> true/false
 *   document.addEventListener('qd:consent', e => e.detail)  // la salvare
 */
(function () {
  'use strict';

  var COOKIE = 'qd_consent';
  var VERSION = 1;
  var MAX_AGE = 60 * 60 * 24 * 365;

  var CATEGORIES = [
    {
      id: 'necessary',
      title: 'Strict necesare – sesiune și securitate',
      text: 'Păstrează conectarea la cont (sesiune), protejează formularele împotriva atacurilor (token de securitate) și rețin alegerea ta despre cookie-uri. Fără ele site-ul nu poate funcționa, de aceea nu pot fi dezactivate.',
      locked: true
    },
    {
      id: 'preferences',
      title: 'Preferințe',
      text: 'Rețin setări alese de tine, de exemplu limba, tema sau volumul muzicii, ca să nu le alegi din nou la fiecare vizită.',
      locked: false
    },
    {
      id: 'analytics',
      title: 'Statistică (opțional)',
      text: 'Ne ajută să înțelegem, în mod agregat, ce pagini sunt folosite, ca să îmbunătățim platforma. Nu sunt folosite pentru publicitate.',
      locked: false
    }
  ];

  function readCookie() {
    var match = document.cookie.match(new RegExp('(?:^|; )' + COOKIE + '=([^;]*)'));
    if (!match) return null;
    try {
      var data = JSON.parse(decodeURIComponent(match[1]));
      return data && data.v === VERSION ? data : null;
    } catch (e) {
      return null;
    }
  }

  function writeCookie(choices) {
    var data = {
      v: VERSION,
      necessary: true,
      preferences: !!choices.preferences,
      analytics: !!choices.analytics,
      marketing: false,
      ts: new Date().toISOString()
    };
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = COOKIE + '=' + encodeURIComponent(JSON.stringify(data)) +
      '; Max-Age=' + MAX_AGE + '; Path=/; SameSite=Lax' + secure;
    try {
      document.dispatchEvent(new CustomEvent('qd:consent', { detail: data }));
    } catch (e) { /* IE */ }
    return data;
  }

  var state = readCookie();

  window.QDConsent = {
    has: function (category) {
      if (category === 'necessary') return true;
      if (category === 'marketing') return false;
      return !!(state && state[category]);
    },
    open: function () { openPanel(true); },
    get: function () { return state; }
  };

  function el(tag, attrs, html) {
    var node = document.createElement(tag);
    for (var key in attrs || {}) node.setAttribute(key, attrs[key]);
    if (html != null) node.innerHTML = html;
    return node;
  }

  var root = null;

  function openPanel(showDetails) {
    if (root) root.remove();

    root = el('div', { 'class': 'qd-cc', role: 'dialog', 'aria-modal': 'false', 'aria-labelledby': 'qd-cc-title' });

    var rows = CATEGORIES.map(function (cat) {
      var checked = cat.locked || (state && state[cat.id]);
      return '<label class="qd-cc-row">' +
        '<input type="checkbox" data-cat="' + cat.id + '"' + (checked ? ' checked' : '') + (cat.locked ? ' disabled' : '') + '>' +
        '<span><strong>' + cat.title + (cat.locked ? ' <em>(mereu active)</em>' : '') + '</strong>' +
        '<small>' + cat.text + '</small></span></label>';
    }).join('');

    root.innerHTML =
      '<div class="qd-cc-box">' +
        '<h2 id="qd-cc-title">Cookie-uri pe QuizDigo</h2>' +
        '<p>Folosim doar cookie-urile necesare pentru conectare și securitate. Preferințele și statistica le activezi doar dacă vrei. ' +
        '<strong>Nu folosim cookie-uri de marketing sau publicitate.</strong> ' +
        '<a href="/legal/cookies.php">Află mai multe</a>.</p>' +
        '<div class="qd-cc-details"' + (showDetails ? '' : ' hidden') + '>' + rows +
          '<p class="qd-cc-note">Marketing / publicitate: <strong>nu se folosesc</strong>.</p>' +
        '</div>' +
        '<div class="qd-cc-actions">' +
          '<button type="button" class="qd-cc-btn qd-cc-ghost" data-act="necessary">Doar necesare</button>' +
          '<button type="button" class="qd-cc-btn qd-cc-ghost" data-act="toggle"' + (showDetails ? ' hidden' : '') + '>Alege opțiunile</button>' +
          '<button type="button" class="qd-cc-btn qd-cc-primary" data-act="save"' + (showDetails ? '' : ' hidden') + '>Salvează opțiunile</button>' +
          '<button type="button" class="qd-cc-btn qd-cc-primary" data-act="all"' + (showDetails ? ' hidden' : '') + '>Accept toate</button>' +
        '</div>' +
      '</div>';

    root.addEventListener('click', function (event) {
      var button = event.target.closest('[data-act]');
      if (!button) return;
      var act = button.getAttribute('data-act');

      if (act === 'toggle') {
        root.querySelector('.qd-cc-details').hidden = false;
        root.querySelector('[data-act="toggle"]').hidden = true;
        root.querySelector('[data-act="all"]').hidden = true;
        root.querySelector('[data-act="save"]').hidden = false;
        return;
      }

      var choices = { preferences: false, analytics: false };
      if (act === 'all') {
        choices = { preferences: true, analytics: true };
      } else if (act === 'save') {
        root.querySelectorAll('input[data-cat]').forEach(function (input) {
          choices[input.getAttribute('data-cat')] = input.checked;
        });
      }
      state = writeCookie(choices);
      root.remove();
      root = null;
    });

    document.body.appendChild(root);
  }

  function init() {
    document.addEventListener('click', function (event) {
      var trigger = event.target.closest('[data-qd-cookie-settings]');
      if (!trigger) return;
      event.preventDefault();
      openPanel(true);
    });
    if (!state) openPanel(false);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();

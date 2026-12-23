/* BuddyTech website analytics: no Google requests before opt-in. */
(() => {
  'use strict';
  const id = 'G-R89D4204T5';
  const key = 'buddytech.analytics.v1';
  const ttl = 180 * 24 * 60 * 60 * 1000;
  const enabled = document.currentScript.dataset.analytics === 'on' &&
    ['buddytechapps.com', 'www.buddytechapps.com'].includes(location.hostname);
  let loaded = false;
  let previousFocus = null;

  function readChoice() {
    try {
      const value = JSON.parse(localStorage.getItem(key));
      if (value && (value.choice === 'accept' || value.choice === 'reject') &&
          Number.isFinite(value.at) && Date.now() >= value.at &&
          Date.now() - value.at < ttl) return value.choice;
    } catch (_) {}
    return null;
  }

  function clearAnalyticsCookies() {
    const names = document.cookie.split(';').map(c => c.split('=')[0].trim())
      .filter(n => n === '_ga' || n.startsWith('_ga_'));
    for (const name of names) {
      const expired = name + '=; Max-Age=0; Path=/; SameSite=Lax; Secure';
      document.cookie = expired;
      document.cookie = expired + '; Domain=buddytechapps.com';
      document.cookie = expired + '; Domain=' + location.hostname;
    }
  }

  function startAnalytics() {
    if (!enabled || loaded || readChoice() !== 'accept') return;
    loaded = true;
    window['ga-disable-' + id] = false;
    window.dataLayer = window.dataLayer || [];
    window.gtag = function() { window.dataLayer.push(arguments); };
    window.gtag('consent', 'default', {
      analytics_storage: 'granted', ad_storage: 'denied',
      ad_user_data: 'denied', ad_personalization: 'denied'
    });
    window.gtag('js', new Date());
    window.gtag('config', id, {
      allow_google_signals: false, allow_ad_personalization_signals: false,
      cookie_expires: ttl / 1000, cookie_update: false
    });
    const tag = document.createElement('script');
    tag.async = true;
    tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(id);
    document.head.appendChild(tag);
  }

  function stopAnalytics() {
    window['ga-disable-' + id] = true;
    clearAnalyticsCookies();
  }

  function el(tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    return node;
  }

  function setup() {
    const section = el('section', '', 'bt-consent');
    section.hidden = true;
    section.setAttribute('aria-labelledby', 'bt-consent-title');
    const title = el('h2', 'Analytics cookies');
    title.id = 'bt-consent-title';
    const description = el('p', 'With your permission, Google Analytics helps us count visits and understand which app links people use. It is optional and you can change your choice at any time.');
    const link = el('a', 'Website privacy notice');
    link.href = '/website-privacy.html';
    const actions = el('div', '', 'bt-consent-actions');
    const accept = el('button', 'Accept analytics', 'bt-consent-button');
    const reject = el('button', 'Reject analytics', 'bt-consent-button');
    accept.type = reject.type = 'button';
    const close = el('button', 'Close settings', 'bt-consent-close');
    close.type = 'button';
    const status = el('p', '', 'bt-consent-status');
    status.setAttribute('role', 'status');
    actions.append(accept, reject);
    section.append(title, description, link, actions, status, close);
    document.body.append(section);

    const settings = el('button', 'Cookie settings', 'bt-cookie-settings');
    settings.type = 'button';
    const footer = document.querySelector('footer .footer-bottom') || document.querySelector('footer') || document.body;
    footer.append(settings);

    function show(manual) {
      previousFocus = manual ? document.activeElement : null;
      status.textContent = '';
      close.hidden = !manual;
      section.hidden = false;
      if (manual) reject.focus();
    }
    function hide() {
      section.hidden = true;
      if (previousFocus) previousFocus.focus();
      previousFocus = null;
    }
    function setChoice(choice) {
      try {
        localStorage.setItem(key, JSON.stringify({choice, at: Date.now()}));
      } catch (_) {
        stopAnalytics();
        status.textContent = 'Your browser could not save your choice. Analytics is off on this page. Clear site data to reset your choice before visiting other pages.';
        return;
      }
      if (choice === 'reject') {
        stopAnalytics();
        if (loaded) { location.reload(); return; }
      } else {
        startAnalytics();
      }
      hide();
    }
    settings.addEventListener('click', () => show(true));
    accept.addEventListener('click', () => setChoice('accept'));
    reject.addEventListener('click', () => setChoice('reject'));
    close.addEventListener('click', hide);
    window.addEventListener('storage', event => {
      if (event.key !== key && event.key !== null) return;
      if (readChoice() !== 'accept') {
        stopAnalytics();
        if (loaded) location.reload();
      } else {
        startAnalytics();
      }
      if (readChoice()) hide();
      else show(false);
    });
    window.addEventListener('pageshow', event => {
      if (!event.persisted) return;
      if (readChoice() !== 'accept' && loaded) {
        stopAnalytics();
        location.reload();
      }
    });
    if (readChoice() === 'accept') startAnalytics();
    else {
      stopAnalytics();
      if (enabled && readChoice() === null) show(false);
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup, {once:true});
  else setup();
})();

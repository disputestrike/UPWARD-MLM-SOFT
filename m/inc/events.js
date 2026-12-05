/* Upward unified event layer (browser).
   upwEvent(name, props) does three things:
     1. forwards to upwTrack() if present  -> GA4 and Google Ads (gtag), Meta Pixel (fbq), TikTok (ttq), names mapped per platform
     2. mints a collision-resistant event_id on the client
     3. POSTs JSON to /m/track.php -> first-party m_events row + server-side Meta CAPI
   The client event_id goes to the pixel as fbq's fourth argument ({eventID}) and to the server,
   so Meta de-duplicates the browser copy against the CAPI copy.
   Calls made before this file loads (inline page scripts run first: this file is deferred) wait in
   window.upwQ (stub in analytics.php) and are sent here, after the PageView.
   Nothing is sent without upw_consent=accepted, and never from a browser with Global Privacy Control on.
   Vanilla JS, defer-safe, never throws into the page. */
(function () {
  'use strict';

  /* Collision-resistant id: name + high-res time + 16 random hex chars. */
  function newEventId(name) {
    var rand;
    try {
      var buf = new Uint8Array(8);
      (window.crypto || window.msCrypto).getRandomValues(buf);
      rand = Array.prototype.map.call(buf, function (b) {
        return ('0' + b.toString(16)).slice(-2);
      }).join('');
    } catch (e) {
      rand = Math.random().toString(16).slice(2, 18);
    }
    var t = 0;
    try { t = Math.round(performance.now() * 1000); } catch (e) { t = 0; }
    return [String(name || 'evt'), Date.now().toString(36), t.toString(36), rand].join('-');
  }

  /* Consent: the visitor pressed Accept, and the browser does not send the Global Privacy Control signal. */
  function allowed() {
    try { if (navigator.globalPrivacyControl === true) return false; } catch (e) {}
    return /(?:^|;\s*)upw_consent=accepted(?:;|$)/.test(document.cookie || '');
  }

  function upwEvent(name, props) {
    props = props || {};
    if (name === 'BeginCheckout') name = 'InitiateCheckout';   /* the old name, from a page cached before the change */
    /* a caller may fix the id (Purchase-<order ref>) so a refresh, the server copy and the pixel all count once */
    var eventId = (typeof props.event_id === 'string' && props.event_id) ? props.event_id : newEventId(name);
    /* Analytics and advertising are optional. Do not persist or forward any
       event until the visitor has affirmatively accepted the cookie banner. */
    if (!allowed()) {
      return eventId;
    }

    /* (a) hand the pixel/GA the SAME event_id (fbq's fourth argument) so it de-dups with the server copy. */
    try {
      if (typeof window.upwTrack === 'function') {
        var fwd = {};
        for (var k in props) { if (Object.prototype.hasOwnProperty.call(props, k) && k !== 'event_id' && k !== 'eventID') fwd[k] = props[k]; }
        if (fwd.value != null && fwd.currency == null) fwd.currency = 'USD';
        window.upwTrack(name, fwd, eventId);
      }
    } catch (e) { /* never break the page */ }

    /* (c) first-party beacon to our endpoint. */
    try {
      var payload = {
        name: name,
        event_id: eventId,
        product_id: (props.product_id != null ? props.product_id : null),
        value: (props.value != null ? props.value : null),
        currency: (props.currency != null ? props.currency : 'USD'),
        props: props
      };
      var body = JSON.stringify(payload);
      var sent = false;
      /* Prefer sendBeacon for unload-safe Purchase/InitiateCheckout. */
      if (navigator && typeof navigator.sendBeacon === 'function') {
        try {
          var blob = new Blob([body], { type: 'application/json' });
          sent = navigator.sendBeacon('/m/track.php', blob);
        } catch (e) { sent = false; }
      }
      if (!sent && typeof fetch === 'function') {
        fetch('/m/track.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: body,
          credentials: 'same-origin',
          keepalive: true
        }).catch(function () { /* swallow */ });
      }
    } catch (e) { /* never break the page */ }

    return eventId;
  }

  /* Calls that arrived before this file (the stub in analytics.php queued them). */
  var waiting = (window.upwQ && window.upwQ.length) ? window.upwQ.slice() : [];
  window.upwEvent = upwEvent;
  window.upwQ = { push: function (a) { try { upwEvent(a[0], a[1]); } catch (e) {} } };

  /* Auto PageView once the DOM is ready (defer-safe: may already be parsed), then the waiting events. */
  function start() {
    try { upwEvent('PageView', { path: location.pathname }); } catch (e) {}
    for (var i = 0; i < waiting.length; i++) { try { upwEvent(waiting[i][0], waiting[i][1]); } catch (e) {} }
    waiting = [];
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start, { once: true });
  } else {
    start();
  }
})();

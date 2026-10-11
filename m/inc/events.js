/* Upward unified event layer (browser).
   upwEvent(name, props) does three things:
     1. forwards to upwTrack() if present  -> GA4 (gtag) + Meta Pixel (fbq)
     2. mints a collision-resistant event_id on the client
     3. POSTs JSON to /m/track.php -> first-party m_events row + server-side Meta CAPI
   The client event_id is sent to BOTH the pixel-side (via props) and the server,
   so Meta can de-duplicate the browser PageView/Purchase against the CAPI copy.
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

  function upwEvent(name, props) {
    props = props || {};
    /* a caller may fix the id (Purchase-<order ref>) so a refresh, the server copy and the pixel all count once */
    var eventId = (typeof props.event_id === 'string' && props.event_id) ? props.event_id : newEventId(name);
    /* Analytics and advertising are optional. Do not persist or forward any
       event until the visitor has affirmatively accepted the cookie banner. */
    if (!/(?:^|;\s*)upw_consent=accepted(?:;|$)/.test(document.cookie || '')) {
      return eventId;
    }

    /* (a) hand the pixel/GA the SAME event_id so it de-dups with the server copy. */
    try {
      if (typeof window.upwTrack === 'function') {
        var fwd = {};
        for (var k in props) { if (Object.prototype.hasOwnProperty.call(props, k)) fwd[k] = props[k]; }
        if (fwd.currency == null) fwd.currency = 'USD';
        fwd.eventID = eventId;        // Meta pixel de-dup key
        fwd.event_id = eventId;       // GA4-friendly alias
        window.upwTrack(name, fwd);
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
      /* Prefer sendBeacon for unload-safe Purchase/BeginCheckout. */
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

  window.upwEvent = upwEvent;

  /* Auto PageView once the DOM is ready (defer-safe: may already be parsed). */
  function autoPageView() {
    try { upwEvent('PageView', { path: location.pathname }); } catch (e) {}
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', autoPageView, { once: true });
  } else {
    autoPageView();
  }
})();

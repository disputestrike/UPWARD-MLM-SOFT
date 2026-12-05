/* Runs the browser side of tracking in Node: the inline scripts analytics.php printed (the real gtag and Meta Pixel
   loader stubs, which queue their calls) and then m/inc/events.js, in a fake page. Prints PASS/FAIL lines and exits 1
   on any failure. Used by tests/ads_funnel_integration_test.php when node is installed:
     node tests/fixtures/ads_funnel_events_harness.js <analytics-output.html> <m/inc/events.js> */
'use strict';
const fs = require('fs');
const vm = require('vm');

const html = fs.readFileSync(process.argv[2], 'utf8');
const eventsJs = fs.readFileSync(process.argv[3], 'utf8');
const inline = [];
html.replace(/<script>([\s\S]*?)<\/script>/g, (m, body) => { inline.push(body); return m; });

let failures = 0;
function check(name, ok, detail) { console.log((ok ? 'PASS' : 'FAIL') + ' - ' + name + (ok || !detail ? '' : ' :: ' + detail)); if (!ok) failures++; }

/* A fake page: cookies, the GPC flag, sendBeacon recorded. */
function page(opts) {
  const beacons = [];
  const ctx = {
    console, JSON, Date, Math, Object, Array, String, Number, Uint8Array, Error, RegExp,
    performance: { now: () => 12.5 },
    crypto: { getRandomValues: (b) => { for (let i = 0; i < b.length; i++) b[i] = (i * 37 + 11) & 255; return b; } },
    location: { pathname: '/m/product.php' },
    document: {
      cookie: opts.cookie || '',
      readyState: 'loading',
      addEventListener: (ev, fn) => { ctx.__ready = fn; },
      createElement: () => ({}),
      getElementsByTagName: () => [{ parentNode: { insertBefore: () => {} } }],
    },
    navigator: { globalPrivacyControl: !!opts.gpc, sendBeacon: (url, blob) => { beacons.push({ url, body: blob.body }); return true; } },
    Blob: function (parts) { this.body = parts.join(''); },
    fetch: () => Promise.resolve({}),
  };
  ctx.window = ctx;
  vm.createContext(ctx);
  for (const s of inline) vm.runInContext(s, ctx);
  return { ctx, beacons };
}
const fbqCalls = (ctx) => (ctx.fbq && ctx.fbq.queue ? ctx.fbq.queue.map((a) => Array.prototype.slice.call(a)) : []);
const gtagEvents = (ctx) => (ctx.dataLayer || []).map((a) => Array.prototype.slice.call(a)).filter((a) => a[0] === 'event');
const loadEvents = (p) => { vm.runInContext(eventsJs, p.ctx); p.ctx.document.readyState = 'interactive'; if (p.ctx.__ready) p.ctx.__ready(); };
const find = (calls, name) => calls.filter((c) => c[1] === name);

/* ---------- consented visitor ---------- */
const P = page({ cookie: 'upw_consent=accepted' });
const C = P.ctx;
check('the pixel loads and is initialised, with no PageView of its own', fbqCalls(C).length === 1 && fbqCalls(C)[0][0] === 'init', JSON.stringify(fbqCalls(C)));
check('Google is configured without its automatic page view', (C.dataLayer || []).some((a) => a[0] === 'config' && a[2] && a[2].send_page_view === false));

/* an inline page script runs before the deferred events.js: its call waits */
const view = { product_id: 900301, value: 30, currency: 'USD', quantity: 1, content_name: 'Funnel Bottle', content_ids: ['FUNNELTEST-A'],
  contents: [{ id: 'FUNNELTEST-A', quantity: 1, item_price: 30, name: 'Funnel Bottle' }], content_type: 'product', num_items: 1 };
check('upwEvent exists before events.js loads, so inline page scripts are not lost', typeof C.upwEvent === 'function');
if (typeof C.upwEvent !== 'function') { console.log('\nEVENTS JS FAIL'); process.exit(1); }
C.upwEvent('ViewContent', view);
check('a call made before events.js loads waits in the queue', Array.isArray(C.upwQ) && C.upwQ.length === 1 && fbqCalls(C).length === 1);
loadEvents(P);

let fb = fbqCalls(C), ga = gtagEvents(C);
const pv = find(fb, 'PageView');
check('PageView goes to Meta exactly once, as a standard event with its event id in the fourth argument',
  pv.length === 1 && pv[0][0] === 'track' && pv[0][3] && typeof pv[0][3].eventID === 'string' && pv[0][3].eventID.indexOf('PageView-') === 0, JSON.stringify(pv));
check('PageView goes to Google once, as page_view', ga.filter((e) => e[1] === 'page_view').length === 1, JSON.stringify(ga));
const vc = find(fb, 'ViewContent');
check('the waiting ViewContent is sent after the PageView', vc.length === 1 && fb.indexOf(vc[0]) > fb.indexOf(pv[0]));
check('ViewContent carries content_ids, contents and content_type, and no event id in its parameters',
  vc[0][2].content_ids[0] === 'FUNNELTEST-A' && vc[0][2].contents[0].id === 'FUNNELTEST-A' && vc[0][2].contents[0].item_price === 30 && vc[0][2].content_type === 'product'
  && !('eventID' in vc[0][2]) && !('event_id' in vc[0][2]) && vc[0][3].eventID.indexOf('ViewContent-') === 0, JSON.stringify(vc));
check('Meta contents hold only id, quantity and item_price', JSON.stringify(Object.keys(vc[0][2].contents[0]).sort()) === JSON.stringify(['id', 'item_price', 'quantity']));
const vi = ga.filter((e) => e[1] === 'view_item');
check('Google gets view_item with items[] (id, name, price, quantity) and the value', vi.length === 1 && vi[0][2].items[0].item_id === 'FUNNELTEST-A'
  && vi[0][2].items[0].item_name === 'Funnel Bottle' && vi[0][2].items[0].price === 30 && vi[0][2].value === 30 && vi[0][2].currency === 'USD' && !('content_ids' in vi[0][2]), JSON.stringify(vi));

const cart = { product_id: 900301, value: 60, currency: 'USD', quantity: 2, content_ids: ['FUNNELTEST-A'], contents: [{ id: 'FUNNELTEST-A', quantity: 2, item_price: 30 }], content_type: 'product', num_items: 2 };
C.upwEvent('AddToCart', cart);
C.upwEvent('BeginCheckout', { value: 60, currency: 'USD', content_ids: ['FUNNELTEST-A'], contents: cart.contents, content_type: 'product', num_items: 2 });
C.upwEvent('AddPaymentInfo', { value: 60, currency: 'USD', payment_type: 'paypal', contents: cart.contents });
C.upwEvent('Purchase', { event_id: 'Purchase-UP-FUNNEL1', value: 60, currency: 'USD', transaction_id: 'UP-FUNNEL1', content_ids: ['FUNNELTEST-A'], contents: cart.contents, content_type: 'product', num_items: 2 });
C.upwEvent('Lead', { source: 'quiz' });
C.upwEvent('CompleteRegistration', { method: 'email', status: true, event_id: 'CompleteRegistration-abc' });
C.upwEvent('Search', { search_string: 'heart' });
C.upwEvent('QuizStart', {});
C.upwEvent('ViewCart', { value: 60, currency: 'USD', contents: cart.contents });
fb = fbqCalls(C); ga = gtagEvents(C);
const one = (name) => find(fb, name);
check('AddToCart: a standard Meta event with value, currency, quantity and the SKU', one('AddToCart').length === 1 && one('AddToCart')[0][0] === 'track'
  && one('AddToCart')[0][2].value === 60 && one('AddToCart')[0][2].quantity === 2 && one('AddToCart')[0][2].content_ids[0] === 'FUNNELTEST-A');
check('Google add_to_cart with items', ga.some((e) => e[1] === 'add_to_cart' && e[2].items[0].quantity === 2 && e[2].value === 60));
check('the old BeginCheckout name reaches Meta as InitiateCheckout and Google as begin_checkout',
  one('InitiateCheckout').length === 1 && one('BeginCheckout').length === 0 && ga.some((e) => e[1] === 'begin_checkout'));
check('AddPaymentInfo reaches Meta as a standard event and Google as add_payment_info with the payment type',
  one('AddPaymentInfo').length === 1 && one('AddPaymentInfo')[0][0] === 'track' && ga.some((e) => e[1] === 'add_payment_info' && e[2].payment_type === 'paypal'));
const pu = one('Purchase');
check('Purchase keeps the fixed id Purchase-<order> as Meta eventID, with order_id and no event id or transaction_id in its parameters',
  pu.length === 1 && pu[0][3].eventID === 'Purchase-UP-FUNNEL1' && pu[0][2].order_id === 'UP-FUNNEL1' && !('transaction_id' in pu[0][2]) && !('event_id' in pu[0][2]) && pu[0][2].num_items === 2, JSON.stringify(pu));
check('Google purchase carries transaction_id and items[]', ga.some((e) => e[1] === 'purchase' && e[2].transaction_id === 'UP-FUNNEL1' && e[2].items.length === 1 && e[2].value === 60));
check('Lead is generate_lead, CompleteRegistration is sign_up, Search is search with search_term',
  ga.some((e) => e[1] === 'generate_lead') && ga.some((e) => e[1] === 'sign_up' && e[2].method === 'email') && ga.some((e) => e[1] === 'search' && e[2].search_term === 'heart'));
check('Lead, CompleteRegistration and Search are standard Meta events', one('Lead')[0][0] === 'track' && one('CompleteRegistration')[0][0] === 'track' && one('Search')[0][0] === 'track'
  && one('CompleteRegistration')[0][3].eventID === 'CompleteRegistration-abc');
check('our own events go to Meta with trackCustom and to Google in snake case', one('QuizStart')[0][0] === 'trackCustom' && one('ViewCart')[0][0] === 'trackCustom'
  && ga.some((e) => e[1] === 'quiz_start') && ga.some((e) => e[1] === 'view_cart'));
check('PageView has no currency it does not need', !('currency' in pv[0][2]));
const names = P.beacons.map((b) => JSON.parse(b.body).name);
check('every event is also sent once to /m/track.php, under the same names', P.beacons.every((b) => b.url === '/m/track.php')
  && names.join(',') === 'PageView,ViewContent,AddToCart,InitiateCheckout,AddPaymentInfo,Purchase,Lead,CompleteRegistration,Search,QuizStart,ViewCart', names.join(','));
const purchaseBeacon = JSON.parse(P.beacons[names.indexOf('Purchase')].body);
check('the Purchase beacon carries the same event id and the products', purchaseBeacon.event_id === 'Purchase-UP-FUNNEL1' && purchaseBeacon.props.content_ids[0] === 'FUNNELTEST-A');
const pvBeacon = JSON.parse(P.beacons[0].body);
check('the PageView beacon and the pixel PageView share one event id', pvBeacon.event_id === pv[0][3].eventID);

/* ---------- Google Analytics only gets Analytics events; Google Ads gets the purchase conversion ---------- */
const configs = (C.dataLayer || []).map((a) => Array.prototype.slice.call(a)).filter((a) => a[0] === 'config');
const gaId = (configs.find((a) => /^G-/.test(a[1])) || [])[1] || '';
const awId = (configs.find((a) => /^AW-/.test(a[1])) || [])[1] || '';
const conv = ga.filter((e) => e[1] === 'conversion');
if (gaId) check('every Analytics event is addressed to Analytics (send_to), so Google Ads does not count it', ga.filter((e) => e[1] !== 'conversion').every((e) => e[2] && e[2].send_to === gaId), JSON.stringify(ga.map((e) => [e[1], e[2] && e[2].send_to])));
if (awId) {
  check('Google Ads: one purchase conversion, send_to ID/label, with value, currency and transaction_id',
    conv.length === 1 && conv[0][2].send_to.indexOf(awId + '/') === 0 && conv[0][2].send_to.length > awId.length + 1 && conv[0][2].value === 60
    && conv[0][2].currency === 'USD' && conv[0][2].transaction_id === 'UP-FUNNEL1', JSON.stringify(conv));
  check('Google Ads keeps its own page view (no send_page_view:false on its config)', configs.some((a) => a[1] === awId && !a[2]));
  const before = gtagEvents(C).filter((e) => e[1] === 'conversion').length;
  C.upwEvent('Purchase', { value: 10, currency: 'USD' });
  check('a Purchase without an order number is no conversion', gtagEvents(C).filter((e) => e[1] === 'conversion').length === before);
} else {
  check('without a Google Ads ID there is no conversion event', conv.length === 0);
}

/* ---------- TikTok: its standard names, the products, the event id ---------- */
if (C.ttq) {
  const tt = Array.prototype.slice.call(C.ttq).map((a) => Array.prototype.slice.call(a));
  const tr = (name) => tt.filter((c) => c[0] === 'track' && c[1] === name);
  check('TikTok gets one page() for the PageView', tt.filter((c) => c[0] === 'page').length === 1, JSON.stringify(tt.map((c) => c[0] + ':' + (c[1] || ''))));
  const tvc = tr('ViewContent');
  check('TikTok ViewContent: contents (content_id = SKU, content_type, price, quantity, name), value, currency, and the same event id Meta got',
    tvc.length === 1 && tvc[0][2].contents[0].content_id === 'FUNNELTEST-A' && tvc[0][2].contents[0].content_type === 'product' && tvc[0][2].contents[0].price === 30
    && tvc[0][2].contents[0].quantity === 1 && tvc[0][2].contents[0].content_name === 'Funnel Bottle' && tvc[0][2].content_type === 'product' && tvc[0][2].value === 30
    && tvc[0][2].currency === 'USD' && tvc[0][3] && tvc[0][3].event_id === vc[0][3].eventID, JSON.stringify(tvc));
  check('TikTok AddToCart, InitiateCheckout (from the old BeginCheckout too) and AddPaymentInfo',
    tr('AddToCart').length === 1 && tr('AddToCart')[0][2].contents[0].quantity === 2 && tr('InitiateCheckout').length === 1 && tr('BeginCheckout').length === 0 && tr('AddPaymentInfo').length === 1);
  const tcp = tr('CompletePayment');
  check('TikTok CompletePayment for a Purchase, with the order\'s fixed event id', tcp.length >= 1 && tcp[0][3].event_id === 'Purchase-UP-FUNNEL1' && tcp[0][2].value === 60 && tr('Purchase').length === 0, JSON.stringify(tcp));
  check('TikTok SubmitForm for a Lead, CompleteRegistration with its id, Search with the query',
    tr('SubmitForm').length === 1 && tr('Lead').length === 0 && tr('CompleteRegistration').length === 1 && tr('CompleteRegistration')[0][3].event_id === 'CompleteRegistration-abc'
    && tr('Search').length === 1 && tr('Search')[0][2].query === 'heart');
  check('our own events (QuizStart, ViewCart) are not sent to TikTok', tr('QuizStart').length === 0 && tr('ViewCart').length === 0 && tr('quiz_start').length === 0);
} else {
  check('without a TikTok ID the TikTok pixel is not on the page', !html.includes('analytics.tiktok.com') && !html.includes('ttq.load('));
}

/* ---------- Global Privacy Control, and no consent ---------- */
const G = page({ cookie: 'upw_consent=accepted', gpc: true });
loadEvents(G); G.ctx.upwEvent('AddToCart', cart); G.ctx.upwEvent('Purchase', { event_id: 'Purchase-UP-GPC', value: 60, currency: 'USD', transaction_id: 'UP-GPC' });
check('a browser with Global Privacy Control on sends nothing, even with the cookie accepted', G.beacons.length === 0 && fbqCalls(G.ctx).every((c) => c[0] === 'init') && gtagEvents(G.ctx).length === 0
  && (!G.ctx.ttq || G.ctx.ttq.length === 0));
const N = page({ cookie: '' });
loadEvents(N); N.ctx.upwEvent('AddToCart', cart);
check('without consent nothing is sent', N.beacons.length === 0 && fbqCalls(N.ctx).every((c) => c[0] === 'init') && gtagEvents(N.ctx).length === 0 && (!N.ctx.ttq || N.ctx.ttq.length === 0));

console.log(failures === 0 ? '\nEVENTS JS PASS' : '\nEVENTS JS FAIL (' + failures + ')');
process.exit(failures === 0 ? 0 : 1);

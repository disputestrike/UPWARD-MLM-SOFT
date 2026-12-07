# Email copy to apply after the other branches merge

feat/ads-funnel (PR 64) and feat/close-gap (PR 65) merged into main, and main merged into feat/emails. Sections A, B
and C below were applied in that merge: each email is built with `email_render()` (m/inc/email_ui.php), greets with
`email_first_name()` and signs off "The Upward team". The triggers, timings, gates and consent rules are main's, as
they were live; only the words and the layout changed. What follows is the record of what was applied and where it
differs from the copy first written here. The one section still open is "Review request timing" at the end.

The house rules still apply: plain US English, no dashes, no disease claims, label-true amounts, never an invented price,
discount, stock or review.

## A) Abandoned bag: APPLIED

`tpl_abandoned()` in m/inc/mailer.php, flows `abandoned_cart`, `abandoned_cart2`, `abandoned_cart3`. Timing is main's:
2 hours, 24 hours and 72 hours after the bag was saved, at least 24 hours between reminders, bags saved in the last
7 days. Buttons use main's signed `bag_restore_url()`. Prices are in the bag's saved currency.

- AB1 as written: items with photo, quantity and price, then the money-back line.
- AB2 as written, with one addition: the saved items stay in the email above the three questions, so the reader sees
  what is in the bag and main's "this bundle price has ended" notes still have a place to show.
- AB3 as written. The welcome code shows only when main's offer conditions hold and `email_welcome_code_for()` returns
  a code; the send check is `promo:{CODE}`, so the panel drops out if the code ends.

## B) Smartship: APPLIED

m/inc/smartship.php: `smartship_notice_message()`, `smartship_started_message()`, `smartship_retry_message()`,
`smartship_paused_message()`. Timing and triggers are main's.

- Notice: as written. Kept from main because the law or main's tests need them: the price-change sentence when the price
  moved, the payment method, and the row of links (skip next, change items or date, pause, cancel).
- Started: as written, with the cancel sentence linking the Smartship page. Kept from main: the terms the buyer agreed to,
  each delivery's total with delivery and tax, the first order and the payment method. The percentage shows only on the
  customer Smartship price channel.
- Retry: as written for a refused card or PayPal payment (the sentence names the PayPal account or the card). The button
  is "Manage my Smartship", not "Update payment": there is no separate update-payment page. The stock-hold and
  not-by-card variants keep main's words.
- Paused: as written for every reason. The reason sentence keeps main's facts, and main's help line for that reason
  (swap the bottle, check PayPal, use a different card) sits between it and the resume line.
- Also moved into the layout with main's words unchanged: cancelled, the annual reminder and "not started".

## C) Review request: APPLIED

`tpl_review_request()` in m/inc/mailer.php. Subject, preheader, heading, the "few weeks" paragraph and the button are as
written. Two differences:

- The closing line keeps main's live policy, which is what the review form does: "Write it in your own words. Share your
  own experience. If you name a medical condition or medicine, we show your star rating only."
- Main's star rows stay (a signed link per star per bottle), and the button opens main's signed review form for the
  order, not `/m/review.php?id={pid}` alone.

The delivered email (`notify_order_delivered()`) still carries main's signed "write a review" link. The copy here said it
would not; main's link is live and covered by its tests, so the merge kept it. Owner to decide whether it stays.

## Review request timing: NOT APPLIED (main's timing kept)

The timing first proposed here (14 days after `email_order_delivered_at()`, 9:00 AM local, skip refunded orders and
existing reviews) was not applied. Main's live timing stays: the first bottle's review delay (`review_delay_days()`:
10 to 21 days from its label servings, or a program's length plus 3) after the delivery time (`m_orders.delivered_at`,
else shipped plus 7 days), arrivals in the last 60 days only, one reminder 7 or more days later, sent in the day window.
Main already skips refunded orders and any order that has a review. Changing the timing is an owner decision.

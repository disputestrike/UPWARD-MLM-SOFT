# Email copy to apply after the other branches merge

These emails belong to branches that are still open, so feat/emails leaves their code alone. Once each branch merges,
build the email with `email_render()` (m/inc/email_ui.php) using the copy below. Every email greets with
`email_first_name()` ("Hi {first}," or "Hi there,") and signs off "The Upward team" (`'signoff' => true`). Format:
Subject / Preheader / Heading / Body (paragraphs in order) / Button.

The house rules still apply: plain US English, no dashes, no disease claims, label-true amounts, never an invented price,
discount, stock or review.

## A) Abandoned bag (feat/ads-funnel)

Flows `abandoned_cart`, `abandoned_cart2`, `abandoned_cart3` (registered in m/inc/email_flows.php). Buttons use
`bag_restore_url()` (it arrives with feat/ads-funnel). Prices are in the bag's saved currency.

### AB1 (2 hours)

- Subject: You left something in your bag
- Preheader: Your bag is saved. Pick up where you left off.
- Heading: Your bag is saved
- Body:
  1. greeting
  2. You left these in your bag:
  3. the items, each with its photo, quantity and price
  4. Your bag is saved, so checkout takes a minute.
  5. `money_back_line()`
- Button: Back to my bag

### AB2 (24 hours)

- Subject: Still thinking it over?
- Preheader: Answers to what people ask before they order.
- Heading: Questions before you order?
- Body:
  1. greeting
  2. Your bag is still saved. Three things people ask us:
  3. `eui_steps()`:
     - How do I take it? / The directions are printed on every label and on every product page.
     - What is in it? / Every ingredient is named on the label, and the full Supplement Facts panel is on each product page.
     - What if it is not for me? / `money_back_line()`
- Button: Back to my bag

### AB3 (72 hours)

- Subject: Last reminder about your bag
- Preheader: We will not email about this bag again.
- Heading: One last reminder
- Body:
  1. greeting
  2. Your bag is still saved. This is the last email we will send about it.
  3. the items
  4. only when `email_welcome_code_for()` returns a code: Your welcome code {CODE} still takes {welcome_offer_line}.
     (the code in `eui_code()`, and the send check `promo:{CODE}` so the panel drops out if the code ends)
- Button: Finish my order

## B) Smartship (feat/close-gap)

### Notice

- Subject: Your Smartship ships on {date}
- Preheader: Change, skip or pause before {cutoff}.
- Heading: Your next Smartship is coming
- Body:
  1. greeting
  2. Your next Smartship order is scheduled for {date}:
  3. the items and the total, in the subscription currency
  4. Want a change? Swap products, change the date, skip one or pause any time before {cutoff}.
- Button: Manage my Smartship

### Started

- Subject: Your Smartship is set up
- Heading: Smartship is on
- Body:
  1. greeting
  2. Your Smartship is set up. Every {interval} days we send {items} at {pct}% off, and we email you {notice days} days before each one.
  3. Pause, skip or cancel online any time.
- Button: Manage my Smartship

### Retry

- Subject: We could not charge your Smartship
- Heading: Please check your payment
- Body:
  1. greeting
  2. We tried to charge {amount} for your Smartship on {date} and the payment did not go through. We will try again on {retry date}.
  3. To keep your delivery on time, update your payment method.
- Button: Update payment

### Paused

- Subject: Your Smartship is paused
- Heading: Your Smartship is paused
- Body:
  1. greeting
  2. {reason sentence}. Nothing more will be charged until you resume it.
  3. You can resume it any time from your account.
- Button: Resume Smartship

Dates use `email_date()` ("Dec 12, 2026"). The interval, percentage and notice days come from the Smartship settings,
never typed into the copy.

## C) Review request (feat/close-gap)

- Subject: How is {product} going?
- Preheader: Two minutes, in your own words.
- Heading: How is it going?
- Body:
  1. greeting
  2. You have had {product} for a few weeks now. Would you tell other people how it is going for you?
  3. Write it in your own words. Please describe your own experience and leave out medical advice or treatment claims, so we can publish it.
- Button: Write a review (`/m/review.php?id={pid}`)

The delivered email (`notify_order_delivered()`, m/inc/notify.php) no longer asks for a review, so this email is the
only review ask and its timing is set by feat/close-gap.

## Review request timing (feat/close-gap)

feat/emails G3 adds `email_order_delivered_at()` (m/inc/email_data.php): when an order reached its customer, read from
the first `delivered` step in `m_fulfillment_actions`, else five days after it shipped. The review request should use it:

- Send it 14 days after delivery (`email_order_delivered_at()`), once per order (dedupe on the order ref).
- Skip it when the order was refunded (send check `order:REF`), or when a review of that product already exists from
  that address.
- Send it at 9:00 AM in the reader's own time (the morning send hour in Admin > Emails > Settings, `email_next_send_at()`).
- Priority 2, as in the registry today.

The first-purchase emails of G3 (week one on day 7, the first month on day 21) are timed from the same delivered date,
so a customer never gets the review request and a G3 email on the same morning.

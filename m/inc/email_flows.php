<?php
/*
 * Every email Upward sends, in one list: what it is, who gets it, what starts it, when it goes, and the rules it sends
 * under. The queue (m/inc/mailer.php), Admin > Emails and the tests all read this list, so an email added anywhere
 * without an entry here is caught by tests/email_foundations_integration_test.php.
 *
 * Fields of an entry:
 *   label, audience, trigger, timing   plain words for Admin > Emails
 *   group           order, account, finance, support, partner, lead, nurture, customer, winback, birthday, event,
 *                   campaign or owner
 *   kind            transactional (an order or account message: no consent needed, sent at once),
 *                   marketing (needs the person's own opt-in and the owner's switch for its program),
 *                   requested (one email the person asked for, such as a restock notice),
 *                   partner (a company message to its own Brand Partners)
 *   program, version, step   the program it belongs to ('' for transactional), as the owner switches it on:
 *                   APPROVED_MARKETING_PROGRAMS holds <program>_<version>
 *   countries       all, or program (only where the Brand Partner program runs)
 *   priority        lower sends first
 *   window          instant (sent when queued), day (held to the recipient's daytime: never in quiet hours),
 *                   none (sent by the next queue run, whatever the hour)
 *   cap_exempt      never held back by the frequency cap (it still counts toward it)
 *   max_delay_days  how long a message held by the cap or quiet hours may wait before it is dropped (0: never dropped)
 *   notice          the footer reason, for a requested email, or for a marketing email that can reach people who never
 *                   signed up (the review request)
 *   needs_approval  waits for the owner switch of its program
 *   gate            optional function name (email, flow): bool, an extra rule checked before queueing and sending
 *   flags           switches (Admin > Switches) that must be on
 *   scan            started by the lifecycle scan, so it needs LIFECYCLE_SCANS
 *   code_required   when its code has ended the email is skipped (otherwise the code block is taken out and it sends)
 *   owner_branch    the branch that owns its copy and timing until it merges ('' when none; none since feat/ads-funnel and
 *                   feat/close-gap merged)
 *   retired         replaced by a newer email; kept so old queue rows still read
 *   added           the build group that added it (G1 to G4; G5: the emails that arrived with feat/ads-funnel and
 *                   feat/close-gap, rendered in this layout when they merged)
 *   sample          the function that builds its Admin preview from fixture data (m/inc/email_samples.php): email_sample_<flow>
 *   builder         for a step of an email series (m/inc/journeys.php): the function that writes it from the step
 *                   context and returns ['subject', 'html', 'check_ref'] or null ('' means journey_build_<flow>)
 *   condition       for a step of an email series: a function of the step context; false skips the step
 */

/* The fields every entry has, with their defaults. */
function email_flow_defaults(): array
{
    return [
        'label' => '', 'group' => 'account', 'kind' => 'transactional', 'program' => '', 'version' => 'v1', 'step' => '',
        'audience' => '', 'countries' => 'all', 'trigger' => '', 'timing' => 'At once', 'priority' => 0, 'window' => 'instant',
        'cap_exempt' => false, 'max_delay_days' => 0, 'notice' => '', 'needs_approval' => false, 'gate' => '', 'flags' => [],
        'scan' => false, 'code_required' => false, 'owner_branch' => '', 'retired' => false, 'added' => 'G1', 'sample' => '',
        'builder' => '', 'condition' => '',
    ];
}

function email_flows(): array
{
    static $flows = null;
    if ($flows !== null) return $flows;
    $d = email_flow_defaults();
    /* an order or account email: transactional, first in line, sent at once */
    $tx = static function (string $label, string $group, string $audience, string $trigger, array $more = []) use ($d): array {
        return array_merge($d, ['label' => $label, 'group' => $group, 'audience' => $audience, 'trigger' => $trigger], $more);
    };
    /* a marketing email: the person's opt-in and the owner switch of its program */
    $mk = static function (string $label, string $group, string $program, string $step, string $audience, string $trigger, string $timing, array $more = []) use ($d): array {
        return array_merge($d, ['label' => $label, 'group' => $group, 'kind' => 'marketing', 'program' => $program, 'step' => $step,
            'audience' => $audience, 'trigger' => $trigger, 'timing' => $timing, 'priority' => 5, 'window' => 'day', 'needs_approval' => true], $more);
    };
    $flows = [
        /* ---------- orders ---------- */
        'order_confirmation' => $tx('Order confirmed', 'order', 'The customer who paid', 'An order is paid: card, PayPal, Paystack, or a bank transfer we matched'),
        'order_reserved' => $tx('Order reserved, bank transfer details, canceled or released', 'order', 'The customer', 'An order is reserved without payment, a bank-transfer order is placed, or a reserved order is canceled or released'),
        'account_payment_link' => $tx('Payment link for a reserved order', 'order', 'The customer with an unpaid reserved order', 'Day 2 of an unpaid reserved order (reserved orders job)', ['timing' => 'Day 2 after the order was reserved']),
        'shipping' => $tx('Shipped and out for delivery', 'order', 'The customer', 'Staff mark the order shipped or out for delivery'),
        'account_order_delivered' => $tx('Delivered, with how to take each product', 'order', 'The customer', 'Staff mark the order delivered'),
        'account_payment_proof_rejected' => $tx('Payment proof not accepted', 'order', 'The customer who paid by bank transfer', 'Staff reject a proof of payment'),
        'account_payment_review' => $tx('We are checking your payment', 'order', 'The customer', 'A payment arrives that needs a person to check it (Admin > Payments to review)'),
        'account_handover_code' => $tx('Pickup code', 'order', 'The customer collecting from a stockist', 'A stockist starts a pickup handover'),
        'account_smartship_notice' => $tx('Smartship coming soon', 'order', 'Smartship customers', 'Each active Smartship, the notice days before its next order (Smartship job, Admin setting smartship.notice_days, at least 7)', ['timing' => 'At least 7 days before each Smartship order', 'added' => 'G5']),
        'account_smartship_paused' => $tx('Smartship paused', 'order', 'Smartship customers', 'The last renewal attempt fails (the retry days run out) and the Smartship pauses', ['added' => 'G5']),
        'account_smartship_retry' => $tx('Smartship payment did not go through', 'order', 'Smartship customers', 'A renewal fails and another try is scheduled (Admin setting smartship.retry_days)', ['added' => 'G5']),
        'account_smartship_started' => $tx('Smartship set up', 'order', 'Smartship customers', 'A Smartship starts from a paid order, or one is created from the account', ['added' => 'G5']),
        'account_smartship_cancelled' => $tx('Smartship canceled', 'order', 'Smartship customers', 'The customer or staff cancel a Smartship (one email a day at most)', ['added' => 'G5']),
        'account_smartship_annual' => $tx('Smartship yearly reminder', 'order', 'Customers with an active Smartship', 'The anniversary of the day the Smartship started (Smartship job; a missed day is caught up within 7 days)', ['timing' => 'Once a year', 'added' => 'G5']),
        'account_smartship_not_started' => $tx('Smartship not set up, order was one-time', 'order', 'Buyers who chose Smartship', 'A Smartship order is paid but no payment method could be saved for renewals', ['added' => 'G5']),

        /* ---------- money ---------- */
        'account_refund_issued' => $tx('Refund issued', 'finance', 'The customer', 'A refund is recorded (scan every 15 minutes)', ['timing' => 'Within 15 minutes']),
        'payout' => $tx('Referral cash-out request received', 'finance', 'The referral partner', 'A cash-out is requested from the referral balance'),
        'account_payout_status' => $tx('Brand Partner payout status', 'finance', 'Brand Partners', 'A payout request is received, approved, paid or declined (scan every 15 minutes)', ['timing' => 'Within 15 minutes']),
        'account_statement_posted' => $tx('Weekly statement posted', 'finance', 'Brand Partners with points that week', 'A weekly commission statement is posted', ['countries' => 'program', 'timing' => 'Within 15 minutes']),
        'account_payout_profile' => $tx('Payout account verified or needs attention', 'finance', 'Brand Partners', 'Staff verify, reject or withdraw a payout account'),

        /* ---------- accounts ---------- */
        'password_reset' => $tx('Reset your password', 'account', 'Customers with an account', 'The customer asks to reset their password'),
        'verify' => $tx('Confirm your email', 'account', 'Customers with an account', 'A customer account is created or its email changes'),
        'business_claim' => $tx('Business Center activation, sign-in link, welcome and email change', 'account', 'Brand Partners', 'A partner asks to activate, support sends a link, a sponsor enrolls someone, or staff change the account email'),
        'account_password_changed' => $tx('Business Center password changed', 'account', 'Brand Partners', 'A partner changes their password'),
        'account_member_ids' => $tx('Your member ID', 'account', 'Brand Partners', 'Someone asks for the member ID on an email address'),
        'account_kyc_status' => $tx('Verification result', 'account', 'Brand Partners', 'Staff decide on an identity document'),

        /* ---------- Brand Partner account notices (transactional, program countries only) ---------- */
        'account_rank_achieved' => $tx('You reached a new rank', 'partner', 'Brand Partners', 'A partner moves up a rank (scan every 15 minutes)', ['countries' => 'program', 'timing' => 'Within 15 minutes']),
        'account_team_enrolled' => $tx('A new Brand Partner joined your team', 'partner', 'Sponsors', 'Someone joins a partner\'s team (scan every 15 minutes)', ['countries' => 'program', 'timing' => 'Within 15 minutes']),
        'account_team_order' => $tx('An order came through your link', 'partner', 'Brand Partners', 'A customer pays for an order through a partner\'s link (scan every 15 minutes)', ['countries' => 'program', 'timing' => 'Within 15 minutes']),
        'account_activity_reminder' => $tx('Activity cycle reminder', 'partner', 'Active Brand Partners short of their PV', '7 days and 2 days before a partner\'s active status ends', ['countries' => 'program', 'timing' => '7 and 2 days before the cycle ends']),

        /* ---------- support ---------- */
        'account_ticket_opened' => $tx('Support ticket received', 'support', 'Brand Partners', 'A partner opens a support ticket'),
        'account_ticket_reply' => $tx('Reply on a support ticket', 'support', 'Brand Partners', 'Support replies to a ticket'),
        'account_ticket_closed' => $tx('Support ticket closed', 'support', 'Brand Partners', 'Support closes a ticket, or it closes after no reply'),
        'account_contact_message' => $tx('Website message to support', 'support', 'The support mailbox', 'Someone sends the contact form'),
        'account_contact_received' => $tx('We got your message', 'support', 'The person who sent the contact form', 'Someone sends the contact form'),

        /* ---------- the owner ---------- */
        'account_ops_alert' => $tx('Owner alerts', 'owner', 'The owner alert address', 'Something needs a person: a payment to review, a proof to check, a new paid order, the scheduler stopping'),
        'account_email_test' => $tx('Test send', 'owner', 'The address an operator types', 'An operator sends a test from Admin'),

        /* ---------- marketing ---------- */
        'welcome' => $mk('Welcome, with the welcome code when one runs', 'lead', 'brand_welcome', 'day_0', 'New subscribers who have not bought', 'Someone signs up for email (not at checkout)', 'At once',
            ['priority' => 3, 'window' => 'instant', 'cap_exempt' => true, 'max_delay_days' => 0]),
        'welcome2' => $mk('Welcome 2: find your bottle (retired)', 'lead', 'brand_welcome', 'day_3', 'New subscribers', 'Sign-up', 'Day 3, in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'retired' => true]),
        'welcome3' => $mk('Welcome 3: how the saving works (retired)', 'lead', 'brand_welcome', 'day_10', 'New subscribers', 'Sign-up', 'Day 10, in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'retired' => true]),
        'free_guide' => array_merge($d, ['label' => 'The free guide', 'group' => 'lead', 'kind' => 'requested', 'program' => 'free_guide', 'step' => 'guide',
            'audience' => 'People who ask for the free guide', 'trigger' => 'The free guide page (m/free.php)', 'timing' => 'At once',
            'priority' => 3, 'window' => 'instant', 'cap_exempt' => true, 'max_delay_days' => 0, 'needs_approval' => false,
            'notice' => 'You asked for this guide on our website.', 'added' => 'G2']),
        'welcome_find' => $mk('Welcome: find your formula', 'lead', 'brand_welcome', 'find', 'New subscribers who have not bought or taken the quiz', 'The welcome series', 'Day 2 (day 3 after the free guide), in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'scan' => true, 'condition' => 'journey_cond_welcome_find', 'added' => 'G2']),
        'welcome_science' => $mk('Welcome: what goes into a formula', 'nurture', 'nurture', 'science', 'New subscribers who have not bought (not after the free guide)', 'The welcome series', 'Day 5, in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'scan' => true, 'added' => 'G2']),
        'welcome_howto' => $mk('Welcome: how to take it, and how to pay less', 'lead', 'brand_welcome', 'howto', 'New subscribers who have not bought', 'The welcome series', 'Day 9, in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'scan' => true, 'added' => 'G2']),
        'welcome_proof' => $mk('Welcome: why people choose Upward', 'nurture', 'nurture', 'proof', 'New subscribers who have not bought', 'The welcome series', 'Day 14, in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'scan' => true, 'added' => 'G2']),
        'welcome_lastcall' => $mk('Welcome: last call for the welcome code', 'nurture', 'nurture', 'lastcall', 'New subscribers who have not bought, while the welcome code has an end date in the next 7 days', 'The welcome series', 'Day 18, in the morning',
            ['priority' => 3, 'max_delay_days' => 1, 'scan' => true, 'code_required' => true, 'condition' => 'journey_cond_welcome_lastcall', 'added' => 'G2']),
        /* main's live bag reminders (PR 64) and review request (PR 65, below) keep main's timing: sent by the next queue
           run, never held by quiet hours or the frequency cap (window none, cap_exempt; they still count toward the cap) */
        'abandoned_cart' => $mk('Abandoned bag 1','nurture', 'abandoned_cart', 'reminder_1', 'Subscribers who left a bag',
            'A bag saved for an address with marketing consent (add to bag, sign-up, quiz, free guide, sign-in, or checkout with "Email me offers" ticked) and no order from it since (lifecycle scan); bags saved more than 7 days ago get none', '2 hours after the bag was saved',
            ['priority' => 1, 'window' => 'none', 'cap_exempt' => true, 'max_delay_days' => 1, 'scan' => true]),
        'abandoned_cart2' => $mk('Abandoned bag 2', 'nurture', 'abandoned_cart', 'reminder_2', 'Subscribers who left a bag', 'The same saved bag, still not bought (lifecycle scan), at least 24 hours after the last bag reminder', '24 hours after the bag was saved',
            ['priority' => 1, 'window' => 'none', 'cap_exempt' => true, 'max_delay_days' => 1, 'scan' => true, 'added' => 'G5']),
        'abandoned_cart3' => $mk('Abandoned bag 3', 'nurture', 'abandoned_cart', 'reminder_3', 'Subscribers who left a bag', 'The same saved bag, still not bought (lifecycle scan); the welcome code for a first order with a single bottle in the bag', '72 hours after the bag was saved',
            ['priority' => 1, 'window' => 'none', 'cap_exempt' => true, 'max_delay_days' => 1, 'scan' => true, 'added' => 'G5']),
        'replenishment' => $mk('Reorder reminder 1: running low', 'customer', 'replenishment', 'reminder_1', 'Subscribers with a bottle taken daily from a one-time order, with no newer order of it and no Smartship sending it', 'The reorder series (email series job), one per order line', 'About a week before the bottle runs out by the label serving (Admin > Emails > Settings), in the morning',
            ['priority' => 4, 'max_delay_days' => 5, 'scan' => true]),
        'replenishment2' => $mk('Reorder reminder 2: did you run out?', 'customer', 'replenishment2', 'reminder_2', 'Subscribers who got reorder reminder 1 and have not reordered that bottle', 'The reorder series (email series job)', 'A few days after the bottle ran out (Admin > Emails > Settings), in the morning',
            ['priority' => 4, 'max_delay_days' => 3, 'scan' => true, 'added' => 'G3']),
        'pp_week1' => $mk('First purchase: week one', 'customer', 'post_purchase', 'week1', 'Subscribers with a formula taken daily that is new to them', 'Their order reached them (first purchase to habit series, email series job)', 'Day 7 after delivery (Admin > Emails > Settings), in the morning',
            ['priority' => 4, 'max_delay_days' => 3, 'scan' => true, 'condition' => 'journey_cond_pp_week1', 'added' => 'G3']),
        'pp_detox_done' => $mk('First purchase: the short program is done', 'customer', 'post_purchase', 'detox_done', 'Subscribers whose order held a short-program bottle (MaxDetox)', 'Their order reached them (first purchase to habit series)', 'Day 8 after delivery, in the morning',
            ['priority' => 4, 'max_delay_days' => 3, 'scan' => true, 'condition' => 'journey_cond_pp_detox_done', 'added' => 'G3']),
        'pp_month1' => $mk('First purchase: the first month', 'customer', 'post_purchase', 'month1', 'Subscribers with a formula taken daily that is new to them', 'Their order reached them (first purchase to habit series)', 'Day 21 after delivery (Admin > Emails > Settings), in the morning',
            ['priority' => 4, 'max_delay_days' => 3, 'scan' => true, 'condition' => 'journey_cond_pp_month1', 'added' => 'G3']),
        'detox_next_window' => $mk('The next short-program window is open', 'customer', 'post_purchase', 'detox_next', 'Subscribers whose order held a short-program bottle (MaxDetox) and who have not ordered it again', 'Their order reached them (first purchase to habit series); held when the bottle is not on sale', 'Day 49 after delivery (the 7 days, then the 6 weeks the label sets), in the morning',
            ['priority' => 4, 'max_delay_days' => 7, 'scan' => true, 'condition' => 'journey_cond_detox_next_window', 'added' => 'G3']),
        'milestone_second' => $mk('Thank you for your second order', 'customer', 'milestones', 'second', 'Subscribers whose second paid order came in the last 14 days', 'A second paid order (email series job)', '2 days after the order, in the morning; once per person',
            ['priority' => 5, 'max_delay_days' => 3, 'scan' => true, 'added' => 'G3']),
        'milestone_third' => $mk('Thank you for your third order', 'customer', 'milestones', 'third', 'Subscribers whose third paid order came in the last 14 days', 'A third paid order (email series job)', '2 days after the order, in the morning; once per person',
            ['priority' => 5, 'max_delay_days' => 3, 'scan' => true, 'added' => 'G3']),
        'milestone_year' => $mk('One year with Upward', 'customer', 'milestones', 'year1', 'Subscribers whose first paid order was 365 days ago', 'The day, by the Central-time date (email series job)', 'On the day, at their morning hour; once per person',
            ['priority' => 5, 'max_delay_days' => 1, 'scan' => true, 'added' => 'G3']),
        'winback' => $mk('Win-back 1: ready to pick it back up?', 'winback', 'winback', 'wb1', 'Customers whose last paid order was 90 days to two years ago, with no active Smartship', 'The later of 90 days after the last order and 30 days after its supply ran out (email series job)', 'Once per last order, in the morning',
            ['priority' => 5, 'max_delay_days' => 7, 'scan' => true]),
        'winback2' => $mk('Win-back 2: still here when you need us', 'winback', 'winback', 'wb2', 'Customers who got win-back 1 and have not ordered since', 'The win-back series', '30 days after win-back 1, in the morning',
            ['priority' => 5, 'max_delay_days' => 7, 'scan' => true, 'added' => 'G2']),
        'quiz_followup' => $mk('Quiz follow-up: the formula for what you told us', 'nurture', 'quiz_followup', 'routine_1', 'Quiz takers who opted in and have not bought', 'The quiz, with the email box filled (the quiz follow-up series)', 'Day 1 after the quiz, in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'scan' => true]),
        'quiz_objection' => $mk('Quiz follow-up: a straight answer to what held you back', 'nurture', 'nurture', 'objection', 'Quiz takers who opted in, answered what held them back, and have not bought', 'The quiz follow-up series', 'Day 4 after the quiz, in the morning',
            ['priority' => 3, 'max_delay_days' => 3, 'scan' => true, 'condition' => 'journey_cond_quiz_objection', 'added' => 'G2']),
        'review_request' => $mk('Review request, and its one reminder', 'customer', 'review_request', 'request_1',
            'Buyers who opted in, and in the countries listed in REVIEW_REQUEST_COUNTRIES buyers who only left the checkout box unticked',
            'A paid order arrived (delivered, or 7 days after it shipped) in the last 60 days, with no refund and no review yet (lifecycle scan)',
            'As many days after arrival as its first bottle needs (10 to 21, from the label servings); one reminder 7 days after the request',
            ['priority' => 2, 'window' => 'none', 'cap_exempt' => true, 'max_delay_days' => 7, 'scan' => true, 'notice' => 'You are receiving this because you ordered from Upward. We ask once per order, with one reminder.']),
        'birthday' => $mk('Birthday note', 'birthday', 'birthday', 'note_1', 'Subscribers who gave a birthday (in their account or from the welcome series link)', 'Their birthday by the Central-time date (email series job); with the gift set in Settings, their own one-use code', 'On the day, at their morning hour',
            ['priority' => 3, 'cap_exempt' => true, 'max_delay_days' => 1, 'scan' => true, 'code_required' => true]),
        'sunset_ask' => $mk('Do you still want our emails?', 'nurture', 'sunset', 'ask', 'Subscribers with no open, click, order or new sign-up in 180 days who had marketing email in that time', 'The yearly list check (email series job), 200 a day at most', 'Once a year; marketing email stops if there is no answer in 14 days',
            ['priority' => 8, 'max_delay_days' => 7, 'scan' => true, 'added' => 'G2']),
        'journal' => $mk('The Upward Journal (monthly)', 'campaign', 'journal', 'issue', 'Subscribers', 'New journal posts since the last issue (email series job)', 'The first Tuesday of each month, 10:00 in the reader\'s time',
            ['priority' => 7, 'max_delay_days' => 3, 'scan' => true, 'added' => 'G2']),
        'broadcast' => $mk('Broadcast', 'campaign', 'broadcast', 'one_off', 'The audience the sender picks', 'Sent from Admin > Broadcast', 'When it is sent, in each person\'s morning or day',
            ['priority' => 6, 'max_delay_days' => 2, 'flags' => ['BROADCASTS_ENABLED']]),

        /* ---------- requested ---------- */
        'back_in_stock' => array_merge($d, ['label' => 'Back in stock', 'group' => 'customer', 'kind' => 'requested', 'program' => 'back_in_stock', 'step' => 'notice_1',
            'audience' => 'People who asked to hear when a product returns', 'trigger' => 'The product can be bought again (back in stock job)', 'timing' => 'When it is back, in the person\'s day',
            'priority' => 2, 'window' => 'day', 'cap_exempt' => true, 'max_delay_days' => 3, 'needs_approval' => false,
            'notice' => 'You asked us to tell you when this product was back in stock. This is the only email that request sends.']),

        /* ---------- challenges (requested: the person joined; only while CHALLENGES_ENABLED is on) ---------- */
        'challenge_enrolled' => array_merge($d, ['label' => 'Challenge: you are in', 'group' => 'event', 'kind' => 'requested', 'program' => 'challenge', 'step' => 'enrolled',
            'audience' => 'People who join an Upward challenge', 'trigger' => 'Someone joins a challenge (m/challenge-enroll.php)', 'timing' => 'At once',
            'priority' => 3, 'window' => 'instant', 'cap_exempt' => true, 'max_delay_days' => 1, 'needs_approval' => false, 'flags' => ['CHALLENGES_ENABLED'],
            'notice' => 'You are getting this because you joined an Upward challenge.', 'added' => 'G3']),
        'challenge_checkin' => array_merge($d, ['label' => 'Challenge: weekly check-in', 'group' => 'event', 'kind' => 'requested', 'program' => 'challenge', 'step' => 'checkin',
            'audience' => 'People in an active challenge', 'trigger' => 'Every seventh day of the challenge, until the day before its last (email series job)', 'timing' => 'That day, at their morning hour',
            'priority' => 3, 'window' => 'day', 'cap_exempt' => true, 'max_delay_days' => 1, 'needs_approval' => false, 'flags' => ['CHALLENGES_ENABLED'], 'scan' => true,
            'notice' => 'You are getting this because you joined an Upward challenge.', 'added' => 'G3']),
        'challenge_finished' => array_merge($d, ['label' => 'Challenge: you finished', 'group' => 'event', 'kind' => 'requested', 'program' => 'challenge', 'step' => 'finished',
            'audience' => 'People who finish a challenge', 'trigger' => 'The day after its last day, or the day it is marked completed (email series job)', 'timing' => 'That day, at their morning hour',
            'priority' => 3, 'window' => 'day', 'cap_exempt' => true, 'max_delay_days' => 2, 'needs_approval' => false, 'flags' => ['CHALLENGES_ENABLED'], 'scan' => true,
            'notice' => 'You are getting this because you joined an Upward challenge.', 'added' => 'G3']),

        /* ---------- people who asked about the Brand Partner program (requested; program countries only) ---------- */
        'partner_applicant1' => array_merge($d, ['label' => 'Brand Partner question: how it works', 'group' => 'partner', 'kind' => 'requested', 'program' => 'partner_applicant', 'step' => 'how',
            'audience' => 'People in a program country who asked about the Brand Partner program on the contact form and ticked the box for program email', 'countries' => 'program',
            'trigger' => 'The contact form, topic Brand Partner program, box ticked (email series job)', 'timing' => 'Day 3 after the question, in the morning',
            'priority' => 4, 'window' => 'day', 'max_delay_days' => 3, 'needs_approval' => true, 'gate' => 'email_gate_partner_applicant', 'scan' => true,
            'notice' => 'You are getting this because you asked about the Upward Brand Partner program.', 'added' => 'G3']),
        'partner_applicant2' => array_merge($d, ['label' => 'Brand Partner question: any questions?', 'group' => 'partner', 'kind' => 'requested', 'program' => 'partner_applicant', 'step' => 'questions',
            'audience' => 'People who got the first Brand Partner question email and have not joined', 'countries' => 'program',
            'trigger' => 'The Brand Partner questions series', 'timing' => 'Day 10 after the question, in the morning',
            'priority' => 4, 'window' => 'day', 'max_delay_days' => 3, 'needs_approval' => true, 'gate' => 'email_gate_partner_applicant', 'scan' => true,
            'notice' => 'You are getting this because you asked about the Upward Brand Partner program.', 'added' => 'G3']),

        /* ---------- Brand Partners ---------- */
        'partner_notice' => array_merge($d, ['label' => 'Email to Brand Partners', 'group' => 'partner', 'kind' => 'partner', 'program' => 'partner_notice', 'step' => 'one_off',
            'audience' => 'Brand Partners the sender picks', 'trigger' => 'Sent from Admin > Email partners', 'timing' => 'In batches of 100 every 15 minutes, or when the sender pushes a batch',
            'priority' => 5, 'window' => 'none', 'cap_exempt' => true, 'max_delay_days' => 0, 'needs_approval' => false, 'flags' => ['PARTNER_EMAIL_ENABLED']]),
        'partner_birthday' => array_merge($d, ['label' => 'Brand Partner birthday note', 'group' => 'birthday', 'kind' => 'partner', 'program' => 'partner_birthday', 'step' => 'note_1',
            'audience' => 'Active Brand Partners in a program country with a date of birth on their profile', 'countries' => 'program',
            'trigger' => 'Their birthday by the Central-time date (email series job); one note a year, shared with the subscriber birthday note', 'timing' => 'On the day, at their morning hour',
            'priority' => 3, 'window' => 'day', 'cap_exempt' => true, 'max_delay_days' => 1, 'needs_approval' => true, 'flags' => ['PARTNER_EMAIL_ENABLED'], 'scan' => true, 'added' => 'G3']),
        'po_day1' => array_merge($d, ['label' => 'Brand Partner onboarding: start here', 'group' => 'partner', 'kind' => 'partner', 'program' => 'partner_onboarding', 'step' => 'day1',
            'audience' => 'Brand Partners who joined after the onboarding start date, in a program country', 'countries' => 'program',
            'trigger' => 'A new Brand Partner record (email series job)', 'timing' => 'Day 1 after joining, in the morning',
            'priority' => 5, 'window' => 'day', 'max_delay_days' => 3, 'needs_approval' => true, 'flags' => ['PARTNER_EMAIL_ENABLED'], 'scan' => true, 'added' => 'G3']),
        'po_day2' => array_merge($d, ['label' => 'Brand Partner onboarding: know the formulas', 'group' => 'partner', 'kind' => 'partner', 'program' => 'partner_onboarding', 'step' => 'day2',
            'audience' => 'Brand Partners who joined after the onboarding start date, in a program country', 'countries' => 'program',
            'trigger' => 'A new Brand Partner record (email series job)', 'timing' => 'Day 2 after joining, in the morning',
            'priority' => 5, 'window' => 'day', 'max_delay_days' => 3, 'needs_approval' => true, 'flags' => ['PARTNER_EMAIL_ENABLED'], 'scan' => true, 'added' => 'G3']),
        'po_day7' => array_merge($d, ['label' => 'Brand Partner onboarding: your activity cycle', 'group' => 'partner', 'kind' => 'partner', 'program' => 'partner_onboarding', 'step' => 'day7',
            'audience' => 'Brand Partners who joined after the onboarding start date, in a program country', 'countries' => 'program',
            'trigger' => 'A new Brand Partner record (email series job)', 'timing' => 'Day 7 after joining, in the morning',
            'priority' => 5, 'window' => 'day', 'max_delay_days' => 3, 'needs_approval' => true, 'flags' => ['PARTNER_EMAIL_ENABLED'], 'scan' => true, 'added' => 'G3']),
        'po_day14' => array_merge($d, ['label' => 'Brand Partner onboarding: questions after two weeks', 'group' => 'partner', 'kind' => 'partner', 'program' => 'partner_onboarding', 'step' => 'day14',
            'audience' => 'Brand Partners who joined after the onboarding start date, in a program country', 'countries' => 'program',
            'trigger' => 'A new Brand Partner record (email series job)', 'timing' => 'Day 14 after joining, in the morning',
            'priority' => 5, 'window' => 'day', 'max_delay_days' => 3, 'needs_approval' => true, 'flags' => ['PARTNER_EMAIL_ENABLED'], 'scan' => true, 'added' => 'G3']),
        'po_day30' => array_merge($d, ['label' => 'Brand Partner onboarding: one month in', 'group' => 'partner', 'kind' => 'partner', 'program' => 'partner_onboarding', 'step' => 'day30',
            'audience' => 'Brand Partners who joined after the onboarding start date, in a program country', 'countries' => 'program',
            'trigger' => 'A new Brand Partner record (email series job)', 'timing' => 'Day 30 after joining, in the morning',
            'priority' => 5, 'window' => 'day', 'max_delay_days' => 3, 'needs_approval' => true, 'flags' => ['PARTNER_EMAIL_ENABLED'], 'scan' => true, 'added' => 'G3']),
    ];
    /* the Admin preview and gallery build each email with email_sample_<flow>() (m/inc/email_samples.php) */
    foreach ($flows as $key => $entry) if ($entry['sample'] === '' && empty($entry['retired'])) $flows[$key]['sample'] = 'email_sample_'.$key;
    return $flows;
}

function email_flow(string $flow): ?array
{
    return email_flows()[$flow] ?? null;
}

/* The kind of a flow: the registry's, or for a flow it does not list, transactional when the name says so
   (account_*, mail_is_transactional()) and marketing otherwise. */
function email_flow_kind(string $flow): string
{
    $entry = email_flow($flow);
    if ($entry) return (string)$entry['kind'];
    return (function_exists('mail_is_transactional') && mail_is_transactional($flow)) ? 'transactional' : 'marketing';
}

/* [program, version, step] of a flow: mail_program()'s answer, unless that is its transactional fallback for a flow the
   registry gives a program (a flow added after mail_program()'s list was written). */
function email_program_for(string $flow): array
{
    $answer = function_exists('mail_program') ? mail_program($flow) : ['transactional', 'v1', $flow];
    $entry = email_flow($flow);
    if ($entry && (string)$entry['program'] !== '' && (string)($answer[0] ?? '') === 'transactional') {
        return [(string)$entry['program'], (string)$entry['version'], (string)$entry['step']];
    }
    return $answer;
}

/* The flow's own extra rule (its 'gate' function, called with the address and the flow), checked before queueing and
   again before sending. A flow without a gate passes; a gate that names a missing function fails closed. */
function email_flow_gate_ok(string $email, string $flow): bool
{
    $gate = (string)(email_flow($flow)['gate'] ?? '');
    if ($gate === '') return true;
    return function_exists($gate) && (bool)$gate($email, $flow);
}

/* Is this flow able to go out right now, and if not, why? The first rule that fails is the reason, in the words Admin >
   Emails prints. ['on' => bool, 'reason' => string, 'note' => string]. */
function email_flow_status(string $flow): array
{
    $entry = email_flow($flow) ?? (email_flow_defaults() + ['kind' => email_flow_kind($flow)]);
    $note = (string)$entry['owner_branch'] !== '' ? 'Copy and timing belong to '.$entry['owner_branch'].' until it merges.' : '';
    $off = static fn(string $reason): array => ['on' => false, 'reason' => $reason, 'note' => $note];
    if (!function_exists('email_sending_enabled') || !email_sending_enabled()) return $off('Email sending is off (EMAIL_SENDING_ENABLED).');
    if (trim((string)(getenv('RESEND_API_KEY') ?: '')) === '' || trim((string)(getenv('RESEND_FROM') ?: '')) === '') return $off('The Resend key or sender is missing (RESEND_API_KEY, RESEND_FROM).');
    if (!function_exists('app_url') || app_url() === '') return $off('APP_URL is not set.');
    $kind = (string)$entry['kind'];
    if ($kind !== 'transactional') {
        if (strlen((string)(getenv('APP_SECRET') ?: '')) < 32) return $off('APP_SECRET is shorter than 32 characters, so unsubscribe links cannot be made.');
        if (!function_exists('company_setting') || trim((string)company_setting('address')) === '') return $off('The company postal address is blank (Admin > Site settings), so marketing cannot go out.');
    }
    if (!empty($entry['scan']) && !(function_exists('ops_flag') && ops_flag('LIFECYCLE_SCANS'))) return $off('Lifecycle scans are off (Admin > Switches > LIFECYCLE_SCANS).');
    foreach ((array)$entry['flags'] as $flag) {
        if (!(function_exists('ops_flag') && ops_flag((string)$flag))) return $off($flag.' is off (Admin > Switches).');
    }
    if (!empty($entry['needs_approval']) && !(function_exists('marketing_program_approved') && marketing_program_approved((string)$entry['program'], (string)$entry['version']))) {
        return $off('Waiting for the owner switch: '.$entry['program'].'_'.$entry['version'].' (Admin > Emails > Switches).');
    }
    if (!empty($entry['retired'])) return $off('Retired: replaced by a newer email.');
    return ['on' => true, 'reason' => 'On', 'note' => $note];
}

/* The words Admin uses for a kind. */
function email_kind_words(string $kind): string
{
    return ['transactional' => 'Order or account (always sent)', 'marketing' => 'Marketing (opt-in only)', 'requested' => 'Requested by the person',
        'partner' => 'Brand Partner notice'][$kind] ?? $kind;
}

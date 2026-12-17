<?php
/*
 * Email series: the welcome series for people who joined the list and have not bought, the quiz follow-up, win-back
 * and the yearly "do you still want our emails?" check, with the scans that start them, the birthday note and the
 * monthly journal (owner, 2026-12-05: nurture the visitors who did not buy, birthdays, everything the top brands send);
 * and for customers, events and Brand Partners: first purchase to habit, the reorder reminders, the thank-you notes,
 * the challenge emails, the Brand Partner question emails, partner onboarding and the partner birthday note.
 *
 * An enrollment (m_lifecycle_enrollments) is one person in one series. program_key names the series, anchor_ref what it
 * hangs on (a quiz answer id, an order ref, a year; '' for the welcome series), branch how the person joined (the free
 * guide, the quiz or any other sign-up), context_json what the series was started with, current_step the last step
 * handled and next_action_at when the next one is due.
 *
 * journey_tick() moves each due enrollment forward by at most one email a run. It ends the series when the person
 * withdrew consent, or bought (for a series that stops on purchase). It skips a step whose program the owner has not
 * switched on, whose day passed more than its max_delay_days ago, or whose condition says it has nothing to say, and
 * records why in m_lifecycle_events. Otherwise it queues the step's email under the dedupe key journey:<id>:<flow>, so
 * a second run never sends twice, scheduled for the step's morning in the reader's own time zone.
 *
 * Every step is a flow in the registry (m/inc/email_flows.php). Its builder (default journey_build_<flow>) writes the
 * email from the step context and returns ['subject', 'html', 'check_ref'] or null; its condition (optional) is a
 * function of the same context that says whether the step applies. A step the registry does not list, with a function
 * journey_action_<flow>, is an action rather than an email (sunset_close). journey_after_<flow> runs after a step's
 * email is queued.
 *
 * A series is for subscribers (needs_consent, the default: the person's own opt-in) or, with needs_consent false, for
 * people who asked for it or for the company's own Brand Partners: then the rule is only that the address never
 * unsubscribed. A series may name an exit_check: a function of the enrollment row returning a reason to end it ('' to go
 * on), asked before each step.
 *
 * The emails for customers, Brand Partners and events (first purchase to habit, reorder, milestones, challenges, the
 * partner applicant and onboarding emails and the partner birthday) are written in m/inc/email_tpl_customers.php and
 * m/inc/email_tpl_partners.php.
 */

require_once __DIR__.'/email_tpl_customers.php';
require_once __DIR__.'/email_tpl_partners.php';

/* The series, their branches and steps: [flow, day]. Day 0 is the moment of enrollment; any other day is that many
   days later, at the morning send hour in the reader's zone. A day written 'date:<key>' is an absolute date instead:
   the enrollment context holds it under <key> as Y-m-d, and the step is due at the morning send hour of that date in
   the reader's zone (the reorder reminders, timed from when each bottle runs out). */
function journey_definitions(): array
{
    return [
        'brand_welcome' => [
            'version' => 'v1', 'label' => 'Welcome series', 'anchor' => 'none', 'exit_on_purchase' => true,
            'exit_check' => 'journey_exit_welcome_buyer',
            'branches' => [
                'generic' => [['welcome', 0], ['welcome_find', 2], ['welcome_science', 5], ['welcome_howto', 9], ['welcome_proof', 14], ['welcome_lastcall', 18]],
                'squeeze' => [['free_guide', 0], ['welcome_find', 3], ['welcome_howto', 9], ['welcome_proof', 14], ['welcome_lastcall', 18]],
                'quiz' => [['welcome', 0], ['welcome_science', 5], ['welcome_howto', 9], ['welcome_proof', 14], ['welcome_lastcall', 18]],
            ],
        ],
        'quiz_followup' => [
            'version' => 'v1', 'label' => 'Quiz follow-up', 'anchor' => 'the quiz answer id; days count from when the quiz was taken', 'exit_on_purchase' => true,
            'branches' => ['default' => [['quiz_followup', 1], ['quiz_objection', 4]]],
        ],
        'winback' => [
            'version' => 'v1', 'label' => 'Win-back', 'anchor' => 'the ref of the last paid order', 'exit_on_purchase' => true,
            'branches' => ['default' => [['winback', 0], ['winback2', 30]]],
        ],
        'sunset' => [
            'version' => 'v1', 'label' => 'Do you still want our emails?', 'anchor' => 'sunset:<year>', 'exit_on_purchase' => false,
            'branches' => ['default' => [['sunset_ask', 0], ['sunset_close', 14]]],
        ],
        'post_purchase' => [
            'version' => 'v1', 'label' => 'First purchase to habit', 'anchor' => 'the order ref; days count from the day it was delivered', 'exit_on_purchase' => false,
            'branches' => ['default' => journey_steps_by_day([['pp_week1', (int)email_setting_value('pp_week1_days')], ['pp_detox_done', 8],
                ['pp_month1', (int)email_setting_value('pp_month1_days')], ['detox_next_window', 49]])],
        ],
        'replenishment' => [
            'version' => 'v1', 'label' => 'Reorder reminders', 'anchor' => 'REF:PID, one line of a one-time order; each step on its own date', 'exit_on_purchase' => false,
            'branches' => ['default' => [['replenishment', 'date:r1'], ['replenishment2', 'date:r2']]],
        ],
        'milestone' => [
            'version' => 'v1', 'label' => 'Thank-you notes', 'anchor' => 'second, third or year1: once per person', 'exit_on_purchase' => false,
            'branches' => ['second' => [['milestone_second', 'date:on']], 'third' => [['milestone_third', 'date:on']], 'year1' => [['milestone_year', 'date:on']]],
        ],
        'partner_applicant' => [
            'version' => 'v1', 'label' => 'Brand Partner questions', 'anchor' => 'the m_partner_interest id of the question', 'exit_on_purchase' => false,
            'needs_consent' => false, 'exit_check' => 'journey_exit_partner_applicant',
            'branches' => ['default' => [['partner_applicant1', 3], ['partner_applicant2', 10]]],
        ],
        'partner_onboarding' => [
            'version' => 'v1', 'label' => 'A new Brand Partner\'s first month', 'anchor' => 'the member id', 'exit_on_purchase' => false,
            'needs_consent' => false, 'exit_check' => 'journey_exit_partner_onboarding',
            'branches' => ['default' => [['po_day1', 1], ['po_day2', 2], ['po_day7', 7], ['po_day14', 14], ['po_day30', 30]]],
        ],
    ];
}

/* Steps in day order; steps on the same day keep their written order. */
function journey_steps_by_day(array $steps): array
{
    $keyed = [];
    foreach (array_values($steps) as $i => $step) $keyed[] = [$step, $i];
    usort($keyed, static fn($a, $b) => [(int)$a[0][1], $a[1]] <=> [(int)$b[0][1], $b[1]]);
    return array_column($keyed, 0);
}

/* The context an enrollment was started with. */
function journey_enrollment_context(array $enrollment): array
{
    if (isset($enrollment['context']) && is_array($enrollment['context'])) return $enrollment['context'];
    $context = json_decode((string)($enrollment['context_json'] ?? ''), true);
    return is_array($context) ? $context : [];
}

/* The reader's country: their contact record (kept current from their orders), else the country the series was started
   with, else '' (unknown: the Settings default zone, no prices). */
function journey_country(array $enrollment): string
{
    $cc = email_contact_country((string)($enrollment['email'] ?? ''));
    if ($cc !== '') return $cc;
    $saved = strtoupper(trim((string)(journey_enrollment_context($enrollment)['country'] ?? '')));
    return preg_match('/^[A-Z]{2}$/', $saved) ? $saved : '';
}

/* When a step of this enrollment is due, in the database's zone: day 0 is the moment of enrollment; day N is the
   morning send hour (Admin > Emails > Settings) N days after the enrollment date, in the reader's zone; 'date:<key>' is
   the morning send hour of the date the enrollment context holds under <key> (the moment of enrollment when that date
   is missing). */
function journey_due_at(array $enrollment, int|string $dayOffset): DateTimeImmutable
{
    $start = email_moment((string)($enrollment['enrolled_at'] ?? '')) ?? email_now();
    try { $zone = new DateTimeZone(email_country_zone(journey_country($enrollment))); } catch (Throwable $e) { $zone = new DateTimeZone('America/Chicago'); }
    $sendHour = (int)(email_quiet_hours()[2] ?? 9);
    if (is_string($dayOffset) && strncmp($dayOffset, 'date:', 5) === 0) {
        $date = trim((string)(journey_enrollment_context($enrollment)[substr($dayOffset, 5)] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return $start->setTimezone(email_db_zone());
        try { $day = new DateTimeImmutable($date.' 00:00:00', $zone); } catch (Throwable $e) { return $start->setTimezone(email_db_zone()); }
        return $day->setTime($sendHour, 0)->setTimezone(email_db_zone());
    }
    $dayOffset = (int)$dayOffset;
    if ($dayOffset <= 0) return $start->setTimezone(email_db_zone());
    return $start->setTimezone($zone)->setTime(0, 0)->modify('+'.$dayOffset.' days')->setTime($sendHour, 0)->setTimezone(email_db_zone());
}

/* May this series write to this address? A subscriber series needs the person's own opt-in; a requested or Brand
   Partner series needs only that the address never unsubscribed. */
function journey_may_write(string $email, array $def): bool
{
    if (!array_key_exists('needs_consent', $def) || !empty($def['needs_consent'])) return consent_ok($email);
    $email = email_normalize($email);
    return $email !== '' && !is_suppressed($email);
}

/* A database time string for a moment. */
function journey_db_time(DateTimeImmutable $moment): string
{
    return $moment->setTimezone(email_db_zone())->format('Y-m-d H:i:s');
}

/* Starts a series for a person. $sentStep is a step already sent outside the tick (the day-0 welcome), so the series
   continues after it. A subscriber series needs consent; a requested or Brand Partner series needs an address that
   never unsubscribed (journey_may_write()). Returns true when a new enrollment was written (false when this person is
   already in this series with this anchor). */
function journey_enroll(string $email, string $journey, string $anchor, string $branch, array $context, ?DateTimeImmutable $start = null, string $sentStep = ''): bool
{
    $db = mailer_db();
    $email = email_normalize($email);
    $def = journey_definitions()[$journey] ?? null;
    if (!$db || $email === '' || !$def || !journey_may_write($email, $def)) return false;
    if (!isset($def['branches'][$branch])) $branch = (string)array_key_first($def['branches']);
    $steps = $def['branches'][$branch];
    $anchor = substr($anchor, 0, 80);
    $enrolledAt = journey_db_time($start ?? email_now());
    $position = -1;
    foreach ($steps as $i => $step) if ($sentStep !== '' && $step[0] === $sentStep) $position = $i;
    $current = $position >= 0 ? (string)$steps[$position][0] : '';
    $next = $steps[$position + 1] ?? null;
    $status = $next ? 'active' : 'completed';
    $row = ['email' => $email, 'enrolled_at' => $enrolledAt, 'context' => $context];
    $nextAt = $next ? journey_db_time(journey_due_at($row, $next[1])) : null;
    $json = json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) $json = '{}';
    $version = (string)$def['version'];
    $stmt = $db->prepare("INSERT IGNORE INTO m_lifecycle_enrollments
        (email,program_key,program_version,anchor_ref,branch,context_json,current_step,status,enrolled_at,next_action_at,completed_at)
        VALUES (?,?,?,?,?,?,?,?,?,?,IF(?='completed',NOW(),NULL))");
    if (!$stmt) return false;
    $stmt->bind_param('sssssssssss', $email, $journey, $version, $anchor, $branch, $json, $current, $status, $enrolledAt, $nextAt, $status);
    if (!$stmt->execute() || $stmt->affected_rows !== 1) return false;
    lifecycle_event($email, $journey, $version, $current, 'enrolled', 'journey-enroll:'.hash('sha256', $email.'|'.$journey.'|'.$version.'|'.$anchor), substr($branch, 0, 80));
    return true;
}

/* Ends every running enrollment of this person in this series ('purchased', 'no_consent', 'replaced', ...). */
function journey_exit(string $email, string $journey, string $reason): void
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '') return;
    $reason = substr($reason, 0, 40);
    $find = $db->prepare("SELECT * FROM m_lifecycle_enrollments WHERE email=? AND program_key=? AND status='active'");
    if (!$find) return;
    $find->bind_param('ss', $email, $journey);
    if (!$find->execute()) return;
    $result = $find->get_result();
    while ($row = $result->fetch_assoc()) journey_close($db, $row, 'exited', $reason);
}

/* Closes one enrollment ('completed' or 'exited') with its reason, and records it. */
function journey_close(mysqli $db, array $row, string $status, string $reason): void
{
    $status = $status === 'completed' ? 'completed' : 'exited';
    $reason = substr($reason, 0, 40);
    $id = (int)$row['id'];
    $stmt = $db->prepare("UPDATE m_lifecycle_enrollments SET status=?, exit_reason=?, next_action_at=NULL, completed_at=NOW() WHERE id=? AND status='active'");
    if (!$stmt) return;
    $stmt->bind_param('ssi', $status, $reason, $id);
    if ($stmt->execute() && $stmt->affected_rows === 1 && $status === 'exited') {
        lifecycle_event((string)$row['email'], (string)$row['program_key'], (string)$row['program_version'], (string)$row['current_step'], 'exited', 'journey:'.$id.':exit', $reason);
    }
}

/* Has this address paid for an order at or after this database time? */
function journey_paid_since(string $email, string $since): bool
{
    $db = mailer_db();
    $email = strtolower(trim($email));
    if (!$db || $email === '' || $since === '') return false;
    $stmt = $db->prepare("SELECT 1 FROM m_orders WHERE LOWER(email)=? AND payment_status IN ('captured','partially_refunded') AND amount_captured>0
        AND COALESCE(paid_at,created_at)>=? LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('ss', $email, $since);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* The contact record of an address ([] when there is none). */
function journey_contact(string $email): array
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '') return [];
    $stmt = $db->prepare('SELECT * FROM m_crm_contacts WHERE email=? LIMIT 1');
    if (!$stmt) return [];
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return [];
    return $stmt->get_result()->fetch_assoc() ?: [];
}

/* Is a message with this dedupe key already in the queue? */
function journey_dedupe_exists(string $dedupe): bool
{
    $db = mailer_db();
    if (!$db || $dedupe === '') return false;
    $stmt = $db->prepare('SELECT 1 FROM m_email_queue WHERE dedupe_key=? LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('s', $dedupe);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* What a builder, a condition or an action is given: the reader (email, first name, country, currency, zone), the
   enrollment row and its context, the flow and the moment the step was due. The first name is the contact record's,
   else the 'name' the series was started with (a Brand Partner or a contact-form applicant may have no contact record). */
function journey_step_context(array $row, string $flow, DateTimeImmutable $due, array $context = []): array
{
    $email = (string)$row['email'];
    $context = $context ?: journey_enrollment_context($row);
    $country = journey_country(['email' => $email, 'context' => $context]);
    $contact = journey_contact($email);
    $currency = '';
    $countryRow = ($country !== '' && function_exists('country_get')) ? country_get($country) : null;
    if ($countryRow) $currency = strtoupper((string)($countryRow['currency'] ?? ''));
    if ($currency === '') $currency = strtoupper(trim((string)($contact['currency'] ?? '')));
    if (!preg_match('/^[A-Z]{3}$/', $currency)) $currency = 'USD';
    return [
        'email' => $email,
        'name' => email_first_name(trim((string)($contact['first_name'] ?? '')) !== '' ? (string)$contact['first_name'] : (string)($context['name'] ?? '')),
        'country' => $country,
        'currency' => $currency,
        'zone' => email_country_zone($country),
        'contact' => $contact,
        'row' => $row,
        'context' => $context,
        'branch' => (string)($row['branch'] ?? ''),
        'flow' => $flow,
        'due' => $due,
    ];
}

/* Runs one due step. Returns 'sent' (queued), 'skipped' (with the reason recorded) or 'action'. */
function journey_run_step(array $row, array $def, string $flow, DateTimeImmutable $due, DateTimeImmutable $now, array $context): string
{
    $email = (string)$row['email'];
    $id = (int)$row['id'];
    $entry = email_flow($flow);
    $event = static function (string $type, string $detail) use ($row, $entry, $flow, $id, $email): void {
        lifecycle_event($email, (string)($entry['program'] ?? $row['program_key']), (string)($entry['version'] ?? $row['program_version']), $flow, $type,
            'journey:'.$id.':'.$flow.':'.$type, $detail);
    };
    $ctx = journey_step_context($row, $flow, $due, $context);
    if (!$entry) {
        $action = 'journey_action_'.$flow;
        if (!function_exists($action)) { $event('skipped', 'no such step'); return 'skipped'; }
        $action($ctx);
        $event('action', '');
        return 'action';
    }
    if (!empty($entry['retired'])) { $event('skipped', 'retired'); return 'skipped'; }
    if (!empty($entry['needs_approval']) && !marketing_program_approved((string)$entry['program'], (string)$entry['version'])) { $event('skipped', 'program off'); return 'skipped'; }
    foreach ((array)($entry['flags'] ?? []) as $flag) {
        if (!ops_flag((string)$flag)) { $event('skipped', 'switch off'); return 'skipped'; }
    }
    $maxDelay = (int)$entry['max_delay_days'];
    if ($maxDelay > 0 && $due->modify('+'.$maxDelay.' days') < $now) { $event('skipped', 'late'); return 'skipped'; }
    $condition = (string)($entry['condition'] ?? '');
    if ($condition !== '' && (!function_exists($condition) || !$condition($ctx))) { $event('skipped', 'condition'); return 'skipped'; }
    $builder = (string)($entry['builder'] ?? '');
    if ($builder === '') $builder = 'journey_build_'.$flow;
    $built = function_exists($builder) ? $builder($ctx) : null;
    if (!is_array($built) || trim((string)($built['subject'] ?? '')) === '' || trim((string)($built['html'] ?? '')) === '') { $event('skipped', 'nothing to send'); return 'skipped'; }
    $checks = array_values(array_filter([!empty($def['exit_on_purchase']) ? 'nobuy' : '', trim((string)($built['check_ref'] ?? ''))]));
    $opts = [
        'scheduled_at' => email_next_send_at((string)$ctx['country'], $due < $now ? $now : $due, (string)$entry['window'] === 'instant'),
        'country' => (string)$ctx['country'],
        'priority' => (int)$entry['priority'],
        'check_ref' => implode('|', $checks),
        'step_key' => (string)$entry['step'],
    ];
    if ($maxDelay > 0) $opts['expires_at'] = $due->modify('+'.$maxDelay.' days');
    $dedupe = 'journey:'.$id.':'.$flow;
    $queued = mail_enqueue($email, (string)$ctx['name'], $flow, (string)$built['subject'], (string)$built['html'], $dedupe, 0, $opts);
    if (!$queued && !journey_dedupe_exists($dedupe)) { $event('skipped', 'not queued'); return 'skipped'; }
    $after = 'journey_after_'.$flow;
    if (function_exists($after)) $after($ctx);
    return 'sent';
}

/* Moves one due enrollment forward. Returns [sent, skipped, exited]. */
function journey_advance(mysqli $db, array $row, DateTimeImmutable $now): array
{
    $def = journey_definitions()[(string)$row['program_key']] ?? null;
    if (!$def) return [0, 0, 0];
    $email = (string)$row['email'];
    if (!journey_may_write($email, $def)) { journey_close($db, $row, 'exited', 'no_consent'); return [0, 0, 1]; }
    if (!empty($def['exit_on_purchase']) && journey_paid_since($email, (string)$row['enrolled_at'])) { journey_close($db, $row, 'exited', 'purchased'); return [0, 0, 1]; }
    $exitCheck = (string)($def['exit_check'] ?? '');
    if ($exitCheck !== '' && function_exists($exitCheck) && ($why = (string)$exitCheck($row)) !== '') { journey_close($db, $row, 'exited', $why); return [0, 0, 1]; }
    $branch = isset($def['branches'][(string)$row['branch']]) ? (string)$row['branch'] : (string)array_key_first($def['branches']);
    $steps = $def['branches'][$branch];
    $was = (string)$row['current_step'];
    $position = -1;
    if ($was !== '') {
        foreach ($steps as $i => $step) if ($step[0] === $was) $position = $i;
        if ($position < 0) { journey_close($db, $row, 'exited', 'unknown step'); return [0, 0, 1]; }
    }
    $context = journey_enrollment_context($row);
    $sent = 0; $skipped = 0; $nextAt = null;
    while (isset($steps[$position + 1])) {
        [$flow, $offset] = $steps[$position + 1];
        $due = journey_due_at(['email' => $email, 'enrolled_at' => $row['enrolled_at'], 'context' => $context], $offset);
        /* one email a run: a step already due after a send waits for the next run */
        if ($due > $now || $sent > 0) { $nextAt = $due; break; }
        $position++;
        $result = journey_run_step($row, $def, (string)$flow, $due, $now, $context);
        if ($result === 'sent') $sent++;
        elseif ($result === 'skipped') $skipped++;
    }
    $current = $position >= 0 ? (string)$steps[$position][0] : '';
    $done = !isset($steps[$position + 1]);
    $status = $done ? 'completed' : 'active';
    $next = $done || $nextAt === null ? null : journey_db_time($nextAt);
    $id = (int)$row['id'];
    $stmt = $db->prepare("UPDATE m_lifecycle_enrollments SET current_step=?, status=?, next_action_at=?, completed_at=IF(?='completed',NOW(),completed_at)
        WHERE id=? AND status='active' AND current_step=?");
    if ($stmt) {
        $stmt->bind_param('ssssis', $current, $status, $next, $status, $id, $was);
        $stmt->execute();
    }
    return [$sent, $skipped, 0];
}

/* Moves every due enrollment forward (at most $limit a run) and logs "journeys: <n> sent, <n> skipped, <n> exited". */
function journey_tick(mysqli $db, array &$log, int $limit = 200): void
{
    $keys = implode(',', array_map(static fn($k) => "'".$db->real_escape_string((string)$k)."'", array_keys(journey_definitions())));
    $res = $db->query("SELECT * FROM m_lifecycle_enrollments WHERE status='active' AND next_action_at IS NOT NULL AND next_action_at<=NOW()
        AND program_key IN ({$keys}) ORDER BY next_action_at, id LIMIT ".max(1, min(2000, $limit)));
    if (!$res) { $log[] = 'journeys: the enrollments could not be read'; return; }
    $now = email_now();
    $sent = 0; $skipped = 0; $exited = 0;
    while ($row = $res->fetch_assoc()) {
        [$s, $k, $e] = journey_advance($db, $row, $now);
        $sent += $s; $skipped += $k; $exited += $e;
    }
    $log[] = 'journeys: '.$sent.' sent, '.$skipped.' skipped, '.$exited.' exited';
}

/* The scheduled run (m/cron.d/52-email-journeys.php): each scan starts the series and yearly emails that are due, then
   the tick moves every running series forward. A scan is a function journey_scan_<name>(mysqli, array &$log). */
function journeys_scan(mysqli $db, array &$log): void
{
    foreach (['quiz', 'winback', 'birthday', 'partner_birthday', 'journal', 'sunset', 'post_purchase', 'replenishment', 'milestone', 'challenge', 'partner_applicant', 'partner_onboarding'] as $scan) {
        $fn = 'journey_scan_'.$scan;
        if (function_exists($fn)) $fn($db, $log);
    }
    journey_tick($db, $log);
}

/* A template's [subject, html, check_ref] as a builder's answer (null stays null). $checks are send checks the series
   adds to the template's own. */
function journey_tpl_result(?array $tpl, string ...$checks): ?array
{
    if (!$tpl) return null;
    $all = array_values(array_filter(array_merge($checks, [(string)($tpl[2] ?? '')]), static fn($c) => trim((string)$c) !== ''));
    return ['subject' => (string)($tpl[0] ?? ''), 'html' => (string)($tpl[1] ?? ''), 'check_ref' => implode('|', $all)];
}

/* A paid order that still stands: captured (or partly refunded) with money taken, not canceled, released or refunded. */
function journey_order_paid(?array $order): bool
{
    if (!$order) return false;
    return in_array((string)($order['payment_status'] ?? ''), ['captured', 'partially_refunded'], true) && (float)($order['amount_captured'] ?? 0) > 0
        && !in_array((string)($order['status'] ?? ''), ['cancelled', 'released', 'expired', 'refunded'], true);
}

/* The lines of an order, one per product, dearest first: pid, name, qty (summed), row (the catalogue row with the order
   line's name when the product is gone), sku, program (product_program(), null for a bottle taken daily). */
function journey_order_lines(mysqli $db, int $orderId): array
{
    $lines = [];
    $res = $db->query('SELECT oi.product_id line_pid, oi.name line_name, oi.qty line_qty, p.* FROM m_order_items oi
        LEFT JOIN eshop_products p ON p.product_id=oi.product_id WHERE oi.order_id='.$orderId.' ORDER BY oi.price DESC, oi.id');
    while ($res && ($line = $res->fetch_assoc())) {
        $pid = (int)$line['line_pid'];
        if ($pid <= 0) continue;
        if ((string)($line['product_name'] ?? '') === '') $line['product_name'] = (string)$line['line_name'];
        if (isset($lines[$pid])) { $lines[$pid]['qty'] += max(1, (int)$line['line_qty']); continue; }
        $line['product_id'] = $pid;
        $lines[$pid] = ['pid' => $pid, 'name' => trim((string)$line['product_name']), 'qty' => max(1, (int)$line['line_qty']), 'row' => $line,
            'sku' => function_exists('facts_sku') ? facts_sku($line) : '', 'program' => function_exists('product_program') ? product_program($line) : null];
    }
    return array_values($lines);
}

/* ---------- the welcome series ---------- */

function journey_build_welcome_find(array $c): ?array
{
    return journey_tpl_result(email_tpl_welcome_find((string)$c['name'], (string)$c['email'], (string)$c['country']));
}

function journey_build_welcome_science(array $c): ?array
{
    return journey_tpl_result(email_tpl_welcome_science((string)$c['name'], (string)$c['email'], (string)$c['country']));
}

function journey_build_welcome_howto(array $c): ?array
{
    $ask = function_exists('journey_birthday_ask') ? journey_birthday_ask($c) : ['url' => '', 'gift' => false];
    return journey_tpl_result(email_tpl_welcome_howto((string)$c['name'], (string)$c['email'], (string)$c['country'], (string)$ask['url'], (bool)$ask['gift']));
}

function journey_build_welcome_proof(array $c): ?array
{
    return journey_tpl_result(email_tpl_welcome_proof((string)$c['name'], (string)$c['email'], (string)$c['country'], journey_review_pick()));
}

function journey_build_welcome_lastcall(array $c): ?array
{
    return journey_tpl_result(email_tpl_welcome_lastcall((string)$c['name'], (string)$c['email'], (string)$c['country']));
}

/* Find your formula is for people who have not taken the quiz (and did not get the older take-the-quiz email). */
function journey_cond_welcome_find(array $c): bool
{
    $db = mailer_db();
    $email = strtolower((string)$c['email']);
    if (!$db || $email === '') return false;
    $quiz = $db->prepare('SELECT 1 FROM m_quiz_answers WHERE LOWER(email)=? LIMIT 1');
    if ($quiz) {
        $quiz->bind_param('s', $email);
        if ($quiz->execute() && $quiz->get_result()->fetch_row()) return false;
    }
    $old = $db->prepare("SELECT 1 FROM m_email_queue WHERE to_email=? AND flow='welcome2' AND status='sent' LIMIT 1");
    if ($old) {
        $old->bind_param('s', $email);
        if ($old->execute() && $old->get_result()->fetch_row()) return false;
    }
    return true;
}

/* The last call goes only while the welcome code this reader may use has an end date in the next seven days. */
function journey_cond_welcome_lastcall(array $c): bool
{
    $code = email_lead_code((string)$c['email']);
    $ends = ($code && !empty($code['promo']['ends_at'])) ? email_moment((string)$code['promo']['ends_at']) : null;
    if (!$ends) return false;
    $now = email_now();
    return $ends > $now && $ends <= $now->modify('+7 days');
}

/* One recent approved review that is safe to quote in marketing: four stars or more, at least 20 characters, and no word
   that reads as a disease, medical or weight claim. ['text' => up to about 280 characters, 'who' => "Ada on GlucoseMax"],
   or null. */
function journey_review_pick(): ?array
{
    @include_once __DIR__.'/reviews.php';
    if (!function_exists('recent_reviews')) return null;
    $claims = '/\b(cur(e|es|ed|ing)|treat\w*|prevent\w*|diagnos\w*|disease\w*|medic\w*|doctor\w*|diabet\w*|cancer\w*|hypertens\w*|heal(s|ed|ing)?|prescri\w*|insulin|weight\w*|pounds?|lbs?|kgs?|kilos?)\b/i';
    foreach (recent_reviews(5) as $review) {
        if ((int)($review['rating'] ?? 0) < 4) continue;
        $text = trim((string)preg_replace('/\s+/u', ' ', strip_tags((string)($review['body'] ?? ''))));
        if (mb_strlen($text) < 20 || preg_match($claims, $text.' '.(string)($review['title'] ?? ''))) continue;
        if (mb_strlen($text) > 280) {
            $cut = mb_substr($text, 0, 280);
            $space = mb_strrpos($cut, ' ');
            $text = rtrim(mb_substr($cut, 0, $space !== false ? $space : 280), ' ,.;:').'...';
        }
        $who = email_first_name((string)($review['name'] ?? ''));
        $product = trim((string)($review['pname'] ?? ''));
        $line = $who !== '' ? $who.($product !== '' ? ' on '.$product : '') : ($product !== '' ? 'A customer on '.$product : '');
        return ['text' => $text, 'who' => $line];
    }
    return null;
}

/* ---------- the quiz follow-up ---------- */

/* The quiz answer and the match a quiz step writes from: [row, rec], or null when the goal is unknown. */
function journey_quiz_answer(array $c): ?array
{
    @include_once __DIR__.'/quiz_engine.php';
    $context = (array)$c['context'];
    $goal = (string)($context['goal'] ?? '');
    if (!function_exists('quiz_recommend') || !isset(quiz_problems()[$goal])) return null;
    $row = ['id' => (int)($context['quiz_id'] ?? 0), 'email' => (string)$c['email'], 'goal' => $goal, 'detail' => (string)($context['detail'] ?? ''),
        'objection' => (string)($context['objection'] ?? ''), 'created_at' => (string)($context['quiz_at'] ?? '')];
    $rec = quiz_recommend(['goal' => $goal, 'detail' => $row['detail']]);
    return !empty($rec['entry']) ? [$row, $rec] : null;
}

function journey_build_quiz_followup(array $c): ?array
{
    $answer = journey_quiz_answer($c);
    if (!$answer) return null;
    return journey_tpl_result(email_tpl_quiz_followup($answer[0], $answer[1], (string)$c['country'], (string)$c['name']));
}

function journey_build_quiz_objection(array $c): ?array
{
    $answer = journey_quiz_answer($c);
    if (!$answer) return null;
    return journey_tpl_result(email_tpl_quiz_objection($answer[0], $answer[1], (string)$c['country'], (string)$c['currency'], (string)$c['name']));
}

/* The straight answer goes only to someone who told us what held them back. */
function journey_cond_quiz_objection(array $c): bool
{
    return trim((string)($c['context']['objection'] ?? '')) !== '';
}

/* Is this person in this series with this anchor (running or finished)? */
function journey_enrolled(string $email, string $journey, string $anchor): bool
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '') return false;
    $stmt = $db->prepare('SELECT 1 FROM m_lifecycle_enrollments WHERE email=? AND program_key=? AND anchor_ref=? LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('sss', $email, $journey, $anchor);
    if (!$stmt->execute()) return false;
    return (bool)$stmt->get_result()->fetch_row();
}

/* Quiz takers who opted in, took the quiz 20 hours to 7 days ago and have not bought since (quiz_followup_due()) start
   the quiz follow-up series. Each answer is marked followed up, so it is never scanned twice. */
function journey_scan_quiz(mysqli $db, array &$log): void
{
    @include_once __DIR__.'/quiz_engine.php';
    if (!function_exists('quiz_followup_due')) return;
    if (!marketing_program_approved('quiz_followup', 'v1')) { $log[] = 'quiz follow-up: program off'; return; }
    $started = 0;
    foreach (quiz_followup_due($db, 100) as $row) {
        if (queue_quiz_followup($row)) $started++;
        quiz_mark_followed($db, (int)$row['id']);
    }
    $log[] = 'quiz follow-up: '.$started.' started';
}

/* ---------- win-back ---------- */

/* What a last order tells the win-back emails: its paid date, the item to name (the dearest line that is not a
   short-program bottle, and its product id), and when that supply ran out: five days of delivery plus the label's
   servings times the quantity (one serving a day); paid + 12 days for an order of short-program bottles only; paid + 35
   days when the order has no lines on record. null when the order is not a paid one. */
function journey_winback_order(mysqli $db, string $ref): ?array
{
    $ref = strtoupper(trim($ref));
    if ($ref === '') return null;
    $stmt = $db->prepare("SELECT id, COALESCE(paid_at,created_at) paid FROM m_orders WHERE ref=? AND payment_status IN ('captured','partially_refunded') AND amount_captured>0 LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $ref);
    if (!$stmt->execute()) return null;
    $order = $stmt->get_result()->fetch_assoc();
    $paid = $order ? email_moment((string)$order['paid']) : null;
    if (!$order || !$paid) return null;
    $out = ['ref' => $ref, 'paid_at' => journey_db_time($paid), 'product' => '', 'pid' => 0, 'program_only' => false, 'lines' => 0, 'supply_end' => ''];
    $lines = $db->query('SELECT oi.name line_name, oi.qty line_qty, oi.product_id line_pid, p.* FROM m_order_items oi LEFT JOIN eshop_products p ON p.product_id=oi.product_id
        WHERE oi.order_id='.(int)$order['id'].' ORDER BY oi.price DESC, oi.id');
    $days = 0;
    $programs = 0;
    while ($lines && ($line = $lines->fetch_assoc())) {
        $out['lines']++;
        if ((string)($line['product_name'] ?? '') === '') $line['product_name'] = (string)$line['line_name'];
        if (function_exists('product_program') && product_program($line)) { $programs++; continue; }
        if ($out['product'] !== '') continue;
        $out['product'] = trim((string)$line['product_name']);
        $out['pid'] = (int)$line['line_pid'];
        $days = email_supply_days($line, max(1, (int)$line['line_qty']));
    }
    if ($out['product'] !== '') $end = $paid->modify('+'.(5 + $days).' days');
    elseif ($programs > 0) { $out['program_only'] = true; $end = $paid->modify('+12 days'); }
    else $end = $paid->modify('+35 days');
    $out['supply_end'] = journey_db_time($end);
    return $out;
}

/* Starts win-back for customers whose last paid order was 90 days to two years ago: once per last order, on the later of
   90 days after it and 30 days after its supply ran out, and only within 30 days of that day (so switching it on never
   writes to someone who lapsed long ago). Never to an active Smartship customer, or to anyone who did not answer the
   yearly list check. A customer who got the older single win-back email for this order goes straight to the second. */
function journey_scan_winback(mysqli $db, array &$log): void
{
    if (!marketing_program_approved('winback', 'v1')) { $log[] = 'win-back: program off'; return; }
    if (function_exists('crm_refresh_purchase_summaries')) crm_refresh_purchase_summaries();
    $res = $db->query("SELECT c.email, c.last_order_ref, c.last_paid_at, c.country_code FROM m_crm_contacts c
        WHERE c.paid_order_count>0 AND c.last_paid_at BETWEEN NOW()-INTERVAL 730 DAY AND NOW()-INTERVAL 90 DAY
          AND c.consent_status='granted' AND c.suppressed=0 AND c.sunset_status<>'sunset' AND c.last_order_ref<>''
          AND NOT EXISTS (SELECT 1 FROM m_lifecycle_enrollments e WHERE e.email=c.email AND e.program_key='winback' AND e.anchor_ref=c.last_order_ref)
        ORDER BY c.last_paid_at DESC LIMIT 500");
    if (!$res) { $log[] = 'win-back: contacts could not be read'; return; }
    $now = email_now();
    $active = $db->prepare("SELECT 1 FROM m_subscriptions WHERE LOWER(email)=? AND status='active' LIMIT 1");
    /* the older single win-back email was keyed by month (winback-v1:EMAIL:YYYYMM), not by order: any win-back sent to
       this address since the last order was paid counts */
    $old = $db->prepare("SELECT sent_at FROM m_email_queue WHERE to_email=? AND flow='winback' AND status='sent' AND sent_at>=? ORDER BY sent_at DESC LIMIT 1");
    $enrolled = 0;
    while (($contact = $res->fetch_assoc()) && $enrolled < 100) {
        $email = (string)$contact['email'];
        if (!consent_ok($email)) continue;
        if ($active) {
            $active->bind_param('s', $email);
            if ($active->execute() && $active->get_result()->fetch_row()) continue;
        }
        $order = journey_winback_order($db, (string)$contact['last_order_ref']);
        if (!$order) continue;
        $context = ['country' => (string)$contact['country_code']] + $order;
        $start = null; $sentStep = '';
        if ($old) {
            $old->bind_param('ss', $email, $order['paid_at']);
            $sentAt = ($old->execute() && ($r = $old->get_result()->fetch_row())) ? email_moment((string)$r[0]) : null;
            if ($sentAt) { $start = $sentAt; $sentStep = 'winback'; }
        }
        if ($start === null) {
            $paid = email_moment($order['paid_at']);
            $end = email_moment($order['supply_end']);
            if (!$paid || !$end) continue;
            $due = max($paid->modify('+90 days'), $end->modify('+30 days'));
            if ($due > $now || $due < $now->modify('-30 days')) continue;
        }
        if (journey_enroll($email, 'winback', $order['ref'], 'default', $context, $start, $sentStep)) $enrolled++;
    }
    $log[] = 'win-back: '.$enrolled.' started';
}

function journey_build_winback(array $c): ?array
{
    return journey_tpl_result(email_tpl_winback((string)$c['name'], (string)$c['email'], (string)$c['country'], (array)$c['context'], (string)$c['zone'], $c['due'] > email_now() ? $c['due'] : email_now()));
}

function journey_build_winback2(array $c): ?array
{
    return journey_tpl_result(email_tpl_winback2((string)$c['name'], (string)$c['email'], (string)$c['country'], (array)$c['context']));
}

/* ---------- birthdays ---------- */

/* Saves a birthday (month and day; the year is never needed) on the contact record. False for a date that does not exist
   (Feb 29 is fine). */
function journey_save_birthday(string $email, int $month, int $day): bool
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '' || !checkdate($month, $day, 2000)) return false;
    crm_sync_contact($email);
    $stmt = $db->prepare('UPDATE m_crm_contacts SET birth_month=?, birth_day=? WHERE email=?');
    if (!$stmt) return false;
    $stmt->bind_param('iis', $month, $day, $email);
    return $stmt->execute();
}

/* The birthday gift the owner chose in Admin > Emails > Settings, as ['kind' => 'percent' or 'freeship', 'value' (the
   percent), 'days' (how long the code works after the birthday)], or null for no gift, while promotions are off, or for a
   reader in a country ($cc) where percent-off codes do not run (plan_shop.php). */
function journey_birthday_gift(string $cc = ''): ?array
{
    @include_once __DIR__.'/offers.php';
    $kind = (string)email_setting_value('birthday_gift_kind');
    if ($kind === 'none' || !function_exists('promotions_enabled') || !promotions_enabled() || !promos_table_ready()) return null;
    if (!promo_works_in(['kind' => $kind], $cc !== '' ? country_get($cc) : null)) return null;
    return ['kind' => $kind, 'value' => $kind === 'percent' ? (int)email_setting_value('birthday_gift_value') : 0, 'days' => (int)email_setting_value('birthday_gift_days')];
}

/* What the welcome series asks about a birthday: the signed link to add one (only when the contact has none and birthday
   notes are on) and whether a gift comes with the note. */
function journey_birthday_ask(array $c): array
{
    $email = (string)($c['email'] ?? '');
    $contact = is_array($c['contact'] ?? null) ? $c['contact'] : journey_contact($email);
    if ($email === '' || !empty($contact['birth_month']) || !marketing_program_approved('birthday', 'v1')) return ['url' => '', 'gift' => false];
    return ['url' => email_signed_url('birthday', $email, 'birthday.php'), 'gift' => journey_birthday_gift(email_contact_country($email)) !== null];
}

/* A personal birthday code: BDAY and eight letters or digits (the cart keeps letters and digits only), for this address
   only and good once, until the end of the reader's own day $gift['days'] after the birthday. '' when none could be made. */
function journey_birthday_code(mysqli $db, string $email, array $gift, DateTimeImmutable $birthday, string $zone): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    try { $lastDay = new DateTimeImmutable($birthday->format('Y-m-d').' 23:59:59', new DateTimeZone($zone)); } catch (Throwable $e) { return ''; }
    $ends = journey_db_time($lastDay->modify('+'.max(1, (int)$gift['days']).' days'));
    $kind = (string)$gift['kind'] === 'freeship' ? 'freeship' : 'percent';
    $value = $kind === 'percent' ? max(1, (int)$gift['value']) : 0;
    $stmt = $db->prepare("INSERT INTO m_promos (code,kind,value,label,min_subtotal,active,starts_at,ends_at,first_order_only,assigned_email,single_use,source)
        VALUES (?,?,?,'',0,1,NOW(),?,0,?,1,'birthday')");
    if (!$stmt) return '';
    for ($try = 0; $try < 5; $try++) {
        $code = 'BDAY';
        for ($i = 0; $i < 8; $i++) $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        $stmt->bind_param('ssiss', $code, $kind, $value, $ends, $email);
        try { $ok = $stmt->execute(); $errno = $ok ? 0 : (int)$stmt->errno; } catch (mysqli_sql_exception $e) { $ok = false; $errno = (int)$e->getCode(); }
        if ($ok) return $code;
        if ($errno !== 1062) return '';
    }
    return '';
}

/* Birthday notes: on each subscriber's birthday (by the Central-time date; a Feb 29 birthday is kept on Feb 28 in other
   years), one note at their morning hour, with the owner's gift as their own code when one is set. The birthday comes from
   the contact record, else from the date saved in the account (guest_registration.dob, when that table exists). One a
   year per person, 500 a run. */
function journey_scan_birthday(mysqli $db, array &$log, ?DateTimeImmutable $today = null): void
{
    if (!marketing_program_approved('birthday', 'v1')) { $log[] = 'birthday: program off'; return; }
    $today = ($today ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('America/Chicago'));
    $month = (int)$today->format('n');
    $day = (int)$today->format('j');
    $year = $today->format('Y');
    $leap = ($month === 2 && $day === 28 && $today->format('L') === '0') ? 1 : 0;
    $candidates = [];
    $stmt = $db->prepare("SELECT email, TRIM(CONCAT(first_name,' ',last_name)) name, country_code FROM m_crm_contacts
        WHERE consent_status='granted' AND suppressed=0 AND sunset_status<>'sunset'
          AND ((birth_month=? AND birth_day=?) OR (?=1 AND birth_month=2 AND birth_day=29)) ORDER BY email LIMIT 2000");
    if ($stmt) {
        $stmt->bind_param('iii', $month, $day, $leap);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            while ($row = $res->fetch_assoc()) $candidates[(string)$row['email']] = ['name' => (string)$row['name'], 'country' => (string)$row['country_code']];
        }
    }
    $has = $db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='guest_registration' AND column_name IN ('email','dob')");
    if ($has && (int)$has->fetch_row()[0] === 2) {
        $pattern = sprintf('%%-%02d-%02d%%', $month, $day);
        $saved = $db->prepare("SELECT LOWER(TRIM(email)) email, CAST(dob AS CHAR) dob FROM guest_registration
            WHERE dob IS NOT NULL AND email LIKE '%@%' AND (CAST(dob AS CHAR) LIKE ? OR (?=1 AND CAST(dob AS CHAR) LIKE '%-02-29%')) LIMIT 2000");
        if ($saved) {
            $saved->bind_param('si', $pattern, $leap);
            if ($saved->execute()) {
                $res = $saved->get_result();
                while ($row = $res->fetch_assoc()) {
                    $email = email_normalize((string)$row['email']);
                    if ($email === '' || isset($candidates[$email]) || !preg_match('/^\d{4}-(\d{2})-(\d{2})/', trim((string)$row['dob']), $m)) continue;
                    if (!(((int)$m[1] === $month && (int)$m[2] === $day) || ($leap && (int)$m[1] === 2 && (int)$m[2] === 29))) continue;
                    $contact = journey_contact($email);
                    if (!$contact || (string)$contact['consent_status'] !== 'granted' || (int)$contact['suppressed'] !== 0 || (string)($contact['sunset_status'] ?? '') === 'sunset' || !empty($contact['birth_month'])) continue;
                    $candidates[$email] = ['name' => trim((string)$contact['first_name'].' '.(string)$contact['last_name']), 'country' => (string)$contact['country_code']];
                }
            }
        }
    }
    $gift = journey_birthday_gift();
    $hour = (int)email_quiet_hours()[2];
    $now = email_now();
    $queued = 0;
    foreach ($candidates as $email => $who) {
        if ($queued >= 500) break;
        if (journey_dedupe_exists('birthday-v1:'.strtolower($email).':'.$year) || !consent_ok($email)) continue;
        $country = $who['country'] !== '' ? strtoupper($who['country']) : email_contact_country($email);
        $zone = email_country_zone($country);
        try { $morning = new DateTimeImmutable($today->format('Y-m-d').sprintf(' %02d:00:00', $hour), new DateTimeZone($zone)); } catch (Throwable $e) { continue; }
        $at = email_next_send_at($country, $morning < $now ? $now : $morning);
        $theirs = $gift ? journey_birthday_gift($country) : null;   /* no percent-off code where they do not run; the note still goes */
        $code = $theirs ? journey_birthday_code($db, $email, $theirs, $today, $zone) : '';
        if ($theirs && $code === '') continue;
        if (queue_birthday($email, $who['name'], $code, $year, ['scheduled_at' => $at, 'country' => $country, 'expires_at' => $at->modify('+1 day')])) { $queued++; continue; }
        if ($code !== '') {
            $drop = $db->prepare("DELETE FROM m_promos WHERE code=? AND source='birthday'");
            if ($drop) { $drop->bind_param('s', $code); $drop->execute(); }
        }
    }
    $log[] = 'birthday: '.$queued.' queued';
}

/* ---------- signed one-click links (keep me on the list, add my birthday) ----------
   A link carries the contact's random token (m_crm_contacts.contact_token) and a signature for its purpose, never the
   email address: k=<token>&s=<hmac of purpose|token>. */

/* The contact's token, made (and the contact record with it) the first time it is needed. '' when it cannot be. */
function email_contact_token(string $email): string
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '') return '';
    $token = trim((string)(journey_contact($email)['contact_token'] ?? ''));
    if (preg_match('/^[a-f0-9]{24}$/', $token)) return $token;
    crm_sync_contact($email);
    for ($try = 0; $try < 3; $try++) {
        $token = bin2hex(random_bytes(12));
        $stmt = $db->prepare('UPDATE m_crm_contacts SET contact_token=? WHERE email=? AND contact_token IS NULL');
        if (!$stmt) return '';
        $stmt->bind_param('ss', $token, $email);
        try { $ok = $stmt->execute(); } catch (Throwable $e) { $ok = false; }
        if ($ok && $stmt->affected_rows === 1) return $token;
        $saved = trim((string)(journey_contact($email)['contact_token'] ?? ''));
        if (preg_match('/^[a-f0-9]{24}$/', $saved)) return $saved;
    }
    return '';
}

function email_signed_sig(string $purpose, string $token): string
{
    $secret = _app_secret();
    return ($secret === '' || $token === '') ? '' : substr(hash_hmac('sha256', $purpose.'|'.$token, $secret), 0, 32);
}

/* The signed link to one of the one-click pages for this address ('' when no token or secret). */
function email_signed_url(string $purpose, string $email, string $page): string
{
    $token = email_contact_token($email);
    $sig = email_signed_sig($purpose, $token);
    $base = app_url();
    if ($token === '' || $sig === '' || $base === '') return '';
    return $base.'/m/'.$page.'?k='.$token.'&s='.$sig;
}

/* The address a signed link belongs to, or '' when the link is incomplete or its signature does not match. */
function email_signed_email(string $purpose, string $token, string $sig): string
{
    $token = strtolower(trim($token));
    if (!preg_match('/^[a-f0-9]{24}$/', $token) || $sig === '') return '';
    $expected = email_signed_sig($purpose, $token);
    if ($expected === '' || !hash_equals($expected, $sig)) return '';
    $db = mailer_db();
    if (!$db) return '';
    $stmt = $db->prepare('SELECT email FROM m_crm_contacts WHERE contact_token=? LIMIT 1');
    if (!$stmt) return '';
    $stmt->bind_param('s', $token);
    if (!$stmt->execute()) return '';
    return (string)($stmt->get_result()->fetch_row()[0] ?? '');
}

/* ---------- the yearly list check (sunset) ---------- */

/* Did this contact let the list check run out (no answer in 14 days)? Then no marketing email goes to them until they
   engage, buy or sign up again. */
function email_contact_sunset(string $email): bool
{
    return (string)(journey_contact($email)['sunset_status'] ?? '') === 'sunset';
}

/* Subscribers who signed up 180 or more days ago, have had at least four marketing emails, and have not opened, clicked
   or bought in 180 days are asked whether they still want marketing email: once, and again a year after they said yes
   (200 a day at most). */
function journey_scan_sunset(mysqli $db, array &$log): void
{
    if (!marketing_program_approved('sunset', 'v1')) { $log[] = 'list check: program off'; return; }
    $anchor = 'sunset:'.date('Y');
    $today = $db->query("SELECT COUNT(*) FROM m_lifecycle_enrollments WHERE program_key='sunset' AND enrolled_at>=CURDATE()");
    $room = 200 - (int)($today ? $today->fetch_row()[0] : 0);
    if ($room <= 0) { $log[] = 'list check: 0 started (200 today already)'; return; }
    $flows = [];
    foreach (email_flows() as $key => $entry) if ((string)$entry['kind'] === 'marketing') $flows[] = "'".$db->real_escape_string((string)$key)."'";
    if (!$flows) { $log[] = 'list check: 0 started'; return; }
    $stmt = $db->prepare("SELECT c.email, c.country_code FROM m_crm_contacts c
        WHERE c.consent_status='granted' AND c.suppressed=0
          AND (c.sunset_status='' OR (c.sunset_status='kept' AND c.sunset_at<NOW()-INTERVAL 365 DAY))
          AND c.consent_updated_at<=NOW()-INTERVAL 180 DAY
          AND (c.last_engaged_at IS NULL OR c.last_engaged_at<=NOW()-INTERVAL 180 DAY)
          AND (c.last_paid_at IS NULL OR c.last_paid_at<=NOW()-INTERVAL 180 DAY)
          AND (SELECT COUNT(*) FROM m_email_queue q WHERE q.to_email=c.email AND q.status='sent' AND q.flow IN (".implode(',', $flows)."))>=4
          AND NOT EXISTS (SELECT 1 FROM m_lifecycle_enrollments e WHERE e.email=c.email AND e.program_key='sunset' AND e.anchor_ref=?)
        ORDER BY c.last_engaged_at, c.consent_updated_at LIMIT ".(int)$room);
    if (!$stmt) { $log[] = 'list check: contacts could not be read'; return; }
    $stmt->bind_param('s', $anchor);
    if (!$stmt->execute()) { $log[] = 'list check: contacts could not be read'; return; }
    $res = $stmt->get_result();
    $started = 0;
    while ($contact = $res->fetch_assoc()) {
        if (journey_enroll((string)$contact['email'], 'sunset', $anchor, 'default', ['country' => (string)$contact['country_code']])) $started++;
    }
    $log[] = 'list check: '.$started.' started';
}

function journey_build_sunset_ask(array $c): ?array
{
    $stay = email_signed_url('stay', (string)$c['email'], 'stay.php');
    $unsubscribe = unsub_url((string)$c['email']);
    if ($stay === '' || $unsubscribe === '') return null;
    return journey_tpl_result(email_tpl_sunset_ask((string)$c['name'], $stay, $unsubscribe));
}

/* Once the question is queued, the contact is waiting for an answer. */
function journey_after_sunset_ask(array $c): void
{
    $db = mailer_db();
    $email = (string)$c['email'];
    if (!$db || $email === '') return;
    $stmt = $db->prepare("UPDATE m_crm_contacts SET sunset_status='asked', sunset_at=NOW() WHERE email=?");
    if (!$stmt) return;
    $stmt->bind_param('s', $email);
    $stmt->execute();
}

/* Day 14: no click, no open and no order since the question went out ends marketing email ('sunset'); any of those, or
   the "keep me" link, keeps them ('kept'). A question that never went out changes nothing. */
function journey_action_sunset_close(array $c): void
{
    $db = mailer_db();
    $email = (string)$c['email'];
    if (!$db || $email === '') return;
    $dedupe = 'journey:'.(int)$c['row']['id'].':sunset_ask';
    $find = $db->prepare("SELECT sent_at FROM m_email_queue WHERE dedupe_key=? AND status='sent' LIMIT 1");
    $sentAt = null;
    if ($find) {
        $find->bind_param('s', $dedupe);
        if ($find->execute() && ($row = $find->get_result()->fetch_row())) $sentAt = (string)$row[0];
    }
    $contact = journey_contact($email);
    $status = (string)($contact['sunset_status'] ?? '');
    if ($sentAt === null) {
        $set = $status === 'asked' ? '' : $status;
    } else {
        $engaged = !empty($contact['last_engaged_at']) && (string)$contact['last_engaged_at'] >= $sentAt;
        $set = ($status === 'asked' && !$engaged && !journey_paid_since($email, $sentAt)) ? 'sunset' : 'kept';
    }
    $stmt = $db->prepare('UPDATE m_crm_contacts SET sunset_status=?, sunset_at=NOW() WHERE email=?');
    if (!$stmt) return;
    $stmt->bind_param('ss', $set, $email);
    $stmt->execute();
}

/* The "keep me on the list" link was opened: the contact stays and counts as engaged. */
function journey_sunset_keep(string $email): bool
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '') return false;
    $stmt = $db->prepare("UPDATE m_crm_contacts SET sunset_status='kept', sunset_at=NOW(), last_engaged_at=NOW() WHERE email=?");
    if (!$stmt) return false;
    $stmt->bind_param('s', $email);
    return $stmt->execute();
}

/* ---------- the monthly journal ---------- */

/* The posts of an issue: published, newer than the last issue (the last 35 days when there has been none), newest
   first, at most three. On a second run the same day the issue keeps the posts it started with. */
function journal_issue_posts(mysqli $db, string $today): array
{
    $last = trim((string)email_setting('journal_last_issue', ''));
    $cols = 'id,slug,title,summary,published_at';
    if ($last === $today) {
        $ids = array_values(array_filter(array_map('intval', (array)email_setting('journal_issue_posts', [])), static fn($id) => $id > 0));
        if (!$ids) return [];
        $res = $db->query("SELECT {$cols} FROM m_content_news WHERE id IN (".implode(',', $ids).") AND status='published' ORDER BY published_at DESC, id DESC LIMIT 3");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }
    $since = preg_match('/^\d{4}-\d{2}-\d{2}$/', $last) ? $last.' 00:00:00' : email_now()->modify('-35 days')->format('Y-m-d H:i:s');
    $stmt = $db->prepare("SELECT {$cols} FROM m_content_news WHERE status='published' AND published_at IS NOT NULL AND published_at<=NOW() AND published_at>?
        ORDER BY published_at DESC, id DESC LIMIT 3");
    if (!$stmt) return [];
    $stmt->bind_param('s', $since);
    if (!$stmt->execute()) return [];
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* The Upward Journal goes out on the first Tuesday of each month (Central time) when there are new posts since the
   last issue: to every subscriber, at 10:00 in their own time, dropped if it cannot go within three days. At most 2,000
   are queued a run; the rest follow on the next runs of the same day (the dedupe key journal:<year-month>:<email> sends
   each person one issue a month). $today is for tests. */
function journey_scan_journal(mysqli $db, array &$log, ?DateTimeImmutable $today = null): void
{
    if (!marketing_program_approved('journal', 'v1')) { $log[] = 'journal: program off'; return; }
    $day = ($today ?? new DateTimeImmutable('now', new DateTimeZone('America/Chicago')))->setTimezone(new DateTimeZone('America/Chicago'));
    if ((int)$day->format('N') !== 2 || (int)$day->format('j') > 7) { $log[] = 'journal: not an issue day'; return; }
    $date = $day->format('Y-m-d');
    $posts = journal_issue_posts($db, $date);
    if (!$posts) { $log[] = 'journal: no new posts'; return; }
    if ((string)email_setting('journal_last_issue', '') !== $date && function_exists('setting_save')) {
        try {
            setting_save($db, 'email.journal_last_issue', $date, 'scheduler', 'journal issue');
            setting_save($db, 'email.journal_issue_posts', array_map(static fn($p) => (int)$p['id'], $posts), 'scheduler', 'journal issue');
        } catch (Throwable $e) {
            $log[] = 'journal: the issue date could not be saved';
            return;
        }
    }
    $month = $day->format('Y-m');
    $prefix = 'journal:'.$month.':';
    $stmt = $db->prepare("SELECT c.email, c.first_name, c.country_code FROM m_crm_contacts c
        WHERE c.consent_status='granted' AND c.suppressed=0 AND c.sunset_status<>'sunset'
          AND NOT EXISTS (SELECT 1 FROM m_email_queue q WHERE q.dedupe_key=CONCAT(?, c.email))
        ORDER BY c.email LIMIT 2500");
    if (!$stmt) { $log[] = 'journal: subscribers could not be read'; return; }
    $stmt->bind_param('s', $prefix);
    if (!$stmt->execute()) { $log[] = 'journal: subscribers could not be read'; return; }
    $res = $stmt->get_result();
    $now = email_now();
    $queued = 0;
    while (($contact = $res->fetch_assoc()) && $queued < 2000) {
        $email = (string)$contact['email'];
        $cc = strtoupper((string)$contact['country_code']);
        $tpl = email_tpl_journal($posts, (string)$contact['first_name'], $day);
        if (!$tpl) break;
        try { $zone = new DateTimeZone(email_country_zone($cc)); } catch (Throwable $e) { $zone = new DateTimeZone('America/Chicago'); }
        $at = (new DateTimeImmutable($date.' 10:00:00', $zone));
        if ($at < $now) $at = email_next_send_at($cc, $now);
        if (mail_enqueue($email, email_first_name((string)$contact['first_name']), 'journal', $tpl[0], $tpl[1], $prefix.$email, 0,
            ['scheduled_at' => $at, 'expires_at' => $at->modify('+3 days'), 'country' => $cc, 'priority' => (int)(email_flow('journal')['priority'] ?? 7)])) $queued++;
    }
    $log[] = 'journal: '.$queued.' queued for '.$day->format('F Y');
}

/* The welcome series is for people who have not bought: it ends for anyone with a paid order at any time, also one
   paid before they joined it (the old welcome emails 2 and 3 went to checkout sign-ups and past buyers too, and those
   rows moved into this series in migration 091). */
function journey_exit_welcome_buyer(array $row): string
{
    return email_has_paid_order((string)($row['email'] ?? '')) ? 'purchased' : '';
}

/* The old welcome emails 2 and 3 still waiting give way to the new series (the same three steps migration 091 ran, for
   rows queued by a deploy that ran the old code after the migration). Returns how many waiting rows were replaced. */
function journeys_supersede_legacy_welcome(mysqli $db): int
{
    $db->query("INSERT IGNORE INTO m_lifecycle_enrollments
            (email,program_key,program_version,anchor_ref,branch,current_step,status,enrolled_at,next_action_at)
        SELECT to_email,'brand_welcome','v1','','generic','welcome','active',MIN(created_at),GREATEST(NOW(),MIN(created_at)+INTERVAL 2 DAY)
        FROM m_email_queue
        WHERE flow IN ('welcome2','welcome3') AND status='queued'
        GROUP BY to_email");
    $db->query("UPDATE m_email_queue SET status='superseded', error='replaced by the new welcome series'
        WHERE flow IN ('welcome2','welcome3') AND status='queued'");
    $replaced = max(0, (int)$db->affected_rows);
    $db->query("UPDATE m_lifecycle_enrollments SET status='completed', exit_reason='replaced'
        WHERE program_key='brand_welcome' AND anchor_ref<>'' AND status='active'");
    return $replaced;
}

/* ---------- first purchase to habit ---------- */

/* Paid orders that reached their customer in the last 3 days (email_order_delivered_at(): the first delivered step,
   else five days after shipping) start the post-purchase series for a subscriber, from the moment it arrived. The
   steps decide for themselves what applies to the order (journey_pp_order()), so a series whose program is off still
   runs to its end, each step skipped as "program off". */
function journey_scan_post_purchase(mysqli $db, array &$log): void
{
    $refs = [];
    $res = $db->query("SELECT DISTINCT order_ref FROM m_fulfillment_actions WHERE to_stage='delivered' AND created_at>=NOW()-INTERVAL 3 DAY LIMIT 1000");
    while ($res && ($r = $res->fetch_row())) $refs[strtoupper(trim((string)$r[0]))] = true;
    $res = $db->query("SELECT ref FROM m_orders WHERE shipped_at BETWEEN NOW()-INTERVAL 8 DAY AND NOW()-INTERVAL 5 DAY
        AND payment_status IN ('captured','partially_refunded') AND amount_captured>0 LIMIT 1000");
    while ($res && ($r = $res->fetch_row())) $refs[strtoupper(trim((string)$r[0]))] = true;
    unset($refs['']);
    $now = email_now();
    $started = 0;
    foreach (array_keys($refs) as $ref) {
        $order = email_order_row((string)$ref);
        if (!journey_order_paid($order)) continue;
        $delivered = email_order_delivered_at($order);
        if (!$delivered || $delivered > $now || $delivered < $now->modify('-3 days')) continue;
        $email = (string)$order['email'];
        if (!consent_ok($email) || journey_enrolled($email, 'post_purchase', (string)$ref)) continue;
        $context = ['ref' => (string)$ref, 'country' => strtoupper(trim((string)($order['country_code'] ?? ''))), 'name' => (string)($order['name'] ?? ''),
            'delivered_at' => journey_db_time($delivered)];
        if (journey_enroll($email, 'post_purchase', (string)$ref, 'default', $context, $delivered)) $started++;
    }
    $log[] = 'first purchase to habit: '.$started.' started';
}

/* What the post-purchase steps read about their order, at the moment they run: the order, its lines, the bottles
   taken daily that this address is buying for the first time (dearest first), the short-program bottles, and when it
   arrived. null when the order is gone. */
function journey_pp_order(array $c): ?array
{
    $db = mailer_db();
    $ref = strtoupper(trim((string)(($c['context']['ref'] ?? '') ?: ($c['row']['anchor_ref'] ?? ''))));
    $order = ($db && $ref !== '') ? email_order_row($ref) : null;
    if (!$order) return null;
    $lines = journey_order_lines($db, (int)$order['id']);
    $first = email_first_time_products($order);
    $daily = [];
    $programs = [];
    foreach ($lines as $line) {
        if ($line['program']) $programs[] = $line;
        elseif (in_array((int)$line['pid'], $first, true)) $daily[] = $line;
    }
    $delivered = email_moment((string)($c['context']['delivered_at'] ?? '')) ?? email_moment((string)($c['row']['enrolled_at'] ?? ''));
    return ['ref' => $ref, 'order' => $order, 'lines' => $lines, 'first_daily' => $daily, 'programs' => $programs, 'delivered' => $delivered];
}

/* Week one and the first month are about a bottle taken daily that is new to this person. */
function journey_cond_pp_week1(array $c): bool
{
    return !empty(journey_pp_order($c)['first_daily']);
}

function journey_cond_pp_month1(array $c): bool
{
    return !empty(journey_pp_order($c)['first_daily']);
}

/* The end of a short program and the next window are about an order that holds a short-program bottle. */
function journey_cond_pp_detox_done(array $c): bool
{
    return !empty(journey_pp_order($c)['programs']);
}

function journey_cond_detox_next_window(array $c): bool
{
    return !empty(journey_pp_order($c)['programs']);
}

function journey_build_pp_week1(array $c): ?array
{
    $o = journey_pp_order($c);
    if (!$o) return null;
    return journey_tpl_result(email_tpl_pp_week1((string)$c['name'], (string)$c['country'], $o['first_daily']), 'order:'.$o['ref']);
}

function journey_build_pp_detox_done(array $c): ?array
{
    $o = journey_pp_order($c);
    if (!$o || !$o['programs']) return null;
    return journey_tpl_result(email_tpl_pp_detox_done((string)$c['name'], (string)$c['country'], $o['programs'][0], $o['delivered'], (string)$c['zone']), 'order:'.$o['ref']);
}

function journey_build_pp_month1(array $c): ?array
{
    $o = journey_pp_order($c);
    if (!$o || !$o['first_daily']) return null;
    $now = email_now();
    return journey_tpl_result(email_tpl_pp_month1((string)$c['name'], (string)$c['country'], $o['first_daily'][0], $o['delivered'], (string)$c['zone'],
        $c['due'] > $now ? $c['due'] : $now), 'order:'.$o['ref']);
}

function journey_build_detox_next_window(array $c): ?array
{
    $o = journey_pp_order($c);
    if (!$o || !$o['programs']) return null;
    $line = $o['programs'][0];
    return journey_tpl_result(email_tpl_detox_next_window((string)$c['name'], (string)$c['country'], $line), 'order:'.$o['ref'], 'reorder:'.(int)$line['pid'].':'.$o['ref']);
}

/* ---------- reorder reminders ---------- */

/* For each line of a one-time paid order of the last 120 days that is taken daily (a short-program bottle, by
   product_program(), and a pack or bundle, by product_is_pack(), are not a supply to top up), the supply runs from
   when the order arrived (else five days after it was paid) for the label's servings times the quantity. The first
   reminder is due email.reorder_lead_days before it runs out and the second email.reorder_late_days after, each at
   the morning hour of its date in the reader's zone. A line starts the series when its first reminder falls between
   14 days ago and tomorrow, for a subscriber with no newer order of that product, no active Smartship sending it and
   no older reminder already sent for that order (the replenishment-v1:REF emails of the lifecycle scan). 200 lines a
   run at most. */
function journey_scan_replenishment(mysqli $db, array &$log): void
{
    $lead = (int)email_setting_value('reorder_lead_days');
    $late = (int)email_setting_value('reorder_late_days');
    $now = email_now();
    $res = $db->query("SELECT o.* FROM m_orders o JOIN m_crm_contacts c ON c.email=LOWER(o.email)
        WHERE o.payment_status IN ('captured','partially_refunded') AND o.amount_captured>0 AND o.is_subscription=0
          AND COALESCE(o.paid_at,o.created_at)>=NOW()-INTERVAL 120 DAY AND o.status NOT IN ('cancelled','released','expired','refunded')
          AND c.consent_status='granted' AND c.suppressed=0
        ORDER BY COALESCE(o.paid_at,o.created_at) DESC, o.id DESC LIMIT 5000");
    if (!$res) { $log[] = 'reorder reminders: orders could not be read'; return; }
    $old = $db->prepare("SELECT 1 FROM m_email_queue WHERE dedupe_key=? AND status='sent' LIMIT 1");
    $started = 0;
    while (($order = $res->fetch_assoc()) && $started < 200) {
        $ref = strtoupper(trim((string)$order['ref']));
        $email = email_normalize((string)$order['email']);
        if ($ref === '' || $email === '' || !consent_ok($email)) continue;
        if ($old) {
            $legacy = 'replenishment-v1:'.$ref;
            $old->bind_param('s', $legacy);
            if ($old->execute() && $old->get_result()->fetch_row()) continue;
        }
        $paid = email_moment((string)(($order['paid_at'] ?? '') ?: ($order['created_at'] ?? '')));
        if (!$paid) continue;
        $start = email_order_delivered_at($order) ?? $paid->modify('+5 days');
        $country = strtoupper(trim((string)($order['country_code'] ?? '')));
        try { $zone = new DateTimeZone(email_country_zone(journey_country(['email' => $email, 'context' => ['country' => $country]]))); }
        catch (Throwable $e) { $zone = new DateTimeZone('America/Chicago'); }
        foreach (journey_order_lines($db, (int)$order['id']) as $line) {
            if ($line['program']) continue;
            /* a pack or bundle is not a supply to top up (an enrollment pack can only be bought once) */
            if (function_exists('product_is_pack') && product_is_pack((array)$line['row'])) continue;
            $pid = (int)$line['pid'];
            $anchor = $ref.':'.$pid;
            $days = email_supply_days((array)$line['row'], (int)$line['qty']);
            $end = $start->modify('+'.$days.' days');
            $first = $end->modify('-'.$lead.' days');
            if ($first < $now->modify('-14 days') || $first > $now->modify('+1 day')) continue;
            if (journey_enrolled($email, 'replenishment', $anchor) || email_reordered_since($email, $pid, $ref) || email_smartship_has($email, $pid)) continue;
            $context = ['ref' => $ref, 'pid' => $pid, 'qty' => (int)$line['qty'], 'name' => (string)($order['name'] ?? ''), 'country' => $country,
                'paid_at' => journey_db_time($paid), 'supply_end' => journey_db_time($end), 'days' => $days,
                'r1' => $first->setTimezone($zone)->format('Y-m-d'), 'r2' => $end->modify('+'.$late.' days')->setTimezone($zone)->format('Y-m-d')];
            if (journey_enroll($email, 'replenishment', $anchor, 'default', $context)) $started++;
        }
    }
    $log[] = 'reorder reminders: '.$started.' started';
}

/* The order line a reorder step is about (journey_order_lines() entry), or null when the order or the line is gone. */
function journey_reorder_line(array $c): ?array
{
    $db = mailer_db();
    $ref = strtoupper(trim((string)($c['context']['ref'] ?? '')));
    $pid = (int)($c['context']['pid'] ?? 0);
    $order = ($db && $ref !== '' && $pid > 0) ? email_order_row($ref) : null;
    if (!$order) return null;
    foreach (journey_order_lines($db, (int)$order['id']) as $line) if ((int)$line['pid'] === $pid && !(function_exists('product_is_pack') && product_is_pack((array)$line['row'])) && !$line['program']) return $line;
    return null;
}

/* Every reorder email is held at send when the order was refunded or cancelled, the product was ordered again, an
   active Smartship sends it, or it is off sale. */
function journey_reorder_checks(array $c): array
{
    $pid = (int)($c['context']['pid'] ?? 0);
    $ref = strtoupper(trim((string)($c['context']['ref'] ?? '')));
    return ['order:'.$ref, 'reorder:'.$pid.':'.$ref, 'smartship:'.$pid, 'stock:'.$pid];
}

function journey_build_replenishment(array $c): ?array
{
    $line = journey_reorder_line($c);
    if (!$line) return null;
    $now = email_now();
    return journey_tpl_result(email_tpl_replenishment((string)$c['name'], (string)$c['country'], $line, email_moment((string)($c['context']['paid_at'] ?? '')),
        email_moment((string)($c['context']['supply_end'] ?? '')), (string)$c['zone'], $c['due'] > $now ? $c['due'] : $now), ...journey_reorder_checks($c));
}

function journey_build_replenishment2(array $c): ?array
{
    $line = journey_reorder_line($c);
    if (!$line) return null;
    return journey_tpl_result(email_tpl_replenishment2((string)$c['name'], (string)$c['country'], $line), ...journey_reorder_checks($c));
}

/* ---------- thank-you notes ---------- */

/* Subscribers whose second or third paid order (the contact's paid_order_count) came in the last 14 days get a thank-you
   note two days after it, at their morning hour; subscribers whose first paid order was 365 days ago (by the Central-time
   date) get one that day. Each note goes once per person (the anchor is second, third or year1). No reward is offered. */
function journey_scan_milestone(mysqli $db, array &$log): void
{
    if (function_exists('crm_refresh_purchase_summaries')) crm_refresh_purchase_summaries();
    $started = 0;
    $res = $db->query("SELECT c.email, c.last_order_ref, c.last_paid_at, c.paid_order_count, c.country_code FROM m_crm_contacts c
        WHERE c.paid_order_count IN (2,3) AND c.last_paid_at>=NOW()-INTERVAL 14 DAY AND c.last_order_ref<>''
          AND c.consent_status='granted' AND c.suppressed=0
          AND NOT EXISTS (SELECT 1 FROM m_lifecycle_enrollments e WHERE e.email=c.email AND e.program_key='milestone'
            AND e.anchor_ref=IF(c.paid_order_count=2,'second','third'))
        ORDER BY c.last_paid_at LIMIT 500");
    while ($res && ($contact = $res->fetch_assoc())) {
        $email = (string)$contact['email'];
        $paid = email_moment((string)$contact['last_paid_at']);
        if (!$paid || !consent_ok($email)) continue;
        $which = (int)$contact['paid_order_count'] === 2 ? 'second' : 'third';
        $country = strtoupper(trim((string)$contact['country_code']));
        try { $zone = new DateTimeZone(email_country_zone(journey_country(['email' => $email, 'context' => ['country' => $country]]))); }
        catch (Throwable $e) { $zone = new DateTimeZone('America/Chicago'); }
        $context = ['ref' => strtoupper((string)$contact['last_order_ref']), 'country' => $country, 'on' => $paid->setTimezone($zone)->modify('+2 days')->format('Y-m-d')];
        if (journey_enroll($email, 'milestone', $which, $which, $context, $paid)) $started++;
    }
    $chicago = new DateTimeZone('America/Chicago');
    $today = (new DateTimeImmutable('now', $chicago))->setTime(0, 0);
    $day = $today->modify('-365 days');
    $from = journey_db_time($day);
    $to = journey_db_time($day->modify('+1 day'));
    $stmt = $db->prepare("SELECT c.email, c.first_paid_at, c.paid_order_count, c.country_code FROM m_crm_contacts c
        WHERE c.paid_order_count>0 AND c.first_paid_at>=? AND c.first_paid_at<? AND c.consent_status='granted' AND c.suppressed=0
          AND NOT EXISTS (SELECT 1 FROM m_lifecycle_enrollments e WHERE e.email=c.email AND e.program_key='milestone' AND e.anchor_ref='year1')
        LIMIT 500");
    if ($stmt) {
        $stmt->bind_param('ss', $from, $to);
        $rows = $stmt->execute() ? $stmt->get_result() : null;
        while ($rows && ($contact = $rows->fetch_assoc())) {
            $email = (string)$contact['email'];
            if (!consent_ok($email)) continue;
            $context = ['country' => strtoupper(trim((string)$contact['country_code'])), 'first_paid_at' => (string)$contact['first_paid_at'], 'on' => $today->format('Y-m-d')];
            if (journey_enroll($email, 'milestone', 'year1', 'year1', $context)) $started++;
        }
    }
    $log[] = 'thank-you notes: '.$started.' started';
}

function journey_build_milestone_second(array $c): ?array
{
    return journey_tpl_result(email_tpl_milestone_second((string)$c['name'], (string)$c['country']), 'order:'.(string)($c['context']['ref'] ?? ''));
}

function journey_build_milestone_third(array $c): ?array
{
    return journey_tpl_result(email_tpl_milestone_third((string)$c['name']), 'order:'.(string)($c['context']['ref'] ?? ''));
}

function journey_build_milestone_year(array $c): ?array
{
    $orders = (int)($c['contact']['paid_order_count'] ?? 0);
    return journey_tpl_result(email_tpl_milestone_year((string)$c['name'], email_moment((string)($c['context']['first_paid_at'] ?? '')), $orders, (string)$c['zone']));
}

/* ---------- challenges ---------- */

/* A challenge enrollment joined to its template (title, duration_days), or null. */
function journey_challenge_enrollment(mysqli $db, int $id): ?array
{
    $res = $db->query('SELECT e.*, t.title, t.duration_days FROM m_challenge_enrollments e JOIN m_challenge_templates t ON t.id=e.template_id WHERE e.id='.$id.' LIMIT 1');
    return $res ? ($res->fetch_assoc() ?: null) : null;
}

/* Queues one challenge email for an enrollment: 'enrolled' (at once), 'checkin' (with its week) or 'finished', the two
   last at the morning send hour in the reader's zone. Each goes once (dedupe challenge:<id>:enrolled,
   challenge:<id>:checkin:<week>, challenge:<id>:finished). The person asked for these by joining: they go only while
   CHALLENGES_ENABLED is on and never to an address that unsubscribed. Returns true when it was queued. */
function queue_challenge_email(int $enrollmentId, string $which, int $week = 0): bool
{
    $db = mailer_db();
    if (!$db || $enrollmentId <= 0 || !in_array($which, ['enrolled', 'checkin', 'finished'], true) || !ops_flag('CHALLENGES_ENABLED')) return false;
    $e = journey_challenge_enrollment($db, $enrollmentId);
    $email = email_normalize((string)($e['email'] ?? ''));
    if (!$e || $email === '') return false;
    $contact = journey_contact($email);
    $display = trim((string)$e['display_name']);
    $name = trim((string)($contact['first_name'] ?? '')) !== '' ? (string)$contact['first_name'] : ($display !== 'Upward member' ? $display : '');
    $tpl = match ($which) {
        'enrolled' => email_tpl_challenge_enrolled($name, $e),
        'checkin' => email_tpl_challenge_checkin($name, $e, $week),
        default => email_tpl_challenge_finished($name, $e),
    };
    if (!$tpl) return false;
    $country = email_contact_country($email);
    $opts = ['country' => $country, 'priority' => 3, 'step_key' => $which];
    if ($which !== 'enrolled') {
        try { $zone = new DateTimeZone(email_country_zone($country)); } catch (Throwable $ex) { $zone = new DateTimeZone('America/Chicago'); }
        $now = email_now();
        $morning = $now->setTimezone($zone)->setTime((int)(email_quiet_hours()[2] ?? 9), 0)->setTimezone(email_db_zone());
        $opts['scheduled_at'] = email_next_send_at($country, $morning > $now ? $morning : $now);
    }
    $dedupe = 'challenge:'.$enrollmentId.':'.$which.($which === 'checkin' ? ':'.$week : '');
    return (bool)mail_enqueue($email, $name, 'challenge_'.$which, (string)$tpl[0], (string)$tpl[1], $dedupe, 0, $opts);
}

/* The weekly check-in on each seventh day of an active challenge (in the enrollment's own time zone), until the day
   before its last; the finish note on the day after its last day, or the day it is marked completed. */
function journey_scan_challenge(mysqli $db, array &$log): void
{
    if (!ops_flag('CHALLENGES_ENABLED')) { $log[] = 'challenge emails: CHALLENGES_ENABLED is off'; return; }
    $res = $db->query("SELECT e.id, e.status, e.start_date, e.timezone, e.completed_at, t.duration_days FROM m_challenge_enrollments e
        JOIN m_challenge_templates t ON t.id=e.template_id
        WHERE (e.status='active' AND e.start_date>=CURDATE()-INTERVAL 400 DAY) OR (e.status='completed' AND e.completed_at>=NOW()-INTERVAL 2 DAY)
        ORDER BY e.id LIMIT 5000");
    if (!$res) { $log[] = 'challenge emails: enrollments could not be read'; return; }
    $checkins = 0; $finished = 0;
    while ($e = $res->fetch_assoc()) {
        try { $zone = new DateTimeZone((string)$e['timezone']); } catch (Throwable $ex) { $zone = new DateTimeZone('America/Chicago'); }
        $today = (new DateTimeImmutable('now', $zone))->setTime(0, 0);
        try { $start = new DateTimeImmutable((string)$e['start_date'].' 00:00:00', $zone); } catch (Throwable $ex) { continue; }
        $day = (int)$start->diff($today)->format('%r%a');
        $duration = (int)$e['duration_days'];
        $id = (int)$e['id'];
        if ((string)$e['status'] === 'completed') {
            $done = email_moment((string)$e['completed_at']);
            if ($done && $done->setTimezone($zone)->format('Y-m-d') === $today->format('Y-m-d') && queue_challenge_email($id, 'finished')) $finished++;
            continue;
        }
        if ($duration > 0 && $day === $duration) {
            if (queue_challenge_email($id, 'finished')) $finished++;
        } elseif ($day >= 7 && $day % 7 === 0 && $day < $duration - 1) {
            if (queue_challenge_email($id, 'checkin', intdiv($day, 7))) $checkins++;
        }
    }
    $log[] = 'challenge emails: '.$checkins.' check-ins, '.$finished.' finished';
}

/* ---------- people who asked about the Brand Partner program ---------- */

/* May the applicant emails go to this address? Its latest question with the box ticked is still open ('new') and was
   asked from a country that still runs the program. The gate of partner_applicant1 and partner_applicant2, checked
   when each is queued and again when it is sent. */
function email_gate_partner_applicant(string $email, string $flow = ''): bool
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '') return false;
    $stmt = $db->prepare('SELECT status, country_code FROM m_partner_interest WHERE email=? AND consent=1 ORDER BY id DESC LIMIT 1');
    if (!$stmt) return false;
    $stmt->bind_param('s', $email);
    if (!$stmt->execute()) return false;
    $row = $stmt->get_result()->fetch_assoc();
    return $row && (string)$row['status'] === 'new' && function_exists('country_mlm') && country_mlm((string)$row['country_code']);
}

/* Marks this address's open questions 'joined' (a Brand Partner record with the address appeared). */
function journey_partner_interest_joined(string $email): void
{
    $db = mailer_db();
    $email = email_normalize($email);
    if (!$db || $email === '') return;
    $stmt = $db->prepare("UPDATE m_partner_interest SET status='joined' WHERE email=? AND status='new'");
    if (!$stmt) return;
    $stmt->bind_param('s', $email);
    $stmt->execute();
}

/* The exit check of the applicant series: it ends ('joined') once the person is a Brand Partner. */
function journey_exit_partner_applicant(array $row): string
{
    $email = (string)($row['email'] ?? '');
    if (!email_is_partner($email)) return '';
    journey_partner_interest_joined($email);
    return 'joined';
}

/* Open questions whose address became a Brand Partner are marked 'joined' (the series itself ends at its next step). */
function journey_scan_partner_applicant(mysqli $db, array &$log): void
{
    $res = $db->query("SELECT DISTINCT email FROM m_partner_interest WHERE status='new' ORDER BY email LIMIT 1000");
    $joined = 0;
    while ($res && ($row = $res->fetch_row())) {
        if (!email_is_partner((string)$row[0])) continue;
        journey_partner_interest_joined((string)$row[0]);
        $joined++;
    }
    $log[] = 'Brand Partner questions: '.$joined.' joined';
}

/* The country the question was asked from (the series context), else the reader's. */
function journey_applicant_country(array $c): string
{
    $cc = strtoupper(trim((string)($c['context']['country'] ?? '')));
    return preg_match('/^[A-Z]{2}$/', $cc) ? $cc : (string)$c['country'];
}

function journey_build_partner_applicant1(array $c): ?array
{
    return journey_tpl_result(email_tpl_partner_applicant1((string)$c['name'], journey_applicant_country($c)), 'interest:'.(string)$c['email']);
}

function journey_build_partner_applicant2(array $c): ?array
{
    return journey_tpl_result(email_tpl_partner_applicant2((string)$c['name']), 'interest:'.(string)$c['email']);
}

/* ---------- a new Brand Partner's first month ---------- */

/* Brand Partners created after email.partner_onboarding_from (the moment migration 092 ran, so the partners who joined
   before never get these) and in the last 7 days, active, with a valid address, whose own country runs the program,
   start the onboarding series from the moment they joined: days 1, 2, 7, 14 and 30. The series needs no opt-in (a
   company message to its own partners, the partner_notice rule) and every email is held at send when the partner's
   country stops running the program. */
function journey_scan_partner_onboarding(mysqli $db, array &$log): void
{
    $from = (string)email_setting_value('partner_onboarding_from');
    if (!email_moment($from) || trim($from) === '') { $log[] = 'partner onboarding: no start date (migration 092)'; return; }
    $from = journey_db_time(email_moment($from));
    $stmt = $db->prepare("SELECT legacy_distributor_id, canonical_email, display_name, created_at FROM m_people
        WHERE account_kind='distributor' AND status='active' AND created_at>=? AND created_at>=NOW()-INTERVAL 7 DAY
          AND canonical_email LIKE '%@%' AND COALESCE(legacy_distributor_id,'')<>''
        ORDER BY created_at, id LIMIT 500");
    if (!$stmt) { $log[] = 'partner onboarding: partners could not be read'; return; }
    $stmt->bind_param('s', $from);
    $res = $stmt->execute() ? $stmt->get_result() : null;
    $started = 0;
    while ($res && ($person = $res->fetch_assoc())) {
        $member = (string)$person['legacy_distributor_id'];
        $email = email_normalize((string)$person['canonical_email']);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !country_member_in_program($member)) continue;
        if (journey_enrolled($email, 'partner_onboarding', $member)) continue;
        $context = ['name' => (string)$person['display_name'], 'country' => country_for_member($member), 'member' => $member];
        if (journey_enroll($email, 'partner_onboarding', $member, '', $context, email_moment((string)$person['created_at']))) $started++;
    }
    $log[] = 'partner onboarding: '.$started.' started';
}

/* The onboarding series ends when the partner is no longer active or their country stops running the program. */
function journey_exit_partner_onboarding(array $row): string
{
    $member = (string)($row['anchor_ref'] ?? '');
    if ($member === '' || !country_member_in_program($member)) return 'not in a program country';
    $db = mailer_db();
    $stmt = $db ? $db->prepare("SELECT status FROM m_people WHERE legacy_distributor_id=? AND account_kind='distributor' LIMIT 1") : null;
    if (!$stmt) return '';
    $stmt->bind_param('s', $member);
    $status = $stmt->execute() ? (string)($stmt->get_result()->fetch_row()[0] ?? '') : 'active';
    return $status === 'active' ? '' : 'partner '.($status !== '' ? $status : 'gone');
}

function journey_partner_check(array $c): string
{
    return 'partner:'.(string)($c['row']['anchor_ref'] ?? '');
}

function journey_build_po_day1(array $c): ?array { return journey_tpl_result(email_tpl_po_day1((string)$c['name']), journey_partner_check($c)); }
function journey_build_po_day2(array $c): ?array { return journey_tpl_result(email_tpl_po_day2((string)$c['name']), journey_partner_check($c)); }
function journey_build_po_day7(array $c): ?array { return journey_tpl_result(email_tpl_po_day7((string)$c['name']), journey_partner_check($c)); }
function journey_build_po_day14(array $c): ?array { return journey_tpl_result(email_tpl_po_day14((string)$c['name']), journey_partner_check($c)); }
function journey_build_po_day30(array $c): ?array { return journey_tpl_result(email_tpl_po_day30((string)$c['name']), journey_partner_check($c)); }

/* ---------- the partner birthday note ---------- */

/* Brand Partners whose birthday (m_member_profiles.date_of_birth) is today by the Central-time date (Feb 29 birthdays on
   Feb 28 in a common year), active, in a country that runs the program, never to an address that unsubscribed, get a
   short note at their morning hour. It shares the customer birthday note's key (birthday-v1:<email>:<year>) and runs
   after it, so a partner who is also a subscriber gets one note a year. Only while PARTNER_EMAIL_ENABLED is on. */
function journey_scan_partner_birthday(mysqli $db, array &$log, ?DateTimeImmutable $today = null): void
{
    if (!ops_flag('PARTNER_EMAIL_ENABLED')) { $log[] = 'partner birthday: PARTNER_EMAIL_ENABLED is off'; return; }
    if (!marketing_program_approved('partner_birthday', 'v1')) { $log[] = 'partner birthday: program off'; return; }
    $today = ($today ?? new DateTimeImmutable('now'))->setTimezone(new DateTimeZone('America/Chicago'));
    $month = (int)$today->format('n');
    $day = (int)$today->format('j');
    $year = $today->format('Y');
    $leap = ($month === 2 && $day === 28 && $today->format('L') === '0') ? 1 : 0;
    $stmt = $db->prepare("SELECT mp.member_id, p.canonical_email, p.display_name FROM m_member_profiles mp
        JOIN m_people p ON p.legacy_distributor_id=mp.member_id AND p.account_kind='distributor' AND p.status='active'
        WHERE mp.date_of_birth IS NOT NULL AND ((MONTH(mp.date_of_birth)=? AND DAY(mp.date_of_birth)=?) OR (?=1 AND MONTH(mp.date_of_birth)=2 AND DAY(mp.date_of_birth)=29))
        ORDER BY mp.member_id LIMIT 2000");
    if (!$stmt) { $log[] = 'partner birthday: profiles could not be read'; return; }
    $stmt->bind_param('iii', $month, $day, $leap);
    $res = $stmt->execute() ? $stmt->get_result() : null;
    $hour = (int)email_quiet_hours()[2];
    $now = email_now();
    $queued = 0;
    while ($res && ($row = $res->fetch_assoc()) && $queued < 500) {
        $member = (string)$row['member_id'];
        $email = email_normalize((string)$row['canonical_email']);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || is_suppressed($email) || !country_member_in_program($member)) continue;
        $dedupe = 'birthday-v1:'.strtolower($email).':'.$year;
        if (journey_dedupe_exists($dedupe)) continue;
        $country = country_for_member($member);
        $zone = email_country_zone($country);
        try { $morning = new DateTimeImmutable($today->format('Y-m-d').sprintf(' %02d:00:00', $hour), new DateTimeZone($zone)); } catch (Throwable $e) { continue; }
        $at = email_next_send_at($country, $morning < $now ? $now : $morning);
        $contact = journey_contact($email);
        $name = trim((string)($contact['first_name'] ?? '')) !== '' ? (string)$contact['first_name'] : (string)$row['display_name'];
        [$subject, $html] = email_tpl_partner_birthday($name);
        if (mail_enqueue($email, $name, 'partner_birthday', $subject, $html, $dedupe, 0,
            ['scheduled_at' => $at, 'country' => $country, 'expires_at' => $at->modify('+1 day'), 'check_ref' => 'partner:'.$member])) $queued++;
    }
    $log[] = 'partner birthday: '.$queued.' queued';
}

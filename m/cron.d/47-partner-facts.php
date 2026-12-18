<?php
/* PARTNER FACTS: works out again, for the Reward Plan's weekly close, who joined when, who has bought a pack (in the old
   system or on this site) and each customer's first order (m/inc/partner_facts.php). Every run, all at once or not at all;
   it writes only what changed. Nothing reads these tables yet, so it changes nobody's pay. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/partner_facts.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Partner facts: database unavailable'; return; }
    if (!partner_facts_ready($db)) { $log[] = 'Partner facts: waiting for migration 20261217_100'; return; }
    $db->begin_transaction();
    try {
        $s = partner_facts_refresh($db);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollback();
        $log[] = 'Partner facts: not updated ('.$e->getMessage().')';
        return;
    }
    $log[] = sprintf('Partner facts: %d partners (%d old, %d new); bought a pack %d (old record %d, old mark only %d, this site %d), never %d; %d customers (%d ids); %d rows changed, %d removed%s',
        $s['partners'], $s['old'], $s['new'], $s['bought'], $s['old_pack'], $s['old_mark'], $s['new_pack'], $s['never'], $s['customers'], $s['customer_ids'], $s['written'], $s['removed'],
        ($s['old_pack_records'] === 'missing' ? '; the old pack records are not in this database, so old buyers show as old mark only' : '')
        .($s['old_reset'] ? '; '.$s['old_reset'].' old pack record(s) on accounts the old office reset, not counted' : '')
        .($s['old_date_unknown'] ? '; '.$s['old_date_unknown'].' old sign-up date(s) unreadable' : ''));
};

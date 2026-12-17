<?php
/* PROGRAM PACKS: puts the packs sold only where the Brand Partner program runs (Starter and Personal, migration 098) on sale,
   once each. It is a job and not a deploy step because a deploy prepares the database while the code before it is still
   serving, and code from before the Reward Plan would sell these packs in every country. Idempotent: a pack is published
   once and then left to the admin. */
require_once __DIR__.'/../inc/lib.php';
require_once __DIR__.'/../inc/packs.php';

return static function (array &$log): void {
    $db = db();
    if (!$db) { $log[] = 'Program packs: database unavailable'; return; }
    [$published, $waiting] = packs_publish_once($db, static fn(array $row): bool => pack_rule($row)['where'] === 'program');
    $log[] = 'Program packs: '.$published.' put on sale'.($waiting ? '; waiting: '.implode('; ', $waiting) : '');
};

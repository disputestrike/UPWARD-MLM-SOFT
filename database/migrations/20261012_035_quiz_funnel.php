<?php
declare(strict_types=1);

/*
 * The routine finder keeps what each person told it. Seven answers (the problem, when it shows, the outcome
 * they want, what they tried, what stopped them, how they want to start, who it is for), the bottle matched,
 * and whether they opted in, so the follow-up email can say "you told us X" and the owner can read which
 * problems and objections people bring (Admin > Growth numbers). The follow-up program quiz_followup_v1 is
 * added to the approved marketing programs only where the list is still the untouched default.
 */

return [
    'version' => '20261012_035',
    'description' => 'quiz answers are kept; quiz follow-up program approved where the list is untouched',
    'up' => static function (mysqli $db): void {
        if (!migration_table_exists($db, 'm_quiz_answers')) {
            migration_exec($db, "CREATE TABLE m_quiz_answers (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(190) NOT NULL,
                goal VARCHAR(24) NOT NULL DEFAULT '',
                detail VARCHAR(24) NOT NULL DEFAULT '',
                outcome VARCHAR(24) NOT NULL DEFAULT '',
                tried VARCHAR(24) NOT NULL DEFAULT '',
                objection VARCHAR(24) NOT NULL DEFAULT '',
                start_pref VARCHAR(24) NOT NULL DEFAULT '',
                who_for VARCHAR(24) NOT NULL DEFAULT '',
                product_id INT NOT NULL DEFAULT 0,
                pair_id INT NOT NULL DEFAULT 0,
                consent TINYINT(1) NOT NULL DEFAULT 0,
                utm_source VARCHAR(120) NOT NULL DEFAULT '',
                utm_medium VARCHAR(120) NOT NULL DEFAULT '',
                utm_campaign VARCHAR(120) NOT NULL DEFAULT '',
                followed_up TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                KEY idx_quiz_email (email),
                KEY idx_quiz_created (created_at),
                KEY idx_quiz_follow (followed_up, consent, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
        if (migration_table_exists($db, 'm_settings')) {
            $old = 'abandoned_cart_v1,birthday_v1,brand_welcome_v1,broadcast_v1,partner_notice_v1,replenishment_v1,review_request_v1,winback_v1';
            $new = 'abandoned_cart_v1,birthday_v1,brand_welcome_v1,broadcast_v1,partner_notice_v1,quiz_followup_v1,replenishment_v1,review_request_v1,winback_v1';
            $st = $db->prepare("UPDATE m_settings SET value_json=? WHERE setting_key='ops.approved_marketing_programs' AND value_json=?");
            if ($st) { $oj = json_encode($old); $nj = json_encode($new); $st->bind_param('ss', $nj, $oj); $st->execute(); }
        }
    },
];

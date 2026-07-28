<?php
declare(strict_types=1);

return [
    'version' => '20260728_007',
    'description' => 'challenge tracking community accountability and moderated results',
    'up' => static function (mysqli $db): void {
        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_templates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  challenge_key VARCHAR(60) NOT NULL,
  version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  slug VARCHAR(80) NOT NULL,
  title VARCHAR(190) NOT NULL,
  summary VARCHAR(500) NOT NULL DEFAULT '',
  duration_days SMALLINT UNSIGNED NOT NULL,
  config_json JSON NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  approval_ref VARCHAR(120) NOT NULL DEFAULT '',
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_template_version (challenge_key, version),
  UNIQUE KEY uq_challenge_template_slug (slug, version),
  KEY k_challenge_template_status (status, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_cohorts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cohort_ref VARCHAR(40) NOT NULL,
  template_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  starts_on DATE NOT NULL,
  ends_on DATE NOT NULL,
  timezone VARCHAR(60) NOT NULL DEFAULT 'America/Chicago',
  max_members INT UNSIGNED NOT NULL DEFAULT 500,
  host_user_id VARCHAR(110) NOT NULL DEFAULT '',
  visibility VARCHAR(20) NOT NULL DEFAULT 'members',
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_cohort_ref (cohort_ref),
  UNIQUE KEY uq_challenge_cohort_start (template_id, starts_on),
  KEY k_challenge_cohort_status (status, starts_on),
  CONSTRAINT fk_challenge_cohort_template FOREIGN KEY (template_id) REFERENCES m_challenge_templates(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_enrollments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enrollment_ref VARCHAR(40) NOT NULL,
  template_id BIGINT UNSIGNED NOT NULL,
  cohort_id BIGINT UNSIGNED NOT NULL,
  user_id VARCHAR(110) NOT NULL,
  email VARCHAR(190) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  start_date DATE NOT NULL,
  timezone VARCHAR(60) NOT NULL DEFAULT 'America/Chicago',
  source VARCHAR(60) NOT NULL DEFAULT 'challenge',
  partner_ref VARCHAR(40) NOT NULL DEFAULT '',
  attribution_ref VARCHAR(80) NOT NULL DEFAULT '',
  age_confirmed TINYINT(1) NOT NULL DEFAULT 0,
  privacy_version VARCHAR(80) NOT NULL,
  community_version VARCHAR(80) NOT NULL,
  consented_at DATETIME NOT NULL,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_enrollment_ref (enrollment_ref),
  UNIQUE KEY uq_challenge_enrollment_user (template_id, cohort_id, user_id),
  KEY k_challenge_enrollment_user_status (user_id, status),
  KEY k_challenge_enrollment_cohort (cohort_id, status),
  CONSTRAINT fk_challenge_enrollment_template FOREIGN KEY (template_id) REFERENCES m_challenge_templates(id) ON DELETE RESTRICT,
  CONSTRAINT fk_challenge_enrollment_cohort FOREIGN KEY (cohort_id) REFERENCES m_challenge_cohorts(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_checkins (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  challenge_day SMALLINT UNSIGNED NOT NULL,
  checkin_date DATE NOT NULL,
  breakfast_note VARCHAR(500) NOT NULL DEFAULT '',
  lunch_note VARCHAR(500) NOT NULL DEFAULT '',
  snack_note VARCHAR(500) NOT NULL DEFAULT '',
  dinner_note VARCHAR(500) NOT NULL DEFAULT '',
  water_servings SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  movement_type VARCHAR(80) NOT NULL DEFAULT '',
  movement_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  steps INT UNSIGNED NOT NULL DEFAULT 0,
  product_routine_json JSON NULL,
  personal_development VARCHAR(500) NOT NULL DEFAULT '',
  gratitude VARCHAR(500) NOT NULL DEFAULT '',
  friction_code VARCHAR(60) NOT NULL DEFAULT '',
  completion_percent TINYINT UNSIGNED NOT NULL DEFAULT 0,
  completed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_checkin_day (enrollment_id, challenge_day),
  KEY k_challenge_checkin_date (checkin_date),
  CONSTRAINT fk_challenge_checkin_enrollment FOREIGN KEY (enrollment_id) REFERENCES m_challenge_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_measurements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  phase VARCHAR(16) NOT NULL,
  weight DECIMAL(7,2) NULL,
  body_fat DECIMAL(5,2) NULL,
  jean_size VARCHAR(20) NOT NULL DEFAULT '',
  neck DECIMAL(6,2) NULL,
  shoulders DECIMAL(6,2) NULL,
  chest DECIMAL(6,2) NULL,
  arm_r DECIMAL(6,2) NULL,
  arm_l DECIMAL(6,2) NULL,
  waist DECIMAL(6,2) NULL,
  hips DECIMAL(6,2) NULL,
  thigh_r DECIMAL(6,2) NULL,
  thigh_l DECIMAL(6,2) NULL,
  calf_r DECIMAL(6,2) NULL,
  calf_l DECIMAL(6,2) NULL,
  attested_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_measurement_phase (enrollment_id, phase),
  CONSTRAINT fk_challenge_measurement_enrollment FOREIGN KEY (enrollment_id) REFERENCES m_challenge_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_media (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  media_ref VARCHAR(40) NOT NULL,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  user_id VARCHAR(110) NOT NULL,
  phase VARCHAR(16) NOT NULL,
  mime_type VARCHAR(40) NOT NULL,
  byte_size INT UNSIGNED NOT NULL,
  width_px INT UNSIGNED NOT NULL,
  height_px INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  content MEDIUMBLOB NOT NULL,
  visibility VARCHAR(20) NOT NULL DEFAULT 'private',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_media_ref (media_ref),
  UNIQUE KEY uq_challenge_media_phase (enrollment_id, phase),
  KEY k_challenge_media_owner (user_id, status),
  CONSTRAINT fk_challenge_media_enrollment FOREIGN KEY (enrollment_id) REFERENCES m_challenge_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_posts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  post_ref VARCHAR(40) NOT NULL,
  cohort_id BIGINT UNSIGNED NOT NULL,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  user_id VARCHAR(110) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  post_type VARCHAR(20) NOT NULL DEFAULT 'update',
  body VARCHAR(1600) NOT NULL,
  moderation_status VARCHAR(20) NOT NULL DEFAULT 'published',
  report_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_post_ref (post_ref),
  KEY k_challenge_post_feed (cohort_id, moderation_status, created_at),
  CONSTRAINT fk_challenge_post_cohort FOREIGN KEY (cohort_id) REFERENCES m_challenge_cohorts(id) ON DELETE CASCADE,
  CONSTRAINT fk_challenge_post_enrollment FOREIGN KEY (enrollment_id) REFERENCES m_challenge_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_comments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  user_id VARCHAR(110) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  body VARCHAR(800) NOT NULL,
  moderation_status VARCHAR(20) NOT NULL DEFAULT 'published',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY k_challenge_comment_post (post_id, moderation_status, created_at),
  CONSTRAINT fk_challenge_comment_post FOREIGN KEY (post_id) REFERENCES m_challenge_posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_challenge_comment_enrollment FOREIGN KEY (enrollment_id) REFERENCES m_challenge_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_reactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  user_id VARCHAR(110) NOT NULL,
  reaction VARCHAR(20) NOT NULL DEFAULT 'lift',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_reaction (post_id, user_id, reaction),
  KEY k_challenge_reaction_post (post_id),
  CONSTRAINT fk_challenge_reaction_post FOREIGN KEY (post_id) REFERENCES m_challenge_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL,
  reporter_user_id VARCHAR(110) NOT NULL,
  reason VARCHAR(60) NOT NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'open',
  reviewed_by VARCHAR(110) NOT NULL DEFAULT '',
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_report (post_id, reporter_user_id),
  KEY k_challenge_report_status (status, created_at),
  CONSTRAINT fk_challenge_report_post FOREIGN KEY (post_id) REFERENCES m_challenge_posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_relationships (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  owner_user_id VARCHAR(110) NOT NULL,
  target_user_id VARCHAR(110) NOT NULL,
  relationship VARCHAR(20) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_relationship (owner_user_id, target_user_id, relationship),
  KEY k_challenge_relationship_owner (owner_user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_buddies (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  cohort_id BIGINT UNSIGNED NOT NULL,
  requester_user_id VARCHAR(110) NOT NULL,
  partner_user_id VARCHAR(110) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_buddy_pair (cohort_id, requester_user_id, partner_user_id),
  KEY k_challenge_buddy_partner (partner_user_id, status),
  CONSTRAINT fk_challenge_buddy_cohort FOREIGN KEY (cohort_id) REFERENCES m_challenge_cohorts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_results (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  enrollment_id BIGINT UNSIGNED NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  start_weight DECIMAL(7,2) NOT NULL,
  end_weight DECIMAL(7,2) NOT NULL,
  pounds_lost DECIMAL(7,2) NOT NULL,
  percent_lost DECIMAL(6,2) NOT NULL,
  days_completed SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  public_opt_in TINYINT(1) NOT NULL DEFAULT 0,
  participant_attested_at DATETIME NOT NULL,
  moderation_status VARCHAR(20) NOT NULL DEFAULT 'pending',
  moderation_note VARCHAR(500) NOT NULL DEFAULT '',
  reviewed_by VARCHAR(110) NOT NULL DEFAULT '',
  reviewed_at DATETIME NULL,
  withdrawn_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_result_enrollment (enrollment_id),
  KEY k_challenge_result_public (public_opt_in, moderation_status, pounds_lost),
  CONSTRAINT fk_challenge_result_enrollment FOREIGN KEY (enrollment_id) REFERENCES m_challenge_enrollments(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        migration_exec($db, <<<'SQL'
CREATE TABLE IF NOT EXISTS m_challenge_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_ref VARCHAR(80) NOT NULL,
  enrollment_id BIGINT UNSIGNED NULL,
  user_id VARCHAR(110) NOT NULL DEFAULT '',
  event_type VARCHAR(60) NOT NULL,
  metadata_json JSON NULL,
  actor_type VARCHAR(20) NOT NULL DEFAULT 'participant',
  actor_id VARCHAR(110) NOT NULL DEFAULT '',
  occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_challenge_event_ref (event_ref),
  KEY k_challenge_event_enrollment (enrollment_id, occurred_at),
  KEY k_challenge_event_type (event_type, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);

        $templates = [
            [
                'reset_transform_30',
                'reset-transformation-30',
                'Upward 30-Day Reset & Transformation Challenge',
                'Thirty days of food awareness, movement, water, personal development, gratitude, and accountability.',
                30,
                [
                    'meal_targets' => [
                        'breakfast' => ['protein'=>2,'carb'=>1,'vegetable'=>2,'healthy_fat'=>1],
                        'lunch' => ['protein'=>2,'carb'=>1,'vegetable'=>2,'healthy_fat'=>1],
                        'snack' => ['fruit_or_vegetable'=>1,'protein'=>1],
                        'dinner' => ['protein'=>2,'carb'=>1,'vegetable'=>2,'healthy_fat'=>1],
                    ],
                    'daily' => ['water','movement','personal_development','gratitude'],
                    'products_optional' => true,
                    'result_measurements_optional' => true,
                ],
            ],
            [
                'move_nourish_14',
                'move-nourish-14',
                'Upward 14-Day Move & Nourish Kickstart',
                'A welcoming two-week challenge built around meals, hydration, daily movement, and a supportive group.',
                14,
                [
                    'meal_targets' => [
                        'breakfast' => ['protein'=>1,'fruit_or_vegetable'=>1],
                        'lunch' => ['protein'=>1,'vegetable'=>2],
                        'snack' => ['fruit_or_vegetable'=>1],
                        'dinner' => ['protein'=>1,'vegetable'=>2],
                    ],
                    'daily' => ['water','movement','personal_development','gratitude'],
                    'products_optional' => true,
                    'result_measurements_optional' => true,
                ],
            ],
        ];
        $statement = $db->prepare(
            "INSERT INTO m_challenge_templates
             (challenge_key,version,slug,title,summary,duration_days,config_json,status,approval_ref,published_at)
             VALUES (?,1,?,?,?,?,?,'published','OWNER-APPROVED-2026-07-28',NOW())
             ON DUPLICATE KEY UPDATE title=VALUES(title),summary=VALUES(summary),duration_days=VALUES(duration_days),
               config_json=VALUES(config_json),status='published',updated_at=NOW()"
        );
        foreach ($templates as $template) {
            [$key, $slug, $title, $summary, $days, $config] = $template;
            $json = json_encode($config, JSON_UNESCAPED_SLASHES);
            $statement->bind_param('ssssis', $key, $slug, $title, $summary, $days, $json);
            if (!$statement->execute()) {
                throw new RuntimeException('Could not seed challenge template.');
            }
        }
    },
];

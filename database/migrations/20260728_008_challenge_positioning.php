<?php
declare(strict_types=1);

return [
    'version' => '20260728_008',
    'description' => 'outcome focused challenge positioning',
    'up' => static function (mysqli $db): void {
        $statement = $db->prepare(
            'UPDATE m_challenge_templates
             SET title=?, summary=?, updated_at=NOW()
             WHERE slug=?'
        );
        if (!$statement) {
            throw new RuntimeException('Could not prepare challenge positioning update.');
        }

        $updates = [
            [
                'Upward 30-Day Weight & Habit Reset',
                'A practical 30-day challenge that supports weight goals through meal awareness, daily movement, simple tracking, and real accountability.',
                'reset-transformation-30',
            ],
            [
                'Upward 14-Day Meal & Movement Kickstart',
                'A focused two-week start for people who want to make meal tracking and daily movement easier to repeat.',
                'move-nourish-14',
            ],
        ];
        foreach ($updates as [$title, $summary, $slug]) {
            $statement->bind_param('sss', $title, $summary, $slug);
            if (!$statement->execute()) {
                throw new RuntimeException('Could not update challenge positioning.');
            }
        }
    },
];

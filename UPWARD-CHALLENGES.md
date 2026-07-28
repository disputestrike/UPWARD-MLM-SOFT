# Upward Challenges

## Product boundary

Challenges are a free acquisition, engagement, and accountability product. A visitor may browse challenges and the public Results Leaderboard without an account. An adult may create a free Challenge Pass, enroll, track daily activity, and join a cohort without purchasing a product.

Products are optional. Challenge enrollment, invitations, posts, check-ins, and reported results never create commission. The existing commission engine remains exclusively downstream of an eligible, captured product order attributed to an approved partner. Refunds continue to reverse commission through the existing immutable ledger.

## Launch programs

- **Upward 30-Day Weight & Habit Reset:** the flagship program, positioned around supporting weight goals through repeatable habits.
- **Upward 14-Day Meal & Movement Kickstart:** the lower-friction acquisition program.

Both use the digitized paper-guide structure: meals and food categories, water check-ins, movement/workout/walk/steps, optional label-based product routine, personal development, gratitude, private start/finish measurements, and accountability.

## Privacy and publication

- Check-ins, measurements, and photos are private by default.
- Photos are re-encoded as JPEG to strip embedded metadata and are served only after an authenticated ownership check.
- Cohort members see only a chosen display name and community content.
- Approved partners never receive challenge health or measurement data.
- Results become public only after explicit participant opt-in and moderator approval.
- A participant can withdraw a public result from the progress page.
- The leaderboard never identifies product use and never claims product causation.

## Community controls

The cohort feed supports updates, questions, wins, chat-style posts, comments, Lift reactions, and accountability buddies. Participants may report, mute, or block. Obvious medical, guaranteed-outcome, or link-spam text is held for moderation. Admin and marketing operators can approve results and moderate content; support can inspect the queue read-only.

## Production gates

All gates require explicit environment activation:

- `CHALLENGES_ENABLED` + `CHALLENGE_APPROVAL_REF`
- `CHALLENGE_ENROLLMENT_ENABLED` + `CHALLENGE_PRIVACY_REF` + `CHALLENGE_COMMUNITY_APPROVAL_REF`
- `CHALLENGE_COMMUNITY_ENABLED`
- `CHALLENGE_PHOTOS_ENABLED`
- `CHALLENGE_PUBLIC_RESULTS_ENABLED` + `CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF`

Migrations seed both versioned challenge templates. Publication gates do not alter `STOREFRONT_ENABLED`, checkout, payments, partner approval, commissions, or payouts.

## Verification

`tests/challenge_integration_test.php` proves:

- a non-customer can create a free Challenge Pass and enroll without purchase;
- the flagship remains exactly 30 days;
- daily check-ins and private start/finish measurements persist;
- unsafe claims are held from the cohort feed;
- results remain private until moderator approval and can be withdrawn;
- no challenge action creates a commission or partner-ledger entry.

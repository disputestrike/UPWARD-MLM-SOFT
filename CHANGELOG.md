# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

_No tagged release yet — full history grouped here. Each entry references its originating commit._

### Added
- Pristine import of the Upward MLM / e-commerce platform (vendor delivery, 19 May) (8c2ffda)
- Modern multi-page storefront under `/m/` — real PHP, DB-backed, working cart and links (859cd38), promoted to the front door (291eb3b)
- **Distribution engine wired to commerce** — every D2C sale flows referral commission into a real e-wallet + ledger; ambassador commission engine integrated with the MLM commission/e-wallet/ledger (43a0afc), and the MLM engine integrated into the new admin (customers, affiliates, real dashboard) (dc23594)
- Ambassador codes + welcome discount (20f4737)
- Large admin/CMS build-out — dashboard, claims gate, reviews, subscriptions, quiz, landing pages, AOV offers, analytics + CAPI, $6 catalog (ba77d14)
- PayPal checkout (primary; Stripe kept in reserve) (4356fb3)
- Checkout spine: cart → order → confirmation email → first-party data capture (999dfe5)
- Multi-line storefront with header categories and full-bleed line pages + Upward Revive (dd0e8fa)
- Subscribe & Save toggle + sticky add-to-cart + cart subscription pricing (8560cfb)
- Resend lifecycle email engine + password reset + squeeze page (3170e5f)
- Premium account system — `/m/` login, register, logout, account (d3fa29a)
- Growth stack v1 — email-capture popup + leads list, social-proof toasts, discount codes, free-ship bar (905628e)
- Our Story & Refer-and-Earn pages (subscription + affiliate) (72663a5)
- AI Wellness Concierge — homepage experience + provider-agnostic LLM endpoint (ed72074)
- Railway deploy prep — production Dockerfile, `.dockerignore`, `railway.json`, runbook (a0d1889)
- Local Docker dev environment (PHP 7.4 + MySQL 8) + run docs (7d30760)

### Changed
- Re-skinned to the real UPWARD brand — sunrise red/orange/gold, sunburst mark, "Feel the Lift" (c878300); hero uses real product photography (800d62d); product photography wired site-wide via `/m/img.php` proxy (9b798a3)
- Editorial design system via UI/UX Pro Max — warm-luxury apothecary direction, no emoji/rainbow tells (710b7db); premium editorial redesign (Fraunces type, apothecary palette, bottle renders + motion) (0c82962)
- "Shop by line" category band with real photos + per-line accents (d0c1e36); product page depth pass (full-bleed bands + reviews) (abbebe5)
- Adaptive rotating hero + auto cache-busting stylesheet (84f9648)
- Storefront re-skinned white-dominant + de-emphasized MLM framing (ba17f9c)
- Forensic build/integration/readiness audit + honest gap analysis & variance report (DMAIC) (798de0f, 808bb61)

### Fixed
- Ambassador discount + admin commission rendering (found by end-to-end testing) (be6e066)
- Invisible modal overlay that blocked all clicks; hero copy; live footer links (3a66ed4)
- `no-store` cache headers so the browser can never show a stale page (6f1ee9f)

### Security
- bcrypt-hash admin passwords with a safe legacy fallback; removed password echo (e97ed48)
- Environment-aware `display_errors` + documented password-hashing status (3365d42)
- Removed web-shells, scanner artifacts, logs, and OS cruft from the vendor import; deleted 23 quarantined attack-scanner payloads (f444ad3, 91045dd)

[Unreleased]: https://github.com/disputestrike/UPWARD-MLM-SOFT/compare/8c2ffda...HEAD

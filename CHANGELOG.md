# Changelog

All notable changes to this plugin are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the plugin uses [semantic versioning](https://semver.org/).

## [Unreleased]

### Fixed

- Retry-After dates are interpreted in GMT even when the worker runs in a different timezone.

- Overnight quiet hours ending in the skipped spring hour no longer delay the following night's messages by an extra hour.

- Daily digests return to the selected local hour on the day after a spring clock change.

## [1.0.0] - 2026-10-05

### Added

- Teams channels through Workflows webhooks (the "When a Teams webhook request is received" trigger): URLs accepted only on Microsoft's workflow hosts over https, checked again before every send, encrypted at rest and masked on pages; retired Office 365 connector URLs refused with their own message; test messages; channel health.
- Routing rules from event types to channels: low stock (product, variant, warehouse), out of stock, stock adjustments, orders created, approved, shipped and cancelled, purchase orders sent and received, approval requests and decisions, returns requested, shipments delivered, imports finished.
- Filters by warehouse, category, minimum quantity and minimum value; quiet hours; hourly and daily digests, in each rule's time zone.
- Adaptive Cards (schema 1.4) with a coloured header, facts, the time in each reader's zone and an Open in Inventoros link; approval requests link to the request; digests kept under the Teams message size; user text escaped for Teams Markdown.
- Queued delivery that never blocks Inventoros, with exponential backoff, `Retry-After` on 429 (seconds or a date), no redirects, a per-channel rate limit, a dead letter, resend and resend all, and a delivery log that keeps only Power Automate's error code.
- Duplicate events (a hook fired twice, a retried job) are routed and sent once.
- Permissions `teams.manage` and `teams.view_log`, with an Edit Settings fallback on older cores.
- Route names `plg.teams.*` under `/p/teams`, and translated menu labels on cores that support `label_key`.
- `teams:flush` (every minute) and `teams:prune` (daily).
- Translations in the 14 languages Inventoros ships.
- Tests on SQLite, PostgreSQL and MySQL, browser tests of the pages, and the install-from-ZIP check.

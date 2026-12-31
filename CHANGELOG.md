# Changelog

## 5.1.0 — 2026-12-31

- Needs `rasuvaeff/ab-testing` 0.2 and `rasuvaeff/ab-testing-outbox` 0.2. Nothing changes
  in the messages.

## 5.0.0 — 2026-12-30

New code on `rasuvaeff/ab-testing-outbox`. See UPGRADE.md.

- **Breaking:** the trackers, payloads, message factory and ClickHouse routes of 4.x are
  gone. This package binds `EventTracker`; the messages are in
  `rasuvaeff/ab-testing-outbox`, the routes in `rasuvaeff/ab-testing-clickhouse`.
- **Breaking:** message types `ab.exposure.v1`, `ab.conversion.v1`, and a new one,
  `ab.refund.v1`.
- **Breaking:** one param, `failSafeExposures`: a failed exposure goes to the log.

## 4.1.0 — 2026-12-25

See UPGRADE.md.

- Needs `rasuvaeff/outbox` ^1.0, and therefore a storage and an exporter released for it: `rasuvaeff/yii3-outbox-db` ^4.0, `rasuvaeff/yii3-outbox-clickhouse` ^2.1. The code, message types and payloads of this package are unchanged.

## 4.0.0 — 2026-12-24

See UPGRADE.md.

- **Breaking:** the outbox core is now `rasuvaeff/outbox` ^0.1 (namespace `Rasuvaeff\Outbox`) instead of `rasuvaeff/yii3-outbox`. The trackers take `Rasuvaeff\Outbox\Outbox`. Message types, payloads, the ClickHouse routes and the configuration are unchanged.
- The pipeline test runs against `rasuvaeff/yii3-outbox-db` ^3.0 and `rasuvaeff/yii3-outbox-clickhouse` ^2.0.

## 3.0.2 — 2026-11-27

- Docs: the agent skill example passed one argument to `OutboxExposureTracker`/`OutboxConversionTracker`; both require the message factory.
- Mutation testing now counts code the tests execute without naming it in `#[Covers]`
  (`infection --with-uncovered`), with `PublicVisibility` off as in the monorepo
  template; overall MSI stays 100%. No `src/` or test changes.

## 3.0.1 — 2026-10-15

### Documentation

- `README.md` / `README.ru.md`: the ClickHouse routing section described the
  v1 tables `ab_outbox_exposures` / `ab_outbox_conversions` and a
  `migrations/` setup, while `AbTestingClickHouseRoutes::map()` targets the
  schema v2 tables of `yii3-ab-testing-clickhouse`; it now documents the v2
  route map, `SchemaMigrations` and the v1 drain map. The comparison table
  named the direct ClickHouse writer removed in 2.0, the usage example never
  passed the trackers to the facade, and the DI example called the 2.x
  tracker constructor.
- `llms.txt` and `examples/README.md`: the same routing correction, a v2
  payload example, and `AbTestingOutboxEventType` / `AbTestingOutboxPayload`.
- Link the family documentation site instead of a `vendor/` path that the
  core's `export-ignore` removes.

## 3.0.0 — 2026-09-02

### Breaking

- `PseudonymousAggregateIdStrategy` now requires a non-empty secret argument and
  throws `InvalidArgumentException` for blank values.
- `DefaultAbTestingOutboxMessageFactory`, `OutboxExposureTracker`, and
  `OutboxConversionTracker` no longer construct an implicit aggregate-id
  strategy or message factory. Pass them explicitly, or use the config-plugin.
- The config-plugin now fails fast with `InvalidArgumentException` when
  `rasuvaeff/yii3-ab-testing-outbox.aggregateIdSecret` is missing or blank.

See [UPGRADE.md](UPGRADE.md) for migration steps.

## 2.0.1 — 2026-08-23

### Fixed

- `DurableClickHousePipelineTest` applied only the create-table migration of `rasuvaeff/yii3-outbox-db`, so the test schema drifted from the dependency: against 2.2.0, where `DbOutboxStorage::save()` writes the `claimed_at` column added by `M260820000000AddOutboxClaimedAt`, the `Durable ClickHouse pipeline` job failed with `table outbox has no column named claimed_at` ([#20](https://github.com/rasuvaeff/yii3-ab-testing-outbox/issues/20)). The test now discovers and applies the dependency's whole migration chain, so it tracks whatever version is resolved — the `require-dev` floor stays `^2.0` and `Prefer lowest` keeps passing.

### Changed

- `release.yml` now refuses to publish a GitHub Release for a tag that is not an ancestor of `master` or whose matrix build never went green, and matches the changelog heading as text rather than as a regular expression.
- Adopt `rasuvaeff/rector-named-literals` and apply the named-argument rule to literal calls (development tooling only; no runtime behaviour changes).

## 2.0.0 — 2026-08-01

### Changed

- **Breaking.** Requires `rasuvaeff/yii3-ab-testing` `^2.0`.
- **Breaking.** Trackers and the message factory take core events
  (`ExposureEvent`, `ConversionEvent`) instead of an `Assignment` and a goal.
  The tracker's optional `$eventId` argument is gone: the core already minted
  the identity, and the tracker now always passes `$event->eventId` to
  `Outbox::record()`, so the message id and the payload's `event_id` cannot
  disagree.
- **Breaking.** Payload v2 is the canonical schema v2 row, produced by core's
  `CanonicalEventSerializer` rather than assembled here. Building it locally is
  how the two delivery paths drifted in v1 — each dropped different fields and
  nothing noticed.
- **Breaking.** `AbTestingClickHouseRoutes::map()` takes no arguments and
  targets the tables and column order owned by
  `yii3-ab-testing-clickhouse`'s `AnalyticsSchemaV2`. `legacyV1Map()` returns
  the old routes for draining messages queued before the upgrade.

### Removed

- **Breaking.** `AllowListAnalyticsContextPolicy`, `AnalyticsContextPolicyInterface`
  and `SystemClock` moved to the core. The allow-list is applied once, when the
  facade builds the event, so every delivery path filters identically; keeping
  it here applied it to the durable path only.
- The `context` params key, for the same reason.

See [UPGRADE.md](UPGRADE.md) for the migration steps.

## 1.3.0 — 2026-08-01

- Make aggregate-id generation injectable and use stable pseudonymous ids by
  default so raw `subject_id` is not duplicated into top-level outbox metadata.
- Accept an optional stable domain `eventId` in both trackers and forward it to
  the outbox message id for retry/dedup identity.
- Add an allow-list context policy with rename and redaction rules. The filtered
  object is stored in the extensible v1 `context` payload field and remains
  outside existing ClickHouse v1 routes.
- Document the required v1/v2 coexistence and consumer rollout policy.

## 1.2.4 — 2026-07-29

- Ship compatible ClickHouse v1 DDL for the outbox routes, using
  `ReplacingMergeTree ORDER BY event_id` and separate `event_at` /
  `ingested_at` timestamps.
- Change the zero-argument route defaults to distinct `ab_outbox_exposures` and
  `ab_outbox_conversions` tables. The old defaults collided with the direct
  sink's incompatible schema; explicit custom names remain supported.
- Add a live clean-install integration path from trackers through SQLite-backed
  `yii3-outbox-db` and `yii3-outbox-clickhouse` into the shipped tables.

## 1.2.3 — 2026-07-26

- Security docs: state that `subject_id` lands in the outbox `aggregate_id`
  column as well as in the JSON payload (`<experiment>:<subject_id>` for
  exposures, plus `:<goal>` for conversions). Only the payload was documented,
  so a redaction or retention policy written from the README would have missed a
  top-level column holding the same identifier — visible to anything that reads
  outbox rows without parsing payloads.
- `AGENTS.md`: the "When you finish" checklist now requires `README.ru.md`
  alongside `README.md`, matching the monorepo rule.

## 1.2.2 — 2026-06-30

- Add `/benchmarks` and `/Makefile` to `.gitattributes` export-ignore.

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.2.1 — 2026-06-27

- Migrate test suite from PHPUnit to Testo. Internal change, no public API impact.

## 1.2.0 — 2026-06-19

- `DefaultAbTestingOutboxMessageFactory` now includes a transport-meta `v` field (integer `1`) as the first key in every payload. The field is NOT listed in `AbTestingClickHouseRoutes` columns and is never written to ClickHouse; it lets downstream consumers detect payload schema generations without parsing every field. The version is exposed as `DefaultAbTestingOutboxMessageFactory::PAYLOAD_VERSION`.

## 1.1.0 — 2026-06-12

- `DefaultAbTestingOutboxMessageFactory` now stamps `event_at` (event time, UTC `Y-m-d H:i:s`) into every payload from an injected `Psr\Clock\ClockInterface` (default `SystemClock`) — the moment the event was tracked, not when the worker later exports it. Adds `psr/clock` as a runtime dependency.
- `AbTestingClickHouseRoutes::map()` adds the `event_at` column (after `event_id`); both are transport-meta columns excluded from the source-of-truth contract.

## 1.0.0 — 2026-06-12

- `OutboxExposureTracker` / `OutboxConversionTracker` — `ExposureTracker` / `ConversionTracker` implementations that record each event as a durable outbox message via `Outbox::record()`. Deliberately not `FlushableTracker` (the event is persisted immediately).
- `AbTestingOutboxEventType` — stable message types `ab.exposure` / `ab.conversion`.
- `AbTestingOutboxMessageFactoryInterface` + `DefaultAbTestingOutboxMessageFactory` — JSON payloads with `0|1` flags and an always-present `environment`; deterministic aggregate ids.
- `AbTestingClickHouseRoutes::map()` — route map for `yii3-outbox-clickhouse` (analytics columns mirror `yii3-ab-testing-clickhouse`, with a leading `event_id` for `ReplacingMergeTree` dedup; a contract test guards the match).
- Yii3 config-plugin: binds `ExposureTracker` and `ConversionTracker` from `config/di.php`.

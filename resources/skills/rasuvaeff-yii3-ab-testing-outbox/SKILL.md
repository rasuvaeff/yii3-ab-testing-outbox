---
name: rasuvaeff-yii3-ab-testing-outbox
description: >-
  Record A/B exposures, conversions and refunds through a transactional outbox in Yii3
  with rasuvaeff/yii3-ab-testing-outbox — the EventTracker binding, failSafeExposures,
  message types ab.exposure.v1, ab.conversion.v1, ab.refund.v1 and their way into
  ClickHouse. Use when a conversion must be saved together with the order, when events
  are lost or doubled, or when expose() throws because there is no transaction in a
  project that has this package installed.
---

# rasuvaeff/yii3-ab-testing-outbox

Binds `EventTracker` to `OutboxTracker`; there is nothing to call. The params are in
`vendor/rasuvaeff/yii3-ab-testing-outbox/llms.txt`, the messages in the skill
`rasuvaeff-ab-testing-outbox`.

## Set up

1. Install a package that binds the storage of the outbox, such as
   `rasuvaeff/yii3-outbox-db`, and bind `Psr\Clock\ClockInterface` in the application:
   `Outbox` needs both.
2. Remove the application's binding of `EventTracker`.
3. Call `convert()` and `refund()` in the transaction that saves the order.
4. For a report in ClickHouse: `rasuvaeff/yii3-outbox-clickhouse` with the param
   `routes` set to `(new AnalyticsSchema())->routes()`.

## Symptoms

| Symptom | Cause |
|---|---|
| No definition for `Psr\Clock\ClockInterface` | The application binds no PSR-20 clock |
| `expose()` throws `OutboxWriteOutsideTransactionException` | `require_transaction` of `yii3-outbox-db`: wrap the call in a transaction |
| A page fails with the outbox | `failSafeExposures: true`, unless exposures are written inside a PostgreSQL transaction |
| Messages stay pending | No exporter for the `ab.*` types is running |
| `Duplicate key` of `yiisoft/config` | `EventTracker` is bound by another package too |

## Never

- `convert()` after the commit: a crash between the two loses the conversion.
- Catching what `convert()` throws and saving the order anyway.

# Upgrade guide

## 4.0 → 4.1

The core is now `rasuvaeff/outbox` ^1.0. The storage and the exporter released
before it require the 0.x core, so raise them in the same command:

```bash
composer require -W rasuvaeff/yii3-ab-testing-outbox:^4.1 rasuvaeff/outbox:^1.0 \
    rasuvaeff/yii3-outbox-db:^4.0 rasuvaeff/yii3-outbox-clickhouse:^2.1
```

Nothing changes in this package: the trackers, message types and payloads are
the same, and messages already in the table are exported as before.

## 3.0 → 4.0

```bash
composer remove rasuvaeff/yii3-outbox
composer require rasuvaeff/outbox:^0.1 rasuvaeff/yii3-ab-testing-outbox:^4.0
```

The old and the new core cannot be installed together, so take the storage and
the exporter in the same step: `rasuvaeff/yii3-outbox-db:^3.0`,
`rasuvaeff/yii3-outbox-clickhouse:^2.0`.

Rename the namespace `Rasuvaeff\Yii3Outbox\` to `Rasuvaeff\Outbox\` wherever
your code builds an `Outbox` for the trackers. Nothing else changes: the same
message types and payloads are recorded, so messages already in the table are
exported by the new worker.

## 2.x -> 3.0

Version 3.0 removes the insecure empty-secret default for pseudonymous
aggregate ids. Configure a private, non-empty secret before booting the
application:

```php
// config/params.php
return [
    'rasuvaeff/yii3-ab-testing-outbox' => [
        'aggregateIdSecret' => $_ENV['AB_AGGREGATE_SECRET'],
    ],
];
```

The config-plugin throws `InvalidArgumentException` during DI construction when
the key is absent, not a string, empty, or whitespace-only. Do not commit the
secret; load it from the deployment secret store.

If you construct the producer classes directly, pass dependencies explicitly:

```php
$strategy = new PseudonymousAggregateIdStrategy(secret: $appSecret);
$factory = new DefaultAbTestingOutboxMessageFactory(aggregateIdStrategy: $strategy);
$exposure = new OutboxExposureTracker($outbox, $factory);
$conversion = new OutboxConversionTracker($outbox, $factory);
```

Applications that intentionally use a different aggregate-id policy can
continue to implement `AggregateIdStrategyInterface`; that implementation is
responsible for its own privacy guarantees.

## 1.x → 2.0

The payload becomes the canonical analytics event of schema v2, and the routes
target the tables owned by `yii3-ab-testing-clickhouse`.

### Drain the queue before switching routes

This is the one step with a real failure mode. A message queued before the
upgrade carries payload v1, which has no `decision_reason` and no `dimensions`.
Routing it into the v2 tables fails on a missing field — after the worker has
already retried it.

Point the exporter at **both** maps until the v1 messages are gone:

```php
use Rasuvaeff\Yii3AbTestingOutbox\AbTestingClickHouseRoutes;

$router = new MapClickHouseMessageRouter(
    routes: AbTestingClickHouseRoutes::map(),          // v2, new messages
    // …and keep a second exporter (or a merged map) on:
    // AbTestingClickHouseRoutes::legacyV1Map()        // v1, still queued
);
```

Once `SELECT count() FROM outbox WHERE status = 'pending'` is zero for the
`ab.exposure` and `ab.conversion` types, drop the legacy map.

### Trackers take events

```php
// 1.x
$tracker->trackExposure($assignment, $eventId);
$tracker->trackConversion($assignment, goal: 'purchase', eventId: $eventId);

// 2.0 — the facade mints the event and its identity
$event = $ab->trackExposure($assignment);   // the tracker is called for you
```

The `$eventId` argument is gone. The core mints `eventId` and the tracker passes
it to `Outbox::record(id: …)` *and* writes it into the payload, so the message
id and the payload field cannot disagree — which matters because the exporter
may fill the event-id column from either.

If you implemented `AbTestingOutboxMessageFactoryInterface` or
`AggregateIdStrategyInterface`, change the parameters to `ExposureEvent` /
`ConversionEvent`. The conversion goal now lives inside the event.

### The context allow-list moved to the core

```diff
-use Rasuvaeff\Yii3AbTestingOutbox\AllowListAnalyticsContextPolicy;
+use Rasuvaeff\Yii3AbTesting\AllowListAnalyticsContextPolicy;
```

Configure it on the `AbTesting` facade rather than in this package's params —
the `context` params key is gone. Applied at the facade it filters every
delivery path; applied here it filtered only the durable one.

```php
new AbTesting(
    // …
    contextPolicy: new AllowListAnalyticsContextPolicy(allowedAttributes: ['country']),
);
```

### Create the v2 tables

They belong to `yii3-ab-testing-clickhouse` now — this package no longer ships
DDL for them:

```php
(new Rasuvaeff\Yii3AbTestingClickHouse\SchemaMigrations($client))->apply();
```

The v1 tables (`ab_outbox_exposures`, `ab_outbox_conversions`) and their
migrations stay, because the legacy route map still needs them while the queue
drains. They are not migrated into v2: their rows lack the v2 decision fields,
so a backfill would invent data.

### `SystemClock` is gone

Use `Rasuvaeff\Yii3AbTesting\SystemClock`, or any PSR-20 clock, on the facade.
Event time is stamped once, when the event is created — not when the message is
serialized, and not when the worker exports it.

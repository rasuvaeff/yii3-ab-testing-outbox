# rasuvaeff/yii3-ab-testing-outbox

[![Stable Version](https://poser.pugx.org/rasuvaeff/yii3-ab-testing-outbox/v/stable)](https://packagist.org/packages/rasuvaeff/yii3-ab-testing-outbox)
[![Total Downloads](https://poser.pugx.org/rasuvaeff/yii3-ab-testing-outbox/downloads)](https://packagist.org/packages/rasuvaeff/yii3-ab-testing-outbox)
[![Build](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions/workflows/build.yml/badge.svg)](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions)
[![Static analysis](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions)
[![Psalm Level](https://shepherd.dev/github/rasuvaeff/yii3-ab-testing-outbox/level.svg)](https://shepherd.dev/github/rasuvaeff/yii3-ab-testing-outbox)
[![License](https://poser.pugx.org/rasuvaeff/yii3-ab-testing-outbox/license)](https://packagist.org/packages/rasuvaeff/yii3-ab-testing-outbox)
[Русская версия](README.ru.md)

Sends the events of [`rasuvaeff/yii3-ab-testing`](https://github.com/rasuvaeff/yii3-ab-testing)
into [`rasuvaeff/outbox`](https://github.com/rasuvaeff/outbox): a conversion is written
in the transaction of the order, so there is no order without its conversion and no
conversion without its order. The package binds
[`rasuvaeff/ab-testing-outbox`](https://github.com/rasuvaeff/ab-testing-outbox) in the
container and has no other API of its own.

> Using an AI coding assistant? [llms.txt](llms.txt) contains a compact API reference you can share with the model.
> Projects with the [llm/skills](https://github.com/roxblnfk/skills) Composer plugin also get the package's agent skill in `.agents/skills/` on install.

## Requirements

- PHP 8.3 – 8.6, 64-bit
- `rasuvaeff/ab-testing` ^0.1, `rasuvaeff/ab-testing-outbox` ^0.1
- `rasuvaeff/outbox` ^1.0 with a storage in the container, such as
  `rasuvaeff/yii3-outbox-db`
- a PSR-20 clock: `Psr\Clock\ClockInterface` bound by the application, `Outbox` needs it
- in an application, `rasuvaeff/yii3-ab-testing` ^3.0

## Installation

```bash
composer require rasuvaeff/yii3-ab-testing-outbox rasuvaeff/yii3-outbox-db
```

## Usage

The package binds `EventTracker`. Remove your own binding of it, if there is one, and
use `AbTesting` and `Experiments` as before:

```php
$db->transaction(function () use ($orders, $order, $abTesting, $receipt): void {
    $orders->markPaid($order);
    $abTesting->convert($receipt, 'purchase', key: $order->number, value: $total, occurredAt: $order->paidAt);
});
```

| Event | Message type |
|---|---|
| Exposure | `ab.exposure.v1` |
| Conversion | `ab.conversion.v1` |
| Refund | `ab.refund.v1` |

### Exposures and transactions

`yii3-outbox-db` with the param `require_transaction` refuses a write outside a
transaction. An exposure is recorded on a page view, where there usually is none, so
open one:

```php
$exposure = $db->transaction(static fn (): ?ExposureEvent => $experiments->expose($assignment));
```

Without that param an exposure is one insert, and nothing has to be done.

### When the outbox is down

| `failSafeExposures` | An exposure | A conversion, a refund |
|---|---|---|
| `false`, the default | Throws | Throws |
| `true` | Goes to the PSR-3 log, the page lives | Throws: the order must not be saved without it |

Do not turn it on for exposures recorded inside a PostgreSQL transaction: a failed
statement has already broken the transaction.

### Into ClickHouse

`rasuvaeff/ab-testing-clickhouse` has the tables, the routes and the report;
`rasuvaeff/yii3-outbox-clickhouse` delivers the messages:

```php
// config/common/params.php
use Rasuvaeff\AbTesting\ClickHouse\AnalyticsSchema;

return [
    'rasuvaeff/yii3-outbox-clickhouse' => [
        'routes' => (new AnalyticsSchema())->routes(),
    ],
];
```

### Params

| Param | Default | Meaning |
|---|---|---|
| `failSafeExposures` | `false` | See above. Needs a `LoggerInterface` in the container |

## Security

- The payload holds the subject id and the attributes from `dimensions` as they are.
  Use internal ids, never an email or a phone.
- Delivered messages keep them too: delete them after a while with `./yii outbox:purge`
  of `yii3-outbox-db`.

## Examples

See [examples/](examples/README.md).

## Development

```bash
make install
make build
make cs-fix
make psalm
make test
make mutation
make release-check
```

## License

BSD-3-Clause. See [LICENSE.md](LICENSE.md).

# rasuvaeff/yii3-ab-testing-outbox

[![Stable Version](https://poser.pugx.org/rasuvaeff/yii3-ab-testing-outbox/v/stable)](https://packagist.org/packages/rasuvaeff/yii3-ab-testing-outbox)
[![Total Downloads](https://poser.pugx.org/rasuvaeff/yii3-ab-testing-outbox/downloads)](https://packagist.org/packages/rasuvaeff/yii3-ab-testing-outbox)
[![Build](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions/workflows/build.yml/badge.svg)](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions)
[![Static analysis](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/rasuvaeff/yii3-ab-testing-outbox/actions)
[![Psalm Level](https://shepherd.dev/github/rasuvaeff/yii3-ab-testing-outbox/level.svg)](https://shepherd.dev/github/rasuvaeff/yii3-ab-testing-outbox)
[![License](https://poser.pugx.org/rasuvaeff/yii3-ab-testing-outbox/license)](https://packagist.org/packages/rasuvaeff/yii3-ab-testing-outbox)
[English version](README.md)

Отправляет события [`rasuvaeff/yii3-ab-testing`](https://github.com/rasuvaeff/yii3-ab-testing)
в [`rasuvaeff/outbox`](https://github.com/rasuvaeff/outbox): конверсия пишется в
транзакции заказа, поэтому не бывает заказа без его конверсии и конверсии без её
заказа. Пакет связывает в контейнере
[`rasuvaeff/ab-testing-outbox`](https://github.com/rasuvaeff/ab-testing-outbox),
другого собственного API у него нет.

> Используете ИИ-ассистента? В [llms.txt](llms.txt) — краткий справочник по API, который можно передать модели.
> В проектах с Composer-плагином [llm/skills](https://github.com/roxblnfk/skills) при установке в `.agents/skills/` появляется и скилл пакета.

## Требования

- PHP 8.3 – 8.6, 64-битный
- `rasuvaeff/ab-testing` ^0.2, `rasuvaeff/ab-testing-outbox` ^0.2
- `rasuvaeff/outbox` ^1.0 и его хранилище в контейнере, например
  `rasuvaeff/yii3-outbox-db`
- часы PSR-20: `Psr\Clock\ClockInterface` связывает приложение, они нужны `Outbox`
- в приложении — `rasuvaeff/yii3-ab-testing` ^3.1

## Установка

```bash
composer require rasuvaeff/yii3-ab-testing-outbox rasuvaeff/yii3-outbox-db
```

## Использование

Пакет связывает `EventTracker`. Если вы связывали его сами, уберите эту строку, а
`AbTesting` и `Experiments` используйте как раньше:

```php
$db->transaction(function () use ($orders, $order, $abTesting, $receipt): void {
    $orders->markPaid($order);
    $abTesting->convert($receipt, 'purchase', key: $order->number, value: $total, occurredAt: $order->paidAt);
});
```

| Событие | Тип сообщения |
|---|---|
| Показ | `ab.exposure.v1` |
| Конверсия | `ab.conversion.v1` |
| Возврат | `ab.refund.v1` |

### Показы и транзакции

`yii3-outbox-db` с параметром `require_transaction` отказывает в записи вне транзакции.
Показ записывается при просмотре страницы, где её обычно нет, поэтому откройте её:

```php
$exposure = $db->transaction(static fn (): ?ExposureEvent => $experiments->expose($assignment));
```

Без этого параметра показ — одна вставка, и делать ничего не нужно.

### Когда outbox не работает

| `failSafeExposures` | Показ | Конверсия, возврат |
|---|---|---|
| `false`, по умолчанию | Исключение | Исключение |
| `true` | Попадает в PSR-3-журнал, страница живёт | Исключение: без события заказ сохранять нельзя |

Не включайте его для показов внутри транзакции PostgreSQL: неудавшийся запрос уже
сломал транзакцию.

### В ClickHouse

Таблицы, маршруты и отчёт — в `rasuvaeff/ab-testing-clickhouse`, сообщения доставляет
`rasuvaeff/yii3-outbox-clickhouse`:

```php
// config/common/params.php
use Rasuvaeff\AbTesting\ClickHouse\AnalyticsSchema;

return [
    'rasuvaeff/yii3-outbox-clickhouse' => [
        'routes' => (new AnalyticsSchema())->routes(),
    ],
];
```

### Параметры

| Параметр | По умолчанию | Что значит |
|---|---|---|
| `failSafeExposures` | `false` | См. выше. Нужен `LoggerInterface` в контейнере |

## Безопасность

- В сообщении лежат идентификатор участника и атрибуты из `dimensions` как есть.
  Используйте внутренние идентификаторы, не почту и не телефон.
- Они остаются и в доставленных сообщениях: удаляйте их со временем командой
  `./yii outbox:purge` из `yii3-outbox-db`.

## Примеры

См. [examples/](examples/README.md).

## Разработка

```bash
make install
make build
make cs-fix
make psalm
make test
make mutation
make release-check
```

## Лицензия

BSD-3-Clause. См. [LICENSE.md](LICENSE.md).

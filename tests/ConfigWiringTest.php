<?php

declare(strict_types=1);

namespace Rasuvaeff\Yii3AbTestingOutbox\Tests;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Rasuvaeff\AbTesting\AbTesting;
use Rasuvaeff\AbTesting\ConfigExperimentProvider;
use Rasuvaeff\AbTesting\Event\ConversionValue;
use Rasuvaeff\AbTesting\ExperimentProvider;
use Rasuvaeff\AbTesting\Outbox\OutboxTracker;
use Rasuvaeff\AbTesting\Tracking\EventTracker;
use Rasuvaeff\Outbox\InMemoryStorage;
use Rasuvaeff\Outbox\Outbox;
use Rasuvaeff\Outbox\OutboxMessage;
use Rasuvaeff\Outbox\StorageInterface;
use Rasuvaeff\Yii3AbTestingOutbox\Tests\Support\BrokenStorage;
use Rasuvaeff\Yii3AbTestingOutbox\TrackerFactory;
use RuntimeException;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;
use Yiisoft\Di\BuildingException;
use Yiisoft\Di\Container;
use Yiisoft\Di\ContainerConfig;
use Yiisoft\Test\Support\Clock\StaticClock;
use Yiisoft\Test\Support\Container\SimpleContainer;
use Yiisoft\Test\Support\Log\SimpleLogger;

/**
 * `config/` of this package together with that of `yii3-ab-testing`, in a real container.
 */
#[Test]
#[Covers(TrackerFactory::class)]
final class ConfigWiringTest
{
    public function everyEventBecomesAMessage(): void
    {
        $storage = new InMemoryStorage();
        $abTesting = $this->container([StorageInterface::class => $storage])->get(AbTesting::class);
        $receipt = $abTesting->expose($abTesting->assign('checkout', 'user-1'))?->receipt();
        Assert::notNull($receipt);
        $abTesting->convert($receipt, 'purchase', key: 'order-1');
        $abTesting->refund('order-1', 'refund-1', new ConversionValue(500, 'EUR'));

        Assert::same(
            array_map(static fn(OutboxMessage $message): string => $message->getType(), $storage->findPending()),
            ['ab.exposure.v1', 'ab.conversion.v1', 'ab.refund.v1'],
        );
    }

    public function anExposureThatCannotBeRecordedIsAnError(): void
    {
        $abTesting = $this->container([StorageInterface::class => new BrokenStorage()])->get(AbTesting::class);
        Expect::exception(RuntimeException::class)->withMessage('No database');

        $abTesting->expose($abTesting->assign('checkout', 'user-1'));
    }

    public function withoutParamsAnErrorIsNotHidden(): void
    {
        $outbox = new Outbox(new InMemoryStorage(), new StaticClock(new DateTimeImmutable()));

        Assert::instanceOf((new TrackerFactory($outbox, new SimpleContainer()))->create([]), OutboxTracker::class);
    }

    public function anExposureThatCannotBeRecordedGoesToTheLogWhenToldSo(): void
    {
        $logger = new SimpleLogger();
        $abTesting = $this->container(
            [StorageInterface::class => new BrokenStorage(), LoggerInterface::class => $logger],
            ['failSafeExposures' => true],
        )->get(AbTesting::class);

        Assert::null($abTesting->expose($abTesting->assign('checkout', 'user-1')));
        Assert::same(array_column($logger->getMessages(), 'message'), ['A/B exposure was not recorded']);
    }

    /**
     * @param array<string, mixed> $params
     */
    #[DataProvider('wrongParamsProvider')]
    public function namesAWrongParam(array $params, string $message): void
    {
        Expect::exception(BuildingException::class)->withMessageContaining($message);

        $this->container([StorageInterface::class => new InMemoryStorage()], $params)->get(EventTracker::class);
    }

    public static function wrongParamsProvider(): iterable
    {
        yield 'misspelt' => [
            ['failSafe' => true],
            'Params "rasuvaeff/yii3-ab-testing-outbox" must be an array with the key "failSafeExposures" only',
        ];
        yield 'text' => [
            ['failSafeExposures' => 'false'],
            'Param "rasuvaeff/yii3-ab-testing-outbox.failSafeExposures" must be a boolean, got string',
        ];
    }

    /**
     * @param array<class-string, mixed> $bindings of the application
     * @param array<string, mixed> $own
     */
    private function container(array $bindings, array $own = []): Container
    {
        $params = require __DIR__ . '/../config/params.php';
        $params['rasuvaeff/yii3-ab-testing-outbox'] = [...$params['rasuvaeff/yii3-ab-testing-outbox'], ...$own];
        $params['rasuvaeff/yii3-ab-testing'] = [
            'experiments' => ['checkout' => ['variants' => ['control' => 50, 'green' => 50], 'fallbackVariant' => 'control']],
        ];
        $definitions = static fn(string $package, array $params): array => require $package . '/config/di.php';

        return new Container(ContainerConfig::create()->withDefinitions([
            ...$definitions(__DIR__ . '/../vendor/rasuvaeff/yii3-ab-testing', $params),
            ...$definitions(__DIR__ . '/..', $params),
            ExperimentProvider::class => ConfigExperimentProvider::class,
            ClockInterface::class => new StaticClock(new DateTimeImmutable('2026-12-29 12:00:00 UTC')),
            ...$bindings,
        ]));
    }
}

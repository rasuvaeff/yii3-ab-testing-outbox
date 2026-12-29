<?php

declare(strict_types=1);

namespace Rasuvaeff\Yii3AbTestingOutbox;

use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Rasuvaeff\AbTesting\Outbox\OutboxTracker;
use Rasuvaeff\AbTesting\Tracking\EventTracker;
use Rasuvaeff\AbTesting\Tracking\FailSafeExposureTracker;
use Rasuvaeff\Outbox\Outbox;

/**
 * @internal
 */
final readonly class TrackerFactory
{
    private const string ROOT = 'rasuvaeff/yii3-ab-testing-outbox';

    public function __construct(
        private Outbox $outbox,
        private ContainerInterface $container,
    ) {}

    /**
     * A misspelt param is an error: it would leave the page to fail together with the outbox.
     */
    public function create(mixed $params): EventTracker
    {
        $tracker = new OutboxTracker($this->outbox);

        if (!self::failSafe($params)) {
            return $tracker;
        }

        /** @var LoggerInterface $logger */
        $logger = $this->container->get(LoggerInterface::class);

        return new FailSafeExposureTracker($tracker, $logger);
    }

    private static function failSafe(mixed $params): bool
    {
        if (!\is_array($params) || array_diff(array_keys($params), ['failSafeExposures']) !== []) {
            throw new InvalidArgumentException(
                sprintf('Params "%s" must be an array with the key "failSafeExposures" only', self::ROOT),
            );
        }

        return match ($params['failSafeExposures'] ?? false) {
            true => true,
            false => false,
            default => throw new InvalidArgumentException(
                sprintf('Param "%s.failSafeExposures" must be a boolean, got %s', self::ROOT, get_debug_type($params['failSafeExposures'])),
            ),
        };
    }
}

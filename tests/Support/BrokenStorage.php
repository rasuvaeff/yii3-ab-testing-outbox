<?php

declare(strict_types=1);

namespace Rasuvaeff\Yii3AbTestingOutbox\Tests\Support;

use DateTimeImmutable;
use Rasuvaeff\Outbox\OutboxMessage;
use Rasuvaeff\Outbox\StorageInterface;
use RuntimeException;

final class BrokenStorage implements StorageInterface
{
    #[\Override]
    public function claimReady(
        DateTimeImmutable $now,
        array $readyThresholds,
        int $maxAttempts,
        array $types = [],
        int $limit = 1000,
    ): never {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function save(OutboxMessage $message): never
    {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function saveBatch(array $messages): never
    {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function findPending(array $types = [], int $limit = 1000): never
    {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function release(OutboxMessage $message): never
    {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function markPublished(OutboxMessage $message): never
    {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function markPublishedBatch(array $messages): never
    {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function markFailed(OutboxMessage $message): never
    {
        throw new RuntimeException('No database');
    }

    #[\Override]
    public function getById(string $id): never
    {
        throw new RuntimeException('No database');
    }
}

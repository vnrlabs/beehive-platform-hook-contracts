<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformHookContracts;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use VnrLabs\Beehive\PlatformContracts\ActorReference;
use VnrLabs\Beehive\PlatformContracts\CorrelationId;
use VnrLabs\Beehive\PlatformContracts\RequestId;

final readonly class HookContext
{
    public DateTimeImmutable $occurredAt;

    /** @var array<string, mixed> */
    public array $metadata;

    public function __construct(
        public string $operationId,
        DateTimeImmutable $occurredAt,
        public ?RequestId $requestId = null,
        public ?CorrelationId $correlationId = null,
        public ?ActorReference $actor = null,
        public ?string $tenantId = null,
        public ?string $locale = null,
        array $metadata = [],
    ) {
        if (trim($operationId) === '' || strlen($operationId) > 256
            || ($locale !== null && (strlen($locale) > 64 || ! preg_match('/\A[a-zA-Z]{2,8}(?:[-_][a-zA-Z0-9]{1,8})*\z/', $locale)))
            || ($tenantId !== null && (trim($tenantId) === '' || strlen($tenantId) > 256))) {
            throw new InvalidArgumentException('platform-hook-contracts::exceptions.invalid_context');
        }

        foreach (array_keys($metadata) as $key) {
            if (! is_string($key) || ! preg_match('/\A[a-zA-Z][a-zA-Z0-9_-]*(?:\.[a-zA-Z][a-zA-Z0-9_-]*)+\z/', $key)) {
                throw new InvalidArgumentException('platform-hook-contracts::exceptions.invalid_context');
            }
        }

        $this->occurredAt = DateTimeImmutable::createFromInterface($occurredAt)->setTimezone(new DateTimeZone('UTC'));
        $this->metadata = new HookArguments($metadata)->all();
    }
}

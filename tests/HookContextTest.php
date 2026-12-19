<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformContracts\ActorReference;
use VnrLabs\Beehive\PlatformContracts\CorrelationId;
use VnrLabs\Beehive\PlatformContracts\RequestId;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;

final class HookContextTest extends TestCase
{
    public function test_http_and_background_context_keep_distinct_optional_identity(): void
    {
        $time = new DateTimeImmutable('2026-12-09T13:00:00+01:00');
        $actor = new ActorReference('user', '7');
        $request = new RequestId('A1');
        $correlation = new CorrelationId('C1');
        $context = new HookContext('OP-42', $time, $request, $correlation, $actor, 'tenant-7', 'en-GB');

        self::assertSame('OP-42', $context->operationId);
        self::assertSame('tenant-7', $context->tenantId);
        self::assertSame('en-GB', $context->locale);
        self::assertEquals($time, $context->occurredAt);
        self::assertSame('UTC', $context->occurredAt->getTimezone()->getName());
        self::assertSame($actor, $context->actor);
        self::assertSame($request, $context->requestId);
        self::assertSame($correlation, $context->correlationId);

        $job = new HookContext('OP-42', $time, correlationId: $correlation);
        self::assertNull($job->actor);
        self::assertNull($job->locale);
        self::assertNull($job->tenantId);
        self::assertNull($job->requestId);
        self::assertSame($correlation, $job->correlationId);
        $this->expectException(Error::class);
        $context->operationId = 'different';
    }

    public function test_metadata_is_a_detached_namespaced_snapshot(): void
    {
        $channel = 'browser';
        $context = new HookContext('OP-42', new DateTimeImmutable, metadata: [
            'reports.origin' => ['channel' => &$channel],
        ]);
        $channel = 'modified';
        self::assertSame(['reports.origin' => ['channel' => 'browser']], $context->metadata);
        self::assertNull($context->actor);
        self::assertNull($context->tenantId);
        self::assertNull($context->requestId);
        self::assertNull($context->correlationId);

        $this->expectException(InvalidArgumentException::class);
        new HookContext('OP-42', new DateTimeImmutable, metadata: ['origin' => 'browser']);
    }

    public function test_blank_operation_is_safely_rejected(): void
    {
        $this->expectExceptionMessage('platform-hook-contracts::exceptions.invalid_context');
        new HookContext('  ', new DateTimeImmutable);
    }
}

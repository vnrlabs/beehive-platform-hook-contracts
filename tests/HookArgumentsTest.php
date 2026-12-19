<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformContracts\ActorReference;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;

final class HookArgumentsTest extends TestCase
{
    public function test_detaches_named_snapshots_and_distinguishes_null_from_missing(): void
    {
        $value = 'before';
        $actor = new ActorReference('user', '42');
        $input = ['metadata' => ['nested' => [&$value]], 'cleared' => null, 'actor' => $actor];
        $arguments = new HookArguments($input);
        $value = 'after';
        self::assertSame(['nested' => ['before']], $arguments->get('metadata'));
        self::assertSame($actor, $arguments->get('actor'));
        self::assertTrue($arguments->has('cleared'));
        self::assertNull($arguments->get('cleared', 'default'));
        self::assertFalse($arguments->has('missing'));
        self::assertSame('default', $arguments->get('missing', 'default'));
    }

    public function test_empty_arguments_and_supported_bounds(): void
    {
        self::assertSame([], (new HookArguments)->all());
        self::assertSame(65536, strlen(new HookArguments(['text' => str_repeat('a', 65536)])->get('text')));
        self::assertCount(2047, new HookArguments(['items' => array_fill(0, 2047, null)])->get('items'));
    }

    public function test_resource_is_rejected(): void
    {
        $resource = fopen('php://memory', 'r+');
        try {
            $this->expectException(InvalidArgumentException::class);
            new HookArguments(['stream' => $resource]);
        } finally {
            fclose($resource);
        }
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_fields_are_rejected(array $values): void
    {
        $this->expectExceptionMessage('platform-hook-contracts::exceptions.invalid_arguments');
        new HookArguments($values);
    }

    public static function invalidFields(): iterable
    {
        yield [['invalid key' => 'any']];
        yield [['object' => new stdClass]];
        yield [['callback' => static fn () => null]];
        yield [['number' => INF]];
        yield [['callback' => [DateTimeImmutable::class, 'createFromInterface']]];
        yield [['text' => str_repeat('a', 65537)]];
        yield [['items' => array_fill(0, 2048, null)]];
        $nested = null;
        for ($i = 0; $i < 17; $i++) {
            $nested = [$nested];
        }
        yield [['nested' => $nested]];
    }
}

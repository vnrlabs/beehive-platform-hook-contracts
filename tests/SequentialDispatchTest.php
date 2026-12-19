<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformHookContracts\FilterHook;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;

require_once __DIR__.'/Fixtures/FixtureDispatcher.php';

final class SequentialDispatchTest extends TestCase
{
    public function test_filters_thread_values_and_keep_empty_chains_unchanged(): void
    {
        $fixture = self::dispatcher();
        $original = new stdClass;
        self::assertNull($fixture->doAction('a'));
        self::assertSame($original, $fixture->applyFilters('a', $original));
        $seen = [];
        $fixture->registerFilter('App.ready', static function (int $input) use (&$seen): int {
            $seen[] = $input;

            return $input - 100;
        }, 5);
        $fixture->registerFilter('App.ready', static function (int $input) use (&$seen): float {
            $seen[] = $input;

            return $input * 0.9;
        });
        self::assertSame(810.0, $fixture->applyFilters('App.ready', 1000));
        self::assertSame([1000, 900], $seen);
        self::assertSame(1000, $fixture->applyFilters('app.ready', 1000));
        self::assertSame(1000, $fixture->applyFilters('app.ready.v1', 1000));

        $this->expectException(InvalidArgumentException::class);
        $fixture->doAction('');
    }

    public function test_handler_failure_propagates_unchanged_and_stops_later_handlers(): void
    {
        $fixture = self::dispatcher();
        $failure = new RuntimeException('Fixture handler failure.');
        $fixture->registerFilter('report', static fn (int $value): int => $value + 1);
        $fixture->registerFilter('report', static fn () => throw $failure);
        $lateCalls = 0;
        $fixture->registerFilter('report', static function () use (&$lateCalls): void {
            $lateCalls++;
        });

        try {
            $fixture->applyFilters('report', 10);
            self::fail('Expected the handler failure to propagate.');
        } catch (RuntimeException $caught) {
            self::assertSame($failure, $caught);
        }
        self::assertSame(0, $lateCalls);

        $this->expectException(InvalidArgumentException::class);
        $fixture->registerFilter('report', new stdClass);
    }

    public function test_fixture_orders_priorities_and_preserves_discovery_order_on_ties(): void
    {
        $fixture = self::dispatcher();
        foreach (['class-one', 'class-two'] as $label) {
            $fixture->registerFilter('ordered', new readonly class($label) implements FilterHook
            {
                public function __construct(private string $label) {}

                public function priority(): int
                {
                    return 10;
                }

                public function handle(mixed $value, mixed ...$args): mixed
                {
                    return [...$value, $this->label];
                }
            });
        }
        $fixture->registerFilter('ordered', static fn (array $value): array => [...$value, 'callback-one']);
        $fixture->registerFilter('ordered', static fn (array $value): array => [...$value, 'callback-two']);
        $fixture->registerFilter('ordered', static fn (array $value): array => [...$value, 'earliest'], 5);
        self::assertSame(
            ['earliest', 'callback-one', 'callback-two', 'class-one', 'class-two'],
            $fixture->applyFilters('ordered', []),
        );
    }

    private static function dispatcher(): FixtureDispatcher
    {
        return new FixtureDispatcher(static fn () => new HookContext('fixture', new DateTimeImmutable));
    }
}

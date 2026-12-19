<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

require_once __DIR__.'/Fixtures/FixtureDispatcher.php';

final class HookDispatcherTest extends TestCase
{
    #[DataProvider('invocations')]
    public function test_both_operations_normalize_once_and_pass_the_exact_handler_tuple(string $operation): void
    {
        $defaultContext = new HookContext('default', new DateTimeImmutable);
        $explicitContext = new HookContext('explicit', new DateTimeImmutable);
        $explicitArguments = new HookArguments(['name' => 'fixture']);
        $created = 0;
        $seen = [];
        $dispatcher = new FixtureDispatcher(static function () use (&$created, $defaultContext): HookContext {
            $created++;

            return $defaultContext;
        });
        $record = static function (HookContext $context, HookArguments $arguments) use (&$seen): void {
            $seen[] = [$context, $arguments];
        };
        for ($i = 0; $i < 2; $i++) {
            if ($operation === 'doAction') {
                $dispatcher->registerAction('Fixture', $record);
            } else {
                $dispatcher->registerFilter('Fixture', static function ($value, HookContext $context, HookArguments $arguments) use ($record) {
                    $record($context, $arguments);

                    return $value + 1;
                });
            }
        }

        $base = $operation === 'doAction' ? ['Fixture'] : ['Fixture', 10];
        $expected = $operation === 'doAction' ? null : 12;
        self::assertSame($expected, $dispatcher->$operation(...$base));
        self::assertSame($expected, $dispatcher->$operation(...[...$base, null, null]));
        self::assertSame($expected, $dispatcher->$operation(...[...$base, $explicitArguments, $explicitContext]));
        self::assertSame(2, $created);
        self::assertCount(6, $seen);
        foreach (array_slice($seen, 0, 4) as [$context, $arguments]) {
            self::assertSame($defaultContext, $context);
            self::assertSame([], $arguments->all());
        }
        self::assertSame($seen[0][1], $seen[1][1]);
        self::assertSame($seen[2][1], $seen[3][1]);
        self::assertSame([$explicitContext, $explicitArguments], $seen[4]);
        self::assertSame([$explicitContext, $explicitArguments], $seen[5]);
    }

    #[DataProvider('invocations')]
    public function test_dispatcher_signatures_match_the_approved_api(string $operation): void
    {
        $method = new ReflectionMethod(HookDispatcher::class, $operation);
        $signature = [];
        foreach ($method->getParameters() as $parameter) {
            $signature[] = [$parameter->getName(), (string) $parameter->getType(), $parameter->isDefaultValueAvailable()];
            if ($parameter->isDefaultValueAvailable()) {
                self::assertNull($parameter->getDefaultValue());
            }
        }

        $expected = [['name', 'string', false]];
        if ($operation === 'applyFilters') {
            $expected[] = ['value', 'mixed', false];
        }
        $expected[] = ['arguments', '?'.HookArguments::class, true];
        $expected[] = ['context', '?'.HookContext::class, true];
        self::assertSame($expected, $signature);
        self::assertSame($operation === 'doAction' ? 'void' : 'mixed', (string) $method->getReturnType());
    }

    public static function invocations(): iterable
    {
        yield ['doAction'];
        yield ['applyFilters'];
    }
}

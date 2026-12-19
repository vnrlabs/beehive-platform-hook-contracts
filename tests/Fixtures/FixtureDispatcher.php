<?php

declare(strict_types=1);

use VnrLabs\Beehive\PlatformHookContracts\ActionHook;
use VnrLabs\Beehive\PlatformHookContracts\FilterHook;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

/** Plain PHP fixture for the example and contract checks. */
final class FixtureDispatcher implements HookDispatcher
{
    private array $actions = [];

    private array $filters = [];

    public function __construct(private readonly Closure $createContext) {}

    public function registerAction(string $name, mixed $handler, int $priority = 10): void
    {
        $this->checkName($name);
        if (! is_callable($handler) && ! $handler instanceof ActionHook) {
            throw new InvalidArgumentException('Invalid fixture action.');
        }

        $this->actions[$name][] = $handler instanceof ActionHook
            ? [$handler->priority(), true, $handler->handle(...)]
            : [$priority, false, $handler];
    }

    public function registerFilter(string $name, mixed $handler, int $priority = 10): void
    {
        $this->checkName($name);
        if (! is_callable($handler) && ! $handler instanceof FilterHook) {
            throw new InvalidArgumentException('Invalid fixture filter.');
        }

        $this->filters[$name][] = $handler instanceof FilterHook
            ? [$handler->priority(), true, $handler->handle(...)]
            : [$priority, false, $handler];
    }

    public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void
    {
        $this->checkName($name);
        $arguments ??= new HookArguments;
        $context ??= ($this->createContext)();

        foreach (self::ordered($this->actions[$name] ?? []) as $callback) {
            $callback($context, $arguments);
        }
    }

    public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
    {
        $this->checkName($name);
        $arguments ??= new HookArguments;
        $context ??= ($this->createContext)();

        foreach (self::ordered($this->filters[$name] ?? []) as $callback) {
            $value = $callback($value, $context, $arguments);
        }

        return $value;
    }

    private function checkName(string $name): void
    {
        if ($name === '') {
            throw new InvalidArgumentException('Empty fixture hook name.');
        }
    }

    /** Callbacks precede tagged classes at the same priority; each group is stable. */
    private static function ordered(array $entries): array
    {
        usort($entries, static fn (array $left, array $right): int => [$left[0], $left[1]] <=> [$right[0], $right[1]]);

        return array_column($entries, 2);
    }
}

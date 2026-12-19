<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformHookContracts;

/**
 * Implementations normalize missing arguments and context before invoking handlers.
 * Names are non-empty and case sensitive. Handlers run in ascending priority.
 * Exceptions propagate immediately, and a filter with no handlers returns its input.
 */
interface HookDispatcher
{
    public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void;

    public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed;
}

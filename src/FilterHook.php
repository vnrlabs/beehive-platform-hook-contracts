<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformHookContracts;

interface FilterHook
{
    public function priority(): int;

    /** @param mixed ...$args Invocation tuple: HookContext followed by HookArguments. */
    public function handle(mixed $value, mixed ...$args): mixed;
}

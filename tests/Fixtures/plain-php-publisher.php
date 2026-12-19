<?php

declare(strict_types=1);

use VnrLabs\Beehive\PlatformHookContracts\ActionHook;
use VnrLabs\Beehive\PlatformHookContracts\FilterHook;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;

require_once __DIR__.'/FixtureDispatcher.php';

$publisher = static function (HookDispatcher $dispatcher): string {
    $context = new HookContext('OP-42', new DateTimeImmutable('2026-12-09T10:00:00Z'), locale: 'en');
    $args = new HookArguments(['name' => 'example']);

    $value = $dispatcher->applyFilters('reports.prepare.enrich.v1', 'Report', $args, $context);
    $dispatcher->doAction('reports.prepare.after.v1', $args, $context);

    return $value;
};

$events = [];
$action = new class($events) implements ActionHook
{
    public function __construct(private array &$events) {}

    public function priority(): int
    {
        return 10;
    }

    /** @param array{0: HookContext, 1: HookArguments} $args */
    public function handle(mixed ...$args): void
    {
        [$context, $arguments] = $args;
        $this->events[] = [$context->operationId, $arguments->get('name')];
    }
};
$filter = new class implements FilterHook
{
    public function priority(): int
    {
        return 20;
    }

    /** @param array{0: HookContext, 1: HookArguments} $args */
    public function handle(mixed $value, mixed ...$args): mixed
    {
        [, $arguments] = $args;

        return $value.' '.$arguments->get('name');
    }
};

$defaultContext = static fn () => new HookContext('OP-fixture', new DateTimeImmutable);
$installedFixtures = new FixtureDispatcher($defaultContext);
$installedFixtures->registerAction('reports.prepare.after.v1', $action);
$installedFixtures->registerFilter('reports.prepare.enrich.v1', $filter);
$emptyFixtures = new FixtureDispatcher($defaultContext);

if ($publisher($installedFixtures) !== 'Report example' || $publisher($emptyFixtures) !== 'Report' || $events !== [['OP-42', 'example']]) {
    throw new RuntimeException('Plain PHP hook contract walkthrough failed.');
}

$normalized = [];
$installedFixtures->registerAction('reports.defaults', static function (HookContext $context, HookArguments $arguments) use (&$normalized): void {
    $normalized[] = [$context->operationId, $arguments->all()];
});
$installedFixtures->doAction('reports.defaults');
$installedFixtures->doAction('reports.defaults', null, null);

if ($normalized !== [['OP-fixture', []], ['OP-fixture', []]]) {
    throw new RuntimeException('Expected the fixture to normalize absent and null invocation data.');
}

echo "Verified the publisher with two plain PHP dispatcher fixtures.\n";

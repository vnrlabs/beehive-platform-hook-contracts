# Beehive Hook Contracts

The `vnrlabs/platform-hook-contracts` Composer library targets PHP 8.5 and uses the `VnrLabs\Beehive\PlatformHookContracts` namespace. Platform Contracts is its only package dependency.

## Installation and checks

In a local development host, declare both package directories as Composer path repositories. Map their development versions to `1.x-dev` and explicitly allow those versions in the host while the libraries are untagged. The [consumer check](tests/install-consumer.sh) shows the complete manifest.

From the package directory on PHP 8.5, run:

```sh
composer validate --strict --no-check-lock
composer --working-dir=tests/ci test
```

The script verifies the runtime dependency graph and runs the [plain PHP publisher](tests/Fixtures/plain-php-publisher.php) with two fixture dispatchers before installing PHPUnit. The package owns no configuration, routes, permissions or persistent data. Renderer integrations can register `lang/` under the `platform-hook-contracts` translation namespace. The package ships an English exception catalog.

## Publishing and handling hooks

Publishers inject `HookDispatcher`:

```php
$hooks->doAction('reports.ready');
$title = $hooks->applyFilters('reports.title', 'Report', new HookArguments(['locale' => 'en']));
```

Names are case-sensitive nonempty strings. Namespaces and version suffixes are optional conventions. A publisher documents its named payload and expected filter values. Hosts may register callbacks during setup or discover tagged handler classes with constructor injection. Handlers receive a non-null `(HookContext, HookArguments)` tuple. Filters receive the current value before the tuple and return the next value. The dispatcher supplies empty immutable arguments and a default immutable context when they are omitted or null. An explicitly supplied context passes through unchanged.

The default priority convention is 10. Lower priorities run first. At a tie, callbacks run in registration order, then classes in tagged discovery order. A hook with no subscribers performs no action or returns the original filter input. An exception stops the chain and reaches the publisher. Invalid registrations and empty names are errors.

## Invocation values

Construct `HookContext` with a nonblank operation ID and a `DateTimeImmutable` timestamp. The instant is stored in UTC. Request ID, correlation ID, actor, tenant and locale are optional. Operation and tenant IDs are opaque strings of at most 256 bytes. Locale tags are at most 64 bytes. Use namespaced keys such as `reports.origin` for approved contextual metadata. The context snapshots its metadata and does not read host state.

`HookArguments::has()` distinguishes an explicit null from an absent field. `get()` uses its default only for absent fields. Arguments and context metadata admit detached arrays, null, finite scalars, immutable timestamps, and the shared ID, actor and principal DTOs. Argument names start with a letter and may contain letters, digits, dots, underscores or hyphens. Names and nested string keys are at most 128 bytes. Snapshots allow 2,048 value nodes, at most 16 nested array levels, and strings up to 65,536 bytes. Mutable objects, resources and callable objects or callable arrays are rejected. Strings are treated as data.

Exclude credentials, passwords, tokens and hashes from context, arguments, and filter values and results. Structural validation cannot detect secrets embedded in ordinary data. Owning packages enforce authorization, enrichment restrictions and other business rules through their own services and contracts.

## Runtime handoff

BRD 04 owns Laravel dispatch, host context defaults, handler discovery and execution. The standalone publisher and normative tests use fixtures only. Production registry, schema, policy reducers, and credential handling are outside the neutral package.

## Standalone CI

Run `composer --working-dir=tests/ci test` with PHP 8.5, Git and Composer. The test fixture fetches the pinned standalone dependencies into a temporary directory. Development aliases exist only in the clean consumer fixture. See [migration provenance](MIGRATION_PROVENANCE.md) for the original source revision.

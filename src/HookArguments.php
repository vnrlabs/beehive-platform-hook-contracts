<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\PlatformHookContracts;

use DateTimeImmutable;
use InvalidArgumentException;
use VnrLabs\Beehive\PlatformContracts\ActorReference;
use VnrLabs\Beehive\PlatformContracts\CorrelationId;
use VnrLabs\Beehive\PlatformContracts\PrincipalUser;
use VnrLabs\Beehive\PlatformContracts\RequestId;

final readonly class HookArguments
{
    /** @var array<string, mixed> */
    private array $fields;

    public function __construct(array $fields = [])
    {
        $snapshot = [];
        $nodes = 0;
        foreach ($fields as $key => $value) {
            if (! is_string($key) || ! preg_match('/\A[a-zA-Z][a-zA-Z0-9_.-]{0,127}\z/', $key)) {
                throw new InvalidArgumentException('platform-hook-contracts::exceptions.invalid_arguments');
            }

            $snapshot[$key] = self::snapshot($value, 0, $nodes);
        }
        $this->fields = $snapshot;
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->fields);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->has($name) ? $this->fields[$name] : $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->fields;
    }

    private static function snapshot(mixed $value, int $depth, int &$nodes): mixed
    {
        if (++$nodes > 2048 || $depth > 16) {
            throw new InvalidArgumentException('platform-hook-contracts::exceptions.invalid_arguments');
        }

        if (is_array($value) && ! is_callable($value)) {
            $snapshot = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && strlen($key) > 128) {
                    throw new InvalidArgumentException('platform-hook-contracts::exceptions.invalid_arguments');
                }
                $snapshot[$key] = self::snapshot($item, $depth + 1, $nodes);
            }

            return $snapshot;
        }

        if ($value instanceof DateTimeImmutable) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if ($value === null || is_bool($value) || is_int($value)
            || (is_float($value) && is_finite($value)) || (is_string($value) && strlen($value) <= 65536)
            || $value instanceof ActorReference || $value instanceof RequestId || $value instanceof CorrelationId
            || $value instanceof PrincipalUser) {
            return $value;
        }

        throw new InvalidArgumentException('platform-hook-contracts::exceptions.invalid_arguments');
    }
}

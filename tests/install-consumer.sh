#!/bin/sh
set -eu
package_dir=$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)
consumer_dir=$(mktemp -d)
trap 'rm -rf -- "$consumer_dir"' EXIT
cd "$consumer_dir"
php -r '
$package = $argv[1];
$manifest = json_decode(file_get_contents($package."/composer.json"), true, flags: JSON_THROW_ON_ERROR);
echo json_encode([
    "name" => "example/hook-consumer",
    "repositories" => [
        ["type" => "path", "url" => $package, "options" => ["versions" => ["vnrlabs/platform-hook-contracts" => "1.x-dev"]]],
        ["type" => "path", "url" => $argv[2]."/platform-contracts", "options" => ["versions" => ["vnrlabs/platform-contracts" => "1.x-dev"]]],
    ],
    "require" => ["vnrlabs/platform-hook-contracts" => "^1.0"],
    "minimum-stability" => "dev",
    "prefer-stable" => true,
    "require-dev" => $manifest["require-dev"],
], JSON_THROW_ON_ERROR);
' "$package_dir" "${BEEHIVE_TEST_DEPENDENCIES:?Run composer --working-dir=tests/ci test or point BEEHIVE_TEST_DEPENDENCIES to staged checkouts}" >composer.json

composer install --no-dev --no-interaction --no-progress
php <<'PHP'
<?php
$loader = require 'vendor/autoload.php';
$packages = Composer\InstalledVersions::getInstalledPackages();
sort($packages);
if ($packages !== ['example/hook-consumer', 'vnrlabs/platform-contracts', 'vnrlabs/platform-hook-contracts']
    || ! isset($loader->getPrefixesPsr4()['VnrLabs\\Beehive\\PlatformHookContracts\\'])) {
    throw new RuntimeException('Unexpected hook consumer dependencies or autoload mapping.');
}
echo "Verified standalone Hook Contracts installation.\n";
PHP
php -r 'require "vendor/autoload.php"; require $argv[1];' "$package_dir/tests/Fixtures/plain-php-publisher.php"
composer install --no-interaction --no-progress
vendor/bin/phpunit --fail-on-risky --bootstrap vendor/autoload.php "$package_dir/tests"

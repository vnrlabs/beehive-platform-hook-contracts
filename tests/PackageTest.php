<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PackageTest extends TestCase
{
    public function test_manifest_and_distribution_files_define_a_neutral_library(): void
    {
        $root = dirname(__DIR__);
        $manifest = json_decode(file_get_contents($root.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('vnrlabs/platform-hook-contracts', $manifest['name']);
        self::assertSame('library', $manifest['type']);
        self::assertSame(['php' => '~8.5.0', 'vnrlabs/platform-contracts' => '^1.0'], $manifest['require']);
        self::assertSame(['VnrLabs\\Beehive\\PlatformHookContracts\\' => 'src/'], $manifest['autoload']['psr-4']);
        self::assertArrayNotHasKey('repositories', $manifest);
        self::assertArrayNotHasKey('version', $manifest);
        foreach (['LICENSE', 'README.md', 'CHANGELOG.md'] as $file) {
            self::assertFileExists($root.'/'.$file);
        }
        self::assertTrue(is_executable($root.'/tests/install-consumer.sh'));
    }
}

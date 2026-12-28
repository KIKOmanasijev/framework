<?php

namespace Illuminate\Tests\Foundation\Bootstrap;

use Closure;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Component\Finder\Exception\AccessDeniedException;

use function dirname;
use function function_exists;

final class LoadConfigurationTest extends TestCase
{
    public function testLoadsBaseConfiguration(): void
    {
        $app = new Application();

        (new LoadConfiguration)->bootstrap($app);

        $this->assertSame('Laravel', $app['config']['app.name']);
    }

    public function testSetsEnvironmentResolver(): void
    {
        $app = new Application();
        $this->assertNull((new ReflectionClass($app))->getProperty('environmentResolver')->getValue($app));

        (new LoadConfiguration)->bootstrap($app);

        $this->assertInstanceOf(
            Closure::class,
            (new ReflectionClass($app))->getProperty('environmentResolver')->getValue($app)
        );
    }

    public function testDontLoadBaseConfiguration(): void
    {
        $app = new Application();
        $app->dontMergeFrameworkConfiguration();

        (new LoadConfiguration)->bootstrap($app);

        $this->assertNull($app['config']['app.name']);
    }

    public function testLoadsConfigurationInIsolation(): void
    {
        $app = new Application(__DIR__.'/../Fixtures');
        $app->useConfigPath(__DIR__.'/../Fixtures/config');

        (new LoadConfiguration)->bootstrap($app);

        $this->assertNull($app['config']['bar.foo']);
        $this->assertSame('bar', $app['config']['custom.foo']);
    }

    public function testConfigurationArrayKeysMatchLoadedFilenames(): void
    {
        $baseConfigPath = __DIR__.'/../../../config';
        $customConfigPath = __DIR__.'/../Fixtures/config';

        $app = new Application();
        $app->useConfigPath($customConfigPath);

        (new LoadConfiguration)->bootstrap($app);

        $this->assertEqualsCanonicalizing(
            array_keys($app['config']->all()),
            collect((new Filesystem)->files([
                $baseConfigPath,
                $customConfigPath,
            ]))->map(fn ($file) => $file->getBaseName('.php'))->unique()->values()->toArray()
        );
    }

    public function testNestedFilesAreLoadedWhileHiddenAndLinkedOnesAreHandledLikeTheFinderDoes(): void
    {
        $files = new Filesystem;
        $path = sys_get_temp_dir().'/laravel-config-'.bin2hex(random_bytes(6));

        try {
            foreach (['app.php', 'nested/deep/one.php', 'RCS/three.php', 'CVS/ignored.php', '.hidden/ignored.php', '.ignored.php', 'notes.txt'] as $file) {
                $files->ensureDirectoryExists(dirname($path.'/config/'.$file));
                $files->put($path.'/config/'.$file, '<?php return ["file" => "'.$file.'"];');
            }

            $files->ensureDirectoryExists($path.'/linked');
            $files->put($path.'/linked/two.php', '<?php return ["file" => "two"];');
            symlink($path.'/linked', $path.'/config/linked');
            symlink($path.'/linked/two.php', $path.'/config/two.php');

            $app = new Application($path);
            $app->dontMergeFrameworkConfiguration();
            (new LoadConfiguration)->bootstrap($app);

            $this->assertSame('app.php', $app['config']['app.file']);
            $this->assertSame('nested/deep/one.php', $app['config']['nested.deep.one.file']);
            $this->assertSame('two', $app['config']['two.file']);
            $this->assertNull($app['config']['linked']);
            $this->assertNull($app['config']['CVS']);
            $this->assertEqualsCanonicalizing(['RCS', 'app', 'nested', 'two'], array_keys($app['config']->all()));
        } finally {
            $files->deleteDirectory($path);
        }
    }

    public function testAnUnreadableDirectoryIsNotIgnored(): void
    {
        if (PHP_OS_FAMILY === 'Windows' || (function_exists('posix_geteuid') && posix_geteuid() === 0)) {
            $this->markTestSkipped('The directory would be readable.');
        }

        $files = new Filesystem;
        $path = sys_get_temp_dir().'/laravel-config-'.bin2hex(random_bytes(6));

        try {
            $files->ensureDirectoryExists($path.'/config/private');
            chmod($path.'/config/private', 0);

            $app = new Application($path);
            $app->dontMergeFrameworkConfiguration();

            $this->expectException(AccessDeniedException::class);

            (new LoadConfiguration)->bootstrap($app);
        } finally {
            chmod($path.'/config/private', 0755);
            $files->deleteDirectory($path);
        }
    }
}

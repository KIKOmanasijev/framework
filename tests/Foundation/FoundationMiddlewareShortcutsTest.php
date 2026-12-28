<?php

namespace Illuminate\Tests\Foundation;

use Illuminate\Container\Container;
use Illuminate\Foundation\Http\Middleware\Concerns\ExcludesPaths;
use Illuminate\Foundation\Http\Middleware\InvokeDeferredCallbacks;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Manager;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Illuminate\Support\defer;

final class FoundationMiddlewareShortcutsTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(null);

        parent::tearDown();
    }

    #[DataProvider('patterns')]
    public function testExcludedPathsMatchPathsAndUrls(string $pattern, bool $expected): void
    {
        $middleware = new class
        {
            use ExcludesPaths;

            public $except;

            public function excludes($request)
            {
                return $this->inExceptArray($request);
            }
        };

        $middleware->except = [$pattern];

        $this->assertSame($expected, $middleware->excludes(Request::create('https://example.com/api/users?page=1')));
    }

    public static function patterns(): array
    {
        return [
            ['api/*', true], ['/api/users', true], ['api', false], ['users', false], ['', false], ['*', true], ['*users', true],
            ['https://example.com/api/users', true], ['https://example.com/*', true], ['http*', true], ['http://*', false],
            ['https://example.com/api/users?page=1', true], ['https://example.com/api/users?page=2', false], ['*page=1', false],
        ];
    }

    #[DataProvider('strings')]
    public function testPatternsWithoutWildcardsMatchExactly($pattern, string $value, bool $ignoreCase, bool $expected): void
    {
        $this->assertSame($expected, Str::is($pattern, $value, $ignoreCase));
    }

    public static function strings(): array
    {
        return [
            ['foo', 'foo', false, true], ['foo', 'Foo', false, false], ['foo', 'Foo', true, true], ['foo', "foo\n", false, false],
            ['a.c', 'abc', false, false], [['x', 'f*'], 'foo', false, true], [['x', 'y'], 'foo', false, false], ['', '', false, true],
        ];
    }

    public function testDeferredCallbacksAreOnlyResolvedWhenUsed(): void
    {
        Container::setInstance($container = new Container);
        $container->scoped(DeferredCallbackCollection::class);

        (new InvokeDeferredCallbacks)->terminate(new Request, new Response);
        $this->assertFalse($container->resolved(DeferredCallbackCollection::class));

        $ran = 0;
        defer(function () use (&$ran): void {
            $ran++;
        });
        (new InvokeDeferredCallbacks)->terminate(new Request, new Response);

        $this->assertSame(1, $ran);
    }

    public function testManagersCreateDriversWithAndWithoutSeparators(): void
    {
        $manager = new class(new Container(['config' => []])) extends Manager
        {
            public function __construct($container)
            {
            }

            public function getDefaultDriver()
            {
                return 'fooBar';
            }

            public function createFooBarDriver()
            {
                return 'created';
            }
        };

        foreach ([null, 'fooBar', 'foobar', 'foo-bar', 'foo_bar', 'foo bar'] as $driver) {
            $this->assertSame('created', $manager->driver($driver));
        }
    }
}

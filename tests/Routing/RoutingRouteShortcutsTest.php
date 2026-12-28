<?php

namespace Illuminate\Tests\Routing;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Routing\CompiledRouteCollection;
use Illuminate\Routing\Route;
use Illuminate\Routing\RouteCollection;
use Illuminate\Routing\Router;
use Illuminate\Routing\SortedMiddleware;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\CompiledRoute;

final class RoutingRouteShortcutsTest extends TestCase
{
    public function testRoutesWithoutPlaceholdersOnlyHaveTheirDefaults(): void
    {
        $route = (new Route('GET', 'about', fn () => null))->defaults('page', 'about');
        $this->assertNull($route->getCompiled());

        $route->bind(Request::create('/about'));

        $this->assertSame(['page' => 'about'], $route->parameters());
        $this->assertSame(['page' => 'about'], $route->originalParameters());
        $this->assertInstanceOf(CompiledRoute::class, $route->getCompiled());
    }

    public function testRoutesWithoutPlaceholdersAreCompiledWhenTheCompiledRouteIsRead(): void
    {
        $route = (new Route('GET', 'about', fn () => null))->defaults('compiled', 'default');
        $this->assertFalse(isset($route->compiled));
        $this->assertNull($route->compiled);

        $route->bind(Request::create('/about'));

        $this->assertTrue(isset($route->compiled));
        $this->assertFalse(isset($route->missing));
        $this->assertInstanceOf(CompiledRoute::class, $compiled = $route->compiled);
        $this->assertSame('/about', $compiled->getStaticPrefix());

        $route->bind(Request::create('/about'));

        $this->assertSame($compiled, $route->compiled);
        $this->assertSame($compiled, (clone $route)->getCompiled());
    }

    public function testRoutesWithoutPlaceholdersCanBeSerializedAfterBinding(): void
    {
        $route = new Route('GET', 'about', ['uses' => 'Controller@method']);
        $route->bind(Request::create('/about'));
        $route->prepareForSerialization();

        $this->assertInstanceOf(CompiledRoute::class, unserialize(serialize($route))->compiled);
    }

    public function testDomainPlaceholdersAreStillBound(): void
    {
        $route = new Route('GET', 'about', ['domain' => '{account}.example.com', 'uses' => fn () => null]);
        $route->bind(Request::create('http://acme.example.com/about'));

        $this->assertSame(['account' => 'acme'], $route->parameters());
    }

    public function testPrioritiesDoNotApplyToParameters(): void
    {
        $this->assertSame(['third', 'second:x'], (new SortedMiddleware(['second:x', 'third'], ['third', 'second:x']))->all());
        $this->assertSame(['second:x', 'third'], (new SortedMiddleware(['second', 'third'], ['third', 'second:x']))->all());
    }

    public function testChildrenOfTheRouterMaySortAndResolveMiddleware(): void
    {
        $router = new class(new Dispatcher, new Container) extends Router
        {
            public $tenant = 'first';

            public function resolveMiddleware(array $middleware, array $excluded = [])
            {
                return [...parent::resolveMiddleware($middleware, $excluded), $this->tenant];
            }

            protected function sortMiddleware(Collection $middlewares)
            {
                return ['sorted', ...parent::sortMiddleware($middlewares)];
            }
        };

        $route = $router->get('/', ['middleware' => ['web'], 'uses' => fn () => null]);
        $this->assertSame(['sorted', 'web', 'first'], $router->gatherRouteMiddleware($route));

        $router->tenant = 'second';
        $this->assertSame(['sorted', 'web', 'second'], $router->gatherRouteMiddleware($route));
    }

    public function testGatheredMiddlewareFollowsChangesToTheRouter(): void
    {
        $router = new Router(new Dispatcher, new Container);
        $route = $router->get('/', ['middleware' => ['web', 'alias'], 'uses' => fn () => null]);

        $this->assertSame(['web', 'alias'], $router->gatherRouteMiddleware($route));

        $router->middlewareGroup('web', ['first', 'second']);
        $this->assertSame(['first', 'second', 'alias'], $router->gatherRouteMiddleware($route));

        $router->aliasMiddleware('alias', 'resolved');
        $this->assertSame(['first', 'second', 'resolved'], $router->gatherRouteMiddleware($route));

        $router->middlewarePriority = ['resolved', 'first'];
        $this->assertSame(['resolved', 'first', 'second'], $router->gatherRouteMiddleware($route));

        $route->withoutMiddleware('second');
        $this->assertSame(['resolved', 'first'], $router->gatherRouteMiddleware($route));
        $this->assertSame([], $router->gatherRouteMiddleware($router->get('other', fn () => null)));
    }

    public function testSortingUsesTheFirstPositionInThePriorityMap(): void
    {
        $this->assertSame(['a', 'b:1', 'c'], (new SortedMiddleware(['a', 'b', 'c', 'a'], ['c', 'b:1', 'a']))->all());
    }

    #[DataProvider('paths')]
    public function testCompiledRoutesMatchTheSamePathsAsBefore(string $uri, ?string $name): void
    {
        $router = new Router(new Dispatcher, $container = new Container);
        $routes = new RouteCollection;
        $routes->add((new Route('GET', '/', fn () => null))->name('home'));
        $routes->add((new Route('GET', 'about', fn () => null))->name('about'));
        $routes->add((new Route('GET', 'users/{user}', fn () => null))->name('user'));

        $compiled = $routes->compile();
        $collection = (new CompiledRouteCollection($compiled['compiled'], $compiled['attributes']))->setRouter($router)->setContainer($container);

        if ($name === null) {
            $this->expectException(NotFoundHttpException::class);
        }

        $this->assertSame($name, $collection->match(Request::create($uri))->getName());
    }

    public static function paths(): array
    {
        return [
            ['/', 'home'], ['/?a=/', 'home'], ['/about', 'about'], ['/about/', 'about'], ['/about/?a=1/', 'about'],
            ['/users/a%20b', 'user'], ['/users/1/', 'user'], ['/users', null], ['/missing', null], ['/about/missing', null],
        ];
    }

    public function testCompiledRoutesFollowAChangedRequestUri(): void
    {
        $routes = new RouteCollection;
        $routes->add((new Route('GET', 'new', fn () => null))->name('new'));
        $compiled = $routes->compile();
        $collection = (new CompiledRouteCollection($compiled['compiled'], $compiled['attributes']))
            ->setRouter(new Router(new Dispatcher, $container = new Container))->setContainer($container);

        $request = Request::create('/old');
        $this->assertSame('/old', $request->getPathInfo());
        $request->server->set('REQUEST_URI', '/new');

        $this->assertSame('new', $collection->match($request)->getName());
    }
}

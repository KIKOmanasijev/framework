<?php

namespace Illuminate\Tests\Routing;

use Illuminate\Contracts\Routing\ResponseFactory as ResponseFactoryContract;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Routing\RoutingServiceProvider;
use Mockery as m;
use PHPUnit\Framework\TestCase;

final class RoutingLazyResponseFactoryTest extends TestCase
{
    public function testTheViewFactoryAndRedirectorAreNotResolvedForJsonResponses(): void
    {
        $app = new Application;
        (new RoutingServiceProvider($app))->register();
        $app->bind(Factory::class, fn () => $this->fail('The view factory should not be resolved.'));
        $app->singleton('redirect', fn () => $this->fail('The redirector should not be resolved.'));

        $response = $app->make(ResponseFactoryContract::class)->json(['ok' => true]);

        $this->assertSame('{"ok":true}', $response->getContent());
    }

    public function testDependenciesAreResolvedOnce(): void
    {
        $resolved = 0;
        $view = m::mock(Factory::class);
        $view->shouldReceive('make')->twice()->andReturn(m::mock(View::class, ['render' => 'html']));

        $factory = ResponseFactory::resolvingUsing(function () use ($view, &$resolved) {
            $resolved++;

            return $view;
        }, fn () => m::mock(Redirector::class));

        $this->assertSame('html', $factory->view('page')->getContent());
        $this->assertSame('html', $factory->view('page')->getContent());
        $this->assertSame(1, $resolved);
    }

    public function testTheContainerMayBuildTheFactoryAndItsChildren(): void
    {
        $app = new Application;
        $app->instance(Factory::class, $view = m::mock(Factory::class));
        $app->instance(Redirector::class, $redirector = m::mock(Redirector::class));

        $child = new class($view, $redirector) extends ResponseFactory
        {
            public function dependencies()
            {
                return [$this->view, $this->redirector];
            }
        };

        $this->assertInstanceOf(ResponseFactory::class, $app->make(ResponseFactory::class));
        $this->assertSame([$view, $redirector], $app->make($child::class)->dependencies());
        $this->assertSame([$view, $redirector], $child::resolvingUsing(fn () => $view, fn () => $redirector)->dependencies());
    }

    public function testMacrosMayStillUseTheProperties(): void
    {
        $view = m::mock(Factory::class);
        $factory = ResponseFactory::resolvingUsing(fn () => $view, fn () => m::mock(Redirector::class));

        ResponseFactory::macro('viewFactory', function () {
            return isset($this->view) ? $this->view : null;
        });

        try {
            $this->assertSame($view, $factory->viewFactory());
        } finally {
            ResponseFactory::flushMacros();
        }
    }
}

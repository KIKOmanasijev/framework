<?php

namespace Illuminate\Tests\Foundation;

use Illuminate\Config\Repository;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Container\Container;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Providers\FoundationServiceProvider;
use Illuminate\Foundation\Support\Providers\EventServiceProvider;
use Illuminate\Queue\Events\JobAttempted;
use Illuminate\Support\Uri;
use Mockery as m;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class FoundationLazyProvidersTest extends TestCase
{
    protected function tearDown(): void
    {
        Container::setInstance(null);

        parent::tearDown();
    }

    public function testUrisUseTheUrlGeneratorOfTheContainerByDefault(): void
    {
        $resolver = new ReflectionProperty(Uri::class, 'urlGeneratorResolver');
        $previous = $resolver->getValue();
        $resolver->setValue(null, null);

        try {
            $url = m::mock(UrlGenerator::class);
            $url->shouldReceive('to')->once()->with('path')->andReturn('https://example.com/path');
            Container::setInstance(new Container)->instance('url', $url);

            $this->assertSame('https://example.com/path', Uri::to('path')->value());
        } finally {
            $resolver->setValue(null, $previous);
        }
    }

    public function testTheDeferHandlersListenToTheirEvents(): void
    {
        $app = new Application;
        $app['events'] = $events = new Dispatcher($app);

        (new class($app) extends FoundationServiceProvider
        {
            public function register()
            {
                $this->registerDeferHandler();
            }
        })->register();

        $this->assertTrue($events->hasListeners(CommandFinished::class));
        $this->assertTrue($events->hasListeners(JobAttempted::class));
    }

    public function testDiscoveredAndListedEventsAreRegistered(): void
    {
        $app = new Application;
        $app['config'] = new Repository;
        $app['files'] = new Filesystem;
        $app['events'] = $events = new Dispatcher($app);

        $app->register(new class($app) extends EventServiceProvider
        {
            protected $listen = ['event' => ['Listener@first', 'Listener@first', 'Listener@second']];

            public function shouldDiscoverEvents()
            {
                return false;
            }
        });
        $app->boot();

        $this->assertCount(2, $events->getRawListeners()['event']);
    }
}

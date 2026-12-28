<?php

namespace Illuminate\Tests\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\DatabaseTransactionsManager;
use Illuminate\Events\Dispatcher;
use Mockery as m;
use PHPUnit\Framework\TestCase;

final class EventsWithoutListenersTest extends TestCase
{
    public function testEventsWithoutListenersReturnNothing(): void
    {
        $dispatcher = new Dispatcher;
        $dispatcher->listen('other', fn (): string => 'other');

        $this->assertSame([], $dispatcher->dispatch('event', ['payload']));
        $this->assertSame([], $dispatcher->dispatch(new EventWithoutListeners));
        $this->assertNull($dispatcher->until('event'));
        $this->assertNull($dispatcher->until(new EventWithoutListeners));
    }

    public function testListenersOfInterfacesAndWildcardsAreCalled(): void
    {
        $dispatcher = new Dispatcher;
        $this->assertSame([], $dispatcher->dispatch(new EventWithoutListeners));

        $dispatcher->listen(EventWithoutListenersContract::class, fn (): string => 'interface');
        $this->assertSame(['interface'], $dispatcher->dispatch(new EventWithoutListeners));
        $this->assertSame(['interface'], $dispatcher->dispatch(EventWithoutListeners::class));

        $dispatcher->listen('Illuminate\\Tests\\Events\\EventWithout*', fn (): string => 'wildcard');
        $this->assertSame(['wildcard', 'interface'], $dispatcher->dispatch(new EventWithoutListeners));
    }

    public function testListenersMayBeAddedBeforeTheTransactionCommits(): void
    {
        $callbacks = [];
        $transactions = m::mock(DatabaseTransactionsManager::class);
        $transactions->shouldReceive('addCallback')->once()->andReturnUsing(function ($callback) use (&$callbacks) {
            $callbacks[] = $callback;
        });

        $dispatcher = (new Dispatcher)->setTransactionManagerResolver(fn () => $transactions);
        $called = false;

        $this->assertNull($dispatcher->dispatch(new EventAfterCommitWithoutListeners));

        $dispatcher->listen(EventAfterCommitWithoutListeners::class, function () use (&$called) {
            $called = true;
        });

        $callbacks[0]();

        $this->assertTrue($called);
    }

    public function testDispatchersWithTheirOwnListenersAreAsked(): void
    {
        $dispatcher = new class extends Dispatcher
        {
            public function getListeners($eventName)
            {
                return [fn (): string => 'custom'];
            }
        };

        $this->assertSame(['custom'], $dispatcher->dispatch('event'));
    }
}

class EventAfterCommitWithoutListeners implements ShouldDispatchAfterCommit
{
}

interface EventWithoutListenersContract
{
}

class EventWithoutListeners implements EventWithoutListenersContract
{
}

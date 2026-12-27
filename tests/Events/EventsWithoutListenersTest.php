<?php

namespace Illuminate\Tests\Events;

use Illuminate\Events\Dispatcher;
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

interface EventWithoutListenersContract
{
}

class EventWithoutListeners implements EventWithoutListenersContract
{
}

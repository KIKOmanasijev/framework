<?php

namespace Illuminate\Foundation\Http\Middleware;

use Closure;
use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Symfony\Component\HttpFoundation\Response;

class InvokeDeferredCallbacks
{
    /**
     * Handle the incoming request.
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    /**
     * Invoke the deferred callbacks.
     *
     * @return void
     */
    public function terminate(Request $request, Response $response)
    {
        $container = Container::getInstance();

        // If the collection was never resolved, nothing has been deferred either.
        if (! $container->resolved(DeferredCallbackCollection::class)) {
            return;
        }

        $container
            ->make(DeferredCallbackCollection::class)
            ->invokeWhen(fn ($callback): bool => $response->getStatusCode() < 400 || $callback->always);
    }
}

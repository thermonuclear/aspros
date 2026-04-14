<?php

use App\Events\OrderConfirmed;
use App\Listeners\ExportOrderListener;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withEvents(function (array $events): void {
        $events->listen(OrderConfirmed::class, ExportOrderListener::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

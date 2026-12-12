<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
        // 未登入被擋時導到登入頁；從排課／預約被導過來的會帶 from，登入頁才顯示對應提示
        $middleware->redirectGuestsTo(fn (Request $request) => match (true) {
            $request->is('courses', 'courses/*') => route('login', ['from' => 'courses']),
            $request->is('reservations', 'reservations/*') => route('login', ['from' => 'reservations']),
            default => route('login'),
        });
        // 部署在 Render 時，HTTPS 由前面的代理處理，要信任代理才會產生 https 網址
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [\App\Http\Middleware\DropArrayQuery::class, \App\Http\Middleware\EnsureAccountActive::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

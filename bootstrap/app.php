<?php

use App\Exceptions\CheckoutException;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['admin' => EnsureAdmin::class]);
        $middleware->web(append: [EnsureActiveUser::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Customer-facing checkout messages are shown as validation-style errors.
        $exceptions->render(function (CheckoutException $e, $request) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        });
    })
    ->booted(function () {
        // The site uses Bootstrap; Laravel's default pagination markup is Tailwind (renders giant arrows).
        Paginator::useBootstrapFive();

        // Auth forms: show a normal form error instead of a bare 429 page.
        $tooMany = fn (string $field) => fn (Request $request, array $headers) => back()
            ->withErrors([$field => 'Too many attempts. Please wait a minute and try again.'])
            ->withHeaders($headers);

        // Per account+IP stops password guessing on one account; per IP stops spraying many accounts.
        RateLimiter::for('login', function (Request $request) use ($tooMany) {
            $account = Str::lower((string) ($request->input('login') ?? $request->input('identifier')));

            return [
                Limit::perMinute(5)->by('login:'.$account.'|'.$request->ip())->response($tooMany('login')),
                Limit::perMinute(20)->by('login-ip:'.$request->ip())->response($tooMany('login')),
            ];
        });

        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(6)
            ->by('password-reset:'.$request->ip())
            ->response($tooMany('email')));
    })->create();

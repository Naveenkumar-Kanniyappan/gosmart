<?php

use App\Exceptions\CheckoutException;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['admin' => EnsureAdmin::class]);
        $middleware->web(append: [EnsureActiveUser::class]);
        $middleware->validateCsrfTokens(except: ['webhooks/razorpay']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Customer-facing checkout messages are shown as validation-style errors.
        $exceptions->render(function (CheckoutException $e, $request) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        });

        $exceptions->render(function (\Throwable $e, Request $request) {
            if (
                $request->expectsJson()
                || $e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof HttpResponseException
            ) {
                return null;
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $view = view()->exists('errors.'.$status) ? 'errors.'.$status : 'errors.http';
            $heading = match ($status) {
                400 => 'Bad request',
                401 => 'Sign in required',
                403 => 'Access denied',
                419 => 'Page expired',
                422 => 'Unable to process request',
                429 => 'Too many requests',
                503 => 'Service unavailable',
                default => $status >= 500 ? 'Server error' : 'Request error',
            };
            $message = match ($status) {
                400 => 'The request could not be understood. Please check it and try again.',
                401 => 'Please sign in before opening this page.',
                403 => 'You do not have permission to access this page.',
                419 => 'This page has expired. Go back, refresh the page, and try again.',
                422 => 'The request could not be processed. Check your information and try again.',
                429 => 'There have been too many requests. Please wait a moment and try again.',
                503 => 'The service is temporarily unavailable. Please try again shortly.',
                default => $status >= 500
                    ? 'We could not complete your request. Please try again in a moment.'
                    : 'The request could not be completed. Please return to the shop and try again.',
            };
            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->view($view, [
                'status' => $status,
                'heading' => $heading,
                'message' => $message,
            ], $status, $headers);
        });
    })
    ->booted(function () {
        // The site uses Bootstrap; Laravel's default pagination markup is Tailwind (renders giant arrows).
        Paginator::useBootstrapFive();

        // Auth forms: show a normal form error instead of a bare 429 page.
        $tooMany = fn (string $field) => function (Request $request, array $headers) use ($field) {
            $message = 'Too many attempts. Please wait a minute and try again.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'errors' => [$field => [$message]],
                ], 429, $headers);
            }

            return back()
                ->withErrors([$field => $message])
                ->withHeaders($headers);
        };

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

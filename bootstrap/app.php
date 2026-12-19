<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SetApiLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(SetApiLocale::class);
        $middleware->alias(['role' => EnsureRole::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($request->is('api/*') && app()->isLocale('ar') && $response instanceof JsonResponse
                && ! preg_match('/\p{Arabic}/u', (string) ($response->getData(true)['message'] ?? ''))) {
                $message = match ($response->getStatusCode()) {
                    401 => 'يرجى تسجيل الدخول أولاً.',
                    403 => 'ليس لديك صلاحية تنفيذ هذه العملية.',
                    404 => 'العنصر المطلوب غير موجود.',
                    405 => 'طريقة الطلب غير مسموحة.',
                    429 => 'محاولات كثيرة. يرجى الانتظار ثم المحاولة مجدداً.',
                    default => null,
                };
                if ($message !== null) {
                    $response->setData(['message' => $message]);
                }
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();

<?php

use App\Console\Commands\ResetAdminPasswordCommand;
use App\Console\Commands\ResetUserPasswordCommand;
use App\Services\Logs\AdminErrorLogger;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        ResetAdminPasswordCommand::class,
        ResetUserPasswordCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->reportable(function (Throwable $e): void {
            if (app()->runningUnitTests()) {
                return;
            }

            if ($e instanceof ValidationException) {
                return;
            }

            if ($e instanceof AuthenticationException) {
                return;
            }

            if ($e instanceof HttpExceptionInterface
                && $e->getStatusCode() < 500) {
                return;
            }

            if (AdminErrorLogger::isLoggingInfrastructureFailure($e)) {
                return;
            }

            AdminErrorLogger::fromThrowable($e);
        });
    })->create();

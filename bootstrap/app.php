<?php

use App\Exceptions\BookingConflictException;
use App\Exceptions\InvalidCredentialsException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(
            fn (Request $request) => $request->is('api','api/*') ? null : route('login')
        );

        $middleware->trimStrings(except: ['passwordConfirmation']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request, Throwable $e): bool =>
                $request->is('api', 'api/*')
                || $request->expectsJson()
        );

        $exceptions->respond(function (
            Response $response,
            Throwable $e,
            Request $request
        ): Response {
            $status = $response->getStatusCode();

            if (! $request->is('api', 'api/*') || $status < 400) {
                return $response;
            }

            if ($e instanceof ValidationException && $status === 422) {
                return response()->json([
                    'message' => $e->validator->errors()->first(),
                    'errors' => $e->errors(),
                ], 422);
            }

            $message = match ($status) {
                401 => $e instanceof InvalidCredentialsException
                    ? 'Invalid email or password.'
                    : 'Unauthenticated.',

                404 => 'Resource not found.',

                409 => $e instanceof BookingConflictException
                    ? $e->getMessage()
                    : 'Request conflict.',

                429 => 'Too many requests.',

                default => $status >= 500
                    ? 'Server error.'
                    : (Response::$statusTexts[$status] ?? 'Request failed.'),
            };

            $json = response()->json([
                'message' => $message,
            ], $status);

            foreach ([
                'Retry-After',
                'X-RateLimit-Limit',
                'X-RateLimit-Remaining',
                'X-RateLimit-Reset',
                'Allow',
                'WWW-Authenticate',
            ] as $header) {
                if ($response->headers->has($header)) {
                    $json->headers->set(
                        $header,
                        $response->headers->all($header)
                    );
                }
            }

            return $json;
        });
    })->create();

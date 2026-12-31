<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;

class InvalidCredentialsException extends Exception implements ShouldntReport
{
    public function render($request): JsonResponse
    {
        return response()->json([
            'message' => 'Invalid email or password',
        ], 401);
    }
}

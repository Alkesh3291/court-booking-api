<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'User registered successfully',
        ], 501);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return response()->json([
            'message' => 'User logged in successfully',
        ], 501);
    }
}

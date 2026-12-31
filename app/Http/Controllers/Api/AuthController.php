<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {}

    public function register(RegisterRequest $request): JsonResponse
    {
        return $this->respond(
            $this->authService->register(
                $request->safe()->only(['name', 'email', 'password'])
            ),
            'Customer registered successfully',
            201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return $this->respond(
            $this->authService->authenticate(
                $request->validated()
            ),
            'Customer logged in successfully',
            200
        );
    }

    private function respond(#[\SensitiveParameter] array $data, string $message, int $status): JsonResponse
    {
        return response()->json([
            'message' => $message,
            'data' => [
                'user' => new UserResource($data['user']),
                'token' => $data['token'],
                'tokenType' => 'Bearer'
            ],
        ], $status)->header('Cache-Control', 'no-store');
    }
}

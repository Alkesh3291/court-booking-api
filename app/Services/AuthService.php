<?php

namespace App\Services;

use App\Exceptions\InvalidCredentialsException;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function register(#[\SensitiveParameter] array $data): array
    {
        return DB::transaction(function () use ($data){
            try {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => Hash::make($data['password']),
                ]);
            } catch (UniqueConstraintViolationException $e) {
                $detail = $e->errorInfo[2] ?? '';

                if (!str_contains($detail, 'users_email_unique') && !str_contains($detail, 'users.email')) {
                    throw $e;
                }

                throw ValidationException::withMessages([
                    'email' => [
                        __('validation.unique', ['attribute' => 'email']),
                    ],
                ]);
            }
            return $this->issueToken($user);
        });
    }

    public function authenticate(#[\SensitiveParameter] array $data): array
    {
        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
           throw new InvalidCredentialsException();
        }

        return $this->issueToken($user);
    }

    private function issueToken(User $user): array
    {
        return [
            'user' => $user,
            'token' => $user->createToken('api')->plainTextToken,
        ];
    }
}

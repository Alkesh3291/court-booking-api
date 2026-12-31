<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\ApiTestCase;

class AuthenticationTest extends ApiTestCase
{
    public function test_registration_returns_a_usable_token(): void
    {
        $password = bin2hex(random_bytes(12));
        $r = $this->postJson('/api/register', ['name' => 'Sam', 'email' => 'sam@example.test', 'password' => $password, 'passwordConfirmation' => $password])
            ->assertCreated()->assertJsonPath('data.tokenType', 'Bearer')->assertJsonMissingPath('data.user.password');
        $this->assertTrue(Hash::check($password, User::sole()->password));
        $this->withToken($r->json('data.token'))->getJson('/api/bookings')->assertOk();
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $email = $this->customer()->email;
        $this->postJson('/api/register', ['name' => 'Sam', 'email' => $email, 'password' => 'test-only', 'passwordConfirmation' => 'test-only'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_registration(): void
    {
        $this->postJson('/api/register', ['email' => 'bad', 'password' => 'a', 'passwordConfirmation' => 'b'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password', 'passwordConfirmation']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_login_returns_a_usable_token(): void
    {
        $user = $this->customer();
        $r = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk()
            ->assertJsonPath('data.user.id', $user->id)->assertJsonMissingPath('data.user.password');
        $this->withToken($r->json('data.token'))->getJson('/api/bookings')->assertOk();
    }

    public function test_wrong_password_and_unknown_email_match(): void
    {
        foreach ([$this->customer()->email, 'unknown@example.test'] as $email) {
            $this->postJson('/api/login', ['email' => $email, 'password' => 'incorrect'])->assertUnauthorized()
                ->assertExactJson(['message' => 'Invalid email or password.']);
        }
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_protected_routes_require_tokens(): void
    {
        $this->get('/api/bookings')->assertUnauthorized();
        $this->postJson('/api/bookings/1/cancel')->assertUnauthorized();
    }
}

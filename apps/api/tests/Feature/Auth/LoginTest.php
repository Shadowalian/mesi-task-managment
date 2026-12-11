<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleName;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->seed([
            RoleAndPermissionSeeder::class,
            BranchSeeder::class,
        ]);
    }

    #[Test]
    public function login_succeeds_with_valid_credentials(): void
    {
        $branch = Branch::query()->where('code', 'BR-01')->firstOrFail();

        $user = User::factory()->create([
            'email' => 'reception@br01.printhouse.test',
            'password' => Hash::make('password'),
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
        $user->assignRole(RoleName::BranchReceptionist->value);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'reception@br01.printhouse.test',
            'password' => 'password',
        ]);

        // The API issues Bearer tokens (no cookie session), so verify the token works.
        $response
            ->assertOk()
            ->assertJsonPath('data.email', 'reception@br01.printhouse.test')
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'roles', 'permissions'],
                'token',
            ]);

        $token = $response->json('token');
        $this->assertIsString($token);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    #[Test]
    public function deactivated_user_with_live_token_gets_403_not_500(): void
    {
        $branch = Branch::query()->where('code', 'BR-01')->firstOrFail();

        $user = User::factory()->create([
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
        $user->assignRole(RoleName::BranchReceptionist->value);
        $token = $user->createToken('web')->plainTextToken;

        $user->update(['is_active' => false]);

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden();

        $this->assertSame(0, $user->tokens()->count(), 'Token should be revoked.');
    }

    #[Test]
    public function login_rejects_bad_credentials_with_422(): void
    {
        $branch = Branch::query()->where('code', 'BR-01')->firstOrFail();

        User::factory()->create([
            'email' => 'reception@br01.printhouse.test',
            'password' => Hash::make('password'),
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'reception@br01.printhouse.test',
            'password' => 'wrong-password',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertGuest();
    }

    #[Test]
    public function login_rejects_inactive_user(): void
    {
        $branch = Branch::query()->where('code', 'BR-01')->firstOrFail();

        User::factory()->create([
            'email' => 'inactive@printhouse.test',
            'password' => Hash::make('password'),
            'branch_id' => $branch->id,
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'inactive@printhouse.test',
            'password' => 'password',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertGuest();
    }
}

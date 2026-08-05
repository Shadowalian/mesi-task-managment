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

        $this->withHeaders([
            'Origin' => 'http://localhost:5173',
            'Referer' => 'http://localhost:5173',
        ]);

        $this->get('/sanctum/csrf-cookie');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'reception@br01.printhouse.test',
            'password' => 'password',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.email', 'reception@br01.printhouse.test')
            ->assertJsonStructure([
                'data' => ['id', 'name', 'email', 'roles', 'permissions'],
            ]);

        $this->assertAuthenticatedAs($user);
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

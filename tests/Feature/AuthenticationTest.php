<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_see_the_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Acceso del personal');
    }

    public function test_staff_can_log_in_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@orderno.test',
            'password' => 'password',
        ]);

        $response = $this->post(route('login.store'), [
            'email' => 'staff@orderno.test',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('activity.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_cannot_log_in_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'staff@orderno.test',
            'password' => 'password',
        ]);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'staff@orderno.test',
            'password' => 'incorrecta',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_staff_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_the_staff_command_creates_a_user_with_a_hashed_password(): void
    {
        $this->artisan('orderno:staff', [
            'email' => 'staff@orderno.test',
            '--name' => 'Equipo Orderno',
        ])
            ->expectsQuestion('Contraseña del usuario (mínimo 8 caracteres)', 'password123')
            ->expectsQuestion('Confirma la contraseña', 'password123')
            ->assertSuccessful();

        $user = User::query()->where('email', 'staff@orderno.test')->firstOrFail();

        $this->assertSame('Equipo Orderno', $user->name);
        $this->assertTrue(Hash::check('password123', $user->password));
    }
}

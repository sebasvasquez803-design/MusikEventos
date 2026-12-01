<?php

namespace Tests\Feature;

use App\Models\Genero;
use App\Models\GrupoMusical;
use App\Models\Reserva;
use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_sign_in_before_accessing_admin_routes(): void
    {
        $this->get(route('panel.admin'))
            ->assertRedirect(route('login'));

        $this->get(route('generos.create'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_non_admins_cannot_access_or_change_admin_data(): void
    {
        $user = User::factory()->create();
        $genero = Genero::create(['nombre_genero' => 'Cumbia']);

        $this->actingAs($user)
            ->get(route('panel.admin'))
            ->assertForbidden();

        $this->get(route('panel.admin.statistics'))
            ->assertForbidden();

        $this->get(route('generos.index'))
            ->assertForbidden();

        $this->post(route('generos.store'), ['nombre_genero' => 'Salsa'])
            ->assertForbidden();

        $this->delete(route('generos.destroy', $genero))
            ->assertForbidden();

        $this->assertDatabaseHas('genero', ['nombre_genero' => 'Cumbia']);
        $this->assertDatabaseMissing('genero', ['nombre_genero' => 'Salsa']);
    }

    public function test_administrators_can_access_the_panel_and_catalog_crud(): void
    {
        $administrator = User::factory()->create(['email' => 'mican@gmail.com']);

        $this->actingAs($administrator)
            ->get(route('panel.admin'))
            ->assertOk()
            ->assertSee('Actividad general')
            ->assertSee('Administradores autorizados');

        $this->get(route('generos.index'))
            ->assertOk();

        $this->post(route('generos.store'), ['nombre_genero' => 'Salsa'])
            ->assertRedirect(route('generos.index'));

        $this->assertDatabaseHas('genero', ['nombre_genero' => 'Salsa']);
    }

    public function test_administrators_can_retrieve_live_dashboard_statistics_and_authorized_accounts(): void
    {
        $administrator = User::factory()->create(['email' => 'mican@gmail.com']);
        User::factory()->create(['email' => 'jh@gmail.com']);
        User::factory()->create(['email' => 'not-admin@example.com']);
        Usuario::create(['nombre' => 'Cliente']);
        GrupoMusical::create(['nombre_grupo' => 'Ritmo']);
        Genero::create(['nombre_genero' => 'Salsa']);
        Reserva::create([]);

        $this->actingAs($administrator)
            ->getJson(route('panel.admin.statistics'))
            ->assertOk()
            ->assertJsonPath('statistics.profiles', 1)
            ->assertJsonPath('statistics.groups', 1)
            ->assertJsonPath('statistics.genres', 1)
            ->assertJsonPath('statistics.reservations', 1)
            ->assertJsonPath('statistics.administrators', 2)
            ->assertJsonCount(2, 'administrators')
            ->assertJsonMissing(['email' => 'not-admin@example.com']);
    }
}

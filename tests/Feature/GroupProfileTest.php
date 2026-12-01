<?php

namespace Tests\Feature;

use App\Models\GrupoMusical;
use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GroupProfileTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithType(int $type, string $document): User
    {
        DB::table('tipo_persona')->insertOrIgnore([
            'id_tipo_persona' => $type,
            'nombre_tipo' => $type === 1 ? 'Representante_legal' : 'Cliente',
        ]);

        $user = User::factory()->create();
        Usuario::create([
            'user_id' => $user->id,
            'tipo_doc' => 'CC',
            'numero_doc' => $document,
            'id_tipo_persona' => $type,
            'nombre' => 'Usuario',
            'apellido' => 'Prueba',
            'estado' => true,
            'fecha_registro' => now()->toDateString(),
        ]);

        return $user;
    }

    public function test_only_a_representative_can_open_the_group_profile(): void
    {
        $representative = $this->createUserWithType(1, '1000000001');
        $client = $this->createUserWithType(3, '1000000003');

        $this->actingAs($representative)
            ->get(route('grupo.profile'))
            ->assertOk()
            ->assertSee('Aún no tienes un grupo asociado')
            ->assertSee(route('grupo.musical'), false);

        $this->actingAs($client)
            ->get(route('grupo.profile'))
            ->assertForbidden();
    }

    public function test_representative_sees_only_their_owned_group_profile(): void
    {
        $representative = $this->createUserWithType(1, '1000000001');

        DB::table('grupo_musical')->insert([
            'nit' => '1234567890',
            'nombre_grupo' => 'Los del Ritmo',
            'telefono' => '3001234567',
            'email' => 'grupo@example.com',
            'descripcion' => 'Grupo de prueba',
            'numero_doc' => '1000000001',
            'precio_hora' => 150000,
        ]);

        $this->actingAs($representative)
            ->get(route('grupo.profile'))
            ->assertOk()
            ->assertSee('Los del Ritmo')
            ->assertSee('Datos del grupo')
            ->assertSee('1234567890');
    }

    public function test_representative_sees_all_owned_groups_but_not_other_representatives_groups(): void
    {
        $representative = $this->createUserWithType(1, '1000000001');
        $otherRepresentative = $this->createUserWithType(1, '1000000002');

        DB::table('grupo_musical')->insert([
            [
                'nit' => '1234567890',
                'nombre_grupo' => 'Grupo Propio Uno',
                'numero_doc' => '1000000001',
            ],
            [
                'nit' => '1234567891',
                'nombre_grupo' => 'Grupo Propio Dos',
                'numero_doc' => '1000000001',
            ],
            [
                'nit' => '1234567892',
                'nombre_grupo' => 'Grupo de Otro',
                'numero_doc' => '1000000002',
            ],
        ]);

        $this->actingAs($representative)
            ->get(route('grupo.profile'))
            ->assertOk()
            ->assertSee('Mis grupos musicales')
            ->assertSee('Grupo Propio Uno')
            ->assertSee('Grupo Propio Dos')
            ->assertDontSee('Grupo de Otro');
    }

    public function test_only_representatives_see_the_group_profile_button_next_to_my_profile(): void
    {
        $representative = $this->createUserWithType(1, '1000000001');

        $this->actingAs($representative)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Mi grupo')
            ->assertSee(route('grupo.profile'), false);

        $client = $this->createUserWithType(3, '1000000003');

        $this->actingAs($client)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Mi grupo')
            ->assertDontSee(route('grupo.profile'), false);
    }

    public function test_group_profile_card_is_not_shown_on_the_registration_dashboard(): void
    {
        $representative = $this->createUserWithType(1, '1000000001');

        $this->actingAs($representative)
            ->get(route('dash.rep'))
            ->assertOk()
            ->assertDontSee('Perfil del grupo')
            ->assertDontSee(route('grupo.profile'), false);
    }
}

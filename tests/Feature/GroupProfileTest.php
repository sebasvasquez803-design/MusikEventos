<?php

namespace Tests\Feature;

use App\Models\GrupoMusical;
use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public function test_registered_representative_sees_a_group_created_from_their_account(): void
    {
        $genreId = DB::table('genero')->insertGetId(['nombre_genero' => 'Salsa']);
        $subgenreId = DB::table('subgenero')->insertGetId([
            'nombre_subgenero' => 'Salsa clásica',
            'id_genero' => $genreId,
        ]);

        $this->post(route('registro.representante.store'), [
            'nombre' => 'Camila',
            'apellido' => 'Fernandez',
            'tipo_doc' => 'CC',
            'numero_doc' => '1234567890',
            'celular' => '3001234567',
            'fecha_nacimiento' => '1990-05-10',
            'email' => 'representante.grupo@example.com',
            'password' => 'ClaveSegura123!',
            'password_confirmation' => 'ClaveSegura123!',
        ])->assertRedirect(route('dash.rep', absolute: false));

        $representante = User::query()
            ->where('email', 'representante.grupo@example.com')
            ->firstOrFail();
        $this->assertAuthenticatedAs($representante);

        Storage::fake('public');
        $this->post(route('grupo-musical.store'), [
            'nit' => '9876543210',
            'id_subgenero' => $subgenreId,
            'nombre_grupo' => 'Mi nuevo grupo',
            'telefono' => '3007654321',
            'email' => 'grupo@example.com',
            'descripcion' => 'Grupo registrado por su representante.',
            'precio_hora' => '150000',
            'avatar' => UploadedFile::fake()->create('portada.jpg', 100, 'image/jpeg'),
            'logo' => UploadedFile::fake()->create('logo.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('home', absolute: false));

        $this->assertDatabaseHas('grupo_musical', [
            'nit' => '9876543210',
            'nombre_grupo' => 'Mi nuevo grupo',
            'numero_doc' => '1234567890',
        ]);

        $this->get(route('grupo.profile'))
            ->assertOk()
            ->assertSee('Mi nuevo grupo')
            ->assertSee('9876543210')
            ->assertSee('Datos del grupo')
            ->assertDontSee('Aún no tienes un grupo asociado');
    }

    public function test_group_profile_loads_only_recent_records_while_showing_database_totals(): void
    {
        $representative = $this->createUserWithType(1, '1000000001');

        DB::table('grupo_musical')->insert([
            'nit' => '1234567890',
            'nombre_grupo' => 'Los del Ritmo',
            'numero_doc' => '1000000001',
        ]);

        for ($i = 0; $i < 10; $i++) {
            DB::table('reserva')->insert([
                'fecha' => now()->addDays($i + 1)->toDateString(),
                'hora' => '18:00:00',
                'direccion' => "Direccion reciente {$i}",
                'estado' => 'activo',
                'numero_doc' => '200000000'.($i % 3),
                'nit' => '1234567890',
            ]);

            DB::table('resenas')->insert([
                'numero_estrellas' => $i % 2 === 0 ? 4 : 5,
                'comentario' => "Resena reciente {$i}",
                'fecha' => now()->addDays($i)->toDateString(),
                'nit' => '1234567890',
                'nombre_usuario' => "Cliente {$i}",
            ]);
        }

        $this->actingAs($representative)
            ->get(route('grupo.profile'))
            ->assertOk()
            ->assertSee('<strong>10</strong><p>Reservas recibidas</p>', false)
            ->assertSee('>3</strong><p>Clientes</p>', false)
            ->assertSee('>10</strong><p>Próximos eventos</p>', false)
            ->assertSee('Direccion reciente 9')
            ->assertSee('Direccion reciente 2')
            ->assertDontSee('Direccion reciente 1')
            ->assertSee('Resena reciente 9')
            ->assertDontSee('Resena reciente 1');
    }

    public function test_representative_sees_all_owned_groups_but_not_other_representatives_groups(): void
    {
        $representative = $this->createUserWithType(1, '1000000001');
        $otherRepresentative = $this->createUserWithType(1, '1000000002');
        $soloist = $this->createUserWithType(2, '1000000003');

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
            [
                'nit' => '1234567893',
                'nombre_grupo' => 'Grupo del Solista',
                'numero_doc' => $soloist->usuario->numero_doc,
            ],
        ]);

        $this->actingAs($representative)
            ->get(route('grupo.profile'))
            ->assertOk()
            ->assertSee('Mis grupos musicales')
            ->assertSee('Grupo Propio Uno')
            ->assertSee('Grupo Propio Dos')
            ->assertDontSee('Grupo de Otro')
            ->assertDontSee('Grupo del Solista');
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

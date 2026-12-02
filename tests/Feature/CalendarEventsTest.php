<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalendarEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocked_event_feed_returns_only_the_visible_date_range(): void
    {
        DB::table('grupo_musical')->insert([
            'nit' => '1234567890',
            'nombre_grupo' => 'Grupo de prueba',
        ]);

        DB::table('reserva')->insert([
            [
                'fecha' => '2027-01-09',
                'hora' => '18:00:00',
                'estado' => 'activo',
                'nit' => '1234567890',
            ],
            [
                'fecha' => '2027-01-10',
                'hora' => '19:00:00',
                'estado' => 'pendiente',
                'nit' => '1234567890',
            ],
            [
                'fecha' => '2027-01-12',
                'hora' => '20:00:00',
                'estado' => 'activo',
                'nit' => '1234567890',
            ],
        ]);

        $this->getJson('/api/eventos-bloqueados/1234567890?start=2027-01-10&end=2027-01-12')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Ocupado')
            ->assertJsonPath('0.start', '2027-01-10T19:00:00');
    }

    public function test_full_calendar_feed_returns_only_the_visible_date_range(): void
    {
        DB::table('tipo_persona')->insert([
            'id_tipo_persona' => 3,
            'nombre_tipo' => 'Cliente',
        ]);

        $user = User::factory()->create();
        Usuario::create([
            'user_id' => $user->id,
            'tipo_doc' => 'CC',
            'numero_doc' => '2000000001',
            'id_tipo_persona' => 3,
            'nombre' => 'Cliente',
            'apellido' => 'Prueba',
            'estado' => true,
            'fecha_registro' => now()->toDateString(),
        ]);

        DB::table('grupo_musical')->insert([
            'nit' => '1234567890',
            'nombre_grupo' => 'Grupo visible',
        ]);

        DB::table('reserva')->insert([
            [
                'fecha' => '2027-01-09',
                'hora' => '18:00:00',
                'estado' => 'pendiente',
                'numero_doc' => '2000000001',
                'nit' => '1234567890',
            ],
            [
                'fecha' => '2027-01-10',
                'hora' => '19:00:00',
                'estado' => 'pendiente',
                'numero_doc' => '2000000001',
                'nit' => '1234567890',
            ],
            [
                'fecha' => '2027-01-12',
                'hora' => '20:00:00',
                'estado' => 'pendiente',
                'numero_doc' => '2000000001',
                'nit' => '1234567890',
            ],
        ]);

        $this->actingAs($user)
            ->getJson(route('calendario.eventos', [
                'start' => '2027-01-10',
                'end' => '2027-01-12',
            ]))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Grupo visible')
            ->assertJsonPath('0.start', '2027-01-10T19:00:00');
    }
}

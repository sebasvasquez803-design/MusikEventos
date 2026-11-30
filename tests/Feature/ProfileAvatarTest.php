<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Usuario;
use App\Models\TipoPersona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_update_and_persist_profile_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create([
            'name' => 'Usuario Prueba',
        ]);

        $tipoPersona = TipoPersona::create([
            'nombre_tipo' => 'Cliente',
        ]);

        Usuario::create([
            'tipo_doc' => 'CC',
            'numero_doc' => '1234567890',
            'user_id' => $user->id,
            'id_tipo_persona' => $tipoPersona->id_tipo_persona,
            'nombre' => 'Usuario',
            'apellido' => 'Prueba',
            'estado' => true,
            'fecha_registro' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user)->post(route('perfil.avatar.update'), [
            'avatar' => UploadedFile::fake()->create('perfil.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('perfil'));

        $avatar = $user->usuario()->firstOrFail()->avatar;

        $this->assertNotEmpty($avatar);
        Storage::disk('public')->assertExists($avatar);
    }
}

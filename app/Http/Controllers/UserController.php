<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Reserva;
use App\Models\Resena;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class UserController extends Controller
{
    public function updateAvatar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        $user = $request->user();
        $usuario = $user->usuario;

        if (!$usuario) {
            $nombre = trim((string) $user->name);
            $partes = preg_split('/\s+/', $nombre, 2) ?: [$nombre];
            $usuario = Usuario::create([
                'tipo_doc' => 'CC',
                'numero_doc' => str_pad((string) $user->id, 10, '0', STR_PAD_LEFT),
                'user_id' => $user->id,
                'id_tipo_persona' => 3,
                'nombre' => mb_substr($partes[0], 0, 25),
                'apellido' => mb_substr($partes[1] ?? '', 0, 25),
                'estado' => true,
                'fecha_registro' => now()->toDateString(),
            ]);
        }

        $avatarAnterior = $usuario->avatar;
        $nuevoAvatar = $request->file('avatar')->store('usuarios', 'public');

        $usuario->update(['avatar' => $nuevoAvatar]);

        if ($avatarAnterior
            && !str_starts_with($avatarAnterior, 'http://')
            && !str_starts_with($avatarAnterior, 'https://')) {
            Storage::disk('public')->delete($avatarAnterior);
        }

        return redirect()->route('perfil')->with('success', 'Tu foto de perfil fue actualizada.');
    }

    public function profile(Request $request): View
    {
        $user = $request->user()->load('usuario');
        $usuario = $user->usuario;

        if (!$usuario) {
            $nombre = trim((string) $user->name);
            $partes = preg_split('/\s+/', $nombre, 2) ?: [$nombre];
            $usuario = Usuario::create([
                'tipo_doc' => 'CC',
                'numero_doc' => str_pad((string) $user->id, 10, '0', STR_PAD_LEFT),
                'user_id' => $user->id,
                'id_tipo_persona' => 3,
                'nombre' => mb_substr($partes[0], 0, 25),
                'apellido' => mb_substr($partes[1] ?? '', 0, 25),
                'estado' => true,
                'fecha_registro' => now()->toDateString(),
            ]);
        }

        $reservas = Reserva::query()
            ->when(
                $usuario?->numero_doc,
                fn ($query, $numeroDoc) => $query->where('numero_doc', $numeroDoc),
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->select(['id_reserva', 'fecha', 'hora', 'direccion', 'estado', 'numero_doc', 'nit'])
            ->with('grupoMusical:id_grupo_musical,nit,nombre_grupo,avatar')
            ->latest('fecha')
            ->get();

        $resenas = Resena::query()
            ->when(
                $usuario?->numero_doc,
                fn ($query, $numeroDoc) => $query->where('numero_doc', $numeroDoc),
                fn ($query) => $query->whereRaw('1 = 0')
            )
            ->select(['id_resena', 'numero_estrellas', 'comentario', 'fecha', 'numero_doc', 'nit'])
            ->with('grupoMusical:id_grupo_musical,nit,nombre_grupo')
            ->orderByDesc('fecha')
            ->orderByDesc('id_resena')
            ->get();

        $nombreCompleto = trim(($usuario?->nombre ?? $user->name).' '.($usuario?->apellido ?? ''));
        $avatar = $this->profileAvatarUrl($usuario?->avatar);
        $hoy = now()->toDateString();
        $proximas = $reservas->filter(function (Reserva $reserva) use ($hoy) {
            return $reserva->fecha && $reserva->fecha >= $hoy
                && !in_array(strtolower((string) $reserva->estado), ['cancelado', 'cancelada'], true);
        })->sortBy('fecha')->values();
        $promedioResenas = $resenas->whereNotNull('numero_estrellas')->average('numero_estrellas');
        $gruposReservados = $reservas->pluck('nit')->filter()->unique()->count();

        return view('perfil', [
            'usuario' => $usuario,
            'nombreCompleto' => $nombreCompleto ?: $user->name,
            'avatar' => $avatar,
            'reservas' => $reservas,
            'resenas' => $resenas,
            'proximas' => $proximas,
            'promedioResenas' => $promedioResenas ? round($promedioResenas, 1) : 0,
            'gruposReservados' => $gruposReservados,
        ]);
    }

    private function profileAvatarUrl(?string $avatar): ?string
    {
        if (!$avatar) {
            return null;
        }

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
            return $avatar;
        }

        return Storage::disk('public')->url($avatar);
    }

    /**
     * List users without exposing sensitive attributes.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => User::query()
                ->select(['id', 'name', 'email', 'email_verified_at', 'current_team_id', 'created_at', 'updated_at'])
                ->latest('id')
                ->paginate(15),
        ]);
    }

    /**
     * Create a user.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'current_team_id' => ['nullable', 'integer', 'exists:teams,id'],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return response()->json(['data' => $user->makeHidden([
            'password',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'remember_token',
        ])], 201);
    }

    /**
     * Show one user.
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'data' => $user->makeHidden([
                'password',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'remember_token',
            ]),
        ]);
    }

    /**
     * Update a user.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
            'current_team_id' => ['nullable', 'integer', 'exists:teams,id'],
        ]);

        if (array_key_exists('password', $validated)) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $emailChanged = array_key_exists('email', $validated) && $validated['email'] !== $user->email;

        $user->update($validated);

        if ($emailChanged) {
            $user->forceFill(['email_verified_at' => null])->save();
        }

        return response()->json([
            'data' => $user->fresh()->makeHidden([
                'password',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'remember_token',
            ]),
        ]);
    }

    /**
     * Delete a user.
     */
    public function destroy(User $user): JsonResponse
    {
        $user->delete();

        return response()->json(status: 204);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Genero;
use App\Models\GrupoMusical;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class GrupoMusicalController extends Controller
{
    public function representativeDashboard()
    {
        return view('dash_rep');
    }

    public function groupProfile()
    {
        $user = auth()->user();
        abort_unless($user?->isRepresentativeLegal(), 403);

        $representante = $user->usuario;
        $grupos = $representante?->numero_doc
            ? GrupoMusical::query()
            ->where('numero_doc', $representante->numero_doc)
            ->with('subgenero.genero')
            ->orderBy('nombre_grupo')
            ->get()
            : collect();

        $grupo = $grupos->count() === 1 ? $grupos->first() : null;

        if ($grupos->isEmpty() || $grupos->count() > 1) {
            return view('perfil_grupo', [
                'grupo' => $grupo,
                'grupos' => $grupos,
                'representante' => $representante,
            ]);
        }

        $hoy = now()->toDateString();
        $reservasQuery = $grupo->reservas();
        $reservasCount = (clone $reservasQuery)->count();
        $clientesAtendidos = (clone $reservasQuery)
            ->whereNotNull('numero_doc')
            ->distinct()
            ->count('numero_doc');
        $reservasRecientes = (clone $reservasQuery)
            ->with('usuario')
            ->orderByDesc('fecha')
            ->orderByDesc('id_reserva')
            ->limit(8)
            ->get();

        $reservasFuturasQuery = (clone $reservasQuery)
            ->where('fecha', '>=', $hoy)
            ->where(function ($query) {
                $query->whereNull('estado')
                    ->orWhereRaw('LOWER(estado) NOT IN (?, ?)', ['cancelado', 'cancelada']);
            });
        $proximasReservasCount = (clone $reservasFuturasQuery)->count();
        $proximaReserva = (clone $reservasFuturasQuery)
            ->with('usuario')
            ->orderBy('fecha')
            ->orderBy('hora')
            ->first();
        $proximasReservas = collect($proximaReserva ? [$proximaReserva] : []);

        $resenasQuery = $grupo->resenas();
        $resenasCount = (clone $resenasQuery)->count();
        $promedioResenas = (clone $resenasQuery)
            ->whereNotNull('numero_estrellas')
            ->avg('numero_estrellas');
        $resenasRecientes = (clone $resenasQuery)
            ->orderByDesc('fecha')
            ->orderByDesc('id_resena')
            ->limit(8)
            ->get();

        return view('perfil_grupo', [
            'grupo' => $grupo,
            'grupos' => $grupos,
            'representante' => $representante,
            'reservasCount' => $reservasCount,
            'clientesAtendidos' => $clientesAtendidos,
            'reservasRecientes' => $reservasRecientes,
            'proximasReservas' => $proximasReservas,
            'proximasReservasCount' => $proximasReservasCount,
            'resenasCount' => $resenasCount,
            'resenasRecientes' => $resenasRecientes,
            'promedioResenas' => $promedioResenas ? round($promedioResenas, 1) : 0,
        ]);
    }

    private function canManageGrupo(GrupoMusical $grupo): bool
    {
        $user = auth()->user();

        return (bool) (
            $user?->canManageMusicalGroups()
            || (
                $user?->isRepresentativeLegal()
                && $grupo->numero_doc === $user->usuario?->numero_doc
            )
        );
    }

    public function joinGroup(Request $request)
    {
        $buscar = trim((string) $request->query('buscar'));
        $genero = trim((string) $request->query('genero'));

        $grupos = GrupoMusical::query()
            ->select([
                'id_grupo_musical',
                'nit',
                'id_subgenero',
                'nombre_grupo',
                'logo',
                'avatar',
                'descripcion',
            ])
            ->with(['subgenero:id_subgenero,nombre_subgenero'])
            ->orderBy('nombre_grupo')
            ->get();

        $normalizar = static function (string $texto): string {
            $texto = mb_strtolower(trim($texto), 'UTF-8');
            $sinAcentos = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
            return preg_replace('/[^a-z0-9]+/', ' ', $sinAcentos ?: $texto);
        };

        if ($buscar !== '') {
            $busquedaNormalizada = $normalizar($buscar);
            $grupos = $grupos->filter(function (GrupoMusical $grupo) use ($busquedaNormalizada, $normalizar) {
                $nombreNormalizado = $normalizar((string) $grupo->nombre_grupo);
                $coincideNombre = str_contains($nombreNormalizado, $busquedaNormalizada);

                $palabras = array_values(array_filter(explode(' ', $nombreNormalizado)));
                $iniciales = implode('', array_map(
                    static fn (string $palabra): string => substr($palabra, 0, 1),
                    $palabras
                ));

                return $coincideNombre || str_contains($iniciales, $busquedaNormalizada);
            });
        }

        if ($genero !== '') {
            $generoNormalizado = $normalizar($genero);
            $grupos = $grupos->filter(function (GrupoMusical $grupo) use ($generoNormalizado, $normalizar) {
                $subgenero = $normalizar((string) ($grupo->subgenero->nombre_subgenero ?? ''));
                $generoPrincipal = $normalizar((string) ($grupo->subgenero->genero->nombre_genero ?? ''));

                return $subgenero === $generoNormalizado
                    || str_contains($subgenero, $generoNormalizado)
                    || str_contains($generoPrincipal, $generoNormalizado);
            });
        }

        $grupos = $grupos->values();

        $generos = DB::table('subgenero')
            ->whereNotNull('nombre_subgenero')
            ->where('nombre_subgenero', '!=', '')
            ->distinct()
            ->orderBy('nombre_subgenero')
            ->pluck('nombre_subgenero');

        $usuario = Auth::user();
        $solicitudes = DB::table('solicitudes_integrante')
            ->where('user_id', $usuario?->id)
            ->get(['nit', 'estado'])
            ->keyBy('nit');

        return view('sesion.unirse_grupo', [
            'grupos' => $grupos,
            'generos' => $generos,
            'solicitudes' => $solicitudes,
            'buscar' => $buscar,
            'genero' => $genero,
        ]);
    }

    public function joinGroupStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nit' => ['required', 'string', 'exists:grupo_musical,nit'],
            'instrumento' => ['required', 'string', 'max:50'],
            'rol' => ['required', 'string', 'in:Voz principal,Coros,Instrumentista,Productor,Otro'],
            'mensaje' => ['nullable', 'string', 'max:500'],
        ]);

        $usuario = Auth::user();
        if (!$usuario) {
            abort(403);
        }

        $existente = DB::table('solicitudes_integrante')
            ->where('nit', $validated['nit'])
            ->where('user_id', $usuario->id)
            ->exists();

        if ($existente) {
            return back()->with('warning', 'Ya enviaste una solicitud a este grupo.');
        }

        DB::table('solicitudes_integrante')->insert([
            'nit' => $validated['nit'],
            'user_id' => $usuario->id,
            'numero_doc' => $usuario->usuario?->numero_doc,
            'instrumento' => $validated['instrumento'],
            'rol' => $validated['rol'],
            'mensaje' => $validated['mensaje'] ?: null,
            'estado' => 'pendiente',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Solicitud enviada. El representante del grupo revisará tu perfil.');
    }

    // Muestra los grupos procesando la presentación del 'segundo código' directamente aquí
    public function home()
    {
        $buscar = trim((string) request('buscar'));
        $generos = Genero::query()
            ->orderBy('nombre_genero')
            ->get(['nombre_genero']);

        $grupos = GrupoMusical::query()
            ->with([
                'subgeneros:id_subgenero,nit,nombre_subgenero',
                'subgenero:id_subgenero,id_genero,nombre_subgenero',
                'subgenero.genero:id_genero,nombre_genero',
            ])
            ->select([
                'id_grupo_musical',
                'nit',
                'id_subgenero',
                'nombre_grupo',
                'avatar',
                'logo',
                'video_url',
                'descripcion',
                'precio_hora',
            ])
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $consulta->where('nombre_grupo', 'like', "%{$buscar}%");
            })
            ->latest('nit')
            ->paginate(6)
            ->withQueryString();

        $grupos->through(function ($grupo) {
            $grupo->artista_nombre = $grupo->nombre_grupo ?? 'Grupo musical';
            $grupo->artista_imagen = $grupo->avatar_url ?? asset('storage/img/inside.jpeg');
            $grupo->artista_logo = $grupo->logo_url ?? $grupo->avatar_url ?? asset('storage/img/logo_arca.jpg');
            $grupo->artista_descripcion = $grupo->descripcion ?: 'Grupo musical disponible para eventos.';
            $grupo->artista_precio = $grupo->precio_hora
                ? '$' . number_format((float) $grupo->precio_hora, 0, ',', '.')
                : 'Consultar precio';

            $grupo->artista_video = $grupo->video_url
                ? (str_starts_with($grupo->video_url, 'http')
                    ? preg_replace('/\?.*/', '', $grupo->video_url)
                    : Storage::disk('public')->url($grupo->video_url))
                : '';

            $grupoGeneros = $grupo->subgeneros
                ->pluck('nombre_subgenero')
                ->filter()
                ->all();
            $subGenero = $grupo->subgenero;

            if ($subGenero?->nombre_subgenero) {
                $grupoGeneros[] = $subGenero->nombre_subgenero;
            }

            if ($subGenero?->genero?->nombre_genero) {
                $grupoGeneros[] = $subGenero->genero->nombre_genero;
            }

            $grupo->generos = array_values(array_unique(array_filter($grupoGeneros, fn ($genero) => !empty($genero))));
            $grupo->genero_attr = implode(',', $grupo->generos);
            $grupo->can_manage = auth()->user()?->canManageMusicalGroups() ? '1' : '0';

            return $grupo;
        });

        return view('index1', [
            'generos' => $generos,
            'grupos' => $grupos,
        ]);
    }

    public function reviews(string $nit): JsonResponse
    {
        $grupo = GrupoMusical::query()
            ->where('nit', $nit)
            ->firstOrFail();

        $reviews = $grupo->resenas()
            ->select(['id_resena', 'nit', 'nombre_usuario', 'comentario', 'numero_estrellas'])
            ->orderBy('id_resena')
            ->get()
            ->map(function ($resena) {
                return [
                    'nombre' => $resena->nombre_usuario ?: 'Usuario',
                    'avatar' => strtoupper(substr(($resena->nombre_usuario ?: 'U'), 0, 1)),
                    'texto' => $resena->comentario ?: 'Excelente experiencia.',
                    'estrellas' => $resena->numero_estrellas ?? 5,
                    'id_resena' => $resena->id_resena,
                ];
            })
            ->values();

        if ($reviews->isEmpty()) {
            $reviews->push([
                'nombre' => 'Nuevo usuario',
                'avatar' => 'N',
                'texto' => 'Aún no hay reseñas para este grupo. ¡Sé el primero en dejar tu opinión!',
                'estrellas' => 5,
                'id_resena' => null,
            ]);
        }

        return response()->json(['reviews' => $reviews]);
    }

    // Valida y registra un grupo desde el formulario web
    public function storeFromForm(Request $request): RedirectResponse
    {
        abort_unless(
            auth()->user()?->isRepresentativeLegal()
            || auth()->user()?->canManageMusicalGroups(),
            403
        );

        $validated = $request->validate([
            'nit' => ['required', 'string', 'unique:grupo_musical,nit', 'digits:10'],
            'id_subgenero' => ['required', 'integer', 'exists:subgenero,id_subgenero'],
            'nombre_grupo' => ['required', 'string', 'max:50'],
            'telefono' => ['required', 'string', 'digits:10'],
            'email' => ['required', 'email', 'max:50'],
            'avatar' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-msvideo', 'max:25000'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'numero_doc' => ['nullable', 'string', 'digits:10', 'exists:usuario,numero_doc'],
            'precio_hora' => ['required', 'numeric', 'min:0.01'],
        ]);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $request->file('avatar')->store('grupos', 'public');
        }

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('grupos', 'public');
        }

        if ($request->hasFile('video_file')) {
            $validated['video_url'] = $request->file('video_file')->store('videos', 'public');
        } elseif ($request->filled('video_url')) {
            $validated['video_url'] = $request->input('video_url');
        } else {
            $validated['video_url'] = null;
        }

        $validated['numero_doc'] = auth()->user()?->usuario?->numero_doc;

        $grupoMusical = new GrupoMusical();
        $grupoMusical->fill($validated);
        $grupoMusical->save();

        return redirect()->route('home')->with([
            'success' => 'Grupo musical registrado correctamente.',
            'grupoMusical' => $grupoMusical,
        ]);
    }

    // Muestra el formulario de edición para administradores autorizados
    public function edit(GrupoMusical $grupoMusical)
    {
        abort_unless($this->canManageGrupo($grupoMusical), 403);

        return view('sesion.editar_grupo', compact('grupoMusical'));
    }

    // Actualiza los datos del grupo y reemplaza sus archivos
    public function updateFromForm(Request $request, GrupoMusical $grupoMusical): RedirectResponse
    {
        abort_unless($this->canManageGrupo($grupoMusical), 403);

        $validated = $request->validate([
            'nombre_grupo' => ['required', 'string', 'max:50'],
            'id_subgenero' => ['sometimes','required','integer','exists:subgenero,id_subgenero'],
            'telefono' => ['required', 'string', 'digits:10'],
            'email' => ['required', 'email', 'max:50'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'video_url' => ['nullable', 'url', 'max:500'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime,video/x-msvideo', 'max:25000'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'numero_doc' => ['nullable', 'string', 'digits:10', 'exists:usuario,numero_doc'],
            'precio_hora' => ['nullable', 'numeric'],
        ]);

        if ($request->hasFile('avatar')) {
            if ($grupoMusical->avatar) {
                Storage::disk('public')->delete($grupoMusical->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('grupos', 'public');
        } else {
            unset($validated['avatar']);
        }

        if ($request->hasFile('logo')) {
            if ($grupoMusical->logo) {
                Storage::disk('public')->delete($grupoMusical->logo);
            }
            $validated['logo'] = $request->file('logo')->store('grupos', 'public');
        } else {
            unset($validated['logo']);
        }

        if ($request->hasFile('video_file')) {
            if ($grupoMusical->video_url && !str_starts_with($grupoMusical->video_url, 'http')) {
                Storage::disk('public')->delete($grupoMusical->video_url);
            }
            $validated['video_url'] = $request->file('video_file')->store('videos', 'public');
        } elseif ($request->filled('video_url')) {
            $validated['video_url'] = $request->input('video_url');
        } else {
            unset($validated['video_url']);
        }

        $grupoMusical->update($validated);

        return redirect()->route('home')->with('success', 'Grupo musical actualizado correctamente.');
    }

    // Elimina el grupo y sus recursos asociados
    public function destroyFromForm(GrupoMusical $grupoMusical): RedirectResponse
    {
        abort_unless(auth()->user()?->canDeleteMusicalGroups(), 403);

        if ($grupoMusical->avatar) {
            Storage::disk('public')->delete($grupoMusical->avatar);
        }

        try {
            $grupoNit = $grupoMusical->nit;
            if ($grupoNit) {
                DB::table('resenas')->where('nit', $grupoNit)->delete();
            }
        } catch (\Throwable $e) {
            // Ignora errores si la tabla resenas no aplica
        }

        $grupoMusical->delete();

        return redirect()->route('home')->with('success', 'Grupo musical eliminado correctamente.');
    }

    // --- Endpoints JSON / API ---
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => GrupoMusical::query()->latest('nit')->paginate(15),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nit' => ['required', 'string', 'unique:grupo_musical,nit', 'digits:10'],
            'nombre_grupo' => ['nullable', 'string', 'max:50'],
            'telefono' => ['nullable', 'string', 'max:10'],
            'email' => ['nullable', 'email', 'max:50'],
            'avatar' => ['nullable', 'string'],
            'descripcion' => ['nullable', 'string'],
            'numero_doc' => ['nullable', 'string', 'max:10', 'exists:usuario,numero_doc'],
            'precio_hora' => ['nullable', 'numeric'],
        ]);

        $grupoMusical = GrupoMusical::create($validated);

        return response()->json(['data' => $grupoMusical], 201);
    }

    public function show(GrupoMusical $grupoMusical): JsonResponse
    {
        return response()->json(['data' => $grupoMusical]);
    }

    public function update(Request $request, GrupoMusical $grupoMusical): JsonResponse
    {
        $validated = $request->validate([
            'nit' => ['sometimes', 'required', 'string', 'unique:grupo_musical,nit,' . $grupoMusical->nit . ',nit', 'digits:10'],
            'nombre_grupo' => ['sometimes', 'nullable', 'string', 'max:50'],
            'telefono' => ['sometimes', 'nullable', 'string', 'max:10'],
            'email' => ['sometimes', 'nullable', 'email', 'max:50'],
            'avatar' => ['sometimes', 'nullable', 'string'],
            'descripcion' => ['sometimes', 'nullable', 'string'],
            'numero_doc' => ['sometimes', 'nullable', 'string', 'max:10', 'exists:usuario,numero_doc'],
            'precio_hora' => ['sometimes', 'nullable', 'numeric'],
        ]);

        $grupoMusical->update($validated);

        return response()->json(['data' => $grupoMusical->fresh()]);
    }

    public function destroy(GrupoMusical $grupoMusical): JsonResponse
    {
        $grupoMusical->delete();

        return response()->json(status: 204);
    }
}

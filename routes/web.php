<?php

use Illuminate\Http\Request;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GrupoMusicalController;
use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\ResenaController;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\GeneroController;
use App\Http\Controllers\SubgeneroController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\PanelAdminController;
use App\Http\Controllers\RepresentanteLegalRegistrationController;

// Página principal del sitio. Aquí se muestra el home con la lista de grupos musicales.
Route::get('/', [GrupoMusicalController::class, 'home'])->name('home');
Route::view('/welcome', 'welcome')->name('welcome');
Route::view('/grupo-musical', 'sesion.registro_grp')->name('grupo.musical');
Route::get('/grupo-musical/{nit}/resenas', [GrupoMusicalController::class, 'reviews'])
    ->name('grupo-musical.reviews');
Route::view('/reserva', 'formularios.reserva')->name('reserva');
Route::view('/registro-clientes', 'formularios.registro_clientes')->name('registro.clientes');
Route::get('/iniciar-rep_leg', function (Request $request) {
    if ($request->user()) {
        return redirect()->route('dash.rep');
    }

    $request->session()->put('url.intended', route('dash.rep'));

    return view('iniciar_repleg');
})->name('iniciar.rep.leg');
Route::get('/registro-representante', [RepresentanteLegalRegistrationController::class, 'create'])
    ->name('registro.representante');
Route::post('/registro-representante', [RepresentanteLegalRegistrationController::class, 'store'])
    ->name('registro.representante.store');
Route::view('/sesion-rep_leg', 'formularios.sesion_rep_leg')->name('sesion.rep.leg');
Route::view('/sesion-artista', 'formularios.sesion_artista')->name('sesion.artista');
Route::post('/registro-artista', [UsuarioController::class, 'registerArtista'])->name('register.artista');
Route::get('/unirse-a-un-grupo', [GrupoMusicalController::class, 'joinGroup'])
    ->middleware('auth')
    ->name('grupo.unirse');
Route::post('/unirse-a-un-grupo', [GrupoMusicalController::class, 'joinGroupStore'])
    ->middleware('auth')
    ->name('grupo.unirse.store');
Route::view('/curriculum-representante', 'formularios.curriculum_rep')
    ->middleware('auth')
    ->name('curriculum.rep');
Route::post('/curriculum-representante', [CurriculumController::class, 'storeFromRepresentative'])
    ->middleware('auth')
    ->name('curriculum.rep.store');
Route::get('/dash-rep', [GrupoMusicalController::class, 'representativeDashboard'])
    ->middleware('auth')
    ->name('dash.rep');
Route::get('/perfil-grupo', [GrupoMusicalController::class, 'groupProfile'])
    ->middleware('auth')
    ->name('grupo.profile');

// Sección administrativa del panel principal, donde se manejan géneros, subgéneros y usuarios.
// Rutas web para crear, editar y eliminar grupos musicales.
Route::post('/grupo-musical', [GrupoMusicalController::class, 'storeFromForm'])->name('grupo-musical.store');
Route::post('/resenas', [ResenaController::class, 'storeFromForm'])
    ->name('resenas.store');
Route::put('/resenas/{resena}', [ResenaController::class, 'updateFromForm'])
    ->middleware('auth')
    ->name('resenas.update');
Route::delete('/resenas/{resena}', [ResenaController::class, 'destroyFromForm'])
    ->middleware('auth')
    ->name('resenas.destroy');
Route::view('/mas-info', 'formularios.mas_info')->name('mas_info');
Route::view('/regGrupMusc','sesion.regGrupSig')->name('siguiente');

Route::middleware('auth')->group(function () {
    Route::get('/grupo-musical/{grupoMusical}/editar', [GrupoMusicalController::class, 'edit'])
        ->name('grupo-musical.edit');
    Route::put('/grupo-musical/{grupoMusical}', [GrupoMusicalController::class, 'updateFromForm'])
        ->name('grupo-musical.update');
});

Route::middleware(['auth', 'can:access-admin-panel'])->group(function () {
    Route::delete('/grupo-musical/{grupoMusical}', [GrupoMusicalController::class, 'destroyFromForm'])
        ->name('grupo-musical.destroy');

    Route::get('/panel-admin', [PanelAdminController::class, 'index'])
        ->name('panel.admin');
    Route::get('/panel-admin/estadisticas', [PanelAdminController::class, 'statistics'])
        ->name('panel.admin.statistics');

    Route::resource('generos', GeneroController::class);
    Route::resource('grupos', GrupoMusicalController::class);
    Route::resource('sub-generos', SubgeneroController::class);
    Route::resource('usuarios', UsuarioController::class);
});

// API interna (AJAX)
Route::get('/api/eventos-bloqueados/{nit}', [ReservaController::class, 'eventosBloqueados']);
Route::post('/reservas', [ReservaController::class, 'store'])->middleware('auth');

// Vista calendario completo y API de eventos
Route::get('/calendario', [ReservaController::class, 'calendarioCompleto'])
    ->middleware('auth')
    ->name('calendario');
Route::get('/api/eventos-calendario', [ReservaController::class, 'eventosCalendario'])
    ->middleware('auth')
    ->name('calendario.eventos');


Route::middleware('auth')->group(function () {
    Route::get('/perfil', [UserController::class, 'profile'])->name('perfil');
    Route::post('/perfil/avatar', [UserController::class, 'updateAvatar'])->name('perfil.avatar.update');
    Route::apiResource('users', UserController::class);
});

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::view('dashboard', 'dashboard')->name('dashboard');
    });

    // Route::Get('/', function () {
    //     return view('');
    // });

require __DIR__.'/settings.php';

use App\Models\GrupoMusical;

Route::get('/carrito', function (Request $request) {
    $grupo = null;
    $nit = $request->query('nit');
    if ($nit) {
        $grupo = GrupoMusical::where('nit', $nit)->first();
    }
    return view('carrito', ['grupo' => $grupo]);
})->middleware('auth')->name('carrito');

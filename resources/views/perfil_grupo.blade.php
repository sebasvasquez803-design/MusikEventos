<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $grupo?->nombre_grupo ?? 'Mi grupo' }} | Perfil del grupo</title>
    <link rel="shortcut icon" href="{{ asset('storage/img/grupos/logoMusikEventos.png') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    @vite(['resources/css/perfil.css', 'resources/js/app.js', 'resources/js/transicion.js'])
</head>
<body>
    <header class="perfil-header">
        <div class="hambu">
            <a href="#"><i class="fa-solid fa-bars"></i></a>
        </div>
        <nav class="sub_menu perfil-menu" aria-label="Menu del perfil" aria-hidden="true">
            <a href="{{ route('grupo.profile') }}"><i class="fa-solid fa-users"></i> Perfil del grupo</a>
            <a href="{{ route('calendario') }}"><i class="fa-solid fa-calendar-days"></i> Calendario</a>
            <a href="{{ route('dash.rep') }}"><i class="fa-solid fa-table-columns"></i> Panel representante</a>
        </nav>
        <a href="{{ route('dash.rep') }}" class="perfil-back" aria-label="Volver al panel">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Panel representante</span>
        </a>
        <img src="{{ asset('storage/img/grupos/logoMusikEventos.png') }}" alt="MusikEventos">
    </header>

    <main class="perfil-page">
        @if (session('success'))
            <div class="perfil-alert" role="status">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('success') }}
            </div>
        @endif

        @if ($grupos->count() > 1)
            <section class="perfil-hero perfil-grupo-hero" aria-labelledby="nombre-grupos">
                <div class="perfil-avatar perfil-grupo-avatar perfil-grupos-avatar">
                    <i class="fa-solid fa-users" aria-hidden="true"></i>
                </div>
                <div class="perfil-identidad">
                    <p>Perfil del representante legal</p>
                    <h1 id="nombre-grupos">Mis grupos musicales</h1>
                    <span><i class="fa-solid fa-music"></i> {{ $grupos->count() }} grupos registrados</span>
                </div>
                <div class="perfil-hero__decor" aria-hidden="true">
                    <i class="fa-solid fa-music"></i>
                    <i class="fa-solid fa-headphones"></i>
                </div>
            </section>

            <div class="perfil-grupos-lista">
                @foreach ($grupos as $grupoListado)
                    @php
                        $imagenListado = $grupoListado->avatar_url ?: asset('storage/img/inside.jpeg');
                    @endphp
                    <section class="perfil-panel perfil-grupo-listado" aria-labelledby="grupo-{{ $grupoListado->id_grupo_musical }}">
                        <div class="perfil-grupo-listado__heading">
                            <img src="{{ $imagenListado }}" alt="Imagen de {{ $grupoListado->nombre_grupo }}">
                            <div>
                                <span>Grupo musical</span>
                                <h2 id="grupo-{{ $grupoListado->id_grupo_musical }}">{{ $grupoListado->nombre_grupo }}</h2>
                                <p>
                                    {{ $grupoListado->subgenero?->genero?->nombre_genero ?? '' }}
                                    {{ $grupoListado->subgenero?->nombre_subgenero ? ' · '.$grupoListado->subgenero->nombre_subgenero : '' }}
                                </p>
                            </div>
                            <a class="perfil-grupo-edit" href="{{ route('grupo-musical.edit', $grupoListado) }}">
                                <i class="fa-solid fa-pen"></i> Editar
                            </a>
                        </div>
                        <dl class="perfil-grupo-datos">
                            <div><dt>NIT</dt><dd>{{ $grupoListado->nit ?: 'No registrado' }}</dd></div>
                            <div><dt>Teléfono</dt><dd>{{ $grupoListado->telefono ?: 'No registrado' }}</dd></div>
                            <div><dt>Correo electrónico</dt><dd>{{ $grupoListado->email ?: 'No registrado' }}</dd></div>
                            <div><dt>Precio por hora</dt><dd>{{ $grupoListado->precio_hora ? '$'.number_format((float) $grupoListado->precio_hora, 0, ',', '.') : 'No registrado' }}</dd></div>
                            <div class="perfil-grupo-listado__descripcion"><dt>Descripción</dt><dd>{{ $grupoListado->descripcion ?: 'No registrada' }}</dd></div>
                        </dl>
                        @if ($grupoListado->logo_url || $grupoListado->video_url)
                            <div class="perfil-grupo-listado__media">
                                @if ($grupoListado->logo_url)
                                    <img src="{{ $grupoListado->logo_url }}" alt="Logo de {{ $grupoListado->nombre_grupo }}">
                                @endif
                                @if ($grupoListado->video_url)
                                    <a class="perfil-grupo-video" href="{{ str_starts_with($grupoListado->video_url, 'http') ? $grupoListado->video_url : asset('storage/'.$grupoListado->video_url) }}" target="_blank" rel="noopener">
                                        <i class="fa-solid fa-play"></i> Ver presentación
                                    </a>
                                @endif
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        @elseif ($grupo)
            @php
                $clientesAtendidos = $grupo->reservas->pluck('numero_doc')->filter()->unique()->count();
                $imagenGrupo = $grupo->avatar_url ?: asset('storage/img/inside.jpeg');
            @endphp
            <section class="perfil-hero perfil-grupo-hero" aria-labelledby="nombre-grupo">
                <div class="perfil-avatar perfil-grupo-avatar">
                    <img src="{{ $imagenGrupo }}" alt="Imagen de {{ $grupo->nombre_grupo }}">
                </div>
                <div class="perfil-identidad">
                    <p>Perfil del grupo musical</p>
                    <h1 id="nombre-grupo">{{ $grupo->nombre_grupo }}</h1>
                    @if ($grupo->subgenero)
                        <span>
                            <i class="fa-solid fa-music"></i>
                            {{ $grupo->subgenero?->genero?->nombre_genero ?? '' }}
                            {{ $grupo->subgenero?->nombre_subgenero ? ' · '.$grupo->subgenero->nombre_subgenero : '' }}
                        </span>
                    @endif
                    @if ($grupo->email)
                        <small><i class="fa-solid fa-envelope"></i> {{ $grupo->email }}</small>
                    @endif
                    @if ($grupo->telefono)
                        <small><i class="fa-solid fa-phone"></i> {{ $grupo->telefono }}</small>
                    @endif
                </div>
                <a class="perfil-grupo-edit" href="{{ route('grupo-musical.edit', $grupo) }}">
                    <i class="fa-solid fa-pen"></i> Editar perfil
                </a>
                <div class="perfil-hero__decor" aria-hidden="true">
                    <i class="fa-solid fa-music"></i>
                    <i class="fa-solid fa-headphones"></i>
                </div>
            </section>

            <section class="perfil-resumen" aria-label="Resumen del grupo">
                <article class="perfil-stat">
                    <span class="perfil-stat__icon"><i class="fa-solid fa-ticket"></i></span>
                    <div><strong>{{ $grupo->reservas->count() }}</strong><p>Reservas recibidas</p></div>
                </article>
                <article class="perfil-stat">
                    <span class="perfil-stat__icon"><i class="fa-solid fa-users"></i></span>
                    <div><strong>{{ $clientesAtendidos }}</strong><p>Clientes</p></div>
                </article>
                <article class="perfil-stat">
                    <span class="perfil-stat__icon"><i class="fa-solid fa-star"></i></span>
                    <div><strong>{{ $promedioResenas ?: '—' }}</strong><p>Valoración promedio</p></div>
                </article>
                <article class="perfil-stat">
                    <span class="perfil-stat__icon"><i class="fa-solid fa-calendar-day"></i></span>
                    <div><strong>{{ $proximasReservas->count() }}</strong><p>Próximos eventos</p></div>
                </article>
            </section>

            @if ($proximasReservas->isNotEmpty())
                @php $proxima = $proximasReservas->first(); @endphp
                <section class="perfil-proximo" aria-label="Próximo evento del grupo">
                    <div class="perfil-proximo__date">
                        <strong>{{ \Illuminate\Support\Carbon::parse($proxima->fecha)->format('d') }}</strong>
                        <span>{{ \Illuminate\Support\Carbon::parse($proxima->fecha)->locale('es')->isoFormat('MMM') }}</span>
                    </div>
                    <div class="perfil-proximo__copy">
                        <span>Próximo evento</span>
                        <h2>{{ $proxima->direccion ?: 'Dirección por confirmar' }}</h2>
                        <p>
                            <i class="fa-solid fa-clock"></i> {{ $proxima->hora ? substr($proxima->hora, 0, 5) : 'Hora por confirmar' }}
                            @if ($proxima->usuario)
                                <i class="fa-solid fa-user"></i> {{ trim(($proxima->usuario->nombre ?? '').' '.($proxima->usuario->apellido ?? '')) ?: 'Cliente' }}
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('calendario') }}">Ver calendario <i class="fa-solid fa-arrow-right"></i></a>
                </section>
            @endif

            <section class="perfil-panel perfil-grupo-info" aria-labelledby="datos-grupo">
                <div class="perfil-panel__header">
                    <div><span><i class="fa-solid fa-circle-info"></i></span><h2 id="datos-grupo">Datos del grupo</h2></div>
                </div>
                <dl class="perfil-grupo-datos">
                    <div><dt>NIT</dt><dd>{{ $grupo->nit ?: 'No registrado' }}</dd></div>
                    <div><dt>Nombre del grupo</dt><dd>{{ $grupo->nombre_grupo ?: 'No registrado' }}</dd></div>
                    <div><dt>Teléfono</dt><dd>{{ $grupo->telefono ?: 'No registrado' }}</dd></div>
                    <div><dt>Correo electrónico</dt><dd>{{ $grupo->email ?: 'No registrado' }}</dd></div>
                    <div><dt>Género principal</dt><dd>{{ $grupo->subgenero?->genero?->nombre_genero ?? 'No registrado' }}</dd></div>
                    <div><dt>Subgénero</dt><dd>{{ $grupo->subgenero?->nombre_subgenero ?? 'No registrado' }}</dd></div>
                    <div><dt>Precio por hora</dt><dd>{{ $grupo->precio_hora ? '$'.number_format((float) $grupo->precio_hora, 0, ',', '.') : 'No registrado' }}</dd></div>
                    <div><dt>Representante legal</dt><dd>{{ trim(($representante->nombre ?? '').' '.($representante->apellido ?? '')) ?: 'No registrado' }}</dd></div>
                    <div><dt>Tipo de documento</dt><dd>{{ $representante->tipo_doc ?? 'No registrado' }}</dd></div>
                    <div><dt>Documento representante</dt><dd>{{ $representante->numero_doc ?? 'No registrado' }}</dd></div>
                    <div><dt>Celular representante</dt><dd>{{ $representante->celular ?? 'No registrado' }}</dd></div>
                    <div><dt>Descripción</dt><dd>{{ $grupo->descripcion ?: 'No registrada' }}</dd></div>
                    @if ($grupo->video_url)
                        <div>
                            <dt>Video de presentación</dt>
                            <dd>
                                <a href="{{ str_starts_with($grupo->video_url, 'http') ? $grupo->video_url : asset('storage/'.$grupo->video_url) }}" target="_blank" rel="noopener">Ver video</a>
                            </dd>
                        </div>
                    @endif
                </dl>
                @if ($grupo->logo_url)
                    <div class="perfil-grupo-logo"><img src="{{ $grupo->logo_url }}" alt="Logo de {{ $grupo->nombre_grupo }}"></div>
                @endif
            </section>

            <div class="perfil-grid">
                <section class="perfil-panel" id="reservas-grupo" aria-labelledby="titulo-reservas-grupo">
                    <div class="perfil-panel__header">
                        <div><span><i class="fa-solid fa-calendar-check"></i></span><h2 id="titulo-reservas-grupo">Reservas del grupo</h2></div>
                        <b>{{ $grupo->reservas->count() }}</b>
                    </div>
                    <div class="perfil-lista">
                        @forelse ($grupo->reservas->sortByDesc('fecha')->take(8) as $reserva)
                            <article class="perfil-card">
                                <img class="perfil-card__image" src="{{ $imagenGrupo }}" alt="{{ $grupo->nombre_grupo }}">
                                <div class="perfil-card__body">
                                    <span class="perfil-card__type">Reserva</span>
                                    <h3>{{ $reserva->direccion ?: 'Dirección por confirmar' }}</h3>
                                    <p><i class="fa-solid fa-calendar-days"></i> {{ $reserva->fecha ? \Illuminate\Support\Carbon::parse($reserva->fecha)->format('d/m/Y') : 'Fecha por confirmar' }}</p>
                                    @if ($reserva->hora)
                                        <p><i class="fa-solid fa-clock"></i> {{ substr($reserva->hora, 0, 5) }}</p>
                                    @endif
                                    @if ($reserva->usuario)
                                        <p><i class="fa-solid fa-user"></i> {{ trim(($reserva->usuario->nombre ?? '').' '.($reserva->usuario->apellido ?? '')) ?: 'Cliente' }}</p>
                                    @endif
                                </div>
                                <span class="estado estado-{{ \Illuminate\Support\Str::slug($reserva->estado ?: 'pendiente') }}">{{ $reserva->estado ?: 'Pendiente' }}</span>
                            </article>
                        @empty
                            <div class="perfil-empty">
                                <i class="fa-solid fa-calendar-xmark"></i>
                                <h3>Aún no tienes reservas</h3>
                                <p>Cuando reserven tu grupo musical, aparecerá aquí.</p>
                                <a href="{{ route('calendario') }}">Ver calendario</a>
                            </div>
                        @endforelse
                    </div>
                </section>

                <section class="perfil-panel" id="resenas-grupo" aria-labelledby="titulo-resenas-grupo">
                    <div class="perfil-panel__header">
                        <div><span><i class="fa-solid fa-star"></i></span><h2 id="titulo-resenas-grupo">Reseñas del grupo</h2></div>
                        <b>{{ $grupo->resenas->count() }}</b>
                    </div>
                    <div class="perfil-lista">
                        @forelse ($grupo->resenas->sortByDesc('fecha')->take(8) as $resena)
                            <article class="perfil-review">
                                <div class="perfil-review__author">
                                    <div class="perfil-review__avatar"><span>{{ mb_substr($resena->nombre_usuario ?: 'U', 0, 1) }}</span></div>
                                    <div><h3>{{ $resena->nombre_usuario ?: 'Usuario' }}</h3><p>{{ $grupo->nombre_grupo }}</p></div>
                                </div>
                                <div class="perfil-review__stars" aria-label="{{ $resena->numero_estrellas }} de 5 estrellas">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <i class="{{ $i <= ($resena->numero_estrellas ?? 0) ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                                    @endfor
                                </div>
                                <p class="perfil-review__text">{{ $resena->comentario ?: 'Sin comentario.' }}</p>
                                @if ($resena->fecha)
                                    <time datetime="{{ $resena->fecha->toDateString() }}">{{ $resena->fecha->format('d/m/Y') }}</time>
                                @endif
                            </article>
                        @empty
                            <div class="perfil-empty">
                                <i class="fa-solid fa-comment-slash"></i>
                                <h3>Aún no hay reseñas</h3>
                                <p>Las opiniones de tus clientes aparecerán aquí.</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>

            <section class="perfil-inspiracion" aria-label="Administrar grupo musical">
                <div class="perfil-inspiracion__icon" aria-hidden="true"><i class="fa-solid fa-guitar"></i></div>
                <div>
                    <span>Tu grupo en MusikEventos</span>
                    <h2>Administra tu música y tus próximos eventos</h2>
                    <p>Actualiza la información de tu grupo o consulta las fechas reservadas.</p>
                </div>
                <a href="{{ route('grupo-musical.edit', $grupo) }}">Editar grupo <i class="fa-solid fa-arrow-right"></i></a>
            </section>
        @else
            <section class="perfil-panel perfil-grupo-sin-grupo" aria-labelledby="sin-grupo-titulo">
                <div class="perfil-empty">
                    <i class="fa-solid fa-users"></i>
                    <h1 id="sin-grupo-titulo">Aún no tienes un grupo asociado</h1>
                    <p>Registra tu grupo para completar su perfil y consultar aquí sus datos, reservas y reseñas.</p>
                    <a href="{{ route('grupo.musical') }}">
                        <i class="fa-solid fa-plus"></i> Registrar mi grupo
                    </a>
                </div>
            </section>
        @endif
    </main>
</body>
</html>

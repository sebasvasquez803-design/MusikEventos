<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @vite('resources/css/admin.css')
    <title>Administrador</title>
</head>
<body class="admin-page">
    <header class="admin-header">
        <div class="admin-header__inner">
            <a href="{{ route('home') }}" class="button" aria-label="Volver al inicio">
                <div class="button-box">
                    <span class="button-elem">
                        <svg viewBox="0 0 46 40" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M46 20.038c0-.7-.3-1.5-.8-2.1l-16-17c-1.1-1-3.2-1.4-4.4-.3-1.2 1.1-1.2 3.3 0 4.4l11.3 11.9H3c-1.7 0-3 1.3-3 3s1.3 3 3 3h33.1l-11.3 11.9c-1 1-1.2 3.3 0 4.4 1.2 1.1 3.3.8 4.4-.3l16-17c.5-.5.8-1.1.8-1.9z"></path>
                        </svg>
                    </span>
                    <span class="button-elem">
                        <svg viewBox="0 0 46 40" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M46 20.038c0-.7-.3-1.5-.8-2.1l-16-17c-1.1-1-3.2-1.4-4.4-.3-1.2 1.1-1.2 3.3 0 4.4l11.3 11.9H3c-1.7 0-3 1.3-3 3s1.3 3 3 3h33.1l-11.3 11.9c-1 1-1.2 3.3 0 4.4 1.2 1.1 3.3.8 4.4-.3l16-17c.5-.5.8-1.1.8-1.9z"></path>
                        </svg>
                    </span>
                </div>
            </a>
            <div class="admin-header__content">
                <span class="admin-header__eyebrow">MUSIKEVENTOS · GESTIÓN</span>
                <h1>Panel de administración</h1>
                <p>Administra el catálogo y las cuentas de la plataforma desde un solo lugar.</p>
            </div>
            <img class="logo" src="{{ asset('storage/img/grupos/logoMusikEventos.png') }}" alt="MusikEventos">
        </div>
    </header>
    <main class="admin-panel">
      <section class="admin-overview" aria-label="Resumen de la plataforma">
          <div class="admin-overview__heading">
              <div>
                  <span class="admin-section-eyebrow">RESUMEN DE LA PLATAFORMA</span>
                  <h2>Actividad general</h2>
              </div>
              <div class="admin-live-status" role="status" aria-live="polite">
                  <span class="admin-live-status__dot" aria-hidden="true"></span>
                  <span id="admin-refresh-status">Actualizado {{ \Illuminate\Support\Carbon::parse($statisticsUpdatedAt)->format('H:i:s') }}</span>
                  <button class="admin-refresh-button" id="admin-refresh-button" type="button" aria-label="Actualizar estadísticas ahora">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5m10-1a7 7 0 0 0-12-4L4 12m16 0-3 5a7 7 0 0 1-12-4"></path></svg>
                      Actualizar
                  </button>
              </div>
          </div>
          <div class="admin-stats-grid">
              <article class="admin-stat-card" data-stat-card="profiles">
                  <span class="admin-stat-card__icon" aria-hidden="true">P</span>
                  <span class="admin-stat-card__label">Perfiles registrados</span>
                  <strong class="admin-stat-card__value" data-stat="profiles">{{ number_format($statistics['profiles'], 0, ',', '.') }}</strong>
                  <span class="admin-stat-card__hint">Clientes, representantes y artistas</span>
              </article>
              <article class="admin-stat-card" data-stat-card="groups">
                  <span class="admin-stat-card__icon" aria-hidden="true">G</span>
                  <span class="admin-stat-card__label">Grupos musicales</span>
                  <strong class="admin-stat-card__value" data-stat="groups">{{ number_format($statistics['groups'], 0, ',', '.') }}</strong>
                  <span class="admin-stat-card__hint">Grupos en el catálogo</span>
              </article>
              <article class="admin-stat-card" data-stat-card="genres">
                  <span class="admin-stat-card__icon" aria-hidden="true">♪</span>
                  <span class="admin-stat-card__label">Géneros musicales</span>
                  <strong class="admin-stat-card__value" data-stat="genres">{{ number_format($statistics['genres'], 0, ',', '.') }}</strong>
                  <span class="admin-stat-card__hint">Categorías disponibles</span>
              </article>
              <article class="admin-stat-card" data-stat-card="reservations">
                  <span class="admin-stat-card__icon" aria-hidden="true">R</span>
                  <span class="admin-stat-card__label">Reservas</span>
                  <strong class="admin-stat-card__value" data-stat="reservations">{{ number_format($statistics['reservations'], 0, ',', '.') }}</strong>
                  <span class="admin-stat-card__hint">Solicitudes registradas</span>
              </article>
          </div>
      </section>

      <section class="admin-administrators" aria-labelledby="admin-administrators-title">
          <div class="admin-overview__heading">
              <div>
                  <span class="admin-section-eyebrow">ACCESO Y EQUIPO</span>
                  <h2 id="admin-administrators-title">Administradores autorizados</h2>
              </div>
              <span class="admin-administrators__count"><strong data-stat="administrators">{{ number_format($statistics['administrators'], 0, ',', '.') }}</strong> cuentas</span>
          </div>
          <ul class="admin-administrator-list" id="admin-administrator-list" aria-live="polite">
              @forelse ($administrators as $administrator)
                  <li class="admin-administrator">
                      <span class="admin-administrator__avatar" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($administrator['name'], 0, 1)) }}</span>
                      <span class="admin-administrator__details">
                          <strong>{{ $administrator['name'] }}</strong>
                          <span>{{ $administrator['email'] }}</span>
                      </span>
                      <span class="admin-administrator__badge">Administrador</span>
                  </li>
              @empty
                  <li class="admin-administrator-list__empty">No hay cuentas administradoras registradas.</li>
              @endforelse
          </ul>
      </section>

      <section class="admin-grid">
          {{-- Tarjeta de géneros. --}}
          <article class="admin-card">
              <div class="admin-card__heading">
                  <h2>Género</h2>
                  <span class="admin-card__count"><strong>{{ $generos->count() }}</strong> visibles</span>
              </div>

              <form method="GET" action="{{ route('panel.admin') }}">
                  <input type="hidden" name="entidad" value="genero">
                  <input type="search" name="nombre" value="{{ $entidad === 'genero' ? $nombre : '' }}" placeholder="Buscar por iniciales">
                  <button type="submit">Buscar</button>
              </form>

              <ul class="admin-list">
                  @forelse ($generos as $genero)
                      <li>
                          <span>{{ $genero->nombre_genero }}</span>
                          <div class="admin-item-actions">
                              <a href="{{ route('generos.edit', $genero) }}">Editar</a>
                              <form method="POST" action="{{ route('generos.destroy', $genero) }}" onsubmit="return confirm('¿Deseas eliminar este género?');">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit">Eliminar</button>
                              </form>
                          </div>
                      </li>
                  @empty
                      <li class="admin-list__empty">No hay géneros</li>
                  @endforelse
              </ul>

              <div class="admin-actions">
                  <a href="{{ route('generos.create') }}">Nuevo</a>
                  <a class="admin-expand-toggle" aria-expanded="{{ $mostrar === 'genero' ? 'true' : 'false' }}" href="{{ route('panel.admin', ['entidad' => 'genero', 'nombre' => $entidad === 'genero' ? $nombre : null, 'mostrar' => $mostrar === 'genero' ? null : 'genero']) }}">{{ $mostrar === 'genero' ? 'Mostrar menos' : 'Mostrar más' }}</a>
              </div>
          </article>

          <article class="admin-card">
              <div class="admin-card__heading">
                  <h2>Sub Género</h2>
                  <span class="admin-card__count"><strong>{{ $subgeneros->count() }}</strong> visibles</span>
              </div>

              <form method="GET" action="{{ route('panel.admin') }}">
                  <input type="hidden" name="entidad" value="subgenero">
                  <input type="search" name="nombre" value="{{ $entidad === 'subgenero' ? $nombre : '' }}" placeholder="Buscar por iniciales">
                  <button type="submit">Buscar</button>
              </form>

              <ul class="admin-list">
                  @forelse ($subgeneros as $subgenero)
                      <li>
                          <span>{{ $subgenero->nombre_subgenero }}</span>
                          <div class="admin-item-actions">
                              <a href="{{ route('sub-generos.edit', $subgenero) }}">Editar</a>
                              <form method="POST" action="{{ route('sub-generos.destroy', $subgenero) }}" onsubmit="return confirm('¿Deseas eliminar este subgénero?');">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit">Eliminar</button>
                              </form>
                          </div>
                      </li>
                  @empty
                      <li class="admin-list__empty">No hay subgéneros</li>
                  @endforelse
              </ul>

              <div class="admin-actions">
                  <a href="{{ route('sub-generos.create') }}">Nuevo</a>
                  <a class="admin-expand-toggle" aria-expanded="{{ $mostrar === 'subgenero' ? 'true' : 'false' }}" href="{{ route('panel.admin', ['entidad' => 'subgenero', 'nombre' => $entidad === 'subgenero' ? $nombre : null, 'mostrar' => $mostrar === 'subgenero' ? null : 'subgenero']) }}">{{ $mostrar === 'subgenero' ? 'Mostrar menos' : 'Mostrar más' }}</a>
              </div>
          </article>

          {{-- Tarjeta de clientes. Como los clientes también viven en la tabla usuario,
               aquí se usa id_tipo_persona = 3 para filtrar solo ese tipo. --}}
          <article class="admin-card">
              <div class="admin-card__heading">
                  <h2>Cliente</h2>
                  <span class="admin-card__count"><strong>{{ $clientes->count() }}</strong> visibles</span>
              </div>

              <form method="GET" action="{{ route('panel.admin') }}">
                  <input type="hidden" name="entidad" value="cliente">
                  <input type="search" name="nombre" value="{{ $entidad === 'cliente' ? $nombre : '' }}" placeholder="Buscar por iniciales">
                  <button type="submit">Buscar</button>
              </form>

              <ul class="admin-list">
                  @forelse ($clientes as $cliente)
                      <li>
                          <span>{{ $cliente->nombre ?? 'Cliente' }} {{ $cliente->apellido ?? '' }}</span>
                          <div class="admin-item-actions">
                              <a href="{{ route('usuarios.edit', $cliente) }}">Editar</a>
                              <form method="POST" action="{{ route('usuarios.destroy', $cliente) }}" onsubmit="return confirm('¿Deseas eliminar este cliente?');">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit">Eliminar</button>
                              </form>
                          </div>
                      </li>
                  @empty
                      <li class="admin-list__empty">No hay clientes</li>
                  @endforelse
              </ul>

              <div class="admin-actions">
                  <a href="{{ route('usuarios.create') }}?tipo_persona=3">Nuevo</a>
                  <a class="admin-expand-toggle" aria-expanded="{{ $mostrar === 'cliente' ? 'true' : 'false' }}" href="{{ route('panel.admin', ['entidad' => 'cliente', 'nombre' => $entidad === 'cliente' ? $nombre : null, 'mostrar' => $mostrar === 'cliente' ? null : 'cliente']) }}">{{ $mostrar === 'cliente' ? 'Mostrar menos' : 'Mostrar más' }}</a>
              </div>
          </article>

          <article class="admin-card">
              <div class="admin-card__heading">
                  <h2>Grupo Musical</h2>
                  <span class="admin-card__count"><strong>{{ $grupos->count() }}</strong> visibles</span>
              </div>

              <form method="GET" action="{{ route('panel.admin') }}">
                  <input type="hidden" name="entidad" value="grupo">
                  <input type="search" name="nombre" value="{{ $entidad === 'grupo' ? $nombre : '' }}" placeholder="Buscar por iniciales">
                  <button type="submit">Buscar</button>
              </form>

              <ul class="admin-list">
                  @forelse ($grupos as $grupo)
                      <li>
                          <span>{{ $grupo->nombre_grupo }}</span>
                          <div class="admin-item-actions">
                              <a href="{{ route('grupos.edit', $grupo) }}">Editar</a>
                              <form method="POST" action="{{ route('grupos.destroy', $grupo) }}" onsubmit="return confirm('¿Deseas eliminar este grupo?');">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit">Eliminar</button>
                              </form>
                          </div>
                      </li>
                  @empty
                      <li class="admin-list__empty">No hay grupos</li>
                  @endforelse
              </ul>

              <div class="admin-actions">
                  <a href="{{ route('grupos.create') }}">Nuevo</a>
                  <a class="admin-expand-toggle" aria-expanded="{{ $mostrar === 'grupo' ? 'true' : 'false' }}" href="{{ route('panel.admin', ['entidad' => 'grupo', 'nombre' => $entidad === 'grupo' ? $nombre : null, 'mostrar' => $mostrar === 'grupo' ? null : 'grupo']) }}">{{ $mostrar === 'grupo' ? 'Mostrar menos' : 'Mostrar más' }}</a>
              </div>
          </article>

          {{-- Tarjeta de representantes legales. Aquí se usa usuario con id_tipo_persona = 1. --}}
          <article class="admin-card">
              <div class="admin-card__heading">
                  <h2>Representante Legal</h2>
                  <span class="admin-card__count"><strong>{{ $representantes->count() }}</strong> visibles</span>
              </div>

              <form method="GET" action="{{ route('panel.admin') }}">
                  <input type="hidden" name="entidad" value="representante">
                  <input type="search" name="nombre" value="{{ $entidad === 'representante' ? $nombre : '' }}" placeholder="Buscar por iniciales">
                  <button type="submit">Buscar</button>
              </form>

              <ul class="admin-list">
                  @forelse ($representantes as $representante)
                      <li>
                          <span>{{ $representante->nombre ?? 'Representante' }} {{ $representante->apellido ?? '' }}</span>
                          <div class="admin-item-actions">
                              <a href="{{ route('usuarios.edit', $representante) }}">Editar</a>
                              <form method="POST" action="{{ route('usuarios.destroy', $representante) }}" onsubmit="return confirm('¿Deseas eliminar este representante?');">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit">Eliminar</button>
                              </form>
                          </div>
                      </li>
                  @empty
                      <li class="admin-list__empty">No hay representantes</li>
                  @endforelse
              </ul>

              <div class="admin-actions">
                  <a href="{{ route('usuarios.create') }}?tipo_persona=1">Nuevo</a>
                  <a class="admin-expand-toggle" aria-expanded="{{ $mostrar === 'representante' ? 'true' : 'false' }}" href="{{ route('panel.admin', ['entidad' => 'representante', 'nombre' => $entidad === 'representante' ? $nombre : null, 'mostrar' => $mostrar === 'representante' ? null : 'representante']) }}">{{ $mostrar === 'representante' ? 'Mostrar menos' : 'Mostrar más' }}</a>
              </div>
          </article>

          {{-- Tarjeta de artistas solistas. Aquí se usa id_tipo_persona = 2. --}}
          <article class="admin-card">
              <div class="admin-card__heading">
                  <h2>Artista Solista</h2>
                  <span class="admin-card__count"><strong>{{ $artistas->count() }}</strong> visibles</span>
              </div>

              <form method="GET" action="{{ route('panel.admin') }}">
                  <input type="hidden" name="entidad" value="artista">
                  <input type="search" name="nombre" value="{{ $entidad === 'artista' ? $nombre : '' }}" placeholder="Buscar por iniciales">
                  <button type="submit">Buscar</button>
              </form>

              <ul class="admin-list">
                  @forelse ($artistas as $artista)
                      <li>
                          <span>{{ $artista->nombre ?? 'Artista' }} {{ $artista->apellido ?? '' }}</span>
                          <div class="admin-item-actions">
                              <a href="{{ route('usuarios.edit', $artista) }}">Editar</a>
                              <form method="POST" action="{{ route('usuarios.destroy', $artista) }}" onsubmit="return confirm('¿Deseas eliminar este artista?');">
                                  @csrf
                                  @method('DELETE')
                                  <button type="submit">Eliminar</button>
                              </form>
                          </div>
                      </li>
                  @empty
                      <li class="admin-list__empty">No hay artistas</li>
                  @endforelse
              </ul>

              <div class="admin-actions">
                  <a href="{{ route('usuarios.create') }}?tipo_persona=2">Nuevo</a>
                  <a class="admin-expand-toggle" aria-expanded="{{ $mostrar === 'artista' ? 'true' : 'false' }}" href="{{ route('panel.admin', ['entidad' => 'artista', 'nombre' => $entidad === 'artista' ? $nombre : null, 'mostrar' => $mostrar === 'artista' ? null : 'artista']) }}">{{ $mostrar === 'artista' ? 'Mostrar menos' : 'Mostrar más' }}</a>
              </div>
          </article>
    </main>
    <script>
        (() => {
            const refreshButton = document.getElementById('admin-refresh-button');
            const refreshStatus = document.getElementById('admin-refresh-status');
            const liveStatus = document.querySelector('.admin-live-status');
            const administratorList = document.getElementById('admin-administrator-list');
            const numberFormat = new Intl.NumberFormat('es-CO');
            let isRefreshing = false;

            const renderAdministrators = (administrators) => {
                administratorList.replaceChildren();

                if (administrators.length === 0) {
                    const emptyMessage = document.createElement('li');
                    emptyMessage.className = 'admin-administrator-list__empty';
                    emptyMessage.textContent = 'No hay cuentas administradoras registradas.';
                    administratorList.append(emptyMessage);
                    return;
                }

                administrators.forEach((administrator) => {
                    const item = document.createElement('li');
                    item.className = 'admin-administrator';

                    const avatar = document.createElement('span');
                    avatar.className = 'admin-administrator__avatar';
                    avatar.setAttribute('aria-hidden', 'true');
                    avatar.textContent = Array.from(administrator.name)[0]?.toLocaleUpperCase('es-CO') ?? '';

                    const details = document.createElement('span');
                    details.className = 'admin-administrator__details';
                    const name = document.createElement('strong');
                    name.textContent = administrator.name;
                    const email = document.createElement('span');
                    email.textContent = administrator.email;
                    details.append(name, email);

                    const badge = document.createElement('span');
                    badge.className = 'admin-administrator__badge';
                    badge.textContent = 'Administrador';
                    item.append(avatar, details, badge);
                    administratorList.append(item);
                });
            };

            const refreshStatistics = async () => {
                if (isRefreshing) {
                    return;
                }

                isRefreshing = true;
                refreshButton.disabled = true;
                refreshButton.classList.add('is-refreshing');
                refreshStatus.textContent = 'Actualizando…';

                try {
                    const response = await fetch(@json(route('panel.admin.statistics')), {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });

                    if (!response.ok) {
                        throw new Error(`Error HTTP ${response.status}`);
                    }

                    const dashboard = await response.json();

                    Object.entries(dashboard.statistics).forEach(([key, value]) => {
                        const statistic = document.querySelector(`[data-stat="${key}"]`);
                        if (statistic) {
                            statistic.textContent = numberFormat.format(value);
                        }
                    });

                    renderAdministrators(dashboard.administrators);
                    const updatedAt = new Date(dashboard.statisticsUpdatedAt);
                    refreshStatus.textContent = `Actualizado ${updatedAt.toLocaleTimeString('es-CO')}`;
                    liveStatus.classList.remove('is-error');
                } catch (error) {
                    console.error('No se pudieron actualizar las estadísticas del panel:', error);
                    refreshStatus.textContent = 'No se pudo actualizar. Intenta de nuevo.';
                    liveStatus.classList.add('is-error');
                } finally {
                    isRefreshing = false;
                    refreshButton.disabled = false;
                    refreshButton.classList.remove('is-refreshing');
                }
            };

            refreshButton.addEventListener('click', refreshStatistics);
            window.setInterval(refreshStatistics, 30000);
        })();
    </script>
</body>
</html>

<!DOCTYPE html>
<html lang="es">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi perfil | MusikEventos</title>
    <link rel="shortcut icon" href="{{ asset('storage/img/grupos/logoMusikEventos.png') }}" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    @vite(['resources/css/perfil.css', 'resources/js/transicion.js'])
</head>
<body>
    <header class="perfil-header">
        <div class="hambu">
            <a href="#"><i class="fa-solid fa-bars"></i></a>
        </div>
        <nav class="sub_menu perfil-menu" aria-label="Menú del perfil" aria-hidden="true">
            <a href="{{ route('perfil') }}"><i class="fa-solid fa-user"></i> Mi perfil</a>
            <a href="{{ route('calendario') }}"><i class="fa-solid fa-calendar-days"></i> Calendario</a>
            <a href="{{ route('home') }}"><i class="fa-solid fa-music"></i> Explorar grupos</a>
        </nav>
        <a href="{{ route('home') }}" class="perfil-back nav-calendar-link" aria-label="Volver al inicio">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Volver al inicio</span>
        </a>
        <img src="{{ asset('storage/img/grupos/logoMusikEventos.png') }}" alt="MusikEventos">
    </header>

    <main class="perfil-page">
        @if (session('success'))
            <div class="perfil-alert" role="status">
                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->has('avatar'))
            <div class="perfil-alert perfil-alert--error" role="alert">
                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                {{ $errors->first('avatar') }}
            </div>
        @endif

        <section class="perfil-hero" aria-labelledby="perfil-nombre">
            <form class="perfil-avatar-form" method="POST" action="{{ route('perfil.avatar.update') }}" enctype="multipart/form-data">
                @csrf
                <div class="perfil-avatar">
                    @if ($avatar)
                        <img id="perfil-avatar-preview" src="{{ $avatar }}" alt="Foto de perfil de {{ $nombreCompleto }}">
                    @else
                        <span id="perfil-avatar-preview" aria-hidden="true">{{ collect(explode(' ', $nombreCompleto))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('') }}</span>
                    @endif
                </div>
                <label class="perfil-avatar-change" for="avatar">
                    <i class="fa-solid fa-camera" aria-hidden="true"></i>
                    <span>Cambiar foto</span>
                </label>
                <input class="perfil-avatar-input" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/jpg,image/webp" required>
            </form>
            <div class="perfil-identidad">
                <p>Perfil de usuario</p>
                <h1 id="perfil-nombre">{{ $nombreCompleto }}</h1>
                @if (auth()->user()->email)
                    <span><i class="fa-solid fa-envelope"></i> {{ auth()->user()->email }}</span>
                @endif
                @if ($usuario?->fecha_registro)
                    <small><i class="fa-solid fa-clock-rotate-left"></i> Miembro desde {{ $usuario->fecha_registro->format('M Y') }}</small>
                @endif
            </div>
            <div class="perfil-hero__decor" aria-hidden="true">
                <i class="fa-solid fa-music"></i>
                <i class="fa-solid fa-headphones"></i>
            </div>
        </section>


        <section class="perfil-resumen" id="resumen-perfil" aria-label="Resumen de actividad">
            <article class="perfil-stat">
                <span class="perfil-stat__icon"><i class="fa-solid fa-ticket"></i></span>
                <div>
                    <strong>{{ $reservas->count() }}</strong>
                    <p>Reservas realizadas</p>
                </div>
            </article>
            <article class="perfil-stat">
                <span class="perfil-stat__icon"><i class="fa-solid fa-users"></i></span>
                <div>
                    <strong>{{ $gruposReservados }}</strong>
                    <p>Grupos reservados</p>
                </div>
            </article>
            <article class="perfil-stat">
                <span class="perfil-stat__icon"><i class="fa-solid fa-star"></i></span>
                <div>
                    <strong>{{ $promedioResenas ?: '—' }}</strong>
                    <p>Valoración promedio</p>
                </div>
            </article>
            <article class="perfil-stat">
                <span class="perfil-stat__icon"><i class="fa-solid fa-calendar-day"></i></span>
                <div>
                    <strong>{{ $proximas->count() }}</strong>
                    <p>Próximos eventos</p>
                </div>
            </article>
        </section>

        @if ($proximas->isNotEmpty())
            @php $proximo = $proximas->first(); @endphp
            <section class="perfil-proximo" aria-label="Próxima reserva">
                <div class="perfil-proximo__date">
                    <strong>{{ \Illuminate\Support\Carbon::parse($proximo->fecha)->format('d') }}</strong>
                    <span>{{ \Illuminate\Support\Carbon::parse($proximo->fecha)->locale('es')->isoFormat('MMM') }}</span>
                </div>
                <div class="perfil-proximo__copy">
                    <span>Tu próximo evento</span>
                    <h2>{{ $proximo->grupoMusical?->nombre_grupo ?? 'Grupo musical' }}</h2>
                    <p>
                        <i class="fa-solid fa-clock"></i> {{ $proximo->hora ? substr($proximo->hora, 0, 5) : 'Hora por confirmar' }}
                        @if ($proximo->direccion)
                            <i class="fa-solid fa-location-dot"></i> {{ $proximo->direccion }}
                        @endif
                    </p>
                </div>
                <a href="#reservas-perfil">Ver detalles <i class="fa-solid fa-arrow-right"></i></a>
            </section>
        @endif

        <div class="perfil-grid">
            <section class="perfil-panel" id="reservas-perfil" aria-labelledby="titulo-reservas">
                <div class="perfil-panel__header">
                    <div>
                        <span><i class="fa-solid fa-calendar-check"></i></span>
                        <h2 id="titulo-reservas">Mis reservas</h2>
                    </div>
                    <b>{{ $reservas->count() }}</b>
                </div>

                <div class="perfil-lista">
                    @forelse ($reservas as $reserva)
                        @php
                            $grupo = $reserva->grupoMusical;
                            $grupoImagen = $grupo?->avatar
                                ? (str_starts_with($grupo->avatar, 'http') ? $grupo->avatar : asset('storage/'.$grupo->avatar))
                                : asset('storage/img/inside.jpeg');
                        @endphp
                        <article class="perfil-card">
                            <img class="perfil-card__image" src="{{ $grupoImagen }}" alt="{{ $grupo?->nombre_grupo ?? 'Grupo musical' }}" loading="lazy" decoding="async">
                            <div class="perfil-card__body">
                                <span class="perfil-card__type">Grupo reservado</span>
                                <h3>{{ $grupo?->nombre_grupo ?? 'Grupo musical' }}</h3>
                                <p><i class="fa-solid fa-calendar-days"></i> {{ $reserva->fecha ? \Illuminate\Support\Carbon::parse($reserva->fecha)->format('d/m/Y') : 'Fecha por confirmar' }}</p>
                                @if ($reserva->hora)
                                    <p><i class="fa-solid fa-clock"></i> {{ substr($reserva->hora, 0, 5) }}</p>
                                @endif
                                @if ($reserva->direccion)
                                    <p><i class="fa-solid fa-location-dot"></i> {{ $reserva->direccion }}</p>
                                @endif
                            </div>
                            <span class="estado estado-{{ \Illuminate\Support\Str::slug($reserva->estado ?: 'pendiente') }}">
                                {{ $reserva->estado ?: 'Pendiente' }}
                            </span>
                        </article>
                    @empty
                        <div class="perfil-empty">
                            <i class="fa-solid fa-calendar-xmark"></i>
                            <h3>Aún no tienes reservas</h3>
                            <p>Cuando reserves un grupo musical, aparecerá aquí.</p>
                            <a href="{{ route('home') }}">Explorar grupos</a>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="perfil-panel" id="resenas-perfil" aria-labelledby="titulo-resenas">
                <div class="perfil-panel__header">
                    <div>
                        <span><i class="fa-solid fa-star"></i></span>
                        <h2 id="titulo-resenas">Mis reseñas</h2>
                    </div>
                    <b>{{ $resenas->count() }}</b>
                </div>

                <div class="perfil-lista">
                    @forelse ($resenas as $resena)
                        <article class="perfil-review">
                            <div class="perfil-review__author">
                                <div class="perfil-review__avatar">
                                    @if ($avatar)
                                        <img src="{{ $avatar }}" alt="" loading="lazy" decoding="async">
                                    @else
                                        <span>{{ mb_substr($nombreCompleto, 0, 1) }}</span>
                                    @endif
                                </div>
                                <div>
                                    <h3>{{ $nombreCompleto }}</h3>
                                    <p>{{ $resena->grupoMusical?->nombre_grupo ?? 'Grupo musical' }}</p>
                                </div>
                            </div>
                            <div class="perfil-review__stars" aria-label="{{ $resena->numero_estrellas }} de 5 estrellas">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= ($resena->numero_estrellas ?? 0) ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                                @endfor
                            </div>
                            <p class="perfil-review__text">{{ $resena->comentario ?: 'Sin comentario.' }}</p>
                            @if ($resena->fecha)
                                <time datetime="{{ $resena->fecha->toDateString() }}">
                                    {{ $resena->fecha->format('d/m/Y') }}
                                </time>
                            @endif
                        </article>
                    @empty
                        <div class="perfil-empty">
                            <i class="fa-solid fa-comment-slash"></i>
                            <h3>Aún no has publicado reseñas</h3>
                            <p>Comparte tu experiencia después de asistir a un evento.</p>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        <section class="perfil-inspiracion" aria-label="Descubrir más música">
            <div class="perfil-inspiracion__icon" aria-hidden="true">
                <i class="fa-solid fa-guitar"></i>
            </div>
            <div>
                <span>Descubre tu próximo show</span>
                <h2>Hay una nueva experiencia musical esperándote</h2>
                <p>Explora grupos, reserva tu favorito y comparte cómo fue la experiencia.</p>
            </div>
            <a href="{{ route('home') }}#explorar">
                Buscar grupos
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        </section>

        <div class="perfil-notas" aria-hidden="true">
            <i class="fa-solid fa-music"></i>
            <i class="fa-solid fa-compact-disc"></i>
            <i class="fa-solid fa-microphone-lines"></i>
            <i class="fa-solid fa-headphones"></i>
        </div>
    </main>
    <script>
        const avatarInput = document.getElementById('avatar');
        const avatarPreview = document.getElementById('perfil-avatar-preview');
        const avatarForm = avatarInput?.closest('form');

        avatarInput?.addEventListener('change', () => {
            const [file] = avatarInput.files;
            if (!file) {
                return;
            }

            const previewUrl = URL.createObjectURL(file);
            if (avatarPreview?.tagName === 'IMG') {
                avatarPreview.src = previewUrl;
            } else if (avatarPreview) {
                const previewImage = document.createElement('img');
                previewImage.id = 'perfil-avatar-preview';
                previewImage.alt = 'Vista previa de la foto de perfil';
                previewImage.src = previewUrl;
                avatarPreview.replaceWith(previewImage);
            }

            avatarForm?.submit();
        });
    </script>
</body>
</html>

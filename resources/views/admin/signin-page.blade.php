{{-- Sign-in page body — full implementation of
     design/sat-ica-admin-signin/01-frontis-wall.html.
     Rendered as the Livewire component view (inside {{ $slot }}), so every
     wire:model / wire:submit below is bound to App\Filament\Auth\Pages\Login. --}}
<main class="shell">
    {{-- ====== Brand wall ====== --}}
    <section class="wall" aria-label="Superintendencia de Administración Tributaria de Ica">
        <div class="wall-brand">
            <img src="{{ asset('sat_logo.jpeg') }}" alt="Logotipo del SAT Ica" width="52" height="52">
            <div class="legal">Superintendencia de Administración Tributaria de Ica</div>
        </div>

        <div class="wall-copy">
            <p class="eyebrow">Portal institucional</p>
            <h2>Gestión de noticias y contenido oficial</h2>
            <p>Espacio reservado al personal autorizado para publicar noticias y mantener la información institucional al día.</p>
        </div>

        <p class="wall-foot">© {{ date('Y') }} SAT Ica — Superintendencia de Administración Tributaria de Ica</p>
    </section>

    {{-- ====== Form side ====== --}}
    <section class="form-side" aria-labelledby="signin-heading">
        <div class="form-card">
            <div class="card">
                <h1 id="signin-heading">Iniciar sesión</h1>
                <p class="sub">Acceda con su cuenta institucional.</p>

                @error('data.email')
                    <div class="msg-error show" role="alert">{{ $message }}</div>
                @enderror

                @if (filled($this->userUndertakingMultiFactorAuthentication))
                    {{-- Second factor pending: Filament owns this form (its
                         schema components need Filament's stylesheet, pushed here). --}}
                    @push('styles')
                        @filamentStyles
                    @endpush

                    <div class="mf-challenge">
                        {{ $this->content }}
                    </div>
                @else
                    <form wire:submit="authenticate" novalidate>
                        <div class="field">
                            <label for="email-inside">Correo institucional</label>
                            <input
                                id="email-inside"
                                type="email"
                                autocomplete="username"
                                placeholder="nombre@sat-ica.gob.pe"
                                required
                                wire:model.blur="data.email"
                            >
                        </div>

                        <div class="field">
                            <label for="password">Contraseña</label>
                            <input
                                id="password"
                                type="password"
                                autocomplete="current-password"
                                required
                                wire:model.blur="data.password"
                            >
                        </div>

                        <div class="row-remember">
                            <label>
                                <input type="checkbox" wire:model="data.remember">
                                Recordarme
                            </label>
                        </div>

                        <button class="btn-primary" type="submit" wire:loading.attr="disabled">
                            Ingresar
                        </button>
                    </form>
                @endif
            </div>

            <p class="form-foot">Esta es una página de uso interno. <a href="{{ route('home') }}">Volver al inicio del portal</a></p>
        </div>
    </section>
</main>

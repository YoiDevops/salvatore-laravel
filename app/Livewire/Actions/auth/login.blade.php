<?php

use App\Mail\PasswordChanged;
use App\Mail\PasswordRecoveryCode;
use App\Concerns\PasswordValidationRules;
use App\Models\Solicitud;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

new #[Layout('layouts.auth')] class extends Component {
    use PasswordValidationRules;
    public bool $recoveryOpen = false;
    public int $recoveryStep = 1;
    public string $recoveryEmail = '';
    public string $recoveryDocument = '';
    public string $recoveryCode = '';
    public string $newPassword = '';
    public string $newPasswordConfirmation = '';
    public string $recoveryNotice = '';
    public string $recoveryError = '';
    public string $recoverySuccess = '';

    public function mount(): void
    {
        $this->recoveryOpen = request()->boolean('recuperar');
    }

    public function openRecovery(): void
    {
        $this->resetRecoveryState();
        $this->recoverySuccess = '';
        $this->recoveryOpen = true;
    }

    public function closeRecovery(): void
    {
        $this->recoveryOpen = false;
        $this->resetRecoveryState();
        Cache::forget($this->recoveryCacheKey());
    }

    public function sendRecoveryCode(): void
    {
        $this->validate([
            'recoveryEmail' => ['required', 'email', 'max:100'],
            'recoveryDocument' => ['nullable', 'string', 'max:30'],
        ], [], [
            'recoveryEmail' => 'correo electrónico',
            'recoveryDocument' => 'número de documento',
        ]);

        $email = mb_strtolower(trim($this->recoveryEmail));
        $document = trim($this->recoveryDocument);
        $throttleKey = $this->recoveryThrottleKey($email);
        $ipThrottleKey = $this->recoveryIpThrottleKey();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)
            || RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            $this->recoveryStep = 2;
            $this->recoveryNotice = $this->genericRecoveryNotice();

            return;
        }

        RateLimiter::hit($throttleKey, 3600);
        RateLimiter::hit($ipThrottleKey, 3600);

        $resendKey = $this->recoveryResendKey($email);
        if (RateLimiter::tooManyAttempts($resendKey, 1)) {
            $this->recoveryStep = 2;
            $this->recoveryNotice = $this->genericRecoveryNotice();

            return;
        }
        RateLimiter::hit($resendKey, 60);

        $this->recoveryEmail = $email;
        $this->recoveryDocument = $document;
        $this->recoveryStep = 2;
        $this->recoveryNotice = $this->genericRecoveryNotice();
        $this->recoveryError = '';

        $user = $this->findRecoveryAccount($email, $document);
        if (! $user) {
            Cache::forget($this->recoveryCacheKey());

            return;
        }

        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(15);
        Cache::put($this->recoveryCacheKey(), [
            'user_id' => $user->id_users,
            'email' => $email,
            'code_hash' => Hash::make($code),
            'expires_at' => $expiresAt->timestamp,
            'attempts' => 0,
            'verified' => false,
        ], $expiresAt);

        try {
            Mail::to($email)->send(new PasswordRecoveryCode($code));
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    public function resendRecoveryCode(): void
    {
        $this->sendRecoveryCode();
    }

    public function verifyRecoveryCode(): void
    {
        $this->validate([
            'recoveryCode' => ['required', 'digits:6'],
        ], [], [
            'recoveryCode' => 'código de verificación',
        ]);

        $lock = Cache::lock($this->recoveryCacheKey().':verify-code', 10);
        if (! $lock->get()) {
            $this->recoveryError = 'La verificación ya está en proceso. Espera un momento e inténtalo de nuevo.';

            return;
        }

        try {
            $record = Cache::get($this->recoveryCacheKey());
            if (! is_array($record) || ($record['expires_at'] ?? 0) <= now()->timestamp || ($record['verified'] ?? false)) {
                Cache::forget($this->recoveryCacheKey());
                $this->recoveryError = 'El código no es válido o venció. Solicita uno nuevo para continuar.';

                return;
            }

            $record['attempts'] = ($record['attempts'] ?? 0) + 1;
            $remainingSeconds = max(1, $record['expires_at'] - now()->timestamp);

            if (! Hash::check($this->recoveryCode, $record['code_hash'])) {
                if ($record['attempts'] >= 5) {
                    Cache::forget($this->recoveryCacheKey());
                    $this->recoveryError = 'Se agotaron los intentos. Solicita un nuevo código para continuar.';

                    return;
                }

                Cache::put($this->recoveryCacheKey(), $record, now()->addSeconds($remainingSeconds));
                $this->recoveryError = 'El código ingresado no coincide. Revisa el correo e inténtalo de nuevo.';

                return;
            }

            $record['verified'] = true;
            Cache::put($this->recoveryCacheKey(), $record, now()->addSeconds($remainingSeconds));
            $this->recoveryStep = 3;
            $this->recoveryError = '';
        } finally {
            $lock->release();
        }
    }

    public function updateRecoveredPassword(): void
    {
        $this->validate([
            'newPassword' => [...$this->passwordRules(), 'same:newPasswordConfirmation'],
            'newPasswordConfirmation' => ['required', 'string'],
        ], [
            'newPassword.min' => 'La contraseña debe tener al menos 12 caracteres.',
            'newPassword.same' => 'Las contraseñas no coinciden.',
        ], [
            'newPassword' => 'nueva contraseña',
            'newPasswordConfirmation' => 'confirmación de contraseña',
        ]);

        $lock = Cache::lock($this->recoveryCacheKey().':password-update', 15);
        if (! $lock->get()) {
            $this->recoveryError = 'El cambio ya se está procesando. Espera un momento e inténtalo de nuevo.';

            return;
        }

        try {
            $record = Cache::get($this->recoveryCacheKey());
            if (! is_array($record)
                || ! ($record['verified'] ?? false)
                || ($record['expires_at'] ?? 0) <= now()->timestamp) {
                Cache::forget($this->recoveryCacheKey());
                $this->recoveryStep = 2;
                $this->recoveryError = 'La verificación venció. Solicita y confirma un nuevo código.';

                return;
            }

            $user = User::query()
                ->whereKey($record['user_id'])
                ->first();

            if (! $user || ! $user->isActive()) {
                Cache::forget($this->recoveryCacheKey());
                $this->recoveryError = 'No fue posible completar el cambio. Solicita un nuevo código.';

                return;
            }

            $emailNotificacion = (string) ($record['email'] ?? '');

            $user->forceFill([
                'password' => Hash::make($this->newPassword),
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database'
                && Schema::hasTable(config('session.table', 'sessions'))) {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id_users)
                    ->delete();
            }

            Cache::forget($this->recoveryCacheKey());

            $noticeEmailSent = true;
            try {
                Mail::to($emailNotificacion)->send(new PasswordChanged());
            } catch (\Throwable $exception) {
                report($exception);
                $noticeEmailSent = false;
            }
        } finally {
            $lock->release();
        }

        $this->closeRecovery();
        $this->recoveryOpen = false;
        $this->recoverySuccess = $noticeEmailSent
            ? 'Tu contraseña fue actualizada. Ya puedes ingresar con la nueva contraseña.'
            : 'Tu contraseña fue actualizada, pero no se pudo enviar el aviso por correo. Ya puedes ingresar con la nueva contraseña.';
    }

    private function findRecoveryAccount(string $email, string $document): ?User
    {
        $approvedRequests = Solicitud::query()
            ->where('estado', Solicitud::ESTADO_APROBADO)
            ->whereRaw('LOWER(TRIM(acudiente_correo)) = ?', [$email])
            ->when($document !== '', fn ($query) => $query->where('estudiante_numero_documento', $document))
            ->get();

        if ($document !== '') {
            $linkedUsers = $approvedRequests->pluck('id_usuario')->filter()->unique()->values();
            if ($linkedUsers->count() > 1) {
                return null;
            }

            if ($linkedUsers->isNotEmpty()) {
                return User::query()->find($linkedUsers->first());
            }

            $user = User::query()
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->whereHas('estudiante', fn ($query) => $query->where('documento_identidad', $document))
                ->first();

            return $user;
        }

        $linkedUsers = $approvedRequests->pluck('id_usuario')->filter()->unique()->values();
        $documentCount = $approvedRequests->pluck('estudiante_numero_documento')->filter()->unique()->count();

        if ($linkedUsers->count() > 1 || $documentCount > 1) {
            return null;
        }

        if ($linkedUsers->isNotEmpty()) {
            return User::query()->find($linkedUsers->first());
        }

        return User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first();
    }

    private function recoveryCacheKey(): string
    {
        return 'password-recovery:'.hash_hmac('sha256', session()->getId(), (string) config('app.key'));
    }

    private function recoveryThrottleKey(string $email): string
    {
        return 'password-recovery:request:'.hash('sha256', $email.'|'.request()->ip());
    }

    private function recoveryResendKey(string $email): string
    {
        return 'password-recovery:resend:'.hash('sha256', $email.'|'.request()->ip());
    }

    private function recoveryIpThrottleKey(): string
    {
        return 'password-recovery:ip:'.hash('sha256', (string) request()->ip());
    }

    private function genericRecoveryNotice(): string
    {
        return 'Si los datos corresponden a una cuenta registrada, enviaremos un código de verificación al correo indicado. Si no lo recibes, revisa los datos o vuelve a solicitarlo después de un momento.';
    }

    private function resetRecoveryState(): void
    {
        $this->reset([
            'recoveryStep',
            'recoveryEmail',
            'recoveryDocument',
            'recoveryCode',
            'newPassword',
            'newPasswordConfirmation',
            'recoveryNotice',
            'recoveryError',
        ]);
        $this->recoveryStep = 1;
        $this->resetValidation();
    }
}; ?>

<div class="relative w-full"
    x-data="{
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            const theme = this.darkMode ? 'light' : 'dark';
            localStorage.setItem('theme', theme);
            localStorage.setItem('flux.appearance', theme);
            window.applyTheme?.(theme);
            this.darkMode = theme === 'dark';
        },
        applyTheme() {
            window.applyTheme?.(window.getThemePreference?.() ?? (this.darkMode ? 'dark' : 'light'));
            this.darkMode = document.documentElement.classList.contains('dark');
        }
    }"
    x-init="applyTheme()"
>
    <!-- 1. IMAGEN DE FONDO PANTALLA COMPLETA (Fixed) -->
    <div 
        class="login-background fixed inset-0 w-screen h-screen bg-cover bg-center bg-no-repeat z-0"
        style="background-image: url('{{ asset('images/colegioinicio.jpg') }}');"
    ></div>

    <!-- 2. CAPA DE CONTRASTE SOBRE LA IMAGEN -->
    <div class="fixed inset-0 w-screen h-screen bg-stone-900/40 dark:bg-black/35 backdrop-blur-xs z-10 transition-colors duration-300"></div>
    <!-- 4. CONTENEDOR CENTRAL DEL FORMULARIO -->
    <div class="relative z-20 min-h-screen w-full flex items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white/95 dark:bg-stone-900/95 backdrop-blur-md rounded-2xl shadow-2xl border border-stone-200/80 dark:border-stone-800 p-8 mx-auto transition-colors duration-300">

            <!-- Botón para regresar a la página inicial -->
            <a href="{{ route('home') }}"
                class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white/80 px-3 py-2 text-sm font-medium text-stone-600 shadow-sm transition hover:border-[#D4A017] hover:text-[#B8860B] focus:outline-none focus:ring-2 focus:ring-[#D4A017]/40 dark:border-stone-700 dark:bg-stone-800/80 dark:text-stone-300 dark:hover:border-[#D4A017] dark:hover:text-amber-300"
                aria-label="Regresar al inicio"
                title="Regresar al inicio"
            >
                <flux:icon name="arrow-left" class="size-4" />
                <span>Inicio</span>
            </a>

            <!-- Botón Conmutador de Modo Claro / Oscuro -->
            <div class="absolute top-4 right-4">
                <button 
                    type="button" 
                    @click="toggleTheme()" 
                    class="p-2 rounded-xl bg-stone-100 dark:bg-stone-800 text-stone-600 dark:text-stone-300 hover:text-stone-900 dark:hover:text-white transition-all focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50"
                    title="Cambiar tema"
                >
                    <!-- Icono Sol (Modo Oscuro activo) -->
                    <svg x-show="darkMode" class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <!-- Icono Luna (Modo Claro activo) -->
                    <svg x-show="!darkMode" class="w-5 h-5 text-stone-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>
            </div>

            <!-- Encabezado Institucional -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-14 h-14 bg-amber-50 dark:bg-amber-950/40 rounded-2xl mb-3 border border-amber-200/60 dark:border-amber-800/40 shadow-xs">
                    <svg class="w-8 h-8 text-[#D4A017]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0112 20.055a11.952 11.952 0 01-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                    </svg>
                </div>
                <h1 class="text-xl font-bold text-stone-900 dark:text-stone-100 tracking-tight">Institución Educativa Salvatore</h1>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-700/80 dark:text-amber-500 mt-1">Sistema de gestión académica</p>
            </div>

            <!-- Formulario -->
            <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                @csrf
                <!-- Campo Usuario o Correo -->
                <div>
                    <label for="email" class="block text-xs font-semibold text-stone-600 dark:text-stone-300 uppercase tracking-wider mb-2">
                        Número de documento
                    </label>
                    <input 
                        id="email"
                        name="email"
                        type="text" 
                        required 
                        autofocus
                        autocomplete="username"
                        value="{{ old('email') }}"
                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                        placeholder="Escribe tu número de documento"
                        class="w-full px-4 py-3 text-sm bg-stone-50 dark:bg-stone-800/80 border border-stone-200 dark:border-stone-700 rounded-xl focus:bg-white dark:focus:bg-stone-800 focus:outline-none focus:border-[#D4A017] dark:focus:border-[#D4A017] focus:ring-2 focus:ring-[#D4A017]/20 transition-all text-stone-800 dark:text-stone-100 placeholder-stone-400 dark:placeholder-stone-500"
                    >
                    @error('email')
                        <span id="login-identifier-error" class="text-xs text-red-500 dark:text-red-400 mt-1.5 block font-medium">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Campo Contraseña -->
                <div x-data="{ showPassword: false }">
                    <label for="password" class="block text-xs font-semibold text-stone-600 dark:text-stone-300 uppercase tracking-wider mb-2">
                        Contraseña
                    </label>
                    <div class="relative">
                        <input 
                            id="password"
                            name="password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                            placeholder="••••••••"
                            class="w-full pr-11 px-4 py-3 text-sm bg-stone-50 dark:bg-stone-800/80 border border-stone-200 dark:border-stone-700 rounded-xl focus:bg-white dark:focus:bg-stone-800 focus:outline-none focus:border-[#D4A017] dark:focus:border-[#D4A017] focus:ring-2 focus:ring-[#D4A017]/20 transition-all text-stone-800 dark:text-stone-100 placeholder-stone-400 dark:placeholder-stone-500"
                        >
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute inset-y-0 right-3 flex items-center justify-center text-stone-500 hover:text-stone-700 dark:text-stone-400 dark:hover:text-stone-200 transition-colors"
                            aria-label="Mostrar u ocultar contraseña"
                            title="Mostrar u ocultar contraseña"
                        >
                            <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.036 12.322a1.012 1.012 0 010-.644C3.423 7.707 7.336 5 12 5s8.577 2.707 9.964 6.678a1.012 1.012 0 010 .644C20.577 16.293 16.664 19 12 19s-8.577-2.707-9.964-6.678z"/>
                                <circle cx="12" cy="12" r="3.2" stroke-width="1.8"/>
                            </svg>
                            <svg x-show="showPassword" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true" style="display: none;">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 3l18 18M10.5 10.5A3 3 0 0013.5 13.5M9.88 5.08A10.94 10.94 0 0112 5c4.664 0 8.577 2.707 9.964 6.678a1.012 1.012 0 01-.054.168M6.61 6.61A12.09 12.09 0 002.036 12.322a1.012 1.012 0 000 .644C3.423 16.293 7.336 19 12 19c1.665 0 3.21-.32 4.597-.89"/>
                            </svg>
                        </button>
                    </div>
                    @error('password') 
                        <span class="text-xs text-red-500 dark:text-red-400 mt-1.5 block font-medium">{{ $message }}</span> 
                    @enderror
                </div>

                <!-- Botón de Ingreso -->
                <button 
                    type="submit" 
                    class="w-full py-3.5 px-4 bg-[#D4A017] hover:bg-[#B8860B] active:bg-[#996515] text-white font-semibold text-sm rounded-xl shadow-md transition-all duration-200 cursor-pointer mt-2"
                >
                    Ingresar al sistema
                </button>
            </form>

            <div class="mt-3 text-center">
                <button
                    type="button"
                    wire:click="openRecovery"
                    class="rounded-lg px-3 py-2 text-sm font-medium text-amber-800 underline-offset-4 transition hover:text-amber-950 hover:underline focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50 dark:text-amber-300 dark:hover:text-amber-200"
                    aria-haspopup="dialog"
                >
                    ¿Olvidaste tu contraseña?
                </button>
            </div>

            @if ($recoverySuccess !== '')
                <div role="status" aria-live="polite" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200">
                    {{ $recoverySuccess }}
                </div>
            @endif

            <div class="mt-8 pt-6 border-t border-stone-200/80 dark:border-stone-700/80 text-center">
                <p class="text-xs text-stone-400 dark:text-stone-500">&copy; {{ date('Y') }} Salvatore</p>
            </div>
        </div>

        @if ($recoveryOpen)
            <div
                wire:keydown.escape.window="closeRecovery"
                class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-stone-950/65 px-4 py-6 backdrop-blur-sm"
                wire:click.self="closeRecovery"
                x-data
                x-init="$nextTick(() => $el.querySelector('input:not([type=hidden])')?.focus())"
                @keydown.tab="
                    const focusable = [...$el.querySelectorAll('button:not([disabled]), input:not([disabled])')];
                    if (!focusable.length) return;
                    const first = focusable[0];
                    const last = focusable[focusable.length - 1];
                    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
                "
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="password-recovery-title"
                    class="my-auto w-full max-w-lg rounded-2xl border border-amber-200/80 bg-[#fffdf7] p-5 shadow-2xl dark:border-stone-700 dark:bg-stone-900 sm:p-7"
                >
                    <div class="mb-5 flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-amber-700 dark:text-amber-400">Recuperación segura</p>
                            <h2 id="password-recovery-title" class="mt-1 text-xl font-bold text-stone-900 dark:text-stone-100">
                                @if ($recoveryStep === 1)
                                    Recupera tu contraseña
                                @elseif ($recoveryStep === 2)
                                    Confirma tu identidad
                                @else
                                    Crea una nueva contraseña
                                @endif
                            </h2>
                        </div>
                        <button
                            type="button"
                            wire:click="closeRecovery"
                            class="rounded-lg p-2 text-stone-500 transition hover:bg-stone-100 hover:text-stone-800 focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50 dark:text-stone-400 dark:hover:bg-stone-800 dark:hover:text-white"
                            aria-label="Cerrar recuperación de contraseña"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 6l12 12M18 6L6 18"/>
                            </svg>
                        </button>
                    </div>

                    <ol class="mb-5 grid grid-cols-3 gap-2 text-center text-xs font-medium">
                        @foreach (['Identificación', 'Código', 'Contraseña'] as $step => $label)
                            <li class="rounded-lg px-2 py-2 {{ $recoveryStep === $step + 1 ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200' : 'bg-stone-100 text-stone-500 dark:bg-stone-800 dark:text-stone-400' }}">
                                {{ $step + 1 }}. {{ $label }}
                            </li>
                        @endforeach
                    </ol>

                    @if ($recoveryNotice !== '')
                        <p role="status" aria-live="polite" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100">
                            {{ $recoveryNotice }}
                        </p>
                    @endif

                    @if ($recoveryError !== '')
                        <p role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm leading-relaxed text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
                            {{ $recoveryError }}
                        </p>
                    @endif

                    @if ($recoveryStep === 1)
                        <form wire:submit="sendRecoveryCode" class="space-y-4">
                            <p class="text-sm leading-relaxed text-stone-600 dark:text-stone-300">
                                Escribe el correo registrado. Si se usa para más de un estudiante, agrega también el documento para identificar la cuenta.
                            </p>
                            <div>
                                <label for="recovery-email" class="mb-1.5 block text-sm font-medium text-stone-700 dark:text-stone-200">Correo electrónico</label>
                                <input id="recovery-email" type="email" wire:model="recoveryEmail" autocomplete="email" required maxlength="100" class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base text-stone-900 outline-none transition focus:border-[#D4A017] focus:ring-2 focus:ring-[#D4A017]/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100" />
                                @error('recoveryEmail') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="recovery-document" class="mb-1.5 block text-sm font-medium text-stone-700 dark:text-stone-200">Número de documento <span class="font-normal text-stone-500">(opcional)</span></label>
                                <input id="recovery-document" type="text" wire:model="recoveryDocument" autocomplete="off" maxlength="30" class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-base text-stone-900 outline-none transition focus:border-[#D4A017] focus:ring-2 focus:ring-[#D4A017]/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100" />
                                @error('recoveryDocument') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="sendRecoveryCode" class="w-full rounded-xl bg-[#D4A017] px-4 py-3 font-semibold text-white shadow-sm transition hover:bg-[#B8860B] focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50 disabled:opacity-60">
                                <span wire:loading.remove wire:target="sendRecoveryCode">Enviar código</span>
                                <span wire:loading wire:target="sendRecoveryCode">Procesando...</span>
                            </button>
                        </form>
                    @elseif ($recoveryStep === 2)
                        <form wire:submit="verifyRecoveryCode" class="space-y-4">
                            <p class="text-sm leading-relaxed text-stone-600 dark:text-stone-300">
                                Si los datos corresponden a una cuenta registrada, recibirás un código de 6 dígitos. Vence en 15 minutos; nunca lo compartas. Puedes solicitar otro después de 60 segundos.
                            </p>
                            <div>
                                <label for="recovery-code" class="mb-1.5 block text-sm font-medium text-stone-700 dark:text-stone-200">Código de verificación</label>
                                <input id="recovery-code" type="text" inputmode="numeric" pattern="[0-9]{6}" wire:model="recoveryCode" autocomplete="one-time-code" maxlength="6" required class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 text-center font-mono text-xl tracking-[0.35em] text-stone-900 outline-none transition focus:border-[#D4A017] focus:ring-2 focus:ring-[#D4A017]/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100" aria-describedby="recovery-code-help" />
                                <p id="recovery-code-help" class="mt-1 text-xs text-stone-500 dark:text-stone-400">Ingresa los 6 números que recibiste por correo.</p>
                                @error('recoveryCode') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="verifyRecoveryCode" class="w-full rounded-xl bg-[#D4A017] px-4 py-3 font-semibold text-white shadow-sm transition hover:bg-[#B8860B] focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50 disabled:opacity-60">
                                <span wire:loading.remove wire:target="verifyRecoveryCode">Verificar código</span>
                                <span wire:loading wire:target="verifyRecoveryCode">Verificando...</span>
                            </button>
                        </form>
                        <div class="mt-3 text-center">
                            <button type="button" wire:click="resendRecoveryCode" wire:loading.attr="disabled" wire:target="resendRecoveryCode" class="rounded-lg px-3 py-2 text-sm font-medium text-amber-800 underline-offset-4 hover:underline disabled:opacity-60 dark:text-amber-300">
                                Reenviar código (disponible después de 60 segundos)
                            </button>
                        </div>
                    @else
                        <form wire:submit="updateRecoveredPassword" class="space-y-4">
                            <p class="text-sm leading-relaxed text-stone-600 dark:text-stone-300">
                                Elige una contraseña de al menos 12 caracteres y confírmala para guardar el cambio.
                            </p>
                            <div x-data="{ visible: false }">
                                <label for="new-password" class="mb-1.5 block text-sm font-medium text-stone-700 dark:text-stone-200">Nueva contraseña</label>
                                <div class="relative">
                                    <input id="new-password" :type="visible ? 'text' : 'password'" wire:model="newPassword" autocomplete="new-password" required class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 pr-14 text-base text-stone-900 outline-none transition focus:border-[#D4A017] focus:ring-2 focus:ring-[#D4A017]/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100" />
                                    <button type="button" @click="visible = !visible" class="absolute inset-y-0 right-2 rounded-lg px-2 text-sm font-medium text-amber-800 hover:underline focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50 dark:text-amber-300" :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                                        <span x-text="visible ? 'Ocultar' : 'Ver'"></span>
                                    </button>
                                </div>
                                @error('newPassword') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <div x-data="{ visible: false }">
                                <label for="new-password-confirmation" class="mb-1.5 block text-sm font-medium text-stone-700 dark:text-stone-200">Confirmar contraseña</label>
                                <div class="relative">
                                    <input id="new-password-confirmation" :type="visible ? 'text' : 'password'" wire:model="newPasswordConfirmation" autocomplete="new-password" required class="w-full rounded-xl border border-stone-300 bg-white px-4 py-3 pr-14 text-base text-stone-900 outline-none transition focus:border-[#D4A017] focus:ring-2 focus:ring-[#D4A017]/20 dark:border-stone-700 dark:bg-stone-800 dark:text-stone-100" />
                                    <button type="button" @click="visible = !visible" class="absolute inset-y-0 right-2 rounded-lg px-2 text-sm font-medium text-amber-800 hover:underline focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50 dark:text-amber-300" :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                                        <span x-text="visible ? 'Ocultar' : 'Ver'"></span>
                                    </button>
                                </div>
                                @error('newPasswordConfirmation') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="updateRecoveredPassword" class="w-full rounded-xl bg-[#D4A017] px-4 py-3 font-semibold text-white shadow-sm transition hover:bg-[#B8860B] focus:outline-none focus:ring-2 focus:ring-[#D4A017]/50 disabled:opacity-60">
                                <span wire:loading.remove wire:target="updateRecoveredPassword">Guardar nueva contraseña</span>
                                <span wire:loading wire:target="updateRecoveredPassword">Guardando...</span>
                            </button>
                        </form>
                    @endif
                </section>
            </div>
        @endif
    </div>
</div>

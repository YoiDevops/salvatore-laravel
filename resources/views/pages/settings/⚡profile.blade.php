<?php

use App\Concerns\ProfileValidationRules;
use App\Models\Estudiante\Estudiante;
use App\Models\Profesor\Profesor;
/* @chisel-email-verification */
use Flux\Flux;
/* @end-chisel-email-verification */
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profile settings')] class extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    public bool $editingProfile = false;

    #[Computed]
    public function roleProfile(): array
    {
        $user = Auth::user();
        $role = strtolower(trim((string) ($user->effective_role ?? '')));
        $roleLabel = match ($role) {
            'administrador', 'admin', '1' => 'Administrador',
            'profesor', '2' => 'Profesor',
            'estudiante', '3' => 'Estudiante',
            'acudiente' => 'Acudiente',
            default => $user->effective_role ?: 'Usuario',
        };

        $sections = [
            [
                'title' => 'Cuenta del sistema',
                'items' => [
                    ['label' => 'Rol', 'value' => $roleLabel],
                    ['label' => 'Estado de la cuenta', 'value' => $user->estado ?? $user->status ?? null],
                    ['label' => 'Correo de acceso', 'value' => $user->email],
                ],
            ],
        ];
        $personalDetails = [
            ['label' => 'Nombre del perfil', 'value' => $user->name],
        ];
        $displayName = $user->name;
        $profileSubtitle = $roleLabel;
        $quickFacts = [
            ['label' => 'Cuenta', 'value' => $roleLabel],
            ['label' => 'Estado', 'value' => $user->estado ?? $user->status ?? 'Activo'],
        ];
        $hasRoleRecord = true;

        if (in_array($role, ['profesor', '2'], true)) {
            $profesor = Profesor::query()
                ->where('id_usuario', $user->id_users)
                ->first();

            $hasRoleRecord = $profesor !== null;

            if ($profesor) {
                $displayName = trim($profesor->nombres_profesor.' '.$profesor->apellidos_profesor);
                $profileSubtitle = 'Docente de la institución';
                $personalDetails = [
                    ['label' => 'Nombre completo', 'value' => $displayName],
                    ['label' => 'Documento de identidad', 'value' => trim($profesor->tipo_documento.' '.$profesor->documento_profesor)],
                ];
                $quickFacts = [
                    ['label' => 'Estado docente', 'value' => $profesor->estado_profesor ?: 'Sin registrar'],
                    ['label' => 'Vinculación', 'value' => $profesor->tipo_contra ?: 'Sin registrar'],
                ];
                $sections[] = [
                    'title' => 'Datos de contacto',
                    'items' => [
                        ['label' => 'Correo institucional', 'value' => $profesor->correo_profesor],
                        ['label' => 'Teléfono', 'value' => $profesor->telefono_profesor],
                        ['label' => 'Dirección de residencia', 'value' => $profesor->direccion_residencia],
                    ],
                ];
                $sections[] = [
                    'title' => 'Datos laborales',
                    'items' => [
                        ['label' => 'Fecha de ingreso', 'value' => $profesor->fecha_ingreso_colegio
                            ? Carbon::parse($profesor->fecha_ingreso_colegio)->format('d/m/Y')
                            : null],
                        ['label' => 'Tipo de vinculación', 'value' => $profesor->tipo_contra],
                        ['label' => 'Estado docente', 'value' => $profesor->estado_profesor],
                    ],
                ];
            } else {
                $personalDetails = [
                    ['label' => 'Nombre del perfil', 'value' => $user->name],
                    ['label' => 'Documento de identidad', 'value' => null],
                ];
            }
        } elseif (in_array($role, ['estudiante', '3'], true)) {
            $estudiante = Estudiante::query()
                ->with(['curso.grado', 'curso.sede', 'acudiente', 'caracterizacion'])
                ->where('id_usuario', $user->id_users)
                ->first();

            $hasRoleRecord = $estudiante !== null;

            if ($estudiante) {
                $displayName = trim($estudiante->nombres_estudiante.' '.$estudiante->apellidos_estudiante);
                $profileSubtitle = $estudiante->curso
                    ? trim('Estudiante · '.$estudiante->curso->nombre_curso.' · '.($estudiante->curso->grado?->nombre_grado ?? 'Grado sin registrar'))
                    : 'Estudiante · Curso pendiente de asignación';
                $personalDetails = [
                    ['label' => 'Nombre completo', 'value' => $displayName],
                    ['label' => 'Documento de identidad', 'value' => trim($estudiante->tipo_documento.' '.$estudiante->documento_identidad)],
                    ['label' => 'Fecha de nacimiento', 'value' => $estudiante->fecha_nacimiento
                        ? Carbon::parse($estudiante->fecha_nacimiento)->format('d/m/Y')
                        : null],
                    ['label' => 'Sexo', 'value' => $estudiante->genero],
                    ['label' => 'Tipo de sangre', 'value' => $estudiante->tipo_sangre],
                    ['label' => 'Lugar de nacimiento', 'value' => $estudiante->lugar_nacimiento],
                ];
                $sections[] = [
                    'title' => 'Datos de contacto',
                    'items' => [
                        ['label' => 'Correo de acceso', 'value' => $user->email],
                    ],
                ];
                $quickFacts = [
                    ['label' => 'Curso', 'value' => $estudiante->curso?->nombre_curso ?? 'Pendiente'],
                    ['label' => 'Grado', 'value' => $estudiante->curso?->grado?->nombre_grado ?? 'Pendiente'],
                    ['label' => 'Jornada', 'value' => $estudiante->curso?->jornada ?? 'Sin registrar'],
                ];
                $sections[] = [
                    'title' => 'Información escolar',
                    'items' => [
                        ['label' => 'EPS', 'value' => $estudiante->eps],
                        ['label' => 'Estado académico', 'value' => $estudiante->estado_estudiante],
                    ],
                ];

                $sections[] = [
                    'title' => 'Datos académicos',
                    'items' => [
                        ['label' => 'Curso', 'value' => $estudiante->curso?->nombre_curso],
                        ['label' => 'Grado', 'value' => $estudiante->curso?->grado?->nombre_grado],
                        ['label' => 'Jornada', 'value' => $estudiante->curso?->jornada],
                        ['label' => 'Año lectivo', 'value' => $estudiante->curso?->ano_lectivo],
                        ['label' => 'Sede', 'value' => $estudiante->curso?->sede?->nombre_sede],
                    ],
                ];

                if ($estudiante->acudiente) {
                    $acudiente = $estudiante->acudiente;
                    $sections[] = [
                        'title' => 'Contacto familiar',
                        'items' => [
                            ['label' => 'Nombre', 'value' => trim($acudiente->nombres_acudiente.' '.$acudiente->apellidos_acudiente)],
                            ['label' => 'Documento', 'value' => trim($acudiente->tipo_documento.' '.$acudiente->documento_identidad)],
                            ['label' => 'Parentesco', 'value' => $acudiente->parentesco_estudiante],
                            ['label' => 'Teléfono', 'value' => $acudiente->telefono_acudiente],
                            ['label' => 'Correo', 'value' => $acudiente->correo_acudiente],
                            ['label' => 'Ocupación', 'value' => $acudiente->ocupacion],
                            ['label' => 'Lugar de trabajo', 'value' => $acudiente->lugar_trabajo],
                            ['label' => 'Dirección', 'value' => $acudiente->direccion_residencia],
                        ],
                    ];
                }

                if ($estudiante->caracterizacion) {
                    $caracterizacion = $estudiante->caracterizacion;
                    $sections[] = [
                        'title' => 'Caracterización y apoyos',
                        'items' => [
                            ['label' => 'Tipo', 'value' => $caracterizacion->tipo_discapacidad],
                            ['label' => 'Diagnóstico', 'value' => $caracterizacion->diagnostico],
                            ['label' => 'Grado', 'value' => $caracterizacion->grado_discapacidad],
                            ['label' => 'Permanencia', 'value' => $caracterizacion->permanencia],
                            ['label' => 'Grado de atención', 'value' => $caracterizacion->grado_atencion],
                        ],
                    ];
                }
            } else {
                $personalDetails = [
                    ['label' => 'Nombre del perfil', 'value' => $user->name],
                    ['label' => 'Documento de identidad', 'value' => null],
                ];
            }
        }

        return [
            'role' => $roleLabel,
            'accountStatus' => $user->estado ?? $user->status ?? 'Activo',
            'displayName' => $displayName,
            'profileSubtitle' => $profileSubtitle,
            'quickFacts' => $quickFacts,
            'personalDetails' => $personalDetails,
            'sections' => $sections,
            'hasRoleRecord' => $hasRoleRecord,
        ];
    }

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id_users));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
        unset($this->roleProfile);
        $this->editingProfile = false;

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /* @chisel-email-verification */
    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
    /* @end-chisel-email-verification */
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading class="sr-only">Mi perfil</flux:heading>

    <x-pages::settings.layout :heading="'Mi perfil'" :subheading="'Consulta la información que la institución tiene asociada a tu cuenta.'">
        <section class="space-y-5 sm:space-y-6" aria-labelledby="role-profile-heading">
            @if (! $this->roleProfile['hasRoleRecord'] && in_array(strtolower($this->roleProfile['role']), ['profesor', 'estudiante'], true))
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/30 dark:text-amber-200">
                    Esta cuenta no tiene una ficha de {{ strtolower($this->roleProfile['role']) }} vinculada. Por eso todavía no podemos mostrar su documento ni sus demás datos personales. La institución debe asociar esta cuenta con el registro correspondiente.
                </div>
            @endif

            <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-[#3c4043] dark:bg-[#1e1f20]">
                <div class="h-24 bg-gradient-to-r from-[#102d50] via-[#17496a] to-[#1d6680] sm:h-32" aria-hidden="true"></div>
                <div class="px-4 pb-5 sm:px-6">
                    <div class="-mt-9 flex flex-col gap-4 sm:-mt-11 sm:flex-row sm:items-end sm:justify-between">
                        <div class="flex min-w-0 items-end gap-3">
                            <span class="flex size-[4.5rem] shrink-0 items-center justify-center rounded-2xl border-4 border-white bg-sky-50 text-xl font-bold text-sky-800 shadow-md dark:border-[#1e1f20] dark:bg-sky-950 dark:text-sky-200 sm:size-24 sm:text-2xl">
                                {{ auth()->user()->initials() }}
                            </span>
                            <div class="min-w-0 pb-1">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                                    <span class="size-1.5 rounded-full bg-emerald-500"></span>
                                    {{ $this->roleProfile['accountStatus'] }}
                                </span>
                                <h2 id="role-profile-heading" class="mt-2 truncate text-lg font-bold text-zinc-900 dark:text-zinc-100 sm:text-2xl">{{ $this->roleProfile['displayName'] }}</h2>
                                <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-300">{{ $this->roleProfile['profileSubtitle'] }}</p>
                            </div>
                        </div>
                        <button type="button" wire:click="$toggle('editingProfile')" class="inline-flex min-h-10 items-center justify-center gap-2 self-start rounded-xl bg-slate-950 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-[#d4af54]/70 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-white sm:self-auto">
                            <flux:icon name="pencil-square" class="size-4" />
                            {{ $editingProfile ? 'Cerrar edición' : 'Editar perfil' }}
                        </button>
                    </div>
                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->roleProfile['quickFacts'] as $fact)
                            <div class="rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 dark:border-zinc-700 dark:bg-zinc-800/70">
                                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $fact['label'] }}</p>
                                <p class="mt-1 break-words text-sm font-semibold text-zinc-800 dark:text-zinc-100">{{ filled($fact['value']) ? $fact['value'] : 'Sin registrar' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            @if ($editingProfile)
                <form wire:submit="updateProfileInformation" class="space-y-4 rounded-2xl border border-sky-200 bg-sky-50/70 p-4 dark:border-sky-900 dark:bg-sky-950/20 sm:p-5">
                    <div>
                        <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">Editar datos de la cuenta</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Actualiza el nombre del perfil o el correo usado para recibir avisos.</p>
                    </div>
                    <flux:input wire:model="name" :label="__('Name')" type="text" required autocomplete="name" />
                    <div>
                        <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />
                        @if ($this->hasUnverifiedEmail)
                            <flux:text class="mt-3">
                                {{ __('Your email address is unverified.') }}
                                <flux:link class="cursor-pointer text-sm" wire:click.prevent="resendVerificationNotification">
                                    {{ __('Click here to re-send the verification email.') }}
                                </flux:link>
                            </flux:text>
                            @if (session('status') === 'verification-link-sent')
                                <flux:text class="mt-2 font-medium !text-green-600 !dark:text-green-400">
                                    {{ __('A new verification link has been sent to your email address.') }}
                                </flux:text>
                            @endif
                        @endif
                    </div>
                    <div class="flex justify-end">
                        <flux:button variant="primary" type="submit" data-test="update-profile-button">Guardar cambios</flux:button>
                    </div>
                </form>
            @endif

            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                @foreach ($this->roleProfile['sections'] as $section)
                    <article class="min-w-0 rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-[#3c4043] dark:bg-[#1e1f20] sm:p-6">
                        <div class="mb-4 flex items-center gap-2">
                            <span class="flex size-8 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                                <flux:icon name="identification" class="size-4" />
                            </span>
                            <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">{{ $section['title'] }}</h3>
                        </div>
                        <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                            @foreach ($section['items'] as $item)
                                <div class="min-w-0">
                                    <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $item['label'] }}</dt>
                                    <dd class="mt-1 break-words text-sm text-zinc-800 dark:text-zinc-100">{{ filled($item['value']) ? $item['value'] : 'Sin registrar' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach
            </div>

            <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-[#3c4043] dark:bg-[#1e1f20] sm:p-6">
                <div class="mb-4 flex items-center gap-2">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300">
                        <flux:icon name="user-circle" class="size-4" />
                    </span>
                    <h3 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Datos personales</h3>
                </div>
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($this->roleProfile['personalDetails'] as $item)
                        <div class="min-w-0">
                            <dt class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">{{ $item['label'] }}</dt>
                            <dd class="mt-1 break-words text-sm text-zinc-800 dark:text-zinc-100">{{ filled($item['value']) ? $item['value'] : 'Sin registrar' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </article>
        </section>

        {{-- @chisel-email-verification --}}
        @if ($this->showDeleteUser)
        {{-- @end-chisel-email-verification --}}
            <livewire:pages::settings.delete-user-form />
        {{-- @chisel-email-verification --}}
        @endif
        {{-- @end-chisel-email-verification --}}
    </x-pages::settings.layout>
</section>

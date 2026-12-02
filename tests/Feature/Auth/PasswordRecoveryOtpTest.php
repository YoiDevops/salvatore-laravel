<?php

namespace Tests\Feature\Auth;

use App\Mail\PasswordChanged;
use App\Mail\PasswordRecoveryCode;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class PasswordRecoveryOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_fortify_token_reset_routes_are_disabled_in_favor_of_otp_recovery(): void
    {
        $this->assertFalse(Route::has('password.request'));
        $this->assertFalse(Route::has('password.email'));
        $this->assertFalse(Route::has('password.reset'));
        $this->assertFalse(Route::has('password.update'));
    }

    public function test_recovery_code_can_be_verified_and_password_changed_without_sending_password_by_email(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'parent@example.test']);
        $passwordOriginal = $user->password;
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => 'another-active-session',
            'user_id' => $user->id_users,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        $code = null;

        $component = Livewire::test('Actions.auth.login')
            ->call('openRecovery')
            ->set('recoveryEmail', $user->email)
            ->call('sendRecoveryCode')
            ->assertSet('recoveryStep', 2);

        Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$code, $user): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email)
                && strlen($mail->code) === 6
                && ctype_digit($mail->code)
                && str_contains($mail->render(), 'vence en 15 minutos');
        });

        $this->assertNotNull($code);

        $component->set('recoveryCode', $code)
            ->call('verifyRecoveryCode')
            ->assertSet('recoveryStep', 3)
            ->set('newPassword', 'a-long-secure-password1')
            ->set('newPasswordConfirmation', 'a-long-secure-password1')
            ->call('updateRecoveredPassword')
            ->assertSet('recoveryOpen', false);

        $this->assertNotSame($passwordOriginal, $user->fresh()->password);
        $this->assertTrue(Hash::check('a-long-secure-password1', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'another-active-session']);
        Mail::assertSent(PasswordChanged::class, function (PasswordChanged $mail) use ($user): bool {
            return $mail->hasTo($user->email)
                && ! str_contains($mail->render(), 'a-long-secure-password1');
        });
        $component->assertSet('recoverySuccess', 'Tu contraseña fue actualizada. Ya puedes ingresar con la nueva contraseña.');
    }

    public function test_recovery_uses_the_same_notice_for_registered_and_unknown_emails(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'registered@example.test']);

        $registered = Livewire::test('Actions.auth.login')
            ->set('recoveryEmail', 'registered@example.test')
            ->call('sendRecoveryCode')
            ->get('recoveryNotice');

        $unknown = Livewire::test('Actions.auth.login')
            ->set('recoveryEmail', 'unknown@example.test')
            ->call('sendRecoveryCode')
            ->get('recoveryNotice');

        $this->assertSame($registered, $unknown);
        Mail::assertSent(PasswordRecoveryCode::class, 1);
    }

    public function test_five_incorrect_codes_invalidate_the_recovery_attempt(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'parent@example.test']);
        $component = Livewire::test('Actions.auth.login')
            ->set('recoveryEmail', $user->email)
            ->call('sendRecoveryCode');

        $component->assertSet('recoveryStep', 2);

        Mail::assertSent(PasswordRecoveryCode::class);
        $wrongCode = '000000';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $component->set('recoveryCode', $wrongCode)->call('verifyRecoveryCode');
        }

        $component->assertSet('recoveryError', 'Se agotaron los intentos. Solicita un nuevo código para continuar.')
            ->assertSet('recoveryStep', 2);
    }

    public function test_shared_guardian_email_requires_the_student_document_to_choose_the_account(): void
    {
        Mail::fake();
        $user = User::factory()->estudiante()->create(['email' => 'family@example.test']);
        $this->createApprovedRequest($user, '11111111');
        $this->createApprovedRequest($user, '22222222');

        Livewire::test('Actions.auth.login')
            ->set('recoveryEmail', $user->email)
            ->call('sendRecoveryCode')
            ->assertSet('recoveryStep', 2);
        Mail::assertNothingSent();

        $this->travel(61)->seconds();
        Livewire::test('Actions.auth.login')
            ->set('recoveryEmail', $user->email)
            ->set('recoveryDocument', '22222222')
            ->call('sendRecoveryCode')
            ->assertSet('recoveryStep', 2);

        Mail::assertSent(PasswordRecoveryCode::class, fn (PasswordRecoveryCode $mail): bool => $mail->hasTo($user->email));
    }

    public function test_expired_code_cannot_be_used(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'parent@example.test']);
        $component = Livewire::test('Actions.auth.login')
            ->set('recoveryEmail', $user->email)
            ->call('sendRecoveryCode');
        $code = null;

        Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->travel(16)->minutes();
        $component->set('recoveryCode', $code)
            ->call('verifyRecoveryCode')
            ->assertSet('recoveryStep', 2)
            ->assertSet('recoveryError', 'El código no es válido o venció. Solicita uno nuevo para continuar.');
    }

    public function test_recovery_requires_matching_passwords_and_twelve_characters(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'parent@example.test']);
        $code = null;

        $component = Livewire::test('Actions.auth.login')
            ->set('recoveryEmail', $user->email)
            ->call('sendRecoveryCode');

        Mail::assertSent(PasswordRecoveryCode::class, function (PasswordRecoveryCode $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $component->set('recoveryCode', $code)
            ->call('verifyRecoveryCode')
            ->set('newPassword', 'short')
            ->set('newPasswordConfirmation', 'different')
            ->call('updateRecoveredPassword')
            ->assertHasErrors(['newPassword']);

        $this->assertFalse(Hash::check('short', $user->fresh()->password));
        Mail::assertNotSent(PasswordChanged::class);
    }

    private function createApprovedRequest(User $user, string $document): void
    {
        Solicitud::create([
            'estudiante_tipo_documento' => 'TI',
            'estudiante_numero_documento' => $document,
            'estudiante_nombres' => 'Estudiante',
            'estudiante_apellidos' => 'Prueba',
            'estudiante_fecha_nacimiento' => '2010-01-01',
            'estudiante_genero' => 'Masculino',
            'estudiante_tipo_sangre' => 'O+',
            'estudiante_lugar_nacimiento' => 'Bogotá',
            'estudiante_eps' => 'EPS de prueba',
            'estudiante_tiene_discapacidad' => 'No',
            'acudiente_tipo_documento' => 'CC',
            'acudiente_numero_documento' => '99999999',
            'acudiente_nombres' => 'Acudiente',
            'acudiente_apellidos' => 'Prueba',
            'acudiente_fecha_nacimiento' => '1980-01-01',
            'acudiente_genero' => 'Femenino',
            'acudiente_parentesco' => 'Madre',
            'acudiente_direccion' => 'Calle de prueba',
            'acudiente_telefono' => '3000000000',
            'acudiente_correo' => $user->email,
            'estado' => Solicitud::ESTADO_APROBADO,
            'id_usuario' => $user->id_users,
        ]);
    }
}

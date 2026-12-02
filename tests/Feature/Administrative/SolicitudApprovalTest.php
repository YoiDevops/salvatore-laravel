<?php

namespace Tests\Feature\Administrative;

use App\Mail\SolicitudAprobada;
use App\Models\Academico\Curso;
use App\Models\Academico\Grado;
use App\Models\Estudiante\Acudiente;
use App\Models\Estudiante\Estudiante;
use App\Models\Institucional\Institucion;
use App\Models\Institucional\Sede;
use App\Models\Profesor\Profesor;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SolicitudApprovalTest extends TestCase
{
    use RefreshDatabase;

    private int $cursoId;

    protected function setUp(): void
    {
        parent::setUp();

        $institucion = Institucion::create([
            'nit' => '900123456',
            'nombre_institucion' => 'Institución de prueba',
            'direccion_principal' => 'Calle de prueba',
        ]);
        $sede = Sede::create(['nit' => $institucion->nit, 'nombre_sede' => 'Sede Central']);
        $grado = Grado::create(['nombre_grado' => 'Quinto']);
        $curso = Curso::create([
            'id_sede' => $sede->id_sede,
            'id_grado' => $grado->id_grado,
            'nombre_curso' => '5A',
            'cupo_maximo' => '30',
            'jornada' => 'Mañana',
        ]);
        $this->cursoId = $curso->id_curso;
    }

    public function test_request_details_show_the_submitted_information_and_receipt_date(): void
    {
        $administrator = User::factory()->admin()->create();
        $solicitud = $this->crearSolicitud();

        $response = $this->actingAs($administrator)->get(route('administrativo.solicitudes.index'));

        $response->assertOk();
        $response->assertSee('Ver detalle');
        $response->assertSee('Fecha de solicitud');
        $response->assertSee('987654321');
        $response->assertSee('acudiente@example.test');
        $response->assertSee('Empresa de prueba');
        $response->assertSee('Asigna el curso del estudiante');
        $response->assertSee('5A — Quinto');
        $response->assertSee($solicitud->created_at->format('d/m/Y H:i'));
        $response->assertSee('Asignación académica');

        $allRequestsResponse = $this->actingAs($administrator)->get(route('administrativo.archivos-excel.index'));

        $allRequestsResponse->assertOk();
        $allRequestsResponse->assertSee('987654321');
        $allRequestsResponse->assertSee('acudiente@example.test');
        $allRequestsResponse->assertSee('Empresa de prueba');
    }

    public function test_approval_creates_student_account_and_sends_temporary_access_details(): void
    {
        Mail::fake();
        $administrator = User::factory()->admin()->create();
        $solicitud = $this->crearSolicitud();

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_APROBADO, 'id_curso' => $this->cursoId],
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $usuario = $solicitud->fresh()->usuario;
        $this->assertNotNull($usuario);
        $this->assertNotSame('acudiente@example.test', $usuario->email);
        $this->assertSame('Estudiante', $usuario->effective_role);
        $this->assertSame('Activo', $usuario->status);
        $this->assertSame($usuario->id_users, $solicitud->fresh()->id_usuario);
        $estudiante = Estudiante::query()->where('id_usuario', $usuario->id_users)->firstOrFail();
        $this->assertSame($this->cursoId, $estudiante->id_curso);
        $this->assertSame('123456789', $estudiante->documento_identidad);
        $this->assertSame('987654321', Acudiente::query()->findOrFail($estudiante->id_acudiente)->documento_identidad);
        $this->assertDatabaseHas('solicitudes', [
            'id_solicitud' => $solicitud->id_solicitud,
            'estado' => Solicitud::ESTADO_APROBADO,
            'id_usuario' => $usuario->id_users,
        ]);

        $correoEnviado = null;
        Mail::assertSent(SolicitudAprobada::class, function (SolicitudAprobada $mail) use (&$correoEnviado): bool {
            $correoEnviado = $mail;

            return $mail->hasTo('acudiente@example.test');
        });

        $this->assertNotNull($correoEnviado);
        $this->assertNotEmpty($correoEnviado->contrasenaTemporal);
        $this->assertTrue(Hash::check($correoEnviado->contrasenaTemporal, $usuario->password));
        $this->assertStringContainsString($correoEnviado->contrasenaTemporal, $correoEnviado->render());
        $this->assertStringContainsString('Documento para ingresar:', $correoEnviado->render());
        $this->assertStringContainsString('123456789', $correoEnviado->render());
        $this->assertStringContainsString('Tu cuenta ya está activa', $correoEnviado->render());
        $this->assertStringContainsString('Curso asignado:', $correoEnviado->render());
        $this->assertStringContainsString('5A', $correoEnviado->render());

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => '123456789',
            'password' => $correoEnviado->contrasenaTemporal,
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('estudiante.dashboard', absolute: false));
        $this->assertAuthenticatedAs($usuario);

        $this->post(route('logout'));
        $this->post(route('login.store'), [
            'email' => 'acudiente@example.test',
            'password' => $correoEnviado->contrasenaTemporal,
        ])->assertSessionHasErrorsIn('email');
        $this->assertGuest();
    }

    public function test_mail_failure_keeps_the_approved_account_and_shows_an_administrator_warning(): void
    {
        $administrator = User::factory()->admin()->create();
        $solicitud = $this->crearSolicitud();
        Mail::shouldReceive('to')
            ->once()
            ->with('acudiente@example.test')
            ->andReturn(new class
            {
                public function send(SolicitudAprobada $mail): void
                {
                    throw new \RuntimeException('Mail transport unavailable.');
                }
            });

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_APROBADO, 'id_curso' => $this->cursoId],
        );

        $response->assertRedirect();
        $response->assertSessionHas('warning');
        $this->assertSame(Solicitud::ESTADO_APROBADO, $solicitud->fresh()->estado);
        $this->assertDatabaseHas('users', ['id_users' => $solicitud->fresh()->id_usuario, 'estado' => 'Activo']);
    }

    public function test_student_account_is_committed_with_its_role_before_the_approval_email_is_sent(): void
    {
        $administrator = User::factory()->admin()->create();
        $solicitud = $this->crearSolicitud();
        Mail::shouldReceive('to')
            ->once()
            ->with('acudiente@example.test')
            ->andReturn(new class(DB::transactionLevel())
            {
                public function __construct(private int $transactionLevel) {}

                public function send(SolicitudAprobada $mail): void
                {
                    if (DB::transactionLevel() !== $this->transactionLevel) {
                        throw new \RuntimeException('The account transaction is still open.');
                    }

                    $usuario = User::query()->findOrFail($mail->usuario->id_users);
                    if ($usuario->effective_role !== 'Estudiante' || $usuario->status !== 'Activo') {
                        throw new \RuntimeException('The student account is not committed with its role.');
                    }
                }
            });

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_APROBADO, 'id_curso' => $this->cursoId],
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    public function test_denied_request_does_not_create_an_account_or_send_email(): void
    {
        Mail::fake();
        $administrator = User::factory()->admin()->create();
        $solicitud = $this->crearSolicitud();

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_DENEGADO],
        );

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(Solicitud::ESTADO_DENEGADO, $solicitud->fresh()->estado);
        $this->assertDatabaseMissing('users', ['email' => 'acudiente@example.test']);
        Mail::assertNothingSent();
    }

    public function test_approval_reuses_existing_student_account_without_changing_password(): void
    {
        Mail::fake();
        $administrator = User::factory()->admin()->create();
        $usuario = User::factory()->estudiante()->create([
            'email' => 'acudiente@example.test',
            'role' => 'Estudiante',
            'status' => 'Inactivo',
            'estado' => 'Inactivo',
        ]);
        $this->crearPerfilEstudiante($usuario);
        $passwordOriginal = $usuario->password;
        $solicitud = $this->crearSolicitud();

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_APROBADO, 'id_curso' => $this->cursoId],
        );

        $response->assertRedirect();
        $response->assertSessionHas('warning');
        $this->assertSame($passwordOriginal, $usuario->fresh()->password);
        $this->assertSame('Activo', $usuario->fresh()->status);
        $this->assertSame($usuario->id_users, $solicitud->fresh()->id_usuario);

        Mail::assertNothingSent();
    }

    public function test_approval_does_not_overwrite_an_account_with_another_role(): void
    {
        Mail::fake();
        $administrator = User::factory()->admin()->create();
        $profesor = User::factory()->profesor()->create([
            'role' => 'Profesor',
        ]);
        Profesor::create([
            'id_usuario' => $profesor->id_users,
            'tipo_documento' => 'CC',
            'documento_profesor' => '123456789',
            'nombres_profesor' => 'Profesor',
            'apellidos_profesor' => 'Prueba',
            'estado_profesor' => 'Activo',
        ]);
        $solicitud = $this->crearSolicitud();

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_APROBADO, 'id_curso' => $this->cursoId],
        );

        $response->assertRedirect();
        $response->assertSessionHasErrors('solicitud');
        $this->assertSame(Solicitud::ESTADO_EN_ESPERA, $solicitud->fresh()->estado);
        Mail::assertNothingSent();
    }

    public function test_enrollment_approval_rejects_roles_other_than_student(): void
    {
        Mail::fake();
        $administrator = User::factory()->admin()->create();
        $solicitud = $this->crearSolicitud();

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_APROBADO, 'role' => 'Profesor', 'id_curso' => $this->cursoId],
        );

        $response->assertRedirect();
        $response->assertSessionHasErrors('role');
        $this->assertSame(Solicitud::ESTADO_EN_ESPERA, $solicitud->fresh()->estado);
        $this->assertDatabaseMissing('users', ['email' => 'acudiente@example.test']);
        Mail::assertNothingSent();
    }

    public function test_approval_requires_a_course_before_creating_the_account(): void
    {
        Mail::fake();
        $administrator = User::factory()->admin()->create();
        $solicitud = $this->crearSolicitud();

        $response = $this->actingAs($administrator)->patch(
            route('administrativo.solicitudes.estado', $solicitud),
            ['estado' => Solicitud::ESTADO_APROBADO],
        );

        $response->assertRedirect()->assertSessionHasErrors('id_curso');
        $this->assertSame(Solicitud::ESTADO_EN_ESPERA, $solicitud->fresh()->estado);
        $this->assertDatabaseMissing('users', ['email' => 'acudiente@example.test']);
        Mail::assertNothingSent();
    }

    public function test_same_guardian_email_can_register_two_different_students(): void
    {
        Mail::fake();
        $administrator = User::factory()->admin()->create();
        $primeraSolicitud = $this->crearSolicitud('123456789');
        $segundaSolicitud = $this->crearSolicitud('123456780');

        foreach ([$primeraSolicitud, $segundaSolicitud] as $solicitud) {
            $this->actingAs($administrator)->patch(
                route('administrativo.solicitudes.estado', $solicitud),
                ['estado' => Solicitud::ESTADO_APROBADO, 'id_curso' => $this->cursoId],
            )->assertRedirect()->assertSessionHas('success');
        }

        $usuarios = User::query()
            ->whereIn('id_users', [$primeraSolicitud->fresh()->id_usuario, $segundaSolicitud->fresh()->id_usuario])
            ->get();

        $this->assertCount(2, $usuarios);
        $this->assertCount(2, $usuarios->pluck('email')->unique());
        Mail::assertSent(SolicitudAprobada::class, 2);
    }

    private function crearPerfilEstudiante(User $usuario): void
    {
        $acudiente = Acudiente::create([
            'tipo_documento' => 'CC',
            'documento_identidad' => '987654321',
            'nombres_acudiente' => 'Acudiente',
            'apellidos_acudiente' => 'Prueba',
            'genero' => 'Femenino',
            'parentesco_estudiante' => 'Madre',
        ]);

        Estudiante::create([
            'id_usuario' => $usuario->id_users,
            'id_curso' => $this->cursoId,
            'id_acudiente' => $acudiente->id_acudiente,
            'tipo_documento' => 'TI',
            'documento_identidad' => '123456789',
            'nombres_estudiante' => 'Estudiante',
            'apellidos_estudiante' => 'Prueba',
            'fecha_nacimiento' => '2010-01-01',
            'genero' => 'Masculino',
            'tipo_sangre' => 'O+',
            'estado_estudiante' => 'Suspendido',
        ]);
    }

    private function crearSolicitud(string $documento = '123456789'): Solicitud
    {
        return Solicitud::create([
            'estudiante_tipo_documento' => 'TI',
            'estudiante_numero_documento' => $documento,
            'estudiante_nombres' => 'Estudiante',
            'estudiante_apellidos' => 'Prueba',
            'estudiante_fecha_nacimiento' => '2010-01-01',
            'estudiante_genero' => 'Masculino',
            'estudiante_tipo_sangre' => 'O+',
            'estudiante_lugar_nacimiento' => 'Bogotá',
            'estudiante_eps' => 'EPS de prueba',
            'estudiante_estado' => 'Activo',
            'estudiante_tiene_discapacidad' => 'No',
            'estudiante_tipo_discapacidad' => null,
            'estudiante_diagnostico_discapacidad' => null,
            'estudiante_grado_discapacidad' => null,
            'estudiante_permanencia_discapacidad' => null,
            'estudiante_grado_atencion' => null,
            'acudiente_tipo_documento' => 'CC',
            'acudiente_numero_documento' => '987654321',
            'acudiente_nombres' => 'Acudiente',
            'acudiente_apellidos' => 'Prueba',
            'acudiente_fecha_nacimiento' => '1980-01-01',
            'acudiente_genero' => 'Femenino',
            'acudiente_parentesco' => 'Madre',
            'acudiente_direccion' => 'Calle de prueba',
            'acudiente_telefono' => '3000000000',
            'acudiente_correo' => 'acudiente@example.test',
            'acudiente_lugar_trabajo' => 'Empresa de prueba',
            'acudiente_ocupacion' => 'Docente',
            'estado' => Solicitud::ESTADO_EN_ESPERA,
        ]);
    }
}

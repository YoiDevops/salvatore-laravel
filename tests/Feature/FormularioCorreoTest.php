<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FormularioCorreoTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_form_has_a_link_back_to_the_home_page(): void
    {
        $this->get(route('formulario'))
            ->assertOk()
            ->assertSee(route('home'), false)
            ->assertSee('Volver al inicio');
    }

    public function test_email_username_is_combined_with_selected_domain_before_validation(): void
    {
        foreach ([
            ['gmail.com', '', 'contacto@gmail.com'],
            ['hotmail.com', '', 'contacto@hotmail.com'],
            ['otro', 'colegio.edu.co', 'contacto@colegio.edu.co'],
            ['otro', '@colegio.edu.co', 'contacto@colegio.edu.co'],
        ] as $index => [$domain, $otherDomain, $email]) {
            Livewire::test('formulario')
                ->set('acudiente_tipo_documento', 'CC')
                ->set('acudiente_numero_documento', '12345678')
                ->set('acudiente_nombres', 'Ana')
                ->set('acudiente_apellidos', 'Gomez')
                ->set('acudiente_fecha_nacimiento', '1990-01-01')
                ->set('acudiente_genero', 'Femenino')
                ->set('acudiente_parentesco', 'Madre')
                ->set('acudiente_direccion', 'Calle 1')
                ->set('acudiente_telefono', '3001234567')
                ->set('acudientecontacto_usuario', 'contacto')
                ->set('acudientecontacto_dominio', $domain)
                ->set('acudientecontacto_otro_dominio', $otherDomain)
                ->set('estudiante_tipo_documento', 'TI')
                ->set('estudiante_numero_documento', '8765432'.(1 + $index))
                ->set('estudiante_nombres', 'Luis')
                ->set('estudiante_apellidos', 'Perez')
                ->set('estudiante_fecha_nacimiento', '2015-01-01')
                ->set('estudiante_genero', 'Masculino')
                ->set('estudiante_tipo_sangre', 'O+')
                ->set('estudiante_lugar_nacimiento', 'Bogota, Cundinamarca')
                ->set('estudiante_eps', 'Nueva EPS')
                ->set('estudiante_tiene_discapacidad', 'No')
                ->set('aceptaTratamientoDatos', true)
                ->call('guardarAcudiente')
                ->assertHasNoErrors()
                ->assertSet('acudientecontacto_correo', $email)
                ->assertSet('registroCompletado', true);
        }
    }

    public function test_full_email_can_be_typed_in_the_previous_email_interface(): void
    {
        Livewire::test('formulario')
            ->set('acudientecontacto_usuario', 'fforero422@gmail.com')
            ->set('acudientecontacto_dominio', 'gmail.com')
            ->assertSet('acudientecontacto_correo', 'fforero422@gmail.com');
    }

    public function test_birth_date_selects_update_the_bound_date(): void
    {
        Livewire::test('formulario')
            ->set('estudiante_dia_nacimiento', '05')
            ->set('estudiante_mes_nacimiento', '03')
            ->set('estudiante_anio_nacimiento', '2015')
            ->assertSet('estudiante_fecha_nacimiento', '2015-03-05')
            ->set('acudiente_dia_nacimiento', '10')
            ->set('acudiente_mes_nacimiento', '07')
            ->set('acudiente_anio_nacimiento', '1980')
            ->assertSet('acudiente_fecha_nacimiento', '1980-07-10');
    }
}

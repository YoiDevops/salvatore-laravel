Institución Educativa Salvatore

¡Tu solicitud fue aprobada!

Hola {{ $solicitud->acudiente_nombres }},

La solicitud de inscripción de {{ $solicitud->estudiante_nombres }} {{ $solicitud->estudiante_apellidos }} fue aprobada.

Documento para ingresar: {{ $solicitud->estudiante_numero_documento }}
Correo de contacto: {{ $solicitud->acudiente_correo }}
Rol: Estudiante
Curso asignado: {{ $curso->nombre_curso }}@if ($curso->grado) — {{ $curso->grado->nombre_grado }}@endif
@if ($contrasenaTemporal)
Contraseña temporal: {{ $contrasenaTemporal }}
Cámbiala después de ingresar y no la compartas con otras personas.
@else
La cuenta ya existía. No se modificó su contraseña; usa recuperación si no recuerda el acceso.
@endif

Ingresa al portal: {{ route('login') }}

Tu cuenta ya está activa. Ingresa con el documento y la contraseña temporal de este mensaje. El estudiante fue asignado al curso indicado; si necesitas una corrección, comunícate con la institución.
No compartas tu contraseña con otras personas.

# salvatore-laravel

## Correo de aprobación de solicitudes

En local, el proyecto usa `MAIL_MAILER=log` por defecto. Después de configurar el archivo `.env`, ejecuta `php artisan config:clear`, registra una solicitud y apruébala desde **Administrativo → Solicitudes en espera**. El mensaje de prueba quedará en `storage/logs/laravel.log`; contiene la contraseña temporal, así que no compartas ni publiques ese archivo.

Para probar el acceso de la cuenta aprobada, usa el número de documento del estudiante y la contraseña temporal del correo. Administradores, administrativos y las cuentas de prueba del equipo pueden ingresar con su usuario o correo y su contraseña actual.

Para enviar correos reales, configura `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME` con los datos del proveedor, y luego ejecuta `php artisan config:clear`. No guardes credenciales SMTP en el repositorio. La cuenta aprobada puede cambiar su contraseña en **Configuración → Seguridad**.

## Recuperación de contraseña

En `/login`, selecciona **¿Olvidaste tu contraseña?**, indica el correo registrado y, si hace falta distinguir entre estudiantes, su documento. El código de seis dígitos se guarda hasheado en la caché, vence a los 15 minutos, admite hasta cinco intentos y puede reenviarse después de 60 segundos. La nueva contraseña debe tener al menos 12 caracteres. No se envían contraseñas por correo y se cierran las demás sesiones guardadas en la tabla de sesiones.

Para probarlo en local, usa un correo registrado con `MAIL_MAILER=log`, completa los tres pasos y consulta el código en `storage/logs/laravel.log`. Ese archivo contiene códigos de acceso temporales: no lo compartas y elimínalo de forma segura cuando termines. En producción, configura un almacén de caché compartido y seguro para todos los servidores de la aplicación, además de un proveedor de correo SMTP. La recuperación anterior por enlace/token de Fortify está desactivada para que las solicitudes de cambio pasen por este flujo de código.

## Asignaciones académicas

Ejecuta `php artisan migrate` para crear la tabla de cargas académicas. Desde el panel del Administrador, **Cargas académicas** permite relacionar un profesor, una asignatura y un curso, además de registrar las horas semanales. Solo el Administrador puede gestionar esas cargas. El curso del estudiante se puede asignar o cambiar desde **Estudiantes**, al crear o editar su ficha; al aprobar una solicitud de matrícula, el panel solicita seleccionar el curso y crea la ficha del estudiante con esa asignación.
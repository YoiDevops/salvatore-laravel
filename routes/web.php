<?php

use App\Http\Controllers\Academico\AreaController;
use App\Http\Controllers\Academico\AsignaturaController;
use App\Http\Controllers\Academico\CargaController;
use App\Http\Controllers\Academico\CursoController;
use App\Http\Controllers\Academico\GradoController;
use App\Http\Controllers\Administrativo\PanelController as AdministrativoPanelController;
use App\Http\Controllers\Administrativo\UsuarioController as AdministrativoUsuarioController;
use App\Http\Controllers\estudiante\AcudienteController;
use App\Http\Controllers\estudiante\CaracterizacionDiscapacidadController;
use App\Http\Controllers\estudiante\EstudianteController;
use App\Http\Controllers\estudiante\PanelController as EstudiantePanelController;
use App\Http\Controllers\Evaluacion\EscalaValoracionController;
use App\Http\Controllers\Evaluacion\IndicadorLogroController;
use App\Http\Controllers\Evaluacion\PeriodoController;
use App\Http\Controllers\Institucional\InstitucionController;
use App\Http\Controllers\Institucional\SedeController;
use App\Http\Controllers\profesor\ActividadController as ProfesorActividadController;
use App\Http\Controllers\profesor\PanelController as ProfesorPanelController;
use App\Http\Controllers\profesor\ProfesorController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\Usuarios\RolController;
use App\Http\Controllers\Usuarios\UserController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Volt::route('/login', 'Actions.auth.login')->name('login');

Route::view('/', 'welcome')->name('home');
Volt::route('/formulario', 'formulario')->name('formulario');
Route::view('/aviso-de-privacidad', 'privacy.notice')->name('privacy.notice');

require __DIR__.'/settings.php';

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return match (strtolower((string) auth()->user()?->effective_role)) {
            'administrador' => redirect()->route('dashboardAdmin'),
            'administrativo' => redirect()->route('dashboardAdministrativo'),
            'profesor' => redirect()->route('profesor.dashboard'),
            'estudiante' => redirect()->route('estudiante.dashboard'),
            default => view('dashboard'),
        };
    })->name('dashboard');

    Route::view('administrador/dashboard', 'administrador.dashboardAdmin')
        ->middleware('role:Administrador')
        ->name('dashboardAdmin');

    Route::get('administrativo/dashboard', [AdministrativoPanelController::class, 'dashboard'])
        ->middleware('role:Administrativo')
        ->name('dashboardAdministrativo');

    Route::get('estudiante/dashboard', [EstudiantePanelController::class, 'dashboard'])
        ->middleware('role:Estudiante')
        ->name('estudiante.dashboard');
    Route::get('estudiante/boletin/{estudianteId?}', [EstudiantePanelController::class, 'boletin'])
        ->whereNumber('estudianteId')
        ->middleware('role:Estudiante')
        ->name('estudiante.boletin');

    Route::get('estudiante/asignaturas/{asignatura}', [EstudiantePanelController::class, 'asignaturaShow'])
        ->middleware('role:Estudiante')
        ->name('estudiante.asignaturas.show');

    Route::middleware('role:Administrador')->prefix('administrador')->group(function () {
        Route::resource('areas', AreaController::class);
        Route::resource('asignaturas', AsignaturaController::class);
        Route::resource('caracterizaciones', CaracterizacionDiscapacidadController::class);
        Route::resource('grados', GradoController::class);
        Route::resource('cursos', CursoController::class);
        Route::resource('escalas', EscalaValoracionController::class);
        Route::resource('periodos', PeriodoController::class);
        Route::resource('indicadores', IndicadorLogroController::class);
        Route::resource('sedes', SedeController::class);
        Route::resource('instituciones', InstitucionController::class)->parameters(['instituciones' => 'nit']);
        Route::resource('roles', RolController::class);
        Route::resource('usuarios', UserController::class);
        Route::put('usuarios/{id}/password', [UserController::class, 'updatePassword'])->name('usuarios.updatePassword');
        Route::resource('cargas', CargaController::class);
    });

    Route::middleware('role:Administrador')->prefix('administrador')->group(function () {
        Route::resource('acudientes', AcudienteController::class);
        Route::resource('estudiantes', EstudianteController::class);
        Route::resource('profesores', ProfesorController::class);
    });

    Route::middleware('role:Administrador,Administrativo')->prefix('administrativo')->name('administrativo.')->group(function () {
        Route::resource('usuarios', AdministrativoUsuarioController::class);
        Route::get('solicitudes', [SolicitudController::class, 'index'])->name('solicitudes.index');
        Route::patch('solicitudes/{solicitud}/estado', [SolicitudController::class, 'updateStatus'])->name('solicitudes.estado');
        Route::patch('solicitudes/{solicitud}/reabrir', [SolicitudController::class, 'reopen'])->name('solicitudes.reabrir');
        Route::get('solicitudes/exportar-estudiantes', [SolicitudController::class, 'exportStudents'])->name('solicitudes.export');
        Route::get('archivos-excel', [SolicitudController::class, 'files'])->name('archivos-excel.index');
        Route::post('solicitudes/archivos', [SolicitudController::class, 'upload'])->name('solicitudes.archivos.store');
        Route::get('solicitudes/archivos/{archivo}/descargar', [SolicitudController::class, 'downloadFile'])->name('solicitudes.archivos.download');
        Route::delete('solicitudes/archivos/{archivo}', [SolicitudController::class, 'destroyFile'])->name('solicitudes.archivos.destroy');
    });

    // El profesor gestiona actividades y notas únicamente dentro de sus cargas académicas.
    Route::middleware('role:Profesor')->prefix('profesor')->name('profesor.')->group(function () {
        Route::get('dashboard', [ProfesorPanelController::class, 'dashboard'])->name('dashboard');

        Route::get('cursos', [ProfesorPanelController::class, 'cursos'])->name('cursos.index');
        Route::get('cursos/{curso}', [ProfesorPanelController::class, 'cursoShow'])->name('cursos.show');
        Route::get('cursos/{curso}/actividades', [ProfesorActividadController::class, 'index'])
            ->name('cursos.actividades.index');
        Route::get('cursos/{curso}/cargas/{carga}/actividades/create', [ProfesorActividadController::class, 'create'])
            ->name('cursos.cargas.actividades.create');
        Route::post('cursos/{curso}/cargas/{carga}/actividades', [ProfesorActividadController::class, 'store'])
            ->name('cursos.cargas.actividades.store');
        Route::get('cursos/{curso}/cargas/{carga}/actividades/{actividad}/edit', [ProfesorActividadController::class, 'edit'])
            ->name('cursos.cargas.actividades.edit');
        Route::put('cursos/{curso}/cargas/{carga}/actividades/{actividad}', [ProfesorActividadController::class, 'update'])
            ->name('cursos.cargas.actividades.update');
        Route::delete('cursos/{curso}/cargas/{carga}/actividades/{actividad}', [ProfesorActividadController::class, 'destroy'])
            ->name('cursos.cargas.actividades.destroy');
        Route::get('cursos/{curso}/cargas/{carga}/planilla', [ProfesorActividadController::class, 'planilla'])
            ->name('cursos.cargas.planilla');
        Route::put('cursos/{curso}/cargas/{carga}/planilla', [ProfesorActividadController::class, 'guardarPlanilla'])
            ->name('cursos.cargas.planilla.update');

        Route::get('estudiantes', [ProfesorPanelController::class, 'estudiantes'])->name('estudiantes.index');
        Route::get('estudiantes/{estudiante}', [ProfesorPanelController::class, 'estudianteShow'])->name('estudiantes.show');

        Route::get('asignaturas', [ProfesorPanelController::class, 'asignaturas'])->name('asignaturas.index');
        Route::get('asignaturas/{asignatura}', [ProfesorPanelController::class, 'asignaturaShow'])->name('asignaturas.show');

        Route::get('grados', [ProfesorPanelController::class, 'grados'])->name('grados.index');
        Route::get('grados/{grado}', [ProfesorPanelController::class, 'gradoShow'])->name('grados.show');

        Route::get('escalas', [ProfesorPanelController::class, 'escalas'])->name('escalas.index');
        Route::get('escalas/{escala}', [ProfesorPanelController::class, 'escalaShow'])->name('escalas.show');

        Route::get('indicadores', [ProfesorPanelController::class, 'indicadores'])->name('indicadores.index');
        Route::get('indicadores/{indicador}', [ProfesorPanelController::class, 'indicadorShow'])->name('indicadores.show');
    });
});

<?php

use App\Http\Controllers\AdministracionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DescargasCongresoController;
use App\Http\Controllers\DocenteController;
use App\Http\Controllers\InscripcionCongresoController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\SatisfaccionCongresoController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'cuenta-activa'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', fn () => view('dashboard'))->name('dashboard');

    Route::middleware('academico')->group(function () {
        Route::get('/congresos', [InscripcionCongresoController::class, 'index'])
            ->name('congresos.index');
        Route::get('/congresos/{congreso}/actividades', [InscripcionCongresoController::class, 'activities'])
            ->name('congresos.activities');
        Route::post('/congresos/{congreso}/inscripcion', [InscripcionCongresoController::class, 'store'])
            ->name('congresos.inscripcion.store');
        Route::post('/congresos/{congreso}/propuestas', [InscripcionCongresoController::class, 'submitProposal'])
            ->name('congresos.propuestas.store');
        Route::post('/congresos/{congreso}/postulacion-staff', [InscripcionCongresoController::class, 'submitStaffApplication'])
            ->name('congresos.postulacion-staff.store');
        Route::get('/congresos/{congreso}/constancia', [DescargasCongresoController::class, 'constancia'])
            ->name('congresos.constancia');
        Route::get('/congresos/{congreso}/satisfaccion', [SatisfaccionCongresoController::class, 'show'])
            ->name('congresos.satisfaccion');
        Route::post('/congresos/{congreso}/satisfaccion', [SatisfaccionCongresoController::class, 'store'])
            ->name('congresos.satisfaccion.store');
    });

    Route::get('/profile', fn () => request()->user()->rol === 'docente'
        ? redirect()->route('docente.dashboard')
        : view('user.profile'))->name('profile');

    Route::middleware('docente')->prefix('docente')->name('docente.')->group(function () {
        Route::get('/dashboard', [DocenteController::class, 'index'])->name('dashboard');
        Route::get('/congresos/crear', [DocenteController::class, 'createCongress'])->name('congresos.create');
        Route::post('/congresos', [DocenteController::class, 'storeCongress'])->name('congresos.store');
        Route::get('/congresos/{congreso}/organizadores', [DocenteController::class, 'organizers'])
            ->name('congresos.organizers');
        Route::put('/congresos/{congreso}/organizadores', [DocenteController::class, 'updateOrganizers'])
            ->name('congresos.organizers.update');
        Route::get('/congresos/{congreso}/actividades', [DocenteController::class, 'activities'])
            ->name('congresos.activities');
        Route::get('/congresos/{congreso}/bitacora', [DescargasCongresoController::class, 'bitacora'])
            ->name('congresos.bitacora');
        Route::get('/congresos/{congreso}/lista-asistentes', [DescargasCongresoController::class, 'attendanceSheet'])
            ->name('congresos.asistencia-lista');
        Route::post('/congresos/{congreso}/actividades', [DocenteController::class, 'storeActivity'])
            ->name('congresos.activities.store');
        Route::post('/congresos/{congreso}/propuestas/{propuesta}/decision', [DocenteController::class, 'reviewProposal'])
            ->name('congresos.propuestas.review');
    });

    Route::middleware('administrador')->prefix('administracion')->name('administracion.')->group(function () {
        Route::get('/', [AdministracionController::class, 'index'])->name('index');
        Route::patch('/usuarios/{usuario}/estado', [AdministracionController::class, 'updateUserStatus'])
            ->name('usuarios.estado');
        Route::post('/carreras', [AdministracionController::class, 'storeCareer'])
            ->name('carreras.store');
        Route::delete('/carreras/{carrera}', [AdministracionController::class, 'deleteCareer'])
            ->name('carreras.delete');
        Route::patch('/carreras/{carrera}/restaurar', [AdministracionController::class, 'restoreCareer'])
            ->name('carreras.restore');
        Route::delete('/congresos/{congreso}', [AdministracionController::class, 'deleteCongress'])
            ->name('congresos.delete');
        Route::patch('/congresos/{congreso}/restaurar', [AdministracionController::class, 'restoreCongress'])
            ->name('congresos.restore');
    });

    // Rutas de vista
    Route::get('/perfil', fn () => redirect()->route('profile'))->name('usuario.perfil');

    Route::get('/profile/settings', [PerfilController::class, 'show'])->name('settings');
    Route::get('/profile/settings/academic', [PerfilController::class, 'showAcademic'])->name('settings.academic');
    Route::get('/profile/settings/general', [PerfilController::class, 'showGeneral'])->name('settings.general');

    // Rutas de Actualización

    Route::put('/profile/settings', [PerfilController::class, 'updatePersonal'])->name('settings.update');
    Route::put('/profile/settings/academic', [PerfilController::class, 'updateAcademic'])->name('settings.update.academic');

});
Route::middleware('guest')->group(function () {
    Route::get('/', fn () => response()
        ->view('auth.login')
        ->header('Cache-Control', 'no-store, private'))
        ->name('login');
    Route::get('/fogot-password', fn () => view('auth.fogot-password'))->name('fogot');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
});

<?php

namespace App\Http\Controllers;

use App\Models\Carrera;
use App\Models\Congreso;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdministracionController extends Controller
{
    private const QUERY_PARAMETERS = [
        'usuarios_buscar',
        'usuarios_rol',
        'usuarios_estado',
        'usuarios_page',
        'congresos_buscar',
        'congresos_estado',
        'congresos_page',
        'carreras_buscar',
        'carreras_estado',
        'carreras_page',
    ];

    public function index(Request $request): View
    {
        $usuariosBusqueda = $request->query('usuarios_buscar', '');
        $usuariosBusqueda = is_string($usuariosBusqueda) ? mb_substr(trim($usuariosBusqueda), 0, 120) : '';
        $usuariosRol = $request->query('usuarios_rol', '');
        $usuariosRol = in_array($usuariosRol, ['administrador', 'alumno', 'docente', 'externo'], true)
            ? $usuariosRol
            : '';
        $usuariosEstado = $request->query('usuarios_estado', '');
        $usuariosEstado = in_array($usuariosEstado, ['activos', 'baja'], true) ? $usuariosEstado : '';

        $congresosBusqueda = $request->query('congresos_buscar', '');
        $congresosBusqueda = is_string($congresosBusqueda) ? mb_substr(trim($congresosBusqueda), 0, 120) : '';
        $congresosEstado = $request->query('congresos_estado', '');
        $congresosEstado = in_array($congresosEstado, ['activos', 'baja'], true) ? $congresosEstado : '';

        $carrerasBusqueda = $request->query('carreras_buscar', '');
        $carrerasBusqueda = is_string($carrerasBusqueda) ? mb_substr(trim($carrerasBusqueda), 0, 120) : '';
        $carrerasEstado = $request->query('carreras_estado', '');
        $carrerasEstado = in_array($carrerasEstado, ['activos', 'baja'], true) ? $carrerasEstado : '';

        return view('administracion.index', [
            'usuarios' => Usuario::query()
                ->when($usuariosBusqueda !== '', fn ($query) => $query->where(function ($query) use ($usuariosBusqueda) {
                    $query->where('nombres', 'like', '%'.$usuariosBusqueda.'%')
                        ->orWhere('apellidos', 'like', '%'.$usuariosBusqueda.'%')
                        ->orWhere('correo_electronico', 'like', '%'.$usuariosBusqueda.'%');
                }))
                ->when($usuariosRol !== '', fn ($query) => $query->where('rol', $usuariosRol))
                ->when($usuariosEstado === 'activos', fn ($query) => $query->where('activo', true))
                ->when($usuariosEstado === 'baja', fn ($query) => $query->where('activo', false))
                ->orderByDesc('activo')
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->paginate(10, ['*'], 'usuarios_page')
                ->withQueryString(),
            'congresos' => Congreso::withTrashed()
                ->when($congresosBusqueda !== '', fn ($query) => $query->where(function ($query) use ($congresosBusqueda) {
                    $query->where('nombre', 'like', '%'.$congresosBusqueda.'%')
                        ->orWhere('siglas', 'like', '%'.$congresosBusqueda.'%');
                }))
                ->when($congresosEstado === 'activos', fn ($query) => $query->whereNull('deleted_at'))
                ->when($congresosEstado === 'baja', fn ($query) => $query->whereNotNull('deleted_at'))
                ->orderBy('deleted_at')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'congresos_page')
                ->withQueryString(),
            'carreras' => Carrera::withTrashed()
                ->when($carrerasBusqueda !== '', fn ($query) => $query->where(function ($query) use ($carrerasBusqueda) {
                    $query->where('nombre_carrera', 'like', '%'.$carrerasBusqueda.'%')
                        ->orWhere('unidad_academica', 'like', '%'.$carrerasBusqueda.'%')
                        ->orWhere('institucion', 'like', '%'.$carrerasBusqueda.'%');
                }))
                ->when($carrerasEstado === 'activos', fn ($query) => $query->whereNull('deleted_at'))
                ->when($carrerasEstado === 'baja', fn ($query) => $query->whereNotNull('deleted_at'))
                ->orderBy('deleted_at')
                ->orderBy('nombre_carrera')
                ->paginate(10, ['*'], 'carreras_page')
                ->withQueryString(),
            'usuariosBusqueda' => $usuariosBusqueda,
            'usuariosRol' => $usuariosRol,
            'usuariosEstado' => $usuariosEstado,
            'congresosBusqueda' => $congresosBusqueda,
            'congresosEstado' => $congresosEstado,
            'carrerasBusqueda' => $carrerasBusqueda,
            'carrerasEstado' => $carrerasEstado,
            'areasCarrera' => [
                'artes',
                'ciencias basicas e ingenierias',
                'ciencias economico y administrativas',
                'ciencias biologicas y agropecuarias',
                'ciencias de la salud',
                'ciencias sociales y humanidades',
            ],
        ]);
    }

    public function storeCareer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre_carrera' => ['required', 'string', 'max:90'],
            'unidad_academica' => ['required', 'string', 'max:45'],
            'area' => ['required', 'string', 'in:artes,ciencias basicas e ingenierias,ciencias economico y administrativas,ciencias biologicas y agropecuarias,ciencias de la salud,ciencias sociales y humanidades'],
            'institucion' => ['required', 'string', 'max:90'],
        ]);

        $existing = Carrera::withTrashed()
            ->where('nombre_carrera', $data['nombre_carrera'])
            ->where('unidad_academica', $data['unidad_academica'])
            ->where('area', $data['area'])
            ->where('institucion', $data['institucion'])
            ->first();

        if ($existing && ! $existing->trashed()) {
            throw ValidationException::withMessages([
                'nombre_carrera' => 'Ya existe una carrera con esos datos.',
            ]);
        }

        if ($existing) {
            $existing->restore();
        } else {
            Carrera::query()->create($data);
        }

        return redirect()
            ->route('administracion.index', $request->only(self::QUERY_PARAMETERS))
            ->with('status', $existing
                ? 'La carrera se dio de alta correctamente.'
                : 'La carrera se creó correctamente.');
    }

    public function deleteCareer(Request $request, Carrera $carrera): RedirectResponse
    {
        $carrera->delete();

        return redirect()
            ->route('administracion.index', $request->only(self::QUERY_PARAMETERS))
            ->with('status', 'La carrera se dio de baja y se conservó como eliminado lógico.');
    }

    public function restoreCareer(Request $request, int $carrera): RedirectResponse
    {
        $carrera = Carrera::withTrashed()->findOrFail($carrera);

        if (! $carrera->trashed()) {
            throw ValidationException::withMessages([
                'carrera' => 'La carrera ya está activa.',
            ]);
        }

        $carrera->restore();

        return redirect()
            ->route('administracion.index', $request->only(self::QUERY_PARAMETERS))
            ->with('status', 'La carrera se dio de alta correctamente.');
    }

    public function updateUserStatus(Request $request, Usuario $usuario): RedirectResponse
    {
        $data = $request->validate([
            'activo' => ['required', 'boolean'],
        ]);
        $activo = (bool) $data['activo'];

        if (! $activo && (int) $usuario->id === (int) $request->user()->id) {
            throw ValidationException::withMessages([
                'usuario' => 'No puedes dar de baja tu propia cuenta.',
            ]);
        }

        if (! $activo && $usuario->activo && $usuario->rol === 'administrador'
            && Usuario::query()->where('rol', 'administrador')->where('activo', true)->count() <= 1) {
            throw ValidationException::withMessages([
                'usuario' => 'No puedes dar de baja al último administrador activo.',
            ]);
        }

        $usuario->update(['activo' => $activo]);

        return redirect()
            ->route('administracion.index', $request->only(self::QUERY_PARAMETERS))
            ->with('status', $activo
                ? 'La cuenta se activó correctamente.'
                : 'La cuenta se dio de baja correctamente.');
    }

    public function deleteCongress(Request $request, Congreso $congreso): RedirectResponse
    {
        $congreso->delete();

        return redirect()
            ->route('administracion.index', $request->only(self::QUERY_PARAMETERS))
            ->with('status', 'El congreso se dio de baja y se conservó como eliminado lógico.');
    }

    public function restoreCongress(Request $request, int $congreso): RedirectResponse
    {
        $congreso = Congreso::withTrashed()->findOrFail($congreso);

        if (! $congreso->trashed()) {
            throw ValidationException::withMessages([
                'congreso' => 'El congreso ya está activo.',
            ]);
        }

        $congreso->restore();

        return redirect()
            ->route('administracion.index', $request->only(self::QUERY_PARAMETERS))
            ->with('status', 'El congreso se dio de alta correctamente.');
    }
}

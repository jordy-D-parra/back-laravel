<?php
// app/Http/Controllers/Admin/InstitucionController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institucion;
use App\Models\Responsable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InstitucionController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('ver-instituciones')) {
            abort(403, 'No tienes permiso para ver instituciones');
        }

        $query = Institucion::with(['estado', 'municipio', 'parroquia'])
            ->withCount(['departamentos', 'responsables']);

        // Peticion AJAX para el frontend
        if ($request->wantsJson() || $request->ajax() || $request->has('todos')) {
            $instituciones = $query
                ->when($request->buscar, function($query, $buscar) {
                    return $query->where(function($q) use ($buscar) {
                        $q->where('nombre', 'LIKE', "%{$buscar}%")
                          ->orWhere('representante', 'LIKE', "%{$buscar}%")
                          ->orWhereHas('estado', fn($q2) => $q2->where('nombre', 'LIKE', "%{$buscar}%"))
                          ->orWhereHas('municipio', fn($q2) => $q2->where('nombre', 'LIKE', "%{$buscar}%"))
                          ->orWhereHas('parroquia', fn($q2) => $q2->where('nombre', 'LIKE', "%{$buscar}%"));
                    });
                })
                ->when($request->estado, function($query, $estado) {
                    return $query->where('activo', $estado === 'activo');
                })
                ->orderBy('nombre')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $instituciones
            ]);
        }

        // Renderizado inicial para la vista
        $instituciones = $query
            ->when($request->buscar, function($query, $buscar) {
                return $query->where(function($q) use ($buscar) {
                    $q->where('nombre', 'LIKE', "%{$buscar}%")
                      ->orWhere('representante', 'LIKE', "%{$buscar}%")
                      ->orWhereHas('estado', fn($q2) => $q2->where('nombre', 'LIKE', "%{$buscar}%"))
                      ->orWhereHas('municipio', fn($q2) => $q2->where('nombre', 'LIKE', "%{$buscar}%"))
                      ->orWhereHas('parroquia', fn($q2) => $q2->where('nombre', 'LIKE', "%{$buscar}%"));
                });
            })
            ->when($request->estado, function($query, $estado) {
                return $query->where('activo', $estado === 'activo');
            })
            ->orderBy('nombre')
            ->get();

        $totalInstituciones = Institucion::count();
        $totalActivas = Institucion::where('activo', true)->count();
        $totalInactivas = Institucion::where('activo', false)->count();
        $totalDepartamentos = \App\Models\Departamento::count();
        $totalResponsables = \App\Models\Responsable::count();

        return view('admin.entidades.index', compact(
            'instituciones',
            'totalInstituciones',
            'totalActivas',
            'totalInactivas',
            'totalDepartamentos',
            'totalResponsables'
        ));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('crear-institucion')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para crear instituciones'], 403);
        }

        $validated = $request->validate([
            'nombre' => 'required|string|max:200|unique:instituciones,nombre',
            'informacion' => 'required|string|max:500',
            'estado_id' => 'required|exists:estados,id',
            'municipio_id' => 'required|exists:municipios,id',
            'parroquia_id' => 'required|exists:parroquias,id',
            'representante_nombre' => 'required|string|max:150',
            'representante_documento' => 'required|string|max:50',
            'representante_telefono' => 'required|string|max:20',
            'representante_email' => 'nullable|email|max:100',
            'representante_cargo' => 'required|string|max:100',
            'representante_direccion' => 'nullable|string|max:300',
        ]);

        $institucion = Institucion::create([
            'nombre' => $validated['nombre'],
            'representante' => $validated['representante_nombre'],
            'informacion' => $validated['informacion'],
            'estado_id' => $validated['estado_id'],
            'municipio_id' => $validated['municipio_id'],
            'parroquia_id' => $validated['parroquia_id'],
            'activo' => true,
        ]);

        Responsable::create([
            'nombre' => $validated['representante_nombre'],
            'documento' => $validated['representante_documento'],
            'telefono' => $validated['representante_telefono'],
            'email' => $validated['representante_email'] ?? null,
            'cargo' => $validated['representante_cargo'],
            'direccion' => $validated['representante_direccion'] ?? null,
            'institucion_id' => $institucion->id,
            'departamento_id' => null,
            'activo' => true,
        ]);

        $institucion->loadCount(['departamentos', 'responsables']);
        $institucion->load(['estado', 'municipio', 'parroquia']);

        return response()->json([
            'success' => true,
            'message' => 'Institución creada exitosamente',
            'data' => $institucion
        ]);
    }

    public function show(Institucion $institucione)
    {
        if (!auth()->user()->hasPermission('ver-instituciones')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para ver instituciones'], 403);
        }

        $institucione->loadCount(['departamentos', 'responsables']);
        $institucione->load([
            'estado',
            'municipio',
            'parroquia',
            'departamentos' => function($q) {
                $q->select('id', 'nombre', 'representante', 'institucion_id', 'activo')
                  ->withCount('responsables')
                  ->orderBy('nombre');
            },
            'responsables' => function($q) {
                $q->select('id', 'nombre', 'documento', 'telefono', 'email', 'cargo', 'direccion', 'institucion_id', 'departamento_id', 'activo')
                  ->with('departamento:id,nombre')
                  ->orderBy('nombre');
            }
        ]);

        return response()->json([
            'success' => true,
            'data' => $institucione
        ]);
    }

    public function update(Request $request, Institucion $institucione)
    {
        if (!auth()->user()->hasPermission('editar-institucion')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para editar instituciones'], 403);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:200', Rule::unique('instituciones', 'nombre')->ignore($institucione->id)],
            'informacion' => 'required|string|max:500',
            'estado_id' => 'required|exists:estados,id',
            'municipio_id' => 'required|exists:municipios,id',
            'parroquia_id' => 'required|exists:parroquias,id',
            'representante_nombre' => 'required|string|max:150',
            'representante_documento' => 'required|string|max:50',
            'representante_telefono' => 'required|string|max:20',
            'representante_email' => 'nullable|email|max:100',
            'representante_cargo' => 'required|string|max:100',
            'representante_direccion' => 'nullable|string|max:300',
        ]);

        $institucione->update([
            'nombre' => $validated['nombre'],
            'representante' => $validated['representante_nombre'],
            'informacion' => $validated['informacion'],
            'estado_id' => $validated['estado_id'],
            'municipio_id' => $validated['municipio_id'],
            'parroquia_id' => $validated['parroquia_id'],
        ]);

        $responsable = Responsable::where('institucion_id', $institucione->id)
            ->where('cargo', $validated['representante_cargo'])
            ->whereNull('departamento_id')
            ->first();

        $dataResponsable = [
            'nombre' => $validated['representante_nombre'],
            'documento' => $validated['representante_documento'],
            'telefono' => $validated['representante_telefono'],
            'email' => $validated['representante_email'] ?? null,
            'cargo' => $validated['representante_cargo'],
            'direccion' => $validated['representante_direccion'] ?? null,
            'institucion_id' => $institucione->id,
            'activo' => true,
        ];

        if ($responsable) {
            $responsable->update($dataResponsable);
        } else {
            Responsable::create($dataResponsable);
        }

        $institucione->loadCount(['departamentos', 'responsables']);
        $institucione->load(['estado', 'municipio', 'parroquia']);

        return response()->json([
            'success' => true,
            'message' => 'Institución actualizada exitosamente',
            'data' => $institucione
        ]);
    }

    // ============================================================
    // METODO CORREGIDO (verifica columnas reales con Schema)
    // ============================================================
    public function destroy(Institucion $institucione)
    {
        if (!auth()->user()->hasPermission('eliminar-institucion')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para eliminar instituciones'], 403);
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $institucionId = $institucione->id;

            // 1. Obtener IDs de departamentos y responsables de la institucion
            $departamentoIds = \App\Models\Departamento::where('institucion_id', $institucionId)
                ->pluck('id')
                ->toArray();

            $responsableIds = Responsable::where('institucion_id', $institucionId)
                ->when(!empty($departamentoIds), function ($q) use ($departamentoIds) {
                    $q->orWhereIn('departamento_id', $departamentoIds);
                })
                ->pluck('id')
                ->toArray();

            // 2. Verificar dependencias antes de borrar
            //    Se verifica dinamicamente que la tabla y la columna
            //    existan antes de consultar, para no romper con tablas
            //    que no tienen esa FK (ej: fichas_soporte).
            $bloqueos = [];

            // Helper local: verifica si una tabla tiene una columna
            $tieneColumna = function ($tabla, $columna) {
                try {
                    return \Illuminate\Support\Facades\Schema::hasTable($tabla)
                        && \Illuminate\Support\Facades\Schema::hasColumn($tabla, $columna);
                } catch (\Throwable $e) {
                    return false;
                }
            };

            if (!empty($responsableIds)) {

                // Componentes asignados a los responsables
                if (class_exists(\App\Models\Componente::class) && $tieneColumna('componentes', 'responsable_id')) {
                    $count = \App\Models\Componente::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} componente(s) asignado(s) a responsables de esta institución";
                    }
                }

                // Activos asignados a los responsables
                if (class_exists(\App\Models\Activo::class) && $tieneColumna('activos', 'responsable_id')) {
                    $count = \App\Models\Activo::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} activo(s) asignado(s) a responsables de esta institución";
                    }
                }

                // Prestamos (receptor / emisor)
                if (class_exists(\App\Models\Prestamo::class)) {
                    if ($tieneColumna('prestamos', 'responsable_receptor_id')) {
                        $countReceptor = \App\Models\Prestamo::whereIn('responsable_receptor_id', $responsableIds)->count();
                        if ($countReceptor > 0) {
                            $bloqueos[] = "{$countReceptor} préstamo(s) con responsable receptor de esta institución";
                        }
                    }
                    if ($tieneColumna('prestamos', 'responsable_emisor_id')) {
                        $countEmisor = \App\Models\Prestamo::whereIn('responsable_emisor_id', $responsableIds)->count();
                        if ($countEmisor > 0) {
                            $bloqueos[] = "{$countEmisor} préstamo(s) con responsable emisor de esta institución";
                        }
                    }
                }

                // Solicitudes
                if (class_exists(\App\Models\Solicitud::class) && $tieneColumna('solicitudes', 'responsable_id')) {
                    $count = \App\Models\Solicitud::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} solicitud(es) asociada(s) a responsables de esta institución";
                    }
                }

                // Fichas de soporte (solo si la columna existe en la tabla)
                if (class_exists(\App\Models\FichaSoporte::class) && $tieneColumna('fichas_soporte', 'responsable_id')) {
                    $count = \App\Models\FichaSoporte::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} ficha(s) de soporte asociada(s) a responsables de esta institución";
                    }
                }
            }

            // Dependencias directas de la institucion (sin pasar por responsables)
            if (class_exists(\App\Models\Activo::class) && $tieneColumna('activos', 'institucion_id')) {
                $count = \App\Models\Activo::where('institucion_id', $institucionId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} activo(s) asociado(s) directamente a la institución";
                }
            }

            if (class_exists(\App\Models\Componente::class) && $tieneColumna('componentes', 'institucion_id')) {
                $count = \App\Models\Componente::where('institucion_id', $institucionId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} componente(s) asociado(s) directamente a la institución";
                }
            }

            if (class_exists(\App\Models\Prestamo::class) && $tieneColumna('prestamos', 'institucion_id')) {
                $count = \App\Models\Prestamo::where('institucion_id', $institucionId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} préstamo(s) asociado(s) a la institución";
                }
            }

            if (class_exists(\App\Models\Solicitud::class) && $tieneColumna('solicitudes', 'institucion_id')) {
                $count = \App\Models\Solicitud::where('institucion_id', $institucionId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} solicitud(es) asociada(s) a la institución";
                }
            }

            // Si hay bloqueos, detener y avisar
            if (!empty($bloqueos)) {
                \Illuminate\Support\Facades\DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar la institución porque tiene registros dependientes. Detalle:',
                    'detalles' => $bloqueos,
                ], 400);
            }

            // 3. Sin dependencias: proceder a borrar
            //    Orden: responsables de departamentos -> responsables directos
            //           -> departamentos -> institucion
            if (!empty($departamentoIds)) {
                Responsable::whereIn('departamento_id', $departamentoIds)->delete();
            }

            Responsable::where('institucion_id', $institucionId)->delete();

            if (!empty($departamentoIds)) {
                \App\Models\Departamento::whereIn('id', $departamentoIds)->delete();
            }

            $institucione->delete();

            \Illuminate\Support\Facades\DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Institución eliminada junto con sus departamentos y responsables'
            ]);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            \Illuminate\Support\Facades\Log::error('Error al eliminar institución #' . $institucione->id . ': ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar la institución. Detalle: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus(Institucion $institucione)
    {
        if (!auth()->user()->hasPermission('editar-institucion')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para cambiar el estado de instituciones'], 403);
        }

        $institucione->update(['activo' => !$institucione->activo]);
        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado',
            'activo' => $institucione->activo
        ]);
    }
}
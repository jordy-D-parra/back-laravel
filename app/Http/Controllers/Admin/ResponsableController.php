<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Responsable;
use Illuminate\Http\Request;

class ResponsableController extends Controller
{
    public function index(Request $request)
    {
        // Verificar permiso
        if (!auth()->user()->hasPermission('ver-responsables')) {
            abort(403, 'No tienes permiso para ver responsables');
        }

        $query = Responsable::with(['institucion', 'departamento']);

        if ($request->filled('institucion_id')) {
            $query->where('institucion_id', $request->institucion_id);
        }

        if ($request->filled('buscar')) {
            $query->where('nombre', 'ILIKE', "%{$request->buscar}%");
        }

        $responsables = $query->orderBy('nombre')->get();

        if ($request->wantsJson() || $request->has('todos')) {
            return response()->json(['success' => true, 'data' => $responsables]);
        }

        return view('admin.entidades.index', compact('responsables'));
    }

    public function store(Request $request)
    {
        // Verificar permiso
        if (!auth()->user()->hasPermission('crear-responsable')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para crear responsables'], 403);
        }

        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'documento' => 'required|string|max:50',
            'telefono' => 'required|string|max:20',
            'email' => 'nullable|email|max:100',
            'cargo' => 'required|string|max:100',
            'direccion' => 'nullable|string|max:300',
            'institucion_id' => 'required|exists:instituciones,id',
            'departamento_id' => 'nullable|exists:departamentos,id',
        ]);

        $validated['activo'] = true;
        $responsable = Responsable::create($validated);
        $responsable->load(['institucion:id,nombre', 'departamento:id,nombre']);

        return response()->json([
            'success' => true,
            'message' => 'Responsable creado exitosamente',
            'data' => $responsable
        ]);
    }

    public function show(Responsable $responsable)
    {
        // Verificar permiso
        if (!auth()->user()->hasPermission('ver-responsables')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para ver responsables'], 403);
        }

        $responsable->load(['institucion:id,nombre', 'departamento:id,nombre']);
        return response()->json(['success' => true, 'data' => $responsable]);
    }

    public function update(Request $request, Responsable $responsable)
    {
        // Verificar permiso
        if (!auth()->user()->hasPermission('editar-responsable')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para editar responsables'], 403);
        }

        $validated = $request->validate([
            'nombre' => 'required|string|max:150',
            'documento' => 'required|string|max:50',
            'telefono' => 'required|string|max:20',
            'email' => 'nullable|email|max:100',
            'cargo' => 'required|string|max:100',
            'direccion' => 'nullable|string|max:300',
            'institucion_id' => 'required|exists:instituciones,id',
            'departamento_id' => 'nullable|exists:departamentos,id',
        ]);

        $responsable->update($validated);
        $responsable->load(['institucion:id,nombre', 'departamento:id,nombre']);

        return response()->json([
            'success' => true,
            'message' => 'Responsable actualizado exitosamente',
            'data' => $responsable
        ]);
    }

    // ============================================================
    // METODO CORREGIDO
    // Verifica dependencias antes de borrar y devuelve 400 con
    // lista "detalles" si el responsable esta referenciado.
    // ============================================================
    public function destroy(Responsable $responsable)
    {
        // Verificar permiso
        if (!auth()->user()->hasPermission('eliminar-responsable')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para eliminar responsables'], 403);
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $responsableId = $responsable->id;

            // Helper local: verifica si una tabla tiene una columna
            $tieneColumna = function ($tabla, $columna) {
                try {
                    return \Illuminate\Support\Facades\Schema::hasTable($tabla)
                        && \Illuminate\Support\Facades\Schema::hasColumn($tabla, $columna);
                } catch (\Throwable $e) {
                    return false;
                }
            };

            $bloqueos = [];

            // Componentes
            if (class_exists(\App\Models\Componente::class) && $tieneColumna('componentes', 'responsable_id')) {
                $count = \App\Models\Componente::where('responsable_id', $responsableId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} componente(s) asignado(s) a este responsable";
                }
            }

            // Activos
            if (class_exists(\App\Models\Activo::class) && $tieneColumna('activos', 'responsable_id')) {
                $count = \App\Models\Activo::where('responsable_id', $responsableId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} activo(s) asignado(s) a este responsable";
                }
            }

            // Prestamos (receptor / emisor)
            if (class_exists(\App\Models\Prestamo::class)) {
                if ($tieneColumna('prestamos', 'responsable_receptor_id')) {
                    $count = \App\Models\Prestamo::where('responsable_receptor_id', $responsableId)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} préstamo(s) con este responsable como receptor";
                    }
                }
                if ($tieneColumna('prestamos', 'responsable_emisor_id')) {
                    $count = \App\Models\Prestamo::where('responsable_emisor_id', $responsableId)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} préstamo(s) con este responsable como emisor";
                    }
                }
            }

            // Solicitudes
            if (class_exists(\App\Models\Solicitud::class) && $tieneColumna('solicitudes', 'responsable_id')) {
                $count = \App\Models\Solicitud::where('responsable_id', $responsableId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} solicitud(es) asociada(s) a este responsable";
                }
            }

            // Fichas de soporte
            if (class_exists(\App\Models\FichaSoporte::class) && $tieneColumna('fichas_soporte', 'responsable_id')) {
                $count = \App\Models\FichaSoporte::where('responsable_id', $responsableId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} ficha(s) de soporte asociada(s) a este responsable";
                }
            }

            // Si hay bloqueos, detener y avisar
            if (!empty($bloqueos)) {
                \Illuminate\Support\Facades\DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar el responsable porque tiene registros dependientes. Detalle:',
                    'detalles' => $bloqueos,
                ], 400);
            }

            // Sin dependencias: borrar
            $responsable->delete();

            \Illuminate\Support\Facades\DB::commit();

            return response()->json(['success' => true, 'message' => 'Responsable eliminado exitosamente']);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            \Illuminate\Support\Facades\Log::error('Error al eliminar responsable #' . $responsable->id . ': ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el responsable. Detalle: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus(Responsable $responsable)
    {
        // Verificar permiso
        if (!auth()->user()->hasPermission('editar-responsable')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para cambiar el estado'], 403);
        }

        $responsable->update(['activo' => !$responsable->activo]);
        return response()->json(['success' => true, 'message' => 'Estado actualizado', 'activo' => $responsable->activo]);
    }
}
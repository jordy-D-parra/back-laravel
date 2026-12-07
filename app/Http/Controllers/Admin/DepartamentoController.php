<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Departamento;
use App\Models\Responsable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartamentoController extends Controller
{
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('ver-departamentos')) {
            abort(403, 'No tienes permiso para ver departamentos');
        }

        $departamentos = Departamento::with('institucion:id,nombre')
            ->withCount('responsables')
            ->when($request->buscar, function($query, $buscar) {
                return $query->where(function($q) use ($buscar) {
                    $q->where('nombre', 'ILIKE', "%{$buscar}%")
                      ->orWhere('representante', 'ILIKE', "%{$buscar}%");
                });
            })
            ->when($request->institucion_id, function($query, $institucionId) {
                return $query->where('institucion_id', $institucionId);
            })
            ->when($request->estado, function($query, $estado) {
                return $query->where('activo', $estado === 'activo');
            })
            ->orderBy('nombre')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $departamentos,
            'total' => $departamentos->count(),
        ]);
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('crear-departamento')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para crear departamentos'], 403);
        }

        $validated = $request->validate([
            'institucion_id' => 'nullable|exists:instituciones,id',
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('departamentos', 'nombre')->where(function($query) use ($request) {
                    if ($request->institucion_id) {
                        return $query->where('institucion_id', $request->institucion_id);
                    }
                    return $query->whereNull('institucion_id');
                })
            ],
            'ubicacion' => 'required|string|max:200',
            'informacion' => 'required|string|max:500',
            'representante_nombre' => 'required|string|max:150',
            'representante_documento' => 'required|string|max:50',
            'representante_telefono' => 'required|string|max:20',
            'representante_email' => 'nullable|email|max:100',
            'representante_cargo' => 'required|string|max:100',
            'representante_direccion' => 'nullable|string|max:300',
            'usar_responsable_institucion' => 'nullable',
            'responsable_id' => 'nullable',
        ]);

        $departamento = Departamento::create([
            'institucion_id' => $validated['institucion_id'] ?? null,
            'nombre' => $validated['nombre'],
            'representante' => $validated['representante_nombre'],
            'ubicacion' => $validated['ubicacion'],
            'informacion' => $validated['informacion'],
            'activo' => true,
        ]);

        // Si se está usando el responsable de la institución Y hay institución_id
        if ($request->institucion_id && $request->usar_responsable_institucion && $request->responsable_id) {
            $responsable = Responsable::find($request->responsable_id);
            if ($responsable) {
                $responsable->update([
                    'departamento_id' => $departamento->id,
                    'cargo' => $validated['representante_cargo'] ?? $responsable->cargo,
                ]);
            }
        } else {
            // Crear nuevo responsable para el departamento
            Responsable::create([
                'nombre' => $validated['representante_nombre'],
                'documento' => $validated['representante_documento'],
                'telefono' => $validated['representante_telefono'],
                'email' => $validated['representante_email'] ?? null,
                'cargo' => $validated['representante_cargo'],
                'direccion' => $validated['representante_direccion'] ?? null,
                'institucion_id' => $departamento->institucion_id,
                'departamento_id' => $departamento->id,
                'activo' => true,
            ]);
        }

        $departamento->load('institucion:id,nombre');
        $departamento->loadCount('responsables');

        return response()->json([
            'success' => true,
            'message' => 'Departamento creado exitosamente',
            'data' => $departamento
        ]);
    }

    public function show(Departamento $departamento)
    {
        if (!auth()->user()->hasPermission('ver-departamentos')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para ver departamentos'], 403);
        }

        $departamento->loadCount('responsables');
        $departamento->load([
            'institucion:id,nombre,representante',
            'responsables' => function($q) {
                $q->select('id', 'nombre', 'documento', 'telefono', 'email', 'cargo', 'direccion', 'institucion_id', 'departamento_id', 'activo')
                  ->orderBy('nombre');
            }
        ]);

        return response()->json([
            'success' => true,
            'data' => $departamento
        ]);
    }

    public function update(Request $request, Departamento $departamento)
    {
        if (!auth()->user()->hasPermission('editar-departamento')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para editar departamentos'], 403);
        }

        $validated = $request->validate([
            'institucion_id' => 'nullable|exists:instituciones,id',
            'nombre' => [
                'required', 'string', 'max:100',
                Rule::unique('departamentos', 'nombre')
                    ->where(function($query) use ($request) {
                        if ($request->institucion_id) {
                            return $query->where('institucion_id', $request->institucion_id);
                        }
                        return $query->whereNull('institucion_id');
                    })
                    ->ignore($departamento->id)
            ],
            'ubicacion' => 'required|string|max:200',
            'informacion' => 'required|string|max:500',
            'representante_nombre' => 'required|string|max:150',
            'representante_documento' => 'required|string|max:50',
            'representante_telefono' => 'required|string|max:20',
            'representante_email' => 'nullable|email|max:100',
            'representante_cargo' => 'required|string|max:100',
            'representante_direccion' => 'nullable|string|max:300',
            'usar_responsable_institucion' => 'nullable',
            'responsable_id' => 'nullable',
        ]);

        $departamento->update([
            'institucion_id' => $validated['institucion_id'] ?? null,
            'nombre' => $validated['nombre'],
            'representante' => $validated['representante_nombre'],
            'ubicacion' => $validated['ubicacion'],
            'informacion' => $validated['informacion'],
        ]);

        // Si se está usando el responsable de la institución Y hay institución_id
        if ($request->institucion_id && $request->usar_responsable_institucion && $request->responsable_id) {
            // Quitar departamento_id del responsable anterior
            Responsable::where('departamento_id', $departamento->id)
                ->where('id', '!=', $request->responsable_id)
                ->update(['departamento_id' => null]);

            // Asignar el responsable de la institución a este departamento
            $responsable = Responsable::find($request->responsable_id);
            if ($responsable) {
                $responsable->update([
                    'departamento_id' => $departamento->id,
                    'cargo' => $validated['representante_cargo'] ?? $responsable->cargo,
                ]);
            }
        } else {
            // Buscar responsable existente del departamento
            $responsable = Responsable::where('departamento_id', $departamento->id)
                ->where('cargo', $validated['representante_cargo'])
                ->first();

            $dataResponsable = [
                'nombre' => $validated['representante_nombre'],
                'documento' => $validated['representante_documento'],
                'telefono' => $validated['representante_telefono'],
                'email' => $validated['representante_email'] ?? null,
                'cargo' => $validated['representante_cargo'],
                'direccion' => $validated['representante_direccion'] ?? null,
                'institucion_id' => $departamento->institucion_id,
                'departamento_id' => $departamento->id,
                'activo' => true,
            ];

            if ($responsable) {
                $responsable->update($dataResponsable);
            } else {
                Responsable::create($dataResponsable);
            }
        }

        $departamento->load('institucion:id,nombre');
        $departamento->loadCount('responsables');

        return response()->json([
            'success' => true,
            'message' => 'Departamento actualizado exitosamente',
            'data' => $departamento
        ]);
    }

    // ============================================================
    // METODO CORREGIDO
    // Verifica dependencias antes de borrar. Si no hay, elimina
    // los responsables del departamento y luego el departamento.
    // ============================================================
    public function destroy(Departamento $departamento)
    {
        if (!auth()->user()->hasPermission('eliminar-departamento')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para eliminar departamentos'], 403);
        }

        try {
            \Illuminate\Support\Facades\DB::beginTransaction();

            $departamentoId = $departamento->id;

            // IDs de responsables que pertenecen a este departamento
            $responsableIds = Responsable::where('departamento_id', $departamentoId)
                ->pluck('id')
                ->toArray();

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

            if (!empty($responsableIds)) {
                // Componentes
                if (class_exists(\App\Models\Componente::class) && $tieneColumna('componentes', 'responsable_id')) {
                    $count = \App\Models\Componente::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} componente(s) asignado(s) a responsables de este departamento";
                    }
                }

                // Activos
                if (class_exists(\App\Models\Activo::class) && $tieneColumna('activos', 'responsable_id')) {
                    $count = \App\Models\Activo::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} activo(s) asignado(s) a responsables de este departamento";
                    }
                }

                // Prestamos
                if (class_exists(\App\Models\Prestamo::class)) {
                    if ($tieneColumna('prestamos', 'responsable_receptor_id')) {
                        $count = \App\Models\Prestamo::whereIn('responsable_receptor_id', $responsableIds)->count();
                        if ($count > 0) {
                            $bloqueos[] = "{$count} préstamo(s) con responsables de este departamento como receptores";
                        }
                    }
                    if ($tieneColumna('prestamos', 'responsable_emisor_id')) {
                        $count = \App\Models\Prestamo::whereIn('responsable_emisor_id', $responsableIds)->count();
                        if ($count > 0) {
                            $bloqueos[] = "{$count} préstamo(s) con responsables de este departamento como emisores";
                        }
                    }
                }

                // Solicitudes
                if (class_exists(\App\Models\Solicitud::class) && $tieneColumna('solicitudes', 'responsable_id')) {
                    $count = \App\Models\Solicitud::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} solicitud(es) asociada(s) a responsables de este departamento";
                    }
                }

                // Fichas de soporte
                if (class_exists(\App\Models\FichaSoporte::class) && $tieneColumna('fichas_soporte', 'responsable_id')) {
                    $count = \App\Models\FichaSoporte::whereIn('responsable_id', $responsableIds)->count();
                    if ($count > 0) {
                        $bloqueos[] = "{$count} ficha(s) de soporte asociada(s) a responsables de este departamento";
                    }
                }
            }

            // Dependencias directas del departamento
            if (class_exists(\App\Models\Activo::class) && $tieneColumna('activos', 'departamento_id')) {
                $count = \App\Models\Activo::where('departamento_id', $departamentoId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} activo(s) asociado(s) directamente al departamento";
                }
            }

            if (class_exists(\App\Models\Componente::class) && $tieneColumna('componentes', 'departamento_id')) {
                $count = \App\Models\Componente::where('departamento_id', $departamentoId)->count();
                if ($count > 0) {
                    $bloqueos[] = "{$count} componente(s) asociado(s) directamente al departamento";
                }
            }

            // Si hay bloqueos, detener y avisar
            if (!empty($bloqueos)) {
                \Illuminate\Support\Facades\DB::rollBack();

                return response()->json([
                    'success' => false,
                    'message' => 'No se puede eliminar el departamento porque tiene registros dependientes. Detalle:',
                    'detalles' => $bloqueos,
                ], 400);
            }

            // Sin dependencias: eliminar responsables del departamento y luego el departamento
            if (!empty($responsableIds)) {
                Responsable::whereIn('id', $responsableIds)->delete();
            }

            $departamento->delete();

            \Illuminate\Support\Facades\DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Departamento y sus responsables eliminados exitosamente'
            ]);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            \Illuminate\Support\Facades\Log::error('Error al eliminar departamento #' . $departamento->id . ': ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar el departamento. Detalle: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus(Departamento $departamento)
    {
        if (!auth()->user()->hasPermission('editar-departamento')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para cambiar el estado'], 403);
        }

        $departamento->update(['activo' => !$departamento->activo]);

        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado',
            'activo' => $departamento->activo
        ]);
    }

    public function porInstitucion($institucionId)
    {
        $departamentos = Departamento::activos()
            ->where('institucion_id', $institucionId)
            ->select('id', 'nombre')
            ->orderBy('nombre')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $departamentos
        ]);
    }
}
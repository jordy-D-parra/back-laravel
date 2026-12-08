<?php

// app/Http/Controllers/Admin/FichaSoporteController.php

namespace App\Http\Controllers\Admin;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use App\Mail\InformeTecnicoMail;
use App\Http\Controllers\Controller;
use App\Jobs\EnviarNotificacionFichaSoporte;
use App\Models\FichaSoporte;
use App\Models\FichaSoporteDetalle;
use App\Models\Activo;
use App\Models\Componente;
use App\Models\Usuario;
use App\Models\Estatus;
use App\Models\CorreoRecibido;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\Categoria;
use App\Models\Institucion;
use App\Models\Responsable;
use App\Services\CorreoImapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FichaSoporteController extends Controller
{
    // ============================================================
    // INDEX
    // ============================================================
    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('ver-fichas-soporte')) {
            abort(403, 'No tienes permiso para ver fichas de soporte');
        }

        // ✅ SCOPE REUTILIZABLE
        $query = FichaSoporte::query()
            ->with([
                'activo.modelo.marca',
                'activo.modelo.categoria',
                'activo.institucion',
                'tecnico.trabajador',
                'detalles',
            ])
            ->conFiltros($request->all());

        $fichas = $query->orderBy('created_at', 'desc')->paginate(15);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($fichas);
        }

        $estatusReparacion = Estatus::where('descripcion', 'En reparación')->first();

        $activosDisponibles = Activo::with('modelo.marca')
            ->whereDoesntHave('fichasSoporte', fn($q) => $q->where('estado', 'en_proceso'))
            ->when($estatusReparacion, fn($q) => $q->where('id_estatus', '!=', $estatusReparacion->id))
            ->orderBy('serial')
            ->get();

        // ✅ SOLO técnicos e ingenieros (se excluye admin/super_admin)
        $tecnicos = Usuario::whereHas('rol', fn($q) =>
                $q->whereIn('nombre', ['ingeniero', 'tecnico']))
            ->with('trabajador')
            ->orderBy('usuario')
            ->get();

        $totalFichas       = FichaSoporte::count();
        $enProceso         = FichaSoporte::where('estado', 'en_proceso')->count();
        $finalizados       = FichaSoporte::where('estado', 'finalizado')->count();
        $equiposReparacion = Activo::whereHas('estatus', fn($q) =>
            $q->where('descripcion', 'En reparación'))->count();

        $correosNoLeidos     = CorreoRecibido::deTipoSoporte()->where('leido', false)->count();
        $correosNoProcesados = CorreoRecibido::deTipoSoporte()->where('procesado', false)->count();

        return view('admin.soporte.index', compact(
            'fichas',
            'activosDisponibles',
            'tecnicos',
            'totalFichas',
            'enProceso',
            'finalizados',
            'equiposReparacion',
            'correosNoLeidos',
            'correosNoProcesados'
        ));
    }

    // ============================================================
    // BUSCAR TÉCNICOS (endpoint para el buscador del modal)
    // GET /admin/api/tecnicos?search=...
    // Solo devuelve usuarios con rol 'tecnico' o 'ingeniero'
    // ============================================================
    public function tecnicos(Request $request)
    {
        if (!auth()->check()) {
            return response()->json([], 401);
        }

        $search = trim((string) $request->input('search', ''));

        $query = Usuario::query()
            ->whereHas('rol', function ($q) {
                $q->whereIn('nombre', ['ingeniero', 'tecnico']);
            })
            ->where('status', 'activo')
            ->with(['trabajador', 'rol']);

        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('usuario', 'ILIKE', "%{$search}%")
                    ->orWhereHas('trabajador', function ($t) use ($search) {
                        $t->where('nombre',   'ILIKE', "%{$search}%")
                          ->orWhere('apellido', 'ILIKE', "%{$search}%")
                          ->orWhere('cedula',   'ILIKE', "%{$search}%")
                          ->orWhereRaw("(nombre || ' ' || apellido) ILIKE ?", ["%{$search}%"]);
                    });
            });
        }

        $tecnicos = $query->limit(15)->get()->map(function ($u) {
            return [
                'id'               => $u->id,
                'usuario'          => $u->usuario,
                'trabajador'       => $u->trabajador,
                'rol'              => $u->rol ? ['nombre' => $u->rol->nombre] : null,
                'cupos_disponibles'=> 5, // ajusta si tienes lógica real de cupos
            ];
        });

        return response()->json($tecnicos);
    }

    public function getTecnicosAsignados()
    {
        try {
            // 1. Obtener todas las fichas de soporte que están en proceso y tienen un técnico asignado.
            $fichasEnProceso = FichaSoporte::with([
                'activo.modelo.marca',
                'activo.institucion',
                'tecnico.trabajador'
            ])
            ->where('estado', 'en_proceso')
            ->whereNotNull('tecnico_id')
            ->orderBy('fecha_ingreso', 'asc')
            ->get();

            // 2. Agrupar las fichas por el nombre del técnico.
            $tecnicosConEquipos = $fichasEnProceso->groupBy('tecnico_id')->map(function ($fichas, $tecnicoId) {
                $tecnico = $fichas->first()->tecnico;
                if (!$tecnico) {
                    return null;
                }

                $nombreTecnico = $tecnico->trabajador
                    ? trim($tecnico->trabajador->nombre . ' ' . $tecnico->trabajador->apellido)
                    : $tecnico->usuario;

                return [
                    'tecnico' => [
                        'id' => $tecnico->id,
                        'nombre' => $nombreTecnico,
                    ],
                    'equipos' => $fichas->map(function ($ficha) {
                        $activo = $ficha->activo;
                        return [
                            'ficha_id' => $ficha->id,
                            'equipo_serial' => $activo ? $activo->serial : 'Equipo Externo',
                            'equipo_nombre' => $activo && $activo->modelo
                                ? (($activo->modelo->marca->nombre ?? '') . ' ' . $activo->modelo->nombre)
                                : 'Equipo no especificado',
                            'institucion' => $activo && $activo->institucion ? $activo->institucion->nombre : 'N/A',
                            'fecha_ingreso' => $ficha->fecha_ingreso ? $ficha->fecha_ingreso->format('d/m/Y') : 'N/A',
                            'diagnostico' => $ficha->diagnostico,
                        ];
                    })->values(),
                ];
            })->filter()->values();

            return response()->json([
                'success' => true,
                'data' => $tecnicosConEquipos,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al obtener técnicos asignados: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar los técnicos asignados: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================================
    // STORE - Crear ficha manual
    // ✅ Valida límite semanal de 5 reparaciones por técnico
    // ✅ Resuelve y persiste tecnico_nombre
    // ============================================================
    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('crear-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $validated = $request->validate([
                'activo_id' => 'required|exists:activos,id',
                'tecnico_id' => 'nullable|exists:usuarios,id',
                'tecnico_nombre' => 'nullable|string|max:150',
                'usuario_reporta_nombre' => 'required|string|max:150',
                'diagnostico' => 'nullable|string|min:10',
                'observaciones' => 'nullable|string',
                'fecha_requerida_entrega' => 'nullable|date|after_or_equal:today',
            ]);

            // ✅ REGLA DE NEGOCIO: máximo 5 reparaciones semanales por técnico
            if (!empty($validated['tecnico_id'])) {
                $validacion = $this->validarLimiteSemanalTecnico((int) $validated['tecnico_id']);
                if (!$validacion['permitido']) {
                    return response()->json([
                        'success' => false,
                        'message' => $validacion['mensaje'],
                    ], 422);
                }
            }

            // ✅ Si viene técnico pero no nombre, resolverlo automáticamente
            $tecnicoNombre = $validated['tecnico_nombre'] ?? null;
            if (!empty($validated['tecnico_id']) && empty($tecnicoNombre)) {
                $tecnicoNombre = $this->resolverNombreTecnico((int) $validated['tecnico_id']);
            }

            DB::beginTransaction();

            $ficha = FichaSoporte::create([
                'activo_id' => $validated['activo_id'],
                'tecnico_id' => $validated['tecnico_id'] ?? null,
                'tecnico_nombre' => $tecnicoNombre ?? 'No asignado',
                'usuario_reporta_id' => auth()->id(),
                'usuario_reporta_nombre' => $validated['usuario_reporta_nombre'],
                'fecha_ingreso' => now(),
                'fecha_requerida_entrega' => $validated['fecha_requerida_entrega'] ?? null,
                'diagnostico' => $validated['diagnostico'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
                'estado' => 'en_proceso',
                'origen' => 'manual',
            ]);

            // Cambiar estatus del activo
            $estatusReparacion = Estatus::where('descripcion', 'En reparación')->first();
            if ($estatusReparacion) {
                Activo::where('id', $validated['activo_id'])
                    ->update(['id_estatus' => $estatusReparacion->id]);
            }

            DB::commit();

            // ✅ Despachar Job
            EnviarNotificacionFichaSoporte::dispatch($ficha->id, 'creada')
                ->onQueue('notifications');

            Log::info('✅ Job EnviarNotificacionFichaSoporte despachado (creada)', [
                'ficha_id' => $ficha->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Ficha de soporte creada exitosamente. Se enviarán las notificaciones.',
                'data' => $ficha->load(['activo.modelo.marca', 'tecnico.trabajador']),
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear ficha: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ============================================================
    // 🆕 STORE DESDE ACTIVO
    // Crea ficha cuando el usuario cambia el estatus de un activo
    // a "En reparación" (o similar) desde el Inventario.
    //
    // Se dispara desde admin-inventario.js cuando
    // ActivoController@update devuelve `soporte.debe_ofrecer_ficha = true`.
    // ============================================================
    public function storeDesdeActivo(Request $request)
    {
        if (!auth()->user()->hasPermission('crear-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $validated = $request->validate([
                'activo_id'               => 'required|exists:activos,id',
                'diagnostico'             => 'required|string|min:10|max:2000',
                'tecnico_id'              => 'nullable|exists:usuarios,id',
                'fecha_requerida_entrega' => 'nullable|date|after_or_equal:today',
                'forzar'                  => 'nullable|boolean',
            ]);

            // ✅ REGLA DE NEGOCIO: máximo 5 reparaciones semanales por técnico
            if (!empty($validated['tecnico_id'])) {
                $validacion = $this->validarLimiteSemanalTecnico((int) $validated['tecnico_id']);
                if (!$validacion['permitido']) {
                    return response()->json([
                        'success' => false,
                        'message' => $validacion['mensaje'],
                    ], 422);
                }
            }

            // ✅ Resolver nombre del técnico si no viene
            $tecnicoNombre = null;
            if (!empty($validated['tecnico_id'])) {
                $tecnicoNombre = $this->resolverNombreTecnico((int) $validated['tecnico_id']);
            }

            // ✅ Verificar ficha abierta existente (salvo que se fuerce)
            $estadosAbiertos = config('soporte.estados_ficha_abierta', ['en_proceso', 'aceptada', 'rechazada']);
            $fichaExistente = FichaSoporte::where('activo_id', $validated['activo_id'])
                ->whereIn('estado', $estadosAbiertos)
                ->first();

            if ($fichaExistente && !$request->boolean('forzar')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe una ficha abierta para este activo. Usa "forzar" para crear otra.',
                    'ficha_existente' => [
                        'id'     => $fichaExistente->id,
                        'estado' => $fichaExistente->estado,
                        'url'    => route('admin.soporte.show', $fichaExistente->id),
                    ],
                ], 409);
            }

            DB::beginTransaction();

            $activo = Activo::with(['modelo.marca', 'institucion', 'responsable'])
                ->findOrFail($validated['activo_id']);

            $ficha = FichaSoporte::create([
                'activo_id'                 => $activo->id,
                'tecnico_id'                => $validated['tecnico_id'] ?? null,
                'tecnico_nombre'            => $tecnicoNombre ?? 'No asignado',
                'usuario_reporta_id'        => auth()->id(),
                'usuario_reporta_nombre'    => auth()->user()->usuario
                                                ?? auth()->user()->name
                                                ?? 'Sistema',
                'fecha_ingreso'             => now(),
                'fecha_requerida_entrega'   => $validated['fecha_requerida_entrega'] ?? null,
                'diagnostico'               => $validated['diagnostico'],
                'estado'                    => 'en_proceso',
                'origen'                    => 'estatus_activo', // 🆕 distingue este flujo
            ]);

            DB::commit();

            // ✅ Despachar Job (igual que store manual)
            EnviarNotificacionFichaSoporte::dispatch($ficha->id, 'creada')
                ->onQueue('notifications');

            Log::info('✅ Job EnviarNotificacionFichaSoporte despachado (desde cambio de estatus)', [
                'ficha_id'  => $ficha->id,
                'activo_id' => $activo->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Ficha de soporte creada exitosamente.',
                'ficha'   => [
                    'id'     => $ficha->id,
                    'codigo' => 'FS-' . str_pad($ficha->id, 4, '0', STR_PAD_LEFT),
                    'url'    => route('admin.soporte.show', $ficha->id),
                ],
                'data'    => $ficha->load(['activo.modelo.marca', 'tecnico.trabajador']),
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear ficha desde activo: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================================
    // STORE EQUIPO EXTERNO
    // ✅ Valida límite semanal de 5 reparaciones por técnico
    // ✅ Resuelve y persiste tecnico_nombre
    // ============================================================
    public function storeEquipoExterno(Request $request)
    {
        if (!auth()->user()->hasPermission('crear-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $validated = $request->validate([
                // Datos del activo
                'serial' => 'required|string|max:100|unique:activos,serial',
                'marca' => 'required|string|max:100',
                'modelo_nombre' => 'required|string|max:100',
                'categoria_id' => 'required|exists:categorias,id',
                'institucion_id' => 'required|exists:instituciones,id',
                'responsable_id' => 'required|exists:responsables,id',
                'ubicacion' => 'nullable|string|max:100',
                'fecha_adquisicion' => 'nullable|date',
                'observaciones' => 'nullable|string',

                // Datos de la ficha
                'tecnico_id' => 'nullable|exists:usuarios,id',
                'tecnico_nombre' => 'nullable|string|max:150',
                'usuario_reporta_nombre' => 'required|string|max:150',
                'diagnostico' => 'nullable|string|min:10',
                'observaciones_ficha' => 'nullable|string',
            ]);

            // ✅ REGLA DE NEGOCIO: máximo 5 reparaciones semanales por técnico
            if (!empty($validated['tecnico_id'])) {
                $validacion = $this->validarLimiteSemanalTecnico((int) $validated['tecnico_id']);
                if (!$validacion['permitido']) {
                    return response()->json([
                        'success' => false,
                        'message' => $validacion['mensaje'],
                    ], 422);
                }
            }

            // ✅ Resolver nombre del técnico si no viene
            $tecnicoNombre = $validated['tecnico_nombre'] ?? null;
            if (!empty($validated['tecnico_id']) && empty($tecnicoNombre)) {
                $tecnicoNombre = $this->resolverNombreTecnico((int) $validated['tecnico_id']);
            }

            DB::beginTransaction();

            // 1. Crear marca si no existe
            $marca = Marca::firstOrCreate(
                ['nombre' => $validated['marca']],
                ['activo' => true]
            );

            // 2. Crear modelo si no existe
            $modelo = Modelo::firstOrCreate(
                [
                    'marca_id' => $marca->id,
                    'nombre' => $validated['modelo_nombre'],
                ],
                [
                    'categoria_id' => $validated['categoria_id'],
                    'activo' => true,
                ]
            );

            // 3. Crear activo con estatus "En reparación"
            $estatusReparacion = Estatus::where('descripcion', 'En reparación')->first();

            $activo = Activo::create([
                'serial' => $validated['serial'],
                'modelo_id' => $modelo->id,
                'id_estatus' => $estatusReparacion?->id,
                'institucion_id' => $validated['institucion_id'],
                'responsable_id' => $validated['responsable_id'],
                'ubicacion' => $validated['ubicacion'] ?? 'Taller de reparación',
                'fecha_adquisicion' => $validated['fecha_adquisicion'] ?? null,
                'observaciones' => $validated['observaciones'] ?? null,
            ]);

            // 4. Crear ficha de soporte
            $ficha = FichaSoporte::create([
                'activo_id' => $activo->id,
                'tecnico_id' => $validated['tecnico_id'] ?? null,
                'tecnico_nombre' => $tecnicoNombre ?? 'No asignado',
                'usuario_reporta_id' => auth()->id(),
                'usuario_reporta_nombre' => $validated['usuario_reporta_nombre'],
                'fecha_ingreso' => now(),
                'diagnostico' => $validated['diagnostico'] ?? null,
                'observaciones' => $validated['observaciones_ficha'] ?? null,
                'estado' => 'en_proceso',
                'origen' => 'manual',
            ]);

            DB::commit();

            // Despachar job de notificación
            EnviarNotificacionFichaSoporte::dispatch($ficha->id, 'creada')
                ->onQueue('notifications');

            Log::info('✅ Job EnviarNotificacionFichaSoporte despachado (equipo externo)', [
                'ficha_id' => $ficha->id,
                'activo_id' => $activo->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Equipo externo registrado y ficha creada exitosamente. Se enviarán las notificaciones.',
                'data' => [
                    'activo_id' => $activo->id,
                    'ficha_id' => $ficha->id,
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al crear equipo externo: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'request' => $request->all(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================================
    // SHOW
    // ============================================================
    public function show($id)
    {
        if (!auth()->user()->hasPermission('ver-fichas-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $ficha = FichaSoporte::with([
                'activo.modelo.marca', 'activo.institucion', 'activo.responsable',
                'tecnico.trabajador', 'detalles.componente', 'correo'
            ])->findOrFail($id);

            return response()->json(['success' => true, 'data' => $ficha]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Ficha no encontrada'], 404);
        }
    }

    // ============================================================
    // UPDATE
    // ============================================================
    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('editar-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $ficha = FichaSoporte::findOrFail($id);

            if ($ficha->estado === 'finalizado') {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede editar una ficha finalizada'
                ], 422);
            }

            $validated = $request->validate([
                'diagnostico' => 'nullable|string',
                'observaciones' => 'nullable|string',
            ]);

            $ficha->update($validated);

            return response()->json(['success' => true, 'message' => 'Ficha actualizada correctamente']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ============================================================
    // ACEPTAR
    // ============================================================
    public function aceptar(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('editar-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $ficha = FichaSoporte::with([
                'activo.institucion', 'activo.responsable', 'activo.modelo.marca'
            ])->findOrFail($id);

            if ($ficha->estado === 'finalizado') {
                return response()->json(['success' => false, 'message' => 'No se puede aceptar una ficha finalizada'], 422);
            }

            if ($ficha->estado === 'aceptada') {
                return response()->json(['success' => false, 'message' => 'La ficha ya está aceptada'], 422);
            }

            $validated = $request->validate([
                'observaciones_aceptacion' => 'nullable|string',
                'fecha_requerida_entrega' => 'nullable|date',
            ]);

            $ficha->update([
                'estado' => 'aceptada',
                'fecha_aceptacion' => now(),
                'observaciones' => $validated['observaciones_aceptacion'] ?? $ficha->observaciones,
                'fecha_requerida_entrega' => $validated['fecha_requerida_entrega'] ?? $ficha->fecha_requerida_entrega,
            ]);

            EnviarNotificacionFichaSoporte::dispatch($ficha->id, 'aceptada')
                ->onQueue('notifications');

            Log::info('✅ Job EnviarNotificacionFichaSoporte despachado (aceptada)', [
                'ficha_id' => $ficha->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Ficha aceptada exitosamente. Se enviarán las notificaciones.',
                'data' => $ficha
            ]);

        } catch (\Throwable $e) {
            Log::error('Error al aceptar ficha: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    // ============================================================
    // RECHAZAR
    // ============================================================
    public function rechazar(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('editar-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $ficha = FichaSoporte::with([
                'activo.institucion', 'activo.responsable', 'activo.modelo.marca'
            ])->findOrFail($id);

            if ($ficha->estado === 'finalizado') {
                return response()->json(['success' => false, 'message' => 'No se puede rechazar una ficha finalizada'], 422);
            }

            if ($ficha->estado === 'rechazada') {
                return response()->json(['success' => false, 'message' => 'La ficha ya está rechazada'], 422);
            }

            $validated = $request->validate([
                'motivo_rechazo' => 'required|string|min:10',
            ]);

            DB::beginTransaction();

            $ficha->update([
                'estado' => 'rechazada',
                'fecha_rechazo' => now(),
                'motivo_rechazo' => $validated['motivo_rechazo'],
            ]);

            // Liberar activo
            $activo = Activo::find($ficha->activo_id);
            if ($activo) {
                $estatusDisponible = Estatus::where('descripcion', 'Disponible')->first();
                if ($estatusDisponible) {
                    $activo->update(['id_estatus' => $estatusDisponible->id]);
                }
            }

            DB::commit();

            EnviarNotificacionFichaSoporte::dispatch($ficha->id, 'rechazada')
                ->onQueue('notifications');

            Log::info('✅ Job EnviarNotificacionFichaSoporte despachado (rechazada)', [
                'ficha_id' => $ficha->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Ficha rechazada exitosamente',
                'data' => $ficha
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al rechazar ficha: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

       // ============================================================
    // CLOSE - Finalizar ficha
    // ============================================================
    public function close(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('cerrar-ficha-soporte')) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permiso para cerrar fichas de soporte',
            ], 403);
        }

        try {
            $ficha = FichaSoporte::findOrFail($id);

            if ($ficha->estado === 'finalizado') {
                return response()->json([
                    'success' => false,
                    'message' => 'La ficha ya está finalizada',
                ], 422);
            }

            $validated = $request->validate([
                'trabajo_realizado' => 'nullable|string',
                'observaciones_finales' => 'nullable|string',
                'detalles' => 'nullable|array',
            ]);

            DB::beginTransaction();

            // 1. Actualizar detalles de componentes
            if (isset($validated['detalles']) && is_array($validated['detalles'])) {
                foreach ($validated['detalles'] as $detalleId => $det) {
                    if (isset($det['estado_salida'])) {
                        FichaSoporteDetalle::where('id', $detalleId)->update([
                            'estado_salida' => $det['estado_salida'],
                            'observaciones' => $det['observaciones'] ?? null,
                        ]);
                    }
                }
            }

            // 2. Cerrar la ficha con fecha_salida explícita
            $fechaSalida = now();

            $ficha->update([
                'trabajo_realizado' => $validated['trabajo_realizado'] ?? $ficha->trabajo_realizado,
                'observaciones' => $validated['observaciones_finales'] ?? $ficha->observaciones,
                'fecha_salida' => $fechaSalida,
                'estado' => 'finalizado',
            ]);

            // 3. Liberar el activo
            $activo = Activo::find($ficha->activo_id);
            if ($activo) {
                $estatusDisponible = Estatus::where('descripcion', 'Disponible')->first();
                if ($estatusDisponible) {
                    $activo->update(['id_estatus' => $estatusDisponible->id]);
                }
            }

            DB::commit();

            // 4. Refrescar y verificar
            $ficha->refresh();

            Log::info('✅ [close] Ficha cerrada', [
                'ficha_id' => $ficha->id,
                'fecha_salida' => $ficha->fecha_salida,
                'estado' => $ficha->estado,
            ]);

            // =========================================================
            // 🆕 GENERAR Y ENVIAR INFORME TÉCNICO POR CORREO (SÍNCRONO)
            // =========================================================
            try {
                // Aquí forzamos el envío inmediato, no como un Job.
                $this->generarYEnviarInformeTecnico($ficha);
            } catch (\Throwable $e) {
                Log::error('❌ Error al generar/enviar informe técnico (síncrono): ' . $e->getMessage(), [
                    'ficha_id' => $ficha->id
                ]);
                // Opcional: Podrías retornar un mensaje de advertencia, pero la ficha ya se cerró.
            }
            // =========================================================

            // 5. Despachar job (este Job es solo para la campanita/notificación web, no para el acta)
            EnviarNotificacionFichaSoporte::dispatch($ficha->id, 'finalizada')
                ->onQueue('notifications');

            return response()->json([
                'success' => true,
                'message' => 'Ficha finalizada exitosamente y acta enviada',
                'fecha_salida' => $ficha->fecha_salida?->format('d/m/Y H:i'),
                'data' => [
                    'id' => $ficha->id,
                    'estado' => $ficha->estado,
                    'fecha_salida' => $ficha->fecha_salida?->toDateTimeString(),
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('❌ [close] Error al cerrar ficha: ' . $e->getMessage(), [
                'ficha_id' => $id,
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================================
    // DESTROY
    // ============================================================
    public function destroy($id)
    {
        if (!auth()->user()->hasPermission('eliminar-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $ficha = FichaSoporte::findOrFail($id);
            $estabaEnProceso = in_array($ficha->estado, ['en_proceso', 'aceptada']);

            // ✅ Despachar Job ANTES de eliminar (para que pueda leer la ficha)
            if ($estabaEnProceso) {
                EnviarNotificacionFichaSoporte::dispatch($ficha->id, 'eliminada')
                    ->onQueue('notifications');

                Log::info('✅ Job EnviarNotificacionFichaSoporte despachado (eliminada)', [
                    'ficha_id' => $ficha->id,
                ]);
            }

            if ($estabaEnProceso) {
                $activo = Activo::find($ficha->activo_id);
                if ($activo) {
                    $estatusDisponible = Estatus::where('descripcion', 'Disponible')->first();
                    if ($estatusDisponible) {
                        $activo->update(['id_estatus' => $estatusDisponible->id]);
                    }
                }
            }

            $ficha->detalles()->delete();
            $ficha->delete();

            return response()->json(['success' => true, 'message' => 'Ficha eliminada correctamente']);

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    // ============================================================
    // GET COMPONENTES DETALLE
    // ============================================================
    public function getComponentesDetalle($id)
    {
        try {
            $ficha = FichaSoporte::with('detalles.componente')->findOrFail($id);

            if ($ficha->detalles->isEmpty()) {
                // Crear detalles por defecto si no existen
                $componentes = Componente::where('activo_id', $ficha->activo_id)->get();

                if ($componentes->isNotEmpty()) {
                    foreach ($componentes as $comp) {
                        FichaSoporteDetalle::create([
                            'ficha_soporte_id' => $ficha->id,
                            'componente_id' => $comp->id,
                            'componente_nombre' => $comp->tipo . ' - ' . ($comp->marca ?? 'N/A'),
                            'estado_ingreso' => $comp->estado === 'instalado' ? 'funcionando' : 'dañado',
                        ]);
                    }
                }

                $ficha->load('detalles.componente');
            }

            return response()->json(['success' => true, 'data' => $ficha->detalles]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function correosIndex(Request $request)
    {
        if (!auth()->user()->hasPermission('ver-fichas-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        $query = CorreoRecibido::deTipoSoporte()
            ->with(['fichaSoporte', 'usuario'])
            ->orderBy('received_at', 'desc');

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('from_email', 'ILIKE', "%{$buscar}%")
                  ->orWhere('from_name', 'ILIKE', "%{$buscar}%")
                  ->orWhere('subject', 'ILIKE', "%{$buscar}%")
                  ->orWhere('body_text', 'ILIKE', "%{$buscar}%");
            });
        }

        if ($request->filled('filtro')) {
            if ($request->filtro === 'no_leidos') $query->where('leido', false);
            elseif ($request->filtro === 'no_procesados') $query->where('procesado', false);
            elseif ($request->filtro === 'procesados') $query->where('procesado', true);
        }

        $perPage = (int) $request->input('per_page', 10);
        $correos = $query->paginate($perPage)->appends($request->query());

        return response()->json([
            'success'          => true,
            'data'             => $correos->items(),
            'total'            => $correos->total(),
            'current_page'     => $correos->currentPage(),
            'last_page'        => $correos->lastPage(),
            'per_page'         => $correos->perPage(),
            'from'             => $correos->firstItem(),
            'to'               => $correos->lastItem(),
            'no_leidos'        => CorreoRecibido::deTipoSoporte()->where('leido', false)->count(),
            'no_procesados'    => CorreoRecibido::deTipoSoporte()->where('procesado', false)->count(),
        ]);
    }

    public function correoShow($id)
    {
        if (!auth()->user()->hasPermission('ver-fichas-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $correo = CorreoRecibido::deTipoSoporte()
                ->with(['fichaSoporte', 'usuario'])->findOrFail($id);

            if (!$correo->leido) {
                $correo->update(['leido' => true]);
            }

            return response()->json(['success' => true, 'data' => $correo]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => 'Correo no encontrado'], 404);
        }
    }

    public function correosRevisar(CorreoImapService $imapService)
    {
        if (!auth()->user()->hasPermission('ver-fichas-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $count = $imapService->leerCorreosNuevos();
            return response()->json([
                'success' => true,
                'message' => "✅ {$count} correo(s) nuevo(s) procesado(s)",
                'count' => $count,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al revisar correos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al revisar correos: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function correosContador()
    {
        if (!auth()->user()->hasPermission('ver-fichas-soporte')) {
            return response()->json(['success' => false, 'no_leidos' => 0, 'no_procesados' => 0], 403);
        }

        return response()->json([
            'success' => true,
            'no_leidos' => CorreoRecibido::deTipoSoporte()->where('leido', false)->count(),
            'no_procesados' => CorreoRecibido::deTipoSoporte()->where('procesado', false)->count(),
        ]);
    }

    // ============================================================
    // CONVERTIR CORREO EN FICHA (Wizard)
    // ✅ Valida límite semanal de 5 reparaciones por técnico
    // ✅ Resuelve y persiste tecnico_nombre
    // ============================================================
    public function correoConvertir(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('crear-ficha-soporte')) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        try {
            $correo = CorreoRecibido::deTipoSoporte()->findOrFail($id);

            if ($correo->procesado) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este correo ya fue convertido en ficha de soporte',
                ], 422);
            }

            if ($correo->ficha_soporte_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este correo ya tiene una ficha asociada',
                    'ficha_id' => $correo->ficha_soporte_id,
                ], 422);
            }

            $hoy = now()->startOfDay()->format('Y-m-d');

            $validated = $request->validate([
                'tipo_equipo' => 'required|in:existente,nuevo',
                'activo_id' => 'required_if:tipo_equipo,existente|nullable|exists:activos,id',

                'nuevo_equipo' => 'required_if:tipo_equipo,nuevo|nullable|array',
                'nuevo_equipo.serial' => 'required_if:tipo_equipo,nuevo|nullable|string|max:100|unique:activos,serial',
                'nuevo_equipo.marca' => 'required_if:tipo_equipo,nuevo|nullable|string|max:100',
                'nuevo_equipo.modelo_nombre' => 'required_if:tipo_equipo,nuevo|nullable|string|max:100',
                'nuevo_equipo.categoria_id' => 'required_if:tipo_equipo,nuevo|nullable|exists:categorias,id',
                'nuevo_equipo.institucion_id' => 'required_if:tipo_equipo,nuevo|nullable|exists:instituciones,id',
                'nuevo_equipo.departamento_id' => 'nullable|exists:departamentos,id',
                'nuevo_equipo.responsable_id' => 'required_if:tipo_equipo,nuevo|nullable|exists:responsables,id',
                'nuevo_equipo.ubicacion' => 'nullable|string|max:100',
                'nuevo_equipo.fecha_adquisicion' => 'nullable|date',

                'tecnico_id' => 'nullable|exists:usuarios,id',
                'tecnico_nombre' => 'nullable|string|max:150',
                'usuario_reporta_nombre' => 'required|string|max:150',
                'diagnostico' => 'required|string|min:10',
                'observaciones' => 'nullable|string',
                'fecha_requerida_entrega' => 'required|date|after_or_equal:' . $hoy,

                // ✅ NUEVO: estado inicial
                'estado_inicial' => 'nullable|in:en_proceso,aceptada,rechazada',
            ]);

            // ✅ REGLA DE NEGOCIO: máximo 5 reparaciones semanales por técnico
            if (!empty($validated['tecnico_id'])) {
                $validacion = $this->validarLimiteSemanalTecnico((int) $validated['tecnico_id']);
                if (!$validacion['permitido']) {
                    return response()->json([
                        'success' => false,
                        'message' => $validacion['mensaje'],
                    ], 422);
                }
            }

            // ✅ Resolver nombre del técnico si no viene
            $tecnicoNombre = $validated['tecnico_nombre'] ?? null;
            if (!empty($validated['tecnico_id']) && empty($tecnicoNombre)) {
                $tecnicoNombre = $this->resolverNombreTecnico((int) $validated['tecnico_id']);
            }

            $estadoInicial = $validated['estado_inicial'] ?? 'en_proceso';

            DB::beginTransaction();

            $activoId = null;

            if ($validated['tipo_equipo'] === 'nuevo' && !empty($validated['nuevo_equipo'])) {
                $nuevo = $validated['nuevo_equipo'];

                $marca = Marca::firstOrCreate(['nombre' => $nuevo['marca']], ['activo' => true]);
                $modelo = Modelo::firstOrCreate(
                    ['marca_id' => $marca->id, 'nombre' => $nuevo['modelo_nombre']],
                    ['categoria_id' => $nuevo['categoria_id'], 'activo' => true]
                );

                $estatusReparacion = Estatus::where('descripcion', 'En reparación')->first();

                $activo = Activo::create([
                    'serial' => $nuevo['serial'],
                    'modelo_id' => $modelo->id,
                    'id_estatus' => $estatusReparacion?->id,
                    'institucion_id' => $nuevo['institucion_id'],
                    'departamento_id' => $nuevo['departamento_id'] ?? null,
                    'responsable_id' => $nuevo['responsable_id'],
                    'ubicacion' => $nuevo['ubicacion'] ?? 'Taller de reparación',
                    'fecha_adquisicion' => $nuevo['fecha_adquisicion'] ?? null,
                ]);

                $activoId = $activo->id;
            } else {
                $activoId = $validated['activo_id'];
                $activo = Activo::find($activoId);
                $estatusReparacion = Estatus::where('descripcion', 'En reparación')->first();
                if ($activo && $estatusReparacion) {
                    $activo->update(['id_estatus' => $estatusReparacion->id]);
                }
            }

            $ficha = FichaSoporte::create([
                'activo_id' => $activoId,
                'correo_id' => $correo->id,
                'tecnico_id' => $validated['tecnico_id'] ?? null,
                'tecnico_nombre' => $tecnicoNombre ?? 'No asignado',
                'usuario_reporta_id' => auth()->id(),
                'usuario_reporta_nombre' => $validated['usuario_reporta_nombre'],
                'fecha_ingreso' => now(),
                'fecha_requerida_entrega' => $validated['fecha_requerida_entrega'],
                'diagnostico' => $validated['diagnostico'],
                'observaciones' => $validated['observaciones'] ?? null,
                'estado' => $estadoInicial,
                'fecha_aceptacion' => $estadoInicial === 'aceptada' ? now() : null,
                'origen' => 'correo',
            ]);

            $correo->update([
                'procesado' => true,
                'leido' => true,
                'ficha_soporte_id' => $ficha->id,
                'usuario_id' => auth()->id(),
            ]);

            DB::commit();

            // ✅ Determinar el evento correcto según el estado inicial
            $eventoNotificacion = match($estadoInicial) {
                'aceptada' => 'aceptada',
                'rechazada' => 'rechazada',
                default => 'creada',
            };

            EnviarNotificacionFichaSoporte::dispatch($ficha->id, $eventoNotificacion, $correo->id)
                ->onQueue('notifications');

            Log::info('✅ Job EnviarNotificacionFichaSoporte despachado (desde correo)', [
                'ficha_id' => $ficha->id,
                'correo_id' => $correo->id,
                'evento' => $eventoNotificacion,
                'estado_inicial' => $estadoInicial,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Ficha de soporte creada exitosamente desde el correo',
                'ficha_id' => $ficha->id,
                'data' => $ficha->load(['activo', 'tecnico', 'correo']),
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Error de validación',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al convertir correo: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================================
    // HELPER: Resolver nombre del técnico
    // ============================================================
    private function resolverNombreTecnico(int $tecnicoId): string
    {
        $tecnico = Usuario::with('trabajador')->find($tecnicoId);

        if (!$tecnico) {
            return 'No asignado';
        }

        if ($tecnico->trabajador) {
            return trim($tecnico->trabajador->nombre . ' ' . $tecnico->trabajador->apellido);
        }

        return $tecnico->usuario;
    }

    // ============================================================
    // HELPER: Validar límite semanal de reparaciones por técnico
    // Regla: máximo 5 fichas activas por semana (lunes a domingo)
    // ============================================================
    private function validarLimiteSemanalTecnico(int $tecnicoId): array
    {
        $inicioSemana = now()->startOfWeek();  // Lunes
        $finSemana    = now()->endOfWeek();    // Domingo

        // Contar fichas activas asignadas al técnico en la semana actual
        $fichasActivasSemana = FichaSoporte::where('tecnico_id', $tecnicoId)
            ->whereIn('estado', ['en_proceso', 'aceptada'])
            ->whereBetween('fecha_ingreso', [$inicioSemana, $finSemana])
            ->count();

        $limiteSemanal = 5;

        if ($fichasActivasSemana >= $limiteSemanal) {
            $tecnico = Usuario::with('trabajador')->find($tecnicoId);
            $nombreTecnico = $tecnico
                ? ($tecnico->trabajador
                    ? trim($tecnico->trabajador->nombre . ' ' . $tecnico->trabajador->apellido)
                    : $tecnico->usuario)
                : 'El técnico seleccionado';

            return [
                'permitido' => false,
                'mensaje' => "⚠️ El técnico {$nombreTecnico} ya tiene "
                    . "{$fichasActivasSemana} reparaciones activas esta semana "
                    . "(límite: {$limiteSemanal}).\n\n"
                    . "Por favor, selecciona otro técnico o espera a que finalice alguna reparación.",
                'fichas_activas' => $fichasActivasSemana,
                'limite' => $limiteSemanal,
            ];
        }

        return [
            'permitido' => true,
            'fichas_activas' => $fichasActivasSemana,
            'disponibles' => $limiteSemanal - $fichasActivasSemana,
        ];
    }

    protected function generarYEnviarInformeTecnico(FichaSoporte $ficha): void
    {
        $ficha->load([
            'activo.modelo.marca',
            'activo.modelo.categoria',
            'activo.institucion',
            'activo.departamento',
            'activo.responsable',
            'tecnico.trabajador',
            'detalles.componente',
        ]);

        $dataInforme = $this->prepararDatosInformeTecnico($ficha);

        $pdf = Pdf::loadView('admin.actas.entrega-pdf', [
            'data' => $dataInforme,
            'ficha' => $ficha,
        ]);
        $pdf->setPaper('letter', 'portrait');

        $this->enviarInformeTecnicoPorCorreo($ficha, $pdf, $dataInforme);
    }

    protected function prepararDatosInformeTecnico(FichaSoporte $ficha): array
    {
        $activo = $ficha->activo;
        $items = [];

        if ($activo) {
            $items[] = [
                'nombre'   => $activo->modelo?->categoria?->nombre ?? 'CPU',
                'marca'    => $activo->modelo?->marca?->nombre ?? 'N/A',
                'modelo'   => $activo->modelo?->nombre ?? 'N/A',
                'serial'   => $activo->serial ?? 'N/A',
                'cantidad' => 1,
            ];
        }

        $tecnico = $ficha->tecnico;
        $nombreTecnico = $tecnico?->trabajador
            ? trim($tecnico->trabajador->nombre . ' ' . $tecnico->trabajador->apellido)
            : ($tecnico?->usuario ?? $ficha->tecnico_nombre ?? 'No asignado');

        $responsable = $activo?->responsable;

        return [
            'fecha'                     => $ficha->fecha_salida?->format('d/m/Y') ?? now()->format('d/m/Y'),
            'institucion'               => $activo?->institucion?->nombre ?? 'No especificada',
            'departamento'              => $activo?->departamento?->nombre ?? '',
            'cantidad'                  => 1,
            'items'                     => $items,
            'trabajo_realizado'         => $ficha->trabajo_realizado ?? 'Mantenimiento realizado.',
            'responsable_entrega'       => strtoupper($nombreTecnico),
            'responsable_entrega_cargo' => 'TÉCNICO DE INFORMÁTICA',
            'responsable_recibe'        => strtoupper($responsable?->nombre ?? 'No especificado'),
            'responsable_recibe_cargo'  => strtoupper($responsable?->cargo ?? ''),
        ];
    }

    protected function enviarInformeTecnicoPorCorreo(FichaSoporte $ficha, $pdf, array $dataInforme = []): void
    {
        $activo = $ficha->activo;
        $responsable = $activo?->responsable;

        if (!$responsable || !$responsable->email) {
            Log::warning("No se pudo enviar informe técnico: sin email", ['ficha_id' => $ficha->id]);
            return;
        }

        $mensaje = "Le informamos que la ficha de soporte #{$ficha->id} ha sido FINALIZADA.\n\n";
        $mensaje .= "Adjunto encontrará el Informe Técnico y Acta de Entrega correspondiente.\n\n";
        $mensaje .= "Equipo: " . ($activo->serial ?? 'N/A') . "\n";
        $mensaje .= "Fecha de salida: " . ($ficha->fecha_salida?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i')) . "\n\n";
        $mensaje .= "Gracias.";

        try {
            Mail::to($responsable->email)->send(
                new InformeTecnicoMail($ficha, $pdf, $mensaje, $dataInforme)
            );
            Log::info("✅ Informe técnico enviado", [
                'ficha_id' => $ficha->id,
                'email'    => $responsable->email,
            ]);
        } catch (\Throwable $e) {
            Log::error("❌ Error al enviar informe técnico: " . $e->getMessage(), ['ficha_id' => $ficha->id]);
            throw $e;
        }
    }
}
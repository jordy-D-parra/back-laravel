<?php

namespace App\Http\Middleware;

use App\Services\AuditoriaService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AuditoriaMiddleware
{
    /**
     * Tablas que YA son auditadas por un trigger de PostgreSQL.
     * Si la ruta apunta a una de estas, el middleware NO inserta en auditoria
     * (el trigger se encarga). Evita doble registro.
     */
    protected array $tablasConTrigger = [
        'activos',
        'componentes',
        'correos_recibidos',
        'detalle_solicitudes',
        'fichas_soporte',
        'fichas_soporte_detalle',
        'notificaciones',
        'permiso_rol',
        'permisos',
        'prestamo_detalles',
        'prestamo_extensiones',
        'prestamos',
        'responsables',
        'roles',
        'solicitudes',
        'trabajadores',
        'usuarios',
    ];

    protected AuditoriaService $auditoriaService;

    public function __construct(AuditoriaService $auditoriaService)
    {
        $this->auditoriaService = $auditoriaService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        // ============================================================
        // 1. SIEMPRE setear variables de sesión para los triggers
        //    (esto debe ocurrir ANTES de $next($request))
        // ============================================================
        $this->setearVariablesDeSesion($request);

        // ============================================================
        // 2. Solo auditar manualmente acciones que modifican datos
        // ============================================================
        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return $next($request);
        }

        // No auditar login/logout aquí (ya se hace en LoginController con AuditoriaService)
        if ($request->routeIs('login') || $request->routeIs('logout')) {
            return $next($request);
        }

        // ============================================================
        // 3. Determinar si la tabla ya tiene trigger
        //    Si la tiene → no insertamos nada, el trigger se encarga
        // ============================================================
        $tabla = $this->determinarTabla($request);

        if ($tabla && in_array($tabla, $this->tablasConTrigger, true)) {
            // La auditoría la hará el trigger de PostgreSQL.
            return $next($request);
        }

        // ============================================================
        // 4. Tablas SIN trigger → auditar manualmente (lógica vieja)
        // ============================================================
        return $this->auditarManualmente($request, $next);
    }

    /**
     * Setea variables de sesión en PostgreSQL para que los triggers
     * sepan quién está operando y desde dónde.
     */
   protected function setearVariablesDeSesion(Request $request): void
{
    if (!Auth::check()) {
        return;
    }

    try {
        $user = Auth::user();

        $nombre = $user->usuario ?? ('Usuario #' . $user->id);
        if ($user->trabajador) {
            $nombre = trim($user->trabajador->nombre . ' ' . $user->trabajador->apellido);
        }

        DB::select("SELECT set_config('app.usuario_id', ?, false)",     [(string) $user->id]);
        DB::select("SELECT set_config('app.usuario_nombre', ?, false)", [(string) $nombre]);
        DB::select("SELECT set_config('app.ip_address', ?, false)",     [(string) ($request->ip() ?? '')]);
        DB::select("SELECT set_config('app.user_agent', ?, false)",     [(string) substr($request->userAgent() ?? '', 0, 500)]);
    } catch (\Throwable $e) {
        Log::warning('Auditoría: no se pudieron setear variables de sesión - ' . $e->getMessage());
    }
}

    /**
     * Lógica de auditoría manual SOLO para tablas que NO tienen trigger.
     */
    protected function auditarManualmente(Request $request, Closure $next): Response
    {
        $modulo = $this->determinarModulo($request);
        if (!$modulo) {
            Log::warning('Auditoría: No se pudo determinar el módulo para la ruta ' . $request->path());
            return $next($request);
        }

        $registroId = $this->obtenerIdDeRuta($request);

        $datosOriginales = null;
        if (in_array($request->method(), ['PUT', 'PATCH']) && $registroId) {
            $tabla = $this->determinarTabla($request);
            if ($tabla) {
                try {
                    $row = DB::table($tabla)->where('id', $registroId)->first();
                    if ($row) {
                        $datosOriginales = (array) $row;
                        unset($datosOriginales['password'], $datosOriginales['remember_token']);
                    }
                } catch (\Exception $e) {
                    Log::error('Auditoría: Error al obtener datos originales - ' . $e->getMessage());
                }
            }
        }

        $response = $next($request);

        $this->registrarAccion($request, $response, $modulo, $registroId, $datosOriginales);

        return $response;
    }

    protected function determinarModulo(Request $request): ?string
    {
        $path = $request->path();

        $map = [
            'admin/usuarios' => 'usuarios',
            'admin/trabajadores' => 'trabajadores',
            'admin/roles' => 'roles',
            'admin/instituciones' => 'instituciones',
            'admin/departamentos' => 'departamentos',
            'admin/responsables' => 'responsables',
            'admin/equipos/marcas' => 'marcas',
            'admin/equipos/categorias' => 'categorias_equipos',
            'admin/equipos/modelos' => 'modelos',
            'admin/equipos' => 'equipos',
            'admin/activos' => 'activos',
            'admin/componentes' => 'componentes',
            'admin/prestamos' => 'prestamos',
            'admin/solicitudes' => 'solicitudes',
            'admin/soporte' => 'soporte_tecnico',
            'admin/entidades' => 'entidades',
            'admin/actas' => 'actas',
            'admin/notificaciones' => 'notificaciones',
            'admin/calendario' => 'calendario',
        ];

        foreach ($map as $routePattern => $modulo) {
            if (str_starts_with($path, $routePattern)) {
                return $modulo;
            }
        }

        return null;
    }

    protected function determinarTabla(Request $request): ?string
    {
        $path = $request->path();

        $map = [
            'admin/usuarios' => 'usuarios',
            'admin/trabajadores' => 'trabajadores',
            'admin/roles' => 'roles',
            'admin/instituciones' => 'instituciones',
            'admin/departamentos' => 'departamentos',
            'admin/responsables' => 'responsables',
            'admin/equipos/marcas' => 'marcas',
            'admin/equipos/categorias' => 'categorias',
            'admin/equipos/modelos' => 'modelos',
            'admin/activos' => 'activos',
            'admin/componentes' => 'componentes',
            'admin/prestamos' => 'prestamos',
            'admin/solicitudes' => 'solicitudes',
            'admin/soporte' => 'fichas_soporte',
            'admin/notificaciones' => 'notificaciones',
            // Las rutas que NO tienen trigger (el middleware las auditará):
            'admin/actas' => 'actas',
            'admin/entidades' => 'entidades',
            'admin/calendario' => 'calendario',
        ];

        foreach ($map as $routePattern => $tabla) {
            if (str_starts_with($path, $routePattern)) {
                return $tabla;
            }
        }

        return null;
    }

    protected function obtenerIdDeRuta(Request $request): ?int
    {
        foreach ($request->route()->parameters() as $key => $value) {
            if (is_numeric($value) && in_array($key, [
                'id', 'activo', 'componente', 'prestamo', 'solicitud', 'trabajador',
                'usuario', 'institucion', 'departamento', 'responsable', 'soporte',
                'rol', 'modelo', 'marca', 'categoria', 'notificacion', 'institucione'
            ])) {
                return (int) $value;
            }
        }

        if ($request->has('id')) {
            return (int) $request->input('id');
        }

        return null;
    }

    protected function registrarAccion(Request $request, Response $response, string $modulo, ?int $registroId, ?array $datosOriginales): void
    {
        $accion = match ($request->method()) {
            'POST' => 'crear',
            'PUT', 'PATCH' => 'editar',
            'DELETE' => 'eliminar',
            default => null,
        };

        if (!$accion) return;

        if ($response->getStatusCode() < 200 || $response->getStatusCode() >= 400) {
            return;
        }

        $datosNuevos = $request->except(['_token', '_method', 'password', 'password_confirmation']);

        if ($accion === 'crear' && !$registroId) {
            $content = $response->getContent();
            $data = json_decode($content, true);

            if (isset($data['data']['id'])) {
                $registroId = (int) $data['data']['id'];
            } elseif (isset($data['id'])) {
                $registroId = (int) $data['id'];
            } elseif (isset($data['solicitud_id'])) {
                $registroId = (int) $data['solicitud_id'];
            }
        }

        $tabla = $this->determinarTabla($request);

        if ($accion === 'editar' && $datosOriginales && $registroId) {
            $cambios = [];
            foreach ($datosNuevos as $key => $value) {
                if (array_key_exists($key, $datosOriginales) && $datosOriginales[$key] != $value) {
                    $old = is_null($datosOriginales[$key]) ? 'null' : $datosOriginales[$key];
                    $new = is_null($value) ? 'null' : $value;
                    $cambios[] = "{$key}: '{$old}' → '{$new}'";
                }
            }

            $descripcion = "Modificación en " . ($tabla ?? 'registro') . " ID {$registroId}: " . implode('; ', $cambios);
            if (empty($cambios)) {
                $descripcion = "Modificación en " . ($tabla ?? 'registro') . " ID {$registroId} (sin cambios detectados)";
            }

            $this->auditoriaService->registrarActualizacion(
                $modulo,
                $tabla ?? 'desconocida',
                $registroId,
                $datosOriginales,
                $datosNuevos,
                $descripcion
            );
            return;
        }

        $descripcion = match ($accion) {
            'crear' => "Creación en " . ($tabla ?? 'desconocida') . ($registroId ? " ID {$registroId}" : ''),
            'eliminar' => "Eliminación en " . ($tabla ?? 'desconocida') . ($registroId ? " ID {$registroId}" : ''),
            default => null,
        };

        if (!$descripcion) return;

        $this->auditoriaService->registrar(
            $accion,
            $modulo,
            $tabla ?? 'desconocida',
            $registroId,
            $accion === 'eliminar' ? $datosOriginales : null,
            $accion === 'crear' ? $datosNuevos : null,
            $descripcion
        );
    }
}
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tablas que SÍ se auditan con el trigger genérico.
     * NOTA: "usuarios" NO está aquí porque usa un trigger especial (sin password).
     */
    private array $tablas = [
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
    ];

    public function up(): void
    {
        foreach ($this->tablas as $tabla) {
            DB::unprepared("
                DROP TRIGGER IF EXISTS trg_auditoria_{$tabla} ON {$tabla};
                CREATE TRIGGER trg_auditoria_{$tabla}
                AFTER INSERT OR UPDATE OR DELETE ON {$tabla}
                FOR EACH ROW
                EXECUTE FUNCTION fn_auditoria_generica();
            ");
        }
    }

    public function down(): void
    {
        foreach ($this->tablas as $tabla) {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_auditoria_{$tabla} ON {$tabla};");
        }
    }
};
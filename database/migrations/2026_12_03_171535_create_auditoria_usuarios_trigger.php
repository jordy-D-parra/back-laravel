<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================================
        // FUNCIÓN ESPECÍFICA PARA USUARIOS (excluye password)
        // ============================================================
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_auditoria_usuarios()
            RETURNS TRIGGER AS $$
            DECLARE
                v_usuario_id     BIGINT;
                v_usuario_nombre VARCHAR(255);
                v_ip             VARCHAR(45);
                v_user_agent     TEXT;
                v_accion         VARCHAR(50);
                v_datos_old      JSONB;
                v_datos_new      JSONB;
                v_registro_id    BIGINT;
                v_descripcion    TEXT;
                v_modulo         VARCHAR(100);
            BEGIN
                -- 1. Leer variables de sesión
                v_usuario_id     := NULLIF(current_setting('app.usuario_id',     true), '')::BIGINT;
                v_usuario_nombre := NULLIF(current_setting('app.usuario_nombre', true), '');
                v_ip             := NULLIF(current_setting('app.ip_address',     true), '');
                v_user_agent     := NULLIF(current_setting('app.user_agent',     true), '');

                -- 2. Según el evento
                IF (TG_OP = 'INSERT') THEN
                    v_accion      := 'crear';
                    v_datos_new   := to_jsonb(NEW) - 'password';
                    v_registro_id := (to_jsonb(NEW)->>'id')::BIGINT;
                    v_descripcion := format('Creación en usuarios (ID: %s)', v_registro_id);

                ELSIF (TG_OP = 'UPDATE') THEN
                    v_accion      := 'editar';
                    v_datos_old   := to_jsonb(OLD) - 'password';
                    v_datos_new   := to_jsonb(NEW) - 'password';
                    v_registro_id := (to_jsonb(NEW)->>'id')::BIGINT;
                    v_descripcion := format('Actualización en usuarios (ID: %s)', v_registro_id);

                ELSIF (TG_OP = 'DELETE') THEN
                    v_accion      := 'eliminar';
                    v_datos_old   := to_jsonb(OLD) - 'password';
                    v_registro_id := (to_jsonb(OLD)->>'id')::BIGINT;
                    v_descripcion := format('Eliminación en usuarios (ID: %s)', v_registro_id);
                END IF;

                v_modulo := 'usuarios';

                -- 3. Insertar en auditoria
                INSERT INTO auditoria (
                    uuid, usuario_id, usuario_nombre, modulo, accion,
                    tabla_afectada, registro_id, descripcion,
                    datos_originales, datos_nuevos,
                    ip_address, user_agent, created_at, updated_at
                ) VALUES (
                    gen_random_uuid(),
                    v_usuario_id, v_usuario_nombre, v_modulo, v_accion,
                    'usuarios', v_registro_id, v_descripcion,
                    v_datos_old, v_datos_new,
                    v_ip, v_user_agent, NOW(), NOW()
                );

                RETURN COALESCE(NEW, OLD);
            END;
            $$ LANGUAGE plpgsql;
        SQL);

        // ============================================================
        // TRIGGER en la tabla usuarios
        // ============================================================
        DB::unprepared("
            DROP TRIGGER IF EXISTS trg_auditoria_usuarios ON usuarios;
            CREATE TRIGGER trg_auditoria_usuarios
            AFTER INSERT OR UPDATE OR DELETE ON usuarios
            FOR EACH ROW
            EXECUTE FUNCTION fn_auditoria_usuarios();
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_auditoria_usuarios ON usuarios;');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_auditoria_usuarios();');
    }
};
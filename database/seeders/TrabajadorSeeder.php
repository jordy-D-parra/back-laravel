<?php

namespace Database\Seeders;

use App\Models\Trabajador;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TrabajadorSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('👥 Creando 21 trabajadores de demostración...');

        $trabajadores = [
            // ============ 0. TRABAJADOR DE PRUEBA PÚBLICO ============
            [
                'cedula' => '00000001',
                'nombre' => 'Usuario',
                'apellido' => 'Prueba',
                'departamento' => 'Informática',
                'cargo' => 'Visitante',
                'especialidad' => 'Acceso de demostración',
                'telefono' => '0000-0000000',
                'email' => 'prueba@demo.local',
            ],

            // ============ 1. ADMINISTRADOR PRINCIPAL ============
            [
                'cedula' => '12345678',
                'nombre' => 'Administrador',
                'apellido' => 'Sistema',
                'departamento' => 'Informática',
                'cargo' => 'Jefe de Departamento',
                'especialidad' => 'Gestión de sistemas y redes',
                'telefono' => '0412-1234567',
                'email' => 'admin@gobernacion.gob.ve',
            ],

            // ============ 2. INGENIERO DE SISTEMAS ============
            [
                'cedula' => '30776710',
                'nombre' => 'Yorhan',
                'apellido' => 'Melo',
                'departamento' => 'Informática',
                'cargo' => 'Ingeniero de Sistemas',
                'especialidad' => 'Desarrollo y soporte técnico',
                'telefono' => '0416-7654321',
                'email' => 'gobernacionyaracuy30@gmail.com',
            ],

            // ============ 3. TÉCNICO DE SOPORTE ============
            [
                'cedula' => '15456789',
                'nombre' => 'Carlos',
                'apellido' => 'Rodríguez',
                'departamento' => 'Informática',
                'cargo' => 'Técnico de Soporte',
                'especialidad' => 'Mantenimiento de hardware',
                'telefono' => '0414-5556677',
                'email' => 'crodriguez@gobernacion.gob.ve',
            ],

            // ============ 4. TÉCNICO DE REDES ============
            [
                'cedula' => '17890123',
                'nombre' => 'María',
                'apellido' => 'González',
                'departamento' => 'Informática',
                'cargo' => 'Técnico de Redes',
                'especialidad' => 'Configuración de redes y servidores',
                'telefono' => '0424-9876543',
                'email' => 'mgonzalez@gobernacion.gob.ve',
            ],

            // ============ 5. DESARROLLADOR ============
            [
                'cedula' => '20123456',
                'nombre' => 'Luis',
                'apellido' => 'Pérez',
                'departamento' => 'Informática',
                'cargo' => 'Desarrollador Full Stack',
                'especialidad' => 'Desarrollo web y bases de datos',
                'telefono' => '0412-3334455',
                'email' => 'lperez@gobernacion.gob.ve',
            ],

            // ============ 6. ANALISTA DE SISTEMAS ============
            [
                'cedula' => '22334455',
                'nombre' => 'Ana',
                'apellido' => 'Martínez',
                'departamento' => 'Informática',
                'cargo' => 'Analista de Sistemas',
                'especialidad' => 'Análisis y documentación',
                'telefono' => '0416-1112233',
                'email' => 'amartinez@gobernacion.gob.ve',
            ],

            // ============ 7. RECURSOS HUMANOS ============
            [
                'cedula' => '18987654',
                'nombre' => 'Pedro',
                'apellido' => 'Ramírez',
                'departamento' => 'Recursos Humanos',
                'cargo' => 'Director de RRHH',
                'especialidad' => 'Gestión de talento humano',
                'telefono' => '0414-7778899',
                'email' => 'pramirez@gobernacion.gob.ve',
            ],

            // ============ 8. ANALISTA DE RRHH ============
            [
                'cedula' => '15678901',
                'nombre' => 'Carmen',
                'apellido' => 'Torres',
                'departamento' => 'Recursos Humanos',
                'cargo' => 'Analista de Personal',
                'especialidad' => 'Nómina y prestaciones',
                'telefono' => '0426-5556677',
                'email' => 'ctorres@gobernacion.gob.ve',
            ],

            // ============ 9. FINANZAS ============
            [
                'cedula' => '13765432',
                'nombre' => 'José',
                'apellido' => 'Fernández',
                'departamento' => 'Finanzas',
                'cargo' => 'Director de Finanzas',
                'especialidad' => 'Administración financiera',
                'telefono' => '0412-8889900',
                'email' => 'jfernandez@gobernacion.gob.ve',
            ],

            // ============ 10. CONTADOR ============
            [
                'cedula' => '19543210',
                'nombre' => 'Elena',
                'apellido' => 'Sánchez',
                'departamento' => 'Finanzas',
                'cargo' => 'Contador Público',
                'especialidad' => 'Contabilidad general',
                'telefono' => '0414-2223344',
                'email' => 'esanchez@gobernacion.gob.ve',
            ],

            // ============ 11. PRESUPUESTO ============
            [
                'cedula' => '21111222',
                'nombre' => 'Roberto',
                'apellido' => 'Castro',
                'departamento' => 'Finanzas',
                'cargo' => 'Analista de Presupuesto',
                'especialidad' => 'Control presupuestario',
                'telefono' => '0416-4445566',
                'email' => 'rcastro@gobernacion.gob.ve',
            ],

            // ============ 12. ADMINISTRACIÓN ============
            [
                'cedula' => '16543210',
                'nombre' => 'Laura',
                'apellido' => 'Díaz',
                'departamento' => 'Administración',
                'cargo' => 'Director Administrativo',
                'especialidad' => 'Gestión administrativa',
                'telefono' => '0412-6667788',
                'email' => 'ldiaz@gobernacion.gob.ve',
            ],

            // ============ 13. SECRETARIA ============
            [
                'cedula' => '13456789',
                'nombre' => 'Patricia',
                'apellido' => 'Mendoza',
                'departamento' => 'Administración',
                'cargo' => 'Secretaria Ejecutiva',
                'especialidad' => 'Atención al público',
                'telefono' => '0414-3334455',
                'email' => 'pmendoza@gobernacion.gob.ve',
            ],

            // ============ 14. LOGÍSTICA ============
            [
                'cedula' => '14456789',
                'nombre' => 'Miguel',
                'apellido' => 'Hernández',
                'departamento' => 'Logística',
                'cargo' => 'Coordinador de Logística',
                'especialidad' => 'Distribución y almacén',
                'telefono' => '0424-1112233',
                'email' => 'mhernandez@gobernacion.gob.ve',
            ],

            // ============ 15. ALMACÉN ============
            [
                'cedula' => '19012345',
                'nombre' => 'Sofía',
                'apellido' => 'Rojas',
                'departamento' => 'Logística',
                'cargo' => 'Encargada de Almacén',
                'especialidad' => 'Control de inventario físico',
                'telefono' => '0412-9998877',
                'email' => 'srojas@gobernacion.gob.ve',
            ],

            // ============ 16. MANTENIMIENTO ============
            [
                'cedula' => '12345098',
                'nombre' => 'Jorge',
                'apellido' => 'Méndez',
                'departamento' => 'Mantenimiento',
                'cargo' => 'Jefe de Mantenimiento',
                'especialidad' => 'Mantenimiento preventivo y correctivo',
                'telefono' => '0416-5556677',
                'email' => 'jmendez@gobernacion.gob.ve',
            ],

            // ============ 17. ELECTRICISTA ============
            [
                'cedula' => '20456789',
                'nombre' => 'Alberto',
                'apellido' => 'Vargas',
                'departamento' => 'Mantenimiento',
                'cargo' => 'Electricista',
                'especialidad' => 'Instalaciones eléctricas',
                'telefono' => '0414-4443322',
                'email' => 'avargas@gobernacion.gob.ve',
            ],

            // ============ 18. PLOMERO ============
            [
                'cedula' => '17654321',
                'nombre' => 'Ricardo',
                'apellido' => 'Ortiz',
                'departamento' => 'Mantenimiento',
                'cargo' => 'Plomero',
                'especialidad' => 'Instalaciones sanitarias',
                'telefono' => '0426-7778899',
                'email' => 'rortiz@gobernacion.gob.ve',
            ],

            // ============ 19. ATENCIÓN AL CIUDADANO ============
            [
                'cedula' => '15987654',
                'nombre' => 'Valentina',
                'apellido' => 'Silva',
                'departamento' => 'Atención al Ciudadano',
                'cargo' => 'Coordinadora de Atención',
                'especialidad' => 'Servicio al ciudadano',
                'telefono' => '0412-2223344',
                'email' => 'vsilva@gobernacion.gob.ve',
            ],

            // ============ 20. ORIENTADOR ============
            [
                'cedula' => '21345678',
                'nombre' => 'Daniel',
                'apellido' => 'Rivas',
                'departamento' => 'Atención al Ciudadano',
                'cargo' => 'Orientador',
                'especialidad' => 'Información y trámites',
                'telefono' => '0416-8889900',
                'email' => 'drivas@gobernacion.gob.ve',
            ],
        ];

        $creados = 0;
        $existentes = 0;
        $errores = 0;

        foreach ($trabajadores as $data) {
            try {
                // Normalizar: trim + quitar prefijos tipo "V-" por si acaso
                $cedula = preg_replace('/^[VvEe]-?/', '', trim((string) $data['cedula']));
                $cedula = preg_replace('/\D/', '', $cedula); // solo dígitos

                $trabajador = Trabajador::firstOrCreate(
                    ['cedula' => $cedula],
                    array_merge($data, ['cedula' => $cedula])
                );

                if ($trabajador->wasRecentlyCreated) {
                    $creados++;
                } else {
                    $existentes++;
                }
            } catch (\Throwable $e) {
                $errores++;
                $this->command->warn("   ⚠️  Error con cédula {$data['cedula']}: " . $e->getMessage());
            }
        }

        // ============================================
        // RESUMEN
        // ============================================
        $this->command->newLine();
        $this->command->info('========================================');
        $this->command->info('✅ SEEDER DE TRABAJADORES COMPLETADO');
        $this->command->info('========================================');
        $this->command->info("   • Nuevos trabajadores creados: {$creados}");
        $this->command->info("   • Ya existentes (omitidos): {$existentes}");
        if ($errores > 0) {
            $this->command->warn("   • Errores: {$errores}");
        }
        $this->command->info('   • Total en sistema: ' . Trabajador::count());
        $this->command->newLine();

        // Mostrar tabla de trabajadores
        $this->command->table(
            ['Cédula', 'Nombre Completo', 'Departamento', 'Cargo', 'Email'],
            Trabajador::orderBy('id')
                ->get()
                ->map(fn($t) => [
                    $t->cedula,
                    $t->nombre . ' ' . $t->apellido,
                    $t->departamento,
                    $t->cargo,
                    $t->email ?? '—',
                ])
                ->toArray()
        );

        // Departamentos únicos
        $departamentos = Trabajador::distinct()
            ->pluck('departamento')
            ->filter()
            ->sort()
            ->values();

        $this->command->newLine();
        $this->command->info('📁 Departamentos con trabajadores:');
        foreach ($departamentos as $depto) {
            $count = Trabajador::where('departamento', $depto)->count();
            $this->command->line("   • {$depto}: {$count} trabajador(es)");
        }

        // Verificación opcional: ¿algún email quedó sin ser auditado? (solo si triggers están activos)
        try {
            $totalAuditados = DB::table('auditoria')
                ->where('tabla_afectada', 'trabajadores')
                ->where('accion', 'crear')
                ->count();

            $this->command->newLine();
            $this->command->info("🔍 Registros de auditoría para trabajadores: {$totalAuditados}");
        } catch (\Throwable $e) {
            // Si la tabla auditoria no existe o no hay conexión, silencio
        }
    }
}
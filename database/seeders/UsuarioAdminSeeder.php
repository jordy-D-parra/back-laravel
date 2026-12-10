<?php

namespace Database\Seeders;

use App\Models\Usuario;
use App\Models\Rol;
use App\Models\Trabajador;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioAdminSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('👤 Creando usuarios del sistema...');

        // ============================================
        // 1. VERIFICAR/CREAR ROLES
        // ============================================
        $roles = [
            'admin' => Rol::firstOrCreate(
                ['nombre' => 'admin'],
                ['descripcion' => 'Administrador del sistema con acceso total']
            ),
            'ingeniero' => Rol::firstOrCreate(
                ['nombre' => 'ingeniero'],
                ['descripcion' => 'Ingeniero del departamento - Control total sobre inventario y equipos']
            ),
            'tecnico' => Rol::firstOrCreate(
                ['nombre' => 'tecnico'],
                ['descripcion' => 'Técnico de soporte - Puede crear y editar activos, pero no eliminar']
            ),
            'secretaria' => Rol::firstOrCreate(
                ['nombre' => 'secretaria'],
                ['descripcion' => 'Secretaria del departamento - Solo lectura en inventario, puede gestionar trabajadores']
            ),
            'prueba' => Rol::firstOrCreate(
                ['nombre' => 'prueba'],
                ['descripcion' => 'Cuenta de demostración - Acceso total excepto auditoría, usuarios y roles']
            ),
        ];

        // ============================================
        // 2. DEFINICIÓN DE USUARIOS
        // ============================================
        $usuariosData = [
            // ========== 0: USUARIO DE PRUEBA PÚBLICO ==========
            [
                'cedula_trabajador' => '00000001',   // ⚠️ Debe existir en la tabla trabajadores
                'usuario' => 'prueba',
                'password' => 'prueba',
                'rol' => 'prueba',
                'status' => 'activo',
                'must_change_password' => false,
            ],

            // ========== 1-2: ADMINISTRADORES PRINCIPALES ==========
            [
                'cedula_trabajador' => '12345678',
                'usuario' => 'jordy',
                'password' => 'Mortadela1$',
                'rol' => 'admin',
                'status' => 'activo',
                'must_change_password' => false,
            ],
            [
                'cedula_trabajador' => '30776710',
                'usuario' => 'melo',
                'password' => 'Melo2004$',
                'rol' => 'admin',
                'status' => 'activo',
                'must_change_password' => false,
            ],

            // ========== 3: INGENIERO ==========
            [
                'cedula_trabajador' => '17890123',
                'usuario' => 'mgonzalez',
                'password' => 'Ingeniero2024$',
                'rol' => 'ingeniero',
                'status' => 'activo',
                'must_change_password' => false,
            ],

            // ========== 4-6: TÉCNICOS ==========
            [
                'cedula_trabajador' => '15456789',
                'usuario' => 'crodriguez',
                'password' => 'Tecnico2024$',
                'rol' => 'tecnico',
                'status' => 'activo',
                'must_change_password' => false,
            ],
            [
                'cedula_trabajador' => '20123456',
                'usuario' => 'lperez',
                'password' => 'Tecnico2024$',
                'rol' => 'tecnico',
                'status' => 'activo',
                'must_change_password' => false,
            ],
            [
                'cedula_trabajador' => '22334455',
                'usuario' => 'amartinez',
                'password' => 'Tecnico2024$',
                'rol' => 'tecnico',
                'status' => 'activo',
                'must_change_password' => false,
            ],

            // ========== 7-8: SECRETARIAS ==========
            [
                'cedula_trabajador' => '13456789',
                'usuario' => 'pmendoza',
                'password' => 'Secretaria2024$',
                'rol' => 'secretaria',
                'status' => 'activo',
                'must_change_password' => false,
            ],
            [
                'cedula_trabajador' => '15987654',
                'usuario' => 'vsilva',
                'password' => 'Secretaria2024$',
                'rol' => 'secretaria',
                'status' => 'activo',
                'must_change_password' => false,
            ],

            // ========== 9-12: MÁS USUARIOS ==========
            [
                'cedula_trabajador' => '18987654',
                'usuario' => 'pramirez',
                'password' => 'Usuario2024$',
                'rol' => 'ingeniero',
                'status' => 'activo',
                'must_change_password' => false,
            ],
            [
                'cedula_trabajador' => '13765432',
                'usuario' => 'jfernandez',
                'password' => 'Usuario2024$',
                'rol' => 'ingeniero',
                'status' => 'activo',
                'must_change_password' => false,
            ],
            [
                'cedula_trabajador' => '16543210',
                'usuario' => 'ldiaz',
                'password' => 'Usuario2024$',
                'rol' => 'secretaria',
                'status' => 'activo',
                'must_change_password' => false,
            ],
            [
                'cedula_trabajador' => '12345098',
                'usuario' => 'jmendez',
                'password' => 'Usuario2024$',
                'rol' => 'tecnico',
                'status' => 'activo',
                'must_change_password' => false,
            ],

            // ========== 13: USUARIO INACTIVO ==========
            [
                'cedula_trabajador' => '19012345',
                'usuario' => 'srojas',
                'password' => 'Usuario2024$',
                'rol' => 'secretaria',
                'status' => 'inactivo',
                'must_change_password' => false,
            ],

            // ========== 14: CAMBIO DE CONTRASEÑA PENDIENTE ==========
            [
                'cedula_trabajador' => '14456789',
                'usuario' => 'mhernandez',
                'password' => 'Temporal2024$',
                'rol' => 'tecnico',
                'status' => 'activo',
                'must_change_password' => true,
            ],

            // ========== 15: NUNCA HA INICIADO SESIÓN ==========
            [
                'cedula_trabajador' => '20456789',
                'usuario' => 'avargas',
                'password' => 'Usuario2024$',
                'rol' => 'tecnico',
                'status' => 'activo',
                'must_change_password' => false,
            ],
        ];

        // ============================================
        // 3. CREAR USUARIOS
        // ============================================
        $creados = 0;
        $actualizados = 0;
        $errores = 0;

        foreach ($usuariosData as $data) {
            try {
                $trabajador = Trabajador::where('cedula', $data['cedula_trabajador'])->first();

                if (!$trabajador) {
                    $this->command->warn("⚠️ Trabajador con cédula {$data['cedula_trabajador']} no encontrado. Omitiendo usuario '{$data['usuario']}'.");
                    $errores++;
                    continue;
                }

                $usuarioExistente = Usuario::where('trabajador_id', $trabajador->id)->first();

                if ($usuarioExistente) {
                    $usuarioExistente->update([
                        'usuario' => $data['usuario'],
                        'password' => Hash::make($data['password']),
                        'rol_id' => $roles[$data['rol']]->id,
                        'status' => $data['status'],
                        'must_change_password' => $data['must_change_password'],
                    ]);
                    $actualizados++;
                    continue;
                }

                Usuario::create([
                    'usuario' => $data['usuario'],
                    'password' => Hash::make($data['password']),
                    'must_change_password' => $data['must_change_password'],
                    'status' => $data['status'],
                    'trabajador_id' => $trabajador->id,
                    'rol_id' => $roles[$data['rol']]->id,
                ]);
                $creados++;

            } catch (\Exception $e) {
                $this->command->error("❌ Error al crear usuario '{$data['usuario']}': " . $e->getMessage());
                $errores++;
            }
        }

        // ============================================
        // 4. RESUMEN
        // ============================================
        $this->command->newLine();
        $this->command->info('========================================');
        $this->command->info('✅ SEEDER DE USUARIOS COMPLETADO');
        $this->command->info('========================================');
        $this->command->info("   • Nuevos usuarios creados: {$creados}");
        $this->command->info("   • Usuarios actualizados: {$actualizados}");
        $this->command->info("   • Errores/omitidos: {$errores}");
        $this->command->info('   • Total en sistema: ' . Usuario::count());
        $this->command->newLine();

        $this->command->table(
            ['Usuario', 'Nombre Completo', 'Email', 'Rol', 'Status'],
            Usuario::with(['trabajador', 'rol'])
                ->orderBy('id')
                ->get()
                ->map(fn($u) => [
                    $u->usuario,
                    ($u->trabajador->nombre ?? '') . ' ' . ($u->trabajador->apellido ?? ''),
                    $u->trabajador->email ?? 'Sin email',
                    ucfirst($u->rol->nombre ?? 'Sin rol'),
                    $u->status,
                ])
                ->toArray()
        );

        $this->command->newLine();
        $this->command->info('🔑 CREDENCIALES DE PRUEBA:');
        $this->command->line('   ─────────────────────────────────────');
        $this->command->line('   PRUEBA:     prueba / prueba   (demo pública, sin auditoría/roles/usuarios)');
        $this->command->line('   ADMIN:      jordy / Mortadela1$');
        $this->command->line('   ADMIN:      melo / Melo2004$');
        $this->command->line('   INGENIERO:  mgonzalez / Ingeniero2024$');
        $this->command->line('   TÉCNICO:    crodriguez / Tecnico2024$');
        $this->command->line('   TÉCNICO:    lperez / Tecnico2024$');
        $this->command->line('   TÉCNICO:    amartinez / Tecnico2024$');
        $this->command->line('   SECRETARIA: pmendoza / Secretaria2024$');
        $this->command->line('   SECRETARIA: vsilva / Secretaria2024$');
        $this->command->line('   ─────────────────────────────────────');

        $this->command->newLine();
        $this->command->info('📊 USUARIOS POR ROL:');
        foreach ($roles as $nombre => $rol) {
            $count = Usuario::where('rol_id', $rol->id)->count();
            $this->command->line("   • " . ucfirst($nombre) . ": {$count}");
        }
    }
}
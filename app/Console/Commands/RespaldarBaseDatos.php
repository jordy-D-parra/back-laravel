<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class RespaldarBaseDatos extends Command
{
    protected $signature = 'db:respaldar {--dias=3 : Días de retención de respaldos}';
    protected $description = 'Genera un respaldo comprimido de la base de datos PostgreSQL';

    public function handle(): int
    {
        $host = config('database.connections.pgsql.host');
        $port = config('database.connections.pgsql.port', 5432);
        $database = config('database.connections.pgsql.database');
        $username = config('database.connections.pgsql.username');
        $password = config('database.connections.pgsql.password');

        $carpeta = storage_path('app/backups');
        File::ensureDirectoryExists($carpeta);

        $fecha = now()->format('Y-m-d_H-i-s');
        $archivoSql = "{$carpeta}/{$database}_{$fecha}.sql";
        $archivoGz = "{$archivoSql}.gz";

        $process = new Process([
            'pg_dump',
            '-h', $host,
            '-p', (string) $port,
            '-U', $username,
            '-F', 'p',
            '--no-owner',
            '--no-acl',
            '-f', $archivoSql,
            $database,
        ], null, [
            'PGPASSWORD' => $password,
        ]);

        $process->run();

        if (!$process->isSuccessful()) {
            $this->error('Error al generar el respaldo: ' . $process->getErrorOutput());
            if (File::exists($archivoSql)) {
                File::delete($archivoSql);
            }
            return self::FAILURE;
        }

        // Comprimir archivo SQL a .gz y eliminar el .sql sin comprimir
        $contenido = File::get($archivoSql);
        File::put($archivoGz, gzencode($contenido, 9));
        File::delete($archivoSql);

        // Limpiar respaldos antiguos
        $dias = (int) $this->option('dias');
        $limite = now()->subDays($dias)->getTimestamp();

        foreach (File::files($carpeta) as $archivo) {
            if ($archivo->getMTime() < $limite) {
                File::delete($archivo->getPathname());
            }
        }

        $this->info("Respaldo creado exitosamente: {$archivoGz}");
        return self::SUCCESS;
    }
}
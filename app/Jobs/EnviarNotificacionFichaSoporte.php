<?php

// app/Jobs/EnviarNotificacionFichaSoporte.php

namespace App\Jobs;

use App\Models\FichaSoporte;
use App\Models\Usuario;
use App\Models\Responsable;
use App\Models\Activo;
use App\Models\Notificacion;
use App\Services\NotificacionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EnviarNotificacionFichaSoporte implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [60, 300];
    public int $timeout = 120;

    public string $evento = 'creada';
    public ?int $correoId = null;

    public function __construct(
        public int $fichaId,
        string $evento = 'creada',
        ?int $correoId = null
    ) {
        $this->evento = $evento;
        $this->correoId = $correoId;
    }

    public function handle(NotificacionService $notificacionService): void
    {
        $evento = $this->evento ?? 'creada';
        if (empty($evento)) {
            $evento = 'creada';
        }
        $this->evento = $evento;

        Log::info("[Job Soporte] Iniciando notificacion", [
            'ficha_id' => $this->fichaId,
            'evento' => $evento,
        ]);

        $ficha = FichaSoporte::with([
            'activo.modelo.marca',
            'activo.modelo.categoria',
            'activo.institucion',
            'activo.departamento',
            'activo.responsable',
            'tecnico.trabajador',
        ])->find($this->fichaId);

        if (!$ficha) {
            Log::warning("[Job Soporte] Ficha #{$this->fichaId} no encontrada");
            return;
        }

        $this->notificarResponsable($ficha, $notificacionService);
        $this->notificarTecnico($ficha, $notificacionService);

        Log::info("[Job Soporte] Notificacion completada", [
            'ficha_id' => $ficha->id,
            'evento' => $evento,
        ]);
    }

    protected function notificarResponsable(FichaSoporte $ficha, NotificacionService $service): void
    {
        $responsable = $this->obtenerResponsableConEmail($ficha->activo);

        if (!$responsable) {
            return;
        }

        $titulo = $this->tituloResponsable();
        $mensaje = $this->mensajeResponsable($ficha, $responsable);

        try {
            Notificacion::create([
                'usuario_id' => null,
                'tipo' => 'soporte',
                'titulo' => $titulo,
                'mensaje' => $mensaje,
                'url' => null,
                'fecha_envio' => now(),
                'leida' => false,
            ]);
        } catch (\Throwable $e) {
            Log::error("[Job Soporte] Error al registrar notificacion externa", [
                'ficha_id' => $ficha->id,
                'error' => $e->getMessage(),
            ]);
        }

        try {
            $service->enviarAResponsable(
                $responsable->email,
                $responsable->nombre,
                $titulo,
                $mensaje,
                'soporte',
                route('admin.soporte.index')
            );
        } catch (\Throwable $e) {
            Log::error("[Job Soporte] Error al enviar al responsable", [
                'ficha_id' => $ficha->id,
                'email' => $responsable->email,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function notificarTecnico(FichaSoporte $ficha, NotificacionService $service): void
    {
        if (!$ficha->tecnico_id) return;

        $tecnico = Usuario::with('trabajador')->find($ficha->tecnico_id);

        if (!$tecnico) return;

        try {
            $service->enviarAUsuario(
                $tecnico,
                $this->tituloTecnico(),
                $this->mensajeTecnico($ficha),
                'soporte',
                route('admin.soporte.index')
            );
        } catch (\Throwable $e) {
            Log::error("[Job Soporte] Error al notificar tecnico: " . $e->getMessage());
        }
    }

    protected function obtenerResponsableConEmail(?Activo $activo): ?Responsable
    {
        if (!$activo) return null;

        if ($activo->responsable && !empty($activo->responsable->email)) {
            return $activo->responsable;
        }

        if ($activo->departamento_id) {
            $respDepto = Responsable::where('departamento_id', $activo->departamento_id)
                ->where('activo', true)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->first();

            if ($respDepto) return $respDepto;
            return null; 
        }

        if ($activo->institucion_id) {
            $respInst = Responsable::where('institucion_id', $activo->institucion_id)
                ->whereNull('departamento_id')
                ->where('activo', true)
                ->whereNotNull('email')
                ->where('email', '!=', '')
                ->first();

            if ($respInst) return $respInst;
        }

        return null;
    }

    protected function nombreEquipo(FichaSoporte $ficha): string
    {
        $marca = $ficha->activo?->modelo?->marca?->nombre ?? 'N/A';
        $modelo = $ficha->activo?->modelo?->nombre ?? 'N/A';
        $serial = $ficha->activo?->serial ?? 'N/A';
        return "{$marca} {$modelo} (Serial: {$serial})";
    }

    protected function tituloResponsable(): string
    {
        return match ($this->evento) {
            'creada' => 'Solicitud de Reparacion en Proceso',
            'aceptada' => 'Solicitud de Reparacion Aceptada',
            'rechazada' => 'Solicitud de Reparacion Rechazada',
            'finalizada' => 'Reparacion Finalizada - Retirar Equipo',
            'eliminada' => 'Solicitud de Reparacion Cancelada',
            default => 'Actualizacion de Solicitud de Reparacion',
        };
    }

    protected function tituloTecnico(): string
    {
        return match ($this->evento) {
            'creada' => 'Nueva Ficha de Soporte Asignada',
            'aceptada' => 'Ficha de Soporte Aceptada',
            'finalizada' => 'Ficha de Soporte Finalizada',
            default => 'Actualizacion de Ficha de Soporte',
        };
    }

    protected function mensajeResponsable(FichaSoporte $ficha, Responsable $responsable): string
    {
        $base = "Estimado/a {$responsable->nombre},\n\n";
        $equipo = $this->nombreEquipo($ficha);
        $institucion = $ficha->activo?->institucion?->nombre ?? 'No especificada';
        $detalle = "Ficha #{$ficha->id}\nEquipo: {$equipo}\nInstitucion: {$institucion}\n\n";

        return match ($this->evento) {
            'creada' =>
                $base . "SU SOLICITUD DE REPARACION ESTA EN PROCESO\n\n" . $detalle .
                "Diagnostico:\n" . ($ficha->diagnostico ?? 'N/A') . "\n\n" .
                "Fecha requerida: " . ($ficha->fecha_requerida_entrega ? $ficha->fecha_requerida_entrega->format('d/m/Y') : 'No especificada') . "\n\n" .
                "Lugar de reparacion:\nGobernacion del Estado Yaracuy\nDepartamento de Informatica\nSan Felipe, Edo. Yaracuy\n\n" .
                "Instrucciones:\n1. Lleve el equipo.\n2. Presente este correo.\n3. Le notificaremos al ser ACEPTADA o RECHAZADA.\n\nGracias.",

            'aceptada' =>
                $base . "SU SOLICITUD HA SIDO ACEPTADA\n\n" . $detalle .
                "Aceptada: " . ($ficha->fecha_aceptacion ? $ficha->fecha_aceptacion->format('d/m/Y H:i') : now()->format('d/m/Y H:i')) . "\n" .
                "Tecnico: " . ($ficha->tecnico_nombre ?? 'Pendiente') . "\n\n" .
                "Procederemos con la reparacion.\n\nGracias.",

            'rechazada' =>
                $base . "SU SOLICITUD HA SIDO RECHAZADA\n\n" . $detalle .
                "Motivo:\n" . ($ficha->motivo_rechazo ?? 'No especificado') . "\n\n" .
                "Puede retirar su equipo en:\nGobernacion del Estado Yaracuy\nDepartamento de Informatica\nSan Felipe, Edo. Yaracuy\n\nGracias.",

            'finalizada' =>
                $base . "REPARACION FINALIZADA\n\n" . $detalle .
                "Trabajo:\n" . ($ficha->trabajo_realizado ?? 'No especificado') . "\n\n" .
                "Puede retirar el equipo en:\nGobernacion del Estado Yaracuy\nDepartamento de Informatica\nSan Felipe, Edo. Yaracuy\n\n" .
                "Instrucciones:\n1. Presente este correo.\n2. Horario: L-V 8AM-4PM.\n\nGracias.",

            'eliminada' =>
                $base . "SU SOLICITUD HA SIDO CANCELADA\n\n" . $detalle .
                "La ficha fue eliminada del sistema.\n\nSi tiene dudas, contacte a Informatica.\n\nGracias.",

            default => $base . "Actualizacion de su solicitud de reparacion.\n\n" . $detalle
        };
    }

    protected function mensajeTecnico(FichaSoporte $ficha): string
    {
        $equipo = $this->nombreEquipo($ficha);
        
        return match ($this->evento) {
            'creada' => "Se le ha asignado una nueva ficha de soporte.\n\nFicha #{$ficha->id}\nEquipo: {$equipo}\nDiagnostico: " . ($ficha->diagnostico ?? 'N/A'),
            'aceptada' => "La ficha #{$ficha->id} ha sido aceptada.",
            'finalizada' => "La ficha #{$ficha->id} ha sido finalizada.\nEquipo: {$equipo}",
            default => "Actualizacion en la ficha #{$ficha->id}.\nEquipo: {$equipo}",
        };
    }
}
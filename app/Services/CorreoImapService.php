<?php
// app/Services/CorreoImapService.php

namespace App\Services;

use App\Models\CorreoRecibido;
use Webklex\IMAP\Facades\Client;
use Illuminate\Support\Facades\Log;

class CorreoImapService
{
    protected ClasificadorCorreoService $clasificador;

    public function __construct(ClasificadorCorreoService $clasificador)
    {
        $this->clasificador = $clasificador;
    }

    /**
     * Lee correos nuevos del buzón IMAP.
     */
    public function leerCorreosNuevos(): int
    {
        try {
            $client = Client::account('default');
            $client->connect();

            $folder = $client->getFolder('INBOX');

            // ✅ Solo correos NO vistos (unseen)
            $messages = $folder->query()->unseen()->get();

            $count = 0;
            $errores = 0;
            $ignorados = 0;

            foreach ($messages as $message) {
                try {
                    $resultado = $this->procesarMensaje($message);
                    
                    if ($resultado === 'guardado') {
                        $count++;
                    } elseif ($resultado === 'ignorado') {
                        $ignorados++;
                    }
                } catch (\Throwable $e) {
                    $errores++;
                    Log::error('Error procesando mensaje individual: ' . $e->getMessage());
                }
            }

            $client->disconnect();

            Log::info("📬 Correos: {$count} guardados, {$ignorados} ignorados (basura/spam), {$errores} errores");

            return $count;
        } catch (\Exception $e) {
            Log::error('Error al leer correos IMAP: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Procesa un mensaje individual.
     */
    private function procesarMensaje($message): string
    {
        try {
            $messageId = $message->getMessageId();

            // ✅ VERIFICACIÓN 1: Si ya existe, marcar como leído y salir
            if (CorreoRecibido::where('message_id', $messageId)->exists()) {
                $message->setFlag('Seen');
                return 'ignorado';
            }

            $from = $message->getFrom()[0] ?? null;
            $fromEmail = $from ? strtolower($from->mail) : '';
            $fromName = $from ? ($from->personal ?? '') : '';
            $subject = $message->getSubject() ?? '(Sin asunto)';
            $bodyText = $message->getTextBody() ?? '';
            $bodyHtml = $message->getHTMLBody() ?? '';

            // 🚫 FILTRO 1: Ignorar correos automáticos y de rebote (Mail Delivery, Postmaster, etc.)
            $remitentesBasura = [
                'mailer-daemon', 'mail-daemon', 'postmaster', 
                'no-reply', 'noreply', 'donotreply'
            ];

            foreach ($remitentesBasura as $basura) {
                if (str_contains($fromEmail, $basura)) {
                    $message->setFlag('Seen');
                    Log::info("🗑️ Correo ignorado (remitente automático: {$fromEmail}): {$subject}");
                    return 'ignorado';
                }
            }

            // 🚫 FILTRO 2: Ignorar asuntos de error de entrega o spam
            $textoAsunto = mb_strtolower($subject, 'UTF-8');
            $patronesAsuntoBasura = [
                'delivery status notification',
                'undelivered mail',
                'mail delivery failed',
                'returned to sender',
                'failure notice',
                'delivery has failed',
                'spam',
                'virus detectado',
            ];

            foreach ($patronesAsuntoBasura as $patron) {
                if (str_contains($textoAsunto, $patron)) {
                    $message->setFlag('Seen');
                    Log::info("🗑️ Correo ignorado (asunto de rebote/spam): {$subject}");
                    return 'ignorado';
                }
            }

            // ✅ CLASIFICACIÓN INTELIGENTE
            $tipo = $this->clasificador->clasificar($subject, $bodyText);

            Log::info("📧 Correo clasificado como: {$tipo}", [
                'subject' => $subject,
                'from' => $fromEmail,
            ]);

            // ✅ EXTRAER DATOS SEGÚN EL TIPO
            if ($tipo === 'soporte') {
                $datosExtraidos = $this->clasificador->extraerDatosSoporte($bodyText);
                $fechaRequerida = $datosExtraidos['fecha_requerida'] ?? null;
            } else {
                $datosExtraidos = $this->clasificador->extraerDatosSolicitud($bodyText);
                $fechaRequerida = $datosExtraidos['fecha_requerida'] ?? null;
            }

            // ✅ Adjuntos
            $attachments = [];
            foreach ($message->getAttachments() as $attachment) {
                $size = $attachment->getSize();
                $attachments[] = [
                    'name' => $attachment->getName(),
                    'size' => $size,
                    'size_human' => $this->formatBytes($size),
                ];
            }

            // ✅ CREAR REGISTRO EN correos_recibidos (Solo los válidos)
            CorreoRecibido::create([
                'message_id' => $messageId,
                'from_email' => $fromEmail,
                'from_name' => $fromName,
                'subject' => $subject,
                'tipo' => $tipo,
                'body_text' => $bodyText,
                'body_html' => $bodyHtml,
                'attachments' => $attachments,
                'received_at' => now(),
                'leido' => false,
                'procesado' => false,
                'datos_extraidos' => $datosExtraidos,
                'fecha_requerida_entrega' => $fechaRequerida,
            ]);

            // ✅ Marcar como leído SOLO tras crear el registro
            $message->setFlag('Seen');

            Log::info("✅ Correo guardado [{$tipo}]: {$subject} de {$fromEmail}");

            return 'guardado';

        } catch (\Exception $e) {
            Log::error('Error procesando mensaje: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return 'error';
        }
    }

    /**
     * Formatea bytes a formato legible
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
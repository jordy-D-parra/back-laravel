<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Retiro</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f7fa; font-family: 'Segoe UI', Arial, sans-serif;">

    <table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #f5f7fa; padding: 20px;">
        <tr>
            <td align="center">
                <table width="600" border="0" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                    
                    <!-- HEADER -->
                    <tr>
                        <td align="center" style="background-color: #1e3c72; padding: 30px;">
                            <h1 style="color: #ffffff; margin: 0; font-size: 22px;">📄 Acta de Retiro de Equipo</h1>
                            <p style="color: #e0e0e0; margin: 8px 0 0 0; font-size: 14px;">Gobernación del Estado Yaracuy</p>
                        </td>
                    </tr>

                    <!-- BODY -->
                    <tr>
                        <td style="padding: 40px;">
                            <p style="font-size: 16px; color: #333; margin-top: 0;">
                                Hola, <strong>{{ $solicitud->responsable->nombre ?? 'Responsable' }}</strong>
                            </p>

                            <div style="background-color: #f8f9fc; border-left: 4px solid #1e3c72; padding: 20px; margin: 20px 0; border-radius: 4px;">
                                <h2 style="font-size: 18px; color: #1e3c72; margin: 0 0 10px 0;">✅ Solicitud Aprobada</h2>
                                <p style="color: #495057; font-size: 14px; line-height: 1.6; margin: 0; white-space: pre-line;">
                                    {{ $mensaje }}
                                </p>
                            </div>

                            <p style="font-size: 14px; color: #333;">
                                <strong>📎 Se ha adjuntado el Acta de Retiro en formato PDF a este correo.</strong>
                            </p>

                            <div style="background-color: #fff3cd; border-left: 4px solid #ffc107; padding: 20px; margin: 20px 0; border-radius: 4px;">
                                <h3 style="font-size: 15px; color: #856404; margin: 0 0 10px 0;">📌 Instrucciones:</h3>
                                <ol style="color: #856404; font-size: 14px; line-height: 1.6; margin: 0; padding-left: 20px;">
                                    <li>Descargue el Acta de Retiro adjunta.</li>
                                    <li>Imprímala y fírmela.</li>
                                    <li>Preséntese en el Departamento de Informática con el acta firmada y su cédula.</li>
                                    <li>Recibirá los equipos detallados en el acta.</li>
                                </ol>
                            </div>

                            <p style="font-size: 12px; color: #777; margin-top: 30px;">
                                Este es un mensaje automático del Sistema de Gestión de Inventario. Por favor, no responda a este correo.
                            </p>
                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td align="center" style="background-color: #f8f9fc; padding: 20px; border-top: 1px solid #e9ecef;">
                            <p style="font-size: 12px; color: #6c757d; margin: 0; line-height: 1.5;">
                                <strong>Sistema de Gestión de Inventario Tecnológico</strong><br>
                                Gobernación del Estado Yaracuy - San Felipe, Edo. Yaracuy
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>

</body>
</html>
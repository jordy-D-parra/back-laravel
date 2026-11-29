<div style="border:2px solid #1e3c72; padding:20px; margin:20px 0; font-family:'Times New Roman',serif; font-size:11pt; line-height:1.5; color:#1a1a1a; background:#fff;">

    <p style="text-align:right; font-weight:bold; color:#1e3c72; margin:0 0 16px 0;">
        San Felipe, {{ $data['fecha'] }}
    </p>

    <h2 style="text-align:center; font-size:14pt; font-weight:bold; color:#1e3c72; text-transform:uppercase; letter-spacing:2px; border-top:2px solid #1e3c72; border-bottom:2px solid #1e3c72; padding:6px 20px; margin:0 auto 20px; width:auto;">
        Informe Técnico y Acta de Entrega
    </h2>

    <p style="text-align:justify; margin:0 0 12px 0;">
        Mediante el presente, se hace entrega a la <strong>{{ $data['institucion'] }}</strong>,
        un equipo ({{ str_pad($data['cantidad'] ?? 1, 2, '0', STR_PAD_LEFT) }}) perteneciente a
        la coordinación de <strong>{{ $data['departamento'] }}</strong>, con las siguientes características:
    </p>

    <ul style="margin:0 0 16px 20px; padding:0;">
        @foreach($data['items'] as $item)
            <li style="margin-bottom:4px;">
                {{ $item['nombre'] ?? 'CPU' }} MARCA: {{ $item['marca'] }}
                MODELO: {{ $item['modelo'] }}
                <strong>SERIAL: {{ $item['serial'] }}</strong>
            </li>
        @endforeach
    </ul>

    <p style="text-align:justify; margin:0 0 20px 0;">
        <strong>Trabajo Realizado:</strong> {{ $data['trabajo_realizado'] }}
    </p>

    <table style="width:100%; border-collapse:collapse; margin-top:40px;">
        <tr>
            <td style="width:50%; text-align:center; padding:0 20px; vertical-align:bottom;">
                <div style="border-top:1.3px solid #000; width:100%; margin-bottom:6px;"></div>
                <div style="font-weight:bold; font-size:10pt; color:#1e3c72; text-transform:uppercase;">
                    {{ $data['responsable_entrega'] }}
                </div>
                <div style="font-size:9pt; color:#555; text-transform:uppercase;">
                    {{ $data['responsable_entrega_cargo'] }}
                </div>
                <div style="font-size:9pt; font-weight:bold; color:#1e3c72; letter-spacing:2px; margin-top:6px;">
                    ENTREGA
                </div>
            </td>
            <td style="width:50%; text-align:center; padding:0 20px; vertical-align:bottom;">
                <div style="border-top:1.3px solid #000; width:100%; margin-bottom:6px;"></div>
                <div style="font-weight:bold; font-size:10pt; color:#1e3c72; text-transform:uppercase;">
                    {{ $data['responsable_recibe'] }}
                </div>
                <div style="font-size:9pt; color:#555; text-transform:uppercase;">
                    {{ $data['responsable_recibe_cargo'] }}
                </div>
                <div style="font-size:9pt; font-weight:bold; color:#1e3c72; letter-spacing:2px; margin-top:6px;">
                    RESPONSABLE
                </div>
            </td>
        </tr>
    </table>
</div>
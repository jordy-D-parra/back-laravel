{{-- emails/acta-entrega-prestamo.blade.php --}}
<div style="border:2px solid #1e3c72; padding:20px; margin:20px 0; font-family:'Times New Roman',serif; font-size:11pt; line-height:1.5; color:#1a1a1a; background:#fff;">

    {{-- TÍTULO --}}
    <h2 style="text-align:center; font-size:14pt; font-weight:bold; color:#1e3c72; text-transform:uppercase; letter-spacing:2px; border-top:2px solid #1e3c72; border-bottom:2px solid #1e3c72; padding:6px 20px; display:inline-block; margin:0 auto 20px; width:auto;">
        Acta de Entrega Préstamo
    </h2>

    {{-- FECHA --}}
    <p style="text-align:right; font-weight:bold; color:#1e3c72; margin:0 0 20px 0;">
        San Felipe, {{ $data['fecha'] }}
    </p>

    {{-- CUERPO --}}
    <p style="text-align:justify; margin:0 0 12px 0;">
        Quien suscribe, <strong>Ing. María Yánez</strong>, Director de Informática de la
        Gobernación del Estado Yaracuy, por medio de la presente, se hace entrega en
        calidad de préstamo, al <strong>{{ $data['institucion'] }}</strong> los equipos
        con las siguientes características:
    </p>

    {{-- ITEMS --}}
    <ul style="margin:0 0 20px 20px; padding:0;">
        @foreach($data['items'] as $item)
            <li style="margin-bottom:4px;">
                {{ $item['nombre'] }}@if(!empty($item['serial'])) — Serial: {{ $item['serial'] }}@endif
                @if(($item['cantidad'] ?? 1) > 1) (Cant: {{ $item['cantidad'] }})@endif
            </li>
        @endforeach
    </ul>

    {{-- TABLA DE FIRMAS --}}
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
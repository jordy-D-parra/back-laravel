<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acta de Retiro - {{ $data['numero_acta'] }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 2.5cm 2.5cm 2.5cm 2.5cm; /* Márgenes formales de 2.5cm */
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #000;
        }

        /* Encabezado Formal */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            text-align: center;
        }
        .header-table td {
            vertical-align: middle;
        }
        .header-table .td-logo {
            width: 20%;
        }
        .header-table .td-logo img {
            height: 55px;
        }
        .header-table .td-center {
            width: 60%;
        }
        .header-table .titulo-pais {
            font-size: 10pt;
            font-weight: bold;
        }
        .header-table .titulo-gobierno {
            font-size: 11pt;
            font-weight: bold;
        }
        .header-table .titulo-depto {
            font-size: 10pt;
            font-weight: bold;
        }

        /* Título del Acta */
        .titulo-acta {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 30px 0;
            text-decoration: underline;
        }

        /* Fecha y Número */
        .meta-info {
            width: 100%;
            margin-bottom: 25px;
            font-size: 11pt;
        }
        .meta-info table {
            width: 100%;
        }
        .meta-info .td-right {
            text-align: right;
        }

        /* Cuerpo del Texto */
        .cuerpo {
            text-align: justify;
            margin-bottom: 20px;
            font-size: 11pt;
        }

        /* Tabla de Items */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 10.5pt;
        }
        .items-table th, .items-table td {
            border: 1px solid #000;
            padding: 6px 8px;
            text-align: left;
        }
        .items-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-align: center;
        }
        .items-table .text-center {
            text-align: center;
        }

        /* Compromiso */
        .compromiso {
            text-align: justify;
            margin-bottom: 50px;
            font-size: 11pt;
        }

        /* Firmas */
        .firmas-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 60px;
        }
        .firmas-table td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 20px;
        }
        .firmas-table .linea {
            border-top: 1px solid #000;
            width: 80%;
            margin: 0 auto 5px auto;
        }
        .firmas-table .nombre {
            font-weight: bold;
            font-size: 10pt;
            text-transform: uppercase;
        }
        .firmas-table .cargo {
            font-size: 9pt;
            text-transform: uppercase;
        }
        .firmas-table .rol {
            font-size: 9pt;
            font-weight: bold;
            margin-top: 10px;
            text-transform: uppercase;
        }

        /* Footer */
        .footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8pt;
            color: #555;
            border-top: 1px solid #ccc;
            padding-top: 5px;
        }
    </style>
</head>
<body>

    {{-- HEADER --}}
    <table class="header-table">
        <tr>
            <td class="td-logo">
                <img src="{{ public_path('images/gobierno.jpeg') }}" alt="Gobierno">
            </td>
            <td class="td-center">
                <div class="titulo-pais">REPÚBLICA BOLIVARIANA DE VENEZUELA</div>
                <div class="titulo-gobierno">GOBERNACIÓN DEL ESTADO YARACUY</div>
                <div class="titulo-depto">DIRECCIÓN DE INFORMÁTICA</div>
            </td>
            <td class="td-logo">
                <img src="{{ public_path('images/escudo-yaracuy.jpeg') }}" alt="Escudo">
            </td>
        </tr>
    </table>

    {{-- TÍTULO --}}
    <div class="titulo-acta">
        ACTA DE RETIRO
    </div>

    {{-- NÚMERO Y FECHA --}}
    <div class="meta-info">
        <table>
            <tr>
                <td class="td-left"><strong>Nº {{ $data['numero_acta'] }}</strong></td>
                <td class="td-right">San Felipe, {{ $data['fecha'] }}</td>
            </tr>
        </table>
    </div>

    {{-- CUERPO --}}
    <div class="cuerpo">
        Quien suscribe, <strong>{{ $data['encargado_nombre'] }}</strong>,
        en su carácter de <strong>{{ $data['encargado_cargo'] }}</strong>
        de la Dirección de Informática de la Gobernación del Estado Yaracuy, hace constar que el/la ciudadano(a)
        <strong>{{ $data['responsable_nombre'] }}</strong>,
        titular de la Cédula de Identidad <strong>{{ $data['responsable_documento'] }}</strong>,
        en su carácter de <strong>{{ $data['responsable_cargo'] }}</strong>
        de la entidad <strong>{{ $data['institucion'] }}</strong>,
        ha retirado los siguientes equipos, cuyas características se detallan a continuación:
    </div>

    {{-- TABLA DE ITEMS --}}
    @if(!empty($data['items']))
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 20%;">Tipo</th>
                <th style="width: 65%;">Descripción</th>
                <th style="width: 15%;">Cantidad</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data['items'] as $item)
            <tr>
                <td class="text-center">{{ ucfirst($item['tipo_item']) }}</td>
                <td>{{ $item['descripcion'] }}</td>
                <td class="text-center">{{ $item['cantidad'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    {{-- COMPROMISO --}}
    <div class="compromiso">
        El/la responsable arriba mencionado(a) se compromete a hacer uso adecuado
        de los equipos recibidos, así como a devolverlos en las mismas condiciones
        en que fueron entregados, en la fecha acordada. Cualquier daño, pérdida o
        deterioro será responsabilidad del firmante.
    </div>

    {{-- FIRMAS --}}
    <table class="firmas-table">
        <tr>
            <td>
                <div class="linea"></div>
                <div class="nombre">{{ strtoupper($data['encargado_nombre']) }}</div>
                <div class="cargo">{{ strtoupper($data['encargado_cargo']) }}</div>
                <div class="rol">ENTREGA</div>
            </td>
            <td>
                <div class="linea"></div>
                <div class="nombre">{{ strtoupper($data['responsable_nombre']) }}</div>
                <div class="cargo">{{ strtoupper($data['responsable_cargo']) }}</div>
                <div class="rol">RECIBE</div>
            </td>
        </tr>
    </table>

    {{-- FOOTER --}}
    <div class="footer">
        Documento generado por el Sistema de Gestión de Inventario Tecnológico - Gobernación del Estado Yaracuy
    </div>

</body>
</html>
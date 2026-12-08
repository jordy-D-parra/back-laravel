<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Informe Técnico y Acta de Entrega - {{ $data['numero_acta'] }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 2.5cm;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #000;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            text-align: center;
        }
        .header-table td { vertical-align: middle; }
        .header-table .td-logo { width: 20%; }
        .header-table .td-logo img { height: 55px; }
        .header-table .td-center { width: 60%; }
        .header-table .titulo-pais { font-size: 10pt; font-weight: bold; }
        .header-table .titulo-gobierno { font-size: 11pt; font-weight: bold; }
        .header-table .titulo-depto { font-size: 10pt; font-weight: bold; }

        .titulo-acta {
            text-align: center;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 30px 0;
            text-decoration: underline;
        }

        .cuerpo {
            text-align: justify;
            margin-bottom: 20px;
            font-size: 11pt;
        }

        .datos-equipo {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 10.5pt;
        }
        .datos-equipo td {
            padding: 5px 8px;
            border: none;
            vertical-align: top;
        }
        .datos-equipo .label {
            font-weight: bold;
            width: 100px;
        }

        .trabajo-realizado {
            text-align: justify;
            margin: 20px 0 50px 0;
            font-size: 11pt;
        }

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
        INFORME TÉCNICO Y ACTA DE ENTREGA
    </div>

    {{-- CUERPO --}}
    <div class="cuerpo">
        Mediante el presente, se hace entrega a la <strong>{{ strtoupper($data['institucion']) }}</strong>,
        un equipo (01) perteneciente a la misma, con las siguientes características:
    </div>

    {{-- DATOS DEL EQUIPO --}}
    <table class="datos-equipo">
        <tr>
            <td class="label">EQUIPO:</td>
            <td>{{ $data['items'][0]['nombre'] ?? 'No especificado' }}</td>
        </tr>
        <tr>
            <td class="label">MARCA:</td>
            <td>{{ $data['items'][0]['marca'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">MODELO:</td>
            <td>{{ $data['items'][0]['modelo'] ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="label">SERIAL:</td>
            <td><strong>{{ $data['items'][0]['serial'] ?? 'N/A' }}</strong></td>
        </tr>
    </table>

    {{-- TRABAJO REALIZADO --}}
    <div class="trabajo-realizado">
        <strong>Trabajo Realizado:</strong> {{ $data['trabajo_realizado'] ?? 'Mantenimiento preventivo y correctivo.' }}
    </div>

    {{-- FIRMAS --}}
    <table class="firmas-table">
        <tr>
            <td>
                <div class="linea"></div>
                <div class="nombre">{{ strtoupper($data['responsable_entrega']) }}</div>
                <div class="cargo">{{ strtoupper($data['responsable_entrega_cargo']) }}</div>
                <div class="rol">ENTREGA</div>
            </td>
            <td>
                <div class="linea"></div>
                <div class="nombre">{{ strtoupper($data['responsable_recibe']) }}</div>
                <div class="cargo">{{ strtoupper($data['responsable_recibe_cargo']) }}</div>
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
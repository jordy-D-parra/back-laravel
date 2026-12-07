<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }} - {{ $record->codigo ?? ('PRES-' . $record->id) }}</title>
    <style>
        @page {
            size: letter portrait;
            margin: 1.8cm 2cm 2.2cm 2cm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            font-size: 9.2pt;
            color: #1f2937;
            line-height: 1.45;
            background: #ffffff;
        }

        /* ============ HEADER INSTITUCIONAL ============ */
        .doc-header {
            width: 100%;
            border-bottom: 1.5px solid #c98a8e;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .doc-header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .doc-header-table td {
            vertical-align: middle;
        }

        .header-logos {
            width: 80%;
        }

        .header-logos img {
            max-height: 60px;
            width: auto;
            vertical-align: middle;
            margin-right: 100px;
            margin-left: 100px;
        }

        .header-org {
            width: 42%;
            border-left: 1px solid #d1d5db;
            padding-left: 12px;
            font-size: 8pt;
            line-height: 1.3;
            color: #4b5563;
        }

        .header-org strong {
            color: #111827;
            font-size: 8.3pt;
        }

        /* ============ FECHA Y TÍTULO ============ */
        .date-line {
            text-align: right;
            font-size: 9.2pt;
            color: #374151;
            margin-bottom: 14px;
        }

        .title-block {
            text-align: center;
            margin-bottom: 14px;
        }

        .title-block h1 {
            display: inline-block;
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            letter-spacing: 0.4px;
            color: #111827;
        }

        .title-code {
            font-size: 8.5pt;
            color: #4b5563;
            margin-top: 3px;
        }

        /* ============ BARRA DE CONTROL DEL DOCUMENTO ============ */
        .doc-meta-bar {
            width: 100%;
            border-collapse: collapse;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            background-color: #f9fafb;
            font-size: 7.6pt;
            color: #4b5563;
            margin-bottom: 14px;
        }

        .doc-meta-bar td {
            padding: 4px 8px;
            vertical-align: top;
        }

        .doc-meta-bar .right {
            text-align: right;
        }

        .doc-meta-bar strong {
            color: #1f2937;
        }

        /* ============ SECCIONES ============ */
        .section-heading {
            font-size: 8.8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111827;
            border-bottom: 1px solid #9ca3af;
            padding-bottom: 3px;
            margin-top: 14px;
            margin-bottom: 8px;
            page-break-after: avoid;
        }

        /* ============ TABLAS DE DATOS ============ */
        .info-grid {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.6pt;
            margin-bottom: 4px;
            page-break-inside: avoid;
        }

        .info-grid td {
            border: 1px solid #cbd5e1;
            padding: 5px 8px;
            vertical-align: top;
        }

        .info-grid .field-label {
            width: 21%;
            font-size: 7.4pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #374151;
            background-color: #f3f4f6;
        }

        .info-grid .field-value {
            width: 29%;
            color: #111827;
        }

        .info-grid .muted {
            color: #6b7280;
            font-style: italic;
        }

        .status-tag {
            display: inline-block;
            padding: 1.5px 7px;
            border-radius: 3px;
            font-size: 7.2pt;
            font-weight: bold;
            text-transform: uppercase;
            color: #ffffff;
        }

        /* ============ TABLA DE ÍTEMS Y EXTENSIONES ============ */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.4pt;
            margin-top: 4px;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th {
            background-color: #e5e7eb;
            color: #111827;
            font-size: 7.3pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 8px;
            border: 1px solid #9ca3af;
        }

        .data-table td {
            padding: 6px 8px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            color: #111827;
        }

        .data-table .center {
            text-align: center;
        }

        .kind-pill {
            display: inline-block;
            padding: 1px 6px;
            font-size: 6.9pt;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #9ca3af;
            border-radius: 2px;
            background-color: #f9fafb;
            color: #374151;
        }

        /* ============ PÁRRAFOS / NOTAS ============ */
        .text-block {
            border: 1px solid #cbd5e1;
            background-color: #fcfcfd;
            padding: 8px 10px;
            font-size: 8.6pt;
            color: #1f2937;
            line-height: 1.45;
            white-space: pre-line;
            word-break: break-word;
            page-break-inside: avoid;
        }

        .text-block.empty {
            color: #6b7280;
            font-style: italic;
        }

        /* ============ FIRMAS ============ */
        .signatures-section {
            margin-top: 22px;
            width: 100%;
            page-break-inside: avoid;
        }

        .signatures-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signatures-table th {
            width: 50%;
            background-color: #e5e7eb;
            color: #111827;
            border: 1px solid #6b7280;
            padding: 6px 8px;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
        }

        .signatures-table td {
            border: 1px solid #6b7280;
            padding: 46px 10px 8px 10px;
            text-align: center;
            vertical-align: bottom;
            font-size: 8pt;
            line-height: 1.35;
        }

        .signer-name {
            font-weight: bold;
            text-transform: uppercase;
            color: #111827;
        }

        .signer-role {
            font-size: 7.5pt;
            text-transform: uppercase;
            color: #4b5563;
            margin-top: 1px;
        }

        /* ============ PIE DE PÁGINA ============ */
        .doc-footer {
            margin-top: 20px;
            padding-top: 8px;
            border-top: 1px solid #d1d5db;
            text-align: center;
            font-size: 7.3pt;
            line-height: 1.35;
            color: #6b7280;
            page-break-inside: avoid;
        }

        .doc-footer strong {
            color: #374151;
        }

        .doc-footer-code {
            font-size: 6.5pt;
            color: #9ca3af;
            margin-top: 2px;
        }
    </style>
</head>
<body>
    @php
        $codigoPrestamo = $record->codigo ?? ('PRES-' . $record->id);
        $fechaBase = !empty($record->fecha_prestamo)
            ? \Carbon\Carbon::parse($record->fecha_prestamo)->locale('es')
            : now()->locale('es');

        $receptor = $record->responsableReceptor;
        $emisor = $record->responsableEmisor;
        $estado = strtolower($record->estado ?? 'pendiente');
        $estaVencido = $record->esta_vencido ?? false;

        $colorEstado = match(true) {
            $estaVencido            => '#991b1b',
            $estado === 'pendiente' => '#92400e',
            $estado === 'aprobado'  => '#1e40af',
            $estado === 'entregado' => '#166534',
            $estado === 'extendido' => '#5b21b6',
            $estado === 'devuelto'  => '#374151',
            $estado === 'cancelado' => '#4b5563',
            $estado === 'rechazado' => '#991b1b',
            default                 => '#1f2937',
        };

        $estadoLabel = $estaVencido ? 'Vencido' : ucfirst($estado);
        $tituloDocumento = mb_strtoupper($titulo ?? 'Ficha Técnica de Préstamo', 'UTF-8');
    @endphp

    {{-- Encabezado institucional --}}
    <div class="doc-header">
        <table class="doc-header-table">
            <tr>
                <td class="header-logos">
                    @if(file_exists(public_path('images/gobierno.jpeg')))
                        <img src="{{ public_path('images/gobierno.jpeg') }}" alt="República Bolivariana de Venezuela">
                    @endif
                    @if(file_exists(public_path('images/escudo-yaracuy.jpeg')))
                        <img src="{{ public_path('images/escudo-yaracuy.jpeg') }}" alt="Gobernación del Estado Yaracuy">
                    @endif
                </td>
                <td class="header-org">
                    <div>República Bolivariana de Venezuela</div>
                    <div>Gobernación del Estado Yaracuy</div>
                    <div><strong>Dirección de Informática</strong></div>
                </td>
            </tr>
        </table>
    </div>

    <div class="date-line">
        San Felipe, {{ $fechaBase->translatedFormat('d \d\e F \d\e Y') }}
    </div>

    <div class="title-block">
        <h1>{{ $tituloDocumento }}</h1>
        <div class="title-code">{{ $codigoPrestamo }}</div>
    </div>

    <table class="doc-meta-bar">
        <tr>
            <td><strong>Documento:</strong> FICHA-PRES-{{ str_pad($record->id, 6, '0', STR_PAD_LEFT) }}</td>
            <td class="right"><strong>Generado:</strong> {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>Generado por:</strong> {{ auth()->user()->nombre_completo ?? auth()->user()->usuario ?? 'Sistema' }}</td>
            <td class="right"><strong>Hash:</strong> {{ strtoupper(substr(sha1($record->id . '|' . $codigoPrestamo . '|' . now()->timestamp), 0, 10)) }}</td>
        </tr>
    </table>

    {{-- Datos generales --}}
    <div class="section-heading">Datos Generales del Préstamo</div>
    <table class="info-grid">
        <tr>
            <td class="field-label">Código</td>
            <td class="field-value"><strong>{{ $codigoPrestamo }}</strong></td>
            <td class="field-label">Estado</td>
            <td class="field-value">
                <span class="status-tag" style="background-color: {{ $colorEstado }};">{{ $estadoLabel }}</span>
            </td>
        </tr>
        <tr>
            <td class="field-label">Tipo de Préstamo</td>
            <td class="field-value">{{ ucfirst($record->tipo_prestamo ?? 'equipo') }}</td>
            <td class="field-label">Fecha de Préstamo</td>
            <td class="field-value">
                {{ $record->fecha_prestamo ? \Carbon\Carbon::parse($record->fecha_prestamo)->format('d/m/Y') : 'No registrada' }}
            </td>
        </tr>
        <tr>
            <td class="field-label">Devolución Esperada</td>
            <td class="field-value">
                {{ $record->fecha_devolucion_esperada ? \Carbon\Carbon::parse($record->fecha_devolucion_esperada)->format('d/m/Y') : 'No definida' }}
            </td>
            <td class="field-label">Devolución Real</td>
            <td class="field-value {{ $record->fecha_devolucion_real ? '' : 'muted' }}">
                {{ $record->fecha_devolucion_real ? \Carbon\Carbon::parse($record->fecha_devolucion_real)->format('d/m/Y') : 'Pendiente' }}
            </td>
        </tr>
        @if(!empty($record->solicitud_id))
        <tr>
            <td class="field-label">Solicitud Asociada</td>
            <td class="field-value">SOL-{{ str_pad($record->solicitud_id, 6, '0', STR_PAD_LEFT) }}</td>
            <td class="field-label">Estado Solicitud</td>
            <td class="field-value {{ $record->solicitud?->estado_solicitud ? '' : 'muted' }}">
                {{ $record->solicitud?->estado_solicitud ? ucfirst($record->solicitud->estado_solicitud) : 'Sin solicitud asociada' }}
            </td>
        </tr>
        @endif
        @if(!empty($record->total_extensiones) && $record->total_extensiones > 0)
        <tr>
            <td class="field-label">Extensiones</td>
            <td class="field-value">{{ $record->total_extensiones }}</td>
            <td class="field-label">Tiene Extensión</td>
            <td class="field-value">{{ $record->tiene_extension ? 'Sí' : 'No' }}</td>
        </tr>
        @endif
    </table>

    {{-- Destino y responsables --}}
    <div class="section-heading">Destino y Responsables</div>
    <table class="info-grid">
        <tr>
            <td class="field-label">Dependencia / Ente</td>
            <td class="field-value" colspan="3">{{ $record->destino_nombre ?? 'No especificado' }}</td>
        </tr>
        <tr>
            <td class="field-label">Responsable Receptor</td>
            <td class="field-value {{ $receptor ? '' : 'muted' }}">{{ $receptor?->nombre ?? 'Sin responsable asignado' }}</td>
            <td class="field-label">Cargo</td>
            <td class="field-value {{ ($receptor && $receptor->cargo) ? '' : 'muted' }}">{{ $receptor?->cargo ?: 'No especificado' }}</td>
        </tr>
        @if($receptor)
        <tr>
            <td class="field-label">Documento / C.I.</td>
            <td class="field-value {{ $receptor->documento ? '' : 'muted' }}">{{ $receptor->documento ?: 'No registrado' }}</td>
            <td class="field-label">Contacto</td>
            <td class="field-value {{ ($receptor->telefono || $receptor->email) ? '' : 'muted' }}">
                @if($receptor->telefono) Tel: {{ $receptor->telefono }} @endif
                @if($receptor->telefono && $receptor->email) | @endif
                @if($receptor->email) Correo: {{ $receptor->email }} @endif
                @if(!$receptor->telefono && !$receptor->email) Sin datos de contacto @endif
            </td>
        </tr>
        @endif
        <tr>
            <td class="field-label">Responsable Emisor</td>
            <td class="field-value {{ $emisor ? '' : 'muted' }}">{{ $emisor?->nombre ?? 'Departamento de Informática' }}</td>
            <td class="field-label">Cargo</td>
            <td class="field-value {{ ($emisor && $emisor->cargo) ? '' : 'muted' }}">{{ $emisor?->cargo ?: 'Dirección de Informática' }}</td>
        </tr>
    </table>

    {{-- Ítems prestados --}}
    <div class="section-heading">Ítems Prestados ({{ $record->detalles?->count() ?? 0 }})</div>
    @if($record->detalles && $record->detalles->count() > 0)
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 13%;">Tipo</th>
                    <th style="width: 45%;">Descripción / Serial</th>
                    <th style="width: 10%;" class="center">Cant.</th>
                    <th style="width: 16%;">Estado Entrega</th>
                    <th style="width: 16%;">Estado Devol.</th>
                </tr>
            </thead>
            <tbody>
                @foreach($record->detalles as $item)
                    @php
                        $esActivo = str_contains($item->prestable_type ?? '', 'Activo');
                        $descripcion = $item->nombre_item ?? 'Ítem';
                        $estadoEntrega = $item->estado_entrega ?: '—';
                        $estadoDevolucion = $item->estado_devolucion ?: 'Pendiente';
                    @endphp
                    <tr>
                        <td><span class="kind-pill">{{ $esActivo ? 'Activo' : 'Componente' }}</span></td>
                        <td>{{ $descripcion }}</td>
                        <td class="center">{{ $item->cantidad ?? 1 }}</td>
                        <td>{{ $estadoEntrega }}</td>
                        <td>{{ $estadoDevolucion }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="text-block empty">Este préstamo no tiene ítems registrados.</div>
    @endif

    {{-- Observaciones --}}
    <div class="section-heading">Observaciones</div>
    <div class="text-block {{ empty($record->observaciones) ? 'empty' : '' }}">
        {{ $record->observaciones ?: 'Sin observaciones registradas.' }}
    </div>

    {{-- Condiciones --}}
    @if(!empty($record->condiciones))
        <div class="section-heading">Condiciones del Préstamo</div>
        <div class="text-block">{{ $record->condiciones }}</div>
    @endif

    {{-- Historial de extensiones --}}
    @if($record->extensiones && $record->extensiones->count() > 0)
        <div class="section-heading">Historial de Extensiones</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 15%;">Tipo</th>
                    <th style="width: 20%;">Fecha Anterior</th>
                    <th style="width: 20%;">Fecha Nueva</th>
                    <th style="width: 25%;">Motivo</th>
                    <th style="width: 20%;">Aprobado por</th>
                </tr>
            </thead>
            <tbody>
                @foreach($record->extensiones as $ext)
                <tr>
                    <td>{{ ucfirst($ext->tipo ?? '—') }}</td>
                    <td>{{ $ext->fecha_anterior ? \Carbon\Carbon::parse($ext->fecha_anterior)->format('d/m/Y') : '—' }}</td>
                    <td>{{ $ext->fecha_nueva ? \Carbon\Carbon::parse($ext->fecha_nueva)->format('d/m/Y') : '—' }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($ext->motivo ?? '—', 60) }}</td>
                    <td>{{ $ext->aprobadoPor?->nombre_completo ?? $ext->aprobadoPor?->usuario ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Firmas --}}
    <div class="signatures-section">
        <table class="signatures-table">
            <thead>
                <tr>
                    <th>ENTREGA:</th>
                    <th>RESPONSABLE:</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="signer-name">{{ strtoupper($emisor?->nombre ?? 'Departamento de Informática') }}</div>
                        <div class="signer-role">{{ strtoupper($emisor?->cargo ?? 'Dirección de Informática') }}</div>
                    </td>
                    <td>
                        <div class="signer-name">{{ strtoupper($receptor?->nombre ?? 'Responsable') }}</div>
                        <div class="signer-role">{{ strtoupper($receptor?->cargo ?? 'Receptor') }}</div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Pie de página --}}
    <div class="doc-footer">
        <div>
            <strong>Dirección del Palacio de Gobierno:</strong> Avenida 6, entre calles 9 y 10, frente a la Plaza Bolívar.
        </div>
        <div>
            <strong>Teléfonos:</strong> 0254-2320992 | 0412-3065480
        </div>
        <div class="doc-footer-code">
            FICHA-PRES-{{ str_pad($record->id, 6, '0', STR_PAD_LEFT) }} &middot; Generado el {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>
</body>
</html>
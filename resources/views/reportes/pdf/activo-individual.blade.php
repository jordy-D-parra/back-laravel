<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $titulo }} - {{ $record->serial }}</title>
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

        /* ============ TABLA DE ÍTEMS ============ */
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

        /* ============ BOTONES (solo en pantalla) ============ */
        .btn-print {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 999;
            background: #1e3c72;
            color: #fff;
            border: none;
            padding: 10px 24px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-print:hover {
            background: #2a5298;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 60, 114, 0.3);
        }
        .btn-print svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2; }
        .btn-cerrar {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 999;
            background: #6c757d;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-cerrar:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }
        @media print {
            .btn-print, .btn-cerrar { display: none !important; }
        }
    </style>
</head>
<body>

   
    @php
        $codigoActivo = 'ACT-' . str_pad($record->id, 6, '0', STR_PAD_LEFT);
        $fechaBase = now()->locale('es');

        $estatusDesc = $record->estatus?->descripcion ?? 'Sin estatus';
        $estado = strtolower($estatusDesc);

        $colorEstado = match(true) {
            str_contains($estado, 'disponible')  => '#166534',
            str_contains($estado, 'prestado')    => '#92400e',
            str_contains($estado, 'reparacion')  => '#991b1b',
            str_contains($estado, 'bodega')      => '#4b5563',
            str_contains($estado, 'desechado')   => '#7f1d1d',
            default                              => '#1f2937',
        };

        $marcaNombre = $record->modelo?->marca?->nombre ?? '—';
        $modeloNombre = $record->modelo?->nombre ?? '—';
        $categoriaNombre = $record->modelo?->categoria?->nombre ?? '—';

        $institucion = $record->institucion;
        $depto = $record->departamento;
        $resp = $record->responsable;

        $ubicacionGeografica = 'No especificada';
        if ($institucion) {
            $partes = [];
            if ($institucion->parroquia) $partes[] = $institucion->parroquia->nombre;
            if ($institucion->municipio) $partes[] = $institucion->municipio->nombre;
            if ($institucion->estado)    $partes[] = $institucion->estado->nombre;
            if (count($partes)) $ubicacionGeografica = implode(', ', $partes);
        }

        $tituloDocumento = mb_strtoupper($titulo ?? 'Ficha Técnica de Activo', 'UTF-8');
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
        <div class="title-code">{{ $record->serial }}</div>
    </div>

    <table class="doc-meta-bar">
        <tr>
            <td><strong>Documento:</strong> FICHA-ACT-{{ str_pad($record->id, 6, '0', STR_PAD_LEFT) }}</td>
            <td class="right"><strong>Generado:</strong> {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
        <tr>
            <td><strong>Generado por:</strong> {{ auth()->user()->nombre_completo ?? auth()->user()->usuario ?? 'Sistema' }}</td>
            <td class="right"><strong>Hash:</strong> {{ strtoupper(substr(sha1($record->id . '|' . $record->serial . '|' . now()->timestamp), 0, 10)) }}</td>
        </tr>
    </table>

    {{-- Datos generales --}}
    <div class="section-heading">Datos Generales del Activo</div>
    <table class="info-grid">
        <tr>
            <td class="field-label">Serial</td>
            <td class="field-value"><strong>{{ $record->serial }}</strong></td>
            <td class="field-label">Estatus</td>
            <td class="field-value">
                <span class="status-tag" style="background-color: {{ $colorEstado }};">{{ $estatusDesc }}</span>
            </td>
        </tr>
        <tr>
            <td class="field-label">Categoría</td>
            <td class="field-value">{{ $categoriaNombre }}</td>
            <td class="field-label">Marca</td>
            <td class="field-value">{{ $marcaNombre }}</td>
        </tr>
        <tr>
            <td class="field-label">Modelo</td>
            <td class="field-value">{{ $modeloNombre }}</td>
            <td class="field-label">Agrupación</td>
            <td class="field-value {{ empty($record->agrupacion) ? 'muted' : '' }}">
                {{ $record->agrupacion ?: 'Sin agrupación' }}
            </td>
        </tr>
        <tr>
            <td class="field-label">Ubicación</td>
            <td class="field-value {{ empty($record->ubicacion) ? 'muted' : '' }}">
                {{ $record->ubicacion ?: 'No especificada' }}
            </td>
            <td class="field-label">Vida Útil</td>
            <td class="field-value {{ empty($record->vida_util_anos) ? 'muted' : '' }}">
                {{ $record->vida_util_anos ? $record->vida_util_anos . ' años' : 'No especificada' }}
            </td>
        </tr>
        <tr>
            <td class="field-label">Fecha Adquisición</td>
            <td class="field-value {{ empty($record->fecha_adquisicion) ? 'muted' : '' }}">
                {{ $record->fecha_adquisicion ? $record->fecha_adquisicion->format('d/m/Y') : 'No registrada' }}
            </td>
            <td class="field-label">Fin de Garantía</td>
            <td class="field-value {{ empty($record->fecha_fin_garantia) ? 'muted' : '' }}">
                {{ $record->fecha_fin_garantia ? $record->fecha_fin_garantia->format('d/m/Y') : 'No registrada' }}
                @if($record->fecha_fin_garantia)
                    @if($record->fecha_fin_garantia->isPast())
                        <span class="kind-pill" style="background:#fee2e2; color:#991b1b; border-color:#ef4444;">Vencida</span>
                    @else
                        <span class="kind-pill" style="background:#ecfdf5; color:#065f46; border-color:#10b981;">Vigente</span>
                    @endif
                @endif
            </td>
        </tr>
    </table>

    {{-- Ubicación y responsabilidad --}}
    <div class="section-heading">Ubicación y Responsabilidad</div>
    <table class="info-grid">
        <tr>
            <td class="field-label">Institución</td>
            <td class="field-value" colspan="3">
                {{ $institucion?->nombre ?? 'No especificada' }}
            </td>
        </tr>
        <tr>
            <td class="field-label">Departamento</td>
            <td class="field-value {{ $depto ? '' : 'muted' }}">
                {{ $depto?->nombre ?? 'Sin departamento asignado' }}
            </td>
            <td class="field-label">Ubicación Geográfica</td>
            <td class="field-value {{ $ubicacionGeografica === 'No especificada' ? 'muted' : '' }}">
                {{ $ubicacionGeografica }}
            </td>
        </tr>
        <tr>
            <td class="field-label">Responsable</td>
            <td class="field-value {{ $resp ? '' : 'muted' }}">
                {{ $resp?->nombre ?? 'Sin responsable asignado' }}
            </td>
            <td class="field-label">Cargo</td>
            <td class="field-value {{ ($resp && $resp->cargo) ? '' : 'muted' }}">
                {{ $resp?->cargo ?: 'No especificado' }}
            </td>
        </tr>
        @if($resp)
        <tr>
            <td class="field-label">Documento</td>
            <td class="field-value {{ $resp->documento ? '' : 'muted' }}">
                {{ $resp->documento ?: 'No registrado' }}
            </td>
            <td class="field-label">Contacto</td>
            <td class="field-value {{ ($resp->telefono || $resp->email) ? '' : 'muted' }}">
                @if($resp->telefono) Tel: {{ $resp->telefono }} @endif
                @if($resp->telefono && $resp->email) | @endif
                @if($resp->email) Correo: {{ $resp->email }} @endif
                @if(!$resp->telefono && !$resp->email) Sin datos de contacto @endif
            </td>
        </tr>
        @endif
    </table>

    {{-- Componentes instalados --}}
    <div class="section-heading">Componentes Instalados ({{ $record->componentes->count() }})</div>
    @if($record->componentes->count() > 0)
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 18%;">Tipo</th>
                    <th style="width: 14%;">Marca</th>
                    <th style="width: 16%;">Modelo</th>
                    <th style="width: 16%;">Serial</th>
                    <th style="width: 12%;">Capacidad</th>
                    <th style="width: 12%;">Estado</th>
                    <th style="width: 12%;">Ubicación</th>
                </tr>
            </thead>
            <tbody>
                @foreach($record->componentes as $comp)
                    @php
                        $estadoComp = match($comp->estado) {
                            'instalado'     => 'Instalado',
                            'en_bodega'     => 'En Bodega',
                            'prestado'      => 'Prestado',
                            'en_reparacion' => 'En Reparación',
                            'desechado'     => 'Desechado',
                            default         => ucfirst($comp->estado),
                        };
                    @endphp
                    <tr>
                        <td><strong>{{ $comp->tipo }}</strong></td>
                        <td>{{ $comp->marca ?? '—' }}</td>
                        <td>{{ $comp->modelo ?? '—' }}</td>
                        <td>{{ $comp->serial ?? '—' }}</td>
                        <td>{{ $comp->capacidad ?? '—' }}</td>
                        <td><span class="kind-pill">{{ $estadoComp }}</span></td>
                        <td>{{ $comp->ubicacion ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <div class="text-block empty">Este activo no tiene componentes instalados registrados.</div>
    @endif

    {{-- Observaciones --}}
    <div class="section-heading">Observaciones</div>
    <div class="text-block {{ empty($record->observaciones) ? 'empty' : '' }}">
        {{ $record->observaciones ?: 'Sin observaciones registradas.' }}
    </div>

    {{-- Firmas --}}
    <div class="signatures-section">
        <table class="signatures-table">
            <thead>
                <tr>
                    <th>ELABORA:</th>
                    <th>REVISA:</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="signer-name">DEPARTAMENTO DE INFORMÁTICA</div>
                        <div class="signer-role">ELABORADO POR</div>
                    </td>
                    <td>
                        <div class="signer-name">SUPERVISOR</div>
                        <div class="signer-role">GOBERNACIÓN DEL ESTADO YARACUY</div>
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
            FICHA-ACT-{{ str_pad($record->id, 6, '0', STR_PAD_LEFT) }} &middot; Generado el {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>
</body>
</html>
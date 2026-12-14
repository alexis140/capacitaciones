<?php

namespace App\Services;

use App\Models\Capacitacion;
use App\Models\Colaborador;
use App\Models\Diploma;
use App\Models\Evidencia;
use App\Models\Inscripcion;
use App\Models\Instructor;
use App\Models\TipoFormacion;
use Illuminate\Http\Request;
use ZipArchive;

class ReporteExportService
{
    public function make(string $type, Request $request): array
    {
        $from = $request->input('fecha_desde');
        $to = $request->input('fecha_hasta');
        $dateFilter = fn ($query, string $column) => $query
            ->when($from, fn ($q) => $q->whereDate($column, '>=', $from))
            ->when($to, fn ($q) => $q->whereDate($column, '<=', $to));

        if (in_array($type, ['general', 'colaborador'], true)) {
            $people = Colaborador::query()
                ->when($type === 'colaborador', fn ($q) => $q->whereKey($request->integer('colaborador_id')))
                ->with(['inscripciones' => fn ($q) => $dateFilter(
                    $q->where('estado', 'completado')->with('capacitacion:id,nombre'),
                    'fecha_finalizacion'
                )->orderBy('fecha_finalizacion')->orderBy('id')])
                ->orderBy('apellidos')->orderBy('nombre')->get();

            $rows = [];
            foreach ($people as $person) {
                foreach ($person->inscripciones as $index => $inscripcion) {
                    $rows[] = [
                        $person->nombre_completo, $index + 1, $inscripcion->capacitacion?->nombre ?? '',
                        $inscripcion->fecha_finalizacion?->format('d/m/Y') ?? '', $inscripcion->horas,
                    ];
                }
                if ($type === 'colaborador') {
                    if ($person->inscripciones->isEmpty()) {
                        $rows[] = [$person->nombre_completo, '', 'Sin formación completada', '', 0];
                    }
                    $rows[] = [$person->nombre_completo, '', 'TOTAL', '', $person->inscripciones->sum('horas')];
                }
            }
            if ($type === 'general') {
                $year = $from ? substr($from, 0, 4) : ($to ? substr($to, 0, 4) : now('America/El_Salvador')->year);
                if ($from && $to && substr($to, 0, 4) !== (string) $year) {
                    $year .= ' – '.substr($to, 0, 4);
                }
                return ['Año '.$year,
                    ['Docente', 'N°', 'Nombre de capacitación/curso/taller', 'Fecha de realización', 'N° de Horas'], $rows];
            }
            return ['Informe de capacitaciones - '.now()->year,
                ['Colaborador', 'N.', 'Capacitación / curso / taller', 'Fecha real de finalización', 'Horas'], $rows];
        }
        switch ($type) {
            case 'categoria':
                $query = Capacitacion::query()->join('categorias', 'categorias.id', '=', 'capacitaciones.categoria_id');
                $dateFilter($query, 'capacitaciones.fecha_inicio');
                $rows = $query->select('categorias.nombre')
                    ->selectRaw('COUNT(capacitaciones.id) AS total_capacitaciones, COALESCE(SUM(capacitaciones.horas), 0) AS total_horas')
                    ->groupBy('categorias.id', 'categorias.nombre')->orderBy('categorias.nombre')->get()
                    ->map(fn ($row) => [$row->nombre, $row->total_capacitaciones, $row->total_horas])->all();
                return ['Capacitaciones por área de formación', ['Área de formación', 'Capacitaciones', 'Horas'], $rows];

            case 'instructor':
                $query = Instructor::query()->withCount(['capacitaciones' => fn ($q) => $dateFilter($q, 'fecha_inicio')])
                    ->withSum(['capacitaciones as total_horas' => fn ($q) => $dateFilter($q, 'fecha_inicio')], 'horas')
                    ->orderBy('nombre');
                $rows = $query->get()->map(fn ($row) => [$row->nombre_completo ?: trim($row->nombre.' '.$row->apellidos), $row->capacitaciones_count, $row->total_horas ?? 0])->all();
                return ['Capacitaciones por facilitador', ['Facilitador', 'Capacitaciones', 'Horas'], $rows];

            case 'tipo_formacion':
                $rows = TipoFormacion::query()
                    ->withCount(['capacitaciones' => fn ($q) => $dateFilter($q, 'fecha_inicio')])
                    ->withSum(['capacitaciones as total_horas' => fn ($q) => $dateFilter($q, 'fecha_inicio')], 'horas')
                    ->orderBy('nombre')->get()
                    ->map(fn ($row) => [$row->nombre, $row->capacitaciones_count, $row->total_horas ?? 0])->all();
                return ['Capacitaciones por tipo de formación', ['Tipo de formación', 'Capacitaciones', 'Horas'], $rows];

            case 'horas':
                $query = Inscripcion::query()->join('colaboradores', 'colaboradores.id', '=', 'inscripciones.colaborador_id');
                $dateFilter($query, 'inscripciones.fecha');
                $rows = $query->select('colaboradores.nombre', 'colaboradores.apellidos')
                    ->selectRaw('COALESCE(SUM(inscripciones.horas), 0) AS total_horas, COUNT(inscripciones.id) AS total_capacitaciones')
                    ->groupBy('colaboradores.id', 'colaboradores.nombre', 'colaboradores.apellidos')
                    ->orderByDesc('total_horas')->get()
                    ->map(fn ($row) => [trim($row->nombre.' '.$row->apellidos), $row->total_horas, $row->total_capacitaciones])->all();
                return ['Horas de capacitación por colaborador', ['Colaborador', 'Horas inscritas', 'Capacitaciones'], $rows];

            case 'diplomas':
                $query = Diploma::query()->join('colaboradores', 'colaboradores.id', '=', 'diplomas.colaborador_id')
                    ->leftJoin('capacitaciones', 'capacitaciones.id', '=', 'diplomas.capacitacion_id');
                $dateFilter($query, 'diplomas.fecha_recepcion');
                $rows = $query->select('colaboradores.nombre', 'colaboradores.apellidos')
                    ->addSelect('capacitaciones.nombre as capacitacion_nombre', 'diplomas.tipo', 'diplomas.fecha_recepcion')
                    ->orderBy('colaboradores.apellidos')->orderBy('colaboradores.nombre')->get()
                    ->map(fn ($row) => [trim($row->nombre.' '.$row->apellidos), $row->capacitacion_nombre ?? '', ucfirst($row->tipo), $row->fecha_recepcion])->all();
                return ['Diplomas y certificados', ['Colaborador', 'Capacitación', 'Tipo', 'Fecha de recepción'], $rows];

            case 'faltantes':
            case 'en_proceso':
            case 'completas':
                $state = ['faltantes' => 'faltante', 'en_proceso' => 'en_proceso', 'completas' => 'completo'][$type];
                $query = Capacitacion::with(['categoria', 'instructor'])->where('estado', $state);
                $dateFilter($query, 'fecha_inicio');
                $rows = $query->orderBy('fecha_inicio')->get()->map(fn ($row) => [
                    $row->nombre, $row->categoria?->nombre ?? '', $row->instructor?->nombre_completo ?? '',
                    $row->fecha_inicio?->format('Y-m-d') ?? '', $row->fecha_fin?->format('Y-m-d') ?? '', $row->horas,
                ])->all();
                return ['Capacitaciones '.str_replace('_', ' ', $type), ['Capacitación', 'Área de formación', 'Facilitador', 'Inicio', 'Fin', 'Horas'], $rows];

            default:
                abort(404, 'El reporte solicitado no existe.');
        }
    }

    public function xlsx(array $report, bool $general = false): string
    {
        if (!class_exists(ZipArchive::class)) {
            abort(500, 'El servidor PHP necesita la extensión ZIP para generar Excel.');
        }

        [$title, $headers, $rows] = $report;
        $chart = $general ? null : $this->chartData($headers, $rows);
        $logo = null;
        $last = $this->columnName(count($headers));
        $columns = '';
        foreach ($headers as $i => $header) {
            $length = mb_strlen($header);
            foreach ($rows as $row) $length = max($length, mb_strlen((string)($row[$i] ?? '')));
            $width = min(58,max(16,$length+4));
            if (count($headers) === 2 && $i===0) $width=max(54,$width);
            if ($general) $width = [28, 6, 76, 30, 16][$i];
            $n=$i+1;
            $columns .= '<col min="'.$n.'" max="'.$n.'" width="'.$width.'" customWidth="1"/>';
        }
        $matrix = [
            ['ITCHA   /   DIRECCIÓN ACADÉMICA'],
            [$title],
            ['Instituto Tecnológico de Chalatenango   ·   '.now()->format('d/m/Y H:i')],
            $headers,
            ...$rows,
        ];
        $merges = ['A1:'.$last.'1', 'A2:'.$last.'2', 'A3:'.$last.'3'];
        if ($general) {
            $matrix = [[$title], $headers, ...$rows];
            $merges = ['A1:E1'];
            for ($start = 2, $end = count($matrix); $start < $end; $start = $next) {
                for ($next = $start + 1; $next < $end && $matrix[$next][1] !== 1; $next++) {
                    $matrix[$next][0] = '';
                }
                if ($next > $start + 1) {
                    $merges[] = 'A'.($start + 1).':A'.$next;
                }
            }
        }
        $sheetRows = '';
        foreach ($matrix as $rowIndex => $row) {
            $style = $rowIndex < 4 ? $rowIndex+1 : 5+($rowIndex%2);
            if ($general) $style = $rowIndex === 0 ? 7 : ($rowIndex === 1 ? 8 : 9);
            $cells = '';
            foreach (array_values($row) as $columnIndex => $value) {
                $cellStyle = $general && $rowIndex > 1 && $columnIndex === 2 ? 10 : $style;
                $ref = $this->columnName($columnIndex + 1).($rowIndex + 1);
                if (is_numeric($value) && $value !== '') {
                    $cells .= '<c s="'.$cellStyle.'" r="'.$ref.'"><v>'.(float) $value.'</v></c>';
                } else {
                    $text = htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
                    $cells .= '<c s="'.$cellStyle.'" r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }
            $height = [23,36,25,28][$rowIndex] ?? null;
            if ($general) $height = $rowIndex === 0 ? 30 : 22;
            $size = $height ? ' ht="'.$height.'" customHeight="1"' : '';
            $sheetRows .= '<row'.$size.' r="'.($rowIndex + 1).'">'.$cells.'</row>';
        }
        $hasDrawing = $logo !== null || $chart !== null;
        $drawingElement = $hasDrawing ? '<drawing r:id="rId1"/>' : '';
        $headerRow = $general ? 2 : 4;
        $mergeXml = '<mergeCells count="'.count($merges).'">';
        foreach ($merges as $ref) {
            $mergeXml .= '<mergeCell ref="'.$ref.'"/>';
        }
        $mergeXml .= '</mergeCells>';
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheetViews><sheetView showGridLines="0" workbookViewId="0"><pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>'.$columns.'</cols><sheetData>'.$sheetRows.'</sheetData>'.($general ? '' : '<autoFilter ref="A4:'.$last.(4+count($rows)).'"/>').$mergeXml.'<pageMargins left="0.35" right="0.35" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'.$drawingElement.'</worksheet>';

        $path = tempnam(sys_get_temp_dir(), 'itcha-xlsx-');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            abort(500, 'No se pudo preparar el archivo Excel.');
        }
        $contentTypes = '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>';
        if ($logo !== null) {
            $contentTypes .= '<Default Extension="jpg" ContentType="image/jpeg"/>';
        }
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        if ($hasDrawing) {
            $contentTypes .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
        }
        if ($chart !== null) {
            $contentTypes .= '<Override PartName="/xl/charts/chart1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawingml.chart+xml"/>';
        }
        $zip->addFromString('[Content_Types].xml', $contentTypes.'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Reporte" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="6"><font><sz val="11"/><color rgb="FF183247"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFD25A"/><name val="Calibri"/></font><font><b/><sz val="18"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="20"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="6"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF102A43"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF126569"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEDF4F6"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="11"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyAlignment="1" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyAlignment="1" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="4" borderId="0" xfId="0" applyAlignment="1" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="3" fillId="3" borderId="0" xfId="0" applyAlignment="1" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="5" borderId="0" xfId="0" applyAlignment="1" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="4" borderId="0" xfId="0" applyAlignment="1" applyFont="1" applyFill="1"><alignment vertical="center" wrapText="1"/></xf><xf fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf><xf fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf><xf fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        if ($hasDrawing) {
            $chartRow = count($rows) + 6;
            $chartRelId = $logo !== null ? 'rId2' : 'rId1';
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/></Relationships>');
            $zip->addFromString('xl/drawings/drawing1.xml', $this->drawingXml($logo !== null, $chart !== null, $chartRow, $chartRelId));
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $this->drawingRelationshipsXml($logo !== null, $chart !== null, $chartRelId));
            if ($logo !== null) {
                $zip->addFromString('xl/media/itcha-logo.jpg', $logo);
            }
            if ($chart !== null) {
                $zip->addFromString('xl/charts/chart1.xml', $this->chartXml($chart));
            }
        }
        $zip->close();
        $contents = file_get_contents($path);
        @unlink($path);
        return $contents ?: '';
    }

    private function chartData(array $headers, array $rows): ?array
    {
        if (!$rows || !$headers) {
            return null;
        }

        $numericCounts = [];
        foreach ($rows as $row) {
            foreach (array_slice($row, 1, null, true) as $index => $value) {
                if (is_numeric($value)) {
                    $numericCounts[$index] = ($numericCounts[$index] ?? 0) + 1;
                }
            }
        }

        $metricIndex = null;
        if ($numericCounts) {
            arsort($numericCounts);
            $metricIndex = array_key_first($numericCounts);
        }

        $metric = $metricIndex === null ? 'Registros' : (string) ($headers[$metricIndex] ?? 'Total');
        $points = [];
        foreach ($rows as $row) {
            $label = trim((string) ($row[0] ?? '')) ?: 'Sin nombre';
            $value = $metricIndex === null
                ? 1
                : (is_numeric($row[$metricIndex] ?? null) ? (float) $row[$metricIndex] : 0);
            $points[$label] = ($points[$label] ?? 0) + $value;
        }

        arsort($points);
        $points = array_slice($points, 0, 12, true);

        return [
            'metric' => $metric,
            'labels' => array_keys($points),
            'values' => array_values($points),
        ];
    }

    private function logoJpeg(): ?string
    {
        if (!function_exists('imagecreatefrompng')) {
            return null;
        }

        $logoPath = realpath(base_path('../frontend/public/itcha-logo.png'))
            ?: realpath(public_path('itcha-logo.png'));
        if (!$logoPath) {
            return null;
        }

        $source = @imagecreatefrompng($logoPath);
        if (!$source) {
            return null;
        }

        $canvas = imagecreatetruecolor(180, 180);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $scale = 180 / max($sourceWidth, $sourceHeight);
        $width = (int) round($sourceWidth * $scale);
        $height = (int) round($sourceHeight * $scale);
        imagecopyresampled($canvas, $source, intdiv(180 - $width, 2), intdiv(180 - $height, 2), 0, 0, $width, $height, $sourceWidth, $sourceHeight);

        ob_start();
        imagejpeg($canvas, null, 82);
        $jpeg = ob_get_clean();
        imagedestroy($canvas);
        imagedestroy($source);

        return is_string($jpeg) && str_starts_with($jpeg, "\xFF\xD8") ? $jpeg : null;
    }

    private function drawingXml(bool $hasLogo, bool $hasChart, int $chartRow, string $chartRelId): string
    {
        $drawing = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart">';

        if ($hasLogo) {
            $drawing .= '<xdr:oneCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:ext cx="914400" cy="914400"/><xdr:pic><xdr:nvPicPr><xdr:cNvPr id="1" name="Logo ITCHA"/><xdr:cNvPicPr/></xdr:nvPicPr><xdr:blipFill><a:blip r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill><xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="914400" cy="914400"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:oneCellAnchor>';
        }

        if ($hasChart) {
            $chartId = $hasLogo ? 2 : 1;
            $drawing .= '<xdr:twoCellAnchor><xdr:from><xdr:col>0</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>'.$chartRow.'</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:from><xdr:to><xdr:col>3</xdr:col><xdr:colOff>0</xdr:colOff><xdr:row>'.($chartRow + 18).'</xdr:row><xdr:rowOff>0</xdr:rowOff></xdr:to><xdr:graphicFrame macro=""><xdr:nvGraphicFramePr><xdr:cNvPr id="'.$chartId.'" name="Gráfico del reporte"/><xdr:cNvGraphicFramePr/></xdr:nvGraphicFramePr><xdr:xfrm><a:off x="0" y="0"/><a:ext cx="0" cy="0"/></xdr:xfrm><a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/chart"><c:chart xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:id="'.$chartRelId.'"/></a:graphicData></a:graphic></xdr:graphicFrame><xdr:clientData/></xdr:twoCellAnchor>';
        }

        return $drawing.'</xdr:wsDr>';
    }

    private function drawingRelationshipsXml(bool $hasLogo, bool $hasChart, string $chartRelId): string
    {
        $relationships = '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        if ($hasLogo) {
            $relationships .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/itcha-logo.jpg"/>';
        }
        if ($hasChart) {
            $relationships .= '<Relationship Id="'.$chartRelId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/chart" Target="../charts/chart1.xml"/>';
        }

        return $relationships.'</Relationships>';
    }

    private function chartXml(array $chart): string
    {
        $escape = fn ($value) => htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $count = count($chart['labels']);
        $categories = '';
        foreach ($chart['labels'] as $index => $label) {
            $categories .= '<c:pt idx="'.$index.'"><c:v>'.$escape($label).'</c:v></c:pt>';
        }
        $values = '';
        foreach ($chart['values'] as $index => $value) {
            $formatted = rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');
            $values .= '<c:pt idx="'.$index.'"><c:v>'.($formatted === '' ? '0' : $formatted).'</c:v></c:pt>';
        }
        $metric = $escape($chart['metric']);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><c:chartSpace xmlns:c="http://schemas.openxmlformats.org/drawingml/2006/chart" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><c:chart><c:title><c:tx><c:rich><a:bodyPr/><a:lstStyle/><a:p><a:pPr><a:defRPr lang="es-SV" sz="1400"/></a:pPr><a:r><a:rPr lang="es-SV" sz="1400" b="1"/><a:t>'.$metric.'</a:t></a:r><a:endParaRPr lang="es-SV"/></a:p></c:rich></c:tx><c:overlay val="0"/></c:title><c:autoTitleDeleted val="0"/><c:plotArea><c:layout/><c:barChart><c:barDir val="bar"/><c:grouping val="clustered"/><c:varyColors val="0"/><c:ser><c:idx val="0"/><c:order val="0"/><c:tx><c:v>'.$metric.'</c:v></c:tx><c:spPr><a:solidFill><a:srgbClr val="174A7E"/></a:solidFill><a:ln><a:noFill/></a:ln></c:spPr><c:cat><c:strLit><c:ptCount val="'.$count.'"/>'.$categories.'</c:strLit></c:cat><c:val><c:numLit><c:formatCode>General</c:formatCode><c:ptCount val="'.$count.'"/>'.$values.'</c:numLit></c:val><c:smooth val="0"/></c:ser><c:gapWidth val="55"/><c:overlap val="0"/><c:axId val="10"/><c:axId val="20"/></c:barChart><c:catAx><c:axId val="10"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="l"/><c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/><c:crossAx val="20"/><c:crosses val="autoZero"/><c:auto val="1"/><c:lblAlgn val="ctr"/><c:lblOffset val="100"/></c:catAx><c:valAx><c:axId val="20"/><c:scaling><c:orientation val="minMax"/></c:scaling><c:delete val="0"/><c:axPos val="b"/><c:majorGridlines/><c:numFmt formatCode="General" sourceLinked="1"/><c:majorTickMark val="none"/><c:minorTickMark val="none"/><c:tickLblPos val="nextTo"/><c:crossAx val="10"/><c:crosses val="autoZero"/><c:crossBetween val="between"/></c:valAx></c:plotArea><c:plotVisOnly val="1"/><c:dispBlanksAs val="gap"/><c:showDLblsOverMax val="0"/></c:chart><c:printSettings><c:headerFooter/><c:pageMargins b="0.75" l="0.7" r="0.7" t="0.75" header="0.3" footer="0.3"/><c:pageSetup/></c:printSettings></c:chartSpace>';
    }

    public function pdf(array $report): string
    {
        [$title, $headers, $rows] = $report;
        $chart = $this->chartData($headers, $rows);
        $logo = $this->logoJpeg();
        $widths = array_map(fn ($h) => match ($h) {
            'Horas', 'Valor' => 65, 'Inicio', 'Fin', 'Fecha', 'Estado', 'Tipo' => 90,
            'Capacitación', 'Indicador', 'Observaciones' => 230, default => 145,
        }, $headers);
        $total = array_sum($widths);
        $widths = array_map(fn ($w) => (int) floor(770 * $w / $total), $widths);
        $widths[count($widths)-1] += 770 - array_sum($widths);
        $ink = '0.055 0.14 0.24';
        $teal = '0.04 0.40 0.43';
        $paper = '0.95 0.97 0.98';
        $rect = fn ($x,$y,$w,$h,$color) => "q $color rg $x $y $w $h re f Q\n";
        $heading = function () use ($title,$logo,$rect,$ink) {
            $s = $rect(0,487,842,108,$ink).$rect(36,487,56,4,'0.98 0.75 0.17');
            if ($logo) $s .= "q 56 0 0 56 750 515 cm /Logo Do Q\n";
            $s .= $this->pdfText('ITCHA   /   DIRECCIÓN ACADÉMICA',36,561,10,'0.98 0.81 0.40');
            $titleLines = explode("\n",wordwrap($title,62,"\n",true));
            foreach ($titleLines as $i=>$line) $s .= $this->pdfText($line,36,531-$i*21,19,'1 1 1');
            return $s;
        };
        $tableHead = function ($y) use ($headers,$widths,$rect,$ink) {
            $s = $rect(36,$y-24,770,24,$ink);
            $x = 36;
            foreach ($headers as $i=>$label) {
                $s .= $this->pdfText($label,$x+8,$y-16,9,'1 1 1');
                $x += $widths[$i];
            }
            return $s;
        };
        $content = $heading();
        $y = 463;
        if ($chart) {
            $content .= $this->pdfText('Resumen gráfico',36,$y,15,$ink);
            $content .= $this->pdfText($chart['metric'],350,$y,10,$teal);
            $y -= 19;
            $max = max(1,max($chart['values']));
            foreach (array_slice($chart['labels'],0,5) as $i=>$label) {
                $value = $chart['values'][$i];
                $caption = mb_strimwidth((string)$label,0,52,'…');
                $content .= $this->pdfText($caption,36,$y,9,$ink);
                $content .= $rect(350,$y,330,7,$paper).$rect(350,$y,round(330*$value/$max),7,$i%2 ? '0.16 0.34 0.52' : $teal);
                $content .= $this->pdfText((string)$value,697,$y,9,$ink);
                $y -= 16;
            }
            $y -= 9;
        }
        $content .= $tableHead($y);
        $y -= 24;
        $pages = [];
        if (!$rows) $content .= $this->pdfText('Sin registros para los filtros seleccionados.',44,$y-24,11,$ink);
        foreach ($rows as $n=>$row) {
            $cells = [];
            foreach ($widths as $i=>$w) {
                $text = trim((string)($row[$i] ?? ''));
                $limit = max(6,(int)(($w-16)/7));
                $lines = [];
                foreach (preg_split('/\s+/u',$text) as $word) {
                    while (mb_strlen($word)>$limit) {
                        $lines[] = mb_substr($word,0,$limit);
                        $word = mb_substr($word,$limit);
                    }
                    $last = array_key_last($lines);
                    if ($last !== null && mb_strlen($lines[$last].' '.$word)<=$limit) $lines[$last] .= ' '.$word;
                    else $lines[] = $word;
                }
                $cells[] = $lines;
            }
            $count = max(array_map('count',$cells));
            for ($offset=0; $offset<$count;) {
                if ($y < 70 || ($offset===0 && $count*12+10 > $y-46 && $count*12+10 < 380)) {
                    $pages[]=$content;
                    $content=$heading().$tableHead(465);
                    $y=441;
                }
                $chunk=min($count-$offset,max(1,(int)(($y-46-10)/12)));
                $height=$chunk*12+10;
                if ($n%2===0) $content.=$rect(36,$y-$height,770,$height,$paper);
                $x=36;
                foreach ($cells as $i=>$lines) {
                    foreach (array_slice($lines,$offset,$chunk) as $j=>$line) $content.=$this->pdfText($line,$x+8,$y-14-$j*12,9,$ink);
                    $x+=$widths[$i];
                }
                $offset+=$chunk;
                $y-=$height;
            }
        }
        $pages[]=$content;
        $imageId = $logo !== null ? 4 + (count($pages) * 2) : null;
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pageRefs = [];
        foreach ($pages as $index => $pageLines) {
            $pageId = 4 + ($index * 2);
            $streamId = $pageId + 1;
            $pageRefs[] = $pageId.' 0 R';
            $content = $pageLines;
            $content .= $rect(36,34,770,1,'0.78 0.83 0.85');
            $content .= $this->pdfText('Instituto Tecnológico de Chalatenango   ·   '.now()->format('d/m/Y H:i'),36,19,8,$ink);
            $content .= $this->pdfText('Página '.($index+1).' de '.count($pages),713,19,8,$ink);
            $resources = '<< /Font << /F1 3 0 R >>';
            if ($imageId !== null) {
                $resources .= ' /XObject << /Logo '.$imageId.' 0 R >>';
            }
            $resources .= ' >>';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources '.$resources.' /Contents '.$streamId.' 0 R >>';
            $objects[$streamId] = '<< /Length '.strlen($content).">>\nstream\n".$content."endstream";
        }
        if ($imageId !== null) {
            $objects[$imageId] = '<< /Type /XObject /Subtype /Image /Width 180 /Height 180 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($logo).">>\nstream\n".$logo."\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageRefs).'] /Count '.count($pageRefs).' >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n%ITC\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$object."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxId + 1)."\n0000000000 65535 f \n";
        for ($id = 1; $id <= $maxId; $id++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$id] ?? 0)."\n";
        }
        $pdf .= "trailer\n<< /Size ".($maxId + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";
        return $pdf;
    }

    private function pdfText(string $text, int $x, int $y, int $fontSize, string $color): string
    {
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        $text = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ''], $text);

        return 'BT /F1 '.$fontSize.' Tf '.$color.' rg 1 0 0 1 '.$x.' '.$y.' Tm ('.$text.') Tj ET'."\n";
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }
        return $name;
    }
}

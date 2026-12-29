<?php
declare(strict_types=1);

/**
 * ============================================================
 * HELPER DE PLANTILLAS DE CORREO
 * Proyecto: Patch_BolsaTrabajo
 * Archivo: public_html/backend/modulo/Patch_BolsaTrabajo/includes/plantillas_helper.php
 * ============================================================
 */

/**
 * Claves oficiales permitidas para las plantillas de correo.
 */
function obtenerClavesPlantillasPermitidas(): array
{
    return [
        'positivo',
        'examen_medico',
        'estudio_socioeconomico',
        'aceptado',
        'negativo',
    ];
}

/**
 * Modalidades oficiales permitidas para la gestión de fechas en plantillas.
 */
function obtenerModosFechaPermitidos(): array
{
    return [
        'ninguna',
        'puntual',
        'intervalo',
    ];
}

/**
 * Días de la semana ordenados (clave interna => etiqueta en español).
 */
function obtenerDiasSemanaOrdenados(): array
{
    return [
        'lunes'     => 'Lunes',
        'martes'    => 'Martes',
        'miercoles' => 'Miércoles',
        'jueves'    => 'Jueves',
        'viernes'   => 'Viernes',
        'sabado'    => 'Sábado',
        'domingo'   => 'Domingo',
    ];
}

/**
 * Etiqueta legible para mostrar el tipo de plantilla en registros y UI.
 */
function obtenerEtiquetaPlantillaCorreo(string $clave): string
{
    return match ($clave) {
        'positivo'               => 'Positivo / Cita de Entrevista',
        'examen_medico'          => 'Examen Médico',
        'estudio_socioeconomico' => 'Estudio Socioeconómico',
        'aceptado'               => 'Aceptado / Alta y Papelería',
        'negativo'               => 'Negativo / Descarte',
        default                  => ucwords(str_replace('_', ' ', $clave)),
    };
}

/**
 * Estados oficiales permitidos para patch_postulaciones.
 */
function obtenerEstadosPostulacionPermitidos(): array
{
    return [
        'nueva',
        'en_proceso',
        'entrevista',
        'examen_medico',
        'estudio_socioeconomico',
        'aceptado',
        'descartado',
    ];
}

/**
 * Normaliza y valida la clave de un día de la semana.
 */
function normalizarClaveDiaSemana(string $dia): string
{
    $limpio = mb_strtolower(trim($dia), 'UTF-8');
    $mapa = [
        'lunes'     => 'lunes',
        'martes'    => 'martes',
        'miercoles' => 'miercoles',
        'miércoles' => 'miercoles',
        'jueves'    => 'jueves',
        'viernes'   => 'viernes',
        'sabado'    => 'sabado',
        'sábado'    => 'sabado',
        'domingo'   => 'domingo',
    ];
    return $mapa[$limpio] ?? '';
}

/**
 * Convierte una hora HH:MM a minutos desde medianoche.
 */
function horaAMinutos(string $hora): ?int
{
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $hora)) {
        return null;
    }
    [$h, $m] = explode(':', $hora);
    return ((int)$h * 60) + (int)$m;
}

/**
 * Valida y normaliza una configuración de intervalos (array o JSON string).
 * Retorna ['ok' => bool, 'error' => string, 'datos' => ['intervalos' => [...]]].
 */
function normalizarConfiguracionIntervalos($raw, bool $estricto = false): array
{
    if ($raw === null || $raw === '') {
        if ($estricto) {
            return [
                'ok'    => false,
                'error' => 'Debes configurar al menos un intervalo de atención con días y horarios.',
                'datos' => ['intervalos' => []],
            ];
        }
        return [
            'ok'    => true,
            'error' => '',
            'datos' => ['intervalos' => []],
        ];
    }

    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return [
                'ok'    => false,
                'error' => 'La configuración de intervalos no tiene un formato JSON válido.',
                'datos' => ['intervalos' => []],
            ];
        }
    } elseif (is_array($raw)) {
        $decoded = $raw;
    } else {
        return [
            'ok'    => false,
            'error' => 'La configuración de intervalos no tiene una estructura válida.',
            'datos' => ['intervalos' => []],
        ];
    }

    $listaRaw = $decoded['intervalos'] ?? null;
    if (!is_array($listaRaw)) {
        return [
            'ok'    => false,
            'error' => 'La configuración de intervalos debe incluir la lista "intervalos".',
            'datos' => ['intervalos' => []],
        ];
    }

    if (empty($listaRaw)) {
        if ($estricto) {
            return [
                'ok'    => false,
                'error' => 'Debes agregar al menos un intervalo de atención.',
                'datos' => ['intervalos' => []],
            ];
        }
        return [
            'ok'    => true,
            'error' => '',
            'datos' => ['intervalos' => []],
        ];
    }

    $ordenDias = array_keys(obtenerDiasSemanaOrdenados());
    $intervalosNormalizados = [];

    foreach ($listaRaw as $indice => $intervalo) {
        $num = $indice + 1;
        if (!is_array($intervalo)) {
            return [
                'ok'    => false,
                'error' => "El intervalo #{$num} no tiene una estructura válida.",
                'datos' => ['intervalos' => []],
            ];
        }

        // Validar días
        $diasRaw = $intervalo['dias'] ?? [];
        if (!is_array($diasRaw) || empty($diasRaw)) {
            return [
                'ok'    => false,
                'error' => "El intervalo #{$num} debe tener al menos un día seleccionado.",
                'datos' => ['intervalos' => []],
            ];
        }

        $diasSet = [];
        foreach ($diasRaw as $diaItem) {
            $claveDia = normalizarClaveDiaSemana((string)$diaItem);
            if ($claveDia === '') {
                return [
                    'ok'    => false,
                    'error' => "El intervalo #{$num} contiene un día no válido.",
                    'datos' => ['intervalos' => []],
                ];
            }
            $diasSet[$claveDia] = true;
        }

        // Ordenar días de lunes a domingo
        $diasOrdenados = [];
        foreach ($ordenDias as $dClave) {
            if (isset($diasSet[$dClave])) {
                $diasOrdenados[] = $dClave;
            }
        }

        if (empty($diasOrdenados)) {
            return [
                'ok'    => false,
                'error' => "El intervalo #{$num} debe tener al menos un día válido.",
                'datos' => ['intervalos' => []],
            ];
        }

        // Validar bloques horarios
        $horariosRaw = $intervalo['horarios'] ?? [];
        if (!is_array($horariosRaw) || empty($horariosRaw)) {
            return [
                'ok'    => false,
                'error' => "El intervalo #{$num} debe tener al menos un bloque horario.",
                'datos' => ['intervalos' => []],
            ];
        }

        $horariosNormalizados = [];
        $vistos = [];

        foreach ($horariosRaw as $bIdx => $bloque) {
            $bNum = $bIdx + 1;
            if (!is_array($bloque)) {
                return [
                    'ok'    => false,
                    'error' => "El bloque horario #{$bNum} del intervalo #{$num} no es válido.",
                    'datos' => ['intervalos' => []],
                ];
            }

            $inicio = trim((string)($bloque['inicio'] ?? ''));
            $fin    = trim((string)($bloque['fin'] ?? ''));

            if ($inicio === '' || $fin === '') {
                return [
                    'ok'    => false,
                    'error' => "El bloque horario #{$bNum} del intervalo #{$num} debe incluir hora de inicio y hora de fin.",
                    'datos' => ['intervalos' => []],
                ];
            }

            $minInicio = horaAMinutos($inicio);
            $minFin    = horaAMinutos($fin);

            if ($minInicio === null || $minFin === null) {
                return [
                    'ok'    => false,
                    'error' => "El bloque horario #{$bNum} del intervalo #{$num} debe usar formato de 24 horas (HH:MM).",
                    'datos' => ['intervalos' => []],
                ];
            }

            if ($minFin <= $minInicio) {
                return [
                    'ok'    => false,
                    'error' => "En el intervalo #{$num}, la hora final ({$fin}) debe ser posterior a la hora inicial ({$inicio}).",
                    'datos' => ['intervalos' => []],
                ];
            }

            $llave = $inicio . '-' . $fin;
            if (isset($vistos[$llave])) {
                return [
                    'ok'    => false,
                    'error' => "En el intervalo #{$num} hay un bloque horario duplicado ({$inicio} a {$fin}).",
                    'datos' => ['intervalos' => []],
                ];
            }
            $vistos[$llave] = true;

            $horariosNormalizados[] = [
                'inicio'     => $inicio,
                'fin'        => $fin,
                'min_inicio' => $minInicio,
                'min_fin'    => $minFin,
            ];
        }

        // Ordenar cronológicamente y validar que no se traslapen dentro del mismo intervalo
        usort($horariosNormalizados, static fn($a, $b) => $a['min_inicio'] <=> $b['min_inicio']);

        $cantidadBloques = count($horariosNormalizados);
        for ($i = 1; $i < $cantidadBloques; $i++) {
            $anterior = $horariosNormalizados[$i - 1];
            $actual   = $horariosNormalizados[$i];
            if ($actual['min_inicio'] < $anterior['min_fin']) {
                return [
                    'ok'    => false,
                    'error' => "En el intervalo #{$num} los horarios {$anterior['inicio']} a {$anterior['fin']} y {$actual['inicio']} a {$actual['fin']} se traslapan.",
                    'datos' => ['intervalos' => []],
                ];
            }
        }

        $bloquesLimpios = array_map(
            static fn($b) => ['inicio' => $b['inicio'], 'fin' => $b['fin']],
            $horariosNormalizados
        );

        $intervalosNormalizados[] = [
            'dias'     => $diasOrdenados,
            'horarios' => $bloquesLimpios,
        ];
    }

    return [
        'ok'    => true,
        'error' => '',
        'datos' => ['intervalos' => $intervalosNormalizados],
    ];
}

/**
 * Valida una fecha en formato YYYY-MM-DD.
 */
function validarFechaISO(string $fecha): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
        return false;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    return $dt !== false && $dt->format('Y-m-d') === $fecha;
}

/**
 * Valida un período calendario contra una configuración normalizada de intervalos.
 */
function validarPeriodoIntervalos(string $fechaInicio, string $fechaFin, array $configIntervalos): array
{
    $fechaInicio = trim($fechaInicio);
    $fechaFin    = trim($fechaFin);

    if ($fechaInicio === '' || $fechaFin === '') {
        return [
            'ok'                  => false,
            'error'               => 'Debes indicar tanto la fecha inicial como la fecha final del período.',
            'advertencias'        => [],
            'dias_sin_ocurrencia' => [],
            'dias_en_periodo'     => [],
        ];
    }

    if (!validarFechaISO($fechaInicio) || !validarFechaISO($fechaFin)) {
        return [
            'ok'                  => false,
            'error'               => 'Las fechas del período deben tener un formato válido (AAAA-MM-DD).',
            'advertencias'        => [],
            'dias_sin_ocurrencia' => [],
            'dias_en_periodo'     => [],
        ];
    }

    $dtInicio = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicio);
    $dtFin    = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFin);

    if ($dtInicio > $dtFin) {
        return [
            'ok'                  => false,
            'error'               => 'La fecha final no puede ser anterior a la fecha inicial.',
            'advertencias'        => [],
            'dias_sin_ocurrencia' => [],
            'dias_en_periodo'     => [],
        ];
    }

    $mapaNumeroDia = [
        1 => 'lunes',
        2 => 'martes',
        3 => 'miercoles',
        4 => 'jueves',
        5 => 'viernes',
        6 => 'sabado',
        7 => 'domingo',
    ];
    $etiquetasDias = obtenerDiasSemanaOrdenados();

    // Calcular días de la semana presentes en el período (basta recorrer máximo 7 días)
    $diasEnPeriodo = [];
    $cursor = $dtInicio;
    $contador = 0;
    while ($cursor <= $dtFin && $contador < 7) {
        $numIso = (int)$cursor->format('N');
        $diasEnPeriodo[$mapaNumeroDia[$numIso]] = true;
        $cursor = $cursor->modify('+1 day');
        $contador++;
    }

    $intervalos = $configIntervalos['intervalos'] ?? [];
    $diasConfigurados = [];
    $diasSinOcurrencia = [];
    $alMenosUnaOcurrencia = false;

    foreach ($intervalos as $intervalo) {
        foreach (($intervalo['dias'] ?? []) as $dClave) {
            if (!isset($diasConfigurados[$dClave])) {
                $diasConfigurados[$dClave] = true;
                if (isset($diasEnPeriodo[$dClave])) {
                    $alMenosUnaOcurrencia = true;
                } else {
                    $diasSinOcurrencia[] = $etiquetasDias[$dClave] ?? ucfirst($dClave);
                }
            }
        }
    }

    if (!$alMenosUnaOcurrencia) {
        return [
            'ok'                  => false,
            'error'               => 'Ninguno de los días configurados en los intervalos ocurre dentro del período seleccionado.',
            'advertencias'        => [],
            'dias_sin_ocurrencia' => $diasSinOcurrencia,
            'dias_en_periodo'     => array_keys($diasEnPeriodo),
        ];
    }

    $advertencias = [];
    if (!empty($diasSinOcurrencia)) {
        $advertencias[] = 'Los siguientes días no ocurren dentro del período seleccionado: ' . implode(', ', $diasSinOcurrencia) . '.';
    }

    return [
        'ok'                  => true,
        'error'               => '',
        'advertencias'        => $advertencias,
        'dias_sin_ocurrencia' => $diasSinOcurrencia,
        'dias_en_periodo'     => array_keys($diasEnPeriodo),
    ];
}

/**
 * Formatea una lista de días en español natural (ej. "Lunes y martes", "Lunes, martes y jueves").
 */
function formatearListaDiasEspanol(array $dias): string
{
    $mapa = obtenerDiasSemanaOrdenados();
    $labels = [];
    foreach ($dias as $d) {
        $clave = normalizarClaveDiaSemana((string)$d);
        if ($clave !== '' && isset($mapa[$clave])) {
            $labels[] = $mapa[$clave];
        }
    }
    if (empty($labels)) {
        return '';
    }
    if (count($labels) === 1) {
        return $labels[0];
    }
    // Primera letra mayúscula, el resto en minúscula
    $formateados = [$labels[0]];
    $total = count($labels);
    for ($i = 1; $i < $total; $i++) {
        $formateados[] = mb_strtolower($labels[$i], 'UTF-8');
    }
    $ultimo = array_pop($formateados);
    return implode(', ', $formateados) . ' y ' . $ultimo;
}

/**
 * Formatea un período calendario en español legible.
 */
function formatearPeriodoEspanol(string $fechaInicio, string $fechaFin): string
{
    $meses = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
        5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
        9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    $dtInicio = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaInicio);
    $dtFin    = DateTimeImmutable::createFromFormat('!Y-m-d', $fechaFin);
    if (!$dtInicio || !$dtFin) {
        return $fechaInicio . ' al ' . $fechaFin;
    }

    $d1 = (int)$dtInicio->format('j');
    $m1 = (int)$dtInicio->format('n');
    $y1 = (int)$dtInicio->format('Y');

    $d2 = (int)$dtFin->format('j');
    $m2 = (int)$dtFin->format('n');
    $y2 = (int)$dtFin->format('Y');

    if ($fechaInicio === $fechaFin) {
        return "el {$d1} de {$meses[$m1]} de {$y1}";
    }
    if ($y1 === $y2 && $m1 === $m2) {
        return "del {$d1} al {$d2} de {$meses[$m1]} de {$y1}";
    }
    if ($y1 === $y2) {
        return "del {$d1} de {$meses[$m1]} al {$d2} de {$meses[$m2]} de {$y1}";
    }
    return "del {$d1} de {$meses[$m1]} de {$y1} al {$d2} de {$meses[$m2]} de {$y2}";
}

/**
 * Genera el texto legible completo para sustituir {fecha_entrevista} en modalidad "intervalo".
 */
function formatearTextoIntervalos(
    string $fechaInicio,
    string $fechaFin,
    array $configIntervalos,
    string $etiquetaEncabezado = ''
): string {
    $encabezado = $etiquetaEncabezado !== ''
        ? 'DISPONIBILIDAD PARA ' . mb_strtoupper($etiquetaEncabezado, 'UTF-8')
        : 'DISPONIBILIDAD DE ATENCIÓN';

    $periodoTexto = formatearPeriodoEspanol($fechaInicio, $fechaFin);
    $lineas = [
        $encabezado,
        "Período de atención: {$periodoTexto}.",
        '',
        'Horarios disponibles:',
    ];

    foreach (($configIntervalos['intervalos'] ?? []) as $intervalo) {
        $dias = $intervalo['dias'] ?? [];
        $horarios = $intervalo['horarios'] ?? [];
        if (empty($dias) || empty($horarios)) {
            continue;
        }
        $diasTexto = formatearListaDiasEspanol($dias);
        if ($diasTexto === '') {
            continue;
        }
        $lineas[] = $diasTexto . ':';
        foreach ($horarios as $bloque) {
            $inicio = trim((string)($bloque['inicio'] ?? ''));
            $fin    = trim((string)($bloque['fin'] ?? ''));
            if ($inicio !== '' && $fin !== '') {
                $lineas[] = "{$inicio} a {$fin}.";
            }
        }
        $lineas[] = '';
    }

    return trim(implode("\n", $lineas));
}

/**
 * Asegura que la tabla de plantillas de correo y las columnas necesarias existan en la BD.
 */
function asegurarEstructuraPlantillas(mysqli $conn): void
{
    // 1. Tabla de plantillas de correo
    $sqlTabla = "
        CREATE TABLE IF NOT EXISTS patch_plantillas_correo (
            id INT AUTO_INCREMENT PRIMARY KEY,
            clave VARCHAR(50) NOT NULL UNIQUE,
            nombre VARCHAR(100) NOT NULL,
            asunto VARCHAR(255) NOT NULL,
            cuerpo TEXT NOT NULL,
            requiere_fecha TINYINT(1) NOT NULL DEFAULT 0,
            modo_fecha VARCHAR(20) NOT NULL DEFAULT 'ninguna',
            configuracion_intervalos JSON NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    @$conn->query($sqlTabla);

    // Asegurar columna requiere_fecha en tablas existentes
    $resReqFecha = @$conn->query("SHOW COLUMNS FROM patch_plantillas_correo LIKE 'requiere_fecha'");
    if ($resReqFecha && $resReqFecha->num_rows === 0) {
        @$conn->query("ALTER TABLE patch_plantillas_correo ADD COLUMN requiere_fecha TINYINT(1) NOT NULL DEFAULT 0 AFTER cuerpo");
        @$conn->query("UPDATE patch_plantillas_correo SET requiere_fecha = 1 WHERE clave IN ('positivo', 'aceptado')");
    }

    // Asegurar columna modo_fecha en tablas existentes
    $resModoFecha = @$conn->query("SHOW COLUMNS FROM patch_plantillas_correo LIKE 'modo_fecha'");
    if ($resModoFecha && $resModoFecha->num_rows === 0) {
        @$conn->query("ALTER TABLE patch_plantillas_correo ADD COLUMN modo_fecha VARCHAR(20) NOT NULL DEFAULT 'ninguna' AFTER requiere_fecha");
        @$conn->query("UPDATE patch_plantillas_correo SET modo_fecha = 'puntual' WHERE requiere_fecha = 1");
    }

    // Asegurar columna configuracion_intervalos (JSON) en tablas existentes
    $resCfgInt = @$conn->query("SHOW COLUMNS FROM patch_plantillas_correo LIKE 'configuracion_intervalos'");
    if ($resCfgInt && $resCfgInt->num_rows === 0) {
        @$conn->query("ALTER TABLE patch_plantillas_correo ADD COLUMN configuracion_intervalos JSON NULL AFTER modo_fecha");
    }

    $defaultIntervalosExamen = json_encode([
        'intervalos' => [
            [
                'dias'     => ['lunes', 'martes', 'miercoles', 'jueves', 'viernes'],
                'horarios' => [
                    ['inicio' => '08:00', 'fin' => '14:00'],
                ],
            ],
        ],
    ], JSON_UNESCAPED_UNICODE);

    // 2. Insertar plantillas predeterminadas si no existen (sin sobrescribir existentes)
    $plantillasDefault = [
        'positivo' => [
            'nombre'                   => 'Correo Positivo / Cita de Entrevista',
            'requiere_fecha'           => 1,
            'modo_fecha'               => 'puntual',
            'configuracion_intervalos' => null,
            'asunto'                   => 'Seguimiento a tu postulación en Kombitec - Entrevista laboral',
            'cuerpo'                   => "Estimado/a {nombre},

Agradecemos tu interés en formar parte de nuestro equipo para la vacante de {vacante} en {empresa}.

Conforme a lo acordado previamente por llamada telefónica, te confirmamos la fecha y hora de tu entrevista de trabajo:

📅 Cita de entrevista: {fecha_entrevista}

Por favor, responde a este correo confirmando de recibido y tu asistencia a la cita programada. En caso de requerir algún ajuste de horario o tener alguna duda previa, no dudes en responder a este mensaje.

Te deseamos el mayor de los éxitos en este proceso.

Atentamente,
Equipo de Recursos Humanos
{empresa}"
        ],
        'examen_medico' => [
            'nombre'                   => 'Examen Médico',
            'requiere_fecha'           => 1,
            'modo_fecha'               => 'intervalo',
            'configuracion_intervalos' => $defaultIntervalosExamen,
            'asunto'                   => 'Siguiente etapa en tu proceso - Examen médico | {vacante} - {empresa}',
            'cuerpo'                   => "Estimado/a {nombre},

Nos complace informarte que avanzas a la siguiente etapa del proceso de selección para la vacante de {vacante} en {empresa}.

El siguiente paso consiste en realizar tu examen médico laboral. Cuentas con la siguiente disponibilidad para acudir:

{fecha_entrevista}

Por favor preséntate con tu identificación oficial vigente (INE/IFE) y sigue las indicaciones previas que te proporcionamos por teléfono.

Por favor, responde a este correo confirmando de recibido. Si tienes alguna duda sobre la ubicación u horario, quedamos a tus órdenes.

Atentamente,
Equipo de Recursos Humanos
{empresa}"
        ],
        'estudio_socioeconomico' => [
            'nombre'                   => 'Estudio Socioeconómico',
            'requiere_fecha'           => 0,
            'modo_fecha'               => 'ninguna',
            'configuracion_intervalos' => null,
            'asunto'                   => 'Siguiente etapa en tu proceso - Estudio socioeconómico | {vacante} - {empresa}',
            'cuerpo'                   => "Estimado/a {nombre},

Continuamos avanzando con mucho gusto en tu proceso de selección para la vacante de {vacante} en {empresa}.

La siguiente etapa consiste en realizar tu estudio socioeconómico. Por tal motivo, te informamos que compartiremos tus datos de contacto con una empresa externa especializada, quien se pondrá en contacto contigo próximamente para coordinar los detalles.

Te pedimos estar pendiente de tus llamadas y tener a la mano tu identificación oficial, comprobante de domicilio reciente y la documentación de referencias laborales que se te solicite.

Por favor, responde a este correo confirmando de recibido. En caso de cualquier duda, quedamos a tus órdenes.

Atentamente,
Equipo de Recursos Humanos
{empresa}"
        ],
        'aceptado' => [
            'nombre'                   => 'Aceptado / Alta y Firma de Contrato',
            'requiere_fecha'           => 1,
            'modo_fecha'               => 'puntual',
            'configuracion_intervalos' => null,
            'asunto'                   => '¡Felicidades! Has sido seleccionado/a para {vacante} en {empresa}',
            'cuerpo'                   => "Estimado/a {nombre},

¡Muchas felicidades! Nos da mucho gusto informarte que has concluido satisfactoriamente el proceso de selección y has sido seleccionado/a para integrarte a {empresa} en la posición de {vacante}.

Conforme a lo acordado telefónicamente, te esperamos para tu alta y firma de contrato en la siguiente fecha y horario:

📅 Cita para firma de contrato: {fecha_entrevista}

Para agilizar tu ingreso, por favor preséntate con la siguiente papelería en copia (y original para cotejo):
• Acta de nacimiento
• Identificación oficial vigente (INE/IFE)
• CURP (formato actualizado)
• Constancia de Situación Fiscal (RFC) reciente
• Número de Seguridad Social (NSS / IMSS)
• Comprobante de domicilio reciente (no mayor a 3 meses)
• Comprobante del último grado de estudios
• 2 cartas de recomendación laboral o personal
• Carátula bancaria con CLABE interbancaria (para depósito de nómina)
• Fotografías tamaño infantil (según se te haya indicado)

Por favor, responde a este correo confirmando de recibido y tu asistencia para tu incorporación.

¡Bienvenido/a al equipo de {empresa}!

Atentamente,
Equipo de Recursos Humanos
{empresa}"
        ],
        'negativo' => [
            'nombre'                   => 'Correo Negativo / Agradecimiento y Descarte',
            'requiere_fecha'           => 0,
            'modo_fecha'               => 'ninguna',
            'configuracion_intervalos' => null,
            'asunto'                   => 'Agradecimiento por tu interés en Kombitec - Vacante de {vacante}',
            'cuerpo'                   => "Estimado/a {nombre},

Agradecemos sinceramente el tiempo y entusiasmo que dedicaste al postularte para la posición de {vacante} en {empresa}.

Queremos informarte que en esta ocasión hemos decidido continuar el proceso de selección con perfiles que se alinean más estrechamente a los requerimientos técnicos y operativos inmediatos de la vacante.

Conservaremos tu currículum vitae en nuestra base de talento para futuras convocatorias que se adecúen a tu perfil y competencias.

Te deseamos el mejor de los éxitos en tus metas profesionales y personales.

Atentamente,
Equipo de Recursos Humanos
{empresa}"
        ]
    ];

    foreach ($plantillasDefault as $clave => $item) {
        $checkSql = "SELECT id FROM patch_plantillas_correo WHERE clave = ? LIMIT 1";
        if ($stmt = $conn->prepare($checkSql)) {
            $stmt->bind_param('s', $clave);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 0) {
                $reqFecha  = (int)($item['requiere_fecha'] ?? 0);
                $modoFecha = (string)($item['modo_fecha'] ?? ($reqFecha ? 'puntual' : 'ninguna'));
                $cfgJson   = $item['configuracion_intervalos'];
                $insertSql = "INSERT INTO patch_plantillas_correo (clave, nombre, asunto, cuerpo, requiere_fecha, modo_fecha, configuracion_intervalos) VALUES (?, ?, ?, ?, ?, ?, ?)";
                if ($stmtInsert = $conn->prepare($insertSql)) {
                    $stmtInsert->bind_param('ssssiss', $clave, $item['nombre'], $item['asunto'], $item['cuerpo'], $reqFecha, $modoFecha, $cfgJson);
                    @$stmtInsert->execute();
                    $stmtInsert->close();
                }
            }
            $stmt->close();
        }
    }

    // 3. Asegurar columnas de fecha de entrevista y seguimiento en patch_postulaciones
    $columnasDeseadas = [
        'fecha_entrevista'    => 'DATETIME NULL DEFAULT NULL AFTER estado',
        'fecha_ultimo_correo' => 'DATETIME NULL DEFAULT NULL AFTER fecha_entrevista',
        'tipo_ultimo_correo'  => 'VARCHAR(50) NULL DEFAULT NULL AFTER fecha_ultimo_correo'
    ];

    foreach ($columnasDeseadas as $columna => $definicion) {
        $res = @$conn->query("SHOW COLUMNS FROM patch_postulaciones LIKE '{$columna}'");
        if ($res && $res->num_rows === 0) {
            @$conn->query("ALTER TABLE patch_postulaciones ADD COLUMN {$columna} {$definicion}");
        }
    }

    // 4. Asegurar que la columna estado soporte 'examen_medico' y 'estudio_socioeconomico' si es ENUM
    $resEstadoCol = @$conn->query("SHOW COLUMNS FROM patch_postulaciones LIKE 'estado'");
    if ($resEstadoCol && ($colRow = $resEstadoCol->fetch_assoc())) {
        $tipoCol = strtolower((string)($colRow['Type'] ?? ''));
        if (
            str_contains($tipoCol, 'enum') &&
            (!str_contains($tipoCol, 'examen_medico') || !str_contains($tipoCol, 'estudio_socioeconomico'))
        ) {
            @$conn->query(
                "ALTER TABLE patch_postulaciones MODIFY COLUMN estado " .
                "ENUM('nueva','en_proceso','entrevista','examen_medico','estudio_socioeconomico','aceptado','descartado') " .
                "NOT NULL DEFAULT 'nueva'"
            );
        }
    }
}

/**
 * Obtiene todas las plantillas registradas indexadas por clave.
 */
function obtenerPlantillasCorreo(mysqli $conn): array
{
    asegurarEstructuraPlantillas($conn);

    $sql = "SELECT id, clave, nombre, asunto, cuerpo, requiere_fecha, modo_fecha, configuracion_intervalos, updated_at FROM patch_plantillas_correo ORDER BY id ASC";
    $result = $conn->query($sql);
    $plantillas = [];

    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $reqFecha = (int)($row['requiere_fecha'] ?? 0);
            $modo = (string)($row['modo_fecha'] ?? '');
            if (!in_array($modo, obtenerModosFechaPermitidos(), true)) {
                $modo = $reqFecha === 1 ? 'puntual' : 'ninguna';
            }

            $cfgNormalizada = normalizarConfiguracionIntervalos($row['configuracion_intervalos'] ?? null, false);
            $row['requiere_fecha'] = ($modo !== 'ninguna') ? 1 : 0;
            $row['modo_fecha'] = $modo;
            $row['configuracion_intervalos'] = $cfgNormalizada['ok'] ? $cfgNormalizada['datos'] : ['intervalos' => []];

            $plantillas[$row['clave']] = $row;
        }
        $result->free();
    }

    return $plantillas;
}

/**
 * Guarda o actualiza una plantilla de correo.
 * Si $modoFecha es 'intervalo', guarda $configIntervalos como JSON.
 * Si $modoFecha no es 'intervalo', preserva configuracion_intervalos previa en BD.
 */
function guardarPlantillaCorreo(
    mysqli $conn,
    string $clave,
    string $asunto,
    string $cuerpo,
    string $modoFecha = 'ninguna',
    ?array $configIntervalos = null
): bool {
    asegurarEstructuraPlantillas($conn);

    if (!in_array($modoFecha, obtenerModosFechaPermitidos(), true)) {
        $modoFecha = 'ninguna';
    }
    $requiereFechaInt = ($modoFecha !== 'ninguna') ? 1 : 0;

    if ($modoFecha === 'intervalo' && $configIntervalos !== null) {
        $cfgJson = json_encode($configIntervalos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sql = "UPDATE patch_plantillas_correo SET asunto = ?, cuerpo = ?, requiere_fecha = ?, modo_fecha = ?, configuracion_intervalos = ?, updated_at = NOW() WHERE clave = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ssisss', $asunto, $cuerpo, $requiereFechaInt, $modoFecha, $cfgJson, $clave);
    } else {
        // Preserva configuracion_intervalos existente para no sobrescribirla accidentalmente
        $sql = "UPDATE patch_plantillas_correo SET asunto = ?, cuerpo = ?, requiere_fecha = ?, modo_fecha = ?, updated_at = NOW() WHERE clave = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ssiss', $asunto, $cuerpo, $requiereFechaInt, $modoFecha, $clave);
    }

    $ok = $stmt->execute();
    $stmt->close();

    return $ok;
}

<?php
declare(strict_types=1);

require_once __DIR__ . "/../../../../includes/auth.php";
requerirAdminApi();

error_reporting(E_ERROR | E_PARSE);

require_once __DIR__ . "/../../../../includes/config.php";
require_once __DIR__ . "/../../../../includes/correo.php";
require_once __DIR__ . "/../includes/plantillas_helper.php";

header('Content-Type: application/json; charset=utf-8');

function respuestaJSON(bool $ok, string $mensaje = '', $datos = []): void
{
    echo json_encode([
        'ok'      => $ok,
        'mensaje' => $mensaje,
        'datos'   => $datos
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respuestaJSON(false, 'Método HTTP no permitido.');
}

$idPostulacion   = filter_input(INPUT_POST, 'id_postulacion', FILTER_VALIDATE_INT);
$tipoCorreo      = trim((string)($_POST['tipo_correo'] ?? ''));
$modoFechaPost   = trim((string)($_POST['modo_fecha'] ?? ''));
$asunto          = trim((string)($_POST['asunto'] ?? ''));
$cuerpo          = trim((string)($_POST['cuerpo'] ?? ''));
$fechaEntrevista = trim((string)($_POST['fecha_entrevista'] ?? ''));
$fechaInicio     = trim((string)($_POST['fecha_inicio'] ?? ''));
$fechaFin        = trim((string)($_POST['fecha_fin'] ?? ''));
$rawIntervalos   = $_POST['configuracion_intervalos'] ?? null;

if ($idPostulacion === false || $idPostulacion === null || $idPostulacion <= 0) {
    respuestaJSON(false, 'El identificador de la postulación no es válido.');
}

$tiposPermitidos = obtenerClavesPlantillasPermitidas();
if (!in_array($tipoCorreo, $tiposPermitidos, true)) {
    respuestaJSON(false, 'El tipo de correo especificado no es válido.');
}

if ($asunto === '') {
    respuestaJSON(false, 'El asunto del correo no puede estar vacío.');
}

if ($cuerpo === '') {
    respuestaJSON(false, 'El cuerpo del correo no puede estar vacío.');
}

// Asegurar estructura de BD
asegurarEstructuraPlantillas($conn);

// Consultar la modalidad real configurada en la plantilla de la BD
$modoFecha = 'ninguna';
$stmtModo = $conn->prepare("SELECT modo_fecha, requiere_fecha FROM patch_plantillas_correo WHERE clave = ? LIMIT 1");
if ($stmtModo) {
    $stmtModo->bind_param('s', $tipoCorreo);
    $stmtModo->execute();
    $resModo = $stmtModo->get_result();
    if ($rowModo = ($resModo ? $resModo->fetch_assoc() : null)) {
        $modoDB = (string)($rowModo['modo_fecha'] ?? '');
        if (in_array($modoDB, obtenerModosFechaPermitidos(), true)) {
            $modoFecha = $modoDB;
        } else {
            $modoFecha = ((int)($rowModo['requiere_fecha'] ?? 0) === 1) ? 'puntual' : 'ninguna';
        }
    }
    $stmtModo->close();
}

// Si el cliente envió explícitamente una modalidad válida y coincide, la respetamos
if ($modoFechaPost !== '' && in_array($modoFechaPost, obtenerModosFechaPermitidos(), true)) {
    $modoFecha = $modoFechaPost;
}

// Validar estrictamente modalidad "intervalo" en backend
$textoDisponibilidad = '';
$advertenciasPeriodo = [];
$configIntervalosValidada = null;

if ($modoFecha === 'intervalo') {
    $valCfg = normalizarConfiguracionIntervalos($rawIntervalos, true);
    if (!$valCfg['ok']) {
        respuestaJSON(false, $valCfg['error']);
    }
    $configIntervalosValidada = $valCfg['datos'];

    $valPeriodo = validarPeriodoIntervalos($fechaInicio, $fechaFin, $configIntervalosValidada);
    if (!$valPeriodo['ok']) {
        respuestaJSON(false, $valPeriodo['error']);
    }
    $advertenciasPeriodo = $valPeriodo['advertencias'];

    $encabezadoDisp = match ($tipoCorreo) {
        'positivo'               => 'ENTREVISTA',
        'examen_medico'          => 'EXAMEN MÉDICO',
        'estudio_socioeconomico' => 'ESTUDIO SOCIOECONÓMICO',
        'aceptado'               => 'ALTA Y FIRMA DE CONTRATO',
        default                  => 'ATENCIÓN',
    };

    $textoDisponibilidad = formatearTextoIntervalos(
        $fechaInicio,
        $fechaFin,
        $configIntervalosValidada,
        $encabezadoDisp
    );
}

// Consultar la postulación
$sql = "
    SELECT
        p.id,
        p.id_bolsa,
        p.nombre_completo,
        p.correo,
        p.telefono,
        p.estado,
        p.comentario_seguimiento,
        b.titulo AS vacante_titulo
    FROM patch_postulaciones p
    LEFT JOIN patch_BolsaTrabajo b ON b.id = p.id_bolsa
    WHERE p.id = ?
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    respuestaJSON(false, 'Error al preparar la consulta del postulante.');
}

$stmt->bind_param('i', $idPostulacion);
$stmt->execute();
$res = $stmt->get_result();
$postulacion = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$postulacion) {
    respuestaJSON(false, 'No se encontró la postulación especificada.');
}

$correoDestino = trim((string)($postulacion['correo'] ?? ''));
if ($correoDestino === '' || !filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
    respuestaJSON(false, 'El postulante no cuenta con un correo electrónico válido registrado.');
}

$nombreCandidato = trim((string)($postulacion['nombre_completo'] ?? 'Candidato'));
$tituloVacante   = trim((string)($postulacion['vacante_titulo'] ?? 'Bolsa de Trabajo / CV General'));

/**
 * Convierte el bloque de disponibilidad en una tarjeta HTML organizada y legible.
 */
function construirTarjetaDisponibilidadHTML(string $textoDisponibilidad): string
{
    $lineas = preg_split('/\r?\n/', trim($textoDisponibilidad));
    if (empty($lineas)) {
        return '';
    }

    $titulo = htmlspecialchars(trim((string)array_shift($lineas)), ENT_QUOTES, 'UTF-8');
    $periodoHtml = '';
    $gruposHtml = '';
    $grupoActual = '';
    $bloquesActuales = [];
    $enHorarios = false;

    $vaciarGrupo = static function () use (&$gruposHtml, &$grupoActual, &$bloquesActuales): void {
        if ($grupoActual !== '' && !empty($bloquesActuales)) {
            $gruposHtml .= '<div style="margin-top: 10px;">' .
                           '<strong style="display: block; color: #0b3b27; font-size: 14px; margin-bottom: 2px;">' .
                           htmlspecialchars($grupoActual, ENT_QUOTES, 'UTF-8') . '</strong>' .
                           '<div style="color: #0f633d; font-weight: 700; font-size: 14px; padding-left: 10px; line-height: 1.55;">' .
                           implode('<br>', array_map(static fn($b) => htmlspecialchars($b, ENT_QUOTES, 'UTF-8'), $bloquesActuales)) .
                           '</div></div>';
        }
        $grupoActual = '';
        $bloquesActuales = [];
    };

    foreach ($lineas as $lineaRaw) {
        $linea = trim((string)$lineaRaw);
        if ($linea === '') {
            continue;
        }
        if (stripos($linea, 'Período de atención:') === 0 || stripos($linea, 'Periodo de atención:') === 0) {
            $valor = trim(preg_replace('/^Per[ií]odo de atenci[oó]n:\s*/iu', '', $linea));
            $periodoHtml = '<div style="margin-top: 6px; margin-bottom: 10px; font-size: 14.5px; color: #17211c;">' .
                           '<strong>📅 Período de atención:</strong> ' .
                           '<span style="color: #0f633d; font-weight: 700;">' . htmlspecialchars($valor, ENT_QUOTES, 'UTF-8') . '</span>' .
                           '</div>';
            continue;
        }
        if (stripos($linea, 'Horarios disponibles:') === 0) {
            $enHorarios = true;
            continue;
        }
        if ($enHorarios) {
            if (str_ends_with($linea, ':')) {
                $vaciarGrupo();
                $grupoActual = $linea;
            } else {
                $bloquesActuales[] = $linea;
            }
        }
    }
    $vaciarGrupo();

    return '<div style="background: #f4fcf7; border: 1px solid #bbf7d0; border-left: 5px solid #159a5b; padding: 18px 20px; border-radius: 10px; margin: 20px 0; box-shadow: 0 2px 8px rgba(21, 154, 91, 0.08);">' .
           '<strong style="display: block; font-size: 13.5px; text-transform: uppercase; letter-spacing: 0.6px; color: #12834d; margin-bottom: 4px;">' .
           $titulo . '</strong>' .
           $periodoHtml .
           '<div style="font-size: 12.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; color: #475569; margin-top: 8px; padding-top: 8px; border-top: 1px dashed #bbf7d0;">' .
           'Horarios disponibles</div>' .
           $gruposHtml .
           '</div>';
}

// Formatear cuerpo a HTML escapando siempre cualquier entrada
$cuerpoPlanoEscapado = htmlspecialchars($cuerpo, ENT_QUOTES, 'UTF-8');

// Si es modalidad intervalo, reemplazamos el bloque legible (o placeholder) por una tarjeta HTML organizada
$marcadorTarjeta = '__TARJETA_DISPONIBILIDAD_KOMBITEC__';
$tarjetaInyectada = false;

if ($modoFecha === 'intervalo' && $textoDisponibilidad !== '') {
    $dispEscapada = htmlspecialchars($textoDisponibilidad, ENT_QUOTES, 'UTF-8');
    if (str_contains($cuerpoPlanoEscapado, $dispEscapada)) {
        $cuerpoPlanoEscapado = str_replace($dispEscapada, $marcadorTarjeta, $cuerpoPlanoEscapado);
        $tarjetaInyectada = true;
    } elseif (str_contains($cuerpoPlanoEscapado, '{fecha_entrevista}')) {
        $cuerpoPlanoEscapado = str_replace('{fecha_entrevista}', $marcadorTarjeta, $cuerpoPlanoEscapado);
        $tarjetaInyectada = true;
    }
}

$cuerpoFormateado = nl2br($cuerpoPlanoEscapado);

// 1. Poner en negrita el nombre del aspirante
if ($nombreCandidato !== '') {
    $cuerpoFormateado = preg_replace(
        '/(?<!<strong>)(' . preg_quote(htmlspecialchars($nombreCandidato, ENT_QUOTES, 'UTF-8'), '/') . ')(?!<\/strong>)/iu',
        '<strong style="color: #0f172a;">$1</strong>',
        $cuerpoFormateado
    );
}

// 2. Poner en negrita la vacante / posición
if ($tituloVacante !== '') {
    $cuerpoFormateado = preg_replace(
        '/(?<!<strong>)(' . preg_quote(htmlspecialchars($tituloVacante, ENT_QUOTES, 'UTF-8'), '/') . ')(?!<\/strong>)/iu',
        '<strong style="color: #0f172a;">$1</strong>',
        $cuerpoFormateado
    );
}

// 3. Poner en negrita el nombre de la empresa Kombitec
$cuerpoFormateado = preg_replace(
    '/(?<!<strong>)(Kombitec(?:\s+S\.A\.\s+de\s+C\.V\.)?)(?!<\/strong>)/iu',
    '<strong style="color: #0b3b27;">$1</strong>',
    $cuerpoFormateado
);

// 4. Insertar tarjeta según modalidad
if ($modoFecha === 'intervalo' && $tarjetaInyectada) {
    $cuerpoFormateado = str_replace(
        $marcadorTarjeta,
        construirTarjetaDisponibilidadHTML($textoDisponibilidad),
        $cuerpoFormateado
    );
} elseif ($modoFecha === 'puntual') {
    $cuerpoFormateado = preg_replace_callback(
        '/(?:📅\s*)?(Cita de entrevista|Cita de examen médico|Cita de estudio socioeconómico|Cita para firma de contrato):\s*([^\n<]+)/iu',
        function ($matches) {
            $tituloCita = trim($matches[1]);
            $detalleTexto = trim($matches[2]);

            if (preg_match('/^(.*?)\s+a\s+las\s+(.*?)$/iu', $detalleTexto, $partes)) {
                $fechaPart = trim($partes[1]);
                $horaPart = trim($partes[2]);
                $htmlCita = '<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin-top: 6px; font-size: 14px;">' .
                            '<tr><td style="padding: 3px 0; color: #17211c;"><strong>📅 Fecha de la cita:</strong> <span style="color: #0f633d; font-weight: 700;">' . $fechaPart . '</span></td></tr>' .
                            '<tr><td style="padding: 3px 0; color: #17211c;"><strong>⏰ Horario:</strong> <span style="color: #0f633d; font-weight: 700;">' . $horaPart . '</span></td></tr>' .
                            '</table>';
            } else {
                $htmlCita = '<div style="margin-top: 4px; font-size: 15px; color: #0f633d; font-weight: 700;">' . $detalleTexto . '</div>';
            }

            return '<div style="background: #f4fcf7; border: 1px solid #bbf7d0; border-left: 5px solid #159a5b; padding: 16px 20px; border-radius: 8px; margin: 20px 0; box-shadow: 0 2px 8px rgba(21, 154, 91, 0.08);">' .
                   '<strong style="display: block; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px; color: #12834d; margin-bottom: 4px;">' .
                   htmlspecialchars($tituloCita, ENT_QUOTES, 'UTF-8') . ' Agendada</strong>' .
                   $htmlCita .
                   '</div>';
        },
        $cuerpoFormateado
    );
}

$etiquetaTipo = match ($tipoCorreo) {
    'positivo'               => 'Proceso de Selección &middot; Cita de Entrevista',
    'examen_medico'          => 'Proceso de Selección &middot; Examen Médico',
    'estudio_socioeconomico' => 'Proceso de Selección &middot; Estudio Socioeconómico',
    'aceptado'               => 'Proceso de Selección &middot; Bienvenida y Contratación',
    'negativo'               => 'Notificación de Postulación',
    default                  => 'Seguimiento de Postulación',
};

$htmlMensaje = '
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($asunto, ENT_QUOTES, 'UTF-8') . '</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4fcf7; font-family: \'Segoe UI\', Roboto, Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.65;">
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f4fcf7; padding: 35px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 620px; background-color: #ffffff; border-radius: 14px; overflow: hidden; box-shadow: 0 10px 30px rgba(15, 99, 61, 0.12); border: 1px solid #dff7e9;">
                    
                    <!-- Banner Verde Corporativo Kombitec -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0b3b27 0%, #12834d 52%, #22b86a 100%); padding: 28px 32px; text-align: left; border-bottom: 4px solid #62d995;">
                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td>
                                        <div style="font-size: 24px; font-weight: 800; color: #ffffff; letter-spacing: 1px; line-height: 1.2;">
                                            KOMBITEC
                                        </div>
                                        <div style="margin-top: 4px; color: #dff7e9; font-size: 13.5px; font-weight: 500;">
                                            Bolsa de Trabajo &middot; ' . $etiquetaTipo . '
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Cuerpo del Mensaje -->
                    <tr>
                        <td style="padding: 34px 32px; font-size: 15.5px; color: #334155; line-height: 1.7;">
                            ' . $cuerpoFormateado . '
                        </td>
                    </tr>

                    <!-- Footer institucional en tonos verdes suaves -->
                    <tr>
                        <td style="background-color: #f4fcf7; padding: 22px 32px; border-top: 1px solid #dff7e9; font-size: 12.5px; color: #475569; text-align: center;">
                            <p style="margin: 0 0 6px 0;">
                                Este mensaje fue enviado por el equipo de Recursos Humanos de <strong style="color: #0b3b27;">Kombitec</strong> respecto a tu postulación para <strong style="color: #0f633d;">' . htmlspecialchars($tituloVacante, ENT_QUOTES, 'UTF-8') . '</strong>.
                            </p>
                            <p style="margin: 0; color: #718178; font-size: 11.5px;">
                                &copy; ' . date('Y') . ' Kombitec S.A. de C.V. &middot; Todos los derechos reservados.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
';

// Intentar enviar el correo
try {
    $enviado = enviarCorreo(
        $correoDestino,
        $asunto,
        $htmlMensaje
    );

    if (!$enviado) {
        respuestaJSON(false, 'No se pudo enviar el correo al destinatario.');
    }
} catch (\Throwable $th) {
    error_log('Error en enviar_correo_postulacion: ' . $th->getMessage());
    respuestaJSON(false, 'Error al enviar el correo: ' . $th->getMessage());
}

// Registrar en la base de datos SIN modificar automáticamente el estado de la postulación
$estadoActual = (string)($postulacion['estado'] ?? 'nueva');
$etiquetaRegistro = obtenerEtiquetaPlantillaCorreo($tipoCorreo);
$notaRegistro = '[' . date('d/m/Y H:i') . '] Correo (' . $etiquetaRegistro . ') enviado a ' . $correoDestino;
$comentariosSeg = trim((string)($postulacion['comentario_seguimiento'] ?? ''));

if ($modoFecha === 'puntual' && $fechaEntrevista !== '') {
    $timestamp = strtotime($fechaEntrevista);
    $fechaSql = $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    $fechaTexto = $timestamp ? date('d/m/Y H:i', $timestamp) : $fechaEntrevista;
    $notaRegistro .= ' | Cita agendada: ' . $fechaTexto;

    $comentariosSegFinal = ($comentariosSeg !== '' ? $comentariosSeg . "\n" : '') . $notaRegistro;

    $sqlUpdate = "
        UPDATE patch_postulaciones
        SET
            fecha_entrevista = ?,
            fecha_ultimo_correo = NOW(),
            tipo_ultimo_correo = ?,
            comentario_seguimiento = ?,
            updated_at = NOW()
        WHERE id = ?
        LIMIT 1
    ";
    $stmtUpdate = $conn->prepare($sqlUpdate);
    if ($stmtUpdate) {
        $stmtUpdate->bind_param('sssi', $fechaSql, $tipoCorreo, $comentariosSegFinal, $idPostulacion);
        $stmtUpdate->execute();
        $stmtUpdate->close();
    }
} elseif ($modoFecha === 'intervalo' && $textoDisponibilidad !== '') {
    // NO se modifica fecha_entrevista (no guardar fechas ficticias para modalidad intervalo)
    $notaRegistro .= "\n" . $textoDisponibilidad;
    $comentariosSegFinal = ($comentariosSeg !== '' ? $comentariosSeg . "\n" : '') . $notaRegistro;

    $sqlUpdate = "
        UPDATE patch_postulaciones
        SET
            fecha_ultimo_correo = NOW(),
            tipo_ultimo_correo = ?,
            comentario_seguimiento = ?,
            updated_at = NOW()
        WHERE id = ?
        LIMIT 1
    ";
    $stmtUpdate = $conn->prepare($sqlUpdate);
    if ($stmtUpdate) {
        $stmtUpdate->bind_param('ssi', $tipoCorreo, $comentariosSegFinal, $idPostulacion);
        $stmtUpdate->execute();
        $stmtUpdate->close();
    }
} else {
    // Modalidad "ninguna" (o puntual sin fecha): no se modifica fecha_entrevista
    $comentariosSegFinal = ($comentariosSeg !== '' ? $comentariosSeg . "\n" : '') . $notaRegistro;

    $sqlUpdate = "
        UPDATE patch_postulaciones
        SET
            fecha_ultimo_correo = NOW(),
            tipo_ultimo_correo = ?,
            comentario_seguimiento = ?,
            updated_at = NOW()
        WHERE id = ?
        LIMIT 1
    ";
    $stmtUpdate = $conn->prepare($sqlUpdate);
    if ($stmtUpdate) {
        $stmtUpdate->bind_param('ssi', $tipoCorreo, $comentariosSegFinal, $idPostulacion);
        $stmtUpdate->execute();
        $stmtUpdate->close();
    }
}

respuestaJSON(true, 'Correo enviado exitosamente a ' . $correoDestino . '.', [
    'id'                     => $idPostulacion,
    'estado'                 => $estadoActual,
    'tipo_correo'            => $tipoCorreo,
    'modo_fecha'             => $modoFecha,
    'etiqueta_correo'        => $etiquetaRegistro,
    'fecha_ultimo_correo'    => date('Y-m-d H:i:s'),
    'comentario_seguimiento' => $comentariosSegFinal,
    'advertencias'           => $advertenciasPeriodo,
]);

<?php
declare(strict_types=1);

require_once __DIR__ . "/../../../includes/auth.php";
requerirAdminPagina('../../../login.php');

require_once __DIR__ . "/../../../includes/config.php";
require_once __DIR__ . "/includes/plantillas_helper.php";

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$plantillas = obtenerPlantillasCorreo($conn);

function e($valor): string {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

$configPlantillas = [
    'positivo' => [
        'tab_label'    => 'Cita / Entrevista',
        'tab_icon'     => 'fa-calendar-check',
        'tab_color'    => '#16a34a',
        'badge_text'   => 'En proceso / Entrevista',
        'badge_class'  => 'badge-positive',
        'card_icon'    => 'fa-envelope-circle-check',
        'card_title'   => 'Plantilla Positiva (Invitación y Confirmación de Cita)',
        'card_desc'    => 'Este correo se enviará a los aspirantes en estatus "En proceso" o "Entrevista" para coordinar o formalizar su cita laboral acordada previamente por teléfono.',
        'preview_sub'  => 'Bolsa de Trabajo · Proceso de Selección · Cita de Entrevista',
        'btn_label'    => 'Guardar plantilla de cita',
        'con_fecha'    => true,
        'fecha_desc'   => '(Fecha y hora de la cita)',
    ],
    'examen_medico' => [
        'tab_label'    => 'Examen Médico',
        'tab_icon'     => 'fa-stethoscope',
        'tab_color'    => '#0d9488',
        'badge_text'   => 'Examen médico',
        'badge_class'  => 'badge-positive',
        'card_icon'    => 'fa-notes-medical',
        'card_title'   => 'Plantilla de Examen Médico',
        'card_desc'    => 'Se enviará al candidato cuando avance al estatus "Examen médico" para informarle la fecha, horario e indicaciones de su cita médica laboral.',
        'preview_sub'  => 'Bolsa de Trabajo · Proceso de Selección · Examen Médico',
        'btn_label'    => 'Guardar plantilla de examen médico',
        'con_fecha'    => true,
        'fecha_desc'   => '(Fecha y hora del examen)',
    ],
    'estudio_socioeconomico' => [
        'tab_label'    => 'Estudio Socioeconómico',
        'tab_icon'     => 'fa-house-user',
        'tab_color'    => '#0284c7',
        'badge_text'   => 'Estudio socioeconómico',
        'badge_class'  => 'badge-positive',
        'card_icon'    => 'fa-clipboard-user',
        'card_title'   => 'Plantilla de Estudio Socioeconómico',
        'card_desc'    => 'Se enviará al candidato cuando avance al estatus "Estudio socioeconómico" con la fecha, horario y documentación requerida.',
        'preview_sub'  => 'Bolsa de Trabajo · Proceso de Selección · Estudio Socioeconómico',
        'btn_label'    => 'Guardar plantilla de estudio socioeconómico',
        'con_fecha'    => true,
        'fecha_desc'   => '(Fecha y hora del estudio)',
    ],
    'aceptado' => [
        'tab_label'    => 'Aceptado / Contratación',
        'tab_icon'     => 'fa-user-check',
        'tab_color'    => '#15803d',
        'badge_text'   => 'Alta y papelería',
        'badge_class'  => 'badge-positive',
        'card_icon'    => 'fa-file-signature',
        'card_title'   => 'Plantilla de Aceptado (Alta y Firma de Contrato)',
        'card_desc'    => 'Correo de bienvenida para candidatos aceptados. Indica que aprobaron el proceso, la fecha de firma de contrato y la lista completa de papelería que deben presentar.',
        'preview_sub'  => 'Bolsa de Trabajo · Proceso de Selección · Bienvenida y Contratación',
        'btn_label'    => 'Guardar plantilla de aceptado',
        'con_fecha'    => true,
        'fecha_desc'   => '(Fecha y hora de firma de contrato)',
    ],
    'negativo' => [
        'tab_label'    => 'Negativa / Descarte',
        'tab_icon'     => 'fa-circle-xmark',
        'tab_color'    => '#dc2626',
        'badge_text'   => 'Cualquier estatus',
        'badge_class'  => 'badge-negative',
        'card_icon'    => 'fa-envelope',
        'card_title'   => 'Plantilla Negativa (Agradecimiento y Cierre de Postulación)',
        'card_desc'    => 'Este correo puede utilizarse desde cualquier estatus para notificar cordialmente a los aspirantes que no continuarán en el proceso, agradeciendo su tiempo.',
        'preview_sub'  => 'Bolsa de Trabajo · Notificación de Postulación',
        'btn_label'    => 'Guardar plantilla negativa',
        'con_fecha'    => false,
        'fecha_desc'   => '',
    ],
];

$title = "Plantillas de Correo | Bolsa de Trabajo";
$description = "Administración de plantillas de correo para seguimiento de candidatos en Kombitec";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?></title>
    <meta name="description" content="<?php echo e($description); ?>">

    <!-- Fuentes -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- CSS del módulo -->
    <link rel="stylesheet" href="css/Admin_Navbar.css">
    <link rel="stylesheet" href="css/Admin_Plantillas.css">
    <style>
        .patch-interval-config-box {
            margin-top: 14px;
            padding: 16px;
            background: #ffffff;
            border: 1px solid #ccebd8;
            border-radius: 10px;
        }
        .patch-interval-config-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .patch-interval-config-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #0b3b27;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .patch-interval-config-note {
            font-size: 12px;
            color: #475569;
            margin-top: 3px;
            line-height: 1.45;
        }
        .patch-interval-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .patch-interval-card {
            background: #f4fcf7;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #159a5b;
            border-radius: 10px;
            padding: 14px;
        }
        .patch-interval-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }
        .patch-interval-card-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f633d;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .patch-btn-remove-interval {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #fff;
            border: 1px solid #fecaca;
            color: #b91c1c;
            border-radius: 6px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .patch-btn-remove-interval:hover {
            background: #fef2f2;
            border-color: #ef4444;
        }
        .patch-days-label {
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
            display: block;
        }
        .patch-days-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 12px;
        }
        .patch-day-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 20px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 12.5px;
            font-weight: 500;
            cursor: pointer;
            user-select: none;
            transition: all 0.15s ease;
        }
        .patch-day-pill input[type="checkbox"] {
            accent-color: #159a5b;
            margin: 0;
            cursor: pointer;
        }
        .patch-day-pill.selected {
            background: #dff7e9;
            border-color: #159a5b;
            color: #0b3b27;
            font-weight: 700;
        }
        .patch-blocks-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 8px;
        }
        .patch-block-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .patch-block-row input[type="time"] {
            width: 130px;
            padding: 7px 10px;
            font-size: 13px;
        }
        .patch-block-sep {
            font-size: 12.5px;
            color: #475569;
            font-weight: 600;
        }
        .patch-btn-remove-block {
            background: #fff;
            border: 1px solid #e2e8f0;
            color: #dc2626;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.15s ease;
        }
        .patch-btn-remove-block:hover {
            background: #fef2f2;
            border-color: #fca5a5;
        }
        .patch-btn-add-block,
        .patch-btn-add-interval {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 8px;
            padding: 7px 12px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .patch-btn-add-block {
            background: #ffffff;
            border: 1px dashed #159a5b;
            color: #0f633d;
        }
        .patch-btn-add-block:hover {
            background: #eafaf1;
        }
        .patch-btn-add-interval {
            margin-top: 10px;
            background: #159a5b;
            border: 1px solid #12834d;
            color: #ffffff;
        }
        .patch-btn-add-interval:hover {
            background: #12834d;
        }
        .patch-interval-alert {
            margin-top: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
            font-size: 12.5px;
            display: none;
            align-items: flex-start;
            gap: 8px;
        }
        .patch-interval-alert.show {
            display: flex;
        }
    </style>
</head>
<body>
    <?php
    $paginaActiva = 'plantillas';
    require_once __DIR__ . '/partials/admin_navbar.php';
    ?>

    <div class="patch-plantillas-wrapper">

        <div class="patch-plantillas-container">

            <!-- ENCABEZADO -->
            <div class="patch-plantillas-header">
                <div class="patch-plantillas-header-content">
                    <div>
                        <div class="patch-breadcrumb">
                            <a href="Admin_BolsaTrabajo.php">Bolsa de Trabajo</a>
                            <i class="fa fa-angle-right"></i>
                            <a href="Admin_Postulaciones.php">Postulaciones</a>
                            <i class="fa fa-angle-right"></i>
                            <span>Plantillas de Correo</span>
                        </div>
                        <h1>Plantillas de Correo para Postulantes</h1>
                        <p>
                            Personaliza las respuestas oficiales de Kombitec para cada etapa del proceso de selección: cita de entrevista, examen médico, estudio socioeconómico, contratación con papelería y agradecimiento/descarte.
                        </p>
                    </div>
                    <div class="patch-plantillas-header-icon">
                        <i class="fa fa-envelope-open-text"></i>
                    </div>
                </div>
            </div>

            <!-- NAVEGACIÓN POR PESTAÑAS -->
            <div class="patch-tabs-nav" style="flex-wrap: wrap;">
                <?php $esPrimera = true; ?>
                <?php foreach ($configPlantillas as $clave => $cfg): ?>
                    <button type="button" class="patch-tab-btn <?php echo $esPrimera ? 'active' : ''; ?>" data-tab="panel-<?php echo e($clave); ?>">
                        <i class="fa <?php echo e($cfg['tab_icon']); ?>" style="color: <?php echo e($cfg['tab_color']); ?>;"></i>
                        <?php echo e($cfg['tab_label']); ?>
                        <span class="badge-pill <?php echo e($cfg['badge_class']); ?>"><?php echo e($cfg['badge_text']); ?></span>
                    </button>
                    <?php $esPrimera = false; ?>
                <?php endforeach; ?>
            </div>

            <!-- PANELES DE PLANTILLAS -->
            <?php $esPrimera = true; ?>
            <?php foreach ($configPlantillas as $clave => $cfg): ?>
                <?php
                $datosPlantilla = $plantillas[$clave] ?? [
                    'asunto' => '',
                    'cuerpo' => '',
                    'requiere_fecha' => (!empty($cfg['con_fecha']) ? 1 : 0),
                    'modo_fecha' => (!empty($cfg['con_fecha']) ? 'puntual' : 'ninguna'),
                    'configuracion_intervalos' => ['intervalos' => []],
                ];
                $modoFechaActual = (string)($datosPlantilla['modo_fecha'] ?? ((int)($datosPlantilla['requiere_fecha'] ?? 0) === 1 ? 'puntual' : 'ninguna'));
                if (!in_array($modoFechaActual, ['ninguna', 'puntual', 'intervalo'], true)) {
                    $modoFechaActual = 'ninguna';
                }
                $cfgIntervalosActual = $datosPlantilla['configuracion_intervalos'] ?? ['intervalos' => []];
                $cfgIntervalosJson = json_encode($cfgIntervalosActual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $mostrarChipFecha = $modoFechaActual !== 'ninguna';
                $fechaDesc = $modoFechaActual === 'intervalo'
                    ? '(Disponibilidad por intervalos)'
                    : ($cfg['fecha_desc'] !== '' ? $cfg['fecha_desc'] : '(Fecha y hora de la cita)');
                ?>
                <div class="patch-plantilla-panel <?php echo $esPrimera ? 'active' : ''; ?>" id="panel-<?php echo e($clave); ?>">
                    <div class="patch-plantilla-card">
                        <div class="patch-card-title">
                            <i class="fa <?php echo e($cfg['card_icon']); ?>" style="color: <?php echo e($cfg['tab_color']); ?>;"></i>
                            <span><?php echo e($cfg['card_title']); ?></span>
                        </div>
                        <p class="patch-card-desc">
                            <?php echo e($cfg['card_desc']); ?>
                        </p>

                        <!-- CAJA DE COMODINES DISPONIBLES -->
                        <div class="patch-variables-box">
                            <div class="patch-variables-title">
                                <i class="fa fa-tags"></i>
                                <span>Etiquetas dinámicas disponibles (haz clic en cualquiera para insertarla en el mensaje):</span>
                            </div>
                            <div class="patch-variables-chips">
                                <span class="patch-var-chip" data-clave="<?php echo e($clave); ?>" data-tag="{nombre}">
                                    {nombre} <span class="patch-var-desc">(Nombre del candidato)</span>
                                </span>
                                <span class="patch-var-chip" data-clave="<?php echo e($clave); ?>" data-tag="{vacante}">
                                    {vacante} <span class="patch-var-desc">(Puesto o CV General)</span>
                                </span>
                                <span class="patch-var-chip patch-var-chip-fecha" data-clave="<?php echo e($clave); ?>" data-tag="{fecha_entrevista}" style="<?php echo $mostrarChipFecha ? '' : 'display: none;'; ?>">
                                    {fecha_entrevista} <span class="patch-var-desc" id="desc_fecha_<?php echo e($clave); ?>"><?php echo e($fechaDesc); ?></span>
                                </span>
                                <span class="patch-var-chip" data-clave="<?php echo e($clave); ?>" data-tag="{empresa}">
                                    {empresa} <span class="patch-var-desc">(Kombitec)</span>
                                </span>
                            </div>
                        </div>

                        <form class="form-guardar-plantilla" data-clave="<?php echo e($clave); ?>" data-btn-label="<?php echo e($cfg['btn_label']); ?>">
                            <!-- OPCIÓN: MODO DE FECHA Y HORARIO -->
                            <div class="patch-form-group" style="background: #f4fcf7; border: 1px solid #ccebd8; border-radius: 10px; padding: 14px 16px;">
                                <div style="font-weight: 700; color: #0b3b27; font-size: 13.5px; margin-bottom: 10px;">
                                    <i class="fa fa-calendar-days" style="color: #159a5b; margin-right: 5px;"></i>
                                    ¿Qué selector de fecha y horario mostrar al enviar este correo?
                                </div>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px;">
                                    <label style="display: flex; align-items: flex-start; gap: 8px; background: #fff; border: 1px solid #d5e6dc; border-radius: 8px; padding: 10px 12px; cursor: pointer; font-size: 13px; color: #1e293b;">
                                        <input type="radio" class="radio-modo-fecha" data-clave="<?php echo e($clave); ?>" name="modo_fecha" value="ninguna" style="margin-top: 2px; accent-color: #159a5b;" <?php echo $modoFechaActual === 'ninguna' ? 'checked' : ''; ?>>
                                        <span>
                                            <strong>Sin fecha ni horario</strong>
                                            <span style="display: block; font-size: 11.5px; color: #64748b; margin-top: 2px;">Solo informativo (ej. estudio socioeconómico o descarte).</span>
                                        </span>
                                    </label>
                                    <label style="display: flex; align-items: flex-start; gap: 8px; background: #fff; border: 1px solid #d5e6dc; border-radius: 8px; padding: 10px 12px; cursor: pointer; font-size: 13px; color: #1e293b;">
                                        <input type="radio" class="radio-modo-fecha" data-clave="<?php echo e($clave); ?>" name="modo_fecha" value="puntual" style="margin-top: 2px; accent-color: #159a5b;" <?php echo $modoFechaActual === 'puntual' ? 'checked' : ''; ?>>
                                        <span>
                                            <strong>Fecha y hora exacta</strong>
                                            <span style="display: block; font-size: 11.5px; color: #64748b; margin-top: 2px;">Cita fija en un solo día (ej. entrevista o firma).</span>
                                        </span>
                                    </label>
                                    <label style="display: flex; align-items: flex-start; gap: 8px; background: #fff; border: 1px solid #d5e6dc; border-radius: 8px; padding: 10px 12px; cursor: pointer; font-size: 13px; color: #1e293b;">
                                        <input type="radio" class="radio-modo-fecha" data-clave="<?php echo e($clave); ?>" name="modo_fecha" value="intervalo" style="margin-top: 2px; accent-color: #159a5b;" <?php echo $modoFechaActual === 'intervalo' ? 'checked' : ''; ?>>
                                        <span>
                                            <strong>Disponibilidad por intervalos</strong>
                                            <span style="display: block; font-size: 11.5px; color: #64748b; margin-top: 2px;">Días y bloques horarios habituales reutilizables; fechas por candidato al enviar.</span>
                                        </span>
                                    </label>
                                </div>

                                <!-- CONFIGURACIÓN HABITUAL DE INTERVALOS (SOLO MODALIDAD INTERVALO) -->
                                <div
                                    class="patch-interval-config-box"
                                    id="box_intervalos_<?php echo e($clave); ?>"
                                    data-clave="<?php echo e($clave); ?>"
                                    data-config="<?php echo e($cfgIntervalosJson ?: '{"intervalos":[]}'); ?>"
                                    style="<?php echo $modoFechaActual === 'intervalo' ? '' : 'display: none;'; ?>"
                                >
                                    <div class="patch-interval-config-header">
                                        <div>
                                            <div class="patch-interval-config-title">
                                                <i class="fa fa-sliders" style="color: #159a5b;"></i>
                                                <span>Configuración habitual de días y horarios</span>
                                            </div>
                                            <p class="patch-interval-config-note">
                                                Define los días de la semana y bloques horarios (24 hrs) que se cargarán automáticamente al abrir el modal de envío. <strong>Las fechas específicas se eligen para cada candidato al enviar el correo.</strong>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="patch-interval-list" id="lista_intervalos_<?php echo e($clave); ?>"></div>

                                    <button type="button" class="patch-btn-add-interval" data-clave="<?php echo e($clave); ?>">
                                        <i class="fa fa-plus"></i> Agregar intervalo
                                    </button>

                                    <div class="patch-interval-alert" id="alerta_intervalos_<?php echo e($clave); ?>" role="alert"></div>
                                </div>
                            </div>
                            <div class="patch-form-group">
                                <label class="patch-form-label" for="asunto_<?php echo e($clave); ?>">Asunto del correo:</label>
                                <div class="patch-form-help">Puedes incluir etiquetas como {vacante} o {empresa}.</div>
                                <input
                                    type="text"
                                    id="asunto_<?php echo e($clave); ?>"
                                    name="asunto"
                                    class="patch-input"
                                    value="<?php echo e($datosPlantilla['asunto'] ?? ''); ?>"
                                    required
                                >
                            </div>

                            <div class="patch-form-group">
                                <label class="patch-form-label" for="cuerpo_<?php echo e($clave); ?>">Cuerpo del correo:</label>
                                <div class="patch-form-help">Redacta el mensaje institucional. Conservará los saltos de línea al enviarse.</div>
                                <textarea
                                    id="cuerpo_<?php echo e($clave); ?>"
                                    name="cuerpo"
                                    class="patch-textarea"
                                    rows="<?php echo $clave === 'aceptado' ? '16' : '12'; ?>"
                                    required
                                ><?php echo e($datosPlantilla['cuerpo'] ?? ''); ?></textarea>
                            </div>

                            <!-- VISTA PREVIA SIMULADA TIPO EMAIL -->
                            <div class="patch-preview-wrapper">
                                <div class="patch-preview-title">
                                    <i class="fa fa-eye"></i> Vista previa del correo oficial (con datos de muestra)
                                </div>
                                <div class="patch-preview-card-mockup">
                                    <div class="patch-preview-header-mockup">
                                        <strong>KOMBITEC</strong>
                                        <span><?php echo e($cfg['preview_sub']); ?></span>
                                    </div>
                                    <div class="patch-preview-content" id="preview_<?php echo e($clave); ?>"></div>
                                </div>
                            </div>

                            <div class="patch-form-actions">
                                <button type="submit" class="patch-submit-btn">
                                    <i class="fa fa-floppy-disk"></i>
                                    <?php echo e($cfg['btn_label']); ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php $esPrimera = false; ?>
            <?php endforeach; ?>

        </div>
    </div>

    <!-- TOAST DE NOTIFICACIÓN -->
    <div class="patch-toast" id="patchToast" role="status" aria-live="polite"></div>

    <!-- SCRIPTS -->
    <script src="js/plantillas-admin.js"></script>
</body>
</html>

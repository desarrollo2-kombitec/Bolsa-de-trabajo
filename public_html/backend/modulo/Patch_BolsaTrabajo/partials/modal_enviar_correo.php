<!-- MODAL DE ENVÍO DE CORREO AL POSTULANTE -->
<div class="patch-modal" id="modalEnviarCorreo" aria-hidden="true">
    <div class="patch-modal-container patch-modal-correo" role="dialog" aria-modal="true" aria-labelledby="modalTituloEnviarCorreo">

        <!-- CABECERA DEL MODAL -->
        <div class="patch-modal-header">
            <div class="patch-modal-header-info">
                <div class="patch-modal-badge-wrapper">
                    <h2 id="modalTituloEnviarCorreo">
                        <i class="fa fa-envelope" aria-hidden="true"></i>
                        <span>Enviar Correo al Postulante</span>
                    </h2>
                    <span id="badgeTipoCorreo" class="patch-pill-tipo positive">
                        <i class="fa fa-circle-check"></i> Plantilla Positiva
                    </span>
                </div>
                <p id="modalSubtituloEnviarCorreo">
                    Confirma o personaliza el mensaje institucional antes de enviarlo.
                </p>
            </div>

            <button
                type="button"
                class="patch-modal-close"
                onclick="cerrarModalEnviarCorreo()"
                aria-label="Cerrar ventana de envío de correo"
            >
                <i class="fa fa-xmark"></i>
            </button>
        </div>

        <!-- CUERPO DEL MODAL -->
        <div class="patch-modal-body">

            <!-- RESUMEN DEL CANDIDATO -->
            <div class="patch-correo-candidate-card">
                <div class="patch-correo-candidate-avatar" id="correoAvatar">
                    ?
                </div>
                <div class="patch-correo-candidate-info">
                    <strong id="correoNombreCandidato">Nombre del Candidato</strong>
                    <div class="patch-correo-candidate-details">
                        <span>
                            <i class="fa fa-envelope"></i>
                            <span id="correoEmailDestino">correo@ejemplo.com</span>
                        </span>
                        <span>
                            <i class="fa fa-briefcase"></i>
                            <span id="correoVacanteCandidato">Vacante</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- SECCIÓN EXCLUSIVA DE PLANTILLAS CON CITA PUNTUAL: FECHA Y HORA -->
            <div class="patch-modal-section" id="seccionCitaEntrevista" style="display: none;">
                <label class="patch-form-label" for="selectorFechaEntrevista" id="labelFechaCitaCorreo">
                    <i class="fa fa-calendar-check" style="color: #16a34a;"></i>
                    Fecha y hora de la cita acordada:
                </label>
                <p class="patch-form-tip" id="tipFechaCitaCorreo">
                    Ingresa la fecha y hora que acordaste con el candidato en la llamada telefónica. Se insertará automáticamente en el cuerpo del correo.
                </p>
                <div class="patch-date-input-wrapper">
                    <input
                        type="datetime-local"
                        id="selectorFechaEntrevista"
                        class="patch-input patch-date-input"
                    >
                </div>
            </div>

            <!-- SECCIÓN EXCLUSIVA DE PLANTILLAS CON DISPONIBILIDAD POR INTERVALOS -->
            <div class="patch-modal-section" id="seccionIntervaloFechas" style="display: none;">
                <style>
                    .pmi-wrap {
                        background: #f4fcf7;
                        border: 1px solid #ccebd8;
                        border-radius: 10px;
                        padding: 14px;
                    }
                    .pmi-note {
                        display: flex;
                        align-items: flex-start;
                        gap: 8px;
                        font-size: 12px;
                        color: #0f633d;
                        background: #eafaf1;
                        border: 1px solid #bbf7d0;
                        border-radius: 8px;
                        padding: 8px 10px;
                        margin-bottom: 12px;
                        line-height: 1.4;
                    }
                    .pmi-dates-grid {
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 10px;
                        margin-bottom: 12px;
                    }
                    .pmi-sublabel {
                        display: block;
                        font-size: 12px;
                        font-weight: 700;
                        color: #1e293b;
                        margin-bottom: 4px;
                    }
                    .pmi-list {
                        display: flex;
                        flex-direction: column;
                        gap: 10px;
                    }
                    .pmi-card {
                        background: #ffffff;
                        border: 1px solid #bbf7d0;
                        border-left: 4px solid #159a5b;
                        border-radius: 8px;
                        padding: 12px;
                    }
                    .pmi-card-head {
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        gap: 8px;
                        margin-bottom: 8px;
                    }
                    .pmi-card-title {
                        font-size: 12.5px;
                        font-weight: 700;
                        color: #0f633d;
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                    }
                    .pmi-btn-del-int {
                        background: #fff;
                        border: 1px solid #fecaca;
                        color: #b91c1c;
                        border-radius: 6px;
                        padding: 3px 8px;
                        font-size: 11.5px;
                        font-weight: 600;
                        cursor: pointer;
                        display: inline-flex;
                        align-items: center;
                        gap: 4px;
                    }
                    .pmi-btn-del-int:hover {
                        background: #fef2f2;
                    }
                    .pmi-days {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 5px;
                        margin-bottom: 10px;
                    }
                    .pmi-day-pill {
                        display: inline-flex;
                        align-items: center;
                        gap: 4px;
                        padding: 4px 8px;
                        border-radius: 16px;
                        border: 1px solid #cbd5e1;
                        background: #fff;
                        color: #334155;
                        font-size: 12px;
                        font-weight: 500;
                        cursor: pointer;
                        user-select: none;
                    }
                    .pmi-day-pill input {
                        accent-color: #159a5b;
                        margin: 0;
                        cursor: pointer;
                    }
                    .pmi-day-pill.selected {
                        background: #dff7e9;
                        border-color: #159a5b;
                        color: #0b3b27;
                        font-weight: 700;
                    }
                    .pmi-blocks {
                        display: flex;
                        flex-direction: column;
                        gap: 6px;
                        margin-bottom: 8px;
                    }
                    .pmi-block-row {
                        display: flex;
                        align-items: center;
                        gap: 6px;
                        flex-wrap: wrap;
                    }
                    .pmi-block-row input[type="time"] {
                        width: 120px;
                        padding: 6px 8px;
                        font-size: 12.5px;
                    }
                    .pmi-btn-del-block {
                        background: #fff;
                        border: 1px solid #e2e8f0;
                        color: #dc2626;
                        width: 28px;
                        height: 28px;
                        border-radius: 6px;
                        cursor: pointer;
                        display: inline-flex;
                        align-items: center;
                        justify-content: center;
                    }
                    .pmi-btn-del-block:hover {
                        background: #fef2f2;
                        border-color: #fca5a5;
                    }
                    .pmi-btn-add-block {
                        background: #fff;
                        border: 1px dashed #159a5b;
                        color: #0f633d;
                        border-radius: 6px;
                        padding: 5px 10px;
                        font-size: 12px;
                        font-weight: 600;
                        cursor: pointer;
                        display: inline-flex;
                        align-items: center;
                        gap: 5px;
                    }
                    .pmi-btn-add-block:hover {
                        background: #eafaf1;
                    }
                    .pmi-btn-add-int {
                        margin-top: 10px;
                        background: #159a5b;
                        border: 1px solid #12834d;
                        color: #fff;
                        border-radius: 7px;
                        padding: 7px 12px;
                        font-size: 12.5px;
                        font-weight: 600;
                        cursor: pointer;
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                    }
                    .pmi-btn-add-int:hover {
                        background: #12834d;
                    }
                    .pmi-alert {
                        margin-top: 10px;
                        padding: 9px 11px;
                        border-radius: 8px;
                        font-size: 12px;
                        line-height: 1.45;
                        display: none;
                        align-items: flex-start;
                        gap: 7px;
                    }
                    .pmi-alert.show {
                        display: flex;
                    }
                    .pmi-alert.warning {
                        background: #fffbeb;
                        border: 1px solid #fde68a;
                        color: #92400e;
                    }
                    .pmi-alert.error {
                        background: #fef2f2;
                        border: 1px solid #fecaca;
                        color: #991b1b;
                    }
                    @media (max-width: 520px) {
                        .pmi-dates-grid {
                            grid-template-columns: 1fr;
                        }
                    }
                </style>

                <label class="patch-form-label" id="labelIntervaloCorreo">
                    <i class="fa fa-calendar-week" style="color: #159a5b;"></i>
                    Período y disponibilidad por intervalos:
                </label>

                <div class="pmi-wrap">
                    <div class="pmi-note">
                        <i class="fa fa-circle-info" style="margin-top: 2px;"></i>
                        <span>
                            Se cargó la <strong>configuración habitual</strong> de la plantilla. Las fechas y ajustes que realices aquí aplican <strong>únicamente a este candidato</strong> y no modifican la plantilla predeterminada.
                        </span>
                    </div>

                    <div class="pmi-dates-grid">
                        <div>
                            <label class="pmi-sublabel" for="intervaloFechaInicio">Fecha inicial del período *</label>
                            <input type="date" id="intervaloFechaInicio" class="patch-input">
                        </div>
                        <div>
                            <label class="pmi-sublabel" for="intervaloFechaFin">Fecha final del período *</label>
                            <input type="date" id="intervaloFechaFin" class="patch-input">
                        </div>
                    </div>

                    <div class="pmi-sublabel" style="margin-bottom: 6px;">Días y bloques horarios de atención (24 hrs):</div>
                    <div class="pmi-list" id="contenedorIntervalosModal"></div>

                    <button type="button" class="pmi-btn-add-int" id="btnAgregarIntervaloModal">
                        <i class="fa fa-plus"></i> Agregar intervalo
                    </button>

                    <div class="pmi-alert" id="alertaIntervalosModal" role="alert"></div>
                </div>
            </div>

            <!-- ASUNTO DEL CORREO -->
            <div class="patch-modal-section">
                <label class="patch-form-label" for="campoAsuntoCorreo">
                    Asunto del correo:
                </label>
                <input
                    type="text"
                    id="campoAsuntoCorreo"
                    class="patch-input"
                    placeholder="Asunto del correo"
                >
            </div>

            <!-- CUERPO DEL CORREO (BLOQUEADO POR DEFECTO + BOTÓN PARA EDITAR) -->
            <div class="patch-modal-section">
                <div class="patch-toolbar-mensaje">
                    <label class="patch-form-label" for="campoCuerpoCorreo" style="margin-bottom: 0;">
                        Mensaje a enviar:
                    </label>
                    <div class="patch-toolbar-actions">
                        <span id="badgeEstadoBloqueo" class="patch-badge-lock locked">
                            <i class="fa fa-lock"></i> Bloqueado (Plantilla estándar)
                        </span>
                        <button
                            type="button"
                            id="btnToggleEditarCorreo"
                            class="patch-btn-edit-email"
                            onclick="toggleEdicionCorreo()"
                            title="Habilitar edición para personalizar este mensaje"
                        >
                            <i class="fa fa-pen-to-square"></i>
                            <span>Editar correo</span>
                        </button>
                    </div>
                </div>

                <div class="patch-textarea-wrapper">
                    <textarea
                        id="campoCuerpoCorreo"
                        class="patch-textarea patch-textarea-email readonly"
                        rows="12"
                        readonly
                    ></textarea>
                </div>

                <div class="patch-email-notice" id="avisoEdicionCorreo">
                    <i class="fa fa-circle-info"></i>
                    <span>
                        Por seguridad, el texto está protegido con la plantilla oficial. Si deseas agregar notas o requerimientos adicionales para esta persona, pulsa <strong>"Editar correo"</strong>.
                    </span>
                </div>
            </div>

            <!-- AVISO: EL ESTATUS SE ACTUALIZA MANUALMENTE -->
            <div class="patch-modal-section" style="padding-top: 5px;">
                <div class="patch-email-notice">
                    <i class="fa fa-circle-info"></i>
                    <span>
                        El envío de este correo <strong>no cambia el estatus automáticamente</strong>. Recuerda seleccionar el estatus deseado y pulsar <strong>"Guardar cambios"</strong> en la ficha del postulante para hacerlo efectivo.
                    </span>
                </div>
            </div>

        </div>

        <!-- PIE DEL MODAL -->
        <div class="patch-modal-footer">
            <button
                type="button"
                class="patch-modal-footer-button secondary"
                onclick="cerrarModalEnviarCorreo()"
            >
                <i class="fa fa-xmark"></i>
                Cancelar
            </button>

            <button
                type="button"
                id="btnEnviarCorreoConfirmar"
                class="patch-modal-footer-button primary"
                onclick="enviarCorreoCandidato()"
            >
                <i class="fa fa-paper-plane"></i>
                <span>Enviar correo</span>
            </button>
        </div>

    </div>
</div>

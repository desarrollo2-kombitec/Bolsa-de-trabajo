<div
    class="patch-modal"
    id="modalPostulacion"
    aria-hidden="true"
>
    <div
        class="patch-modal-container"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalTituloPostulacion"
    >

        <div class="patch-modal-header">

            <div class="patch-modal-header-info">

                <h2 id="modalTituloPostulacion">
                    Detalle de postulación
                </h2>

                <p id="modalSubtitulo">
                    Información del candidato
                </p>

            </div>

            <button
                type="button"
                class="patch-modal-close"
                onclick="cerrarPostulacion()"
                aria-label="Cerrar"
            >
                <i class="fa fa-xmark"></i>
            </button>

        </div>


        <div class="patch-modal-body">

            <div class="patch-profile">

                <div
                    class="patch-profile-avatar"
                    id="modalAvatar"
                >
                    ?
                </div>

                <div>

                    <h3 id="modalNombre">
                        Candidato
                    </h3>

                    <p id="modalCorreo">
                        Sin correo
                    </p>

                </div>

            </div>


            <div class="patch-detail-grid">

                <div class="patch-detail-item">

                    <span class="patch-detail-label">

                        <i class="fa fa-envelope"></i>

                        Correo electrónico

                    </span>

                    <span
                        class="patch-detail-value"
                        id="detalleCorreo"
                    >
                        Sin correo
                    </span>

                </div>


                <div class="patch-detail-item">

                    <span class="patch-detail-label">

                        <i class="fa fa-phone"></i>

                        Teléfono

                    </span>

                    <span
                        class="patch-detail-value"
                        id="detalleTelefono"
                    >
                        Sin teléfono
                    </span>

                </div>


                <div class="patch-detail-item">

                    <span class="patch-detail-label">

                        <i class="fa fa-briefcase"></i>

                        Vacante

                    </span>

                    <span
                        class="patch-detail-value"
                        id="detalleVacante"
                    >
                        Sin vacante
                    </span>

                </div>


                <div class="patch-detail-item">

                    <span class="patch-detail-label">

                        <i class="fa fa-calendar"></i>

                        Fecha de postulación

                    </span>

                    <span
                        class="patch-detail-value"
                        id="detalleFecha"
                    >
                        Sin fecha
                    </span>

                </div>


                <div class="patch-detail-item">

                    <span class="patch-detail-label">

                        <i class="fa fa-location-dot"></i>

                        Ubicación

                    </span>

                    <span
                        class="patch-detail-value"
                        id="detalleUbicacion"
                    >
                        No especificada
                    </span>

                </div>


                <div class="patch-detail-item">

                    <span class="patch-detail-label">

                        <i class="fa fa-building"></i>

                        Modalidad

                    </span>

                    <span
                        class="patch-detail-value"
                        id="detalleModalidad"
                    >
                        No especificada
                    </span>

                </div>

            </div>


            <div class="patch-modal-section">

                <h3>
                    Comentarios del candidato
                </h3>

                <div
                    id="detalleComentarios"
                    class="patch-comments"
                >
                    Sin comentarios.
                </div>

            </div>


            
<div class="patch-modal-section">
    <h3>Currículum vitae</h3>

    <div class="patch-cv-card">
        <div class="patch-cv-info">
            <div class="patch-cv-icon">
                <i class="fa fa-file-pdf"></i>
            </div>

            <div>
                <div class="patch-cv-name" id="detalleCVNombre">CV.pdf</div>
                <div class="patch-cv-label">Documento PDF</div>
            </div>
        </div>

        <a
            href="#"
            id="btnVerCV"
            class="patch-cv-button"
            target="_blank"
            rel="noopener noreferrer"
            title="Abrir CV en otra pestaña"
            style="display: none;"
        >
            <i class="fa fa-file-pdf"></i> Abrir en otra pestaña
        </a>
    </div>

    <div
        id="contenedorVisorCV"
        class="patch-cv-viewer-container"
        style="display: none;"
    >
        <iframe
            id="detalleCVVisor"
            class="patch-cv-viewer"
            title="Visor del currículum vitae"
            src="about:blank"
            style="width: 100%; height: 600px; border: 0;"
        ></iframe>
    </div>

    <p id="mensajeSinCV" style="display: none;">
        Esta postulación no tiene un currículum vitae disponible.
    </p>
</div>



            <div class="patch-modal-section">

                <h3>
                    Estado de la postulación
                </h3>

                <div
                    class="patch-status-selector"
                    id="selectorEstado"
                >

                    <button
                        type="button"
                        class="patch-status-option"
                        data-estado="nueva"
                        onclick="seleccionarEstado(this)"
                    >

                        <span class="patch-status-option-icon">

                            <i class="fa fa-clock"></i>

                        </span>

                        <span>
                            Por revisar
                        </span>

                    </button>


                    <button
                        type="button"
                        class="patch-status-option"
                        data-estado="en_proceso"
                        onclick="seleccionarEstado(this)"
                    >

                        <span class="patch-status-option-icon">

                            <i class="fa fa-spinner"></i>

                        </span>

                        <span>
                            En proceso
                        </span>

                    </button>


                    <button
                        type="button"
                        class="patch-status-option"
                        data-estado="entrevista"
                        onclick="seleccionarEstado(this)"
                    >

                        <span class="patch-status-option-icon">

                            <i class="fa fa-comments"></i>

                        </span>

                        <span>
                            Entrevista
                        </span>

                    </button>


                    <button
                        type="button"
                        class="patch-status-option"
                        data-estado="examen_medico"
                        onclick="seleccionarEstado(this)"
                    >

                        <span class="patch-status-option-icon">

                            <i class="fa fa-stethoscope"></i>

                        </span>

                        <span>
                            Examen médico
                        </span>

                    </button>


                    <button
                        type="button"
                        class="patch-status-option"
                        data-estado="estudio_socioeconomico"
                        onclick="seleccionarEstado(this)"
                    >

                        <span class="patch-status-option-icon">

                            <i class="fa fa-house-user"></i>

                        </span>

                        <span>
                            Estudio socioeconómico
                        </span>

                    </button>


                    <button
                        type="button"
                        class="patch-status-option"
                        data-estado="aceptado"
                        onclick="seleccionarEstado(this)"
                    >

                        <span class="patch-status-option-icon">

                            <i class="fa fa-circle-check"></i>

                        </span>

                        <span>
                            Aceptado
                        </span>

                    </button>


                    <button
                        type="button"
                        class="patch-status-option"
                        data-estado="descartado"
                        onclick="seleccionarEstado(this)"
                    >

                        <span class="patch-status-option-icon">

                            <i class="fa fa-circle-xmark"></i>

                        </span>

                        <span>
                            Descartado
                        </span>

                    </button>

                </div>

            </div>


            <!-- SECCIÓN: DETECCIÓN Y CONSULTA DE POSTULACIONES ANTERIORES / DUPLICADOS -->
            <div class="patch-modal-section" id="seccionHistorialCandidato" style="display: none;">

                <div class="patch-history-section-header">
                    <h3>
                        <i class="fa fa-clock-rotate-left" style="color: #159a5b;"></i>
                        Otras postulaciones de este candidato
                    </h3>
                    <span class="patch-badge-counter" id="contadorOtrasPostulaciones">0 anteriores</span>
                </div>

                <p class="patch-history-description">
                    Se identificaron registros adicionales para este candidato mediante su correo electrónico o datos de contacto. Puedes consultar sus procesos anteriores:
                </p>

                <div id="listaOtrasPostulaciones" class="patch-candidate-history-list">
                    <!-- Renderizado dinámico desde postulaciones-modal.js -->
                </div>

            </div>


            <!-- SECCIÓN: COMUNICACIÓN Y ENVÍO DE CORREOS -->
            <div class="patch-modal-section">

                <h3>
                    <i class="fa fa-envelope-open-text" style="color: #2563eb;"></i>
                    Comunicación y Seguimiento
                </h3>

                <div class="patch-communication-card">

                    <div id="bannerUltimoCorreo" class="patch-mail-status-banner" style="display: none;">
                        <i class="fa fa-envelope-circle-check"></i>
                        <span id="textoUltimoCorreo">Último correo enviado: Sin registros</span>
                    </div>

                    <div id="avisoSugerenciaEntrevista" class="patch-interview-highlight-tip" style="display: none;">
                        <i class="fa fa-circle-info"></i>
                        <span id="textoSugerenciaEstado">
                            Utiliza el botón correspondiente para enviar la notificación al postulante. Recuerda pulsar <strong>"Guardar cambios"</strong> para aplicar el cambio de estatus.
                        </span>
                    </div>

                    <div class="patch-email-buttons-grid">
                        <button
                            type="button"
                            id="btnCorreoPositivoDinamico"
                            class="patch-btn-mail-action positive"
                            data-tipo-correo="positivo"
                            onclick="abrirModalEnviarCorreo(this.dataset.tipoCorreo || 'positivo')"
                            title="Enviar correo correspondiente al estatus seleccionado"
                        >
                            <i class="fa fa-envelope-circle-check" id="iconoCorreoPositivo"></i>
                            <span id="textoCorreoPositivo">Enviar correo positivo / Citar</span>
                        </button>

                        <button
                            type="button"
                            class="patch-btn-mail-action negative"
                            onclick="abrirModalEnviarCorreo('negativo')"
                            title="Enviar carta de agradecimiento y descarte"
                        >
                            <i class="fa fa-envelope-open"></i>
                            <span>Enviar correo negativo</span>
                        </button>
                    </div>

                </div>

            </div>


            <div class="patch-modal-section">

                <h3>
                    Comentario de seguimiento
                </h3>

                <p class="patch-followup-description">
                    Agrega una nota interna para llevar el seguimiento de esta postulación.
                </p>

                <textarea
                    id="comentarioSeguimiento"
                    class="patch-followup-textarea"
                    rows="4"
                    maxlength="2000"
                    placeholder="Ej. Aspirante rechazado por falta de experiencia en el puesto..."
                ></textarea>

            </div>

        </div>


        <div class="patch-modal-footer">

            <button
                type="button"
                class="patch-modal-footer-button secondary"
                onclick="cerrarPostulacion()"
            >

                <i class="fa fa-xmark"></i>

                Cerrar

            </button>


            <button
                type="button"
                class="patch-modal-footer-button primary"
                onclick="guardarEstado()"
            >

                <i class="fa fa-floppy-disk"></i>

                Guardar cambios

            </button>

        </div>

    </div>
</div>

<?php
require_once __DIR__ . '/modal_enviar_correo.php';
?>

/**
 * ============================================================
 * MODAL DE POSTULACIÓN
 * Patch_BolsaTrabajo
 * ============================================================
 *
 * Funciones:
 * - Cargar detalle de postulación mediante API
 * - Abrir y cerrar el modal
 * - Mostrar información del candidato y su CV
 * - Seleccionar y guardar el estado
 * - Guardar comentario de seguimiento
 * - Actualizar el listado
 * - Manejar Escape y clic fuera del modal
 * - Mostrar mensajes Toast compatibles con las clases
 *   específicas de Admin_Detalle_Postulacion.php
 *
 * ============================================================
 */
(function (window, document) {
    'use strict';

    /* ============================================================
       VARIABLES
       ============================================================ */
    let postulacionActual = null;
    let estadoSeleccionado = null;
    let toastTimer = null;

    /* ============================================================
       OBTENER ELEMENTO
       ============================================================ */
    function obtenerElemento(id) {
        return document.getElementById(id);
    }

    /* ============================================================
       OBTENER INICIALES
       ============================================================ */
    function obtenerIniciales(nombre) {
        nombre = String(nombre || '').trim();

        if (!nombre) {
            return '?';
        }

        const partes = nombre.split(/\s+/);
        let resultado = partes[0].charAt(0);

        if (partes.length > 1) {
            resultado += partes[partes.length - 1].charAt(0);
        }

        return resultado.toUpperCase();
    }

    /* ============================================================
       FORMATEAR FECHA
       ============================================================ */
    function formatearFechaJS(fecha) {
        if (!fecha) {
            return 'Sin fecha';
        }

        const valor = String(fecha);
        const partes = valor.split(' ');

        if (partes.length < 2) {
            return valor;
        }

        const fechaPartes = partes[0].split('-');

        if (fechaPartes.length !== 3) {
            return valor;
        }

        const hora = partes[1] ? partes[1].substring(0, 5) : '';

        return (
            fechaPartes[2] + '/' +
            fechaPartes[1] + '/' +
            fechaPartes[0] +
            (hora ? ' ' + hora : '')
        );
    }

    /* ============================================================
       OBTENER NOMBRE DEL ARCHIVO
       ============================================================ */
    function obtenerNombreArchivo(ruta) {
        if (!ruta) {
            return '';
        }

        const partes = String(ruta)
            .replace(/\\/g, '/')
            .split('/');

        return partes[partes.length - 1] || '';
    }

    /* ============================================================
       OBTENER RUTA DEL CV
       ============================================================ */
    function obtenerRutaCV(ruta) {
        if (!ruta) {
            return '#';
        }

        ruta = String(ruta).replace(/\\/g, '/');

        if (
            ruta.indexOf('http://') === 0 ||
            ruta.indexOf('https://') === 0
        ) {
            return ruta;
        }

        if (ruta.indexOf('/') === 0) {
            return ruta;
        }

        if (ruta.indexOf('backend/') === 0) {
            return '../' + ruta;
        }

        return '../../../../../' + ruta;
    }

    /* ============================================================
       MOSTRAR TOAST
       Compatible con clases específicas y genéricas.
       ============================================================ */
    
    function mostrarToast(mensaje, error = false) {
        const toast = obtenerElemento('patchToast');

        if (!toast) {
            console.warn('No se encontró el elemento #patchToast.');
            return;
        }

        if (toastTimer !== null) {
            clearTimeout(toastTimer);
            toastTimer = null;
        }

        /*
        * Detectar la vista mediante la clase del contenedor.
        * No modificar las clases originales del toast de detalle.
        */
        const esDetalle = toast.classList.contains(
            'patch-toast-detalle_postulacion'
        );

        const claseIcono = esDetalle
            ? 'patch-toast-icon-detalle_postulacion'
            : 'patch-toast-icon';

        const claseContenido = esDetalle
            ? 'patch-toast-content-detalle_postulacion'
            : 'patch-toast-content';

        /*
        * Obtener o crear el icono correspondiente a la vista.
        */
        let icono = toast.querySelector('.' + claseIcono);

        if (!icono) {
            icono = document.createElement('div');
            icono.className = claseIcono;
            toast.prepend(icono);
        }

        /*
        * Obtener o crear el contenido correspondiente a la vista.
        */
        let contenido = toast.querySelector('.' + claseContenido);

        if (!contenido) {
            contenido = document.createElement('div');
            contenido.className = claseContenido;
            toast.appendChild(contenido);
        }

        /*
        * Crear o recuperar título y mensaje sin reemplazar
        * las clases específicas de cada vista.
        */
        let titulo = contenido.querySelector('strong');

        if (!titulo) {
            titulo = document.createElement('strong');
            contenido.appendChild(titulo);
        }

        let texto = contenido.querySelector('span');

        if (!texto) {
            texto = document.createElement('span');
            contenido.appendChild(texto);
        }

        /*
        * Actualizar icono, título y mensaje.
        */
        icono.innerHTML = error
            ? '<i class="fa fa-xmark" aria-hidden="true"></i>'
            : '<i class="fa fa-check" aria-hidden="true"></i>';

        titulo.textContent = error
            ? 'No se pudo realizar el cambio'
            : (esDetalle
                ? 'Cambio realizado exitosamente'
                : '¡Cambio realizado!');

        texto.textContent = String(
            mensaje || (
                error
                    ? 'No fue posible completar la operación.'
                    : 'El estado de la postulación se actualizó correctamente.'
            )
        );

        /*
        * Restablecer las clases de estado.
        * En la vista de detalle se conserva su clase base original.
        */
        toast.classList.remove('show', 'success', 'error');

        void toast.offsetWidth;

        toast.classList.add(error ? 'error' : 'success');
        toast.classList.add('show');

        /*
        * Ocultar la notificación después de 3.5 segundos.
        */
        toastTimer = setTimeout(function () {
            toast.classList.remove('show');
            toastTimer = null;
        }, 3500);
    }

    /* ============================================================
       CARGAR POSTULACIÓN
       ============================================================ */
    function cargarPostulacion(id) {
        const postulacionId = parseInt(id, 10);

        if (!Number.isFinite(postulacionId) || postulacionId <= 0) {
            mostrarToast('La postulación indicada no es válida.', true);
            return;
        }

        if (
            !window.PostulacionesAPI ||
            typeof window.PostulacionesAPI.obtenerDetalle !== 'function'
        ) {
            mostrarToast(
                'No fue posible cargar el detalle de la postulación.',
                true
            );
            return;
        }

        window.PostulacionesAPI
            .obtenerDetalle(postulacionId)
            .then(function (respuesta) {
                if (!respuesta || respuesta.ok === false) {
                    throw new Error(
                        respuesta && respuesta.mensaje
                            ? respuesta.mensaje
                            : 'No fue posible obtener la información de la postulación.'
                    );
                }

                if (
                    !respuesta.datos ||
                    typeof respuesta.datos !== 'object'
                ) {
                    throw new Error(
                        'La respuesta del servidor no contiene los datos de la postulación.'
                    );
                }

                abrirPostulacion(respuesta.datos);
            })
            .catch(function (error) {
                mostrarToast(
                    error && error.message
                        ? error.message
                        : 'No fue posible cargar la postulación.',
                    true
                );
            });
    }

    /* ============================================================
       ABRIR POSTULACIÓN
       ============================================================ */
    
   
    function abrirPostulacion(postulacion) {
        if (!postulacion || typeof postulacion !== 'object') {
            return;
        }

        postulacionActual = postulacion;
        estadoSeleccionado = postulacion.estado || 'nueva';

        const modal = obtenerElemento('modalPostulacion');

        if (!modal) {
            return;
        }

        document.querySelectorAll(
            '.patch-footer-button.primary, .patch-modal-footer-button.primary'
        ).forEach(function (boton) {
            boton.disabled = false;
        });

        const nombre = postulacion.nombre_completo || 'Sin nombre';
        const correo = postulacion.correo || 'Sin correo';
        const telefono = postulacion.telefono || 'Sin teléfono';

        // La API devuelve los datos de la vacante dentro de postulacion.vacante.
        const datosVacante =
            postulacion.vacante &&
            typeof postulacion.vacante === 'object'
                ? postulacion.vacante
                : {};

        // Compatibilidad con propiedades directas y con la estructura anidada.
        const idBolsa = postulacion.id_bolsa ?? datosVacante.id;

        const tieneVacante =
            idBolsa !== null &&
            idBolsa !== undefined &&
            String(idBolsa).trim() !== '' &&
            Number(idBolsa) > 0;

        const vacante = tieneVacante
            ? (
                datosVacante.titulo ||
                postulacion.vacante_titulo ||
                'Vacante sin título'
            )
            : 'CV General / Postulación espontánea';

        const ubicacion = tieneVacante
            ? (
                datosVacante.ubicacion ||
                postulacion.vacante_ubicacion ||
                'No especificada'
            )
            : 'No especificada';

        const modalidad = tieneVacante
            ? (
                datosVacante.modalidad ||
                postulacion.vacante_modalidad ||
                'No especificada'
            )
            : 'No especificada';

        const modalAvatar = obtenerElemento('modalAvatar');

        if (modalAvatar) {
            modalAvatar.textContent = obtenerIniciales(nombre);
        }

        const modalNombre = obtenerElemento('modalNombre');

        if (modalNombre) {
            modalNombre.textContent = nombre;
        }

        const modalCorreo = obtenerElemento('modalCorreo');

        if (modalCorreo) {
            modalCorreo.textContent = correo;
        }

        const detalleCorreo = obtenerElemento('detalleCorreo');

        if (detalleCorreo) {
            detalleCorreo.textContent = correo;
        }

        const detalleTelefono = obtenerElemento('detalleTelefono');

        if (detalleTelefono) {
            detalleTelefono.textContent = telefono;
        }

        const detalleVacante = obtenerElemento('detalleVacante');

        if (detalleVacante) {
            detalleVacante.textContent = vacante;
        }

        const detalleFecha = obtenerElemento('detalleFecha');

        if (detalleFecha) {
            detalleFecha.textContent = formatearFechaJS(
                postulacion.fecha_postulacion
            );
        }

        const detalleUbicacion = obtenerElemento('detalleUbicacion');

        if (detalleUbicacion) {
            detalleUbicacion.textContent = ubicacion;
        }

        const detalleModalidad = obtenerElemento('detalleModalidad');

        if (detalleModalidad) {
            detalleModalidad.textContent = modalidad;
        }

        const comentarios = obtenerElemento('detalleComentarios');

        if (comentarios) {
            const textoComentarios = String(
                postulacion.comentarios || ''
            ).trim();

            if (textoComentarios !== '') {
                comentarios.textContent = textoComentarios;
                comentarios.classList.remove('empty');
            } else {
                comentarios.textContent =
                    'El candidato no agregó comentarios.';
                comentarios.classList.add('empty');
            }
        }

        const comentarioSeguimiento = obtenerElemento(
            'comentarioSeguimiento'
        );

        if (comentarioSeguimiento) {
            comentarioSeguimiento.value = String(
                postulacion.comentario_seguimiento || ''
            );
        }

        // Actualizar el nombre y el visor del CV.
        const rutaCV = String(postulacion.cv || '').trim();
        const detalleCVNombre = obtenerElemento('detalleCVNombre');

        if (detalleCVNombre) {
            detalleCVNombre.textContent = rutaCV
                ? obtenerNombreArchivo(rutaCV)
                : 'CV.pdf';
        }

        const btnCV = obtenerElemento('btnVerCV');
        const visorCV = obtenerElemento('detalleCVVisor');
        const contenedorVisorCV = obtenerElemento('contenedorVisorCV');
        const mensajeSinCV = obtenerElemento('mensajeSinCV');

        const idPostulacion = Number(
            postulacion.id || postulacion.id_postulacion || 0
        );

        if (rutaCV && idPostulacion > 0) {
            const urlCV = 'api/ver_cv.php?id=' +
                encodeURIComponent(idPostulacion);

            if (btnCV) {
                btnCV.href = urlCV;
                btnCV.target = '_blank';
                btnCV.rel = 'noopener noreferrer';
                btnCV.style.display = 'inline-flex';
            }

            if (visorCV) {
                visorCV.src = urlCV;
            }

            if (contenedorVisorCV) {
                contenedorVisorCV.style.display = 'block';
            }

            if (mensajeSinCV) {
                mensajeSinCV.style.display = 'none';
            }
        } else {
            if (btnCV) {
                btnCV.removeAttribute('href');
                btnCV.style.display = 'none';
            }

            if (visorCV) {
                visorCV.src = 'about:blank';
            }

            if (contenedorVisorCV) {
                contenedorVisorCV.style.display = 'none';
            }

            if (mensajeSinCV) {
                mensajeSinCV.style.display = 'block';
            }
        }

        // Actualizar el estado de la postulación.
        actualizarSelectorEstado();

        // Actualizar banner de último correo enviado si existe
        const bannerUltimoCorreo = obtenerElemento('bannerUltimoCorreo');
        const textoUltimoCorreo = obtenerElemento('textoUltimoCorreo');
        if (bannerUltimoCorreo && textoUltimoCorreo) {
            if (postulacion.tipo_ultimo_correo && postulacion.fecha_ultimo_correo) {
                const tipoTexto = typeof window.obtenerEtiquetaTipoCorreo === 'function'
                    ? window.obtenerEtiquetaTipoCorreo(postulacion.tipo_ultimo_correo)
                    : (postulacion.tipo_ultimo_correo === 'positivo' ? 'Positivo / Cita' : postulacion.tipo_ultimo_correo);
                textoUltimoCorreo.textContent = 'Último correo enviado: ' + tipoTexto + ' (' + formatearFechaJS(postulacion.fecha_ultimo_correo) + ')';
                bannerUltimoCorreo.className = 'patch-mail-status-banner has-email';
                bannerUltimoCorreo.style.display = 'flex';
            } else {
                textoUltimoCorreo.textContent = 'No se ha enviado correo previo a este candidato.';
                bannerUltimoCorreo.className = 'patch-mail-status-banner';
                bannerUltimoCorreo.style.display = 'flex';
            }
        }

        // Sincronizar botón de correo y aviso contextual según el estado
        actualizarAccionesCorreoPorEstado(estadoSeleccionado);

        // Renderizar sección de historial de otras postulaciones del candidato (detección de registros previos)
        const seccionHistorial = obtenerElemento('seccionHistorialCandidato');
        const contadorOtras = obtenerElemento('contadorOtrasPostulaciones');
        const listaOtras = obtenerElemento('listaOtrasPostulaciones');

        if (seccionHistorial && listaOtras) {
            const otras = Array.isArray(postulacion.otras_postulaciones)
                ? postulacion.otras_postulaciones
                : [];

            if (otras.length > 0) {
                if (contadorOtras) {
                    contadorOtras.textContent = otras.length === 1
                        ? '1 postulación adicional'
                        : otras.length + ' postulaciones adicionales';
                }

                let htmlHistorial = '';
                otras.forEach(function (op) {
                    const mapaEstadosHist = {
                        nueva:                  { clase: 'review',        label: 'Por revisar' },
                        en_proceso:             { clase: 'process',       label: 'En proceso' },
                        entrevista:             { clase: 'interview',     label: 'Entrevista' },
                        examen_medico:          { clase: 'medical',       label: 'Examen médico' },
                        estudio_socioeconomico: { clase: 'socioeconomic', label: 'Estudio socioeconómico' },
                        aceptado:               { clase: 'accepted',      label: 'Aceptado' },
                        descartado:             { clase: 'rejected',      label: 'Descartado' }
                    };
                    const infoHist = mapaEstadosHist[op.estado] || { clase: 'review', label: 'Por revisar' };
                    const estadoClass = infoHist.clase;
                    const estadoLabel = infoHist.label;

                    const fechaFormat = formatearFechaJS(op.fecha_postulacion);
                    const citaTexto = op.fecha_entrevista ? ' &bull; <i class="fa fa-calendar-check" style="color:#159a5b;"></i> Cita: ' + formatearFechaJS(op.fecha_entrevista) : '';

                    htmlHistorial += `
                        <div class="patch-history-card">
                            <div class="patch-history-main">
                                <div class="patch-history-vacante">
                                    <i class="fa fa-briefcase"></i>
                                    <strong>${op.vacante_titulo || 'CV General'}</strong>
                                </div>
                                <div class="patch-history-meta">
                                    <span><i class="fa fa-calendar-alt"></i> ${fechaFormat}</span>
                                    <span><i class="fa fa-building"></i> ${op.vacante_modalidad || 'N/A'}</span>
                                    ${citaTexto}
                                </div>
                            </div>
                            <div class="patch-history-actions">
                                <span class="patch-status ${estadoClass}">
                                    ${estadoLabel}
                                </span>
                                <button type="button" class="patch-history-btn-view" onclick="cargarPostulacion(${op.id})" title="Consultar esta postulación del candidato">
                                    <i class="fa fa-eye"></i> Consultar
                                </button>
                            </div>
                        </div>
                    `;
                });

                listaOtras.innerHTML = htmlHistorial;
                seccionHistorial.style.display = 'block';
            } else {
                seccionHistorial.style.display = 'none';
                listaOtras.innerHTML = '';
            }
        }

        // Mostrar el modal.
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';

        const botonCerrar = modal.querySelector('.patch-modal-close');

        if (botonCerrar) {
            setTimeout(function () {
                botonCerrar.focus();
            }, 50);
        }
    }



    /* ============================================================
       CERRAR POSTULACIÓN
       ============================================================ */
    
    function cerrarPostulacion() {
        const modal = obtenerElemento('modalPostulacion');

        if (!modal) {
            return;
        }

        // Cerrar el modal.
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');

        // Restaurar el desplazamiento de la página.
        document.body.style.overflow = '';

        // Limpiar el visor PDF para detener su visualización.
        const visorCV = obtenerElemento('detalleCVVisor');

        if (visorCV) {
            visorCV.src = 'about:blank';
        }

        // Ocultar el contenedor del visor.
        const contenedorVisorCV = obtenerElemento('contenedorVisorCV');

        if (contenedorVisorCV) {
            contenedorVisorCV.style.display = 'none';
        }

        // Ocultar el botón para abrir el CV.
        const btnCV = obtenerElemento('btnVerCV');

        if (btnCV) {
            btnCV.removeAttribute('href');
            btnCV.style.display = 'none';
        }

        // Restablecer el mensaje de CV no disponible.
        const mensajeSinCV = obtenerElemento('mensajeSinCV');

        if (mensajeSinCV) {
            mensajeSinCV.style.display = 'none';
        }

        // Limpiar los datos de la postulación seleccionada.
        postulacionActual = null;
        estadoSeleccionado = null;
    }


    /* ============================================================
       SINCRONIZAR BOTÓN DE CORREO Y AVISO SEGÚN ESTADO
       ============================================================ */
    function actualizarAccionesCorreoPorEstado(estado) {
        const btnPos = obtenerElemento('btnCorreoPositivoDinamico');
        const iconoPos = obtenerElemento('iconoCorreoPositivo');
        const textoPos = obtenerElemento('textoCorreoPositivo');
        const aviso = obtenerElemento('avisoSugerenciaEntrevista');
        const textoAviso = obtenerElemento('textoSugerenciaEstado');

        const configuracion = {
            nueva: {
                mostrarPos: true,
                tipo: 'positivo',
                icono: 'fa fa-envelope-circle-check',
                boton: 'Enviar correo positivo / Citar',
                aviso: ''
            },
            en_proceso: {
                mostrarPos: true,
                tipo: 'positivo',
                icono: 'fa fa-calendar-check',
                boton: 'Enviar correo: Cita / En proceso',
                aviso: 'Has seleccionado <strong>En proceso</strong>. Puedes enviar la plantilla positiva de cita o el correo negativo. Recuerda pulsar <strong>"Guardar cambios"</strong> para aplicar el estatus.'
            },
            entrevista: {
                mostrarPos: true,
                tipo: 'positivo',
                icono: 'fa fa-calendar-check',
                boton: 'Enviar correo: Cita de entrevista',
                aviso: 'Has seleccionado <strong>Entrevista</strong>. Utiliza el botón de cita para agendar la fecha y hora acordada por teléfono y pulsa <strong>"Guardar cambios"</strong> para aplicar el estatus.'
            },
            examen_medico: {
                mostrarPos: true,
                tipo: 'examen_medico',
                icono: 'fa fa-stethoscope',
                boton: 'Enviar correo: Examen médico',
                aviso: 'Has seleccionado <strong>Examen médico</strong>. Utiliza el botón para enviar la plantilla de examen médico con fecha y horario, y pulsa <strong>"Guardar cambios"</strong> para aplicar el estatus.'
            },
            estudio_socioeconomico: {
                mostrarPos: true,
                tipo: 'estudio_socioeconomico',
                icono: 'fa fa-house-user',
                boton: 'Enviar correo: Estudio socioeconómico',
                aviso: 'Has seleccionado <strong>Estudio socioeconómico</strong>. Utiliza el botón para enviar la plantilla correspondiente y pulsa <strong>"Guardar cambios"</strong> para aplicar el estatus.'
            },
            aceptado: {
                mostrarPos: true,
                tipo: 'aceptado',
                icono: 'fa fa-file-signature',
                boton: 'Enviar correo: Aceptado / Papelería',
                aviso: 'Has seleccionado <strong>Aceptado</strong>. Utiliza el botón para felicitar al candidato y enviar la lista de papelería para firma de contrato. No olvides pulsar <strong>"Guardar cambios"</strong>.'
            },
            descartado: {
                mostrarPos: false,
                tipo: 'negativo',
                icono: 'fa fa-envelope-open',
                boton: '',
                aviso: 'Has seleccionado <strong>Descartado</strong>. Puedes enviar el correo negativo de agradecimiento y cierre. Recuerda pulsar <strong>"Guardar cambios"</strong> para aplicar el estatus.'
            }
        };

        const cfg = configuracion[estado] || configuracion.nueva;

        if (btnPos) {
            btnPos.style.display = cfg.mostrarPos ? 'inline-flex' : 'none';
            btnPos.dataset.tipoCorreo = cfg.tipo;
        }
        if (iconoPos && cfg.mostrarPos) {
            iconoPos.className = cfg.icono;
        }
        if (textoPos && cfg.mostrarPos) {
            textoPos.textContent = cfg.boton;
        }

        if (aviso && textoAviso) {
            if (cfg.aviso) {
                textoAviso.innerHTML = cfg.aviso;
                aviso.style.display = 'flex';
            } else {
                aviso.style.display = 'none';
            }
        }
    }

    /* ============================================================
       SELECCIONAR ESTADO
       ============================================================ */
    function seleccionarEstado(button) {
        if (!button) {
            return;
        }

        estadoSeleccionado = button.dataset.estado || 'nueva';
        actualizarSelectorEstado();
        actualizarAccionesCorreoPorEstado(estadoSeleccionado);
    }

    /* ============================================================
       ACTUALIZAR SELECTOR DE ESTADO
       ============================================================ */
    function actualizarSelectorEstado() {
        document.querySelectorAll('.patch-status-option').forEach(
            function (button) {
                button.classList.toggle(
                    'active',
                    button.dataset.estado === estadoSeleccionado
                );
            }
        );
    }

    /* ============================================================
       ACTUALIZAR ESTADO EN EL LISTADO
       ============================================================ */
    function actualizarEstadoEnListado(id, estado) {
        const fila = document.querySelector(
            'tr[data-postulacion-id="' + id + '"]'
        );

        if (!fila) {
            console.warn(
                'No se encontró la fila de la postulación:',
                id
            );
            return;
        }

        const estados = {
            nueva: {
                texto: 'Por revisar',
                clase: 'review'
            },
            en_proceso: {
                texto: 'En proceso',
                clase: 'process'
            },
            entrevista: {
                texto: 'Entrevista',
                clase: 'interview'
            },
            examen_medico: {
                texto: 'Examen médico',
                clase: 'medical'
            },
            estudio_socioeconomico: {
                texto: 'Estudio socioeconómico',
                clase: 'socioeconomic'
            },
            aceptado: {
                texto: 'Aceptado',
                clase: 'accepted'
            },
            descartado: {
                texto: 'Descartado',
                clase: 'rejected'
            }
        };

        const estadoActual = estados[estado] || {
            texto: estado,
            clase: ''
        };

        fila.dataset.estado = estado;

        const estadoElemento = fila.querySelector('.patch-status');

        if (!estadoElemento) {
            console.warn(
                'No se encontró el elemento visual del estado para la postulación:',
                id
            );
            return;
        }

        estadoElemento.classList.remove(
            'review',
            'process',
            'interview',
            'medical',
            'socioeconomic',
            'accepted',
            'rejected'
        );

        if (estadoActual.clase) {
            estadoElemento.classList.add(estadoActual.clase);
        }

        estadoElemento.dataset.estado = estado;
        estadoElemento.textContent = estadoActual.texto;
    }

    /* ============================================================
       GUARDAR ESTADO Y COMENTARIO
       ============================================================ */
    function guardarEstado() {
        if (!postulacionActual) {
            return;
        }

        if (!estadoSeleccionado) {
            estadoSeleccionado = 'nueva';
        }

        const id = parseInt(postulacionActual.id, 10);

        if (!Number.isFinite(id) || id <= 0) {
            mostrarToast('La postulación indicada no es válida.', true);
            return;
        }

        const campoComentario = obtenerElemento('comentarioSeguimiento');

        const comentarioSeguimiento = campoComentario
            ? String(campoComentario.value || '').trim()
            : '';

        if (
            window.PostulacionesAPI &&
            typeof window.PostulacionesAPI.actualizarEstado === 'function'
        ) {
            const botones = document.querySelectorAll(
                '.patch-footer-button.primary, .patch-modal-footer-button.primary'
            );

            botones.forEach(function (boton) {
                boton.disabled = true;
            });

            window.PostulacionesAPI
                .actualizarEstado(
                    id,
                    estadoSeleccionado,
                    comentarioSeguimiento
                )
                .then(function (respuesta) {
                    if (!respuesta || respuesta.ok === false) {
                        throw new Error(
                            respuesta && respuesta.mensaje
                                ? respuesta.mensaje
                                : 'No fue posible actualizar la postulación.'
                        );
                    }

                    postulacionActual.estado = estadoSeleccionado;
                    postulacionActual.comentario_seguimiento =
                        comentarioSeguimiento;

                    if (
                        respuesta.datos &&
                        typeof respuesta.datos === 'object'
                    ) {
                        if (respuesta.datos.estado) {
                            postulacionActual.estado =
                                respuesta.datos.estado;
                            estadoSeleccionado = respuesta.datos.estado;
                        }

                        if (
                            Object.prototype.hasOwnProperty.call(
                                respuesta.datos,
                                'comentario_seguimiento'
                            )
                        ) {
                            postulacionActual.comentario_seguimiento =
                                String(
                                    respuesta.datos.comentario_seguimiento || ''
                                );
                        }
                    }

                    actualizarEstadoEnListado(
                        id,
                        estadoSeleccionado
                    );

                    botones.forEach(function (boton) {
                        boton.disabled = false;
                    });

                    mostrarToast(
                        respuesta.mensaje ||
                        'Cambios guardados correctamente.',
                        false
                    );

                    setTimeout(function () {
                        cerrarPostulacion();
                    }, 500);
                })
                .catch(function (error) {
                    botones.forEach(function (boton) {
                        boton.disabled = false;
                    });

                    mostrarToast(
                        error && error.message
                            ? error.message
                            : 'No fue posible actualizar la postulación.',
                        true
                    );
                });

            return;
        }

        /* ========================================================
           COMPATIBILIDAD CON FORMULARIO POST
           ======================================================== */
        const inputId = obtenerElemento('estadoPostulacionId');
        const inputEstado = obtenerElemento('estadoPostulacionValor');
        const formulario = obtenerElemento('formActualizarEstado');

        if (!inputId || !inputEstado || !formulario) {
            mostrarToast(
                'No fue posible preparar la actualización del estado.',
                true
            );
            return;
        }

        inputId.value = String(id);
        inputEstado.value = estadoSeleccionado;

        const inputComentario = formulario.querySelector(
            '[name="comentario_seguimiento"]'
        );

        if (inputComentario) {
            inputComentario.value = comentarioSeguimiento;
        }

        formulario.submit();
    }

    /* ============================================================
       CERRAR CON ESCAPE
       ============================================================ */
    function manejarTecla(event) {
        if (event.key === 'Escape' && postulacionActual) {
            cerrarPostulacion();
        }
    }

    /* ============================================================
       CERRAR AL HACER CLIC FUERA
       ============================================================ */
    function manejarClickModal(event) {
        const modal = obtenerElemento('modalPostulacion');

        if (!modal) {
            return;
        }

        if (event.target === modal) {
            cerrarPostulacion();
        }
    }

    /* ============================================================
       INICIALIZACIÓN
       ============================================================ */
    function inicializarModal() {
        const modal = obtenerElemento('modalPostulacion');

        document.addEventListener('keydown', manejarTecla);

        if (modal) {
            modal.addEventListener('click', manejarClickModal);
        }
    }

    /* ============================================================
       EXPONER FUNCIONES GLOBALMENTE
       ============================================================ */
    window.obtenerPostulacionActual = function () {
        return postulacionActual;
    };
    window.cargarPostulacion = cargarPostulacion;
    window.abrirPostulacion = abrirPostulacion;
    window.cerrarPostulacion = cerrarPostulacion;
    window.seleccionarEstado = seleccionarEstado;
    window.actualizarSelectorEstado = actualizarSelectorEstado;
    window.guardarEstado = guardarEstado;
    window.mostrarToast = mostrarToast;
    window.obtenerIniciales = obtenerIniciales;
    window.formatearFechaJS = formatearFechaJS;
    window.obtenerNombreArchivo = obtenerNombreArchivo;
    window.obtenerRutaCV = obtenerRutaCV;

    /* ============================================================
       ARRANQUE
       ============================================================ */
    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            inicializarModal
        );
    } else {
        inicializarModal();
    }

})(window, document);
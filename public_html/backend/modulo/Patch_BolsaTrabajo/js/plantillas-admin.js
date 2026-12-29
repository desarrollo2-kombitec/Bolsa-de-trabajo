/**
 * ============================================================
 * JAVASCRIPT - ADMINISTRACIÓN DE PLANTILLAS DE CORREO
 * Proyecto: Patch_BolsaTrabajo
 * Archivo: public_html/backend/modulo/Patch_BolsaTrabajo/js/plantillas-admin.js
 * ============================================================
 */
(function (window, document) {
    'use strict';

    let toastTimer = null;

    const DIAS_SEMANA = [
        { clave: 'lunes',     label: 'Lunes' },
        { clave: 'martes',    label: 'Martes' },
        { clave: 'miercoles', label: 'Miércoles' },
        { clave: 'jueves',    label: 'Jueves' },
        { clave: 'viernes',   label: 'Viernes' },
        { clave: 'sabado',    label: 'Sábado' },
        { clave: 'domingo',   label: 'Domingo' }
    ];

    const NOMBRES_DIAS = {
        lunes: 'Lunes',
        martes: 'Martes',
        miercoles: 'Miércoles',
        jueves: 'Jueves',
        viernes: 'Viernes',
        sabado: 'Sábado',
        domingo: 'Domingo'
    };

    const ETIQUETAS_PLANTILLA = {
        positivo: 'ENTREVISTA',
        examen_medico: 'EXAMEN MÉDICO',
        estudio_socioeconomico: 'ESTUDIO SOCIOECONÓMICO',
        aceptado: 'ALTA Y FIRMA DE CONTRATO',
        negativo: 'ATENCIÓN'
    };

    function mostrarToast(mensaje, esError = false) {
        const toast = document.getElementById('patchToast');
        if (!toast) return;

        if (toastTimer !== null) {
            clearTimeout(toastTimer);
            toastTimer = null;
        }

        toast.className = 'patch-toast ' + (esError ? 'error' : 'success');
        toast.innerHTML = (esError ? '<i class="fa fa-circle-exclamation"></i>' : '<i class="fa fa-circle-check"></i>') +
                          '<span>' + String(mensaje || '') + '</span>';

        toast.classList.add('show');

        toastTimer = setTimeout(function () {
            toast.classList.remove('show');
            toastTimer = null;
        }, 3800);
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function horaAMinutos(hora) {
        if (!/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(hora)) return null;
        const p = hora.split(':');
        return (parseInt(p[0], 10) * 60) + parseInt(p[1], 10);
    }

    function formatearListaDiasEspanol(dias) {
        const orden = DIAS_SEMANA.map(d => d.clave);
        const unicos = orden.filter(c => dias.indexOf(c) !== -1);
        const labels = unicos.map(c => NOMBRES_DIAS[c]);
        if (labels.length === 0) return '';
        if (labels.length === 1) return labels[0];
        const lower = labels.map((l, i) => i === 0 ? l : l.toLowerCase());
        const ultimo = lower.pop();
        return lower.join(', ') + ' y ' + ultimo;
    }

    // ============================================================
    // GESTOR DINÁMICO DE INTERVALOS POR PLANTILLA
    // ============================================================
    function crearFilaBloque(clave, inicio, fin) {
        const row = document.createElement('div');
        row.className = 'patch-block-row';

        const inputInicio = document.createElement('input');
        inputInicio.type = 'time';
        inputInicio.className = 'patch-input input-bloque-inicio';
        inputInicio.value = inicio || '08:00';
        inputInicio.setAttribute('aria-label', 'Hora de inicio');

        const sep = document.createElement('span');
        sep.className = 'patch-block-sep';
        sep.textContent = 'a';

        const inputFin = document.createElement('input');
        inputFin.type = 'time';
        inputFin.className = 'patch-input input-bloque-fin';
        inputFin.value = fin || '14:00';
        inputFin.setAttribute('aria-label', 'Hora de fin');

        const btnRemove = document.createElement('button');
        btnRemove.type = 'button';
        btnRemove.className = 'patch-btn-remove-block';
        btnRemove.title = 'Eliminar bloque horario';
        btnRemove.innerHTML = '<i class="fa fa-trash"></i>';

        btnRemove.addEventListener('click', function () {
            const blocksList = row.parentElement;
            row.remove();
            if (blocksList && blocksList.querySelectorAll('.patch-block-row').length === 0) {
                mostrarAlertaIntervalos(clave, 'Cada intervalo debe tener al menos un bloque horario.');
            } else {
                ocultarAlertaIntervalos(clave);
            }
            actualizarVistaPrevia(clave);
        });

        inputInicio.addEventListener('change', function () {
            ocultarAlertaIntervalos(clave);
            actualizarVistaPrevia(clave);
        });
        inputFin.addEventListener('change', function () {
            ocultarAlertaIntervalos(clave);
            actualizarVistaPrevia(clave);
        });

        row.appendChild(inputInicio);
        row.appendChild(sep);
        row.appendChild(inputFin);
        row.appendChild(btnRemove);

        return row;
    }

    function crearTarjetaIntervalo(clave, intervaloData) {
        const card = document.createElement('div');
        card.className = 'patch-interval-card';

        const diasSeleccionados = Array.isArray(intervaloData && intervaloData.dias)
            ? intervaloData.dias
            : [];
        const horarios = Array.isArray(intervaloData && intervaloData.horarios) && intervaloData.horarios.length > 0
            ? intervaloData.horarios
            : [{ inicio: '08:00', fin: '14:00' }];

        // Cabecera
        const head = document.createElement('div');
        head.className = 'patch-interval-card-head';

        const title = document.createElement('div');
        title.className = 'patch-interval-card-title';
        title.innerHTML = '<i class="fa fa-calendar-week"></i> <span class="interval-num-label">Intervalo</span>';

        const btnRemove = document.createElement('button');
        btnRemove.type = 'button';
        btnRemove.className = 'patch-btn-remove-interval';
        btnRemove.innerHTML = '<i class="fa fa-trash-can"></i> Eliminar intervalo';
        btnRemove.addEventListener('click', function () {
            card.remove();
            renumerarIntervalos(clave);
            actualizarVistaPrevia(clave);
        });

        head.appendChild(title);
        head.appendChild(btnRemove);
        card.appendChild(head);

        // Selector individual de los 7 días
        const daysLabel = document.createElement('span');
        daysLabel.className = 'patch-days-label';
        daysLabel.textContent = 'Días de atención:';
        card.appendChild(daysLabel);

        const daysGrid = document.createElement('div');
        daysGrid.className = 'patch-days-grid';

        DIAS_SEMANA.forEach(function (dia) {
            const pill = document.createElement('label');
            pill.className = 'patch-day-pill' + (diasSeleccionados.indexOf(dia.clave) !== -1 ? ' selected' : '');

            const chk = document.createElement('input');
            chk.type = 'checkbox';
            chk.value = dia.clave;
            chk.checked = diasSeleccionados.indexOf(dia.clave) !== -1;

            chk.addEventListener('change', function () {
                pill.classList.toggle('selected', this.checked);
                ocultarAlertaIntervalos(clave);
                actualizarVistaPrevia(clave);
            });

            const spanText = document.createElement('span');
            spanText.textContent = dia.label;

            pill.appendChild(chk);
            pill.appendChild(spanText);
            daysGrid.appendChild(pill);
        });

        card.appendChild(daysGrid);

        // Bloques horarios
        const blocksLabel = document.createElement('span');
        blocksLabel.className = 'patch-days-label';
        blocksLabel.textContent = 'Bloques horarios (formato 24 hrs):';
        card.appendChild(blocksLabel);

        const blocksList = document.createElement('div');
        blocksList.className = 'patch-blocks-list';

        horarios.forEach(function (b) {
            blocksList.appendChild(crearFilaBloque(clave, b.inicio, b.fin));
        });

        card.appendChild(blocksList);

        const btnAddBlock = document.createElement('button');
        btnAddBlock.type = 'button';
        btnAddBlock.className = 'patch-btn-add-block';
        btnAddBlock.innerHTML = '<i class="fa fa-plus"></i> Agregar bloque horario';
        btnAddBlock.addEventListener('click', function () {
            blocksList.appendChild(crearFilaBloque(clave, '15:00', '19:00'));
            ocultarAlertaIntervalos(clave);
            actualizarVistaPrevia(clave);
        });

        card.appendChild(btnAddBlock);

        return card;
    }

    function renumerarIntervalos(clave) {
        const list = document.getElementById('lista_intervalos_' + clave);
        if (!list) return;
        list.querySelectorAll('.patch-interval-card').forEach(function (card, idx) {
            const label = card.querySelector('.interval-num-label');
            if (label) {
                label.textContent = 'Intervalo ' + (idx + 1);
            }
        });
    }

    function mostrarAlertaIntervalos(clave, mensaje) {
        const alerta = document.getElementById('alerta_intervalos_' + clave);
        if (!alerta) return;
        alerta.innerHTML = '<i class="fa fa-triangle-exclamation" style="margin-top:2px;"></i><span>' + escapeHtml(mensaje) + '</span>';
        alerta.classList.add('show');
    }

    function ocultarAlertaIntervalos(clave) {
        const alerta = document.getElementById('alerta_intervalos_' + clave);
        if (!alerta) return;
        alerta.classList.remove('show');
        alerta.innerHTML = '';
    }

    function leerYValidarIntervalos(clave) {
        const list = document.getElementById('lista_intervalos_' + clave);
        if (!list) {
            return { ok: false, error: 'No se encontró el contenedor de intervalos.', datos: { intervalos: [] } };
        }

        const cards = list.querySelectorAll('.patch-interval-card');
        if (cards.length === 0) {
            return { ok: false, error: 'Debes agregar al menos un intervalo de atención.', datos: { intervalos: [] } };
        }

        const intervalos = [];
        for (let i = 0; i < cards.length; i++) {
            const card = cards[i];
            const num = i + 1;

            const dias = [];
            card.querySelectorAll('.patch-day-pill input[type="checkbox"]:checked').forEach(function (chk) {
                dias.push(chk.value);
            });

            if (dias.length === 0) {
                return { ok: false, error: 'El intervalo #' + num + ' debe tener al menos un día seleccionado.', datos: { intervalos: [] } };
            }

            const blockRows = card.querySelectorAll('.patch-block-row');
            if (blockRows.length === 0) {
                return { ok: false, error: 'El intervalo #' + num + ' debe tener al menos un bloque horario.', datos: { intervalos: [] } };
            }

            const horarios = [];
            const vistos = {};
            for (let j = 0; j < blockRows.length; j++) {
                const row = blockRows[j];
                const bNum = j + 1;
                const inicio = (row.querySelector('.input-bloque-inicio') || {}).value || '';
                const fin = (row.querySelector('.input-bloque-fin') || {}).value || '';

                if (!inicio || !fin) {
                    return { ok: false, error: 'El bloque #' + bNum + ' del intervalo #' + num + ' requiere hora de inicio y fin.', datos: { intervalos: [] } };
                }

                const minIni = horaAMinutos(inicio);
                const minFin = horaAMinutos(fin);
                if (minIni === null || minFin === null) {
                    return { ok: false, error: 'Usa formato de 24 horas (HH:MM) en el intervalo #' + num + '.', datos: { intervalos: [] } };
                }

                if (minFin <= minIni) {
                    return { ok: false, error: 'En el intervalo #' + num + ', la hora final (' + fin + ') debe ser posterior a la inicial (' + inicio + ').', datos: { intervalos: [] } };
                }

                const key = inicio + '-' + fin;
                if (vistos[key]) {
                    return { ok: false, error: 'En el intervalo #' + num + ' hay un bloque horario duplicado (' + inicio + ' a ' + fin + ').', datos: { intervalos: [] } };
                }
                vistos[key] = true;

                horarios.push({ inicio: inicio, fin: fin, minIni: minIni, minFin: minFin });
            }

            // Verificar traslapes dentro del mismo intervalo
            horarios.sort((a, b) => a.minIni - b.minIni);
            for (let k = 1; k < horarios.length; k++) {
                if (horarios[k].minIni < horarios[k - 1].minFin) {
                    return {
                        ok: false,
                        error: 'En el intervalo #' + num + ' los bloques ' + horarios[k - 1].inicio + ' a ' + horarios[k - 1].fin + ' y ' + horarios[k].inicio + ' a ' + horarios[k].fin + ' se traslapan.',
                        datos: { intervalos: [] }
                    };
                }
            }

            intervalos.push({
                dias: dias,
                horarios: horarios.map(h => ({ inicio: h.inicio, fin: h.fin }))
            });
        }

        return { ok: true, error: '', datos: { intervalos: intervalos } };
    }

    function construirHtmlIntervalosPreview(clave) {
        const list = document.getElementById('lista_intervalos_' + clave);
        if (!list) return '';

        const cards = list.querySelectorAll('.patch-interval-card');
        let htmlGrupos = '';

        cards.forEach(function (card) {
            const dias = [];
            card.querySelectorAll('.patch-day-pill input[type="checkbox"]:checked').forEach(chk => dias.push(chk.value));
            const diasTexto = formatearListaDiasEspanol(dias);
            if (!diasTexto) return;

            const bloques = [];
            card.querySelectorAll('.patch-block-row').forEach(function (row) {
                const ini = (row.querySelector('.input-bloque-inicio') || {}).value || '';
                const fin = (row.querySelector('.input-bloque-fin') || {}).value || '';
                if (ini && fin) {
                    bloques.push(ini + ' a ' + fin + '.');
                }
            });
            if (bloques.length === 0) return;

            htmlGrupos += '<div style="margin-top:8px;">' +
                          '<strong style="color:#0b3b27; font-size:13.5px;">' + escapeHtml(diasTexto) + ':</strong>' +
                          '<div style="color:#0f633d; font-weight:700; font-size:13.5px; padding-left:8px;">' +
                          bloques.map(b => escapeHtml(b)).join('<br>') +
                          '</div></div>';
        });

        const titulo = ETIQUETAS_PLANTILLA[clave] || 'ATENCIÓN';
        if (!htmlGrupos) {
            htmlGrupos = '<div style="color:#64748b; font-size:13px; margin-top:6px;">[Configura al menos un intervalo con días y horarios]</div>';
        }

        return '<div style="background:#f4fcf7; border:1px solid #bbf7d0; border-left:5px solid #159a5b; padding:14px 18px; border-radius:8px; margin:16px 0; box-shadow:0 2px 6px rgba(21,154,91,0.08);">' +
               '<div style="color:#12834d; font-size:13px; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:4px;">📅 DISPONIBILIDAD PARA ' + escapeHtml(titulo) + '</div>' +
               '<div style="font-size:13.5px; color:#17211c; margin-bottom:6px;"><strong>Período de atención:</strong> <span style="color:#0f633d; font-weight:700;">del 12 al 16 de enero de 2027</span> <span style="color:#64748b; font-size:12px;">(ejemplo)</span></div>' +
               '<div style="font-size:12.5px; font-weight:700; color:#334155; text-transform:uppercase; letter-spacing:0.3px;">Horarios disponibles:</div>' +
               htmlGrupos +
               '</div>';
    }

    function initIntervalBuilders() {
        document.querySelectorAll('.patch-interval-config-box').forEach(function (box) {
            const clave = box.dataset.clave;
            const list = document.getElementById('lista_intervalos_' + clave);
            if (!list) return;

            let config = { intervalos: [] };
            try {
                config = JSON.parse(box.dataset.config || '{"intervalos":[]}');
            } catch (e) {
                config = { intervalos: [] };
            }

            const listaInicial = Array.isArray(config.intervalos) ? config.intervalos : [];
            if (listaInicial.length > 0) {
                listaInicial.forEach(function (item) {
                    list.appendChild(crearTarjetaIntervalo(clave, item));
                });
            } else {
                // Iniciar con un intervalo editable de ejemplo si está vacío
                list.appendChild(crearTarjetaIntervalo(clave, {
                    dias: ['lunes', 'martes', 'miercoles', 'jueves', 'viernes'],
                    horarios: [{ inicio: '08:00', fin: '14:00' }]
                }));
            }
            renumerarIntervalos(clave);
        });

        document.querySelectorAll('.patch-btn-add-interval').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const clave = this.dataset.clave;
                const list = document.getElementById('lista_intervalos_' + clave);
                if (!list) return;
                list.appendChild(crearTarjetaIntervalo(clave, {
                    dias: [],
                    horarios: [{ inicio: '08:00', fin: '14:00' }]
                }));
                renumerarIntervalos(clave);
                ocultarAlertaIntervalos(clave);
                actualizarVistaPrevia(clave);
            });
        });
    }

    // Inicializar pestañas
    function initTabs() {
        const tabBtns = document.querySelectorAll('.patch-tab-btn');
        tabBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = this.dataset.tab;
                tabBtns.forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.patch-plantilla-panel').forEach(p => p.classList.remove('active'));

                this.classList.add('active');
                const targetPanel = document.getElementById(targetId);
                if (targetPanel) {
                    targetPanel.classList.add('active');
                }
            });
        });
    }

    // Datos ficticios para simulación de vista previa
    const datosMuestra = {
        nombre: 'Lic. Fernando Morales',
        vacante: 'Desarrollador Web Senior',
        fecha_entrevista: 'Lunes, 16 de Noviembre de 2026 a las 10:30 hrs',
        empresa: 'Kombitec S.A. de C.V.'
    };

    function obtenerModoSeleccionado(clave) {
        const form = document.querySelector('.form-guardar-plantilla[data-clave="' + clave + '"]');
        if (!form) return 'ninguna';
        const checked = form.querySelector('[name="modo_fecha"]:checked');
        return checked ? checked.value : 'ninguna';
    }

    function formatearVistaPrevia(clave, texto) {
        const modo = obtenerModoSeleccionado(clave);
        let seguro = escapeHtml(texto);

        seguro = seguro
            .replace(/\{nombre\}/g, '<strong style="color: #0b3b27;">' + datosMuestra.nombre + '</strong>')
            .replace(/\{vacante\}/g, '<strong style="color: #0f633d;">' + datosMuestra.vacante + '</strong>')
            .replace(/\{empresa\}/g, '<strong style="color: #0b3b27;">' + datosMuestra.empresa + '</strong>');

        if (modo === 'intervalo') {
            seguro = seguro.replace(/\{fecha_entrevista\}/g, '__BLOCK_INTERVALOS_PREVIEW__');
        } else if (modo === 'puntual') {
            seguro = seguro.replace(/\{fecha_entrevista\}/g, '<strong style="color: #0f633d;">' + datosMuestra.fecha_entrevista + '</strong>');
        } else {
            seguro = seguro.replace(/\{fecha_entrevista\}/g, '<span style="color:#94a3b8; font-style:italic;">[No aplica en modalidad sin fecha]</span>');
        }

        // Formatear saltos de línea
        seguro = seguro.replace(/\n/g, '<br>');

        if (modo === 'intervalo') {
            seguro = seguro.replace(/__BLOCK_INTERVALOS_PREVIEW__/g, construirHtmlIntervalosPreview(clave));
        } else if (modo === 'puntual') {
            const regexCita = /(?:📅\s*)?(Cita de entrevista|Cita de examen médico|Cita de estudio socioeconómico|Cita para firma de contrato):\s*([^<]+)/i;
            if (regexCita.test(seguro)) {
                seguro = seguro.replace(regexCita, function (match, titulo, detalle) {
                    return '<div style="background: #f4fcf7; border: 1px solid #bbf7d0; border-left: 5px solid #159a5b; padding: 14px 18px; border-radius: 8px; margin: 16px 0; box-shadow: 0 2px 6px rgba(21, 154, 91, 0.08);">' +
                           '<div style="color: #12834d; font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px;">📅 ' + titulo.trim() + ' confirmada</div>' +
                           '<div style="font-size: 14.5px; color: #17211c;">' +
                           '<strong>Fecha y Horario:</strong> <span style="color: #0f633d; font-weight: 700;">' + detalle.trim() + '</span>' +
                           '</div>' +
                           '</div>';
                });
            }
        }

        return seguro;
    }

    function actualizarVistaPrevia(clave) {
        const textarea = document.getElementById('cuerpo_' + clave);
        const previewEl = document.getElementById('preview_' + clave);
        if (textarea && previewEl) {
            previewEl.innerHTML = formatearVistaPrevia(clave, textarea.value);
        }
    }

    // Conectar vistas previas en tiempo real
    function initPreviews() {
        ['positivo', 'examen_medico', 'estudio_socioeconomico', 'aceptado', 'negativo'].forEach(function (clave) {
            const textarea = document.getElementById('cuerpo_' + clave);
            if (textarea) {
                textarea.addEventListener('input', function () {
                    actualizarVistaPrevia(clave);
                });
                actualizarVistaPrevia(clave);
            }
        });
    }

    // Insertar comodín en la posición actual del cursor
    function initChips() {
        document.querySelectorAll('.patch-var-chip').forEach(function (chip) {
            chip.addEventListener('click', function () {
                const clave = this.dataset.clave;
                const tag = this.dataset.tag;
                const textarea = document.getElementById('cuerpo_' + clave);
                if (!textarea) return;

                const start = textarea.selectionStart;
                const end = textarea.selectionEnd;
                const text = textarea.value;

                textarea.value = text.substring(0, start) + tag + text.substring(end);
                textarea.selectionStart = textarea.selectionEnd = start + tag.length;
                textarea.focus();
                textarea.dispatchEvent(new Event('input'));
            });
        });
    }

    // Mostrar/ocultar {fecha_entrevista} y el constructor de intervalos según el modo
    function initFechaToggles() {
        document.querySelectorAll('.radio-modo-fecha').forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (!this.checked) return;
                const clave = this.dataset.clave;
                const modo = this.value;
                const chip = document.querySelector('.patch-var-chip-fecha[data-clave="' + clave + '"]');
                const desc = document.getElementById('desc_fecha_' + clave);
                const boxIntervalos = document.getElementById('box_intervalos_' + clave);

                if (chip) {
                    chip.style.display = (modo === 'ninguna') ? 'none' : '';
                }
                if (desc) {
                    desc.textContent = (modo === 'intervalo') ? '(Disponibilidad por intervalos)' : '(Fecha y hora de la cita)';
                }
                if (boxIntervalos) {
                    boxIntervalos.style.display = (modo === 'intervalo') ? '' : 'none';
                }
                ocultarAlertaIntervalos(clave);
                actualizarVistaPrevia(clave);
            });
        });
    }

    // Guardado por AJAX de plantillas
    function initForms() {
        document.querySelectorAll('.form-guardar-plantilla').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                const btnSubmit = form.querySelector('.patch-submit-btn');
                const clave = form.dataset.clave;
                const asuntoInput = form.querySelector('[name="asunto"]');
                const cuerpoInput = form.querySelector('[name="cuerpo"]');
                const modoFechaInput = form.querySelector('[name="modo_fecha"]:checked');

                if (!asuntoInput || !cuerpoInput) return;

                const asunto = asuntoInput.value.trim();
                const cuerpo = cuerpoInput.value.trim();
                const modoFecha = modoFechaInput ? modoFechaInput.value : 'ninguna';
                const requiereFecha = (modoFecha === 'ninguna') ? '0' : '1';

                if (!asunto) {
                    mostrarToast('Por favor ingresa el asunto del correo.', true);
                    asuntoInput.focus();
                    return;
                }

                if (!cuerpo) {
                    mostrarToast('El cuerpo del correo no puede estar vacío.', true);
                    cuerpoInput.focus();
                    return;
                }

                let configIntervalosJson = '';
                if (modoFecha === 'intervalo') {
                    const validacion = leerYValidarIntervalos(clave);
                    if (!validacion.ok) {
                        mostrarAlertaIntervalos(clave, validacion.error);
                        mostrarToast(validacion.error, true);
                        return;
                    }
                    ocultarAlertaIntervalos(clave);
                    configIntervalosJson = JSON.stringify(validacion.datos);
                }

                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Guardando...';
                }

                const formData = new FormData();
                formData.append('clave', clave);
                formData.append('asunto', asunto);
                formData.append('cuerpo', cuerpo);
                formData.append('modo_fecha', modoFecha);
                formData.append('requiere_fecha', requiereFecha);
                if (modoFecha === 'intervalo') {
                    formData.append('configuracion_intervalos', configIntervalosJson);
                }

                fetch('api/plantillas_correo.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    }
                })
                .then(function (res) {
                    return res.json();
                })
                .then(function (data) {
                    if (data && data.ok) {
                        mostrarToast(data.mensaje || 'Plantilla guardada correctamente.', false);
                        if (data.datos && data.datos.configuracion_intervalos) {
                            const box = document.getElementById('box_intervalos_' + clave);
                            if (box) {
                                box.dataset.config = JSON.stringify(data.datos.configuracion_intervalos);
                            }
                        }
                    } else {
                        mostrarToast((data && data.mensaje) ? data.mensaje : 'No se pudo guardar la plantilla.', true);
                    }
                })
                .catch(function (err) {
                    mostrarToast('Error al conectar con el servidor: ' + err.message, true);
                })
                .finally(function () {
                    if (btnSubmit) {
                        const labelOriginal = form.dataset.btnLabel || 'Guardar plantilla';
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = '<i class="fa fa-floppy-disk"></i> ' + labelOriginal;
                    }
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTabs();
        initIntervalBuilders();
        initFechaToggles();
        initPreviews();
        initChips();
        initForms();
    });

})(window, document);

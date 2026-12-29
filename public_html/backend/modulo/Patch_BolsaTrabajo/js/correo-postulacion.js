/**
 * ============================================================
 * JAVASCRIPT - MODAL DE ENVÍO DE CORREO A POSTULANTES
 * Proyecto: Patch_BolsaTrabajo
 * Archivo: public_html/backend/modulo/Patch_BolsaTrabajo/js/correo-postulacion.js
 * ============================================================
 */

(function (window, document) {
    'use strict';

    let cachePlantillas = null;
    let tipoActual = 'positivo';
    let modoFechaActual = 'ninguna'; // 'ninguna' | 'puntual' | 'intervalo'
    let edicionManualActivada = false;
    let intervalosTrabajo = []; // Copia independiente para el envío actual

    const EMPRESA_NOMBRE = 'Kombitec';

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

    const MAPA_ISO_DIA = {
        1: 'lunes',
        2: 'martes',
        3: 'miercoles',
        4: 'jueves',
        5: 'viernes',
        6: 'sabado',
        0: 'domingo'
    };

    const MESES = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
    ];

    const CONFIG_TIPOS = {
        positivo: {
            badgeClass: 'patch-pill-tipo positive',
            badgeHtml: '<i class="fa fa-calendar-check"></i> Cita de Entrevista',
            etiquetaBanner: 'Positivo / Cita de Entrevista',
            encabezadoIntervalo: 'ENTREVISTA',
            usaFecha: true,
            labelFecha: '<i class="fa fa-calendar-check" style="color: #16a34a;"></i> Fecha y hora de la entrevista acordada:',
            tipFecha: 'Ingresa la fecha y hora que acordaste con el candidato en la llamada telefónica. Se insertará automáticamente en el cuerpo del correo.',
            asuntoDefault: 'Seguimiento a tu postulación en Kombitec - Entrevista laboral',
            cuerpoDefault: 'Estimado/a {nombre},\n\nConforme a lo acordado telefónicamente, confirmamos tu entrevista el {fecha_entrevista}.\n\nAtentamente,\nEquipo de Recursos Humanos\n{empresa}'
        },
        examen_medico: {
            badgeClass: 'patch-pill-tipo positive',
            badgeHtml: '<i class="fa fa-stethoscope"></i> Examen Médico',
            etiquetaBanner: 'Examen Médico',
            encabezadoIntervalo: 'EXAMEN MÉDICO',
            usaFecha: false,
            labelFecha: '<i class="fa fa-stethoscope" style="color: #0d9488;"></i> Fecha y hora del examen médico:',
            tipFecha: 'Selecciona la fecha y hora programadas para el examen médico laboral.',
            asuntoDefault: 'Siguiente etapa en tu proceso - Examen médico | {vacante} - {empresa}',
            cuerpoDefault: 'Estimado/a {nombre},\n\nAvanzas a la etapa de examen médico para la vacante de {vacante}.\n\n{fecha_entrevista}\n\nAtentamente,\nEquipo de Recursos Humanos\n{empresa}'
        },
        estudio_socioeconomico: {
            badgeClass: 'patch-pill-tipo positive',
            badgeHtml: '<i class="fa fa-house-user"></i> Estudio Socioeconómico',
            etiquetaBanner: 'Estudio Socioeconómico',
            encabezadoIntervalo: 'ESTUDIO SOCIOECONÓMICO',
            usaFecha: false,
            labelFecha: '<i class="fa fa-house-user" style="color: #0284c7;"></i> Fecha y hora del estudio socioeconómico:',
            tipFecha: 'Selecciona la fecha y hora acordadas para realizar el estudio socioeconómico.',
            asuntoDefault: 'Siguiente etapa en tu proceso - Estudio socioeconómico | {vacante} - {empresa}',
            cuerpoDefault: 'Estimado/a {nombre},\n\nAvanzas a la etapa de estudio socioeconómico para la vacante de {vacante}.\n\nCompartiremos tus datos con una empresa externa especializada, quien te contactará próximamente.\n\nAtentamente,\nEquipo de Recursos Humanos\n{empresa}'
        },
        aceptado: {
            badgeClass: 'patch-pill-tipo positive',
            badgeHtml: '<i class="fa fa-user-check"></i> Aceptado / Contratación y Papelería',
            etiquetaBanner: 'Aceptado / Alta y Papelería',
            encabezadoIntervalo: 'ALTA Y FIRMA DE CONTRATO',
            usaFecha: true,
            labelFecha: '<i class="fa fa-file-signature" style="color: #15803d;"></i> Fecha y hora para firma de contrato y alta:',
            tipFecha: 'Indica la fecha y hora en la que el candidato debe presentarse con su papelería para firmar contrato.',
            asuntoDefault: '¡Felicidades! Has sido seleccionado/a para {vacante} en {empresa}',
            cuerpoDefault: 'Estimado/a {nombre},\n\n¡Muchas felicidades! Has sido seleccionado/a para {vacante} en {empresa}.\n\n📅 Cita para firma de contrato: {fecha_entrevista}\n\nPor favor preséntate con tu papelería completa.\n\nAtentamente,\nEquipo de Recursos Humanos\n{empresa}'
        },
        negativo: {
            badgeClass: 'patch-pill-tipo negative',
            badgeHtml: '<i class="fa fa-circle-xmark"></i> Plantilla Negativa / Descarte',
            etiquetaBanner: 'Negativo / Descarte',
            encabezadoIntervalo: 'ATENCIÓN',
            usaFecha: false,
            labelFecha: '',
            tipFecha: '',
            asuntoDefault: 'Agradecimiento por tu interés en Kombitec - Vacante de {vacante}',
            cuerpoDefault: 'Estimado/a {nombre},\n\nAgradecemos tu interés en {vacante} en {empresa}.\n\nAtentamente,\nEquipo de Recursos Humanos\n{empresa}'
        }
    };

    function obtenerElemento(id) {
        return document.getElementById(id);
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function clonarProfundo(obj) {
        try {
            return JSON.parse(JSON.stringify(obj));
        } catch (e) {
            return [];
        }
    }

    function horaAMinutos(hora) {
        if (!/^(?:[01]\d|2[0-3]):[0-5]\d$/.test(hora)) return null;
        const p = hora.split(':');
        return (parseInt(p[0], 10) * 60) + parseInt(p[1], 10);
    }

    function obtenerEtiquetaTipoCorreo(tipo) {
        return (CONFIG_TIPOS[tipo] && CONFIG_TIPOS[tipo].etiquetaBanner) || tipo;
    }

    function formatearFechaHoraLegible(valorDatetime) {
        if (!valorDatetime) return '[Fecha y hora por definir]';

        try {
            const fechaObj = new Date(valorDatetime);
            if (isNaN(fechaObj.getTime())) return valorDatetime;

            const dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
            const mesesCap = [
                'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
            ];

            const diaSemana = dias[fechaObj.getDay()];
            const diaMes = fechaObj.getDate();
            const mes = mesesCap[fechaObj.getMonth()];
            const anio = fechaObj.getFullYear();

            const horas = fechaObj.getHours();
            const minutos = fechaObj.getMinutes();
            const horasStr = horas < 10 ? '0' + horas : horas;
            const minutosStr = minutos < 10 ? '0' + minutos : minutos;

            return diaSemana + ', ' + diaMes + ' de ' + mes + ' de ' + anio + ' a las ' + horasStr + ':' + minutosStr + ' hrs';
        } catch (e) {
            return valorDatetime;
        }
    }

    function formatearPeriodoEspanol(fInicio, fFin) {
        if (!fInicio && !fFin) return '[fechas por definir]';
        if (fInicio && !fFin) return 'a partir del ' + fInicio + ' [falta fecha final]';
        if (!fInicio && fFin) return 'hasta el ' + fFin + ' [falta fecha inicial]';

        const p1 = fInicio.split('-').map(Number);
        const p2 = fFin.split('-').map(Number);
        if (p1.length !== 3 || p2.length !== 3) return fInicio + ' al ' + fFin;

        const y1 = p1[0], m1 = p1[1] - 1, d1 = p1[2];
        const y2 = p2[0], m2 = p2[1] - 1, d2 = p2[2];

        if (fInicio === fFin) {
            return 'el ' + d1 + ' de ' + MESES[m1] + ' de ' + y1;
        }
        if (y1 === y2 && m1 === m2) {
            return 'del ' + d1 + ' al ' + d2 + ' de ' + MESES[m1] + ' de ' + y1;
        }
        if (y1 === y2) {
            return 'del ' + d1 + ' de ' + MESES[m1] + ' al ' + d2 + ' de ' + MESES[m2] + ' de ' + y1;
        }
        return 'del ' + d1 + ' de ' + MESES[m1] + ' de ' + y1 + ' al ' + d2 + ' de ' + MESES[m2] + ' de ' + y2;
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

    function construirTextoIntervalos() {
        const fInicio = (obtenerElemento('intervaloFechaInicio') || {}).value || '';
        const fFin = (obtenerElemento('intervaloFechaFin') || {}).value || '';
        const cfg = CONFIG_TIPOS[tipoActual] || CONFIG_TIPOS.examen_medico;
        const encabezado = 'DISPONIBILIDAD PARA ' + (cfg.encabezadoIntervalo || 'ATENCIÓN');
        const periodoTexto = formatearPeriodoEspanol(fInicio, fFin);

        const lineas = [
            encabezado,
            'Período de atención: ' + periodoTexto + '.',
            '',
            'Horarios disponibles:'
        ];

        let tieneAlguno = false;
        intervalosTrabajo.forEach(function (intervalo) {
            const diasTexto = formatearListaDiasEspanol(intervalo.dias || []);
            const horariosValidos = (intervalo.horarios || []).filter(b => b && b.inicio && b.fin);
            if (!diasTexto || horariosValidos.length === 0) return;

            tieneAlguno = true;
            lineas.push(diasTexto + ':');
            horariosValidos
                .slice()
                .sort((a, b) => (horaAMinutos(a.inicio) || 0) - (horaAMinutos(b.inicio) || 0))
                .forEach(function (b) {
                    lineas.push(b.inicio + ' a ' + b.fin + '.');
                });
            lineas.push('');
        });

        if (!tieneAlguno) {
            lineas.push('[Agrega al menos un intervalo con días y bloques horarios]');
        }

        return lineas.join('\n').trim();
    }

    function validarEstadoIntervalosModal() {
        const fInicio = (obtenerElemento('intervaloFechaInicio') || {}).value || '';
        const fFin = (obtenerElemento('intervaloFechaFin') || {}).value || '';
        const errores = [];
        const advertencias = [];

        if (!fInicio || !fFin) {
            errores.push('Debes seleccionar tanto la fecha inicial como la fecha final del período.');
        } else if (fInicio > fFin) {
            errores.push('La fecha final no puede ser anterior a la fecha inicial.');
        }

        if (!Array.isArray(intervalosTrabajo) || intervalosTrabajo.length === 0) {
            errores.push('Debes agregar al menos un intervalo de atención.');
        } else {
            intervalosTrabajo.forEach(function (intervalo, idx) {
                const num = idx + 1;
                const dias = Array.isArray(intervalo.dias) ? intervalo.dias : [];
                if (dias.length === 0) {
                    errores.push('El intervalo #' + num + ' debe tener al menos un día seleccionado.');
                }

                const horarios = Array.isArray(intervalo.horarios) ? intervalo.horarios : [];
                if (horarios.length === 0) {
                    errores.push('El intervalo #' + num + ' debe tener al menos un bloque horario.');
                } else {
                    const vistos = {};
                    const parsed = [];
                    horarios.forEach(function (b, bIdx) {
                        const bNum = bIdx + 1;
                        const ini = (b && b.inicio) || '';
                        const fin = (b && b.fin) || '';
                        if (!ini || !fin) {
                            errores.push('El bloque #' + bNum + ' del intervalo #' + num + ' requiere hora inicial y final.');
                            return;
                        }
                        const mIni = horaAMinutos(ini);
                        const mFin = horaAMinutos(fin);
                        if (mIni === null || mFin === null) {
                            errores.push('El bloque #' + bNum + ' del intervalo #' + num + ' debe estar en formato 24 hrs (HH:MM).');
                            return;
                        }
                        if (mFin <= mIni) {
                            errores.push('En el intervalo #' + num + ', la hora final (' + fin + ') debe ser posterior a la inicial (' + ini + ').');
                            return;
                        }
                        const key = ini + '-' + fin;
                        if (vistos[key]) {
                            errores.push('En el intervalo #' + num + ' hay un bloque horario duplicado (' + ini + ' a ' + fin + ').');
                            return;
                        }
                        vistos[key] = true;
                        parsed.push({ ini: ini, fin: fin, mIni: mIni, mFin: mFin });
                    });

                    parsed.sort((a, b) => a.mIni - b.mIni);
                    for (let k = 1; k < parsed.length; k++) {
                        if (parsed[k].mIni < parsed[k - 1].mFin) {
                            errores.push('En el intervalo #' + num + ' se traslapan los bloques ' + parsed[k - 1].ini + ' a ' + parsed[k - 1].fin + ' y ' + parsed[k].ini + ' a ' + parsed[k].fin + '.');
                        }
                    }
                }
            });
        }

        // Comprobar qué días seleccionados ocurren dentro del período calendario
        if (fInicio && fFin && fInicio <= fFin && intervalosTrabajo.length > 0) {
            const diasEnPeriodo = {};
            const pIni = fInicio.split('-').map(Number);
            const pFin = fFin.split('-').map(Number);
            const dtCursor = new Date(pIni[0], pIni[1] - 1, pIni[2]);
            const dtEnd = new Date(pFin[0], pFin[1] - 1, pFin[2]);
            let count = 0;
            while (dtCursor <= dtEnd && count < 7) {
                const claveDia = MAPA_ISO_DIA[dtCursor.getDay()];
                if (claveDia) diasEnPeriodo[claveDia] = true;
                dtCursor.setDate(dtCursor.getDate() + 1);
                count++;
            }

            const diasCfg = {};
            const sinOcurrencia = [];
            let algunaOcurrencia = false;

            intervalosTrabajo.forEach(function (intervalo) {
                (intervalo.dias || []).forEach(function (d) {
                    if (!diasCfg[d]) {
                        diasCfg[d] = true;
                        if (diasEnPeriodo[d]) {
                            algunaOcurrencia = true;
                        } else {
                            sinOcurrencia.push(NOMBRES_DIAS[d] || d);
                        }
                    }
                });
            });

            if (Object.keys(diasCfg).length > 0) {
                if (!algunaOcurrencia) {
                    errores.push('Ninguno de los días configurados ocurre dentro del período seleccionado.');
                } else if (sinOcurrencia.length > 0) {
                    advertencias.push('Estos días no ocurren dentro del período seleccionado: ' + sinOcurrencia.join(', ') + '.');
                }
            }
        }

        return { ok: errores.length === 0, errores: errores, advertencias: advertencias };
    }

    function mostrarAlertaModal(tipo, mensajes) {
        const alerta = obtenerElemento('alertaIntervalosModal');
        if (!alerta) return;
        if (!mensajes || mensajes.length === 0) {
            alerta.className = 'pmi-alert';
            alerta.innerHTML = '';
            return;
        }
        const icon = tipo === 'error' ? 'fa-circle-exclamation' : 'fa-triangle-exclamation';
        alerta.className = 'pmi-alert show ' + tipo;
        alerta.innerHTML = '<i class="fa ' + icon + '" style="margin-top:2px;"></i><div>' +
            mensajes.map(m => '<div>' + escapeHtml(m) + '</div>').join('') +
            '</div>';
    }

    function refrescarAlertaIntervalos() {
        if (modoFechaActual !== 'intervalo') return;
        const val = validarEstadoIntervalosModal();
        if (val.errores.length > 0) {
            mostrarAlertaModal('error', val.errores);
        } else if (val.advertencias.length > 0) {
            mostrarAlertaModal('warning', val.advertencias);
        } else {
            mostrarAlertaModal('', []);
        }
    }

    function renderizarIntervalosModal() {
        const cont = obtenerElemento('contenedorIntervalosModal');
        if (!cont) return;
        cont.innerHTML = '';

        intervalosTrabajo.forEach(function (intervalo, intIdx) {
            const card = document.createElement('div');
            card.className = 'pmi-card';

            // Cabecera
            const head = document.createElement('div');
            head.className = 'pmi-card-head';

            const title = document.createElement('div');
            title.className = 'pmi-card-title';
            title.innerHTML = '<i class="fa fa-calendar-week"></i> Intervalo ' + (intIdx + 1);

            const btnDelInt = document.createElement('button');
            btnDelInt.type = 'button';
            btnDelInt.className = 'pmi-btn-del-int';
            btnDelInt.innerHTML = '<i class="fa fa-trash-can"></i> Eliminar';
            btnDelInt.addEventListener('click', function () {
                intervalosTrabajo.splice(intIdx, 1);
                renderizarIntervalosModal();
                refrescarAlertaIntervalos();
                aplicarProgramacionEnTextarea();
            });

            head.appendChild(title);
            head.appendChild(btnDelInt);
            card.appendChild(head);

            // Días individuales
            const daysWrap = document.createElement('div');
            daysWrap.className = 'pmi-days';
            const diasActuales = Array.isArray(intervalo.dias) ? intervalo.dias : [];

            DIAS_SEMANA.forEach(function (dia) {
                const activo = diasActuales.indexOf(dia.clave) !== -1;
                const pill = document.createElement('label');
                pill.className = 'pmi-day-pill' + (activo ? ' selected' : '');

                const chk = document.createElement('input');
                chk.type = 'checkbox';
                chk.value = dia.clave;
                chk.checked = activo;
                chk.addEventListener('change', function () {
                    if (!Array.isArray(intervalo.dias)) intervalo.dias = [];
                    const pos = intervalo.dias.indexOf(dia.clave);
                    if (this.checked && pos === -1) {
                        intervalo.dias.push(dia.clave);
                    } else if (!this.checked && pos !== -1) {
                        intervalo.dias.splice(pos, 1);
                    }
                    pill.classList.toggle('selected', this.checked);
                    refrescarAlertaIntervalos();
                    aplicarProgramacionEnTextarea();
                });

                const span = document.createElement('span');
                span.textContent = dia.label;

                pill.appendChild(chk);
                pill.appendChild(span);
                daysWrap.appendChild(pill);
            });
            card.appendChild(daysWrap);

            // Bloques horarios
            const blocksWrap = document.createElement('div');
            blocksWrap.className = 'pmi-blocks';
            if (!Array.isArray(intervalo.horarios)) intervalo.horarios = [];

            intervalo.horarios.forEach(function (bloque, bIdx) {
                const row = document.createElement('div');
                row.className = 'pmi-block-row';

                const inpIni = document.createElement('input');
                inpIni.type = 'time';
                inpIni.className = 'patch-input';
                inpIni.value = bloque.inicio || '';
                inpIni.addEventListener('change', function () {
                    bloque.inicio = this.value;
                    refrescarAlertaIntervalos();
                    aplicarProgramacionEnTextarea();
                });

                const sep = document.createElement('span');
                sep.style.fontSize = '12px';
                sep.style.fontWeight = '600';
                sep.style.color = '#475569';
                sep.textContent = 'a';

                const inpFin = document.createElement('input');
                inpFin.type = 'time';
                inpFin.className = 'patch-input';
                inpFin.value = bloque.fin || '';
                inpFin.addEventListener('change', function () {
                    bloque.fin = this.value;
                    refrescarAlertaIntervalos();
                    aplicarProgramacionEnTextarea();
                });

                const btnDelBlock = document.createElement('button');
                btnDelBlock.type = 'button';
                btnDelBlock.className = 'pmi-btn-del-block';
                btnDelBlock.title = 'Eliminar bloque horario';
                btnDelBlock.innerHTML = '<i class="fa fa-trash"></i>';
                btnDelBlock.addEventListener('click', function () {
                    intervalo.horarios.splice(bIdx, 1);
                    renderizarIntervalosModal();
                    refrescarAlertaIntervalos();
                    aplicarProgramacionEnTextarea();
                });

                row.appendChild(inpIni);
                row.appendChild(sep);
                row.appendChild(inpFin);
                row.appendChild(btnDelBlock);
                blocksWrap.appendChild(row);
            });
            card.appendChild(blocksWrap);

            const btnAddBlock = document.createElement('button');
            btnAddBlock.type = 'button';
            btnAddBlock.className = 'pmi-btn-add-block';
            btnAddBlock.innerHTML = '<i class="fa fa-plus"></i> Agregar bloque horario';
            btnAddBlock.addEventListener('click', function () {
                intervalo.horarios.push({ inicio: '15:00', fin: '19:00' });
                renderizarIntervalosModal();
                refrescarAlertaIntervalos();
                aplicarProgramacionEnTextarea();
            });
            card.appendChild(btnAddBlock);

            cont.appendChild(card);
        });
    }

    function obtenerTextoProgramacionActual() {
        if (modoFechaActual === 'puntual') {
            const selectorFecha = obtenerElemento('selectorFechaEntrevista');
            return (selectorFecha && selectorFecha.value) ? formatearFechaHoraLegible(selectorFecha.value) : '';
        }
        if (modoFechaActual === 'intervalo') {
            return construirTextoIntervalos();
        }
        return '';
    }

    async function cargarPlantillas() {
        try {
            const res = await fetch('api/plantillas_correo.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
                cache: 'no-store'
            });
            const data = await res.json();
            if (data && data.ok && data.datos) {
                cachePlantillas = data.datos;
                return cachePlantillas;
            }
        } catch (e) {
            console.error('Error al cargar plantillas de correo:', e);
        }

        return cachePlantillas;
    }

    function construirMensaje(textoBase, postulacion, fechaEntrevistaTexto) {
        const nombre = (postulacion.nombre_completo || 'Candidato').trim();
        const vacanteObj = postulacion.vacante || {};
        const vacante = (vacanteObj.titulo || postulacion.vacante_titulo || 'Bolsa de Trabajo / CV General').trim();
        const fechaCita = fechaEntrevistaTexto || '[Fecha y hora por definir en el selector]';

        return String(textoBase || '')
            .replace(/\{nombre\}/g, nombre)
            .replace(/\{vacante\}/g, vacante)
            .replace(/\{fecha_entrevista\}/g, fechaCita)
            .replace(/\{empresa\}/g, EMPRESA_NOMBRE);
    }

    async function abrirModalEnviarCorreo(tipo) {
        const modal = obtenerElemento('modalEnviarCorreo');
        if (!modal) return;

        tipoActual = CONFIG_TIPOS[tipo] ? tipo : 'positivo';
        const cfg = CONFIG_TIPOS[tipoActual];
        edicionManualActivada = false;

        const postulacion = typeof window.obtenerPostulacionActual === 'function'
            ? window.obtenerPostulacionActual()
            : null;

        if (!postulacion) {
            if (typeof window.mostrarToast === 'function') {
                window.mostrarToast('Por favor selecciona primero un postulante.', true);
            }
            return;
        }

        // Consultar plantillas actualizadas para reflejar cambios hechos en Admin_Plantillas_Correo.php
        const plantillas = await cargarPlantillas();
        const plantillaActual = (plantillas && plantillas[tipoActual]) ? plantillas[tipoActual] : {
            asunto: cfg.asuntoDefault,
            cuerpo: cfg.cuerpoDefault,
            modo_fecha: cfg.usaFecha ? 'puntual' : 'ninguna',
            configuracion_intervalos: { intervalos: [] }
        };

        const nombreCandidato = postulacion.nombre_completo || 'Sin nombre';
        const correoCandidato = postulacion.correo || 'Sin correo registrado';
        const vacanteObj = postulacion.vacante || {};
        const vacanteTitulo = vacanteObj.titulo || postulacion.vacante_titulo || 'CV General';

        const elAvatar = obtenerElemento('correoAvatar');
        if (elAvatar) {
            elAvatar.textContent = typeof window.obtenerIniciales === 'function'
                ? window.obtenerIniciales(nombreCandidato)
                : '?';
        }

        const elNombre = obtenerElemento('correoNombreCandidato');
        if (elNombre) elNombre.textContent = nombreCandidato;

        const elEmail = obtenerElemento('correoEmailDestino');
        if (elEmail) elEmail.textContent = correoCandidato;

        const elVacante = obtenerElemento('correoVacanteCandidato');
        if (elVacante) elVacante.textContent = vacanteTitulo;

        const badgeTipo = obtenerElemento('badgeTipoCorreo');
        const seccionCita = obtenerElemento('seccionCitaEntrevista');
        const seccionIntervalo = obtenerElemento('seccionIntervaloFechas');
        const labelFecha = obtenerElemento('labelFechaCitaCorreo');
        const tipFecha = obtenerElemento('tipFechaCitaCorreo');
        const selectorFecha = obtenerElemento('selectorFechaEntrevista');

        if (badgeTipo) {
            badgeTipo.className = cfg.badgeClass;
            badgeTipo.innerHTML = cfg.badgeHtml;
        }

        if (plantillaActual && plantillaActual.modo_fecha) {
            modoFechaActual = plantillaActual.modo_fecha;
        } else if (plantillaActual && plantillaActual.requiere_fecha !== undefined) {
            modoFechaActual = Number(plantillaActual.requiere_fecha) === 1 ? 'puntual' : 'ninguna';
        } else {
            modoFechaActual = cfg.usaFecha ? 'puntual' : 'ninguna';
        }

        if (modoFechaActual === 'puntual') {
            intervalosTrabajo = [];
            if (seccionCita) seccionCita.style.display = 'block';
            if (seccionIntervalo) seccionIntervalo.style.display = 'none';
            if (labelFecha) labelFecha.innerHTML = cfg.labelFecha || '<i class="fa fa-calendar-check" style="color: #16a34a;"></i> Fecha y hora de la cita:';
            if (tipFecha) tipFecha.textContent = cfg.tipFecha || 'Selecciona la fecha y hora acordadas con el candidato.';

            if (selectorFecha) {
                if (postulacion.fecha_entrevista && tipoActual === 'positivo') {
                    try {
                        const d = new Date(postulacion.fecha_entrevista);
                        if (!isNaN(d.getTime())) {
                            const anio = d.getFullYear();
                            const mes = String(d.getMonth() + 1).padStart(2, '0');
                            const dia = String(d.getDate()).padStart(2, '0');
                            const hora = String(d.getHours()).padStart(2, '0');
                            const min = String(d.getMinutes()).padStart(2, '0');
                            selectorFecha.value = `${anio}-${mes}-${dia}T${hora}:${min}`;
                        } else {
                            selectorFecha.value = '';
                        }
                    } catch (e) {
                        selectorFecha.value = '';
                    }
                } else {
                    selectorFecha.value = '';
                }
            }
        } else if (modoFechaActual === 'intervalo') {
            if (seccionCita) seccionCita.style.display = 'none';
            if (seccionIntervalo) seccionIntervalo.style.display = 'block';
            if (selectorFecha) selectorFecha.value = '';

            // Reiniciar fechas para cada candidato (NO se guardan en la plantilla)
            const fIni = obtenerElemento('intervaloFechaInicio');
            const fFin = obtenerElemento('intervaloFechaFin');
            if (fIni) fIni.value = '';
            if (fFin) fFin.value = '';

            // Clonar configuración habitual de la plantilla como copia de trabajo independiente
            const habituales = (plantillaActual.configuracion_intervalos && Array.isArray(plantillaActual.configuracion_intervalos.intervalos))
                ? plantillaActual.configuracion_intervalos.intervalos
                : [];
            intervalosTrabajo = clonarProfundo(habituales);
            renderizarIntervalosModal();
            mostrarAlertaModal('', []);
        } else {
            intervalosTrabajo = [];
            if (seccionCita) seccionCita.style.display = 'none';
            if (seccionIntervalo) seccionIntervalo.style.display = 'none';
            if (selectorFecha) selectorFecha.value = '';
        }

        const fechaTextoInicial = obtenerTextoProgramacionActual();

        const campoAsunto = obtenerElemento('campoAsuntoCorreo');
        if (campoAsunto) {
            campoAsunto.value = construirMensaje(plantillaActual.asunto, postulacion, fechaTextoInicial);
        }

        const campoCuerpo = obtenerElemento('campoCuerpoCorreo');
        if (campoCuerpo) {
            campoCuerpo.value = construirMensaje(plantillaActual.cuerpo, postulacion, fechaTextoInicial);
            campoCuerpo.readOnly = true;
            campoCuerpo.classList.add('readonly');
        }

        actualizarEstadoBloqueoVisual(true);

        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    }

    function cerrarModalEnviarCorreo() {
        const modal = obtenerElemento('modalEnviarCorreo');
        if (!modal) return;

        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    function actualizarEstadoBloqueoVisual(estaBloqueado) {
        const badge = obtenerElemento('badgeEstadoBloqueo');
        const boton = obtenerElemento('btnToggleEditarCorreo');
        const textarea = obtenerElemento('campoCuerpoCorreo');
        const aviso = obtenerElemento('avisoEdicionCorreo');

        if (estaBloqueado) {
            if (badge) {
                badge.className = 'patch-badge-lock locked';
                badge.innerHTML = '<i class="fa fa-lock"></i> Bloqueado (Plantilla oficial)';
            }
            if (boton) {
                boton.className = 'patch-btn-edit-email';
                boton.innerHTML = '<i class="fa fa-pen-to-square"></i> <span>Editar correo</span>';
                boton.title = 'Habilitar edición para personalizar este mensaje únicamente para este postulante';
            }
            if (textarea) {
                textarea.readOnly = true;
                textarea.classList.add('readonly');
            }
            if (aviso) {
                aviso.innerHTML = '<i class="fa fa-circle-info"></i> <span>Por seguridad, el texto está protegido con la plantilla oficial. Si deseas agregar notas o requerimientos adicionales, pulsa <strong>"Editar correo"</strong>.</span>';
            }
        } else {
            if (badge) {
                badge.className = 'patch-badge-lock unlocked';
                badge.innerHTML = '<i class="fa fa-lock-open"></i> Edición personalizada activa';
            }
            if (boton) {
                boton.className = 'patch-btn-edit-email active';
                boton.innerHTML = '<i class="fa fa-rotate-left"></i> <span>Restablecer plantilla</span>';
                boton.title = 'Descartar cambios personalizados y volver a la plantilla predeterminada';
            }
            if (textarea) {
                textarea.readOnly = false;
                textarea.classList.remove('readonly');
                textarea.focus();
            }
            if (aviso) {
                aviso.innerHTML = '<i class="fa fa-pen" style="color: #2563eb;"></i> <span><strong>Modo de edición activado:</strong> Tus cambios manuales no se sobrescribirán automáticamente y se enviarán únicamente a este candidato.</span>';
            }
        }
    }

    function toggleEdicionCorreo() {
        const textarea = obtenerElemento('campoCuerpoCorreo');
        if (!textarea) return;

        if (textarea.readOnly) {
            edicionManualActivada = true;
            actualizarEstadoBloqueoVisual(false);
        } else {
            const postulacion = typeof window.obtenerPostulacionActual === 'function'
                ? window.obtenerPostulacionActual()
                : null;
            if (!postulacion) return;

            const fechaTexto = obtenerTextoProgramacionActual();
            const plantillaActual = (cachePlantillas && cachePlantillas[tipoActual]) ? cachePlantillas[tipoActual] : null;
            if (plantillaActual) {
                textarea.value = construirMensaje(plantillaActual.cuerpo, postulacion, fechaTexto);
            }

            edicionManualActivada = false;
            actualizarEstadoBloqueoVisual(true);
        }
    }

    function aplicarProgramacionEnTextarea() {
        const postulacion = typeof window.obtenerPostulacionActual === 'function'
            ? window.obtenerPostulacionActual()
            : null;
        if (!postulacion) return;

        const textarea = obtenerElemento('campoCuerpoCorreo');
        if (!textarea) return;

        // Respetar siempre la edición manual del administrador: no sobrescribir
        if (edicionManualActivada) {
            return;
        }

        const fechaLegible = obtenerTextoProgramacionActual();
        if (cachePlantillas && cachePlantillas[tipoActual]) {
            textarea.value = construirMensaje(cachePlantillas[tipoActual].cuerpo, postulacion, fechaLegible);
        }
    }

    function initSelectorFecha() {
        const selectorFecha = obtenerElemento('selectorFechaEntrevista');
        if (selectorFecha) {
            selectorFecha.addEventListener('change', aplicarProgramacionEnTextarea);
        }

        const fIni = obtenerElemento('intervaloFechaInicio');
        const fFin = obtenerElemento('intervaloFechaFin');
        if (fIni) {
            fIni.addEventListener('change', function () {
                refrescarAlertaIntervalos();
                aplicarProgramacionEnTextarea();
            });
        }
        if (fFin) {
            fFin.addEventListener('change', function () {
                refrescarAlertaIntervalos();
                aplicarProgramacionEnTextarea();
            });
        }

        const btnAddInt = obtenerElemento('btnAgregarIntervaloModal');
        if (btnAddInt) {
            btnAddInt.addEventListener('click', function () {
                intervalosTrabajo.push({
                    dias: [],
                    horarios: [{ inicio: '08:00', fin: '14:00' }]
                });
                renderizarIntervalosModal();
                refrescarAlertaIntervalos();
                aplicarProgramacionEnTextarea();
            });
        }
    }

    async function enviarCorreoCandidato() {
        const postulacion = typeof window.obtenerPostulacionActual === 'function'
            ? window.obtenerPostulacionActual()
            : null;

        if (!postulacion || !postulacion.id) {
            if (typeof window.mostrarToast === 'function') {
                window.mostrarToast('No se encontró la postulación activa.', true);
            }
            return;
        }

        const campoAsunto = obtenerElemento('campoAsuntoCorreo');
        const campoCuerpo = obtenerElemento('campoCuerpoCorreo');
        const selectorFecha = obtenerElemento('selectorFechaEntrevista');
        const btnEnviar = obtenerElemento('btnEnviarCorreoConfirmar');

        const asunto = campoAsunto ? campoAsunto.value.trim() : '';
        const cuerpo = campoCuerpo ? campoCuerpo.value.trim() : '';

        if (!asunto) {
            if (typeof window.mostrarToast === 'function') {
                window.mostrarToast('El asunto del correo no puede estar vacío.', true);
            }
            if (campoAsunto) campoAsunto.focus();
            return;
        }

        if (!cuerpo) {
            if (typeof window.mostrarToast === 'function') {
                window.mostrarToast('El contenido del mensaje no puede estar vacío.', true);
            }
            if (campoCuerpo) campoCuerpo.focus();
            return;
        }

        const formData = new FormData();
        formData.append('id_postulacion', postulacion.id);
        formData.append('tipo_correo', tipoActual);
        formData.append('modo_fecha', modoFechaActual);
        formData.append('asunto', asunto);
        formData.append('cuerpo', cuerpo);

        if (modoFechaActual === 'puntual') {
            const fechaEntrevista = selectorFecha ? selectorFecha.value : '';
            if (!fechaEntrevista) {
                const continuar = confirm('No has seleccionado fecha y hora en el selector de la cita. ¿Deseas enviar el correo de todas formas?');
                if (!continuar) {
                    if (selectorFecha) selectorFecha.focus();
                    return;
                }
            }
            formData.append('fecha_entrevista', fechaEntrevista);
        } else if (modoFechaActual === 'intervalo') {
            const validacion = validarEstadoIntervalosModal();
            if (!validacion.ok) {
                mostrarAlertaModal('error', validacion.errores);
                if (typeof window.mostrarToast === 'function') {
                    window.mostrarToast(validacion.errores[0], true);
                }
                return;
            }
            if (validacion.advertencias.length > 0) {
                mostrarAlertaModal('warning', validacion.advertencias);
                const continuar = confirm(validacion.advertencias.join('\n') + '\n\n¿Deseas enviar el correo de todas formas?');
                if (!continuar) {
                    return;
                }
            }

            const fInicio = (obtenerElemento('intervaloFechaInicio') || {}).value || '';
            const fFin = (obtenerElemento('intervaloFechaFin') || {}).value || '';
            formData.append('fecha_inicio', fInicio);
            formData.append('fecha_fin', fFin);
            formData.append('configuracion_intervalos', JSON.stringify({ intervalos: intervalosTrabajo }));
            // NO se envía fecha_entrevista ficticia para modalidad intervalo
        }

        if (btnEnviar) {
            btnEnviar.disabled = true;
            btnEnviar.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <span>Enviando correo...</span>';
        }

        try {
            const res = await fetch('api/enviar_correo_postulacion.php', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });

            const data = await res.json();

            if (data && data.ok) {
                cerrarModalEnviarCorreo();

                if (typeof window.mostrarToast === 'function') {
                    window.mostrarToast(data.mensaje || 'Correo enviado exitosamente.', false);
                }

                if (data.datos) {
                    postulacion.tipo_ultimo_correo = tipoActual;
                    postulacion.fecha_ultimo_correo = data.datos.fecha_ultimo_correo || new Date().toISOString();

                    if (data.datos.comentario_seguimiento) {
                        postulacion.comentario_seguimiento = data.datos.comentario_seguimiento;
                        const campoComentario = obtenerElemento('comentarioSeguimiento');
                        if (campoComentario) {
                            campoComentario.value = data.datos.comentario_seguimiento;
                        }
                    }

                    const bannerUltimo = obtenerElemento('bannerUltimoCorreo');
                    const textoUltimo = obtenerElemento('textoUltimoCorreo');
                    if (bannerUltimo && textoUltimo) {
                        const tipoTexto = data.datos.etiqueta_correo || obtenerEtiquetaTipoCorreo(tipoActual);
                        textoUltimo.textContent = 'Último correo enviado: ' + tipoTexto + ' (Ahora mismo)';
                        bannerUltimo.className = 'patch-mail-status-banner has-email';
                        bannerUltimo.style.display = 'flex';
                    }
                }
            } else {
                throw new Error((data && data.mensaje) ? data.mensaje : 'No se pudo enviar el correo.');
            }

        } catch (error) {
            console.error('Error al enviar correo:', error);
            if (typeof window.mostrarToast === 'function') {
                window.mostrarToast('Error: ' + error.message, true);
            }
        } finally {
            if (btnEnviar) {
                btnEnviar.disabled = false;
                btnEnviar.innerHTML = '<i class="fa fa-paper-plane"></i> <span>Enviar correo</span>';
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSelectorFecha();

        const modal = obtenerElemento('modalEnviarCorreo');
        if (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) {
                    cerrarModalEnviarCorreo();
                }
            });
        }
    });

    window.abrirModalEnviarCorreo = abrirModalEnviarCorreo;
    window.cerrarModalEnviarCorreo = cerrarModalEnviarCorreo;
    window.toggleEdicionCorreo = toggleEdicionCorreo;
    window.enviarCorreoCandidato = enviarCorreoCandidato;
    window.obtenerEtiquetaTipoCorreo = obtenerEtiquetaTipoCorreo;

})(window, document);

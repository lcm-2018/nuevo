(() => {
    const endpointLogs = ValueInput('host') + '/src/usuarios/general/php/controladores/logs.php';
    const seleccionados = new Set();

    const tableEl = document.getElementById('tableLogs');
    if (tableEl && !tableEl.parentElement.classList.contains('table-responsive')) {
        const wrapper = document.createElement('div');
        wrapper.className = 'table-responsive';
        tableEl.parentElement.insertBefore(wrapper, tableEl);
        wrapper.appendChild(tableEl);
    }

    const filtroAnio = document.getElementById('filtroAnioLog');
    const chkTodos = document.getElementById('chkTodosLogs');
    const btnDescargarSel = document.getElementById('btnDescargarSeleccionados');
    const badgeSeleccion = document.getElementById('badgeSeleccionLogs');
    const btnDescargarTodo = document.getElementById('btnDescargarTodo');

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const actualizarEstadoSeleccion = () => {
        if (badgeSeleccion) {
            badgeSeleccion.textContent = String(seleccionados.size);
        }
        if (btnDescargarSel) {
            btnDescargarSel.disabled = seleccionados.size === 0;
        }
        if (chkTodos && tableEl) {
            const visibles = Array.from(tableEl.querySelectorAll('tbody .chk-log'));
            chkTodos.checked = visibles.length > 0 && visibles.every((chk) => chk.checked);
        }
    };

    const actualizarTextoBotonTodo = () => {
        if (!btnDescargarTodo || !filtroAnio) return;
        const anio = filtroAnio.value;
        btnDescargarTodo.innerHTML = anio
            ? `<i class="fas fa-download me-1"></i> Descargar ${escapeHtml(anio)} (.zip)`
            : '<i class="fas fa-download me-1"></i> Descargar todo (.zip)';
    };

    const tablaLogs = new DataTable('#tableLogs', {
        language: dataTable_es,
        processing: true,
        searching: true,
        scrollX: true,
        ajax: {
            url: endpointLogs,
            type: 'POST',
            data: (d) => {
                d.action = 'listar';
                d.anio = filtroAnio ? filtroAnio.value : '';
                return d;
            },
            dataSrc: (json) => {
                if (!json || json.status !== 'ok') {
                    mjeError('Error', json?.msg || 'No se pudieron cargar los logs.');
                    return [];
                }
                return json.data || [];
            }
        },
        columns: [
            {
                data: 'archivo',
                orderable: false,
                searchable: false,
                className: 'text-center align-middle',
                render: (data) => {
                    const checked = seleccionados.has(data) ? 'checked' : '';
                    const fileEsc = escapeHtml(data);
                    return `<input type="checkbox" class="form-check-input chk-log" value="${fileEsc}" ${checked} aria-label="Seleccionar ${fileEsc}">`;
                }
            },
            {
                data: 'periodo',
                className: 'text-start align-middle'
            },
            {
                data: 'archivo',
                className: 'text-center align-middle font-monospace'
            },
            {
                data: {
                    _: 'tamano',
                    sort: 'tamano_bytes'
                },
                className: 'text-end align-middle'
            },
            {
                data: 'fecha_mod',
                className: 'text-center align-middle'
            },
            {
                data: 'archivo',
                orderable: false,
                searchable: false,
                className: 'text-center align-middle',
                render: (data) => {
                    const fileEsc = escapeHtml(data);
                    return `
                        <button type="button" data-archivo="${fileEsc}" data-zip="0" class="btn btn-outline-primary btn-xs rounded-circle shadow me-1 btn-descargar-log" title="Descargar ${fileEsc}">
                            <i class="fas fa-download"></i>
                        </button>
                        <button type="button" data-archivo="${fileEsc}" data-zip="1" class="btn btn-outline-success btn-xs rounded-circle shadow btn-descargar-log" title="Descargar ${fileEsc} en ZIP">
                            <i class="fas fa-file-archive"></i>
                        </button>
                    `;
                }
            }
        ],
        dom: setdom,
        buttons: [],
        order: [[2, 'desc']],
        lengthMenu: [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, 'TODO']
        ],
        pageLength: 25
    });

    tablaLogs.on('draw', actualizarEstadoSeleccion);

    const extraerNombreArchivo = (disposition, fallback) => {
        if (!disposition) return fallback;
        const match = disposition.match(/filename\*?=(?:UTF-8''|")?([^";\n]+)"?/i);
        return match && match[1] ? decodeURIComponent(match[1].replace(/"/g, '').trim()) : fallback;
    };

    const ejecutarDescarga = async (formData, nombreFallback) => {
        mostrarOverlay();
        try {
            const response = await fetch(endpointLogs, {
                method: 'POST',
                body: formData
            });

            const contentType = response.headers.get('Content-Type') || '';
            if (!response.ok || contentType.includes('application/json')) {
                const err = await response.json().catch(() => null);
                throw new Error(err?.msg || 'No fue posible descargar el archivo.');
            }

            const blob = await response.blob();
            const nombreFinal = extraerNombreArchivo(
                response.headers.get('Content-Disposition'),
                nombreFallback
            );

            const urlBlob = window.URL.createObjectURL(blob);
            const enlace = document.createElement('a');
            enlace.href = urlBlob;
            enlace.download = nombreFinal;
            document.body.appendChild(enlace);
            enlace.click();
            enlace.remove();
            window.URL.revokeObjectURL(urlBlob);
        } catch (error) {
            mjeError('Error al descargar', error.message || 'Error inesperado al descargar los logs.');
        } finally {
            ocultarOverlay();
        }
    };

    if (filtroAnio) {
        filtroAnio.addEventListener('change', () => {
            seleccionados.clear();
            actualizarTextoBotonTodo();
            actualizarEstadoSeleccion();
            tablaLogs.ajax.reload();
        });
    }

    if (chkTodos && tableEl) {
        chkTodos.addEventListener('change', () => {
            const marcar = chkTodos.checked;
            tableEl.querySelectorAll('tbody .chk-log').forEach((chk) => {
                chk.checked = marcar;
                if (marcar) {
                    seleccionados.add(chk.value);
                } else {
                    seleccionados.delete(chk.value);
                }
            });
            actualizarEstadoSeleccion();
        });
    }

    if (tableEl) {
        tableEl.addEventListener('change', (event) => {
            const chk = event.target.closest('.chk-log');
            if (!chk) return;
            if (chk.checked) {
                seleccionados.add(chk.value);
            } else {
                seleccionados.delete(chk.value);
            }
            actualizarEstadoSeleccion();
        });

        tableEl.addEventListener('click', (event) => {
            const btn = event.target.closest('.btn-descargar-log');
            if (!btn) return;
            const archivo = btn.dataset.archivo || '';
            const zip = btn.dataset.zip === '1' ? '1' : '0';
            if (!archivo) return;

            const data = new FormData();
            data.append('action', 'descargar');
            data.append('archivo', archivo);
            data.append('zip', zip);

            const fallback = zip === '1' ? archivo.replace(/\.log$/i, '.zip') : archivo;
            ejecutarDescarga(data, fallback);
        });
    }

    if (btnDescargarSel) {
        btnDescargarSel.addEventListener('click', () => {
            if (seleccionados.size === 0) return;
            const data = new FormData();
            data.append('action', 'descargar_zip');
            data.append('archivos', JSON.stringify(Array.from(seleccionados)));
            ejecutarDescarga(data, 'logs_seleccionados.zip');
        });
    }

    if (btnDescargarTodo) {
        btnDescargarTodo.addEventListener('click', () => {
            const anio = filtroAnio ? filtroAnio.value : '';
            const data = new FormData();
            data.append('action', 'descargar_zip');
            if (anio) {
                data.append('anio', anio);
            }
            const fallback = anio ? `logs_${anio}.zip` : 'logs_todos.zip';
            ejecutarDescarga(data, fallback);
        });
    }

    actualizarTextoBotonTodo();
})();

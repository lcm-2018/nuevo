class ExpedienteModal {
    constructor(url, anulacion, documentos, carga, emision) {
        this.url = url;
        this.anulacion = anulacion;
        this.documentos = documentos;
        this.carga = carga;
        this.emision = emision;

        this.$modal = $('#modalExpediente');
        this.$form = $('#formExpediente');
        this.$esquema = $('#esquemaExpediente');
        this.$modalidad = $('#modalidadExpediente');
        this.$perfil = $('#perfilExpediente');
        this.$titulo = $('#tituloExpediente');
        this.$estado = $('#estadoExpediente');
        this.$aviso = $('#avisoExpedienteLectura');
        this.$guardar = $('#btnGuardarExpediente');
        this.$guardarDocumentos = $('#btnGuardarDocumentos');
        this.$anular = $('#btnAnularExpediente');
        this.$pasos = $('.paso-expediente[data-paso]');
        this.$paso2 = $('#paso2Expediente');
        this.$paso3 = $('#paso3Expediente');
        this.$paso4 = $('#paso4Expediente');
        this.$panel1 = $('#panelPaso1');
        this.$panel2 = $('#panelPaso2');
        this.$panel3 = $('#panelPaso3');
        this.$panel4 = $('#panelPaso4');

        this.id = 0;
        this.paso = 1;
        this.puedeEditar = true;
        this.codigo = '';
        this.alCambiar = null;
        this.catalogosListos = false;
        this.modalidades = [];
        this.estados = {};

        this.registrarEventos();
    }

    registrarEventos() {
        this.$esquema.on('change', () => this.llenarModalidades(this.$esquema.val(), ''));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.guardar();
        });
        this.$anular.on('click', () => this.anulacion.abrir(this.id, this.codigo, () => this.despuesDeAnular()));
        this.$pasos.on('click', (e) => {
            const $paso = $(e.currentTarget);
            if (!$paso.hasClass('bloqueado')) this.irAPaso(Number($paso.data('paso')));
        });
    }

    async abrir(id, alCambiar) {
        this.id = id;
        this.alCambiar = alCambiar || null;
        this.reiniciar();
        this.$modal.modal('show');
        await this.asegurarCatalogos();
        if (this.id > 0) await this.cargar();
    }

    reiniciar() {
        this.codigo = '';
        this.$form.trigger('reset');
        this.$form.find('.is-invalid').removeClass('is-invalid');
        this.$estado.empty();
        this.$titulo.html('<i class="fas fa-folder-open me-2"></i>Nuevo expediente de contratación');
        this.$esquema.val('').trigger('change');
        this.$perfil.val('').trigger('change');
        this.habilitar(true);
        this.marcarPaso2(this.id > 0);
        this.irAPaso(1);
    }

    marcarPaso2(disponible) {
        this.$paso2.add(this.$paso3).add(this.$paso4).toggleClass('bloqueado', !disponible);
        this.$paso2.add(this.$paso3).add(this.$paso4).find('.icono-bloqueo').toggleClass('d-none', disponible);
    }

    irAPaso(paso) {
        this.paso = paso;
        this.$pasos.removeClass('activo');
        this.$pasos.filter(`[data-paso="${paso}"]`).addClass('activo');
        this.$panel1.toggleClass('d-none', paso !== 1);
        this.$panel2.toggleClass('d-none', paso !== 2);
        this.$panel3.toggleClass('d-none', paso !== 3);
        this.$panel4.toggleClass('d-none', paso !== 4);
        this.$guardar.toggleClass('d-none', paso !== 1 || !this.puedeEditar);
        this.$guardarDocumentos.addClass('d-none');
        if (paso === 2) this.documentos.cargar(this.id, () => this.notificarCambio());
        if (paso === 3) this.carga.cargar(this.id);
        if (paso === 4) this.emision.abrir(this.id, async () => {
            await this.cargar();
            this.notificarCambio();
        });
    }

    llenarSelect($select, opciones) {
        $select.empty().append($('<option>', { value: '', text: '' }));
        opciones.forEach(([valor, texto]) => $select.append($('<option>', { value: valor, text: texto })));
        selects.refrescar($select);
    }

    async asegurarCatalogos() {
        if (this.catalogosListos) return;
        try {
            const res = await peticiones.enviar(this.url, 'catalogos');
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const datos = res.datos;
            this.estados = datos.estados;
            this.modalidades = datos.modalidades;
            this.llenarSelect(this.$esquema, datos.esquemas.map((e) => [String(e.id), `${e.codigo} - ${e.nombre}`]));
            this.llenarSelect(this.$perfil, datos.perfiles.map((p) => [String(p.id), `${p.codigo} - ${p.nombre}`]));
            this.llenarModalidades('', '');
            this.catalogosListos = true;
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    llenarModalidades(idEsquema, seleccion) {
        const lista = this.modalidades
            .filter((m) => String(m.id_esquema) === String(idEsquema))
            .map((m) => [String(m.id), `${m.codigo} - ${m.nombre}`]);
        this.llenarSelect(this.$modalidad, lista);
        this.$modalidad.val(seleccion).trigger('change');
    }

    pintarEstado(estado) {
        const clases = {
            BORRADOR: 'bg-warning-subtle text-warning-emphasis',
            VALIDADO: 'bg-info-subtle text-info-emphasis',
            EMITIDO: 'bg-success-subtle text-success-emphasis',
            ANULADO: 'bg-secondary-subtle text-secondary-emphasis',
        };
        this.$estado.empty().append($('<span>', { class: `badge ${clases[estado] || 'bg-light text-dark'}`, text: this.estados[estado] || estado }));
    }

    habilitar(puedeEditar, puedeAnular = puedeEditar) {
        this.puedeEditar = puedeEditar;
        this.$aviso.toggleClass('d-none', puedeEditar);
        this.$form.find('select').prop('disabled', !puedeEditar);
        this.$guardar.toggleClass('d-none', this.paso !== 1 || !puedeEditar);
        this.$anular.toggleClass('d-none', !puedeAnular || this.id === 0);
        if (puedeEditar) this.$esquema.prop('disabled', this.id > 0);
    }

    pintarCabecera(codigo) {
        this.codigo = codigo;
        this.$titulo.html('<i class="fas fa-folder-open me-2"></i>').append($('<span>', { text: `Expediente ${codigo}` }));
    }

    async cargar() {
        try {
            const res = await peticiones.enviar(this.url, 'obtener', { id: this.id });
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            const e = res.datos;
            this.pintarCabecera(e.codigo);
            this.$esquema.val(String(e.id_esquema)).trigger('change');
            this.$modalidad.val(String(e.id_modalidad)).trigger('change');
            this.$perfil.val(String(e.id_perfil)).trigger('change');
            this.pintarEstado(e.estado);
            this.habilitar(Boolean(e.puedeEditar), Boolean(e.puedeAnular));
            this.marcarPaso2(true);
        } catch (error) {
            notificador.excepcion(error);
        }
    }

    marcarInvalido($campo, mensaje) {
        $campo.addClass('is-invalid').trigger('focus');
        notificador.advertencia(mensaje);
        return false;
    }

    validarFormulario() {
        this.$form.find('.is-invalid').removeClass('is-invalid');
        if (this.$esquema.val() === '') return this.marcarInvalido(this.$esquema, '¡Seleccione el esquema!');
        if (this.$modalidad.val() === '') return this.marcarInvalido(this.$modalidad, '¡Seleccione la modalidad!');
        if (this.$perfil.val() === '') return this.marcarInvalido(this.$perfil, '¡Seleccione el perfil!');
        return true;
    }

    notificarCambio() {
        if (typeof this.alCambiar === 'function') this.alCambiar();
    }

    async despuesDeAnular() {
        await this.cargar();
        this.notificarCambio();
        if (this.paso === 2) this.irAPaso(2);
    }

    async guardar() {
        if (!this.validarFormulario()) return;

        const datos = {
            id: this.id,
            id_esquema: Number(this.$esquema.val()),
            id_modalidad: Number(this.$modalidad.val()),
            id_perfil: Number(this.$perfil.val()),
        };

        this.$guardar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, this.id > 0 ? 'actualizar' : 'guardar', datos);
            if (!res.success) {
                notificador.advertencia(res.mensaje);
                return;
            }
            if (this.id === 0) {
                this.id = Number(res.datos.id);
                this.pintarCabecera(res.datos.codigo);
                this.pintarEstado('BORRADOR');
                this.habilitar(true);
                this.marcarPaso2(true);
            }
            notificador.exito(res.mensaje);
            this.notificarCambio();
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$guardar.prop('disabled', false);
        }
    }
}

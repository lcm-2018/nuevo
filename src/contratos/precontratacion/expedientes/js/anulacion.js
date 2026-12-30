class AnulacionExpediente {
    constructor(url) {
        this.url = url;
        this.$modal = $('#modalAnularExpediente');
        this.$form = $('#formAnularExpediente');
        this.$texto = $('#textoAnularExpediente');
        this.$motivo = $('#motivoAnularExpediente');
        this.$confirmar = $('#btnConfirmarAnulacion');
        this.id = 0;
        this.alAnular = null;

        this.$modal.on('shown.bs.modal', () => this.$motivo.trigger('focus'));
        this.$form.on('submit', (e) => {
            e.preventDefault();
            this.anular();
        });
    }

    abrir(id, codigo, alAnular) {
        this.id = id;
        this.alAnular = alAnular || null;
        this.$motivo.val('').removeClass('is-invalid');
        this.$texto.text(`Se anulará el expediente ${codigo}. Esta acción no se puede deshacer.`);
        this.$modal.modal('show');
    }

    async anular() {
        const motivo = $.trim(this.$motivo.val());
        if (motivo === '') {
            this.$motivo.addClass('is-invalid').trigger('focus');
            notificador.advertencia('¡El motivo de la anulación es obligatorio!');
            return;
        }

        this.$confirmar.prop('disabled', true);
        try {
            const res = await peticiones.enviar(this.url, 'anular', { id: this.id, motivo });
            if (res.success) {
                this.$modal.modal('hide');
                notificador.exito(res.mensaje);
                if (typeof this.alAnular === 'function') this.alAnular();
            } else {
                notificador.advertencia(res.mensaje);
            }
        } catch (error) {
            notificador.excepcion(error);
        } finally {
            this.$confirmar.prop('disabled', false);
        }
    }
}

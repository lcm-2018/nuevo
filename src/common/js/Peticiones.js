class Peticiones {
    constructor() {
        this.pendientes = 0;
    }

    csrf() {
        return $('meta[name="csrf-token"]').attr('content') || '';
    }

    cabeceras() {
        return {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': this.csrf(),
        };
    }

    bloquear() {
        this.pendientes += 1;
        mostrarOverlay();
    }

    desbloquear() {
        this.pendientes = Math.max(0, this.pendientes - 1);
        if (this.pendientes === 0) ocultarOverlay();
    }

    async enviar(url, accion, datos = {}, bloqueo = true) {
        if (bloqueo) this.bloquear();

        try {
            return await $.ajax({
                url,
                method: 'POST',
                contentType: 'application/json; charset=utf-8',
                dataType: 'json',
                headers: this.cabeceras(),
                data: JSON.stringify($.extend({}, datos, { accion })),
            });
        } catch (jqXHR) {
            throw this.crearError(jqXHR);
        } finally {
            if (bloqueo) this.desbloquear();
        }
    }

    async enviarArchivo(url, accion, datos, campo, archivo) {
        const formulario = new FormData();
        $.each($.extend({}, datos, { accion }), (clave, valor) => formulario.append(clave, valor));
        formulario.append(campo, archivo);

        this.bloquear();
        try {
            return await $.ajax({
                url,
                method: 'POST',
                processData: false,
                contentType: false,
                dataType: 'json',
                headers: this.cabeceras(),
                data: formulario,
            });
        } catch (jqXHR) {
            throw this.crearError(jqXHR);
        } finally {
            this.desbloquear();
        }
    }

    async descargar(url, accion, datos = {}) {
        const res = await this.enviar(url, accion, datos);
        if (!res.success) return res;

        const binario = atob(res.datos.contenido);
        const bytes = new Uint8Array(binario.length);
        for (let i = 0; i < binario.length; i++) bytes[i] = binario.charCodeAt(i);

        const enlace = URL.createObjectURL(new Blob([bytes], { type: res.datos.tipo }));
        const $enlace = $('<a>', { href: enlace, download: res.datos.nombre, class: 'd-none' }).appendTo('body');
        $enlace[0].click();
        $enlace.remove();
        setTimeout(() => URL.revokeObjectURL(enlace), 1000);
        return res;
    }

    tabla(url, datos = {}, alCargar = null) {
        return (data, callback) => {
            this.enviar(url, 'listar', typeof datos === 'function' ? datos() : datos)
                .then((res) => {
                    const filas = res.success ? res.datos : [];
                    if (!res.success) notificador.advertencia(res.mensaje);
                    callback({ data: filas });
                    if (alCargar) alCargar(filas);
                })
                .catch((error) => {
                    notificador.excepcion(error);
                    callback({ data: [] });
                });
        };
    }

    crearError(jqXHR) {
        const status = jqXHR.status || 0;
        const error = new Error(this.mensajeError(jqXHR, status));
        error.status = status;
        return error;
    }

    mensajeError(jqXHR, status) {
        if (jqXHR.responseJSON && jqXHR.responseJSON.mensaje) return jqXHR.responseJSON.mensaje;
        if (status === 0) return 'Error de conexión con el servidor.';
        return `Respuesta inválida del servidor (código ${status}).`;
    }
}

const peticiones = new Peticiones();

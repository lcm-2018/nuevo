class Notificador {
    exito(mensaje) {
        Swal.fire({
            icon: 'success',
            title: '¡Éxito!',
            text: mensaje || 'Operación realizada correctamente.',
            timer: 1800,
            timerProgressBar: true,
            showConfirmButton: false,
            iconColor: '#16a085',
        });
    }

    advertencia(mensaje) {
        Swal.fire({
            icon: 'warning',
            title: 'Atención',
            text: mensaje,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#1a659d',
        });
    }

    error(mensaje, titulo = 'Error') {
        Swal.fire({
            icon: 'error',
            title: titulo,
            text: mensaje || 'Ha ocurrido un error inesperado.',
            confirmButtonText: 'Cerrar',
            confirmButtonColor: '#d33',
        });
    }

    excepcion(error) {
        console.error(error);
        const status = error && error.status ? error.status : 0;
        const mensaje = error && error.message ? error.message : '';
        this.error(mensaje || 'Ha ocurrido un error inesperado.', status === 429 ? '¡Demasiado rápido!' : 'Error');
    }

    async confirmar(titulo, texto = '', icono = 'warning') {
        const resultado = await Swal.fire({
            title: titulo,
            text: texto,
            icon: icono,
            showCancelButton: true,
            confirmButtonColor: '#16a085',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí',
            cancelButtonText: 'No',
        });
        return resultado.isConfirmed;
    }
}

const notificador = new Notificador();

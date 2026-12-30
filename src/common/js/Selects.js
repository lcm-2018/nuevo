class Selects {
    disponible() {
        return typeof $.fn.select2 === 'function';
    }

    iniciar(selector, opciones = {}) {
        if (!this.disponible()) return;

        $(selector).each((indice, elemento) => {
            const $select = $(elemento);
            const $modal = $select.closest('.modal-content');
            const pequeno = $select.hasClass('form-select-sm');

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }

            const base = {
                theme: 'bootstrap-5',
                width: '100%',
                language: 'es',
                minimumResultsForSearch: $select.data('buscar') === false ? Infinity : 0,
                allowClear: $select.data('limpiar') === true,
                dropdownParent: $modal.length ? $modal : $('body'),
                selectionCssClass: pequeno ? 'select2--small' : '',
                dropdownCssClass: pequeno ? 'select2--small' : '',
            };
            if ($select.data('placeholder')) {
                base.placeholder = $select.data('placeholder');
            }

            $select.select2($.extend(base, opciones));
        });
    }

    refrescar(selector) {
        if (!this.disponible()) return;
        $(selector).trigger('change.select2');
    }
}

const selects = new Selects();

$(() => selects.iniciar('select.js-select2'));

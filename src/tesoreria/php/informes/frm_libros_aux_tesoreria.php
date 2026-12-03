<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}

//---------------------------------------------------
?>
<div class="px-0">
    <div class="shadow">
        <div class="card-header text-center py-2" style="background-color: #16a085 !important;">
            <h5 class="mb-0" style="color: white;">LIBROS AUXILIARES DE TESORERIA</h5>
        </div>
        <div class="p-2">
            <form id="frm_libros_aux_tesoreria">
                <div class=" row mb-2">
                    <div class="col-md-4">
                        <label for="sl_tipo_libro" class="small">Tipo de libro</label>
                        <select class="filtro form-select form-select-sm bg-input" id="sl_tipo_libro" name="sl_tipo_libro">
                            <option value="1">Relación de obligaciones por pagar (Causación)</option>
                            <option value="2">Relación de comprobantes de egreso generados</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="txt_fecini" class="small">Fecha inicial</label>
                        <input type="date" class="form-control form-control-sm bg-input" id="txt_fecini" name="txt_fecini" placeholder="Fecha Inicial" value="<?php echo $_SESSION['vigencia'] ?>-01-01">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_fecfin" class="small">Fecha final</label>
                        <input type="date" class="form-control form-control-sm bg-input" id="txt_fecfin" name="txt_fecfin" placeholder="Fecha final" value="<?php echo $_SESSION['vigencia'] ?>-12-31">
                    </div>
                    <div class="col-md-2 d-flex align-items-end justify-content-end gap-1">
                        <a type="button" id="btn_consultar" class="btn btn-outline-primary btn-sm" title="Consultar / Vista previa">
                            <span class="fas fa-search fa-lg" aria-hidden="true"></span>
                        </a>
                        <a type="button" id="btn_excel_libros_tes" class="btn btn-outline-success btn-sm" title="Exportar a Excel (.xlsx)">
                            <span class="fas fa-file-excel fa-lg" aria-hidden="true"></span>
                        </a>
                        <a type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal" title="Cerrar">
                            <span class="fas fa-window-close fa-lg" aria-hidden="true"></span>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!--<script type="text/javascript" src="js/funciontesoreria.js?v=<?php echo date('YmdHis') ?>"></script>-->
<script type="text/javascript" src="js/informes/informes.js?v=<?php echo date('YmdHis') ?>"></script>
<script type="text/javascript" src="js/informes/common.js?v=<?php echo date('YmdHis') ?>"></script>
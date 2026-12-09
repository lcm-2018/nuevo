<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';

$cmd = \Config\Clases\Conexion::getConexion();

$id = isset($_POST['id']) ? intval($_POST['id']) : -1;
$sql = "SELECT * FROM nom_resoluciones WHERE id_resol = ? AND id_empresa = 1 LIMIT 1";
$stmt = $cmd->prepare($sql);
$stmt->execute([$id]);
$obj = $stmt->fetch();

if (empty($obj)) {
    $obj = [
        'id_resol' => -1,
        'id_empresa' => 1,
        'no_resol' => '',
        'prefijo' => '',
        'consecutivo' => '',
        'fin_concecutivo' => '',
        'fec_inicia' => '',
        'fec_termina' => '',
        'tipo' => '',
        'entorno' => 'test',
    ];
}

$fec_inicia = !empty($obj['fec_inicia']) ? date('Y-m-d\TH:i:s', strtotime($obj['fec_inicia'])) : '';
$fec_termina = !empty($obj['fec_termina']) ? date('Y-m-d\TH:i:s', strtotime($obj['fec_termina'])) : '';
$tipo = isset($obj['tipo']) ? (string)$obj['tipo'] : '';
$entorno = isset($obj['entorno']) ? trim((string)$obj['entorno']) : 'test';
?>
<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="mb-0" style="color: white;">REGISTRAR RESOLUCIÓN</h5>
        </div>
        <div class="p-3">
            <form id="frm_reg_resoluciones">
                <input type="hidden" id="id_resol" name="id_resol" value="<?php echo $id ?>">
                <div class="row mb-2">
                    <div class="col-md-4">
                        <label for="txt_no_resol" class="small">No. Resolución</label>
                        <input type="text" class="form-control form-control-sm bg-input" id="txt_no_resol" name="txt_no_resol" maxlength="15" required value="<?php echo htmlspecialchars((string)$obj['no_resol']) ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="txt_prefijo" class="small">Prefijo</label>
                        <input type="text" class="form-control form-control-sm bg-input" id="txt_prefijo" name="txt_prefijo" maxlength="4" required value="<?php echo htmlspecialchars((string)$obj['prefijo']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_consecutivo" class="small">Consecutivo</label>
                        <input type="text" class="form-control form-control-sm bg-input number" id="txt_consecutivo" name="txt_consecutivo" maxlength="15" required value="<?php echo htmlspecialchars((string)$obj['consecutivo']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="txt_fin_consecutivo" class="small">Fin Consecutivo</label>
                        <input type="text" class="form-control form-control-sm bg-input number" id="txt_fin_consecutivo" name="txt_fin_consecutivo" maxlength="15" required value="<?php echo htmlspecialchars((string)$obj['fin_concecutivo']) ?>">
                    </div>
                </div>
                <div class="row mb-2">
                    <div class="col-md-4">
                        <label for="txt_fec_inicia" class="small">Fecha Inicia</label>
                        <input type="datetime-local" step="1" class="form-control form-control-sm bg-input" id="txt_fec_inicia" name="txt_fec_inicia" required value="<?php echo $fec_inicia ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="txt_fec_termina" class="small">Fecha Termina</label>
                        <input type="datetime-local" step="1" class="form-control form-control-sm bg-input" id="txt_fec_termina" name="txt_fec_termina" required value="<?php echo $fec_termina ?>">
                    </div>
                    <div class="col-md-2">
                        <label for="sl_tipo" class="small">Tipo</label>
                        <select class="form-select form-select-sm bg-input" id="sl_tipo" name="sl_tipo" required>
                            <option value="">-- Seleccionar --</option>
                            <option value="1" <?php echo $tipo === '1' ? 'selected' : '' ?>>Factura</option>
                            <option value="2" <?php echo $tipo === '2' ? 'selected' : '' ?>>Doc Equivalente</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="sl_entorno" class="small">Entorno</label>
                        <select class="form-select form-select-sm bg-input" id="sl_entorno" name="sl_entorno" required>
                            <option value="">-- Seleccionar --</option>
                            <option value="test" <?php echo $entorno === 'test' ? 'selected' : '' ?>>PRUEBAS</option>
                            <option value="prod" <?php echo $entorno === 'prod' ? 'selected' : '' ?>>PRODUCCIÓN</option>
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_guardar">Guardar</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</a>
    </div>
</div>

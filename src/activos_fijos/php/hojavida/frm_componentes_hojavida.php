<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: ../../../index.php");
    exit();
}
include '../../../../config/autoloader.php';
include '../common/cargar_combos.php';
include '../common/funciones_generales.php';

$cmd = \Config\Clases\Conexion::getConexion();

$id_hv = isset($_POST['id_hv']) ? $_POST['id_hv'] : -1;

$sql = "SELECT HV.placa,HV.num_serial,HV.id_articulo,
            FM.nom_medicamento nom_articulo,HV.des_activo,SED.nom_sede,HV.id_area,ARE.nom_area
        FROM acf_hojavida HV
        INNER JOIN far_medicamentos FM ON (FM.id_med = HV.id_articulo)
        LEFT JOIN tb_sedes AS SED ON (SED.id_sede=HV.id_sede)
        LEFT JOIN far_centrocosto_area AS ARE ON (ARE.id_area=HV.id_area)
        WHERE HV.id_activo_fijo=" . $id_hv . " LIMIT 1";
$rs = $cmd->query($sql);
$obj = $rs ? $rs->fetch() : null;

?>

<div class="px-0">
    <div class="shadow">
        <div class="card-header py-2 text-center" style="background-color: #16a085 !important;">
            <h5 class="text-white mb-0">COMPONENTES DEL ACTIVO FIJO</h5>
        </div>
        <div class="p-2">

            <form id="frm_reg_componentes">
                <input type="hidden" id="id_hv" name="id_hv" value="<?php echo $id_hv ?>">
                <div class="row mb-2">
                    <div class="col-md-2">
                        <label class="small">Placa</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="placa_comp" value="<?php echo $obj['placa'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-7">
                        <label class="small">Articulo</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="nom_art_comp" value="<?php echo $obj['nom_articulo'] ?> " readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label class="small">No. Serial</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="serial_comp" value="<?php echo $obj['num_serial'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-6">
                        <label class="small">Nombre del Activo Fijo</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="act_fij_comp" value="<?php echo $obj['des_activo'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label class="small">Sede</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="sede_comp" value="<?php echo $obj['nom_sede'] ?>" readonly="readonly">
                    </div>
                    <div class="col-md-3">
                        <label class="small">Área</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="area_comp" value="<?php echo $obj['nom_area'] ?>" readonly="readonly">
                        <input type="hidden" id="id_area_comp" value="<?php echo $obj['id_area'] ?>" readonly="readonly">
                    </div>
                </div>
            </form>

            <!--Tabs para Componentes-->
            <div class="p-3">
                <nav>
                    <div class="nav nav-tabs small" id="nav-tab" role="tablist">
                        <button class="nav-link active small" id="nav_lista_comp_pri-tab" data-bs-toggle="tab" data-bs-target="#nav_lista_comp_pri" type="button" role="tab" aria-controls="nav_lista_comp_pri" aria-selected="true">Componentes Principales</button>
                        <button class="nav-link small" id="nav_lista_comp_gen-tab" data-bs-toggle="tab" data-bs-target="#nav_lista_comp_gen" type="button" role="tab" aria-controls="nav_lista_comp_gen" aria-selected="false">Componentes Complementarios</button>
                    </div>
                </nav>

                <div class="tab-content pt-2" id="nav-tabContent">
                    <!--Lista de componentes Principales-->
                    <div class="tab-pane fade show active" id="nav_lista_comp_pri" role="tabpanel" aria-labelledby="nav_lista_comp_pri-tab">
                        <table id="tb_componentes_pri" class="table table-striped table-bordered table-sm nowrap table-hover shadow align-middle w-100" style="font-size:80%">
                            <thead>
                                <tr class="text-center">
                                    <th class="bg-sofia">Id</th>
                                    <th class="bg-sofia">Artículo Componente</th>
                                    <th class="bg-sofia">Nombre Activo Fijo</th>
                                    <th class="bg-sofia">No. Placa</th>
                                    <th class="bg-sofia">No. Serial</th>
                                    <th class="bg-sofia">Marca</th>
                                    <th class="bg-sofia">Modelo</th>                                    
                                    <th class="bg-sofia">Observaciones</th>
                                    <th class="bg-sofia">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="text-start"></tbody>
                        </table>
                    </div>

                    <!--Lista de componentes Complementarios-->
                    <div class="tab-pane fade" id="nav_lista_comp_gen" role="tabpanel" aria-labelledby="nav_lista_comp_gen-tab">
                        <table id="tb_componentes_gen" class="table table-striped table-bordered table-sm nowrap table-hover shadow align-middle w-100" style="font-size:80%">
                            <thead>
                                <tr class="text-center">
                                    <th class="bg-sofia">Id</th>
                                    <th class="bg-sofia">Artículo Componente</th>
                                    <th class="bg-sofia">No. Serial</th>
                                    <th class="bg-sofia">Marca</th>
                                    <th class="bg-sofia">Modelo</th>                                    
                                    <th class="bg-sofia">Observaciones</th>
                                    <th class="bg-sofia">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="text-start"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="text-center pt-3">
        <button type="button" class="btn btn-primary btn-sm" id="btn_imprimir_componentes">Imprimir</button>
        <a type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Salir</a>
    </div>
</div>

<script type="text/javascript" src="../../js/hojavida/hojavida_componente_reg.js?v=<?php echo date('YmdHis') ?>"></script>
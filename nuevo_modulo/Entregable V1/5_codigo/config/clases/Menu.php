<?php

namespace Config\Clases;

use Src\Common\Php\Clases\Permisos;

class Menu
{
    private $conexion;
    private $id_rol;
    private $id_user;
    private $permisos;
    private $opciones;
    private $modulos;
    private $host;

    public function __construct($conexion = null)
    {
        $this->conexion = $conexion ?: Conexion::getConexion();

        $this->id_rol = $_SESSION['rol'] ?? null;
        $this->id_user = $_SESSION['id_user'] ?? null;
        $this->permisos = new Permisos();
        $this->host = Plantilla::getHost();

        $this->opciones = $this->permisos->PermisoOpciones($this->id_user);
        $modulosData = $this->permisos->getPermisosModulos($this->id_user);
        $this->modulos = array_column($modulosData, 'estado', 'id_modulo');
    }

    /**
     * Renderiza el contenedor principal del menú
     */
    public function render()
    {

        return <<<HTML
        <div style="background-color: #eafaf1;" class="offcanvas offcanvas-start" tabindex="-1" id="offcanvasNavbar" data-bs-scroll="true">
            <div class="offcanvas-header text-white d-flex justify-content-between w-100" style="border-bottom: 5px solid #16a085 !important;">
                <h6 class="offcanvas-title mb-0"><strong>MENÚ PRINCIPAL</strong></h6>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <button type="button" class="btn btn-sm btn-outline-light" id="btnPinMenu" title="Anclar menú">
                        <i class="fas fa-thumbtack" id="iconPinMenu"></i>
                    </button>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" id="btnCloseMenu"></button>
                </div>
            </div>
            <div class="offcanvas-body fs-6">
                <ul class="btn-toggle-nav list-unstyled fw-normal">
                    {$this->getMenuContratacion()}
                </ul>
            </div>
        </div>
        HTML;
    }

    /**
     * HELPER: Renderiza una opción de lista <li> verificando permisos
     */
    private function renderSubOption(int $id_opcion, string $icon, string $label, string $relativePath, string $colorClass): string
    {
        if ($this->permisos->PermisosUsuario($this->opciones, $id_opcion, 0) || $this->id_rol == 1) {
            $icono = $this->icono($icon);
            $url = (strpos($relativePath, '.php') !== false)
                ? "{$this->host}/src/{$relativePath}"
                : "{$this->host}/src/{$relativePath}/php/index.php";

            return <<<HTML
        <li>
            <a href="{$url}" class="nav-link {$colorClass} px-1 py-2 sombra">
                {$icono}{$label}
            </a>
        </li>
        HTML;
        }
        return '';
    }

    /**
     * HELPER: Renderiza una opción desplegable <li> con subopciones anidadas
     */
    private function renderSubMenu(string $collapseId, string $icon, string $label, string $colorClass, array $items): string
    {
        $items = implode('', array_filter($items));
        if ($items === '') {
            return '';
        }
        $icono = $this->icono($icon);

        return <<<HTML
        <li>
            <a href="#{$collapseId}" class="nav-link {$colorClass} d-flex align-items-center px-1 py-2 sombra" data-bs-toggle="collapse" aria-expanded="false">
                {$icono}{$label}
                <i class="fas fa-chevron-right fa-xs ms-auto collapse-icon text-muted"></i>
            </a>
            <div class="collapse" id="{$collapseId}">
                <ul class="btn-toggle-nav list-unstyled fw-normal ps-3">
                    {$items}
                </ul>
            </div>
        </li>
        HTML;
    }

    private function icono(string $icon): string
    {
        return $icon === '' ? '' : "<i class=\"{$icon} me-2 fa-fw\"></i> ";
    }

    /**
     * MODULO CONTRATACIÓN (53)
     */
    private function getMenuContratacion(): string
    {
        if (!($this->modulos[53] > 0 || $this->id_rol == 1)) {
            return '';
        }

        if (
            !($this->permisos->PermisosUsuario($this->opciones, 5301, 0) ||
                $this->permisos->PermisosUsuario($this->opciones, 5302, 0) ||
                $this->permisos->PermisosUsuario($this->opciones, 5303, 0) ||
                $this->permisos->PermisosUsuario($this->opciones, 5305, 0) ||
                $this->permisos->PermisosUsuario($this->opciones, 5306, 0) ||
                $this->permisos->PermisosUsuario($this->opciones, 5307, 0) ||
                $this->permisos->PermisosUsuario($this->opciones, 5399, 0) ||
                $this->id_rol == 1)
        ) {
            return '';
        }

        $cont_configuracion_antigua = $this->renderSubOption(5301, 'fas fa-cogs', 'Configuración', 'contratacion/gestion/lista_tipos.php', 'text-primary');

        $cont_configuracion_nueva = $this->renderSubMenu('configuracion-nueva-collapse', 'fas fa-cogs', 'Configuración *', 'text-secondary', [
            $this->renderSubOption(5301, 'fas fa-map-marked-alt', 'Zonas', 'contratacion/configuracion/zonas/index.php', 'text-secondary'),
            $this->renderSubOption(5301, 'fas fa-sitemap', 'Esquemas', 'contratacion/configuracion/esquemas/index.php', 'text-secondary'),
            $this->renderSubOption(5301, 'fas fa-balance-scale', 'Modalidades de Contratación Pública', 'contratacion/configuracion/modalidades/index.php', 'text-secondary'),
            $this->renderSubOption(5301, 'fas fa-user-tie', 'Perfiles contractuales', 'contratacion/configuracion/perfiles/index.php', 'text-secondary'),
            $this->renderSubMenu('paquete-documental-collapse', 'fas fa-folder-open', 'Paquete Documental', 'text-secondary', [
                $this->renderSubOption(5301, 'fas fa-layer-group', 'Fases', 'contratacion/configuracion/fases/index.php', 'text-secondary'),
                $this->renderSubOption(5301, 'fas fa-file-alt', 'Documentos', 'contratacion/configuracion/documentos/index.php', 'text-secondary'),
                $this->renderSubOption(5301, 'fas fa-tags', 'Categorías de variables', 'contratacion/configuracion/categorias/index.php', 'text-secondary'),
                $this->renderSubOption(5301, 'fas fa-code', 'Variables de plantilla', 'contratacion/configuracion/variables/index.php', 'text-secondary'),
            ]),
            $this->renderSubMenu('novedades-cierre-collapse', 'fas fa-exchange-alt', 'Novedades y cierre', 'text-secondary', [
                $this->renderSubOption(5301, 'fas fa-exchange-alt', 'Tipos de novedad', 'contratacion/configuracion/tiposnovedad/index.php', 'text-secondary'),
                $this->renderSubOption(5301, 'fas fa-flag-checkered', 'Tipos de cierre', 'contratacion/configuracion/tiposcierre/index.php', 'text-secondary'),
            ]),
        ]);
        $cont_precontratacion = $this->renderSubMenu('precontratacion-collapse', 'far fa-folder-open', 'Precontratación *', 'text-secondary', [
            $this->renderSubOption(5302, 'fas fa-folder-open', 'Expedientes', 'contratacion/precontratacion/expedientes/index.php', 'text-secondary'),
        ]);
        $cont_contratacion = $this->renderSubOption(5305, 'far fa-file-alt', 'Contratación *', 'contratacion/contratacion/bandeja/index.php', 'text-secondary');
        $cont_ejecucion = $this->renderSubOption(5306, 'far fa-play-circle', 'Ejecución *', 'contratacion/ejecucion/bandeja/index.php', 'text-secondary');
        $cont_postcontratacion = $this->renderSubOption(5307, 'fas fa-clipboard-check', 'Postcontratación *', 'contratacion/postcontratacion/bandeja/index.php', 'text-secondary');

        $cont_compras = $this->renderSubOption(5302, 'fas fa-shopping-bag', 'Compras', 'contratacion/adquisiciones/lista_adquisiciones.php', 'text-success');
        $cont_no_obligados = $this->renderSubOption(5303, 'fas fa-ticket-alt', 'No obligados', 'contratacion/no_obligados/listar_facturas.php', 'text-info');

        $cont_personalizados = '';
        if ($this->permisos->PermisosUsuario($this->opciones, 5399, 0) || $this->id_rol == 1) {
            $cont_personalizados = <<<HTML
            <li>
                <a href="javascript:void(0)" class="nav-link text-muted px-1 py-2 sombra opcion_personalizado" txt_id_opcion="5399">
                    <i class="fas fa-cogs me-2 fa-fw"></i> Inf. Personalizados
                </a>
            </li>
        HTML;
        }

        return
            <<<HTML
                <li>
                    <a href="#contratacion-collapse" class="nav-link d-flex justify-content-between align-items-center px-2 py-2 sombra" data-bs-toggle="collapse" aria-expanded="false">
                        <span class="d-flex align-items-center">
                            <div class="menu-icon-wrapper gradient-contratacion">
                                <i class="fas fa-file-signature"></i>
                            </div>
                            <span class="menu-text">Contratación</span>
                        </span>
                        <i class="fas fa-chevron-right fa-xs ms-auto collapse-icon text-muted"></i> 
                    </a>
                    <div class="collapse shadow rounded-3" id="contratacion-collapse">
                        <ul class="btn-toggle-nav list-unstyled fw-normal pb-1 pt-2 small ps-4 pe-3">
                            {$cont_configuracion_antigua}
                            {$cont_configuracion_nueva}
                            {$cont_precontratacion}
                            {$cont_contratacion}
                            {$cont_ejecucion}
                            {$cont_postcontratacion}
                            {$cont_compras}
                            {$cont_no_obligados}
                            {$cont_personalizados}
                        </ul>
                    </div>
                </li>
            HTML;
    }
}

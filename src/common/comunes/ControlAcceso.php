<?php

declare(strict_types=1);

namespace Src\Common\Comunes;

use Config\Clases\Plantilla;
use Config\Clases\Sesion;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Common\Php\Clases\Permisos;
use Throwable;

class ControlAcceso
{
    /** @var int */
    private $rolAdministrador = 1;
    /** @var Permisos|null */
    private $permisos;
    /** @var array|null */
    private $opciones;

    public function puede(int $opcion, int $tipo): bool
    {
        if ((int) Sesion::Rol() === $this->rolAdministrador) {
            return true;
        }

        if ($this->permisos === null) {
            $this->permisos = new Permisos();
            $this->opciones = $this->permisos->PermisoOpciones((int) Sesion::IdUser());
        }

        return $this->permisos->PermisosUsuario($this->opciones, $opcion, $tipo);
    }

    public function registrarDenegado(int $opcion, int $tipo, string $accion): void
    {
        try {
            (new LogEventosManager())->advertencia(
                'Control de acceso',
                $accion,
                "Acceso denegado a {$this->recurso()} (opción {$opcion}, permiso {$tipo})."
            );
        } catch (Throwable $e) {
            error_log('ControlAcceso: ' . $e->getMessage());
        }
    }

    public function exigirConsulta(int $opcion): void
    {
        if ($this->puede($opcion, 1)) {
            return;
        }

        $this->registrarDenegado($opcion, 1, 'vista');

        $contenido = '<div class="card w-100">'
            . '<div class="card-header bg-sofia text-white"><b>SIN PERMISO</b></div>'
            . '<div class="card-body p-4 bg-wiev text-center">'
            . '<div class="mb-2"><i class="fas fa-lock fa-3x text-secondary"></i></div>'
            . '<h5 class="fw-bold">No tiene permiso para acceder a esta sección</h5>'
            . '<p class="text-muted mb-0">Si la necesita para su trabajo, solicite el acceso al administrador del sistema.</p>'
            . '</div></div>';

        http_response_code(403);
        $plantilla = new Plantilla($contenido, 2);
        echo $plantilla->render();
        exit;
    }

    private function recurso(): string
    {
        return (string) ($_SERVER['SCRIPT_NAME'] ?? '');
    }
}

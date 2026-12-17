<?php

declare(strict_types=1);

namespace Src\Contratacion\Configuracion\Paquetes\Manager;

use Config\Clases\Sesion;
use PDO;
use Src\Common\Comunes\Respuesta;
use Src\Common\Log\Manager\LogEventosManager;
use Src\Contratacion\Configuracion\Esquemas\Repositorio\EsquemasRepositorio;
use Src\Contratacion\Configuracion\Modalidades\Repositorio\ModalidadesRepositorio;
use Throwable;

class ContextoModalidad
{
    /** @var string */
    private $modulo = 'Contexto de modalidad';
    /** @var string */
    private $mensajeError = 'No fue posible completar la operación. Contacte al administrador.';

    /** @var ModalidadesRepositorio */
    private $modalidades;
    /** @var EsquemasRepositorio */
    private $esquemas;
    /** @var LogEventosManager */
    private $logger;

    public function __construct(PDO $conexion)
    {
        $this->modalidades = new ModalidadesRepositorio($conexion);
        $this->esquemas    = new EsquemasRepositorio($conexion);
        $this->logger      = new LogEventosManager($conexion);
    }

    public function resolver(array $datos, Respuesta $respuesta): ?array
    {
        try {
            $esquema = $this->esquemas->obtenerPorId((int) ($datos['id_esquema'] ?? 0));

            if ($esquema === null || (int) $esquema['id_vigencia'] !== (int) Sesion::IdVigencia()) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('El esquema no existe en la vigencia seleccionada.');
                return null;
            }

            $modalidad = $this->modalidades->obtenerPorId((int) ($datos['id_modalidad'] ?? 0), (int) $esquema['id']);
            if ($modalidad === null) {
                $respuesta->setSuccess(false);
                $respuesta->setMensaje('La modalidad no existe en el esquema seleccionado.');
                return null;
            }

            $activa = (int) $modalidad['estado'] === 1 && (int) $esquema['estado'] === 1;

            return [
                'id'        => (int) $modalidad['id'],
                'codigo'    => (string) $modalidad['codigo'],
                'nombre'    => (string) $modalidad['nombre'],
                'estado'    => $activa ? 1 : 0,
                'esquema'   => $esquema['codigo'] . ' - ' . $esquema['nombre'],
                'vigencia'  => (string) $esquema['vigencia'],
            ];
        } catch (Throwable $e) {
            $respuesta->setSuccess(false);
            $respuesta->setMensaje($this->mensajeError);
            $this->logger->error($this->modulo, 'resolver', $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());

            return null;
        }
    }
}

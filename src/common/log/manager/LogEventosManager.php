<?php

declare(strict_types=1);

namespace Src\Common\Log\Manager;

use Config\Clases\Conexion;
use Config\Clases\Sesion;
use PDO;
use Src\Common\Log\Repositorio\LogEventosRepositorio;
use Throwable;

class LogEventosManager
{
    /** @var int */
    private $maxTexto = 100;
    /** @var PDO|null */
    private $conexion;
    /** @var LogEventosRepositorio|null */
    private $repositorio;

    public function __construct(?PDO $conexion = null)
    {
        $this->conexion = $conexion;
    }

    public function info(string $modulo, string $accion, string $evento): void
    {
        $this->registrar('INFO', $modulo, $accion, $evento);
    }

    public function advertencia(string $modulo, string $accion, string $evento): void
    {
        $this->registrar('ADVERTENCIA', $modulo, $accion, $evento);
    }

    public function error(string $modulo, string $accion, string $evento): void
    {
        $this->registrar('ERROR', $modulo, $accion, $evento);
    }

    private function registrar(string $nivel, string $modulo, string $accion, string $evento): void
    {
        $modulo = $this->limpiar($modulo);
        $accion = $this->limpiar($accion);
        $evento = $this->limpiar($evento);

        try {
            $idUsuario = (int) Sesion::IdUser();

            $this->repositorio()->insertar([
                'nivel'      => $nivel,
                'modulo'     => mb_substr($modulo, 0, $this->maxTexto),
                'accion'     => $accion !== '' ? mb_substr($accion, 0, $this->maxTexto) : null,
                'evento'     => $evento,
                'id_usuario' => $idUsuario > 0 ? $idUsuario : null,
                'usuario'    => mb_substr((string) (Sesion::User() ?: 'Sistema'), 0, $this->maxTexto),
                'ip'         => (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'),
            ]);
        } catch (Throwable $e) {
            error_log("LogEventosManager: {$e->getMessage()} | [{$nivel}] {$modulo}/{$accion}: {$evento}");
        }
    }

    private function limpiar(string $texto): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $texto));
    }

    private function repositorio(): LogEventosRepositorio
    {
        if ($this->repositorio === null) {
            $this->repositorio = new LogEventosRepositorio($this->conexion ?: Conexion::getConexion());
        }

        return $this->repositorio;
    }
}

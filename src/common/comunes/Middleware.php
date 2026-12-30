<?php

declare(strict_types=1);

namespace Src\Common\Comunes;

class Middleware
{
    public function __construct()
    {
        $this->iniciarSesion();
    }

    public function verificarSesion(): void
    {
        if (empty($_SESSION['user'])) {
            $this->bloquear('Sesión no iniciada o expirada. Por favor inicie sesión nuevamente.', 401);
        }
    }

    public function validarMetodo(string $metodoEsperado = 'POST'): void
    {
        $metodo = $_SERVER['REQUEST_METHOD'] ?? '';
        if ($metodo !== strtoupper($metodoEsperado)) {
            $this->bloquear("Método {$metodo} no permitido.", 405);
        }
    }

    public function validarOrigen(): void
    {
        $origen = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($origen !== 'xmlhttprequest') {
            $this->bloquear('Acceso no autorizado.', 403);
        }
    }

    public function generarTokenCsrf(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['csrf_token'];
    }

    public function validarTokenCsrf(): void
    {
        $tokenSesion   = (string) ($_SESSION['csrf_token'] ?? '');
        $tokenRecibido = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));

        if ($tokenSesion === '' || $tokenRecibido === '' || !hash_equals($tokenSesion, $tokenRecibido)) {
            $this->bloquear('Token de seguridad inválido o expirado. Recargue la página e intente de nuevo.', 403);
        }
    }

    public function verificarPermiso(int $opcion, int $tipo): void
    {
        $acceso = new ControlAcceso();

        if (!$acceso->puede($opcion, $tipo)) {
            $acceso->registrarDenegado($opcion, $tipo, 'accion');
            $this->bloquear('No tiene permiso para realizar esta acción.', 403);
        }
    }

    public function controlarFuerzaBruta(int $maximo = 20, int $ventanaSegundos = 10): void
    {
        $ahora     = microtime(true);
        $recientes = array_filter(
            (array) ($_SESSION['peticiones_recientes'] ?? []),
            function ($momento) use ($ahora, $ventanaSegundos): bool {
                return ($ahora - (float) $momento) < $ventanaSegundos;
            }
        );

        if (count($recientes) >= $maximo) {
            $_SESSION['peticiones_recientes'] = array_values($recientes);
            $this->bloquear('Demasiadas peticiones. Intente de nuevo en un momento.', 429);
        }

        $recientes[] = $ahora;
        $_SESSION['peticiones_recientes'] = array_values($recientes);
    }

    public function obtenerPeticion(): array
    {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');

        if (strpos($contentType, 'application/json') !== false) {
            $datos = json_decode((string) file_get_contents('php://input'), true);
            if (!is_array($datos)) {
                $this->bloquear('JSON inválido o cuerpo vacío.', 400);
            }
        } else {
            $datos = $_POST;
        }

        if (empty($datos)) {
            $this->bloquear('Cuerpo de la petición vacío.', 400);
        }

        return $this->limpiar($datos);
    }

    private function iniciarSesion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    /**
     * @param mixed $dato
     * @return mixed
     */
    private function limpiar($dato)
    {
        if (is_array($dato)) {
            return array_map([$this, 'limpiar'], $dato);
        }

        return is_string($dato) ? trim($dato) : $dato;
    }

    private function bloquear(string $mensaje, int $codigo): void
    {
        $respuesta = new Respuesta();
        $respuesta->setSuccess(false);
        $respuesta->setMensaje($mensaje);

        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            $respuesta->toArray() + ['error_seguridad' => true],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        exit;
    }
}

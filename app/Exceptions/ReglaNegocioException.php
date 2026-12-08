<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Una operación no se puede hacer por una regla del negocio (stock insuficiente,
 * producto inactivo...). Su mensaje está pensado para el usuario y se le muestra tal cual.
 * Cualquier otra excepción es un error técnico: se registra en el log y el usuario ve
 * un mensaje genérico (sin detalles internos como SQL o rutas de archivos).
 */
class ReglaNegocioException extends RuntimeException
{
}

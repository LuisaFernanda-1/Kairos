<?php

namespace App\Models\Concerns;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;

/**
 * Registra en la tabla `auditorias` cada creación, actualización y eliminación del modelo.
 *
 * Solo aplica a operaciones hechas a través del modelo ($modelo->save(), ->delete()...).
 * Las operaciones masivas sobre consultas (Modelo::where(...)->delete()) no disparan
 * eventos de Eloquent y por lo tanto no quedan auditadas.
 */
trait Auditable
{
    /** Campos que nunca se guardan en la bitácora, además de los $hidden del modelo. */
    protected static array $auditoriaExcluidos = ['created_at', 'updated_at', 'password', 'remember_token'];

    public static function bootAuditable(): void
    {
        static::created(function (Model $modelo) {
            Auditoria::registrar('creado', $modelo, null, $modelo->auditoriaFiltrar($modelo->getAttributes()));
        });

        static::updated(function (Model $modelo) {
            $nuevos = $modelo->auditoriaFiltrar($modelo->getChanges());
            $anteriores = array_intersect_key($modelo->getRawOriginal(), $nuevos);

            // Deja constancia del cambio de contraseña sin guardar el hash.
            if (array_key_exists('password', $modelo->getChanges())) {
                $anteriores['password'] = '********';
                $nuevos['password'] = '(modificada)';
            }

            if ($nuevos === []) {
                return;
            }

            Auditoria::registrar('actualizado', $modelo, $anteriores, $nuevos);
        });

        static::deleted(function (Model $modelo) {
            Auditoria::registrar('eliminado', $modelo, $modelo->auditoriaFiltrar($modelo->getRawOriginal()));
        });
    }

    public function auditoriaFiltrar(array $valores): array
    {
        $excluidos = array_merge(static::$auditoriaExcluidos, $this->getHidden());

        return array_diff_key($valores, array_flip($excluidos));
    }
}

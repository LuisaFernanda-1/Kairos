<?php

namespace App\Console\Commands;

use App\Models\Auditoria;
use Illuminate\Console\Command;

class DepurarAuditoria extends Command
{
    protected $signature = 'auditoria:depurar
                            {--dias= : Días a conservar (por defecto config kairos.auditoria_retencion_dias)}
                            {--force : No pedir confirmación}';

    protected $description = 'Elimina los registros de auditoría más antiguos que el período de retención';

    public function handle(): int
    {
        $dias = (int) ($this->option('dias') ?? config('kairos.auditoria_retencion_dias'));

        if ($dias < 30) {
            $this->error('El período de retención mínimo es de 30 días.');

            return self::FAILURE;
        }

        $limite = now()->subDays($dias);
        $consulta = Auditoria::where('created_at', '<', $limite);
        $total = $consulta->count();

        if ($total === 0) {
            $this->info("No hay registros de auditoría anteriores a {$limite->format('d/m/Y')}.");

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Se eliminarán {$total} registros anteriores a {$limite->format('d/m/Y')}. ¿Continuar?")) {
            return self::SUCCESS;
        }

        // Borrado masivo a propósito: no dispara el bloqueo de eliminación del modelo.
        $consulta->delete();

        $this->info("Se eliminaron {$total} registros de auditoría.");

        return self::SUCCESS;
    }
}

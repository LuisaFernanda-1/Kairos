<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Regenera kairos_limpia.sql (instalación sin consola): crea una base temporal en el
 * mismo servidor MySQL, corre todas las migraciones y el seeder (solo el administrador,
 * con contraseña temporal aleatoria) y la exporta con mysqldump. La base temporal se borra.
 * No toca la base de datos configurada en .env.
 */
class ExportarSqlLimpio extends Command
{
    protected $signature = 'kairos:exportar-sql-limpio
                            {--ruta=kairos_limpia.sql : Archivo de salida, relativo a la raíz del proyecto}
                            {--base=kairos_sql_limpio_tmp : Nombre de la base temporal}
                            {--mysqldump= : Ruta de mysqldump (por defecto KAIROS_MYSQLDUMP, el PATH o XAMPP)}';

    protected $description = 'Regenera kairos_limpia.sql con todas las migraciones y solo el usuario administrador';

    public function handle(): int
    {
        $origen = config('database.default');
        $conf = config("database.connections.$origen");

        if (($conf['driver'] ?? null) !== 'mysql' && ($conf['driver'] ?? null) !== 'mariadb') {
            $this->error('Este comando necesita una conexión MySQL/MariaDB (la actual es '.($conf['driver'] ?? '?').').');

            return self::FAILURE;
        }

        $base = (string) $this->option('base');
        if (! preg_match('/^[A-Za-z0-9_]+$/', $base) || $base === $conf['database']) {
            $this->error('Nombre de base temporal inválido: debe ser distinto de la base de .env y solo letras, números y _.');

            return self::FAILURE;
        }

        $mysqldump = $this->rutaMysqldump();
        if (! $mysqldump) {
            $this->error('No se encontró mysqldump. Indique la ruta con --mysqldump o KAIROS_MYSQLDUMP en .env.');

            return self::FAILURE;
        }

        $ruta = base_path((string) $this->option('ruta'));
        $temporal = $ruta.'.tmp';

        DB::connection($origen)->statement("DROP DATABASE IF EXISTS `$base`");
        DB::connection($origen)->statement("CREATE DATABASE `$base` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        try {
            Config::set('database.connections.exportacion_limpia', array_merge($conf, ['database' => $base]));

            $this->info("Migrando la base temporal `$base`...");
            Artisan::call('migrate', ['--database' => 'exportacion_limpia', '--force' => true]);

            $this->info('Creando el administrador...');
            Artisan::call('db:seed', ['--database' => 'exportacion_limpia', '--force' => true], $this->output);

            // La base sale limpia: sin la auditoría que generó la creación del administrador.
            DB::connection('exportacion_limpia')->table('auditorias')->truncate();

            $this->info('Exportando con mysqldump...');
            $proceso = new Process([
                $mysqldump, '--host='.$conf['host'], '--port='.$conf['port'], '--user='.$conf['username'],
                '--single-transaction', '--routines', '--triggers', '--skip-dump-date',
                '--default-character-set=utf8mb4', '--result-file='.$temporal, $base,
            ], null, ['MYSQL_PWD' => (string) $conf['password']]);
            $proceso->setTimeout(300)->run();

            if (! $proceso->isSuccessful()) {
                @unlink($temporal);
                $this->error('mysqldump falló: '.trim($proceso->getErrorOutput()));

                return self::FAILURE;
            }

            rename($temporal, $ruta);
        } finally {
            DB::connection($origen)->statement("DROP DATABASE IF EXISTS `$base`");
            DB::purge('exportacion_limpia');
        }

        $this->newLine();
        $this->info('Listo: '.$ruta);
        $this->warn('Entregue la contraseña temporal de arriba solo a quien instale el sistema.');
        $this->warn('Kairos obliga a cambiarla en el primer ingreso.');

        return self::SUCCESS;
    }

    private function rutaMysqldump(): ?string
    {
        $candidatas = array_filter([
            $this->option('mysqldump'),
            config('kairos.mysqldump'),
            (new ExecutableFinder)->find('mysqldump'),
            'C:/xampp/mysql/bin/mysqldump.exe',
        ]);

        foreach ($candidatas as $ruta) {
            if (is_file($ruta) && is_executable($ruta)) {
                return $ruta;
            }
        }

        return null;
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;

class RespaldoBaseDatos
{
    public function generar(string $destino, int $timeout): string
    {
        $config = DB::connection()->getConfig();
        $connection = [
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
        ];

        if (in_array($config['driver'], ['mysql', 'mariadb'], true)) {
            $extension = 'sql';
            $command = [
                'mariadb-dump', ...$connection, '--single-transaction', '--quick',
                '--skip-lock-tables', '--skip-triggers', '--no-tablespaces', '--result-file='.$destino,
            ];
            $ca = $config['options'][\Pdo\Mysql::ATTR_SSL_CA] ?? null;
            if ($ca) {
                $command[] = '--ssl-ca='.$ca;
                $command[] = '--ssl-verify-server-cert';
            }
            $command[] = '--';
            $command[] = $config['database'];
            $environment = ['MYSQL_PWD' => (string) $config['password']];
        } elseif ($config['driver'] === 'pgsql') {
            $extension = 'dump';
            $command = [
                'pg_dump', '--no-password', '--format=custom',
                '--host='.$config['host'], '--port='.$config['port'],
                '--username='.$config['username'], '--dbname='.$config['database'],
                '--file='.$destino,
            ];
            $environment = [
                'PGPASSWORD' => (string) $config['password'],
                'PGSSLMODE' => $config['sslmode'] ?? 'prefer',
            ];
        } else {
            throw new RuntimeException('Motor de base de datos incompatible con el respaldo.');
        }

        $dump = new Process($command, null, $environment, null, $timeout);
        if ($dump->run() !== 0) {
            if ($extension === 'sql' && str_contains($dump->getErrorOutput(), 'SAVEPOINT sp does not exist (1305)')) {
                $this->exportarTablas(DB::connection()->getPdo(), $destino);
                return $extension;
            }
            $redactions = array_filter([
                (string) $config['password'], (string) $config['username'],
                (string) $config['host'], (string) $config['database'],
            ], fn (string $value) => $value !== '');
            $detail = str_replace($redactions, '[oculto]', trim($dump->getErrorOutput()));
            throw new RuntimeException('El cliente de respaldo falló ('.$dump->getExitCode().'): '.substr($detail, 0, 500));
        }

        return $extension;
    }

    private function exportarTablas(PDO $pdo, string $destino): void
    {
        $file = fopen($destino, 'wb');
        if ($file === false) {
            throw new RuntimeException('No se pudo abrir el archivo de respaldo.');
        }
        $write = static function (string $sql) use ($file): void {
            if (fwrite($file, $sql) !== strlen($sql)) {
                throw new RuntimeException('No se pudo escribir el respaldo completo.');
            }
        };
        $identifier = static fn (string $name): string => chr(96).str_replace(chr(96), str_repeat(chr(96), 2), $name).chr(96);

        try {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->beginTransaction();
            $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
            $write("-- Respaldo de tablas de Capacitaciones ITCHA\nSET NAMES utf8mb4;\nSET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS=0;\n");
            foreach ($tables as $name) {
                $table = $identifier($name);
                $schema = $pdo->query('SHOW CREATE TABLE '.$table)->fetch(PDO::FETCH_NUM);
                if (!$schema) {
                    throw new RuntimeException('No se pudo obtener la estructura de una tabla.');
                }
                $write("\n".$schema[1].";\n");
                $statement = $pdo->query('SELECT * FROM '.$table);
                while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
                    $columns = implode(', ', array_map($identifier, array_keys($row)));
                    $values = array_map(
                        static fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value),
                        array_values($row)
                    );
                    $write('INSERT INTO '.$table.' ('.$columns.') VALUES ('.implode(', ', $values).");\n");
                }
                $statement->closeCursor();
            }
            $write("SET FOREIGN_KEY_CHECKS=1;\nSET SQL_MODE=@OLD_SQL_MODE;\n");
            $pdo->commit();
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            fclose($file);
        }
    }
}

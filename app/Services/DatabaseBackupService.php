<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Illuminate\Support\Str;

class DatabaseBackupService
{
    public function create(): array
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            $path = DB::connection()->getDatabaseName();
            $target = $path === ':memory:'
                ? DB::connection()->getPdo()
                : new \PDO('sqlite:'.$path, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            if ($path !== ':memory:' && !is_file($path)) {
                throw new RuntimeException('The configured SQLite database file could not be found.');
            }
            $content = '';
            $tables = $target->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_ASSOC);
            foreach ($tables as $table) {
                $content .= "\n".$table['sql'].";\n";
                $name = '"'.str_replace('"', '""', $table['name']).'"';
                $rows = $target->query("SELECT * FROM $name")->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $columns = array_map(fn($column) => '"'.str_replace('"', '""', $column).'"', array_keys($row));
                    $values = array_map(fn($value) => $value === null ? 'NULL' : $target->quote((string) $value), array_values($row));
                    $content .= 'INSERT INTO '.$name.' ('.implode(', ', $columns).') VALUES ('.implode(', ', $values).');'."\n";
                }
            }
            return ['filename' => 'factory-backup-'.now()->format('Y-m-d-His').'.sql', 'content' => "-- Factory database backup\n-- Created: ".now()->toDateTimeString()."\n".$content];
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            return $this->createMysqlBackup();
        }

        throw new RuntimeException('Backup download is currently supported for MySQL, MariaDB, and file-based SQLite databases.');
    }

    private function createMysqlBackup(): array
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $database = $connection->getDatabaseName();
        $quote = fn($name) => '`'.str_replace('`', '``', $name).'`';
        $output = "-- Factory database backup\n-- Created: ".now()->toDateTimeString()."\nSET FOREIGN_KEY_CHECKS=0;\n";
        $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(\PDO::FETCH_NUM);
        foreach ($tables as $row) {
            $table = $row[0];
            $create = $pdo->query('SHOW CREATE TABLE '.$quote($table))->fetch(\PDO::FETCH_NUM)[1];
            $output .= "\nDROP TABLE IF EXISTS ".$quote($table).";\n".$create.";\n";
            $columns = $pdo->query('SHOW COLUMNS FROM '.$quote($table))->fetchAll(\PDO::FETCH_ASSOC);
            $columnNames = array_map(fn($column) => $quote($column['Field']), $columns);
            $statement = $pdo->query('SELECT * FROM '.$quote($table));
            while ($values = $statement->fetch(\PDO::FETCH_NUM)) {
                $encoded = array_map(fn($value) => $value === null ? 'NULL' : $pdo->quote((string) $value), $values);
                $output .= 'INSERT INTO '.$quote($table).' ('.implode(', ', $columnNames).') VALUES ('.implode(', ', $encoded).');'."\n";
            }
        }
        $output .= "\nSET FOREIGN_KEY_CHECKS=1;\n";
        return ['filename' => 'factory-backup-'.now()->format('Y-m-d-His').'.sql', 'content' => $output];
    }

    public function storeAutomaticBackup(string $content, string $filename): string
    {
        $path = 'backups/'.$filename;
        if (!Storage::disk('local')->put($path, $content)) {
            throw new RuntimeException('The safety backup could not be written to server storage.');
        }
        return $path;
    }

    public function restore(string $content): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            if (DB::connection()->transactionLevel() > 0) {
                throw new RuntimeException('Restore cannot run inside an active database transaction. Use a normal application session or restore from the database command line.');
            }
            $this->restoreSqlite($content);
            return;
        }
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->restoreMysql($content);
            return;
        }
        throw new RuntimeException('Restore is currently supported for MySQL, MariaDB, and SQLite databases.');
    }

    private function restoreMysql(string $content): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($this->statements($content) as $statement) {
                $trimmed = ltrim($statement);
                if ($trimmed !== '' && !str_starts_with($trimmed, '--')) {
                    $pdo->exec($statement);
                }
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function restoreSqlite(string $content): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec('PRAGMA foreign_keys=OFF');
        try {
            $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $pdo->exec('DROP TABLE IF EXISTS "'.str_replace('"', '""', $table).'"');
            }
            $pdo->exec('VACUUM');
            foreach ($this->statements($content) as $statement) {
                $trimmed = ltrim($statement);
                if ($trimmed !== '' && !str_starts_with($trimmed, '--')) {
                    $pdo->exec($statement);
                }
            }
        } finally {
            $pdo->exec('PRAGMA foreign_keys=ON');
        }
    }

    private function statements(string $sql): array
    {
        $statements = [];
        $current = '';
        $quote = null;
        $length = strlen($sql);
        for ($index = 0; $index < $length; $index++) {
            $char = $sql[$index];
            if ($quote !== null) {
                $current .= $char;
                if ($char === '\\' && $quote === "'" && $index + 1 < $length) {
                    $current .= $sql[++$index];
                } elseif ($char === $quote) {
                    if ($index + 1 < $length && $sql[$index + 1] === $quote) {
                        $current .= $sql[++$index];
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }
            if ($char === '-' && $index + 1 < $length && $sql[$index + 1] === '-' && ($current === '' || ctype_space(substr($current, -1)))) {
                while ($index < $length && $sql[$index] !== "\n" && $sql[$index] !== "\r") {
                    $index++;
                }
                continue;
            }
            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $current .= $char;
            } elseif ($char === ';') {
                if (trim($current) !== '') $statements[] = trim($current);
                $current = '';
            } else {
                $current .= $char;
            }
        }
        if (trim($current) !== '') $statements[] = trim($current);
        return $statements;
    }
}

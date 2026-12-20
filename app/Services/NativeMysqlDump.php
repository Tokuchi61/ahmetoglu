<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class NativeMysqlDump
{
    public function dumpToFile(string $path): void
    {
        $connection = DB::connection();
        if (! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('PHP ile SQL yedeği MySQL veya MariaDB gerektirir.');
        }
        $stream = fopen($path, 'wb');
        if ($stream === false) {
            throw new RuntimeException('SQL yedeği yazılamadı.');
        }
        $write = static function (string $sql) use ($stream): void {
            if (fwrite($stream, $sql) !== strlen($sql)) {
                throw new RuntimeException('SQL yedeği eksik yazıldı.');
            }
        };
        $identifier = static fn (string $name): string => '`'.str_replace('`', '``', $name).'`';
        try {
            $write("-- PHP üzerinden oluşturulan MySQL yedeği\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            $views = [];
            foreach ($connection->select('SHOW FULL TABLES') as $item) {
                [$table, $type] = array_values((array) $item);
                $name = $identifier($table);
                if ($type === 'VIEW') {
                    $views[] = $table;

                    continue;
                }
                $definition = (array) $connection->selectOne('SHOW CREATE TABLE '.$name);
                $write("\nDROP TABLE IF EXISTS ".$name.";\n".$definition['Create Table'].";\n");
                $columns = [];
                $binary = [];
                foreach ($connection->select('SHOW FULL COLUMNS FROM '.$name) as $column) {
                    if (! preg_match('/(?:VIRTUAL|STORED) GENERATED/i', $column->Extra)) {
                        $columns[] = $column->Field;
                        $binary[$column->Field] = preg_match('/^(?:binary|varbinary|tinyblob|blob|mediumblob|longblob|bit)\b/i', $column->Type) === 1;
                    }
                }
                if ($columns === []) {
                    continue;
                }
                $fields = implode(', ', array_map($identifier, $columns));
                $offset = 0;
                do {
                    $rows = $connection->table($table)->select($columns)->offset($offset)->limit(250)->get();
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ((array) $row as $field => $value) {
                            $encoded = "X'".bin2hex((string) $value)."'";
                            $values[] = $value === null ? 'NULL' : ($binary[$field] ? $encoded : 'CONVERT('.$encoded.' USING utf8mb4)');
                        }
                        $write('INSERT INTO '.$name.' ('.$fields.') VALUES ('.implode(', ', $values).");\n");
                    }
                    $offset += 250;
                } while ($rows->count() === 250);
            }
            foreach ($views as $table) {
                $name = $identifier($table);
                $definition = (array) $connection->selectOne('SHOW CREATE VIEW '.$name);
                $write("\nDROP VIEW IF EXISTS ".$name.";\n".$definition['Create View'].";\n");
            }
            foreach ($connection->select('SHOW TRIGGERS') as $trigger) {
                $definition = (array) $connection->selectOne('SHOW CREATE TRIGGER '.$identifier($trigger->Trigger));
                $write("\nDELIMITER ;;\n".$definition['SQL Original Statement'].";;\nDELIMITER ;\n");
            }
            $write("\nSET FOREIGN_KEY_CHECKS=1;\n");
            if (! fflush($stream)) {
                throw new RuntimeException('SQL yedeği tamamlanamadı.');
            }
        } finally {
            fclose($stream);
        }
    }
}

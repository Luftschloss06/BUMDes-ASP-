<?php

namespace App\Console\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Menjalankan berkas SQL resmi (database/mysql/*.sql) lewat koneksi Laravel.
 *
 * Mendukung perintah DELIMITER yang dipakai stored procedure/trigger, serta
 * melewati baris USE dan SET NAMES karena database dan collation koneksi sudah
 * diatur oleh pemanggil.
 */
trait MenjalankanBerkasSql
{
    /**
     * @return list<string>
     */
    protected function splitStatements(string $sql): array
    {
        $sql = preg_replace('/^\s*USE\s+[^;]+;\s*$/mi', '', $sql) ?? $sql;
        $sql = preg_replace('/^\s*SET\s+NAMES\s+[^;]+;\s*$/mi', '', $sql) ?? $sql;

        $delimiter = ';';
        $buffer = '';
        $statements = [];

        foreach (preg_split('/\R/', $sql) ?: [] as $line) {
            if (preg_match('/^\s*DELIMITER\s+(\S+)\s*$/i', $line, $m)) {
                $delimiter = $m[1];
                continue;
            }

            $buffer .= $line."\n";

            if (str_ends_with(rtrim($line), $delimiter)) {
                $statement = trim($buffer);
                $statement = rtrim(substr($statement, 0, -strlen($delimiter)));

                if ($statement !== '') {
                    $statements[] = $statement;
                }

                $buffer = '';
            }
        }

        if (trim($buffer) !== '') {
            $statements[] = trim($buffer);
        }

        return $statements;
    }

    /**
     * Jalankan semua statement pada satu berkas SQL.
     *
     * @return int Jumlah statement yang dijalankan
     */
    protected function jalankanBerkasSql(string $path): int
    {
        $statements = $this->splitStatements((string) file_get_contents($path));

        foreach ($statements as $statement) {
            DB::unprepared($statement);
        }

        return count($statements);
    }
}

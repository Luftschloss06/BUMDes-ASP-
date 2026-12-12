<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Membuat ulang stored procedure dengan collation eksplisit.
 *
 * Parameter dan variabel lokal stored procedure mewarisi collation DEFAULT
 * DATABASE saat procedure dibuat. Pada MySQL 8 (misalnya layanan Railway),
 * default database bisa utf8mb4_0900_ai_ci sehingga perbandingan dengan kolom
 * tabel yang utf8mb4_unicode_ci gagal dengan error 1267 "Illegal mix of
 * collations". Perintah ini menjalankan ulang 07_stored_procedure.sql tanpa
 * menghapus data.
 */
class PerbaikiCollation extends Command
{
    protected $signature = 'db:perbaiki-collation
                            {--force : Jalankan tanpa konfirmasi}
                            {--soft : Jangan gagalkan deployment bila perbaikan tidak bisa dijalankan}';

    protected $description = 'Buat ulang stored procedure dengan collation utf8mb4_unicode_ci (perbaikan error 1267)';

    public function handle(): int
    {
        $database = DB::getDatabaseName();
        $this->info("Database: {$database}");

        if (! $this->option('force') && ! $this->confirm('Buat ulang seluruh stored procedure sekarang?', true)) {
            return self::FAILURE;
        }

        $path = database_path('mysql/07_stored_procedure.sql');

        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        try {
            if (! Schema::hasTable('bumdes')) {
                $this->warn('Tabel bumdes belum ada; skema database belum diimpor. Perbaikan dilewati.');

                return self::SUCCESS;
            }

            DB::statement('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

            $statements = $this->splitStatements((string) file_get_contents($path));

            if ($statements === []) {
                $this->error('Tidak ada statement yang bisa dijalankan.');

                return self::FAILURE;
            }

            foreach ($statements as $statement) {
                DB::unprepared($statement);
            }

            $this->line(count($statements).' statement procedure dijalankan.');
        } catch (Throwable $e) {
            if ($this->option('soft')) {
                $this->warn('Perbaikan collation gagal, deployment tetap dilanjutkan: '.$e->getMessage());

                return self::SUCCESS;
            }

            $this->error('Gagal memperbaiki collation: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->tampilkanVerifikasi($database);
        $this->info('Selesai. Stored procedure sudah memakai collation utf8mb4_unicode_ci.');

        return self::SUCCESS;
    }

    /**
     * Pisahkan berkas SQL menjadi statement, dengan dukungan perintah DELIMITER.
     *
     * @return list<string>
     */
    private function splitStatements(string $sql): array
    {
        // USE dan SET NAMES dilewati karena koneksi Laravel sudah menunjuk
        // database yang benar dan collation koneksi diatur di handle().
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

    private function tampilkanVerifikasi(string $database): void
    {
        $collation = DB::table('information_schema.SCHEMATA')
            ->where('SCHEMA_NAME', $database)
            ->value('DEFAULT_COLLATION_NAME');

        $params = DB::table('information_schema.PARAMETERS')
            ->where('SPECIFIC_SCHEMA', $database)
            ->where('PARAMETER_MODE', 'IN')
            ->whereNotNull('CHARACTER_SET_NAME')
            ->orderBy('SPECIFIC_NAME')
            ->orderBy('ORDINAL_POSITION')
            ->get(['SPECIFIC_NAME', 'PARAMETER_NAME', 'COLLATION_NAME']);

        $this->line("Default collation database: {$collation}");
        $this->table(
            ['Procedure', 'Parameter', 'Collation'],
            $params->map(fn ($row) => [
                $row->SPECIFIC_NAME,
                $row->PARAMETER_NAME,
                $row->COLLATION_NAME,
            ])->all()
        );
    }
}

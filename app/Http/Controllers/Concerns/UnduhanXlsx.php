<?php

namespace App\Http\Controllers\Concerns;

use App\Support\XlsxWriter;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Membantu controller mengirim berkas Excel (.xlsx) hasil XlsxWriter.
 */
trait UnduhanXlsx
{
    /**
     * Apakah server bisa membuat berkas .xlsx (butuh ekstensi zip).
     */
    protected function bisaUnduhXlsx(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * Simpan workbook ke berkas sementara lalu kirim sebagai unduhan.
     */
    protected function unduhXlsx(XlsxWriter $writer, string $filename): BinaryFileResponse
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_ekspor_');

        if ($tempPath === false) {
            throw new RuntimeException('Gagal menyiapkan berkas sementara untuk ekspor Excel.');
        }

        $writer->save($tempPath);

        return response()
            ->download($tempPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }
}

<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Penulis berkas Excel OpenXML (.xlsx) minimal tanpa dependensi eksternal.
 *
 * Dipakai modul laporan agar hasil unduhan langsung berbentuk tabel Excel
 * (kolom terpisah, angka numerik, dan baris judul), bukan CSV mentah.
 * Setiap sel dapat memakai gaya bawaan melalui konstanta STYLE_*.
 */
class XlsxWriter
{
    public const STYLE_TEXT = 0;

    public const STYLE_TITLE = 1;

    public const STYLE_META_LABEL = 2;

    public const STYLE_META_VALUE = 3;

    public const STYLE_HEADER = 4;

    public const STYLE_SECTION = 5;

    public const STYLE_CELL = 6;

    public const STYLE_NUMBER = 7;

    public const STYLE_TOTAL_LABEL = 8;

    public const STYLE_TOTAL_NUMBER = 9;

    private const STYLE_COUNT = 10;

    /** @var list<list<array{v: string|int|float, s: int}>> */
    private array $rows = [];

    /** @var list<string> */
    private array $merges = [];

    /** @var list<float> */
    private array $widths = [];

    public function __construct(private string $sheetName = 'Sheet1')
    {
        $this->sheetName = $this->sanitizeSheetName($sheetName);
    }

    /**
     * Atur lebar kolom berurutan mulai kolom A.
     *
     * @param  list<float|int>  $widths
     */
    public function setWidths(array $widths): self
    {
        $this->widths = array_map(fn ($width) => (float) $width, $widths);

        return $this;
    }

    /**
     * Tambahkan satu baris.
     *
     * Setiap sel berupa nilai skalar (teks/angka) atau array
     * ['v' => nilai, 's' => XlsxWriter::STYLE_*].
     *
     * @param  list<mixed>  $cells
     */
    public function addRow(array $cells): self
    {
        $row = [];

        foreach ($cells as $cell) {
            if (is_array($cell)) {
                $row[] = [
                    'v' => $cell['v'] ?? '',
                    's' => (int) ($cell['s'] ?? self::STYLE_TEXT),
                ];

                continue;
            }

            $row[] = [
                'v' => $cell,
                's' => is_int($cell) || is_float($cell) ? self::STYLE_NUMBER : self::STYLE_TEXT,
            ];
        }

        $this->rows[] = $row;

        return $this;
    }

    /**
     * Tambahkan baris kosong.
     */
    public function addEmptyRow(): self
    {
        $this->rows[] = [['v' => '', 's' => self::STYLE_TEXT]];

        return $this;
    }

    /**
     * Baris judul laporan yang digabung selebar jumlah kolom.
     */
    public function addTitleRow(string $title, int $columns): self
    {
        $columns = max(1, $columns);
        $rowNumber = count($this->rows) + 1;
        $cells = [];

        for ($index = 0; $index < $columns; $index++) {
            $cells[] = ['v' => $index === 0 ? $title : '', 's' => self::STYLE_TITLE];
        }

        $this->rows[] = $cells;

        if ($columns > 1) {
            $this->merges[] = 'A'.$rowNumber.':'.$this->columnLetter($columns - 1).$rowNumber;
        }

        return $this;
    }

    /**
     * Baris identitas laporan: label di kolom A, nilai digabung B hingga akhir.
     */
    public function addMetaRow(string $label, string $value, int $columns): self
    {
        $columns = max(2, $columns);
        $rowNumber = count($this->rows) + 1;
        $cells = [['v' => $label, 's' => self::STYLE_META_LABEL]];

        for ($index = 1; $index < $columns; $index++) {
            $cells[] = ['v' => $index === 1 ? $value : '', 's' => self::STYLE_META_VALUE];
        }

        $this->rows[] = $cells;

        if ($columns > 2) {
            $this->merges[] = 'B'.$rowNumber.':'.$this->columnLetter($columns - 1).$rowNumber;
        }

        return $this;
    }

    /**
     * Baris judul kolom tabel.
     *
     * @param  list<string>  $headers
     */
    public function addHeaderRow(array $headers): self
    {
        $this->rows[] = array_map(
            fn ($header) => ['v' => (string) $header, 's' => self::STYLE_HEADER],
            array_values($headers)
        );

        return $this;
    }

    /**
     * Baris data tabel.
     *
     * @param  list<mixed>  $values
     * @param  list<int>  $numberColumns  Indeks kolom (mulai 0) yang berisi angka.
     */
    public function addDataRow(array $values, array $numberColumns = []): self
    {
        $cells = [];

        foreach (array_values($values) as $index => $value) {
            $isNumber = in_array($index, $numberColumns, true)
                && (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)));

            $cells[] = $isNumber
                ? ['v' => (float) $value, 's' => self::STYLE_NUMBER]
                : ['v' => $value === null ? '' : (string) $value, 's' => self::STYLE_CELL];
        }

        $this->rows[] = $cells;

        return $this;
    }

    /**
     * Baris total: label digabung kolom A sampai sebelum kolom angka terakhir.
     *
     * @param  list<mixed>  $values
     */
    public function addTotalRow(array $values, int $numberColumn): self
    {
        $columns = count($values);
        $rowNumber = count($this->rows) + 1;
        $cells = [];

        foreach (array_values($values) as $index => $value) {
            if ($index === $numberColumn) {
                $cells[] = ['v' => (float) $value, 's' => self::STYLE_TOTAL_NUMBER];
            } elseif ($index === 0) {
                $cells[] = ['v' => (string) $value, 's' => self::STYLE_TOTAL_LABEL];
            } else {
                $cells[] = ['v' => '', 's' => self::STYLE_TOTAL_LABEL];
            }
        }

        $this->rows[] = $cells;

        if ($numberColumn > 1) {
            $this->merges[] = 'A'.$rowNumber.':'.$this->columnLetter($numberColumn - 1).$rowNumber;
        }

        return $this;
    }

    /**
     * Catatan kaki yang digabung selebar tabel.
     */
    public function addNoteRow(string $note, int $columns): self
    {
        $columns = max(1, $columns);
        $rowNumber = count($this->rows) + 1;
        $cells = [];

        for ($index = 0; $index < $columns; $index++) {
            $cells[] = ['v' => $index === 0 ? $note : '', 's' => self::STYLE_META_VALUE];
        }

        $this->rows[] = $cells;

        if ($columns > 1) {
            $this->merges[] = 'A'.$rowNumber.':'.$this->columnLetter($columns - 1).$rowNumber;
        }

        return $this;
    }

    /**
     * Gabungkan sel, misalnya "A1:D1".
     */
    public function merge(string $range): self
    {
        $this->merges[] = $range;

        return $this;
    }

    /**
     * Jumlah baris yang sudah ditambahkan.
     */
    public function rowCount(): int
    {
        return count($this->rows);
    }

    /**
     * Tulis berkas .xlsx ke path tujuan.
     */
    public function save(string $path): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia untuk membuat berkas .xlsx.');
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat berkas .xlsx pada path tujuan.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml());

        $zip->close();
    }

    private function sanitizeSheetName(string $name): string
    {
        $clean = trim(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', $name) ?? '', " '\t\n\r\0\x0B");

        return $clean === '' ? 'Sheet1' : mb_substr($clean, 0, 31);
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$this->escape($this->sheetName).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        $fonts = [
            '<font><sz val="11"/><color rgb="FF1E3527"/><name val="Calibri"/></font>',
            '<font><b/><sz val="11"/><color rgb="FF1E3527"/><name val="Calibri"/></font>',
            '<font><b/><sz val="14"/><color rgb="FF1E3527"/><name val="Calibri"/></font>',
            '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>',
            '<font><sz val="10"/><color rgb="FF5C6B61"/><name val="Calibri"/></font>',
        ];

        $fills = [
            '<fill><patternFill patternType="none"/></fill>',
            '<fill><patternFill patternType="gray125"/></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FF1E3527"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFECF4EE"/><bgColor indexed="64"/></patternFill></fill>',
            '<fill><patternFill patternType="solid"><fgColor rgb="FFDCEBE1"/><bgColor indexed="64"/></patternFill></fill>',
        ];

        // Cell styles: 0 text, 1 judul, 2 label meta, 3 nilai meta, 4 header,
        // 5 seksi, 6 sel teks bergaris, 7 sel angka, 8 total label, 9 total angka.
        $cellXfs = [
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>',
            '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>',
            '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>',
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>',
            '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>',
            '<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>',
            '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>',
            '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>',
            '<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>',
            '<xf numFmtId="164" fontId="1" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>',
        ];

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            .'<fonts count="'.count($fonts).'">'.implode('', $fonts).'</fonts>'
            .'<fills count="'.count($fills).'">'.implode('', $fills).'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFC9D6CB"/></left><right style="thin"><color rgb="FFC9D6CB"/></right>'
            .'<top style="thin"><color rgb="FFC9D6CB"/></top><bottom style="thin"><color rgb="FFC9D6CB"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.self::STYLE_COUNT.'">'.implode('', $cellXfs).'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function sheetXml(): string
    {
        $cols = '';

        if ($this->widths !== []) {
            $cols = '<cols>';

            foreach ($this->widths as $index => $width) {
                $col = $index + 1;
                $cols .= '<col min="'.$col.'" max="'.$col.'" width="'.$width.'" customWidth="1"/>';
            }

            $cols .= '</cols>';
        }

        $data = '';
        $maxColumns = 1;

        foreach ($this->rows as $rowIndex => $cells) {
            $rowNumber = $rowIndex + 1;
            $maxColumns = max($maxColumns, count($cells));
            $data .= '<row r="'.$rowNumber.'">';

            foreach ($cells as $colIndex => $cell) {
                $reference = $this->columnLetter($colIndex).$rowNumber;
                $value = $cell['v'];
                $style = $cell['s'];

                if (is_int($value) || is_float($value)) {
                    $data .= '<c r="'.$reference.'" s="'.$style.'"><v>'.$this->formatNumber($value).'</v></c>';

                    continue;
                }

                $text = $this->escape((string) $value);
                $data .= '<c r="'.$reference.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
            }

            $data .= '</row>';
        }

        $merges = '';

        if ($this->merges !== []) {
            $merges = '<mergeCells count="'.count($this->merges).'">';

            foreach ($this->merges as $range) {
                $merges .= '<mergeCell ref="'.$range.'"/>';
            }

            $merges .= '</mergeCells>';
        }

        $dimension = 'A1:'.$this->columnLetter(max(0, $maxColumns - 1)).max(1, count($this->rows));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="'.$dimension.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .$cols
            .'<sheetData>'.$data.'</sheetData>'
            .$merges
            .'</worksheet>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letter = chr(65 + $remainder).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function formatNumber(int|float $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        if (floor($value) === $value) {
            return number_format($value, 0, '.', '');
        }

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function escape(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value;

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

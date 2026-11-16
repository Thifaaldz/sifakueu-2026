<?php

namespace App\Support\Documents;

/**
 * Penulis PDF minimal tanpa dependensi (PDF 1.4, font Helvetica bawaan, A4).
 *
 * Dipakai oleh job latar belakang M1 (berita acara), M2 (surat ber-QR), dan M7 (kompilasi dokumen TA)
 * sehingga keluaran berupa PDF sesuai flowchart tanpa harus memasang pustaka PDF tambahan.
 */
class SimplePdf
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN = 56.0;

    /** @var list<string> isi content stream per halaman */
    private array $pages = [];

    private string $current = '';

    private float $y;

    public function __construct(private readonly string $title = 'Dokumen SIFAK')
    {
        $this->newPage();
    }

    public function heading(string $text, float $size = 14): static
    {
        return $this->paragraph($text, $size, bold: true, align: 'center');
    }

    public function paragraph(string $text, float $size = 11, bool $bold = false, string $align = 'left'): static
    {
        $lineHeight = $size * 1.45;
        $maxChars = max(20, (int) floor((self::PAGE_WIDTH - 2 * self::MARGIN) / ($size * 0.5)));

        foreach (preg_split('/\r\n|\r|\n/', $text) as $rawLine) {
            $lines = $rawLine === '' ? [''] : explode("\n", wordwrap($rawLine, $maxChars, "\n", true));

            foreach ($lines as $line) {
                $this->ensureSpace($lineHeight);
                $x = self::MARGIN;

                if ($align === 'center') {
                    $x = max(self::MARGIN, (self::PAGE_WIDTH - strlen($line) * $size * 0.5) / 2);
                }

                $this->current .= sprintf(
                    "BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
                    $bold ? 'F2' : 'F1',
                    $size,
                    $x,
                    $this->y,
                    $this->escape($line)
                );
                $this->y -= $lineHeight;
            }
        }

        return $this;
    }

    public function space(float $points = 10): static
    {
        $this->ensureSpace($points);
        $this->y -= $points;

        return $this;
    }

    /**
     * Baris "label : nilai" berurutan.
     *
     * @param  array<string, scalar|null>  $rows
     */
    public function table(array $rows, float $size = 11): static
    {
        $valueX = self::MARGIN + 130;
        $maxChars = max(20, (int) floor((self::PAGE_WIDTH - self::MARGIN - $valueX) / ($size * 0.5)));

        foreach ($rows as $label => $value) {
            $lines = explode("\n", wordwrap((string) ($value ?? '-'), $maxChars, "\n", true));

            foreach ($lines as $index => $line) {
                $this->ensureSpace($size * 1.45);
                $this->current .= sprintf(
                    "BT /F1 %.2F Tf %.2F %.2F Td (%s) Tj ET\nBT /F1 %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
                    $size, self::MARGIN, $this->y, $this->escape($index === 0 ? (string) $label : ''),
                    $size, $valueX, $this->y, $this->escape(($index === 0 ? ': ' : '  ') . $line)
                );
                $this->y -= $size * 1.45;
            }
        }

        return $this;
    }

    /**
     * Gambar matriks QR sebagai kotak vektor. $matrix adalah array baris berisi bool (true = gelap).
     *
     * @param  array<int, array<int, bool>>  $matrix
     */
    public function qr(array $matrix, float $size = 110, ?string $caption = null): static
    {
        $modules = count($matrix);

        if ($modules === 0) {
            return $this;
        }

        $this->ensureSpace($size + 30);
        $cell = $size / $modules;
        $left = self::PAGE_WIDTH - self::MARGIN - $size;
        $top = $this->y;

        $this->current .= "0 0 0 rg\n";
        foreach (array_values($matrix) as $row => $columns) {
            foreach (array_values($columns) as $column => $dark) {
                if ($dark) {
                    $this->current .= sprintf(
                        "%.3F %.3F %.3F %.3F re f\n",
                        $left + $column * $cell,
                        $top - ($row + 1) * $cell,
                        $cell,
                        $cell
                    );
                }
            }
        }

        $this->y = $top - $size - 6;

        if ($caption !== null) {
            $this->current .= sprintf(
                "BT /F1 7 Tf %.2F %.2F Td (%s) Tj ET\n",
                $left,
                $this->y,
                $this->escape($caption)
            );
            $this->y -= 14;
        }

        return $this;
    }

    public function output(): string
    {
        $pages = array_merge($this->pages, [$this->current]);
        $objects = [];

        // 1 catalog, 2 pages, 3 font regular, 4 font bold, 5 info; lalu pasangan (page, content).
        $kids = [];
        $pageObjects = [];
        $next = 6;

        foreach ($pages as $content) {
            $pageId = $next++;
            $contentId = $next++;
            $kids[] = $pageId . ' 0 R';
            $pageObjects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::PAGE_WIDTH . ' ' . self::PAGE_HEIGHT . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contentId . ' 0 R >>';
            $pageObjects[$contentId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Title (' . $this->escape($this->title) . ') /Producer (SIFAK) /CreationDate (D:' . gmdate('YmdHis') . 'Z) >>';
        $objects += $pageObjects;
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= 'trailer' . "\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R /Info 5 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";

        return $pdf;
    }

    private function ensureSpace(float $height): void
    {
        if ($this->y - $height < self::MARGIN) {
            $this->newPage();
        }
    }

    private function newPage(): void
    {
        if ($this->current !== '') {
            $this->pages[] = $this->current;
        }

        $this->current = '';
        $this->y = self::PAGE_HEIGHT - self::MARGIN;
    }

    private function escape(string $text): string
    {
        $text = (string) @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        return str_replace(['\\', '(', ')', "\r", "\t"], ['\\\\', '\\(', '\\)', '', '    '], $text);
    }
}

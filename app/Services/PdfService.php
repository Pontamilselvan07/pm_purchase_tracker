<?php

namespace App\Services;

/**
 * Pure-PHP settlement statement PDF generator (no external dependencies).
 *
 * Produces the spec layout:
 *   - Header: customer, invoice no, date range, "SETTLEMENT"
 *   - Grand total table: Product | Quantity | Rate | Amount (+ Total row)
 *   - Per-day tables:   Date (Day) | Product | Quantity | Rate | Amount (+ Total row)
 *   - Footer: Previous Balance, Current Amount, Total Due, Amount Paid,
 *             Balance Carried Forward
 *
 * Uses PDF core fonts (Helvetica / Helvetica-Bold) with WinAnsiEncoding,
 * so currency is rendered as "Rs." (the ₹ glyph is not available in WinAnsi).
 */
class PdfService
{
    // ------------------------------------------------------------------
    // Public API
    // ------------------------------------------------------------------

    /**
     * Build the settlement statement PDF and return the raw bytes.
     */
    public static function generateSettlement(array $data): string
    {
        $pdf = new SimplePdf();

        $customer = self::ascii($data['customer_name'] ?? '');
        $from = $data['from_date'] ?? '';
        $to = $data['to_date'] ?? '';
        $invoiceNo = (string) ($data['invoice_no'] ?? '-');

        // ---------------- Header ----------------
        $pdf->text('SETTLEMENT STATEMENT', 40, 800, 18, true);
        $pdf->text('Customer: ' . $customer, 40, 775, 11, true);
        $pdf->text('Invoice No: ' . $invoiceNo, 400, 775, 11, true);
        $pdf->text('Date Range: ' . self::dmy($from) . '  to  ' . self::dmy($to), 40, 758, 10);

        // Header underline
        $pdf->line(40, 750, 555, 750, 1.0, 0.0);

        $y = 730;

        // ---------------- Grand total table ----------------
        $pdf->text('Grand Total Summary', 40, $y, 13, true);
        $y -= 10;

        $cols = [
            40  => ['Product', 'L'],
            230 => ['Quantity', 'R'],
            330 => ['Rate', 'R'],
            440 => ['Amount', 'R'],
        ];
        $y = self::tableHeader($pdf, $cols, $y);

        foreach (($data['products'] ?? []) as $p) {
            $pdf->text(self::ascii((string) $p['name']) . ' (' . $p['unit'] . ')', 44, $y, 10);
            $pdf->textRight(self::qty($p['qty']), 275, $y, 10);
            $pdf->textRight(self::money($p['rate']), 395, $y, 10);
            $pdf->textRight(self::money($p['amount']), 555, $y, 10);
            $pdf->line(40, $y - 4, 555, $y - 4, 0.5, 0.0);
            $y -= 18;
        }

        // Total row
        $pdf->fillRect(40, $y - 6, 515, 22, 0.95);
        $pdf->text('TOTAL', 44, $y, 10, true);
        $pdf->textRight(self::money($data['current_amount'] ?? 0), 555, $y, 10, true);
        $pdf->line(40, $y - 6, 555, $y - 6, 0.75, 0.0);
        $pdf->line(40, $y + 16, 555, $y + 16, 0.75, 0.0);
        $y -= 38;

        // ---------------- Per-day breakdown ----------------
        $pdf->text('Day-wise Breakdown', 40, $y, 13, true);
        $y -= 10;

        foreach (($data['days'] ?? []) as $day) {
            if ($y < 200) {
                $pdf->newPage();
                $y = 800;
            }

            $dayCols = [
                40  => [self::dmy($day['date']) . ' (' . $day['day'] . ')', 'L'],
                180 => ['Product', 'L'],
                310 => ['Quantity', 'R'],
                390 => ['Rate', 'R'],
                440 => ['Amount', 'R'],
            ];
            $y = self::tableHeader($pdf, $dayCols, $y, true);

            foreach ($day['rows'] as $row) {
                $pdf->text(self::ascii((string) $row['product']), 184, $y, 10);
                $pdf->textRight(self::qty($row['qty']), 355, $y, 10);
                $pdf->textRight(self::money($row['rate']), 435, $y, 10);
                $pdf->textRight(self::money($row['amount']), 555, $y, 10);
                $pdf->line(40, $y - 4, 555, $y - 4, 0.5, 0.0);
                $y -= 18;
            }

            $pdf->text('Total', 310, $y, 10, true);
            $pdf->textRight(self::money($day['total']), 555, $y, 10, true);
            $pdf->line(40, $y - 4, 555, $y - 4, 0.5, 0.0);
            $y -= 30;
        }

        // ---------------- Footer summary ----------------
        if ($y < 170) {
            $pdf->newPage();
            $y = 800;
        }

        // Summary box with light background
        $pdf->fillRect(300, $y - 80, 255, 100, 0.96);
        $pdf->line(300, $y + 20, 555, $y + 20, 1.0, 0.0);
        $pdf->line(300, $y - 80, 555, $y - 80, 1.0, 0.0);
        $pdf->line(300, $y + 20, 300, $y - 80, 1.0, 0.0);
        $pdf->line(555, $y + 20, 555, $y - 80, 1.0, 0.0);

        $pdf->text('Payment Summary', 310, $y + 8, 11, true);
        $y -= 5;

        $summary = [
            ['Previous Balance', $data['previous_balance'] ?? 0],
            ['Current Amount', $data['current_amount'] ?? 0],
            ['Total Due', $data['total_due'] ?? 0],
            ['Amount Paid', $data['amount_paid'] ?? 0],
            ['Balance Carried Forward', $data['balance_due'] ?? 0],
        ];

        foreach ($summary as [$label, $value]) {
            $bold = in_array($label, ['Total Due', 'Balance Carried Forward'], true);
            $pdf->text($label, 310, $y, 10, $bold);
            $pdf->textRight(self::money($value), 545, $y, 10, $bold);
            $y -= 18;
        }

        return $pdf->build();
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /** Table header row; returns new Y below it. */
    private static function tableHeader(SimplePdf $pdf, array $cols, float $y, bool $firstColIsDate = false): float
    {
        $pdf->fillRect(40, $y - 6, 515, 22, 0.85);
        foreach ($cols as $x => [$label, $align]) {
            if ($align === 'R') {
                $pdf->textRight($label, $x, $y, 10, true);
            } else {
                $pdf->text($label, $x + 4, $y, 10, true);
            }
        }
        $pdf->line(40, $y - 6, 555, $y - 6, 0.75, 0.0);
        $pdf->line(40, $y + 16, 555, $y + 16, 0.75, 0.0);
        return $y - 26;
    }

    /** Money as Rs. 1,234.50 (₹ unavailable in WinAnsi core fonts). */
    private static function money($value): string
    {
        return 'Rs. ' . number_format((float) $value, 2);
    }

    /** Quantity without trailing zeros (5.00 -> 5, 2.50 -> 2.50). */
    private static function qty($value): string
    {
        $f = number_format((float) $value, 2);
        $f = rtrim(rtrim($f, '0'), '.');
        return $f === '' ? '0' : $f;
    }

    /** Y-m-d -> d-m-Y. */
    private static function dmy(string $date): string
    {
        $t = strtotime($date);
        return $t ? date('d-m-Y', $t) : $date;
    }

    /** Transliterate/strip anything outside WinAnsi and escape PDF specials. */
    private static function ascii(string $text): string
    {
        $converted = @iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text);
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }
}

/**
 * Minimal single-file PDF writer: A4 pages, Helvetica core fonts,
 * simple text / line / filled-rectangle operations.
 */
class SimplePdf
{
    public const PAGE_W = 595.28;
    public const PAGE_H = 841.89;

    private array $pages = [];
    private array $ops = [];

    public function __construct()
    {
        $this->newPage();
    }

    public function newPage(): void
    {
        if ($this->ops !== []) {
            $this->pages[] = implode("\n", $this->ops);
        }
        $this->ops = [];
    }

    /** Draw text at baseline (x, y), left-aligned. */
    public function text(string $s, float $x, float $y, float $size = 10, bool $bold = false): void
    {
        $font = $bold ? '/F2' : '/F1';
        $this->ops[] = sprintf(
            'BT %s %.2f Tf 1 0 0 1 %.2f %.2f Tm (%s) Tj ET',
            $font,
            $size,
            $x,
            $y,
            $s
        );
    }

    /** Right-aligned text ending at $xRight (approximate width metrics). */
    public function textRight(string $s, float $xRight, float $y, float $size = 10, bool $bold = false): void
    {
        $w = self::estimateWidth($s, $size, $bold);
        $this->text($s, $xRight - $w, $y, $size, $bold);
    }

    /** Horizontal line. */
    public function line(float $x1, float $y1, float $x2, float $y2, float $width = 0.75, float $gray = 0.0): void
    {
        $this->ops[] = sprintf(
            "%.2f G %.2f w %.2f %.2f m %.2f %.2f l S",
            $gray,
            $width,
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    /** Filled rectangle (grayscale). */
    public function fillRect(float $x, float $y, float $w, float $h, float $gray = 0.9): void
    {
        $this->ops[] = sprintf("%.2f g %.2f %.2f %.2f %.2f re f", $gray, $x, $y, $w, $h);
    }

    /** Serialize the document to PDF bytes. */
    public function build(): string
    {
        if ($this->ops !== []) {
            $this->pages[] = implode("\n", $this->ops);
            $this->ops = [];
        }

        $pageCount = max(count($this->pages), 1);
        $objects = [];

        // 1: Catalog, 2: Pages, 3: F1, 4: F2, then pairs of (Page, Contents).
        $kids = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (5 + $i * 2) . ' 0 R';
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $streams = $this->pages !== [] ? $this->pages : [''];
        foreach (array_values($streams) as $i => $content) {
            $pageNo = 5 + $i * 2;
            $contentNo = $pageNo + 1;
            $objects[$pageNo] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_W,
                self::PAGE_H,
                $contentNo
            );
            $objects[$contentNo] = '<< /Length ' . strlen($content) . ' >>\nstream\n' . $content . '\nendstream';
        }

        ksort($objects);

        $out = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($out);
            $out .= $num . " 0 obj\n" . str_replace('\n', "\n", $body) . "\nendobj\n";
        }

        $xrefPos = strlen($out);
        $maxNum = max(array_keys($objects));
        $out .= "xref\n0 " . ($maxNum + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maxNum; $i++) {
            $out .= isset($offsets[$i])
                ? sprintf("%010d 00000 n \n", $offsets[$i])
                : "0000000000 65535 f \n";
        }
        $out .= "trailer\n<< /Size " . ($maxNum + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF";

        return $out;
    }

    /** Approximate Helvetica width for right-alignment. */
    private static function estimateWidth(string $s, float $size, bool $bold): float
    {
        $factor = $bold ? 0.56 : 0.51;
        return strlen($s) * $size * $factor;
    }
}

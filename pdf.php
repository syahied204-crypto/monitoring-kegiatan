<?php
// Pembuat PDF sederhana (tanpa library eksternal): teks, garis, dan kotak. Ukuran A4 lanskap.
class MiniPDF {
    public $w = 842, $h = 595;
    private $pages = [], $cur = '';
    function addPage() { if ($this->cur !== '') $this->pages[] = $this->cur; $this->cur = ''; }
    private function esc($s) {
        $s = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string)$s);
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $s);
    }
    function text($x, $y, $s, $size = 8, $bold = false) {
        $this->cur .= sprintf("BT /%s %d Tf %.1f %.1f Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $size, $x, $y, $this->esc($s));
    }
    function line($x1, $y1, $x2, $y2) { $this->cur .= sprintf("0.6 w %.1f %.1f m %.1f %.1f l S\n", $x1, $y1, $x2, $y2); }
    function fill($x, $y, $w, $h, $g) { $this->cur .= sprintf("%.2f g %.1f %.1f %.1f %.1f re f 0 g\n", $g, $x, $y, $w, $h); }
    function output() {
        if ($this->cur !== '') $this->pages[] = $this->cur;
        $total = count($this->pages);
        $o = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $kids = []; $n = 5;
        foreach ($this->pages as $_) { $kids[] = ($n + 1) . ' 0 R'; $n += 2; }
        $o[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $o[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $o[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $n = 5;
        foreach ($this->pages as $i => $c) {
            $c .= sprintf("BT /F1 8 Tf %.1f 20 Td (%s) Tj ET\n", $this->w - 110, 'Halaman ' . ($i + 1) . ' dari ' . $total);
            $o[$n] = "<< /Length " . strlen($c) . " >>\nstream\n$c\nendstream";
            $o[$n + 1] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->w} {$this->h}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $n 0 R >>";
            $n += 2;
        }
        $pdf = "%PDF-1.4\n"; $off = [];
        foreach ($o as $i => $b) { $off[$i] = strlen($pdf); $pdf .= "$i 0 obj\n$b\nendobj\n"; }
        $x = strlen($pdf); $cnt = count($o) + 1;
        $pdf .= "xref\n0 $cnt\n0000000000 65535 f \n";
        foreach ($off as $v) $pdf .= sprintf("%010d 00000 n \n", $v);
        return $pdf . "trailer\n<< /Size $cnt /Root 1 0 R >>\nstartxref\n$x\n%%EOF";
    }
}
// Memecah teks menjadi beberapa baris sesuai lebar kolom (perkiraan jumlah karakter)
function wrapText($s, $max) { return explode("\n", wordwrap((string)$s, $max, "\n", true)); }

<?php

function certificatePdf(array $certificate, string $learner): string {
    $widths = require __DIR__ . '/certificate-font-widths.php';
    $isWasiatku = ($certificate['code'] ?? '') === 'CSPM-I';
    $isEmerald = in_array($certificate['code'] ?? '', ['CSPS-I', 'CSPM-I'], true);
    $brandPrimary = $isEmerald ? '0.02 0.39 0.25' : ($isWasiatku ? '0.66 0.00 0.12' : '0.66 0.02 0.07');
    $brandAccent = $isEmerald ? '0.00 0.50 0.32' : ($isWasiatku ? '0.76 0.08 0.16' : '0.69 0.02 0.08');
    $brandLine = $isEmerald ? '0.20 0.64 0.44' : '0.88 0.18 0.20';
    $brandFrame = $isEmerald ? '0.57 0.76 0.61' : '0.86 0.64 0.39';
    $logoWidth = $isEmerald ? 717 : 1200;
    $logoHeight = $isEmerald ? 348 : 374;
    $brandLogoStem = $isEmerald ? 'smartwills-wasiatku-logo-pdf' : 'smartwills-logo-pdf';
    $brandLogo = file_get_contents(__DIR__ . '/../assets/image/' . $brandLogoStem . '.rgbz');
    $brandLogoMask = file_get_contents(__DIR__ . '/../assets/image/' . $brandLogoStem . '.alphaz');
    $brandMark = file_get_contents(__DIR__ . '/../assets/image/smartwills-watermark-pdf.jpg');
    $stream = "q 0.999 0.996 0.987 rg 0 0 842 595 re f Q\n";

    // Red outer rules, a warm inner frame, and restrained corner flourishes.
    $stream .= "q {$brandPrimary} rg 0 579 842 16 re f 0 0 842 14 re f Q\n";
    // Sweeping red corner bands echo the reference certificate's curved ribbons.
    $stream .= "q {$brandPrimary} rg 842 595 m 842 458 l 755 475 660 548 548 595 c h f Q\n";
    $stream .= "q {$brandPrimary} rg 0 0 m 0 130 l 95 112 190 44 305 0 c h f Q\n";
    $stream .= "q {$brandLine} RG 8 w 842 470 m 758 488 674 551 572 595 c S 0 116 m 97 99 193 34 279 0 c S Q\n";
    $stream .= "q {$brandFrame} RG 2.4 w 842 458 m 755 475 660 548 548 595 c S 0 130 m 95 112 190 44 305 0 c S Q\n";
    $stream .= "q {$brandFrame} RG 0.8 w 23 23 796 549 re S Q\n";
    $stream .= "q {$brandFrame} RG 1.5 w 54 541 m 54 567 l 80 567 l S 788 541 m 788 567 l 762 567 l S 54 54 m 54 28 l 80 28 l S 788 54 m 788 28 l 762 28 l S Q\n";

    // Use the actual registered mark as a pale watermark and the full logo above-left.
    $stream .= "q 230 0 0 230 306 190 cm /Mark Do Q\n";
    if ($isEmerald) {
        $stream .= "q 174 0 0 84.4 85 475 cm /Logo Do Q\n";
    } else {
        $stream .= "q 174 0 0 54 85 490 cm /Logo Do Q\n";
    }

    $line = function ($text, $y, $size, $color = '0.06 0.13 0.24', $font = 'F1') use (&$stream, $widths) {
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        $width = 0;
        foreach (str_split($text) as $char) $width += $widths[ord($char)] ?? 556;
        $size = min($size, 700000 / max(1, $width));
        $x = (842 - $width * $size / 1000) / 2;
        $escaped = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $text);
        $stream .= sprintf("%s rg BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $color, $font, $size, $x, $y, $escaped);
    };
    $placedLine = function ($text, $x, $y, $size, $color = '0.06 0.13 0.24', $font = 'F1') use (&$stream) {
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        $escaped = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $text);
        $stream .= sprintf("%s rg BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $color, $font, $size, $x, $y, $escaped);
    };

    $line($isWasiatku ? 'WASIATKU MALAYSIA' : 'ACHIEVEMENT RECORD', 450, 12, $brandAccent);
    $stream .= "q {$brandFrame} RG 1 w 342 438 m 500 438 l S Q\n";
    $stream .= "q {$brandPrimary} RG 1.2 w 302 450 m 325 450 l S 517 450 m 540 450 l S Q\n";
    $line('Certificate of Completion', 400, 34, $brandAccent, 'F5');
    if (!empty($certificate['demo'])) $line('DEMO / TEST - NOT AN OFFICIAL CREDENTIAL', 376, 13, '0.75 0.05 0.08', 'F5');
    $line('This certificate is proudly presented to', 347, 15, '0.27 0.34 0.46', 'F4');
    $stream .= "q {$brandLine} RG 0.8 w 235 279 m 607 279 l S Q\n";
    $line($learner, 303, 27, '0.04 0.10 0.19', 'F3');
    $line('for completing all lessons in', 250, 15, '0.27 0.34 0.46', 'F4');
    $line($certificate['title'], 216, 29, $brandAccent, 'F5');
    $placedLine('DATE COMPLETED', 247, 179, 9, $brandAccent, 'F2');
    $placedLine($certificate['date'], 247, 155, 16, '0.06 0.10 0.16', 'F2');
    $placedLine('CERTIFICATE ID', 455, 179, 9, $brandAccent, 'F2');
    $placedLine($certificate['reference'], 455, 155, 15, '0.06 0.10 0.16', 'F2');
    $stream .= "q {$brandFrame} RG 0.8 w 421 139 m 421 196 l S  Q\n";
    $stream .= "q {$brandFrame} RG 0.8 w 557 94 m 778 94 l S Q\n";
    $placedLine('Director Signature', 628, 77, 10, '0.27 0.34 0.46');
    $stream .= "q {$brandFrame} RG 0.8 w 63 63 m 779 63 l S Q\n";
    $placedLine('SMARTWILLS ACADEMY', 82, 39, 10, '1 1 1', 'F2');

    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 4 0 R /F2 6 0 R /F3 7 0 R /F4 11 0 R /F5 12 0 R >> /XObject << /Logo 8 0 R /Mark 10 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Length ' . strlen($stream) . ">>\nstream\n" . $stream . 'endstream',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>',
        '<< /Type /XObject /Subtype /Image /Width ' . $logoWidth . ' /Height ' . $logoHeight . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length ' . strlen($brandLogo) . ' /SMask 9 0 R >>' . "\nstream\n" . $brandLogo . "\nendstream",
        '<< /Type /XObject /Subtype /Image /Width ' . $logoWidth . ' /Height ' . $logoHeight . ' /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length ' . strlen($brandLogoMask) . ">>\nstream\n" . $brandLogoMask . "\nendstream",
        '<< /Type /XObject /Subtype /Image /Width 480 /Height 480 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($brandMark) . ">>\nstream\n" . $brandMark . "\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>',
    ];

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0];
    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }

    $start = strlen($pdf);
    $pdf .= "xref\n0 13\n0000000000 65535 f \n";
    foreach (array_slice($offsets, 1) as $offset) $pdf .= sprintf("%010d 00000 n \n", $offset);
    return $pdf . "trailer\n<< /Size 13 /Root 1 0 R >>\nstartxref\n" . $start . "\n%%EOF\n";
}

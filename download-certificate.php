<?php
require_once __DIR__ . '/course/certificates.php';
require_once __DIR__ . '/course/certificate-pdf.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$certificate = earnedCertificates()[$id ?: 0] ?? null;
if (!$certificate) {
    http_response_code(403);
    exit('Sign in, complete all lessons and pass the assessment in a certification course to view or download its certificate.');
}
$pdf = certificatePdf($certificate, currentUser()['name']);
$disposition = ($_GET['preview'] ?? '') === '1' ? 'inline' : 'attachment';
header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="certificate-' . $certificate['reference'] . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;

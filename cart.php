<?php
declare(strict_types=1);
// The cart has been retired; enrolment now goes directly to payment.
header('Cache-Control: no-store');
header('Location: courses-page.php', true, 303);
exit;

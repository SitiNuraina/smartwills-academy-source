<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$client = curl_init();
$location = '';
curl_setopt_array($client, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_URL => getenv('SIGNUP_TEST_URL') ?: 'http://127.0.0.1/smartwills%20academy/signup.php',
    CURLOPT_TIMEOUT => 15,
    CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$location): int {
        if (stripos($header, 'Location:') === 0) $location = trim(substr($header, strlen('Location:')));
        return strlen($header);
    },
]);

try {
    $body = curl_exec($client);
    if ($body === false) throw new RuntimeException('Sign-up route request failed: ' . curl_error($client));
    if ((int) curl_getinfo($client, CURLINFO_HTTP_CODE) !== 303) {
        throw new RuntimeException('Retired sign-up page did not redirect.');
    }
    if (basename((string) parse_url($location, PHP_URL_PATH)) !== 'courses-page.php') {
        throw new RuntimeException('Retired sign-up page did not route to courses.');
    }
    echo "Sign-up route passed: legacy URL redirects to the course listing.\n";
} finally {
    curl_close($client);
}

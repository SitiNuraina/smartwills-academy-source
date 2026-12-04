<?php
declare(strict_types=1);

/** Send a plain-text message through the SMTP account in config.local.php. */
function sendAcademyEmail(string $recipient, string $subject, string $body): void
{
    $config = databaseConfig();
    foreach (['mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_from'] as $key) {
        if (!isset($config[$key]) || !is_string($config[$key]) || $config[$key] === '') {
            throw new RuntimeException('SMTP is not configured. Add the mail_* settings to backend/config.local.php.');
        }
    }
    if (!filter_var($config['mail_from'], FILTER_VALIDATE_EMAIL) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Invalid SMTP sender or recipient email address.');
    }
    $port = (int) $config['mail_port'];
    if ($port < 1 || $port > 65535) throw new RuntimeException('Invalid SMTP port.');
    $mode = $config['mail_encryption'] ?? 'tls'; // tls = STARTTLS; ssl = implicit TLS.
    if (!in_array($mode, ['tls', 'ssl'], true)) throw new RuntimeException('SMTP encryption must be tls or ssl.');
    $host = (string) $config['mail_host'];
    if (preg_match('/[\r\n]/', $host)) throw new RuntimeException('Invalid SMTP host.');

    $target = ($mode === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $socket = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$socket) throw new RuntimeException('Could not connect to SMTP server: ' . $errstr);
    stream_set_timeout($socket, 15);
    try {
        smtpExpect($socket, [220]);
        $ehloName = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
        smtpCommand($socket, 'EHLO ' . $ehloName, [250]);
        if ($mode === 'tls') {
            smtpCommand($socket, 'STARTTLS', [220]);
            $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($crypto !== true) throw new RuntimeException('Could not establish encrypted SMTP connection.');
            smtpCommand($socket, 'EHLO ' . $ehloName, [250]);
        }
        smtpCommand($socket, 'AUTH LOGIN', [334]);
        smtpCommand($socket, base64_encode((string) $config['mail_username']), [334]);
        smtpCommand($socket, base64_encode((string) $config['mail_password']), [235]);
        smtpCommand($socket, 'MAIL FROM:<' . $config['mail_from'] . '>', [250]);
        smtpCommand($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
        smtpCommand($socket, 'DATA', [354]);
        $safeSubject = str_replace(["\r", "\n"], '', $subject);
        $headers = [
            'From: SmartWills Academy <' . $config['mail_from'] . '>',
            'To: ' . $recipient,
            'Subject: ' . $safeSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
        ];
        $message = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", str_replace("\r", '', $body));
        $message = preg_replace('/(^|\r\n)\./', '$1..', $message) . "\r\n.";
        if (fwrite($socket, $message . "\r\n") === false) throw new RuntimeException('Could not write email to SMTP server.');
        smtpExpect($socket, [250]);
        smtpCommand($socket, 'QUIT', [221]);
    } finally {
        fclose($socket);
    }
}

function smtpCommand($socket, string $command, array $expected): string
{
    if (fwrite($socket, $command . "\r\n") === false) throw new RuntimeException('Could not write SMTP command.');
    return smtpExpect($socket, $expected);
}

function smtpExpect($socket, array $expected): string
{
    $response = '';
    do {
        $line = fgets($socket, 1024);
        if ($line === false) throw new RuntimeException('SMTP server closed the connection.');
        $response .= $line;
    } while (isset($line[3]) && $line[3] === '-');
    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expected, true)) {
        // Do not include server-provided response text in the user-facing error.
        error_log('Academy SMTP error response code: ' . $code);
        throw new RuntimeException('SMTP server rejected the email (response ' . $code . ').');
    }
    return $response;
}

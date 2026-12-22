<?php
// File: includes/mailer.php
// Pengirim email HTML sederhana lewat SMTP (default: Mailpit lokal).

function send_mail(string $to, string $subject, string $html): void
{
    $host = getenv('MAIL_HOST') ?: '127.0.0.1';
    $port = (int) (getenv('MAIL_PORT') ?: 1025);
    $from = getenv('MAIL_FROM') ?: 'no-reply@jpt-groserindo.local';

    // shortcut: SMTP polos tanpa AUTH/TLS untuk Mailpit lokal; upgrade ke PHPMailer/SMTP ber-auth saat produksi.
    $socket = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 5);
    if (!$socket) {
        throw new RuntimeException("Gagal terhubung ke SMTP {$host}:{$port}: {$errstr}");
    }
    stream_set_timeout($socket, 5);

    $readResponse = static function () use ($socket): string {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        if ($response === '') {
            throw new RuntimeException('SMTP tidak memberikan respons.');
        }
        return $response;
    };

    $command = static function (string $command, array $expected = [250]) use ($socket, $readResponse): string {
        fwrite($socket, $command . "\r\n");
        $response = $readResponse();
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expected, true)) {
            throw new RuntimeException('SMTP error: ' . trim($response));
        }
        return $response;
    };

    try {
        $greeting = $readResponse();
        if ((int) substr($greeting, 0, 3) !== 220) {
            throw new RuntimeException('SMTP greeting error: ' . trim($greeting));
        }

        $command('EHLO localhost');
        $command('MAIL FROM:<' . $from . '>');
        $command('RCPT TO:<' . $to . '>', [250, 251]);
        $command('DATA', [354]);

        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $from,
            'To: ' . $to,
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $body = chunk_split(base64_encode($html), 76, "\r\n");
        fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");

        $response = $readResponse();
        if ((int) substr($response, 0, 3) !== 250) {
            throw new RuntimeException('SMTP gagal mengirim email: ' . trim($response));
        }
        $command('QUIT', [221]);
    } finally {
        fclose($socket);
    }
}

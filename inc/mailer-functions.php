<?php
/**
 * Mail & SMTP Helper Functions (PHP 8.2-8.5 compatible, zero external dependencies).
 * Supports implicit SSL/TLS (port 465) and STARTTLS (port 587).
 */

function ps_mail_config()
{
    return [
        'host' => (string) config_value('SMTP_HOST', ''),
        'port' => (int) config_value('SMTP_PORT', 465),
        'encryption' => strtolower((string) config_value('SMTP_ENCRYPTION', 'ssl')),
        'username' => (string) config_value('SMTP_USERNAME', ''),
        'password' => (string) config_value('SMTP_PASSWORD', ''),
        'from_email' => (string) config_value('SMTP_FROM_EMAIL', ''),
        'from_name' => (string) config_value('SMTP_FROM_NAME', 'MLI Soft'),
        'timeout' => (int) config_value('SMTP_TIMEOUT', 15),
    ];
}

function ps_smtp_read_response($socket)
{
    $response = '';
    $code = 0;

    while (($line = fgets($socket, 2048)) !== false) {
        $response .= $line;
        if (preg_match('/^(\d{3})([ -])/', $line, $m)) {
            $code = (int) $m[1];
            if ($m[2] === ' ') {
                break;
            }
        } else {
            break;
        }
    }

    return [$code, trim($response)];
}

function ps_smtp_command($socket, $command, $expectedCodes)
{
    if ($command !== null) {
        fwrite($socket, $command . "\r\n");
    }

    [$code, $msg] = ps_smtp_read_response($socket);
    if (!in_array($code, (array) $expectedCodes, true)) {
        throw new RuntimeException('SMTP error (' . $code . '): ' . $msg);
    }

    return [$code, $msg];
}

function ps_encode_mime_header($text)
{
    if (preg_match('/[^\x20-\x7E]/', $text)) {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }
    return $text;
}

function ps_send_smtp_mail($toEmail, $toName, $subject, $htmlBody)
{
    $cfg = ps_mail_config();
    $toEmail = trim(str_replace(["\r", "\n"], '', (string) $toEmail));
    $toName = trim(str_replace(["\r", "\n"], '', (string) $toName));

    if ($cfg['host'] === '' || $cfg['from_email'] === '') {
        return ['success' => false, 'error' => 'SMTP server is not configured.'];
    }

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Invalid recipient email address.'];
    }

    $transport = ($cfg['encryption'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $cfg['port'];
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
            'peer_name' => $cfg['host'],
        ],
    ]);

    $errno = 0;
    $errstr = '';
    $socket = @stream_socket_client($transport, $errno, $errstr, $cfg['timeout'], STREAM_CLIENT_CONNECT, $context);
    if (!$socket) {
        error_log('MLI Soft SMTP connect failed: ' . $errstr . ' (' . $errno . ')');
        return ['success' => false, 'error' => 'Unable to connect to SMTP server.'];
    }

    stream_set_timeout($socket, $cfg['timeout']);

    try {
        ps_smtp_command($socket, null, [220]);

        $ehloHost = preg_replace('/[^a-zA-Z0-9.-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
        ps_smtp_command($socket, 'EHLO ' . $ehloHost, [250]);

        if ($cfg['encryption'] === 'tls') {
            ps_smtp_command($socket, 'STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('Failed to enable STARTTLS encryption.');
            }
            ps_smtp_command($socket, 'EHLO ' . $ehloHost, [250]);
        }

        if ($cfg['username'] !== '' && $cfg['password'] !== '') {
            ps_smtp_command($socket, 'AUTH LOGIN', [334]);
            ps_smtp_command($socket, base64_encode($cfg['username']), [334]);
            ps_smtp_command($socket, base64_encode($cfg['password']), [235]);
        }

        $fromEmail = trim(str_replace(["\r", "\n"], '', $cfg['from_email']));
        ps_smtp_command($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
        ps_smtp_command($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251]);
        ps_smtp_command($socket, 'DATA', [354]);

        $domainPart = strstr($fromEmail, '@') ?: '@localhost';
        $messageId = '<' . bin2hex(random_bytes(12)) . $domainPart . '>';
        $safeFromName = ps_encode_mime_header(str_replace(['"', '<', '>'], '', $cfg['from_name']));
        $safeToName = ps_encode_mime_header(str_replace(['"', '<', '>'], '', $toName !== '' ? $toName : $toEmail));
        $encodedSubject = ps_encode_mime_header(str_replace(["\r", "\n"], '', $subject));

        $headers = [
            'Date: ' . date('r'),
            'Message-ID: ' . $messageId,
            'From: ' . $safeFromName . ' <' . $fromEmail . '>',
            'To: ' . $safeToName . ' <' . $toEmail . '>',
            'Reply-To: ' . $fromEmail,
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];

        $encodedBody = rtrim(chunk_split(base64_encode((string) $htmlBody), 76, "\r\n"));
        $rawMessage = implode("\r\n", $headers) . "\r\n\r\n" . $encodedBody . "\r\n.";
        ps_smtp_command($socket, $rawMessage, [250]);

        @fwrite($socket, "QUIT\r\n");
        @fclose($socket);
        return ['success' => true, 'error' => ''];
    } catch (Throwable $e) {
        @fclose($socket);
        error_log('MLI Soft SMTP send failed: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Unable to send email right now.'];
    }
}

function ps_send_password_reset_email($toEmail, $userName, $resetUrl)
{
    $safeName = htmlspecialchars((string) ($userName ?: 'User'), ENT_QUOTES, 'UTF-8');
    $safeUrl = htmlspecialchars((string) $resetUrl, ENT_QUOTES, 'UTF-8');

    $html = '<!DOCTYPE html><html><body style="font-family:Arial,sans-serif;background:#f4f6f9;margin:0;padding:24px;">'
        . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:10px;border:1px solid #e2e8f0;overflow:hidden;">'
        . '<div style="background:#0f172a;color:#ffffff;padding:20px 24px;font-size:18px;font-weight:bold;">MLI Soft - Password Recovery</div>'
        . '<div style="padding:24px;color:#334155;font-size:14px;line-height:1.6;">'
        . '<p style="margin-top:0;">Hello ' . $safeName . ',</p>'
        . '<p>We received a request to reset the password for your MLI Soft account. Click the button below to choose a new password:</p>'
        . '<p style="margin:24px 0;text-align:center;">'
        . '<a href="' . $safeUrl . '" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;">Reset Password</a>'
        . '</p>'
        . '<p>This link will expire in <strong>60 minutes</strong> and can only be used once.</p>'
        . '<p style="word-break:break-all;font-size:12px;color:#64748b;">Or copy and paste this link in your browser:<br>' . $safeUrl . '</p>'
        . '<p style="margin-bottom:0;color:#64748b;font-size:12px;">If you did not request a password reset, you can safely ignore this email.</p>'
        . '</div></div></body></html>';

    return ps_send_smtp_mail($toEmail, $userName, 'Reset Your MLI Soft Password', $html);
}

function sendMail($recipients, $subject, $content, $type = 0, $attachment = 0)
{
    if (is_array($recipients)) {
        $allOk = true;
        foreach ($recipients as $recipient) {
            $res = ps_send_smtp_mail($recipient, '', $subject, $content);
            if (!$res['success']) {
                $allOk = false;
            }
        }
        return $allOk;
    }

    $res = ps_send_smtp_mail($recipients, '', $subject, $content);
    return $res['success'];
}
?>

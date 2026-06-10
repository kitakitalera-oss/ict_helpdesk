<?php
function get_mail_config(): array
{
    static $config;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config;
}

function set_mail_error(string $message): void
{
    static $lastError;
    $lastError = $message;
}

function get_last_mail_error(): ?string
{
    static $lastError;
    return $lastError ?? null;
}

function get_email_headers(): string
{
    $config = get_mail_config();
    $from = $config['mail_from'] ?? 'noreply@localhost';

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=utf-8',
        'From: ' . $from,
        'Reply-To: ' . $from,
        'X-Mailer: PHP/' . phpversion(),
    ];

    return implode("\r\n", $headers);
}

function smtp_read_response($socket, int $expectedCode): bool
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (preg_match('/^\d{3} /', $line)) {
            break;
        }
    }

    if (substr($response, 0, 3) !== (string)$expectedCode) {
        set_mail_error(trim($response));
        return false;
    }

    return true;
}

function smtp_escape_data(string $data): string
{
    $data = str_replace(["\r\n", "\r", "\n"], ["\r\n", "\r\n", "\r\n"], $data);
    $lines = explode("\r\n", $data);
    foreach ($lines as &$line) {
        if (isset($line[0]) && $line[0] === '.') {
            $line = '.' . $line;
        }
    }
    return implode("\r\n", $lines);
}

function send_smtp_email(string $to, string $subject, string $message, string $headers): bool
{
    $config = get_mail_config();
    $smtpHost = trim($config['smtp_host'] ?? '');
    if ($smtpHost === '') {
        set_mail_error('SMTP host is not configured.');
        return false;
    }

    $smtpPort = (int)($config['smtp_port'] ?? 587);
    $smtpSecure = strtolower(trim($config['smtp_secure'] ?? 'tls'));
    $smtpUser = trim($config['smtp_user'] ?? '');
    $smtpPass = trim($config['smtp_pass'] ?? '');
    $timeout = (int)($config['smtp_timeout'] ?? 30);
    $from = $config['mail_from'] ?? 'noreply@localhost';
    $hostname = gethostname() ?: 'localhost';

    $transport = ($smtpSecure === 'ssl' ? 'ssl://' : '') . $smtpHost;
    $socket = @stream_socket_client("{$transport}:{$smtpPort}", $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT);
    if (!$socket) {
        set_mail_error(trim((string)$errstr));
        return false;
    }
    stream_set_timeout($socket, $timeout);

    if (!smtp_read_response($socket, 220)) {
        fclose($socket);
        return false;
    }

    fwrite($socket, "EHLO {$hostname}\r\n");
    if (!smtp_read_response($socket, 250)) {
        fclose($socket);
        return false;
    }

    if ($smtpSecure === 'tls') {
        fwrite($socket, "STARTTLS\r\n");
        if (!smtp_read_response($socket, 220) || !stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            set_mail_error('Failed to negotiate STARTTLS.');
            fclose($socket);
            return false;
        }
        fwrite($socket, "EHLO {$hostname}\r\n");
        if (!smtp_read_response($socket, 250)) {
            fclose($socket);
            return false;
        }
    }

    if ($smtpUser !== '') {
        fwrite($socket, "AUTH LOGIN\r\n");
        if (!smtp_read_response($socket, 334)) {
            fclose($socket);
            return false;
        }
        fwrite($socket, base64_encode($smtpUser) . "\r\n");
        if (!smtp_read_response($socket, 334)) {
            fclose($socket);
            return false;
        }
        fwrite($socket, base64_encode($smtpPass) . "\r\n");
        if (!smtp_read_response($socket, 235)) {
            fclose($socket);
            return false;
        }
    }

    fwrite($socket, "MAIL FROM:<{$from}>\r\n");
    if (!smtp_read_response($socket, 250)) {
        fclose($socket);
        return false;
    }

    fwrite($socket, "RCPT TO:<{$to}>\r\n");
    if (!smtp_read_response($socket, 250)) {
        fclose($socket);
        return false;
    }

    fwrite($socket, "DATA\r\n");
    if (!smtp_read_response($socket, 354)) {
        fclose($socket);
        return false;
    }

    $data = $headers . "\r\n";
    $data .= "To: {$to}\r\n";
    $data .= "Subject: {$subject}\r\n\r\n";
    $data .= smtp_escape_data($message) . "\r\n.\r\n";

    fwrite($socket, $data);
    if (!smtp_read_response($socket, 250)) {
        fclose($socket);
        return false;
    }

    fwrite($socket, "QUIT\r\n");
    fclose($socket);

    return true;
}

function send_email_notification(string $to, string $subject, string $message): bool
{
    $config = get_mail_config();
    $to = trim($to);
    $subject = trim(preg_replace('/[\r\n]+/', ' ', $subject));

    if ($to === '' || $subject === '' || $message === '') {
        set_mail_error('Recipient, subject, and message are required.');
        return false;
    }

    $headers = get_email_headers();
    if (!empty($config['smtp_host'])) {
        return send_smtp_email($to, $subject, $message, $headers);
    }

    $result = @mail($to, $subject, $message, $headers);
    if (!$result) {
        set_mail_error('PHP mail() failed.');
    }
    return $result;
}

function get_ticket_notification_body(array $ticket, string $action = 'created'): string
{
    $config = get_mail_config();
    $appUrl = rtrim($config['app_url'] ?? 'http://localhost', '/');

    $body = "A ticket has been {$action} in the Laikipia County ICT Helpdesk system.\n\n";
    $body .= "Ticket ID: {$ticket['id']}\n";
    $body .= "Title: {$ticket['title']}\n";
    $body .= "Category: {$ticket['category']}\n";
    $body .= "Priority: {$ticket['priority']}\n";
    $body .= "Status: {$ticket['status']}\n\n";
    $body .= "Description:\n{$ticket['description']}\n\n";
    $body .= "View ticket: {$appUrl}/view.php?id={$ticket['id']}\n";

    return $body;
}

function notify_ticket_created(array $ticket, ?string $recipientEmail = null): array
{
    $config = get_mail_config();
    $recipients = array_filter([
        $recipientEmail,
        $config['support_email'] ?? null,
    ]);
    $recipients = array_unique($recipients);

    $subject = "New ICT Helpdesk ticket created: #{$ticket['id']} - {$ticket['title']}";
    $message = get_ticket_notification_body($ticket, 'created');

    $results = [];
    foreach ($recipients as $email) {
        $results[$email] = send_email_notification($email, $subject, $message);
    }

    return $results;
}

function notify_ticket_assigned(array $ticket, string $recipientEmail, string $assigneeName): array
{
    $config = get_mail_config();
    $subject = "ICT Helpdesk ticket assigned to you: #{$ticket['id']} - {$ticket['title']}";
    $message = get_ticket_notification_body($ticket, 'assigned');
    $message .= "\nAssigned to: {$assigneeName}\n";
    $message .= "\nYou can view the ticket here: " . rtrim($config['app_url'] ?? 'http://localhost', '/') . "/view.php?id={$ticket['id']}\n";

    $recipients = array_unique(array_filter([
        $recipientEmail,
        $config['support_email'] ?? null,
    ]));

    $results = [];
    foreach ($recipients as $email) {
        $results[$email] = send_email_notification($email, $subject, $message);
    }

    return $results;
}

function notify_ticket_rated(array $ticket, string $officerEmail, int $rating, ?string $comment = null): array
{
    $config = get_mail_config();
    $subject = "Your work on ticket #{$ticket['id']} has been rated";
    $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
    $message = "A client has rated your work on ticket #{$ticket['id']}.\n\n";
    $message .= "Rating: {$stars} ({$rating}/5)\n";
    if ($comment) {
        $message .= "Comment: {$comment}\n";
    }
    $message .= "\nTicket: {$ticket['title']}\n";
    $message .= "View ticket: " . rtrim($config['app_url'] ?? 'http://localhost', '/') . "/view.php?id={$ticket['id']}\n";

    return [$officerEmail => send_email_notification($officerEmail, $subject, $message)];
}

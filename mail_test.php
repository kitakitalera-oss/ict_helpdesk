<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/mail.php';

$config = require __DIR__ . '/includes/config.php';

render_page_top('Mail Test | ICT Helpdesk', '');

$ticket = [
    'id' => 999,
    'title' => 'Test Ticket Notification',
    'description' => "This is a test notification message from the ICT Helpdesk system.",
    'priority' => 'Medium',
    'category' => 'General',
    'status' => 'Open',
];

$recipient = $_GET['to'] ?? ($_SESSION['user_email'] ?? '');
$results = notify_ticket_created($ticket, $recipient ?: null);
$method = !empty($config['smtp_host']) ? 'SMTP' : 'PHP mail()';
 $lastError = get_last_mail_error();
?>
<div class="card" style="max-width: 720px; margin: 0 auto;">
    <h1 class="page-title">Email Notification Test</h1>
    <p class="subtitle">This page sends a test notification using the existing mail helper.</p>

    <div class="message" style="background:#eef6ff; border:1px solid #b6d4ff; color:#1f4f80;">
        <strong>Method:</strong> <?= htmlspecialchars($method) ?><br>
        <strong>Recipient:</strong> <?= htmlspecialchars($recipient ?: 'none configured') ?><br>
        <strong>Support address:</strong> <?= htmlspecialchars($config['support_email'] ?? 'not set') ?><br>
        <strong>SMTP host:</strong> <?= htmlspecialchars($config['smtp_host'] ?: 'not configured') ?><br>
        <strong>Last error:</strong> <?= htmlspecialchars($lastError ?: 'none') ?><br>
    </div>

    <div style="margin-top:1rem;">
        <h2>Send Results</h2>
        <pre><?php var_export($results); ?></pre>
    </div>

    <p class="subtitle" style="margin-top: 1rem;">Use <code>?to=your@email.com</code> to override the recipient.</p>
    <p class="subtitle" style="margin-top: 0.5rem;">If SMTP is enabled, set SMTP credentials in <code>includes/config.php</code>.</p>
</div>
<?php render_page_bottom();

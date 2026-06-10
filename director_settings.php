<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';
require __DIR__ . '/includes/settings.php';

require_login();
require_role(['director']);
ensure_tickets_table_exists($conn);
ensure_users_table_exists($conn);
ensure_settings_table_exists($conn);

$errors = [];
$success = '';

$notificationEmail = get_setting($conn, 'director_notification_email', '');
$dashboardTitle = get_setting($conn, 'director_dashboard_title', 'Director Dashboard');
$dashboardSubtitle = get_setting($conn, 'director_dashboard_subtitle', 'Manage director-level preferences and monitor the team.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $notificationEmail = trim($_POST['notification_email'] ?? '');
    $dashboardTitle = trim($_POST['dashboard_title'] ?? '');
    $dashboardSubtitle = trim($_POST['dashboard_subtitle'] ?? '');

    if ($notificationEmail !== '' && !filter_var($notificationEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid notification email address.';
    }
    if ($dashboardTitle === '') {
        $errors[] = 'Dashboard title cannot be empty.';
    }
    if ($dashboardSubtitle === '') {
        $errors[] = 'Dashboard subtitle cannot be empty.';
    }

    if (empty($errors)) {
        set_setting($conn, 'director_notification_email', $notificationEmail);
        set_setting($conn, 'director_dashboard_title', $dashboardTitle);
        set_setting($conn, 'director_dashboard_subtitle', $dashboardSubtitle);

        $success = 'Director preferences were saved successfully.';
    }
}

$ticketCount = (int) $conn->query('SELECT COUNT(*) FROM tickets')->fetchColumn();
$openCount = (int) $conn->query("SELECT COUNT(*) FROM tickets WHERE status = 'Open'")->fetchColumn();
$assignedCount = (int) $conn->query("SELECT COUNT(*) FROM tickets WHERE status = 'Assigned'")->fetchColumn();
$officerCount = (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'officer'")->fetchColumn();
$directorCount = (int) $conn->query("SELECT COUNT(*) FROM users WHERE role = 'director'")->fetchColumn();
$userCount = (int) $conn->query('SELECT COUNT(*) FROM users')->fetchColumn();

render_page_top('Director Settings | ICT Helpdesk', 'director');
?>
<div class="card" style="max-width: 1100px; margin: 0 auto;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title">Director Settings</h1>
            <p class="subtitle">Manage director-level settings, review team counts, and access user management.</p>
        </div>
        <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
            <a href="director.php" class="button" style="background:#2563eb;">Director Panel</a>
            <a href="manage_users.php" class="button" style="background:#f59e0b;">Manage Users</a>
        </div>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:1rem;">
        <div class="card card-sm">
            <h2>Tickets</h2>
            <p>Total tickets: <strong><?= $ticketCount ?></strong></p>
            <p>Open: <strong><?= $openCount ?></strong></p>
            <p>Assigned: <strong><?= $assignedCount ?></strong></p>
        </div>
        <div class="card card-sm">
            <h2>Users</h2>
            <p>Total users: <strong><?= $userCount ?></strong></p>
            <p>Officers: <strong><?= $officerCount ?></strong></p>
            <p>Directors: <strong><?= $directorCount ?></strong></p>
        </div>
        <div class="card card-sm">
            <h2>Quick Access</h2>
            <p><a href="manage_users.php">Promote officers</a></p>
            <p><a href="director.php">Assign unassigned tickets</a></p>
            <p><a href="report.php">View reports</a></p>
        </div>
    </div>

    <div class="card" style="margin-top: 1.5rem;">
        <h2 style="margin-top:0;">Director Preferences</h2>
        <?php if (!empty($errors)): ?>
            <div class="message error">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php elseif (!empty($success)): ?>
            <div class="message success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
            <div class="form-group">
                <label for="notification_email">Notification Email</label>
                <input type="email" id="notification_email" name="notification_email" value="<?= htmlspecialchars($notificationEmail) ?>" placeholder="Enter a notification address">
                <p class="subtitle" style="margin-top:0.5rem;">Notifications about ticket assignments and director updates will be sent here.</p>
            </div>

            <div class="form-group">
                <label for="dashboard_title">Dashboard Title</label>
                <input type="text" id="dashboard_title" name="dashboard_title" value="<?= htmlspecialchars($dashboardTitle) ?>" required>
            </div>

            <div class="form-group">
                <label for="dashboard_subtitle">Dashboard Subtitle</label>
                <textarea id="dashboard_subtitle" name="dashboard_subtitle" rows="3" style="width:100%; padding:1rem; border:1px solid #dde2e6; border-radius:1rem; font-size:1rem;" required><?= htmlspecialchars($dashboardSubtitle) ?></textarea>
            </div>

            <button type="submit" class="button" style="margin-top: 1rem;">Save Preferences</button>
        </form>
    </div>
</div>
<?php render_page_bottom(); ?>

<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';

ensure_users_table_exists($conn);
require_login();

$userCount = 0;
$assignedTickets = [];
try {
    if (is_director() || is_officer()) {
        $userCount = (int) $conn->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }
    if (is_officer()) {
        $assignedTickets = fetch_assigned_tickets_for_officer($conn, $_SESSION['user_id']);
    }
} catch (Exception $e) {
    $userCount = 0;
}

render_page_top('Dashboard | Laikipia County ICT Helpdesk', 'dashboard');
?>
<?php if (is_officer() && !empty($assignedTickets)): ?>
    <div class="message success" style="max-width: 860px; margin: 0 auto 1rem;">
        <strong>New assignment:</strong> You have <?= count($assignedTickets) ?> assigned ticket<?= count($assignedTickets) === 1 ? '' : 's' ?>.
        <a href="list.php" style="text-decoration:underline; color:#1d4ed8;">View your tickets</a>.
    </div>
<?php endif; ?>
<div class="card">
    <h1 class="page-title">Laikipia County ICT Support Dashboard</h1>
    <p class="subtitle">Hello, <?= current_user_name() ?>. Welcome to the Laikipia County ICT Helpdesk system. Use the navigation above to manage support tickets and requests.</p>
    <div class="grid">
        <div class="card card-sm">
            <h2>Account</h2>
            <p>Logged in as <strong><?= htmlspecialchars($_SESSION['user_email']) ?></strong>.</p>
        </div>
        <?php if (is_director() || is_officer()): ?>
            <div class="card card-sm">
                <h2>Users</h2>
                <p>There are currently <strong><?= $userCount ?></strong> registered user<?= $userCount === 1 ? '' : 's' ?>.</p>
            </div>
        <?php endif; ?>
        <div class="card card-sm">
            <h2>Quick Actions</h2>
            <p><a href="add.php">Create a new ticket</a></p>
            <?php if (is_director() || is_officer()): ?>
                <p><a href="list.php">View all tickets</a></p>
            <?php endif; ?>
        </div>
        <?php if (is_director()): ?>
            <div class="card card-sm" style="background-color: #f3f4f6; border-left: 4px solid #2563eb;">
                <h2 style="color: #2563eb;">Admin Panel</h2>
                <p><a href="director.php" style="font-weight: 500; color: #2563eb;">📊 Director Panel</a> - View and assign unassigned tickets</p>
                <p><a href="manage_users.php" style="font-weight: 500; color: #2563eb;">👥 Manage Users</a> - Promote officers and update roles</p>
                <p><a href="director_settings.php" style="font-weight: 500; color: #2563eb;">⚙️ Director Settings</a> - Configure dashboard preferences</p>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php render_page_bottom(); ?>

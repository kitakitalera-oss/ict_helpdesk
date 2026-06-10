<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';

require_login();
ensure_tickets_table_exists($conn);

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$ticketId) {
    header('Location: view.php');
    exit;
}

$ticket = fetch_ticket($conn, $ticketId);
if (!$ticket) {
    header('Location: view.php');
    exit;
}

if ($ticket['status'] === 'Closed') {
    header('Location: view.php?id=' . $ticketId);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare('UPDATE tickets SET status = ?, closed_by = ?, closed_at = NOW() WHERE id = ?');
    $stmt->execute(['Closed', $_SESSION['user_id'], $ticketId]);
    header('Location: view.php?id=' . $ticketId);
    exit;
}

render_page_top('Close Ticket | ICT Helpdesk', 'close');
?>
<div class="card" style="max-width: 720px; margin: 0 auto;">
    <h1 class="page-title">Close Ticket #<?= $ticketId ?></h1>
    <p class="subtitle">Confirm that this ticket has been resolved and close it.</p>

    <div class="message" style="background:#fff7e0; border:1px solid #ffd27a; color:#7a5300;">
        <strong>Ticket:</strong> <?= htmlspecialchars($ticket['title']) ?><br>
        <strong>Status:</strong> <?= htmlspecialchars($ticket['status']) ?><br>
        <strong>Assigned to:</strong> <?= htmlspecialchars($ticket['assignee_name'] ?? 'Unassigned') ?>
    </div>

    <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?id=' . $ticketId) ?>">
        <button type="submit" class="button" style="margin-top: 1rem; background:#16a34a;">Close Ticket</button>
    </form>

    <p class="subtitle" style="margin-top: 1rem;">If you do not want to close this ticket, return to <a href="view.php?id=<?= $ticketId ?>">ticket details</a>.</p>
</div>
<?php render_page_bottom(); ?>

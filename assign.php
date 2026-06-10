<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';
require __DIR__ . '/includes/mail.php';

require_login();
require_role(['director']);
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

$errors = [];
$selectedUser = $ticket['assigned_to'] ?? null;
$users = fetch_officers($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedUser = filter_input(INPUT_POST, 'assigned_to', FILTER_VALIDATE_INT);
    if (!$selectedUser) {
        $errors[] = 'Please select a valid user to assign this ticket to.';
    }

    if (empty($errors)) {
        $update = $conn->prepare('UPDATE tickets SET assigned_to = ?, status = ? WHERE id = ?');
        $status = $selectedUser ? 'Assigned' : 'Open';
        $update->execute([$selectedUser, $status, $ticketId]);

        $assignedUser = fetch_user_by_id($conn, $selectedUser);
        if ($assignedUser) {
            $ticket['assigned_to'] = $assignedUser['id'];
            $ticket['assignee_name'] = $assignedUser['name'];
            notify_ticket_assigned($ticket, $assignedUser['email'], $assignedUser['name']);
        }

        header('Location: view.php?id=' . $ticketId);
        exit;
    }
}

render_page_top('Assign Ticket | ICT Helpdesk', 'assign');
?>
<div class="card" style="max-width: 720px; margin: 0 auto;">
    <h1 class="page-title">Assign Ticket #<?= $ticketId ?></h1>
    <p class="subtitle">Choose a team member to take ownership of this ticket.</p>

    <?php if (!empty($errors)): ?>
        <div class="message error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?id=' . $ticketId) ?>">
        <div class="form-group">
            <label for="assigned_to">Assign To</label>
            <select id="assigned_to" name="assigned_to" style="width:100%; padding:0.95rem 1rem; border:1px solid #dde2e6; border-radius:0.85rem;">
                <option value="">Select a user</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= $user['id'] ?>"<?= $selectedUser == $user['id'] ? ' selected' : '' ?>><?= htmlspecialchars($user['name'] . ' (' . $user['email'] . ')') ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="button" style="margin-top: 1rem;">Assign Ticket</button>
    </form>

    <p class="subtitle" style="margin-top: 1rem;">Return to <a href="view.php?id=<?= $ticketId ?>">ticket details</a> when finished.</p>
</div>
<?php render_page_bottom(); ?>

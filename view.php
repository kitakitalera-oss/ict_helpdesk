<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';
require __DIR__ . '/includes/mail.php';

require_login();
ensure_tickets_table_exists($conn);

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$ticket = $ticketId ? fetch_ticket($conn, $ticketId) : null;
$tickets = fetch_tickets($conn);

// handle rating submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (trim($_POST['action'] ?? '') === 'submit_rating')) {
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $rating_comment = trim($_POST['rating_comment'] ?? '');

    if (!$ticket) {
        $errors[] = 'Ticket not found.';
    } elseif ((int)($ticket['created_by'] ?? 0) !== (int)($_SESSION['user_id'] ?? 0)) {
        $errors[] = 'You can only rate your own tickets.';
    } elseif ($ticket['status'] !== 'Closed') {
        $errors[] = 'Ticket must be closed before rating.';
    } elseif ($rating < 1 || $rating > 5) {
        $errors[] = 'Please select a rating between 1 and 5.';
    }

    if (empty($errors)) {
        if (save_ticket_rating($conn, $ticket['id'], $rating, $rating_comment)) {
            // notify officer of the rating
            if (!empty($ticket['assigned_to'])) {
                $officer = fetch_user_by_id($conn, $ticket['assigned_to']);
                if ($officer) {
                    notify_ticket_rated($ticket, $officer['email'], $rating, $rating_comment);
                }
            }
            header('Location: view.php?id=' . $ticket['id'] . '&rated=1');
            exit;
        } else {
            $errors[] = 'Failed to save rating. Please try again.';
        }
    }
}

render_page_top('View Tickets | ICT Helpdesk', 'view');
?>
<div class="card" style="max-width: 1100px; margin: 0 auto;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title">Tickets</h1>
            <p class="subtitle">Review your helpdesk requests, assign tasks, or close resolved tickets.</p>
        </div>
        <a href="add.php" class="button" style="max-width:220px;">Create Ticket</a>
    </div>

    <?php if ($ticket): ?>
        <div class="card" style="margin-bottom: 1.5rem;">
            <h2 style="margin-top:0;">Ticket #<?= $ticket['id'] ?>: <?= htmlspecialchars($ticket['title']) ?></h2>
            <p><?= nl2br(htmlspecialchars($ticket['description'])) ?></p>
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.75rem; margin-top: 1rem;">
                <div><strong>Status</strong><div style="margin-top:0.35rem;"><?= format_ticket_state($ticket['status']) ?></div></div>
                <div><strong>Category</strong><div style="margin-top:0.35rem;"><?= htmlspecialchars($ticket['category']) ?></div></div>
                <div><strong>Priority</strong><div style="margin-top:0.35rem;"><?= htmlspecialchars($ticket['priority']) ?></div></div>
                <div><strong>Created by</strong><div style="margin-top:0.35rem;"><?= htmlspecialchars($ticket['creator_name'] ?? $_SESSION['user_name']) ?></div></div>
                <div><strong>Assigned to</strong><div style="margin-top:0.35rem;"><?= htmlspecialchars($ticket['assignee_name'] ?? 'Unassigned') ?></div></div>
                <div><strong>Closed by</strong><div style="margin-top:0.35rem;"><?= htmlspecialchars($ticket['closer_name'] ?? '-') ?></div></div>
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:0.75rem; margin-top:1.25rem;">
                <?php if ($ticket['status'] !== 'Closed'): ?>
                    <a href="edit.php?id=<?= $ticket['id'] ?>" class="button" style="max-width:180px; background:#2f80ed;">Edit</a>
                    <?php if (is_director()): ?>
                        <a href="assign.php?id=<?= $ticket['id'] ?>" class="button" style="max-width:180px; background:#f59e0b;">Assign</a>
                    <?php endif; ?>
                    <a href="close.php?id=<?= $ticket['id'] ?>" class="button" style="max-width:180px; background:#16a34a;">Close</a>
                <?php endif; ?>
            </div>

            <?php if ($ticket['status'] === 'Closed' && isset($_SESSION['user_id']) && $_SESSION['user_id'] == $ticket['created_by']): ?>
                <div style="margin-top:1rem;">
                    <?php if (empty($ticket['rating'])): ?>
                        <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF'] . '?id=' . $ticket['id']) ?>">
                            <input type="hidden" name="action" value="submit_rating">
                            <div class="form-group">
                                <label><strong>Rate the service</strong></label>
                                <div class="rating" style="direction: rtl;">
                                    <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                                    <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                                    <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                                    <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                                    <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="rating_comment">Comment (optional)</label>
                                <textarea id="rating_comment" name="rating_comment" placeholder="Any additional feedback (optional)"></textarea>
                            </div>
                            <button type="submit" class="button" style="max-width:220px;">Submit rating</button>
                        </form>
                    <?php else: ?>
                        <div class="message success">
                            <strong>Your rating:</strong>
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <?php if ($i <= (int)$ticket['rating']): ?>
                                    <span style="color:#f59e0b; font-size:1.25rem;">★</span>
                                <?php else: ?>
                                    <span style="color:#ddd; font-size:1.25rem;">★</span>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if (!empty($ticket['rating_comment'])): ?>
                                <div style="margin-top:0.5rem;"><?= nl2br(htmlspecialchars($ticket['rating_comment'])) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2 style="margin-top:0;">All Tickets</h2>
        <?php if (empty($tickets)): ?>
            <p class="subtitle">No tickets have been created yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; border-bottom:1px solid #dde2e6;">
                            <th style="padding:0.85rem 0.75rem;">ID</th>
                            <th style="padding:0.85rem 0.75rem;">Title</th>
                            <th style="padding:0.85rem 0.75rem;">Status</th>
                            <th style="padding:0.85rem 0.75rem;">Priority</th>
                            <th style="padding:0.85rem 0.75rem;">Assigned</th>
                            <th style="padding:0.85rem 0.75rem;">Created</th>
                            <th style="padding:0.85rem 0.75rem;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tickets as $row): ?>
                            <tr style="border-bottom:1px solid #f0f2f5;">
                                <td style="padding:0.95rem 0.75rem;">#<?= $row['id'] ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($row['title']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= format_ticket_state($row['status']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($row['priority']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($row['assignee_name'] ?? 'Unassigned') ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($row['created_at']) ?></td>
                                <td style="padding:0.95rem 0.75rem;">
                                    <a href="view.php?id=<?= $row['id'] ?>">View</a>
                                    <?php if ($row['status'] !== 'Closed'): ?>
                                        | <a href="edit.php?id=<?= $row['id'] ?>">Edit</a>
                                        <?php if (is_director()): ?>
                                            | <a href="assign.php?id=<?= $row['id'] ?>">Assign</a>
                                        <?php endif; ?>
                                        | <a href="close.php?id=<?= $row['id'] ?>">Close</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php render_page_bottom(); ?>

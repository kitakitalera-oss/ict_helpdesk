<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';
require __DIR__ . '/includes/settings.php';

require_login();
require_role(['director']);
ensure_tickets_table_exists($conn);
ensure_settings_table_exists($conn);

$directorTitle = get_setting($conn, 'director_dashboard_title', 'Director Panel');
$directorSubtitle = get_setting($conn, 'director_dashboard_subtitle', 'Review client requests and assign officers to tickets.');

$stmt = $conn->query(
    'SELECT t.*, creator.name AS creator_name, assignee.name AS assignee_name
     FROM tickets t
     LEFT JOIN users creator ON t.created_by = creator.id
     LEFT JOIN users assignee ON t.assigned_to = assignee.id
     WHERE t.assigned_to IS NULL AND t.status != "Closed"
     ORDER BY t.created_at DESC'
);
$unassignedTickets = $stmt->fetchAll();

// get recently rated tickets
$stmt = $conn->query(
    'SELECT t.id, t.title, t.rating, t.rating_comment, assignee.name AS officer_name, t.updated_at
     FROM tickets t
     LEFT JOIN users assignee ON t.assigned_to = assignee.id
     WHERE t.rating IS NOT NULL
     ORDER BY t.updated_at DESC
     LIMIT 5'
);
$ratedTickets = $stmt->fetchAll();

render_page_top('Director Panel | ICT Helpdesk', 'director');
?>
<div class="card" style="max-width: 1100px; margin: 0 auto;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title"><?= htmlspecialchars($directorTitle) ?></h1>
            <p class="subtitle"><?= htmlspecialchars($directorSubtitle) ?></p>
        </div>
        <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
            <a href="manage_users.php" class="button" style="background:#2563eb;">Manage Users</a>
            <a href="officer_performance.php" class="button" style="background:#8b5cf6;">Officer Performance</a>
            <a href="director_settings.php" class="button" style="background:#14b8a6;">Director Settings</a>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Recent Ratings</h2>
        <?php if (empty($ratedTickets)): ?>
            <p class="subtitle">No tickets have been rated yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; border-bottom:1px solid #dde2e6; background:#f3f6fb;">
                            <th style="padding:0.85rem 0.75rem;">Ticket</th>
                            <th style="padding:0.85rem 0.75rem;">Officer</th>
                            <th style="padding:0.85rem 0.75rem;">Rating</th>
                            <th style="padding:0.85rem 0.75rem;">Feedback</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ratedTickets as $rated): ?>
                            <tr style="border-bottom:1px solid #f0f2f5;">
                                <td style="padding:0.95rem 0.75rem;"><a href="view.php?id=<?= $rated['id'] ?>">#<?= $rated['id'] ?> - <?= htmlspecialchars($rated['title']) ?></a></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($rated['officer_name'] ?? 'Unknown') ?></td>
                                <td style="padding:0.95rem 0.75rem;">
                                    <span style="font-size:1.1rem;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= (int)$rated['rating']): ?>
                                                <span style="color:#f59e0b;">★</span>
                                            <?php else: ?>
                                                <span style="color:#ddd;">★</span>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </span>
                                </td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars(substr($rated['rating_comment'] ?? '', 0, 50)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Unassigned Tickets</h2>
        <?php if (empty($unassignedTickets)): ?>
            <p class="subtitle">There are no unassigned tickets at the moment.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; border-bottom:1px solid #dde2e6;">
                            <th style="padding:0.85rem 0.75rem;">ID</th>
                            <th style="padding:0.85rem 0.75rem;">Title</th>
                            <th style="padding:0.85rem 0.75rem;">Created by</th>
                            <th style="padding:0.85rem 0.75rem;">Priority</th>
                            <th style="padding:0.85rem 0.75rem;">Created</th>
                            <th style="padding:0.85rem 0.75rem;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unassignedTickets as $ticket): ?>
                            <tr style="border-bottom:1px solid #f0f2f5;">
                                <td style="padding:0.95rem 0.75rem;">#<?= $ticket['id'] ?></td>
                                <td style="padding:0.95rem 0.75rem;"><a href="view.php?id=<?= $ticket['id'] ?>"><?= htmlspecialchars($ticket['title']) ?></a></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($ticket['creator_name'] ?? 'Unknown') ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($ticket['priority']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($ticket['created_at']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><a href="assign.php?id=<?= $ticket['id'] ?>">Assign to Officer</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php render_page_bottom(); ?>

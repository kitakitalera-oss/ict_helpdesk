<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';

require_login();
require_role(['director', 'officer']);
ensure_tickets_table_exists($conn);

$tickets = fetch_tickets($conn);
render_page_top('Ticket List | ICT Helpdesk', 'list');
?>
<div class="card" style="max-width: 1100px; margin: 0 auto;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title">Ticket List</h1>
            <p class="subtitle">Browse all ICT helpdesk tickets and manage them from one place.</p>
        </div>
        <a href="add.php" class="button" style="max-width:220px;">Add Ticket</a>
    </div>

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
                            <td style="padding:0.95rem 0.75rem;"><a href="view.php?id=<?= $row['id'] ?>"><?= htmlspecialchars($row['title']) ?></a></td>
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
<?php render_page_bottom(); ?>

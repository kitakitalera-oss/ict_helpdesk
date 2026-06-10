<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';

require_login();require_role(['director', 'officer']);ensure_tickets_table_exists($conn);

$tickets = fetch_tickets($conn);

$statusCounts = array_fill_keys(get_ticket_statuses(), 0);
$priorityCounts = array_fill_keys(get_ticket_priorities(), 0);
$categoryCounts = array_fill_keys(get_ticket_categories(), 0);
$unassignedCount = 0;

foreach ($tickets as $ticket) {
    if (isset($statusCounts[$ticket['status']])) {
        $statusCounts[$ticket['status']]++;
    }
    if (isset($priorityCounts[$ticket['priority']])) {
        $priorityCounts[$ticket['priority']]++;
    }
    if (isset($categoryCounts[$ticket['category']])) {
        $categoryCounts[$ticket['category']]++;
    }
    if (empty($ticket['assigned_to'])) {
        $unassignedCount++;
    }
}

$totalTickets = count($tickets);
$assignedCount = $totalTickets - $unassignedCount;

render_page_top('Reports | Laikipia County ICT Helpdesk', 'report');
?>
<div class="card" style="max-width: 1100px; margin: 0 auto;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title">Laikipia County Support Ticket Reports</h1>
            <p class="subtitle">Review ICT support ticket volume, status, priority, and category distribution across the county.</p>
        </div>
        <a href="add.php" class="button" style="max-width:220px;">Add Ticket</a>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="card card-sm">
            <h2>Total Tickets</h2>
            <p style="font-size:2rem; margin:0.5rem 0; font-weight:700;"><?= $totalTickets ?></p>
        </div>
        <div class="card card-sm">
            <h2>Open Tickets</h2>
            <p style="font-size:2rem; margin:0.5rem 0; font-weight:700;"><?= $statusCounts['Open'] ?? 0 ?></p>
        </div>
        <div class="card card-sm">
            <h2>Assigned Tickets</h2>
            <p style="font-size:2rem; margin:0.5rem 0; font-weight:700;"><?= $assignedCount ?></p>
        </div>
        <div class="card card-sm">
            <h2>Closed Tickets</h2>
            <p style="font-size:2rem; margin:0.5rem 0; font-weight:700;"><?= $statusCounts['Closed'] ?? 0 ?></p>
        </div>
    </div>

    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="card card-sm">
            <h2>Status Breakdown</h2>
            <ul style="padding-left:1.1rem; margin:0;">
                <?php foreach ($statusCounts as $status => $count): ?>
                    <li><?= htmlspecialchars($status) ?>: <?= $count ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="card card-sm">
            <h2>Priority Breakdown</h2>
            <ul style="padding-left:1.1rem; margin:0;">
                <?php foreach ($priorityCounts as $priority => $count): ?>
                    <li><?= htmlspecialchars($priority) ?>: <?= $count ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div class="card card-sm">
            <h2>Category Breakdown</h2>
            <ul style="padding-left:1.1rem; margin:0;">
                <?php foreach ($categoryCounts as $category => $count): ?>
                    <li><?= htmlspecialchars($category) ?>: <?= $count ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Latest Tickets</h2>
        <?php if (empty($tickets)): ?>
            <p class="subtitle">No tickets available yet to report.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; border-bottom:1px solid #dde2e6;">
                            <th style="padding:0.85rem 0.75rem;">ID</th>
                            <th style="padding:0.85rem 0.75rem;">Title</th>
                            <th style="padding:0.85rem 0.75rem;">Status</th>
                            <th style="padding:0.85rem 0.75rem;">Priority</th>
                            <th style="padding:0.85rem 0.75rem;">Created</th>
                            <th style="padding:0.85rem 0.75rem;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($tickets, 0, 10) as $ticket): ?>
                            <tr style="border-bottom:1px solid #f0f2f5;">
                                <td style="padding:0.95rem 0.75rem;">#<?= $ticket['id'] ?></td>
                                <td style="padding:0.95rem 0.75rem;"><a href="view.php?id=<?= $ticket['id'] ?>"><?= htmlspecialchars($ticket['title']) ?></a></td>
                                <td style="padding:0.95rem 0.75rem;"><?= format_ticket_state($ticket['status']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($ticket['priority']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($ticket['created_at']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><a href="view.php?id=<?= $ticket['id'] ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php render_page_bottom(); ?>

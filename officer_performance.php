<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';

require_login();
require_role(['director']);
ensure_tickets_table_exists($conn);

$officerStats = fetch_all_officer_stats($conn);

render_page_top('Officer Performance Report | ICT Helpdesk', 'report');
?>
<div class="card" style="max-width: 1200px; margin: 0 auto;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title">Officer Performance</h1>
            <p class="subtitle">View team member statistics and customer satisfaction ratings.</p>
        </div>
    </div>

    <?php if (empty($officerStats)): ?>
        <p class="subtitle">No officers have been assigned tickets yet.</p>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align:left; border-bottom:1px solid #dde2e6; background:#f3f6fb;">
                        <th style="padding:0.85rem 0.75rem;">Officer</th>
                        <th style="padding:0.85rem 0.75rem;">Email</th>
                        <th style="padding:0.85rem 0.75rem;">Total Tickets</th>
                        <th style="padding:0.85rem 0.75rem;">Closed</th>
                        <th style="padding:0.85rem 0.75rem;">Avg Rating</th>
                        <th style="padding:0.85rem 0.75rem;">Ratings</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($officerStats as $officer): ?>
                        <tr style="border-bottom:1px solid #f0f2f5;">
                            <td style="padding:0.95rem 0.75rem;"><strong><?= htmlspecialchars($officer['name']) ?></strong></td>
                            <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($officer['email']) ?></td>
                            <td style="padding:0.95rem 0.75rem;"><?= (int)($officer['total_tickets'] ?? 0) ?></td>
                            <td style="padding:0.95rem 0.75rem;"><?= (int)($officer['closed_tickets'] ?? 0) ?></td>
                            <td style="padding:0.95rem 0.75rem;">
                                <?php if ((float)($officer['avg_rating'] ?? 0) > 0): ?>
                                    <span style="font-size:1.1rem;">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= (float)$officer['avg_rating']): ?>
                                                <span style="color:#f59e0b;">★</span>
                                            <?php else: ?>
                                                <span style="color:#ddd;">★</span>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </span>
                                    <span style="margin-left:0.5rem;"><?= number_format((float)$officer['avg_rating'], 2) ?></span>
                                <?php else: ?>
                                    <span style="color:#999;">-</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:0.95rem 0.75rem;"><?= (int)($officer['rating_count'] ?? 0) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php render_page_bottom(); ?>

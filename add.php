<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';
require __DIR__ . '/includes/mail.php';

require_login();
ensure_tickets_table_exists($conn);

$errors = [];
$title = '';
$description = '';
$category = 'General';
$priority = 'Medium';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $priority = trim($_POST['priority'] ?? 'Medium');

    if ($title === '') {
        $errors[] = 'Ticket title is required.';
    }
    if ($description === '') {
        $errors[] = 'Please provide a description for the ticket.';
    }
    if (!in_array($priority, get_ticket_priorities(), true)) {
        $errors[] = 'Invalid priority selected.';
    }
    if (!in_array($category, get_ticket_categories(), true)) {
        $errors[] = 'Invalid category selected.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('INSERT INTO tickets (title, description, priority, category, created_by) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$title, $description, $priority, $category, $_SESSION['user_id']]);
        $ticketId = (int)$conn->lastInsertId();

        $ticket = [
            'id' => $ticketId,
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
            'category' => $category,
            'status' => 'Open',
        ];
        notify_ticket_created($ticket, $_SESSION['user_email'] ?? null);

        header('Location: view.php?id=' . $ticketId);
        exit;
    }
}

render_page_top('Add Ticket | ICT Helpdesk', 'add');
?>
<div class="card" style="max-width: 720px; margin: 0 auto;">
    <h1 class="page-title">Add New Ticket</h1>
    <p class="subtitle">Submit a new support request to the ICT helpdesk team.</p>

    <?php if (!empty($errors)): ?>
        <div class="message error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= htmlspecialchars($title) ?>" required>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="6" style="width:100%; padding:1rem; border:1px solid #dde2e6; border-radius:1rem; font-size:1rem;" required><?= htmlspecialchars($description) ?></textarea>
        </div>

        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem;">
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category" style="width:100%; padding:0.95rem 1rem; border:1px solid #dde2e6; border-radius:0.85rem;">
                    <?php foreach (get_ticket_categories() as $option): ?>
                        <option value="<?= htmlspecialchars($option) ?>"<?= $category === $option ? ' selected' : '' ?>><?= htmlspecialchars($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority" style="width:100%; padding:0.95rem 1rem; border:1px solid #dde2e6; border-radius:0.85rem;">
                    <?php foreach (get_ticket_priorities() as $option): ?>
                        <option value="<?= htmlspecialchars($option) ?>"<?= $priority === $option ? ' selected' : '' ?>><?= htmlspecialchars($option) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <button type="submit" class="button" style="margin-top: 1rem;">Submit Ticket</button>
    </form>
</div>
<?php render_page_bottom(); ?>

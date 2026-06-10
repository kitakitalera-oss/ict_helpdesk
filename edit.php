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

$errors = [];
$title = $ticket['title'];
$description = $ticket['description'];
$priority = $ticket['priority'];
$category = $ticket['category'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = trim($_POST['priority'] ?? 'Medium');
    $category = trim($_POST['category'] ?? 'General');

    if ($title === '') {
        $errors[] = 'Ticket title is required.';
    }
    if ($description === '') {
        $errors[] = 'Description is required.';
    }
    if (!in_array($priority, get_ticket_priorities(), true)) {
        $errors[] = 'Invalid priority selected.';
    }
    if (!in_array($category, get_ticket_categories(), true)) {
        $errors[] = 'Invalid category selected.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('UPDATE tickets SET title = ?, description = ?, priority = ?, category = ? WHERE id = ?');
        $stmt->execute([$title, $description, $priority, $category, $ticketId]);
        header('Location: view.php?id=' . $ticketId);
        exit;
    }
}

render_page_top('Edit Ticket | ICT Helpdesk', 'edit');
?>
<div class="card" style="max-width: 720px; margin: 0 auto;">
    <h1 class="page-title">Edit Ticket #<?= $ticketId ?></h1>
    <p class="subtitle">Update the ticket details before assigning or closing it.</p>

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

        <button type="submit" class="button" style="margin-top: 1rem;">Save Changes</button>
    </form>

    <p class="subtitle" style="margin-top: 1rem;">You can return to the <a href="view.php?id=<?= $ticketId ?>">ticket details</a> page anytime.</p>
</div>
<?php render_page_bottom(); ?>

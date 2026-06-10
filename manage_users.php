<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';

require_login();
require_role(['director']);
ensure_users_table_exists($conn);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_officer') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($name === '') {
            $errors[] = 'Name is required.';
        }
        if ($email === '') {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($password === '') {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Password confirmation does not match.';
        }

        if (empty($errors)) {
            $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'A user with that email already exists.';
            }
        }

        if (empty($errors)) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            $insert->execute([$name, $email, $hashedPassword, 'officer']);
            $success = 'Officer account created successfully.';
        }
    } elseif ($action === 'update_role') {
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $role = trim($_POST['role'] ?? '');
        $allowedRoles = ['client', 'officer', 'director'];

        if (!$userId) {
            $errors[] = 'Invalid user selected.';
        }
        if (!in_array($role, $allowedRoles, true)) {
            $errors[] = 'Invalid role selected.';
        }
        if ($userId === $_SESSION['user_id'] && $role !== 'director') {
            $errors[] = 'You cannot change your own role from this page.';
        }

        if (empty($errors)) {
            $update = $conn->prepare('UPDATE users SET role = ? WHERE id = ?');
            $update->execute([$role, $userId]);
            $success = 'User role updated successfully.';
        }
    }
}

$users = fetch_all_users($conn);

render_page_top('Manage Users | ICT Helpdesk', 'director');
?>
<div class="card" style="max-width: 1100px; margin: 0 auto;">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="page-title">Manage Users</h1>
            <p class="subtitle">Promote officers, review user roles, and manage access from a single page.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="message error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif (!empty($success)): ?>
        <div class="message success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <div class="card" style="margin-bottom: 1.5rem;">
        <h2 style="margin-top:0;">Create Officer</h2>
        <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
            <input type="hidden" name="action" value="create_officer">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="button" style="margin-top: 1rem;">Create Officer</button>
        </form>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Registered Users</h2>
        <?php if (empty($users)): ?>
            <p class="subtitle">No users have been registered yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align:left; border-bottom:1px solid #dde2e6;">
                            <th style="padding:0.85rem 0.75rem;">Name</th>
                            <th style="padding:0.85rem 0.75rem;">Email</th>
                            <th style="padding:0.85rem 0.75rem;">Role</th>
                            <th style="padding:0.85rem 0.75rem;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr style="border-bottom:1px solid #f0f2f5;">
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($user['name']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($user['email']) ?></td>
                                <td style="padding:0.95rem 0.75rem;"><?= htmlspecialchars($user['role']) ?></td>
                                <td style="padding:0.95rem 0.75rem;">
                                    <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                        <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" style="display:inline-flex; gap:0.5rem; align-items:center;">
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                            <select name="role" style="padding:0.55rem 0.75rem; border:1px solid #dde2e6; border-radius:0.75rem;">
                                                <?php foreach (['client', 'officer', 'director'] as $option): ?>
                                                    <option value="<?= $option ?>"<?= $user['role'] === $option ? ' selected' : '' ?>><?= ucfirst($option) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="button" style="padding:0.55rem 1rem;">Update</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#6b7280;">Cannot change self</span>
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

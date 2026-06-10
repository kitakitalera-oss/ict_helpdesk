<?php
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/tickets.php';

ensure_users_table_exists($conn);

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $errors[] = 'Email is required.';
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $isPasswordValid = false;
        if ($user) {
            if (password_verify($password, $user['password'])) {
                $isPasswordValid = true;
            } elseif (hash_equals($user['password'], $password)) {
                $isPasswordValid = true;
            }
        }

        if ($user && $isPasswordValid) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'] ?? $user['email'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'] ?? 'client';

            header('Location: dashboard.php');
            exit;
        }

        $errors[] = 'Invalid email or password.';
    }
}

render_page_top('Laikipia County ICT Helpdesk - Login', 'login');
?>
<div class="card" style="max-width: 520px; margin: 0 auto;">
    <h1 class="page-title">Laikipia County ICT Helpdesk</h1>
    <p class="subtitle">Login to access the Laikipia County ICT support ticket management system.</p>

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
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="button">Login</button>
    </form>

    <p class="subtitle" style="margin-top: 1.2rem; font-size: 0.95rem;">Don't have an account yet? <a href="register.php">Register here</a>.</p>
</div>
<?php render_page_bottom(); ?>

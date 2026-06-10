<?php
session_start();

function is_logged_in()
{
    return !empty($_SESSION['user_id']);
}

function current_user_name()
{
    return htmlspecialchars($_SESSION['user_name'] ?? '');
}

function current_user_role()
{
    return $_SESSION['user_role'] ?? 'client';
}

function is_director()
{
    return current_user_role() === 'director';
}

function is_officer()
{
    return current_user_role() === 'officer';
}

function is_client()
{
    return current_user_role() === 'client';
}

function require_login()
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role(array $roles)
{
    if (!in_array(current_user_role(), $roles, true)) {
        header('Location: dashboard.php');
        exit;
    }
}

function render_page_top($title = 'ICT Helpdesk', $active = '')
{
    $title = htmlspecialchars($title);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $title ?></title>
        <link rel="stylesheet" href="style.php">

    </head>
    <body>
        <div class="page-shell">
            <div class="site-banner">
                <div style="display: flex; align-items: center;">
                    <img src="image/logo.png" alt="Laikipia County Logo">
                    <div>
                        <div class="agency-name">Laikipia County Government</div>
                        <div class="service-name">ICT Helpdesk Case Management System</div>
                    </div>
                </div>
                <div class="site-note">Laikipia County Official Service</div>
            </div>
            <header class="main-nav">
                <div class="brand"><a href="index.php">ICT Helpdesk</a></div>
                <div class="nav-links">
                    <?php if (is_logged_in()): ?>
                        <a href="dashboard.php"<?= $active === 'dashboard' ? ' class="active"' : '' ?>>Dashboard</a>
                        <?php if (is_director()): ?>
                            <a href="director.php"<?= $active === 'director' ? ' class="active"' : '' ?>>Director Panel</a>
                        <?php endif; ?>
                        <a href="add.php"<?= $active === 'add' ? ' class="active"' : '' ?>>Add Ticket</a>
                        <?php if (is_director() || is_officer()): ?>
                            <a href="list.php"<?= $active === 'list' ? ' class="active"' : '' ?>>Ticket List</a>
                            <a href="report.php"<?= $active === 'report' ? ' class="active"' : '' ?>>Reports</a>
                        <?php endif; ?>
                        <a href="logout.php">Logout</a>
                    <?php else: ?>

                        <a href="index.php"<?= $active === 'home' ? ' class="active"' : '' ?>>Home</a>
                        <a href="login.php"<?= $active === 'login' ? ' class="active"' : '' ?>>Login</a>
                        <a href="register.php"<?= $active === 'register' ? ' class="active"' : '' ?>>Register</a>
                    <?php endif; ?>
                </div>
            </header>
            <main class="page-content">
    <?php
}

function render_page_bottom()
{
    ?>
            </main>
        </div>
    </body>
    </html>
    <?php
}

<?php
require __DIR__ . '/includes/layout.php';
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}
render_page_top('ICT Helpdesk Home', 'home');
?>
<div class="card">
    <h1 class="page-title">Laikipia County ICT Helpdesk</h1>
    <p class="subtitle">Manage IT support tickets, track issues, and provide secure access to county staff for technical support requests.</p>
    <div class="hero-actions">
        <a href="login.php">Login</a>
        <a href="register.php">Register</a>
    </div>
</div>
<div class="grid" style="margin-top: 1.5rem;">
    <div class="card card-sm">
        <h2>Easy access</h2>
        <p>Sign in quickly and navigate to the dashboard for your support ticket workflow.</p>
    </div>
    <div class="card card-sm">
        <h2>Secure authentication</h2>
        <p>Passwords are hashed securely while sessions manage user access across pages.</p>
    </div>
    <div class="card card-sm">
        <h2>Responsive layout</h2>
        <p>The interface adapts to mobile and desktop screens so workflows stay readable everywhere.</p>
    </div>
</div>
<?php render_page_bottom(); ?>

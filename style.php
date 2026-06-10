<?php
header('Content-Type: text/css; charset=UTF-8');
?>
:root {
    --bg: #f3f4f6;
    --surface: #ffffff;
    --surface-strong: #e7ecf2;
    --border: #ced5dd;
    --text: #1f2937;
    --muted: #4b5563;
    --primary: #1b6f3f;
    --primary-soft: #d4edda;
    --accent: #d4a500;
    --success: #0f5132;
    --error: #842029;
    --shadow: 0 12px 24px rgba(31, 41, 55, 0.08);
}
* {
    box-sizing: border-box;
}
body {
    margin: 0;
    font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    /* fallback background color and optional background image */
        background-color: var(--bg);
        /* use workspace image if present */
        background-image: url('WhatsApp.jpeg');
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;
    color: var(--text);
    min-height: 100vh;
}
a {
    color: var(--primary);
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
.page-shell {
    display: flex;
    flex-direction: column;
    min-height: 100vh;
}
.site-banner {
    background: linear-gradient(90deg, #1b6f3f 0%, #2a9d5f 100%);
    color: white;
    padding: 1rem 1.25rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}
.site-banner img {
    height: 50px;
    width: auto;
    margin-right: 1rem;
}
.site-banner .agency-name {
    font-size: 1.15rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}
.site-banner .service-name {
    font-size: 0.95rem;
    opacity: 0.9;
}
.site-banner .site-note {
    background: rgba(255, 255, 255, 0.16);
    padding: 0.55rem 1rem;
    border-radius: 999px;
    font-size: 0.85rem;
    letter-spacing: 0.02em;
}
.main-nav {
    width: 100%;
    background: white;
    border-bottom: 1px solid var(--border);
    padding: 0.75rem 1rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
}
.main-nav .nav-links {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}
.main-nav .nav-links a {
    padding: 0.65rem 1rem;
    border-radius: 0.85rem;
    transition: background 0.2s ease, color 0.2s ease;
    color: var(--text);
    border: 1px solid transparent;
}
.main-nav .nav-links a.active,
.main-nav .nav-links a:hover {
    background: var(--primary-soft);
    color: var(--primary);
    border-color: var(--primary-soft);
}
.page-content {
    flex: 1;
    width: min(1120px, calc(100% - 2rem));
    margin: 2rem auto;
    padding: 0 0.5rem;
}
.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 2rem;
    box-shadow: var(--shadow);
}
.page-title {
    margin-top: 0;
    margin-bottom: 0.75rem;
    font-size: clamp(1.8rem, 2.25vw, 2.4rem);
    letter-spacing: -0.03em;
}
.subtitle {
    margin-top: 0;
    margin-bottom: 1.5rem;
    color: var(--muted);
    line-height: 1.75;
}
.form-group {
    margin-bottom: 1.2rem;
}
.form-group label {
    display: block;
    margin-bottom: 0.45rem;
    font-size: 0.95rem;
    color: var(--muted);
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 1rem 1rem;
    border: 1px solid var(--border);
    border-radius: 0.8rem;
    font-size: 1rem;
    color: var(--text);
    background: #fbfdff;
}
.form-group textarea {
    resize: vertical;
    min-height: 160px;
}
.button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    padding: 1rem 1.1rem;
    border: none;
    border-radius: 0.85rem;
    font-size: 1rem;
    font-weight: 700;
    background: var(--primary);
    color: white;
    cursor: pointer;
    transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
}
.button:hover {
    transform: translateY(-1px);
    box-shadow: 0 10px 20px rgba(0, 56, 112, 0.16);
    background: #002f59;
}
.message {
    padding: 1rem 1.1rem;
    border-radius: 0.95rem;
    margin-bottom: 1.3rem;
}
.message.error {
    background: #fff1f2;
    color: var(--error);
    border: 1px solid #f5c2c7;
}
.message.success {
    background: #edf7ed;
    color: var(--success);
    border: 1px solid #c2e0c0;
}
/* star rating styles */
.rating {
    display: inline-flex;
    gap: 0.25rem;
}
.rating input { display: none; }
.rating label {
    font-size: 1.6rem;
    color: #ddd;
    cursor: pointer;
}
.rating input:checked ~ label,
.rating label:hover,
.rating label:hover ~ label {
    color: #f59e0b;
}
.grid {
    display: grid;
    gap: 1.5rem;
}
.card-sm {
    padding: 1.5rem;
}
.hero-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-top: 1.5rem;
}
.hero-actions a {
    padding: 0.95rem 1.25rem;
    border-radius: 0.85rem;
    background: var(--primary);
    color: white;
    font-weight: 700;
    min-width: 150px;
    text-align: center;
}
table {
    width: 100%;
    border-collapse: collapse;
}
thead tr {
    background: #f3f6fb;
}
th, td {
    padding: 0.95rem 0.75rem;
    border-bottom: 1px solid var(--border);
    vertical-align: top;
}
th {
    text-align: left;
    font-weight: 700;
    color: var(--text);
}
@media (max-width: 720px) {
    .main-nav {
        gap: 0.75rem;
    }
    .page-content {
        margin: 1rem auto;
    }
    .hero-actions {
        flex-direction: column;
    }
    .button {
        width: 100%;
    }
}

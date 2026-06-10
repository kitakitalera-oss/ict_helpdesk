<?php
function ensure_users_table_exists(PDO $conn)
{
    $conn->exec(
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('client','officer','director') NOT NULL DEFAULT 'client',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $hasRoleColumn = $conn->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if (!$hasRoleColumn) {
        $conn->exec("ALTER TABLE users ADD COLUMN role ENUM('client','officer','director') NOT NULL DEFAULT 'client' AFTER password");
    }
}

function ensure_tickets_table_exists(PDO $conn)
{
    ensure_users_table_exists($conn);
    $conn->exec(
        "CREATE TABLE IF NOT EXISTS tickets (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT NOT NULL,
            priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
            category VARCHAR(100) NOT NULL DEFAULT 'General',
            status ENUM('Open','Assigned','Closed') NOT NULL DEFAULT 'Open',
            created_by INT UNSIGNED NOT NULL,
            assigned_to INT UNSIGNED DEFAULT NULL,
            closed_by INT UNSIGNED DEFAULT NULL,
            -- rating: 1-5 by client after closure
            rating TINYINT UNSIGNED DEFAULT NULL,
            rating_comment TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            closed_at DATETIME DEFAULT NULL,
            INDEX (created_by),
            INDEX (assigned_to),
            INDEX (status),
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    // add columns if missing (for existing installations)
    $hasRating = $conn->query("SHOW COLUMNS FROM tickets LIKE 'rating'")->fetch();
    if (!$hasRating) {
        $conn->exec("ALTER TABLE tickets ADD COLUMN rating TINYINT UNSIGNED DEFAULT NULL AFTER closed_by");
    }
    $hasRatingComment = $conn->query("SHOW COLUMNS FROM tickets LIKE 'rating_comment'")->fetch();
    if (!$hasRatingComment) {
        $conn->exec("ALTER TABLE tickets ADD COLUMN rating_comment TEXT DEFAULT NULL AFTER rating");
    }
}

function save_ticket_rating(PDO $conn, int $ticketId, int $rating, ?string $comment = null): bool
{
    $update = $conn->prepare('UPDATE tickets SET rating = ?, rating_comment = ? WHERE id = ?');
    return (bool)$update->execute([$rating, $comment, $ticketId]);
}

function fetch_officer_stats(PDO $conn, int $officerId): array
{
    // assigned tickets
    $stmt = $conn->prepare('SELECT COUNT(*) as total FROM tickets WHERE assigned_to = ?');
    $stmt->execute([$officerId]);
    $totalTickets = (int)($stmt->fetch()['total'] ?? 0);

    // closed tickets
    $stmt = $conn->prepare('SELECT COUNT(*) as total FROM tickets WHERE assigned_to = ? AND status = "Closed"');
    $stmt->execute([$officerId]);
    $closedTickets = (int)($stmt->fetch()['total'] ?? 0);

    // average rating
    $stmt = $conn->prepare('SELECT AVG(rating) as avg_rating FROM tickets WHERE assigned_to = ? AND rating IS NOT NULL');
    $stmt->execute([$officerId]);
    $avgRating = (float)($stmt->fetch()['avg_rating'] ?? 0);

    // rating count
    $stmt = $conn->prepare('SELECT COUNT(*) as total FROM tickets WHERE assigned_to = ? AND rating IS NOT NULL');
    $stmt->execute([$officerId]);
    $ratingCount = (int)($stmt->fetch()['total'] ?? 0);

    return [
        'total_tickets' => $totalTickets,
        'closed_tickets' => $closedTickets,
        'avg_rating' => round($avgRating, 2),
        'rating_count' => $ratingCount,
    ];
}

function fetch_all_officer_stats(PDO $conn): array
{
    $stmt = $conn->prepare(
        'SELECT u.id, u.name, u.email,
                COUNT(CASE WHEN t.status = "Closed" THEN 1 END) as closed_tickets,
                COUNT(t.id) as total_tickets,
                AVG(CASE WHEN t.rating IS NOT NULL THEN t.rating END) as avg_rating,
                COUNT(CASE WHEN t.rating IS NOT NULL THEN 1 END) as rating_count
         FROM users u
         LEFT JOIN tickets t ON u.id = t.assigned_to
         WHERE u.role = "officer"
         GROUP BY u.id
         ORDER BY avg_rating DESC, closed_tickets DESC'
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_ticket_priorities()
{
    return ['Low', 'Medium', 'High'];
}

function get_ticket_categories()
{
    return ['Hardware', 'Software', 'Network', 'Access', 'General'];
}

function get_ticket_statuses()
{
    return ['Open', 'Assigned', 'Closed'];
}

function fetch_ticket(PDO $conn, int $ticketId)
{
    $stmt = $conn->prepare(
        'SELECT t.*, creator.name AS creator_name, assignee.name AS assignee_name, closer.name AS closer_name
         FROM tickets t
         LEFT JOIN users creator ON t.created_by = creator.id
         LEFT JOIN users assignee ON t.assigned_to = assignee.id
         LEFT JOIN users closer ON t.closed_by = closer.id
         WHERE t.id = ?'
    );
    $stmt->execute([$ticketId]);
    return $stmt->fetch();
}

function fetch_tickets(PDO $conn)
{
    $stmt = $conn->query(
        'SELECT t.*, creator.name AS creator_name, assignee.name AS assignee_name
         FROM tickets t
         LEFT JOIN users creator ON t.created_by = creator.id
         LEFT JOIN users assignee ON t.assigned_to = assignee.id
         ORDER BY t.created_at DESC'
    );
    return $stmt->fetchAll();
}

function fetch_assigned_tickets_for_officer(PDO $conn, int $officerId)
{
    $stmt = $conn->prepare(
        'SELECT t.*, creator.name AS creator_name, assignee.name AS assignee_name
         FROM tickets t
         LEFT JOIN users creator ON t.created_by = creator.id
         LEFT JOIN users assignee ON t.assigned_to = assignee.id
         WHERE t.assigned_to = ? AND t.status != "Closed"
         ORDER BY t.created_at DESC'
    );
    $stmt->execute([$officerId]);
    return $stmt->fetchAll();
}

function fetch_active_users(PDO $conn)
{
    $stmt = $conn->query('SELECT id, name, email FROM users ORDER BY name');
    return $stmt->fetchAll();
}

function fetch_officers(PDO $conn)
{
    $stmt = $conn->prepare('SELECT id, name, email FROM users WHERE role = ? ORDER BY name');
    $stmt->execute(['officer']);
    return $stmt->fetchAll();
}

function fetch_user_by_id(PDO $conn, int $userId)
{
    $stmt = $conn->prepare('SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function fetch_all_users(PDO $conn)
{
    $stmt = $conn->query('SELECT id, name, email, role FROM users ORDER BY name');
    return $stmt->fetchAll();
}

function format_ticket_state(string $status): string
{
    $classes = [
        'Open' => 'background: #f0f7ff; color: #115293; border: 1px solid #a9d0ff;',
        'Assigned' => 'background: #fff7e0; color: #7a5300; border: 1px solid #ffd27a;',
        'Closed' => 'background: #f0f5f1; color: #1f4f2c; border: 1px solid #c8e6ca;',
    ];

    $style = $classes[$status] ?? 'background: #f5f5f5; color: #333; border: 1px solid #ccc;';
    return '<span style="display: inline-flex; padding: 0.3rem 0.65rem; border-radius: 999px; font-size: 0.85rem; ' . $style . '">' . htmlspecialchars($status) . '</span>';
}

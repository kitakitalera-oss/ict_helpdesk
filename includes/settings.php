<?php
function ensure_settings_table_exists(PDO $conn)
{
    $conn->exec(
        "CREATE TABLE IF NOT EXISTS settings (
            name VARCHAR(100) PRIMARY KEY,
            value TEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
}

function get_setting(PDO $conn, string $name, $default = null)
{
    $stmt = $conn->prepare('SELECT value FROM settings WHERE name = ? LIMIT 1');
    $stmt->execute([$name]);
    $row = $stmt->fetch();

    return $row ? $row['value'] : $default;
}

function set_setting(PDO $conn, string $name, string $value): void
{
    $stmt = $conn->prepare(
        'INSERT INTO settings (name, value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE value = VALUES(value), updated_at = CURRENT_TIMESTAMP'
    );
    $stmt->execute([$name, $value]);
}

function get_settings(PDO $conn, array $names): array
{
    if (empty($names)) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($names), '?'));
    $stmt = $conn->prepare("SELECT name, value FROM settings WHERE name IN ($placeholders)");
    $stmt->execute($names);
    $rows = $stmt->fetchAll();

    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['name']] = $row['value'];
    }

    return $settings;
}

<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dbPath = dirname(__DIR__, 2) . '/storage/bus_trip.sqlite';
    if (!is_dir(dirname($dbPath))) {
        mkdir(dirname($dbPath), 0777, true);
    }

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT 'admin',
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS trips (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        trip_date TEXT NOT NULL,
        route TEXT NOT NULL,
        side TEXT NOT NULL,
        code TEXT NOT NULL,
        created_at TEXT NOT NULL,
        UNIQUE(trip_date, route, side, code)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS closed_trips (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        trip_date TEXT NOT NULL,
        route TEXT NOT NULL,
        code TEXT NOT NULL,
        seats INTEGER,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS oil_changes (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        vehicle_no TEXT NOT NULL,
        model TEXT NOT NULL,
        change_date TEXT NOT NULL,
        reason TEXT,
        notes TEXT,
        created_by TEXT,
        created_at TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS late_coaches (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        coach_no TEXT NOT NULL,
        route TEXT NOT NULL,
        late_date TEXT NOT NULL,
        minutes_late INTEGER,
        reason TEXT,
        created_by TEXT,
        created_at TEXT NOT NULL
    )");

    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $count = (int) $stmt->fetchColumn();
    if ($count === 0) {
        $passwordHash = password_hash('admin123', PASSWORD_DEFAULT);
        $insert = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, created_at)
            VALUES (:name, :email, :password_hash, :role, :created_at)");
        $insert->execute([
            ':name' => 'Default Admin',
            ':email' => 'admin@local',
            ':password_hash' => $passwordHash,
            ':role' => 'admin',
            ':created_at' => date('c')
        ]);
    }

    return $pdo;
}

function json_response(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
}

function require_admin(): void {
    if (empty($_SESSION['user'])) {
        header('Location: /admin/login');
        exit;
    }
}
?>

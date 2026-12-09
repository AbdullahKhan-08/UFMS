<?php
/**
 * UFMS local installer.
 *  - setup.php          : create DB if missing, run 001 + 002 only when the DB is empty,
 *                         then create any missing demo users.
 *  - setup.php?reset=1  : drop the ufms database first and rebuild everything.
 * Works only from localhost. Never upload this file to a public server.
 */

declare(strict_types=1);

// Block remote access.
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remote, ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$configPath = __DIR__ . '/config/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    echo 'Missing config/config.php. Copy config/config.example.php first.';
    exit;
}

$config = require $configPath;
date_default_timezone_set($config['timezone']);

const DEMO_PASSWORD = 'Ufms@2026';

$log = [];        // step log shown on the page
$tables = [];     // table name => row count
$demo = [];       // demo accounts shown on the page
$error = null;

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $config['db_host'], (int) $config['db_port']),
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    $db = '`' . str_replace('`', '``', $config['db_name']) . '`';

    // Optional full reset.
    if (isset($_GET['reset']) && $_GET['reset'] === '1') {
        $pdo->exec('DROP DATABASE IF EXISTS ' . $db);
        $log[] = 'Database dropped (reset=1).';
    }

    $pdo->exec('CREATE DATABASE IF NOT EXISTS ' . $db . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE ' . $db);

    // Run the SQL files only when the database has no tables yet.
    $existing = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()"
    )->fetchColumn();

    if ($existing === 0) {
        $n1 = run_sql_file($pdo, __DIR__ . '/database/001_schema_core.sql');
        $log[] = "001_schema_core.sql done ($n1 statements).";
        $n2 = run_sql_file($pdo, __DIR__ . '/database/002_seed.sql');
        $log[] = "002_seed.sql done ($n2 statements).";
    } else {
        $log[] = "Database already has $existing tables - skipped 001 and 002. Use ?reset=1 to rebuild.";
    }

    $created = seed_demo_users($pdo);
    $log[] = "Demo users created: $created (existing ones skipped).";

    // Final report: every table with its row count.
    $names = $pdo->query(
        "SELECT table_name FROM information_schema.tables
         WHERE table_schema = DATABASE() ORDER BY table_name"
    )->fetchAll(PDO::FETCH_COLUMN);
    foreach ($names as $name) {
        $tables[$name] = (int) $pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '``', $name) . '`')->fetchColumn();
    }

    $demo = $pdo->query(
        "SELECT u.email, r.role_name FROM users u JOIN roles r ON r.role_id = u.role_id
         WHERE u.email LIKE '%@ufms.test' ORDER BY u.user_id"
    )->fetchAll();
} catch (Throwable $e) {
    $error = $e->getMessage();
}

/**
 * Run every statement of a .sql file once. Returns the number of statements run.
 * On failure the exception message names the file and the statement.
 */
function run_sql_file(PDO $pdo, string $path): int
{
    $sql = file_get_contents($path);
    if ($sql === false) {
        throw new RuntimeException('Cannot read ' . $path);
    }
    $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;   // drop line comments
    $count = 0;
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        try {
            $pdo->exec($statement);
        } catch (Throwable $e) {
            throw new RuntimeException(
                basename($path) . ' failed: ' . $e->getMessage() . ' | Statement: ' . substr($statement, 0, 160)
            );
        }
        $count++;
    }
    return $count;
}

/** Look up an id with one prepared query. */
function find_id(PDO $pdo, string $sql, string $value): int
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$value]);
    $id = $stmt->fetchColumn();
    if ($id === false) {
        throw new RuntimeException('Not found: ' . $value);
    }
    return (int) $id;
}

/** Create the demo accounts. Skips any email that already exists. Returns how many were created. */
function seed_demo_users(PDO $pdo): int
{
    $hash = password_hash(DEMO_PASSWORD, PASSWORD_DEFAULT);

    // Computer Science department (needed by the student).
    $pdo->prepare('INSERT IGNORE INTO departments (department_name) VALUES (?)')->execute(['Computer Science']);
    $deptId = find_id($pdo, 'SELECT department_id FROM departments WHERE department_name = ?', 'Computer Science');

    // email, name, role_name, office name (or null), staff_role (or null)
    $accounts = [
        ['student@ufms.test',        'Ali Raza',               'student',         null,                 null],
        ['exam.operator@ufms.test',  'Exam Branch Operator',   'office_operator', 'Examination Branch', 'operator'],
        ['exam.incharge@ufms.test',  'Exam Branch In-Charge',  'office_incharge', 'Examination Branch', 'incharge'],
        ['it.operator@ufms.test',    'IT Services Operator',   'office_operator', 'IT Services',        'operator'],
        ['it.incharge@ufms.test',    'IT Services In-Charge',  'office_incharge', 'IT Services',        'incharge'],
        ['chairperson@ufms.test',    'Demo Chairperson',       'chairperson',     null,                 null],
        ['registrar@ufms.test',      'Demo Registrar',         'registrar',       null,                 null],
        ['admin@ufms.test',          'Super Admin',            'super_admin',     null,                 null],
        ['management@ufms.test',     'Demo Management',        'management',      null,                 null],
    ];

    $exists = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
    $insUser = $pdo->prepare(
        'INSERT INTO users (role_id, name, email, password_hash, is_active) VALUES (?, ?, ?, ?, 1)'
    );
    $created = 0;

    foreach ($accounts as [$email, $name, $roleName, $officeName, $staffRole]) {
        $exists->execute([$email]);
        if ($exists->fetchColumn() !== false) {
            continue;
        }

        $roleId = find_id($pdo, 'SELECT role_id FROM roles WHERE role_name = ?', $roleName);
        $insUser->execute([$roleId, $name, $email, $hash]);
        $userId = (int) $pdo->lastInsertId();

        if ($roleName === 'student') {
            $pdo->prepare(
                'INSERT INTO students (user_id, registration_no, program, department_id) VALUES (?, ?, ?, ?)'
            )->execute([$userId, 'CS-2026-001', 'BS Computer Science', $deptId]);
        }

        if ($officeName !== null) {
            $officeId = find_id($pdo, 'SELECT office_id FROM offices WHERE office_name = ?', $officeName);
            $pdo->prepare('INSERT INTO office_staff (office_id, user_id, staff_role) VALUES (?, ?, ?)')
                ->execute([$officeId, $userId, $staffRole]);
        }

        if ($roleName === 'chairperson') {
            $pdo->prepare('UPDATE departments SET chairperson_id = ? WHERE department_id = ?')
                ->execute([$userId, $deptId]);
        }

        $created++;
    }
    return $created;
}

function h(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UFMS Setup</title>
    <style>
        body { font-family: system-ui, sans-serif; font-size: 14px; margin: 2rem; color: #222; }
        h1 { font-size: 1.25rem; } h2 { font-size: 1rem; margin-top: 1.5rem; }
        table { border-collapse: collapse; } td, th { border: 1px solid #ddd; padding: .3rem .7rem; text-align: left; }
        .ok { color: #0a7a32; } .err { color: #b00020; }
        code { background: #f3f3f3; padding: .1rem .3rem; }
    </style>
</head>
<body>
<h2>Steps</h2>
<ul><?php foreach ($log as $line): ?><li><?= h($line) ?></li><?php endforeach; ?></ul>

<?php if ($error !== null): ?>
    <h1 class="err">UFMS setup failed</h1>
    <p><?= h($error) ?></p>
<?php else: ?>
    <h1 class="ok">UFMS setup complete</h1>

    <h2>Tables (<?= count($tables) ?>)</h2>
    <table>
        <tr><th>Table</th><th>Rows</th></tr>
        <?php foreach ($tables as $name => $rows): ?>
            <tr><td><code><?= h($name) ?></code></td><td><?= $rows ?></td></tr>
        <?php endforeach; ?>
    </table>

    <h2>Demo logins (password for all: <code><?= h(DEMO_PASSWORD) ?></code>)</h2>
    <table>
        <tr><th>Email</th><th>Role</th></tr>
        <?php foreach ($demo as $d): ?>
            <tr><td><code><?= h($d['email']) ?></code></td><td><?= h($d['role_name']) ?></td></tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</body>
</html>

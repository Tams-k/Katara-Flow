<?php
require_once __DIR__ . '/config.php';

// Returns the one shared database connection (PDO).
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            die('<p>Cannot connect to the database. Make sure MySQL is started in the XAMPP Control Panel, '
                . 'then open <a href="setup.php">setup.php</a> once.</p><pre>'
                . htmlspecialchars($e->getMessage()) . '</pre>');
        }
    }
    return $pdo;
}

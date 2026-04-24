<?php
// ============================================================
// config/db.php — Database Connection
// SecureStart | MySQL PDO connection with error handling
// ============================================================

define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'securestart');
define('DB_USER', 'root');       // Change for production
define('DB_PASS', '');           // Change for production
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a singleton PDO connection.
 * Dies gracefully if the database cannot be reached.
 */
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never expose DB errors to users in production
            error_log('DB Connection Error: ' . $e->getMessage());
            die('<div style="font-family:sans-serif;text-align:center;padding:40px;color:#dc2626;">
                    <h2>⚠️ Database Unavailable</h2>
                    <p>Please check your database configuration in <code>config/db.php</code>.</p>
                    <p>Make sure XAMPP MySQL is running and the database <strong>securestart</strong> exists.</p>
                 </div>');
        }
    }

    return $pdo;
}
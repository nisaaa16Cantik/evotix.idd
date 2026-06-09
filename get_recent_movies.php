<?php
/**
 * api/get_recent_movies.php
 * CineBlaze — Recent Movies Endpoint
 *
 * Returns the 5 most recently added films as JSON.
 * Called by public/js/search.js via Fetch API.
 *
 * Response shape (array of objects):
 * [
 *   {
 *     "id":         1,
 *     "title":      "Judul Film",
 *     "genre":      "Action",
 *     "rating":     8.5,
 *     "duration":   120,
 *     "poster_url": "https://...",
 *     "description":"..."
 *   },
 *   ...
 * ]
 */

// ── Security headers ──────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

// Only allow XHR / same-origin fetches (optional hardening)
// You can remove this check if you want to allow direct browser access
if (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) === false &&
    (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') === false)
) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

// ── Database config ───────────────────────────────────────
// Adjust these values to match your environment
$db_host    = 'localhost';
$db_name    = 'cinemabook'; // Change to 'evotix_db' if that's your DB name
$db_user    = 'root';
$db_pass    = '';
$db_charset = 'utf8mb4';

// ── PDO connection ─────────────────────────────────────────
$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error'   => 'Database connection failed.',
        // Remove the message below in production!
        'details' => $e->getMessage(),
    ]);
    exit;
}

// ── Query ─────────────────────────────────────────────────
try {
    $stmt = $pdo->prepare(
        "SELECT
            id,
            title,
            genre,
            duration_minutes,
            poster_url,
            LEFT(synopsis, 120) AS description
         FROM films
         ORDER BY id DESC
         LIMIT 5"
    );
    $stmt->execute();
    $films = $stmt->fetchAll();

    // Cast numeric fields for clean JSON
    foreach ($films as &$film) {
        $film['id']              = (int) $film['id'];
        $film['duration_minutes']= isset($film['duration_minutes']) ? (int) $film['duration_minutes'] : null;

        // Null-safe: replace empty strings with null
        foreach (['poster_url', 'description', 'genre'] as $col) {
            if (isset($film[$col]) && trim($film[$col]) === '') {
                $film[$col] = null;
            }
        }
    }
    unset($film);

    http_response_code(200);
    echo json_encode($films, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error'   => 'Query failed.',
        'details' => $e->getMessage(), // Remove in production
    ]);
    exit;
}
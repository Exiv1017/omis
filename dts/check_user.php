<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/security.php';

$sessionUser = $_SESSION['user'] ?? null;

if (!$sessionUser) {
    die("No user session found. Please log in.");
}

$db = Database::connect();
$stmt = $db->prepare("SELECT id, full_name FROM users WHERE id = ?");
$stmt->execute([$sessionUser['id']]);
$dbUser = $stmt->fetch();

echo "<h3>Session Check</h3>";
echo "ID in Session: " . htmlspecialchars($sessionUser['id'] ?? 'MISSING') . "<br>";
echo "Name in Session: " . htmlspecialchars($sessionUser['full_name'] ?? 'MISSING') . "<br>";

echo "<h3>Database Check</h3>";
if ($dbUser) {
    echo "✅ Match found in DB: " . htmlspecialchars($dbUser['full_name']) . " (ID: " . $dbUser['id'] . ")";
} else {
    echo "❌ <strong>ERROR:</strong> The ID " . htmlspecialchars($sessionUser['id']) . " does NOT exist in the users table.";
}
?>
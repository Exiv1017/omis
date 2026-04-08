<?php
/**
 * DIAGNOSTIC TEST - Check everything!
 * Save as: dts/test_badge.php
 * Visit: http://192.168.8.34/dts/test_badge.php
 */

session_start();
require_once __DIR__ . '/config/db.php';

echo "<h1>Badge System Diagnostic Test</h1>";
echo "<style>body{font-family:sans-serif;padding:20px}h2{color:#059669;margin-top:30px}.pass{color:green;font-weight:bold}.fail{color:red;font-weight:bold}code{background:#f3f4f6;padding:2px 6px;border-radius:4px}</style>";

// Test 1: Database Connection
echo "<h2>1. Database Connection</h2>";
try {
    $db = Database::connect();
    echo "<p class='pass'>✅ Database connected</p>";
} catch (Exception $e) {
    echo "<p class='fail'>❌ Database error: " . $e->getMessage() . "</p>";
    exit;
}

// Test 2: Table Exists
echo "<h2>2. Check user_communication_views Table</h2>";
try {
    $result = $db->query("SHOW TABLES LIKE 'user_communication_views'")->fetch();
    if ($result) {
        echo "<p class='pass'>✅ Table exists</p>";
        
        // Show table structure
        $cols = $db->query("DESCRIBE user_communication_views")->fetchAll();
        echo "<p>Columns:</p><ul>";
        foreach ($cols as $col) {
            echo "<li><code>{$col['Field']}</code> - {$col['Type']}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p class='fail'>❌ Table does NOT exist - Run the SQL file!</p>";
    }
} catch (Exception $e) {
    echo "<p class='fail'>❌ Error: " . $e->getMessage() . "</p>";
}

// Test 3: Check Session
echo "<h2>3. Session Check</h2>";
if (isset($_SESSION['user_id'])) {
    echo "<p class='pass'>✅ User logged in: ID = {$_SESSION['user_id']}</p>";
    $user_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['id'])) {
    echo "<p class='pass'>✅ User logged in: ID = {$_SESSION['id']}</p>";
    $user_id = $_SESSION['id'];
} else {
    echo "<p class='fail'>❌ No user logged in!</p>";
    $user_id = null;
}

// Test 4: Count Unread
if ($user_id) {
    echo "<h2>4. Count Unread for User $user_id</h2>";
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM incoming_communications ic
            LEFT JOIN user_communication_views ucv 
                ON ic.id = ucv.communication_id 
                AND ucv.user_id = :user_id
                AND ucv.communication_type = 'incoming'
            WHERE ic.status IN ('Pending', 'Processing')
                AND ucv.id IS NULL
        ");
        $stmt->execute(['user_id' => $user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<p class='pass'>✅ Unread count: <strong>{$result['count']}</strong></p>";
        
        if ($result['count'] > 0) {
            echo "<p>These are unread for you:</p>";
            $items = $db->prepare("
                SELECT ic.id, ic.code, ic.title, ic.status
                FROM incoming_communications ic
                LEFT JOIN user_communication_views ucv 
                    ON ic.id = ucv.communication_id AND ucv.user_id = :user_id
                WHERE ic.status IN ('Pending', 'Processing') AND ucv.id IS NULL
                LIMIT 5
            ");
            $items->execute(['user_id' => $user_id]);
            echo "<ul>";
            foreach ($items->fetchAll() as $item) {
                echo "<li>[{$item['code']}] {$item['title']} - {$item['status']}</li>";
            }
            echo "</ul>";
        }
    } catch (Exception $e) {
        echo "<p class='fail'>❌ Error: " . $e->getMessage() . "</p>";
    }
}

// Test 5: Check Files
echo "<h2>5. Check Files Exist</h2>";
$files = [
    'API' => __DIR__ . '/api/per_user_badge_api.php',
    'JavaScript' => __DIR__ . '/assets/per_user_badge.js',
    'CSS' => __DIR__ . '/assets/style.css'
];

foreach ($files as $name => $path) {
    if (file_exists($path)) {
        echo "<p class='pass'>✅ $name exists: <code>$path</code></p>";
    } else {
        echo "<p class='fail'>❌ $name missing: <code>$path</code></p>";
    }
}

// Test 6: Test API Directly
echo "<h2>6. Test API Response</h2>";
if ($user_id) {
    $api_url = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/api/per_user_badge_api.php?action=my_unread_count';
    echo "<p>API URL: <code>$api_url</code></p>";
    echo "<p><a href='$api_url' target='_blank'>Test API in new tab</a></p>";
}

echo "<h2>✅ Diagnostic Complete!</h2>";
echo "<p><a href='dashboard.php'>Go to Dashboard</a> | <a href='communications.php'>Go to Communications</a></p>";
<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * TEST FILE - Check if incoming API is working
 * Save as: dts/api/test_incoming_api.php
 * Then visit: http://192.168.8.34/dts/api/test_incoming_api.php
 * ═══════════════════════════════════════════════════════════════
 */

// Enable error display
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Incoming API Test</h1>";

// Test 1: Check if files exist
echo "<h2>Test 1: File Existence</h2>";
$configPath = __DIR__ . '/../config/db.php';
$securityPath = __DIR__ . '/../config/security.php';
$apiPath = __DIR__ . '/incoming_api.php';

echo "config/db.php: " . (file_exists($configPath) ? "✅ EXISTS" : "❌ MISSING") . "<br>";
echo "config/security.php: " . (file_exists($securityPath) ? "✅ EXISTS" : "❌ MISSING") . "<br>";
echo "api/incoming_api.php: " . (file_exists($apiPath) ? "✅ EXISTS" : "❌ MISSING") . "<br>";

// Test 2: Try to include config
echo "<h2>Test 2: Config Load</h2>";
try {
    require_once $configPath;
    echo "✅ Config loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Config load failed: " . $e->getMessage() . "<br>";
}

// Test 3: Try to include security
echo "<h2>Test 3: Security Load</h2>";
try {
    require_once $securityPath;
    echo "✅ Security loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Security load failed: " . $e->getMessage() . "<br>";
}

// Test 4: Check database connection
echo "<h2>Test 4: Database Connection</h2>";
try {
    if (class_exists('Database')) {
        $db = Database::connect();
        echo "✅ Database connected successfully<br>";
        
        // Test query
        $stmt = $db->query("SELECT COUNT(*) as count FROM incoming_communications");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✅ Found " . $result['count'] . " incoming records<br>";
    } else {
        echo "❌ Database class not found<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 5: Check if table structure is correct
echo "<h2>Test 5: Table Structure</h2>";
try {
    if (isset($db)) {
        $stmt = $db->query("SHOW COLUMNS FROM incoming_communications");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<strong>Columns in incoming_communications:</strong><br>";
        foreach ($columns as $col) {
            echo "- " . $col['Field'] . " (" . $col['Type'] . ")<br>";
        }
        
        // Check for archived columns
        $hasArchived = false;
        foreach ($columns as $col) {
            if ($col['Field'] === 'archived_at') {
                $hasArchived = true;
                break;
            }
        }
        
        if ($hasArchived) {
            echo "<br>✅ archived_at column exists (V12 ready!)<br>";
        } else {
            echo "<br>❌ archived_at column missing (run SQL migration!)<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Table check error: " . $e->getMessage() . "<br>";
}

// Test 6: Check incoming_files table
echo "<h2>Test 6: Files Table</h2>";
try {
    if (isset($db)) {
        $stmt = $db->query("SHOW COLUMNS FROM incoming_files");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $hasUploadedBy = false;
        foreach ($columns as $col) {
            if ($col['Field'] === 'uploaded_by') {
                $hasUploadedBy = true;
                break;
            }
        }
        
        if ($hasUploadedBy) {
            echo "⚠️ WARNING: uploaded_by column still exists!<br>";
            echo "This will cause errors! Run this SQL:<br>";
            echo "<pre>ALTER TABLE incoming_files DROP FOREIGN KEY IF EXISTS incoming_files_ibfk_2;
ALTER TABLE incoming_files DROP COLUMN IF EXISTS uploaded_by;</pre>";
        } else {
            echo "uploaded_by column removed (good!)<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Files table check error: " . $e->getMessage() . "<br>";
}

echo "<h2>Summary</h2>";
echo "<p><strong>If all tests pass ✅, the API should work!</strong></p>";
echo "<p><strong>If any tests fail ❌, fix those issues first!</strong></p>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>Fix any ❌ errors shown above</li>";
echo "<li>Test API directly: <a href='incoming_api.php?action=list' target='_blank'>incoming_api.php?action=list</a></li>";
echo "<li>Try creating incoming in the UI</li>";
echo "</ol>";
?>
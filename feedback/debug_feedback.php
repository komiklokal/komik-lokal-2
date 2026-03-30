<?php
session_start();
require_once 'config.php';
$action = $_GET['action'] ?? 'info';
if (!isset($_SESSION['username'])) {
    die("<p style='color: red;'>Error: You must be logged in to access this page. <a href='login.php'>Login here</a></p>");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Feedback Debug & Migration</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1200px; margin: 20px auto; padding: 0 20px; background: #f5f5f5; }
        .container { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #4CAF50; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; border-left: 4px solid #2196F3; padding-left: 10px; }
        .success { color: green; padding: 10px; background: #e8f5e9; border-left: 4px solid green; margin: 10px 0; }
        .warning { color: orange; padding: 10px; background: #fff3e0; border-left: 4px solid orange; margin: 10px 0; }
        .error { color: red; padding: 10px; background: #ffebee; border-left: 4px solid red; margin: 10px 0; }
        .info { color: blue; padding: 10px; background: #e3f2fd; border-left: 4px solid blue; margin: 10px 0; }
        table { border-collapse: collapse; width: 100%; margin: 15px 0; background: white; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        tr:hover { background-color: #f5f5f5; }
        .summary { background: #f9f9f9; padding: 15px; border-radius: 5px; margin: 20px 0; border: 1px solid #ddd; }
        .migration-item { margin: 10px 0; padding: 8px; background: #fafafa; border-radius: 4px; border-left: 3px solid #4CAF50; }
        code { background: #f4f4f4; padding: 2px 6px; border-radius: 3px; font-family: monospace; font-size: 0.9em; }
        .nav { margin: 20px 0; padding: 15px; background: #f0f0f0; border-radius: 5px; }
        .nav a { display: inline-block; margin-right: 15px; padding: 8px 15px; background: #2196F3; color: white; text-decoration: none; border-radius: 4px; }
        .nav a:hover { background: #1976D2; }
        .nav a.active { background: #4CAF50; }
    </style>
</head>
<body>
    <div class="container">
        <h1>ðŸ”§ Feedback Debug & Migration Tool</h1>
        <div class="nav">
            <a href="?action=info" <?= $action === 'info' ? 'class="active"' : '' ?>>Info</a>
            <a href="?action=migrate" <?= $action === 'migrate' ? 'class="active"' : '' ?>>Run Migration</a>
            <a href="?action=check" <?= $action === 'check' ? 'class="active"' : '' ?>>Check Tables</a>
            <a href="feedback.php">Back to Feedback</a>
        </div>
<?php
if ($action === 'info') {
    ?>
    <h2>â„¹ï¸ Information</h2>
    <div class="info">
        <p><strong>This tool helps you:</strong></p>
        <ul>
            <li>Run database migrations from <code>database_structure.sql</code></li>
            <li>Migrate old <code>[IMG:path]</code> format to new <code>feedback_images</code> table</li>
            <li>Mark existing users as visited for welcome message feature</li>
            <li>Check table structures and data</li>
        </ul>
        <p><strong>Current User:</strong> <?= htmlspecialchars($_SESSION['username']) ?></p>
        <p><strong>Database:</strong> <?= $conn->server_info ?></p>
    </div>
    <h2>ðŸ“‹ Quick Actions</h2>
    <div class="summary">
        <p><a href="?action=migrate" style="display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 4px;">Run Database Migration</a></p>
        <p><a href="?action=check" style="display: inline-block; padding: 10px 20px; background: #2196F3; color: white; text-decoration: none; border-radius: 4px;">Check Table Status</a></p>
    </div>
    <?php
} elseif ($action === 'check') {
    ?>
    <h2>ðŸ” Table Status Check</h2>
    <?php
    echo "<h3>feedback_images Table</h3>";
    $checkTable = $conn->query("SHOW TABLES LIKE 'feedback_images'");
    if ($checkTable && $checkTable->num_rows > 0) {
        echo "<div class='success'>âœ“ Table exists</div>";
        $result = $conn->query("DESCRIBE feedback_images");
        echo "<table><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td><td>" . ($row['Default'] ?? 'NULL') . "</td></tr>";
        }
        echo "</table>";
        $count = $conn->query("SELECT COUNT(*) as total FROM feedback_images")->fetch_assoc()['total'];
        echo "<p>Total images: <strong>$count</strong></p>";
    } else {
        echo "<div class='error'>âœ— Table does not exist. Run migration!</div>";
    }
    echo "<h3>feedback_online Table</h3>";
    $checkColumn = $conn->query("SHOW COLUMNS FROM feedback_online LIKE 'first_visit_at'");
    if ($checkColumn && $checkColumn->num_rows > 0) {
        echo "<div class='success'>âœ“ Column 'first_visit_at' exists</div>";
        $result = $conn->query("DESCRIBE feedback_online");
        echo "<table><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
        while ($row = $result->fetch_assoc()) {
            $highlight = ($row['Field'] === 'first_visit_at') ? "style='background: #ffffcc;'" : "";
            echo "<tr $highlight><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td><td>" . ($row['Default'] ?? 'NULL') . "</td></tr>";
        }
        echo "</table>";
        $visitedCount = $conn->query("SELECT COUNT(*) as total FROM feedback_online WHERE first_visit_at IS NOT NULL")->fetch_assoc()['total'];
        $totalCount = $conn->query("SELECT COUNT(*) as total FROM feedback_online")->fetch_assoc()['total'];
        echo "<p>Users marked as visited: <strong>$visitedCount</strong> / $totalCount</p>";
    } else {
        echo "<div class='error'>âœ— Column 'first_visit_at' does not exist. Run migration!</div>";
    }
    <?php
} elseif ($action === 'migrate') {
    $migrations = [];
    $errors = [];
    ?>
    <h2>ðŸš€ Running Database Migration</h2>
    <?php
    echo "<h3>ðŸ“„ Step 1: Execute database_structure.sql</h3>";
    $sqlFile = 'database_structure.sql';
    if (!file_exists($sqlFile)) {
        echo "<div class='error'>âœ— File <code>$sqlFile</code> not found!</div>";
        $errors[] = "SQL file missing";
    } else {
        $sqlContent = file_get_contents($sqlFile);
        $statements = array_filter(
            array_map('trim', preg_split('/;[\r\n]+/', $sqlContent)),
            function($stmt) {
                return !empty($stmt) && !preg_match('/^--/', $stmt) && strlen($stmt) > 5;
            }
        );
        $executedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        foreach ($statements as $statement) {
            if (preg_match('/^--/', trim($statement))) continue;
            $operationName = 'Unknown';
            if (preg_match('/CREATE TABLE\s+(?:IF NOT EXISTS\s+)?`?(\w+)`?/i', $statement, $matches)) {
                $operationName = "Create table: " . $matches[1];
            } elseif (preg_match('/CREATE INDEX\s+(\w+)/i', $statement, $matches)) {
                $operationName = "Create index: " . $matches[1];
            } elseif (preg_match('/ALTER TABLE\s+`?(\w+)`?/i', $statement, $matches)) {
                $operationName = "Alter table: " . $matches[1];
            }
            if ($conn->query($statement . ';')) {
                $executedCount++;
                echo "<div class='migration-item'>âœ“ $operationName</div>";
            } else {
                $errorMsg = $conn->error;
                if (strpos($errorMsg, 'already exists') !== false || strpos($errorMsg, 'Duplicate') !== false) {
                    $skippedCount++;
                    echo "<div class='migration-item' style='border-left-color: orange;'>âŠ˜ $operationName (already exists)</div>";
                } else {
                    $failedCount++;
                    echo "<div class='migration-item' style='border-left-color: red;'>âœ— $operationName - Error: $errorMsg</div>";
                    $errors[] = "$operationName failed";
                }
            }
        }
        echo "<div class='summary'><strong>SQL Execution:</strong> âœ“ $executedCount executed, âŠ˜ $skippedCount skipped, âœ— $failedCount failed</div>";
        $migrations['database_structure'] = "executed: $executedCount, skipped: $skippedCount";
    }
    echo "<h3>ðŸ“· Step 2: Migrate Old Image Format</h3>";
    $checkTable = $conn->query("SHOW TABLES LIKE 'feedback_images'");
    if (!$checkTable || $checkTable->num_rows === 0) {
        echo "<div class='error'>âœ— Table 'feedback_images' not found. Cannot migrate.</div>";
    } else {
        $migrateQuery = "SELECT id, komentar FROM feedback WHERE komentar LIKE '%[IMG:%'";
        $result = $conn->query($migrateQuery);
        $migrated = 0;
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $feedbackId = $row['id'];
                $komentar = $row['komentar'];
                preg_match_all('/\[IMG:(.*?)\]/', $komentar, $matches);
                if (!empty($matches[1])) {
                    $urutan = 1;
                    foreach ($matches[1] as $imagePath) {
                        $insertStmt = $conn->prepare("INSERT INTO feedback_images (feedback_id, image_path, urutan) VALUES (?, ?, ?)");
                        $insertStmt->bind_param("isi", $feedbackId, $imagePath, $urutan);
                        $insertStmt->execute();
                        $insertStmt->close();
                        $urutan++;
                        $migrated++;
                    }
                    $cleanText = preg_replace('/\[IMG:.*?\]\n?/', '', $komentar);
                    $cleanText = trim($cleanText);
                    $updateStmt = $conn->prepare("UPDATE feedback SET komentar = ? WHERE id = ?");
                    $updateStmt->bind_param("si", $cleanText, $feedbackId);
                    $updateStmt->execute();
                    $updateStmt->close();
                }
            }
            echo "<div class='success'>âœ“ Migrated $migrated images from old [IMG:path] format</div>";
            $migrations['image_migration'] = "success ($migrated images)";
        } else {
            echo "<div class='warning'>âŠ˜ No old format images found (already migrated or none exist)</div>";
            $migrations['image_migration'] = 'skipped';
        }
    }
    echo "<h3>ðŸ‘¥ Step 3: Mark Existing Users as Visited</h3>";
    $checkColumn = $conn->query("SHOW COLUMNS FROM feedback_online LIKE 'first_visit_at'");
    if (!$checkColumn || $checkColumn->num_rows === 0) {
        echo "<div class='error'>âœ— Column 'first_visit_at' not found in feedback_online table</div>";
    } else {
        $updateSql = "UPDATE feedback_online SET first_visit_at = last_seen WHERE first_visit_at IS NULL";
        if ($conn->query($updateSql)) {
            $rowCount = $conn->affected_rows;
            if ($rowCount > 0) {
                echo "<div class='success'>âœ“ Marked $rowCount existing users as visited</div>";
                $migrations['mark_visited'] = "success ($rowCount users)";
            } else {
                echo "<div class='warning'>âŠ˜ No users to update (already migrated or no data)</div>";
                $migrations['mark_visited'] = 'skipped';
            }
        }
    }
    echo "<h2>ðŸ“Š Migration Summary</h2>";
    echo "<div class='summary'>";
    echo "<table><tr><th>Migration</th><th>Status</th></tr>";
    foreach ($migrations as $name => $status) {
        $icon = strpos($status, 'success') !== false ? 'âœ“' : (strpos($status, 'skipped') !== false ? 'âŠ˜' : 'âœ—');
        echo "<tr><td>" . ucwords(str_replace('_', ' ', $name)) . "</td><td>$icon $status</td></tr>";
    }
    echo "</table>";
    echo "</div>";
    if (empty($errors)) {
        echo "<div class='success'><h3>ðŸŽ‰ Migration Completed Successfully!</h3></div>";
    } else {
        echo "<div class='error'><h3>âš ï¸ Migration completed with errors</h3></div>";
    }
    <?php
}
?>
        <div class="info" style="margin-top: 30px;">
            <p><a href="feedback.php">â† Back to Feedback Page</a></p>
        </div>
    </div>
</body>
</html>
<?php
$conn->close();
?>

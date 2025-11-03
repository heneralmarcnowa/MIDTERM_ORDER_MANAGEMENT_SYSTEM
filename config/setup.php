<?php

require_once __DIR__ . '/database.php';

// Read schema file
$schemaFile = __DIR__ . '/../database/schema.sql';
if (!file_exists($schemaFile)) {
    die("Error: schema.sql not found!");
}

$schema = file_get_contents($schemaFile);

// Remove AUTO_INCREMENT adjustments (handle separately)
$schema = preg_replace('/AUTO_INCREMENT=\d+/', 'AUTO_INCREMENT=1', $schema);

echo "<h1>Order Management System - Database Setup</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    .container { background: white; padding: 30px; border-radius: 10px; max-width: 800px; margin: 0 auto; }
    .success { color: green; padding: 10px; background: #e8f5e9; border-radius: 5px; margin: 10px 0; }
    .error { color: red; padding: 10px; background: #ffebee; border-radius: 5px; margin: 10px 0; }
    .info { color: blue; padding: 10px; background: #e3f2fd; border-radius: 5px; margin: 10px 0; }
    button { padding: 10px 20px; background: #c87941; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
    button:hover { background: #8c5a30; }
</style>";

echo "<div class='container'>";

try {
    // Create connection without database
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    
    if ($conn->connect_error) {
        die("<div class='error'>Connection failed: " . $conn->connect_error . "</div>");
    }
    
    echo "<div class='success'>✓ Successfully connected to MySQL server</div>";
    
    // Split schema into individual statements
    $statements = array_filter(array_map('trim', explode(';', $schema)));
    
    foreach ($statements as $statement) {
        if (empty($statement)) continue;
        
        // Skip comments
        if (preg_match('/^\/\*/', $statement) || preg_match('/^--/', $statement)) {
            continue;
        }
        
        // Remove inline comments
        $statement = preg_replace('/\/\*.*?\*\//s', '', $statement);
        $statement = preg_replace('/--.*$/m', '', $statement);
        $statement = trim($statement);
        
        if (empty($statement)) continue;
        
        // Execute statement
        if ($conn->multi_query($statement)) {
            // Flush results
            do {
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            } while ($conn->next_result());
            
            echo "<div class='success'>✓ Executed statement successfully</div>";
        } else {
            // Check if error is "already exists" - that's OK
            if (strpos($conn->error, 'already exists') !== false || 
                strpos($conn->error, 'Duplicate entry') !== false) {
                echo "<div class='info'>ℹ " . $conn->error . "</div>";
            } else {
                echo "<div class='error'>✗ Error: " . $conn->error . "</div>";
                echo "<div class='error'>Statement: " . substr($statement, 0, 100) . "...</div>";
            }
        }
    }
    
    echo "<div class='success'>✓ Database setup complete!</div>";
    echo "<div class='info'><strong>Default Login Credentials:</strong><br>Username: superadmin<br>Password: admin123</div>";
    
    $conn->close();
    
    echo "<br><button onclick='window.location.href=\"test_connection.php\"'>Test Connection</button> ";
    echo "<button onclick='window.location.href=\"login.php\"'>Go to Login</button>";
    
} catch (Exception $e) {
    echo "<div class='error'>✗ Error: " . $e->getMessage() . "</div>";
}

echo "</div>";
?>


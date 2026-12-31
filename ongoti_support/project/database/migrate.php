<?php
/**
 * Ongoti Tech Self-Service Portal
 * Database Migration Script
 */

// Configuration
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_name = getenv('DB_NAME') ?: 'ongoti_support';
$db_user = getenv('DB_USER') ?: 'ongoti_support_user';
$db_pass = getenv('DB_PASS') ?: '';

// Connect to database
$conn = new mysqli($db_host, $db_user, $db_pass);

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS `" . $db_name . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!$conn->query($sql)) {
    die('Error creating database: ' . $conn->error);
}

// Select database
$conn->select_db($db_name);

// Read and execute schema
$schema_file = __DIR__ . '/schema.sql';
if (!file_exists($schema_file)) {
    die('Schema file not found: ' . $schema_file);
}

$schema = file_get_contents($schema_file);
$statements = explode(';', $schema);

foreach ($statements as $statement) {
    $statement = trim($statement);
    if (!empty($statement)) {
        if (!$conn->query($statement)) {
            echo "Error executing SQL: " . $conn->error . "\n";
            echo "SQL: " . $statement . "\n\n";
        }
    }
}

$conn->close();
echo "Database migration completed successfully!\n";

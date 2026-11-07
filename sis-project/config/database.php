<?php
// config/database.php

$vm_ip    = '192.168.1.111'; // Replace with your Database VM's actual IP address
$db_name  = 'sis_db';
$db_user  = 'sis_admin';
$db_pass  = 'your_password';
$charset  = 'utf8mb4';

$dsn = "mysql:host=$vm_ip;port=3306;dbname=$db_name;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throws clear errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Returns associative arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Enforces strict SQL security
    PDO::ATTR_TIMEOUT            => 5,                      // 5-second timeout if VM is unreachable
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    $db_error = $e->getMessage();
}
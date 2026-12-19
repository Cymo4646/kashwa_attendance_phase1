<?php
// Run this file ONCE in a browser after importing the database.
// Then delete this file or move it outside the public web directory.
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

$full_name = 'System Administrator';
$username = 'admin';
$password = 'ChangeThisPassword123!';

$stmt = $pdo->prepare('SELECT user_id FROM users WHERE username = ?');
$stmt->execute([$username]);

if ($stmt->fetch()) {
    exit('The admin account already exists. Delete this setup file.');
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$insert = $pdo->prepare(
    'INSERT INTO users (full_name, username, password_hash, role)
     VALUES (?, ?, ?, ?)'
);
$insert->execute([$full_name, $username, $hash, 'admin']);

echo 'Administrator created. Username: admin. Temporary password: ChangeThisPassword123!. ';
echo 'Log in and change this password immediately. Delete this setup file now.';

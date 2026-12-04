<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { 
    http_response_code(404); exit; 
    }

require dirname(__DIR__) . '/src/bootstrap.php';

function ask(string $label): string {
    echo $label . ': ';
    return trim((string) fgets(STDIN));
}

try {
    $name = ask('Name');
    $email = strtolower(ask('Email'));
    $role = ask('Role (admin/student)');
    echo "Password input is visible in this terminal. Use a unique password.\n";
    $password = ask('Password (12-72 bytes)');
    if ($name === '' || strlen($name) > 150 || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['admin', 'student'], true) || strlen($password) < 12 || strlen($password) > 72) {
        throw new RuntimeException('Invalid name, email, role, or password length.');
    }
    $query = database()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $query->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    echo "Account created.\n";
} catch (Throwable $error) {
    fwrite(STDERR, "Account creation failed. Check the input, database setup, and whether the email already exists.\n");
    exit(1);
}

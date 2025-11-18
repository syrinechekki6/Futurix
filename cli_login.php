<?php
// Simple helper to simulate a POST request to the login endpoint from CLI
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = [
    'user_type' => 'admin',
    'username' => $argv[1] ?? 'admin',
    'password' => $argv[2] ?? 'admin'
];

chdir(__DIR__ . '/api');
require 'login.php';


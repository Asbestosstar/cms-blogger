<?php
$username = 'admin';
$password = 'contracena';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$api_key = bin2hex(random_bytes(16));

$user = [
    'username' => $username,
    'password' => $hashed_password,
    'api_key'  => $api_key
];

$users = ['users' => [$user]];
file_put_contents('users.json', json_encode($users));
?>

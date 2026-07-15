<?php
// config/google.php

// Replace these placeholders with your actual Google Client ID and Secret
define('GOOGLE_CLIENT_ID', '727978015575-bufghs7h9mse2drrf8hkk0l8k6agnm59.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', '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');
$_gproto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_ghost = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('GOOGLE_REDIRECT_URI', $_gproto . '://' . $_ghost . base_url('auth/google_callback.php'));

require_once __DIR__ . '/../vendor/autoload.php';

function getGoogleClient() {
    $client = new Google\Client();
    $client->setClientId(GOOGLE_CLIENT_ID);
    $client->setClientSecret(GOOGLE_CLIENT_SECRET);
    $client->setRedirectUri(GOOGLE_REDIRECT_URI);
    $client->addScope("email");
    $client->addScope("profile");
    return $client;
}

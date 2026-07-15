<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/google.php';

if (isset($_SESSION['user'])) {
    redirect('dashboard/index.php');
}

$client = getGoogleClient();

if (isset($_GET['code'])) {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (isset($token['error'])) {
        die("Error fetching access token: " . htmlspecialchars($token['error']));
    }
    $client->setAccessToken($token['access_token']);

    // Get profile info
    $google_oauth = new Google\Service\Oauth2($client);
    $google_account_info = $google_oauth->userinfo->get();
    
    $google_id = $google_account_info->id;
    $email = $google_account_info->email;
    $name = $google_account_info->name;
    $picture = $google_account_info->picture;

    // Check if user exists by google_id
    $stmt = $conn->prepare("SELECT * FROM users WHERE google_id = ? LIMIT 1");
    $stmt->bind_param("s", $google_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if ($res) {
        // User found by google_id
        if ($res['status'] === 'pending') {
            die("Akun Anda sedang menunggu persetujuan Admin.");
        } elseif ($res['status'] === 'nonaktif') {
            die("Akun Anda telah dinonaktifkan.");
        }
        
        unset($res['password']);
        $_SESSION['user'] = $res;
        redirect('dashboard/index.php');
    } else {
        // Check if user exists by email
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();

        if ($res) {
            // Update existing user with google_id
            $stmt_update = $conn->prepare("UPDATE users SET google_id = ?, foto = ? WHERE id_user = ?");
            $stmt_update->bind_param("ssi", $google_id, $picture, $res['id_user']);
            $stmt_update->execute();

            if ($res['status'] === 'pending') {
                die("Akun Anda sedang menunggu persetujuan Admin.");
            } elseif ($res['status'] === 'nonaktif') {
                die("Akun Anda telah dinonaktifkan.");
            }

            $res['google_id'] = $google_id;
            if (empty($res['foto'])) {
                $res['foto'] = $picture;
            }
            unset($res['password']);
            $_SESSION['user'] = $res;
            redirect('dashboard/index.php');
        } else {
            // User does not exist, redirect to register with prefilled data
            $_SESSION['google_register'] = [
                'name' => $name,
                'email' => $email,
                'google_id' => $google_id,
                'picture' => $picture
            ];
            redirect('auth/register.php');
        }
    }
} else {
    // If no code, maybe direct access. Redirect to login.
    redirect('auth/login.php');
}

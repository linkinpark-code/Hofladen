<?php
// lib/auth.php
session_start();

function require_login() {
  if (!isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
  }
}

function current_user() {
  return $_SESSION['user'] ?? null;
}

function login($pdo, $username, $password) {
  $stmt = $pdo->prepare('SELECT * FROM `users` WHERE username=? AND active=1');
  $stmt->execute([$username]);
  $u = $stmt->fetch();
  if ($u && password_verify($password, $u['password_hash'])) {
    $_SESSION['user'] = [
      'id' => $u['id'],
      'username' => $u['username'],
      'full_name' => $u['full_name'],
      'role' => $u['role']
    ];
    return true;
  }
  return false;
}

function logout() {
  session_destroy();
}

function ensure_admin() {
  $u = current_user();
  if (!$u || $u['role'] !== 'admin') {
    http_response_code(403);
    exit('Forbidden');
  }
}

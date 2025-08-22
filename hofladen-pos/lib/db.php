<?php
$DB_HOST = '127.0.0.1';     // nicht 'localhost', damit kein Socket-Durcheinander
$DB_PORT = '3306';          // falls du eine 2. Instanz nutzt: 3307 oder dein Port
$DB_NAME = 'hofladen_pos';   // exakter Name der DB, in der users liegt
$DB_USER = 'root';          // oder dein MySQL-User
$DB_PASS = '';              // Passwort falls gesetzt

$dsn = "mysql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4";
$options = [
  PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  PDO::ATTR_EMULATE_PREPARES => false,
];
$pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);

// Erzwinge das Schema (falls MySQL-User kein Default-Schema hat)
$pdo->exec("USE `$DB_NAME`");

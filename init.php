<?php
require_once 'db.php';

// Création des tables
$pdo->exec("CREATE TABLE IF NOT EXISTS roles (
    id  INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(100) NOT NULL,
    password   VARCHAR(255) NOT NULL,
    role_id    INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS posts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(255) NOT NULL,
    author     VARCHAR(100),
    body       TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS comments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    post_id    INT NOT NULL,
    author     VARCHAR(100) NOT NULL,
    body       TEXT NOT NULL,
    approuve   TINYINT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS logs (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    action     VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Insérer les rôles par défaut
$nombre_roles = $pdo->query("SELECT COUNT(*) FROM roles")->fetchColumn();
if ($nombre_roles == 0) {
    $pdo->exec("INSERT INTO roles (nom) VALUES ('admin'), ('visitor')");
}

// Créer le compte admin par défaut
$nombre_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($nombre_users == 0) {
    $id_role_admin = $pdo->query("SELECT id FROM roles WHERE nom = 'admin'")->fetchColumn();
    $mot_de_passe  = password_hash('admin123', PASSWORD_DEFAULT);

    $req = $pdo->prepare("INSERT INTO users (username, password, role_id) VALUES (?, ?, ?)");
    $req->execute(['admin', $mot_de_passe, $id_role_admin]);
}
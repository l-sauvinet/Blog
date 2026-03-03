<?php
session_start();
require_once 'db.php';

if (isset($_SESSION['user'])) {
    $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
    $req->execute(["Déconnexion : " . $_SESSION['user']['username']]);
}

session_destroy();
header('Location: index.php');
exit;
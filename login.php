<?php
session_start();
require_once 'db.php';
require_once 'init.php';

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom          = trim($_POST['username']);
    $mot_de_passe = trim($_POST['password']);

    $req = $pdo->prepare("
        SELECT users.*, roles.nom AS role
        FROM users
        JOIN roles ON users.role_id = roles.id
        WHERE users.username = ?
    ");
    $req->execute([$nom]);
    $user = $req->fetch();

    if ($user && password_verify($mot_de_passe, $user['password'])) {
        $_SESSION['user'] = [
            'username' => $user['username'],
            'role'     => $user['role']
        ];

        $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
        $req->execute(["Connexion ({$user['role']}) : $nom"]);

        header('Location: index.php');
        exit;
    } else {
        $erreur = "Identifiants incorrects.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion — Blog Lucas</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --couleur-fond:    #f5f0e8;
            --couleur-carte:   #fffdf8;
            --couleur-texte:   #1a1510;
            --couleur-discret: #7a6f62;
            --couleur-rouge:   #c0392b;
            --couleur-bordure: #d8cfc0;
        }

        body { font-family:'Lato',sans-serif; background:var(--couleur-fond); color:var(--couleur-texte); min-height:100vh; display:flex; flex-direction:column; }

        /* ---- HEADER ---- */
        header { background:var(--couleur-texte); color:white; padding:0 2rem; min-height:80px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 2px 12px rgba(0,0,0,.3); }
        .header-marque { display:flex; align-items:center; gap:14px; }
        .header-logo { width:42px; height:42px; background:var(--couleur-rouge); border-radius:8px; display:flex; align-items:center; justify-content:center; font-family:'Playfair Display',serif; font-size:1.4rem; font-weight:700; color:white; }
        .header-titre { font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; }
        .header-titre span { color:var(--couleur-rouge); }
        .header-nav a { color:#ccc; text-decoration:none; font-size:.85rem; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; padding:8px 16px; border-radius:4px; transition:all .2s; }
        .header-nav a:hover { color:white; background:rgba(255,255,255,.1); }

        /* ---- ZONE CENTRALE ---- */
        .zone-centrale { flex:1; display:flex; justify-content:center; align-items:center; padding:2rem; }

        /* ---- BOÎTE DE CONNEXION ---- */
        .boite-connexion { background:var(--couleur-carte); border:1px solid var(--couleur-bordure); border-radius:12px; padding:2.5rem; width:100%; max-width:380px; box-shadow:0 4px 24px rgba(0,0,0,.08); }
        .boite-connexion h2 { font-family:'Playfair Display',serif; font-size:1.4rem; margin-bottom:1.5rem; }
        .boite-connexion input { font-family:'Lato',sans-serif; font-size:.95rem; width:100%; padding:10px 14px; margin-bottom:1rem; border:1.5px solid var(--couleur-bordure); border-radius:8px; background:var(--couleur-fond); color:var(--couleur-texte); outline:none; transition:border-color .2s,box-shadow .2s; }
        .boite-connexion input:focus { border-color:var(--couleur-rouge); box-shadow:0 0 0 3px rgba(192,57,43,.1); }

        .btn-connexion { width:100%; background:var(--couleur-rouge); color:white; border:none; padding:12px; border-radius:8px; font-family:'Lato',sans-serif; font-size:.9rem; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; cursor:pointer; transition:background .2s,transform .1s; }
        .btn-connexion:hover  { background:#a93226; }
        .btn-connexion:active { transform:scale(.98); }

        .message-erreur { background:#fadbd8; color:var(--couleur-rouge); padding:10px 14px; border-radius:8px; margin-bottom:1rem; font-size:.9rem; }
        .message-indice { background:#eaf4fb; color:#1a5276; padding:10px 14px; border-radius:8px; margin-bottom:1rem; font-size:.85rem; }

        .lien-bas { display:block; text-align:center; margin-top:1rem; color:var(--couleur-discret); font-size:.85rem; text-decoration:none; transition:color .2s; }
        .lien-bas:hover { color:var(--couleur-texte); }

        /* ---- FOOTER ---- */
        footer { background:var(--couleur-texte); color:#aaa; text-align:center; padding:1.6rem 2rem; font-size:.82rem; }
        footer strong { color:white; }
    </style>
</head>
<body>

<header>
    <div class="header-marque">
        <div class="header-logo">BL</div>
        <div class="header-titre">Blog<span>Lucas</span></div>
    </div>
    <nav class="header-nav">
        <a href="index.php">← Retour au blog</a>
    </nav>
</header>

<div class="zone-centrale">
    <div class="boite-connexion">

        <h2>🔐 Connexion</h2>

        <div class="message-indice">Identifiants par défaut : <strong>admin</strong> / <strong>admin123</strong></div>

        <?php if ($erreur): ?>
            <div class="message-erreur"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="username" placeholder="Nom d'utilisateur" required autofocus>
            <input type="password" name="password" placeholder="Mot de passe" required>
            <button type="submit" class="btn-connexion">Se connecter</button>
        </form>

        <a href="register.php" class="lien-bas">Pas encore de compte ? S'inscrire</a>
        <a href="index.php" class="lien-bas">← Retour au blog</a>

    </div>
</div>

<footer>
    <p><strong>Blog Lucas</strong> · Propulsé par PHP &amp; MySQL · <?= date('Y') ?></p>
</footer>

</body>
</html>
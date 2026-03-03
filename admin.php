<?php
session_start();
require_once 'db.php';
require_once 'init.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Supprimer un article
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $req = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $req->execute([$id]);

    $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
    $req->execute(["Article supprimé #$id"]);

    header('Location: admin.php');
    exit;
}

// Approuver un commentaire
if (isset($_GET['approuver'])) {
    $id = (int) $_GET['approuver'];

    $req = $pdo->prepare("UPDATE comments SET approuve = 1 WHERE id = ?");
    $req->execute([$id]);

    $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
    $req->execute(["Commentaire #$id approuvé"]);

    header('Location: admin.php');
    exit;
}

// Refuser un commentaire
if (isset($_GET['refuser'])) {
    $id = (int) $_GET['refuser'];

    $req = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $req->execute([$id]);

    $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
    $req->execute(["Commentaire #$id refusé"]);

    header('Location: admin.php');
    exit;
}

// Récupérer les données
$articles = $pdo->query("SELECT * FROM posts ORDER BY created_at DESC")->fetchAll();
$logs     = $pdo->query("SELECT * FROM logs ORDER BY created_at DESC LIMIT 30")->fetchAll();
$users    = $pdo->query("
    SELECT users.*, roles.nom AS role
    FROM users
    JOIN roles ON users.role_id = roles.id
    ORDER BY users.created_at DESC
")->fetchAll();
$commentaires_attente = $pdo->query("
    SELECT comments.*, posts.title AS titre_article
    FROM comments
    JOIN posts ON comments.post_id = posts.id
    WHERE comments.approuve = 0
    ORDER BY comments.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin — Blog Lucas</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing:border-box; margin:0; padding:0; }

        :root {
            --couleur-fond:    #f5f0e8;
            --couleur-carte:   #fffdf8;
            --couleur-texte:   #1a1510;
            --couleur-discret: #7a6f62;
            --couleur-rouge:   #c0392b;
            --couleur-beige:   #e8dcc8;
            --couleur-bordure: #d8cfc0;
        }

        body { font-family:'Lato',sans-serif; background:var(--couleur-fond); color:var(--couleur-texte); min-height:100vh; display:flex; flex-direction:column; }

        /* ---- HEADER ---- */
        header { background:var(--couleur-texte); color:white; padding:0 2rem; min-height:80px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 2px 12px rgba(0,0,0,.3); }
        .header-marque { display:flex; align-items:center; gap:14px; }
        .header-logo { width:42px; height:42px; background:var(--couleur-rouge); border-radius:8px; display:flex; align-items:center; justify-content:center; font-family:'Playfair Display',serif; font-size:1.4rem; font-weight:700; color:white; }
        .header-titre { font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; }
        .header-titre span { color:var(--couleur-rouge); }
        .header-nav { display:flex; align-items:center; gap:8px; }
        .header-nav a { color:#ccc; text-decoration:none; font-size:.85rem; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; padding:8px 16px; border-radius:4px; transition:all .2s; }
        .header-nav a:hover { color:white; background:rgba(255,255,255,.1); }
        .header-nav .btn-rouge { background:var(--couleur-rouge); color:white; }
        .header-nav .btn-vert  { background:#27ae60; color:white; }
        .header-nav .btn-rouge:hover { background:#a93226; }
        .header-nav .btn-vert:hover  { background:#1e8449; }

        /* ---- MAIN ---- */
        main { flex:1; max-width:960px; width:100%; margin:0 auto; padding:3rem 1.5rem; display:flex; flex-direction:column; gap:2rem; }

        /* ---- STATS ---- */
        .stats { display:flex; gap:16px; }
        .boite-stat { background:var(--couleur-carte); border:1px solid var(--couleur-bordure); border-radius:12px; padding:1.5rem 2rem; box-shadow:0 4px 24px rgba(0,0,0,.08); text-align:center; flex:1; }
        .boite-stat .chiffre { font-size:2.2rem; font-weight:700; color:var(--couleur-rouge); font-family:'Playfair Display',serif; }
        .boite-stat .etiquette { color:var(--couleur-discret); font-size:.85rem; margin-top:4px; text-transform:uppercase; letter-spacing:1px; }

        /* ---- SECTIONS ---- */
        .section { background:var(--couleur-carte); border:1px solid var(--couleur-bordure); border-radius:12px; box-shadow:0 4px 24px rgba(0,0,0,.08); overflow:hidden; }
        .section-entete { padding:1rem 1.5rem; border-bottom:1px solid var(--couleur-bordure); font-family:'Playfair Display',serif; font-size:1.1rem; background:var(--couleur-beige); display:flex; align-items:center; gap:8px; }
        .badge-attente { background:var(--couleur-rouge); color:white; border-radius:20px; padding:2px 10px; font-size:.8rem; font-family:'Lato',sans-serif; }

        table { width:100%; border-collapse:collapse; }
        th { padding:10px 16px; text-align:left; font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:var(--couleur-discret); border-bottom:1px solid var(--couleur-bordure); background:var(--couleur-fond); }
        td { padding:12px 16px; border-bottom:1px solid var(--couleur-bordure); font-size:.88rem; }
        tr:last-child td { border-bottom:none; }
        tr:hover td { background:var(--couleur-fond); }

        .td-apercu { max-width:220px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:var(--couleur-discret); }

        .btn-supprimer { color:var(--couleur-rouge); text-decoration:none; font-size:.82rem; font-weight:700; padding:4px 10px; border:1.5px solid var(--couleur-bordure); border-radius:6px; transition:all .2s; }
        .btn-supprimer:hover { background:#fadbd8; border-color:var(--couleur-rouge); }
        .btn-approuver { color:#27ae60; text-decoration:none; font-size:.82rem; font-weight:700; padding:4px 10px; border:1.5px solid #27ae60; border-radius:6px; transition:all .2s; }
        .btn-approuver:hover { background:#d5f5e3; }

        .aucun { padding:1rem 1.5rem; color:var(--couleur-discret); font-size:.9rem; }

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
        <a href="index.php" class="btn-vert">← Blog</a>
        <a href="logout.php" class="btn-rouge">Déconnexion</a>
    </nav>
</header>

<main>

    <!-- Statistiques -->
    <div class="stats">
        <div class="boite-stat">
            <div class="chiffre"><?= count($articles) ?></div>
            <div class="etiquette">Articles</div>
        </div>
        <div class="boite-stat">
            <div class="chiffre"><?= count($users) ?></div>
            <div class="etiquette">Utilisateurs</div>
        </div>
        <div class="boite-stat">
            <div class="chiffre"><?= count($commentaires_attente) ?></div>
            <div class="etiquette">En attente</div>
        </div>
        <div class="boite-stat">
            <div class="chiffre"><?= count($logs) ?></div>
            <div class="etiquette">Logs</div>
        </div>
    </div>

    <!-- Commentaires en attente -->
    <div class="section">
        <div class="section-entete">
            💬 Commentaires en attente
            <?php if (count($commentaires_attente) > 0): ?>
                <span class="badge-attente"><?= count($commentaires_attente) ?></span>
            <?php endif; ?>
        </div>
        <?php if (empty($commentaires_attente)): ?>
            <p class="aucun">Aucun commentaire en attente.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Auteur</th>
                        <th>Commentaire</th>
                        <th>Article</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($commentaires_attente as $comment): ?>
                        <tr>
                            <td><?= $comment['id'] ?></td>
                            <td><?= htmlspecialchars($comment['author']) ?></td>
                            <td class="td-apercu"><?= htmlspecialchars($comment['body']) ?></td>
                            <td><?= htmlspecialchars($comment['titre_article']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($comment['created_at'])) ?></td>
                            <td style="display:flex;gap:6px;">
                                <a href="?approuver=<?= $comment['id'] ?>" class="btn-approuver">✓ Approuver</a>
                                <a href="?refuser=<?= $comment['id'] ?>"
                                   class="btn-supprimer"
                                   onclick="return confirm('Refuser ce commentaire ?')">✕ Refuser</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <!-- Tableau des articles -->
    <div class="section">
        <div class="section-entete">📝 Articles</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Titre</th>
                    <th>Auteur</th>
                    <th>Aperçu</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $article): ?>
                    <tr>
                        <td><?= $article['id'] ?></td>
                        <td><?= htmlspecialchars($article['title']) ?></td>
                        <td><?= htmlspecialchars($article['author']) ?></td>
                        <td class="td-apercu"><?= htmlspecialchars($article['body']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($article['created_at'])) ?></td>
                        <td>
                            <a href="?delete=<?= $article['id'] ?>"
                               class="btn-supprimer"
                               onclick="return confirm('Supprimer cet article ?')">✕ Supprimer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Tableau des utilisateurs -->
    <div class="section">
        <div class="section-entete">👥 Utilisateurs</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Username</th>
                    <th>Rôle</th>
                    <th>Inscrit le</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= $user['id'] ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['role']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Logs -->
    <div class="section">
        <div class="section-entete">📋 Logs d'activité</div>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Action</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= $log['id'] ?></td>
                        <td><?= htmlspecialchars($log['action']) ?></td>
                        <td><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</main>

<footer>
    <p><strong>Blog Lucas</strong> · Tableau de bord Admin · <?= date('Y') ?></p>
</footer>

</body>
</html>
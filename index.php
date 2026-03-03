<?php
session_start();
require_once 'db.php';
require_once 'init.php';

// Niveau d'accès
$est_connecte = isset($_SESSION['user']);
$est_visitor  = $est_connecte && $_SESSION['user']['role'] === 'visitor';
$est_admin    = $est_connecte && $_SESSION['user']['role'] === 'admin';

// Publier un article (admin seulement)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title']) && $est_admin) {
    $titre   = trim($_POST['title']);
    $contenu = trim($_POST['body']);
    $auteur  = $_SESSION['user']['username'];

    if ($titre != '' && $contenu != '') {
        $req = $pdo->prepare("INSERT INTO posts (title, author, body) VALUES (?, ?, ?)");
        $req->execute([$titre, $auteur, $contenu]);

        $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
        $req->execute(["Nouvel article : $titre par $auteur"]);

        header('Location: index.php');
        exit;
    }
}

// Poster un commentaire (visitor et admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_body']) && $est_connecte) {
    $post_id  = (int) $_POST['post_id'];
    $contenu  = trim($_POST['comment_body']);
    $auteur   = $_SESSION['user']['username'];
    $approuve = 1; // Approuvé par défaut

    if ($contenu != '') {
        $req = $pdo->prepare("INSERT INTO comments (post_id, author, body, approuve) VALUES (?, ?, ?, ?)");
        $req->execute([$post_id, $auteur, $contenu, $approuve]);

        $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
        $req->execute(["Commentaire de $auteur sur l'article #$post_id"]);

        header('Location: index.php#article-' . $post_id);
        exit;
    }
}

// Supprimer un article (admin seulement)
if (isset($_GET['delete']) && $est_admin) {
    $id = (int) $_GET['delete'];

    $req = $pdo->prepare("DELETE FROM posts WHERE id = ?");
    $req->execute([$id]);

    $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
    $req->execute(["Article supprimé #$id"]);

    header('Location: index.php');
    exit;
}

// Masquer un commentaire (admin seulement)
if (isset($_GET['desapprouver']) && $est_admin) {
    $id = (int) $_GET['desapprouver'];

    $req = $pdo->prepare("UPDATE comments SET approuve = 0 WHERE id = ?");
    $req->execute([$id]);

    $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
    $req->execute(["Commentaire #$id masqué"]);

    header('Location: index.php');
    exit;
}

// Réafficher un commentaire (admin seulement)
if (isset($_GET['approuver']) && $est_admin) {
    $id = (int) $_GET['approuver'];

    $req = $pdo->prepare("UPDATE comments SET approuve = 1 WHERE id = ?");
    $req->execute([$id]);

    $req = $pdo->prepare("INSERT INTO logs (action) VALUES (?)");
    $req->execute(["Commentaire #$id réaffiché"]);

    header('Location: index.php');
    exit;
}

// Récupérer tous les articles
$articles = $pdo->query("SELECT * FROM posts ORDER BY created_at DESC")->fetchAll();

// Récupérer les commentaires — l'admin voit tout, les autres voient seulement approuve = 1
$comments  = [];
if ($est_admin) {
    $resultats = $pdo->query("SELECT * FROM comments ORDER BY created_at ASC")->fetchAll();
} else {
    $resultats = $pdo->query("SELECT * FROM comments WHERE approuve = 1 ORDER BY created_at ASC")->fetchAll();
}
foreach ($resultats as $comment) {
    $comments[$comment['post_id']][] = $comment;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog Lucas</title>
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
        header { background:var(--couleur-texte); color:white; padding:0 2rem; display:flex; align-items:center; justify-content:space-between; min-height:80px; position:sticky; top:0; z-index:100; box-shadow:0 2px 12px rgba(0,0,0,.3); }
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
        .header-nav .nom-user { color:#aaa; font-size:.85rem; padding:8px 16px; }

        /* ---- MAIN ---- */
        main { flex:1; max-width:860px; width:100%; margin:0 auto; padding:3rem 1.5rem; display:flex; flex-direction:column; gap:2.5rem; }

        /* ---- FORMULAIRE ARTICLE ---- */
        .section-ecrire { background:var(--couleur-carte); border-radius:12px; padding:2rem 2.5rem; box-shadow:0 4px 24px rgba(0,0,0,.08); border:1px solid var(--couleur-bordure); }

        .titre-section { font-family:'Playfair Display',serif; font-size:1.4rem; margin-bottom:1.5rem; display:flex; align-items:center; gap:10px; }
        .titre-section::before { content:''; display:inline-block; width:4px; height:28px; background:var(--couleur-rouge); border-radius:2px; }
        .titre-section.barre-noire::before { background:var(--couleur-texte); }

        .champ { display:flex; flex-direction:column; gap:6px; margin-bottom:1rem; }
        label { font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:var(--couleur-discret); }

        input[type="text"], textarea { font-family:'Lato',sans-serif; font-size:.95rem; padding:10px 14px; border:1.5px solid var(--couleur-bordure); border-radius:8px; background:var(--couleur-fond); color:var(--couleur-texte); outline:none; transition:border-color .2s,box-shadow .2s; }
        input[type="text"]:focus, textarea:focus { border-color:var(--couleur-rouge); box-shadow:0 0 0 3px rgba(192,57,43,.1); }
        textarea { resize:vertical; min-height:140px; line-height:1.6; }

        .btn-publier { background:var(--couleur-rouge); color:white; border:none; padding:12px 32px; border-radius:8px; font-family:'Lato',sans-serif; font-size:.9rem; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; cursor:pointer; transition:background .2s,transform .1s; }
        .btn-publier:hover  { background:#a93226; }
        .btn-publier:active { transform:scale(.98); }

        /* ---- ARTICLES ---- */
        .compteur { font-size:.85rem; color:var(--couleur-discret); background:var(--couleur-beige); padding:2px 10px; border-radius:20px; font-weight:700; }

        .carte-article { background:var(--couleur-carte); border:1px solid var(--couleur-bordure); border-radius:12px; padding:1.8rem 2rem; margin-bottom:1.2rem; box-shadow:0 4px 24px rgba(0,0,0,.08); position:relative; transition:transform .2s,box-shadow .2s; }
        .carte-article:hover { transform:translateY(-2px); box-shadow:0 8px 32px rgba(0,0,0,.12); }

        .article-meta { display:flex; align-items:center; gap:12px; margin-bottom:.8rem; }
        .initiale { width:36px; height:36px; background:var(--couleur-rouge); border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-weight:700; font-size:1rem; text-transform:uppercase; flex-shrink:0; }
        .article-auteur { font-weight:700; font-size:.9rem; }
        .article-date   { color:var(--couleur-discret); font-size:.82rem; }
        .article-titre  { font-family:'Playfair Display',serif; font-size:1.35rem; font-weight:700; margin-bottom:.7rem; line-height:1.3; }
        .article-contenu { color:#3a3028; line-height:1.75; font-size:.95rem; white-space:pre-wrap; }

        .btn-supprimer-article { position:absolute; top:1.2rem; right:1.2rem; background:none; border:1.5px solid var(--couleur-bordure); color:var(--couleur-discret); border-radius:6px; padding:4px 10px; font-size:.75rem; cursor:pointer; text-decoration:none; transition:all .2s; }
        .btn-supprimer-article:hover { border-color:var(--couleur-rouge); color:var(--couleur-rouge); background:#fadbd8; }

        .aucun { text-align:center; padding:3rem; color:var(--couleur-discret); background:var(--couleur-carte); border:2px dashed var(--couleur-bordure); border-radius:12px; }

        /* ---- COMMENTAIRES ---- */
        .section-commentaires { margin-top:1.5rem; padding-top:1.5rem; border-top:1px solid var(--couleur-bordure); }
        .titre-commentaires { font-size:.95rem; font-weight:700; margin-bottom:1rem; display:flex; align-items:center; gap:8px; }

        .carte-commentaire { background:var(--couleur-fond); border:1px solid var(--couleur-bordure); border-radius:8px; padding:.9rem 1rem; margin-bottom:.7rem; }
        .carte-commentaire.masque { opacity:.6; border-color:var(--couleur-rouge); border-style:dashed; }

        .comment-meta { display:flex; align-items:center; gap:8px; margin-bottom:.5rem; }
        .initiale-sm { width:28px; height:28px; background:var(--couleur-rouge); border-radius:50%; display:flex; align-items:center; justify-content:center; color:white; font-weight:700; font-size:.8rem; text-transform:uppercase; flex-shrink:0; }
        .comment-body { font-size:.9rem; line-height:1.6; color:#3a3028; white-space:pre-wrap; }

        .badge-masque { font-size:.75rem; color:var(--couleur-rouge); font-weight:700; margin-left:6px; }

        .comment-actions { margin-top:.6rem; display:flex; gap:6px; }
        .btn-masquer { font-size:.78rem; font-weight:700; color:var(--couleur-rouge); text-decoration:none; padding:3px 10px; border:1.5px solid var(--couleur-rouge); border-radius:6px; transition:all .2s; }
        .btn-masquer:hover { background:#fadbd8; }
        .btn-reafficher { font-size:.78rem; font-weight:700; color:#27ae60; text-decoration:none; padding:3px 10px; border:1.5px solid #27ae60; border-radius:6px; transition:all .2s; }
        .btn-reafficher:hover { background:#d5f5e3; }

        .aucun-commentaire { font-size:.85rem; color:var(--couleur-discret); margin-bottom:1rem; }
        .aucun-commentaire a { color:var(--couleur-rouge); text-decoration:none; font-weight:700; }

        .form-commentaire { display:flex; flex-direction:column; gap:8px; margin-top:1rem; }
        .form-commentaire textarea { min-height:80px; }
        .btn-commenter { align-self:flex-start; background:var(--couleur-texte); color:white; border:none; padding:9px 22px; border-radius:8px; font-family:'Lato',sans-serif; font-size:.85rem; font-weight:700; cursor:pointer; transition:background .2s; }
        .btn-commenter:hover { background:#3a3028; }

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
        <a href="#articles">Articles</a>
        <?php if (!$est_connecte): ?>
            <a href="login.php" class="btn-rouge">Connexion</a>
            <a href="register.php">S'inscrire</a>
        <?php elseif ($est_admin): ?>
            <a href="#ecrire">Écrire</a>
            <a href="admin.php" class="btn-vert">Admin</a>
            <a href="logout.php">Déconnexion</a>
        <?php else: ?>
            <span class="nom-user">👤 <?= htmlspecialchars($_SESSION['user']['username']) ?></span>
            <a href="logout.php">Déconnexion</a>
        <?php endif; ?>
    </nav>
</header>

<main>

    <?php if ($est_admin): ?>
        <section class="section-ecrire" id="ecrire">
            <h2 class="titre-section">Écrire un article</h2>
            <form method="POST">
                <div class="champ">
                    <label>Titre</label>
                    <input type="text" name="title" placeholder="Un titre accrocheur..." required>
                </div>
                <div class="champ">
                    <label>Contenu</label>
                    <textarea name="body" placeholder="Écrivez votre article ici..." required></textarea>
                </div>
                <button type="submit" class="btn-publier">Publier l'article →</button>
            </form>
        </section>
    <?php endif; ?>

    <section id="articles">
        <h2 class="titre-section barre-noire">
            Articles
            <span class="compteur"><?= count($articles) ?></span>
        </h2>

        <?php if (empty($articles)): ?>
            <div class="aucun">
                <p>Aucun article pour l'instant.</p>
            </div>
        <?php else: ?>
            <?php foreach ($articles as $article): ?>
                <article class="carte-article" id="article-<?= $article['id'] ?>">

                    <?php if ($est_admin): ?>
                        <a href="?delete=<?= $article['id'] ?>"
                           class="btn-supprimer-article"
                           onclick="return confirm('Supprimer cet article ?')">✕ Supprimer</a>
                    <?php endif; ?>

                    <div class="article-meta">
                        <div class="initiale">
                            <?= mb_strtoupper(mb_substr($article['author'], 0, 1)) ?>
                        </div>
                        <div>
                            <div class="article-auteur"><?= htmlspecialchars($article['author']) ?></div>
                            <div class="article-date"><?= date('d/m/Y à H:i', strtotime($article['created_at'])) ?></div>
                        </div>
                    </div>

                    <h3 class="article-titre"><?= htmlspecialchars($article['title']) ?></h3>
                    <div class="article-contenu"><?= htmlspecialchars($article['body']) ?></div>

                    <!-- Section commentaires -->
                    <div class="section-commentaires">
                        <h4 class="titre-commentaires">
                            Commentaires
                            <span class="compteur"><?= count($comments[$article['id']] ?? []) ?></span>
                        </h4>

                        <?php if (!empty($comments[$article['id']])): ?>
                            <?php foreach ($comments[$article['id']] as $comment): ?>
                                <div class="carte-commentaire <?= $comment['approuve'] == 0 ? 'masque' : '' ?>">
                                    <div class="comment-meta">
                                        <div class="initiale-sm">
                                            <?= mb_strtoupper(mb_substr($comment['author'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <span class="article-auteur"><?= htmlspecialchars($comment['author']) ?></span>
                                            <span class="article-date"> · <?= date('d/m/Y à H:i', strtotime($comment['created_at'])) ?></span>
                                            <?php if ($est_admin && $comment['approuve'] == 0): ?>
                                                <span class="badge-masque">🚫 Masqué</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="comment-body"><?= htmlspecialchars($comment['body']) ?></div>

                                    <?php if ($est_admin): ?>
                                        <div class="comment-actions">
                                            <?php if ($comment['approuve'] == 1): ?>
                                                <a href="?desapprouver=<?= $comment['id'] ?>"
                                                   onclick="return confirm('Masquer ce commentaire ?')"
                                                   class="btn-masquer">🚫 Masquer</a>
                                            <?php else: ?>
                                                <a href="?approuver=<?= $comment['id'] ?>"
                                                   class="btn-reafficher">✓ Réafficher</a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="aucun-commentaire">Aucun commentaire pour l'instant.</p>
                        <?php endif; ?>

                        <?php if ($est_connecte): ?>
                            <form method="POST" class="form-commentaire">
                                <input type="hidden" name="post_id" value="<?= $article['id'] ?>">
                                <textarea name="comment_body" placeholder="Écrire un commentaire..." required></textarea>
                                <button type="submit" class="btn-commenter">Commenter →</button>
                            </form>
                        <?php else: ?>
                            <p class="aucun-commentaire">
                                <a href="login.php">Connectez-vous</a> pour laisser un commentaire.
                            </p>
                        <?php endif; ?>
                    </div>

                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

</main>

<footer>
    <p><strong>Blog Lucas</strong> · Propulsé par PHP &amp; MySQL · <?= date('Y') ?></p>
</footer>

</body>
</html>
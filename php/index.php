<!DOCTYPE html>
<html lang="fr">
<?php
require 'database.php';
require 'stat.php';
session_start();

// --- GESTION DES AVIS (SOUMISSION) ---
$review_success = '';
$review_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (isset($_SESSION['user_id'])) {
        $rating = intval($_POST['rating']);
        $comment = trim($_POST['comment']);
        $current_user_id = $_SESSION['user_id'];

        // 1. Vérifier si l'utilisateur a déjà laissé un avis
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM review WHERE user_id = ?");
        $stmtCheck->execute([$current_user_id]);
        $alreadyReviewed = $stmtCheck->fetchColumn() > 0;

        if ($alreadyReviewed) {
            // $review_error = "Vous avez déjà soumis un avis. Merci pour votre retour !";
        } elseif ($rating >= 1 && $rating <= 5 && !empty($comment)) {
            // 2. is_approved est à 0 par défaut (en attente de votre validation)
            $stmt = $pdo->prepare("INSERT INTO review (user_id, rating, comment, is_approved, created_at) VALUES (?, ?, ?, 0, NOW())");
            $stmt->execute([$current_user_id, $rating, $comment]);
            $review_success = "Merci ! Votre avis a bien été envoyé. Il sera visible dès qu'un administrateur l'aura approuvé.";
        } else {
            $review_error = "Veuillez fournir une note valide et un commentaire.";
        }
    } else {
        $review_error = "Vous devez être connecté pour laisser un avis.";
    }
}

// --- VÉRIFICATION POUR L'AFFICHAGE DU BOUTON ---
$user_has_reviewed = false;
if (isset($_SESSION['user_id'])) {
    $stmtCheckBtn = $pdo->prepare("SELECT COUNT(*) FROM review WHERE user_id = ?");
    $stmtCheckBtn->execute([$_SESSION['user_id']]);
    $user_has_reviewed = ($stmtCheckBtn->fetchColumn() > 0);
}

// --- RÉCUPÉRATION DES AVIS APPROUVÉS (les plus récents en premier) ---
$stmtReviews = $pdo->query("SELECT r.rating, r.comment, r.created_at, u.name 
                            FROM review r 
                            JOIN user u ON r.user_id = u.user_id 
                            WHERE r.is_approved = 1 
                            ORDER BY r.created_at DESC");
$approvedReviews = $stmtReviews->fetchAll(PDO::FETCH_ASSOC);
?>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Accueil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .partner-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .partner-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 .5rem 1rem rgba(0,0,0,.1) !important;
        }
    </style>
</head>

<body class="bg-light">
    <div>
        <?php include 'navbar.php'; ?>
    </div>

    <div class="px-3 px-md-4 py-5 my-5 text-center">
        <img class="d-block mx-auto mb-4" src="logo.png" alt="Logo Unify" style="height: 70px; width: auto;" />
        <h1 class="display-5 fw-bold text-body-emphasis">Unify</h1>
        <div class="col-lg-6 mx-auto">
            <p class="lead mb-4 text-muted">
                Bonjour, je m'appelle Andy.
                Dans le cadre de mon projet de fin d’année au lycée,
                j’ai choisi de développer un site web de gestion de projet nommé Unify.
                Ce site est encore en phase de démarrage et en cours de développement.
                Il est conçu avec les langages HTML, CSS, JavaScript, PHP et SQL.
                L’objectif principal d’Unify est d’offrir une plateforme sécurisée et
                facile à utiliser pour organiser et suivre l’avancement de projets.
            </p>
            <div class="d-grid gap-3 d-sm-flex justify-content-sm-center mb-5">
                <?php if (isset($_SESSION["user_id"])) { ?>
                    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                        <a type="button" class="btn btn-dark btn-lg px-4 gap-3 rounded" href="project.php">
                            Voir mes projets
                        </a>
                    </div>
                <?php } else { ?>
                    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                        <a type="button" class="btn btn-dark btn-lg px-4 gap-3 rounded" href="register.php">
                            Commencer
                        </a>
                    </div>
                <?php } ?>
                <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                    <a type="button" class="btn btn-secondary btn-lg px-4 gap-3 rounded" href="changelog.php">
                        Voir les mises à jour
                    </a>
                </div>
            </div>

            <p class="text-muted mt-3 small px-3 opacity-75">
                <small>⚠️ Les données sur la version de démonstration peuvent être réinitialisées périodiquement.</small>
            </p>
        </div>
    </div>

    <div class="container px-4 py-5" id="features">
        <h2 class="pb-2 border-bottom mb-4 fw-bold">Fonctionnalités Clés</h2>
        <div class="row g-4 py-4 row-cols-1 row-cols-md-2 row-cols-lg-3">

            <div class="col d-flex align-items-start">
                <div class="d-flex align-items-center justify-content-center bg-white text-dark me-3 flex-shrink-0 p-3 rounded-4 shadow-sm border border-light">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-kanban" viewBox="0 0 16 16">
                        <path d="M13.5 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-11a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h11zM6.5 14h1v-3.5a.5.5 0 0 0-.5-.5h-2a.5.5 0 0 0-.5.5V14h1.5V14zM13 14v-2.5a.5.5 0 0 0-.5-.5h-2a.5.5 0 0 0-.5.5V14h3zM8 14v-2.5a.5.5 0 0 0-.5-.5h-2a.5.5 0 0 0-.5.5V14h3zM14 2H2v12h12V2z" />
                    </svg>
                </div>
                <div>
                    <h3 class="fs-4 text-body-emphasis fw-bold">Gestion de Projet</h3>
                    <p class="text-muted">Créez des projets illimités, organisez vos espaces de travail et gardez une vue d'ensemble sur l'avancement.</p>
                </div>
            </div>

            <div class="col d-flex align-items-start">
                <div class="d-flex align-items-center justify-content-center bg-white text-dark me-3 flex-shrink-0 p-3 rounded-4 shadow-sm border border-light">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-check2-circle" viewBox="0 0 16 16">
                        <path d="M2.5 8a5.5 5.5 0 0 1 8.25-4.764.5.5 0 0 0 .5-.866A6.5 6.5 0 1 0 14.5 8a.5.5 0 0 0-1 0 5.5 5.5 0 1 1-11 0z" />
                        <path d="M15.354 3.354a.5.5 0 0 0-.708-.708L8 9.293 5.354 6.646a.5.5 0 1 0-.708.708l3 3a.5.5 0 0 0 .708 0l7-7z" />
                    </svg>
                </div>
                <div>
                    <h3 class="fs-4 text-body-emphasis fw-bold">Suivi des Tâches</h3>
                    <p class="text-muted">Ajoutez des tâches, définissez des priorités (Urgent, Moyen...) et mettez à jour les statuts en temps réel.</p>
                </div>
            </div>

            <div class="col d-flex align-items-start">
                <div class="d-flex align-items-center justify-content-center bg-white text-dark me-3 flex-shrink-0 p-3 rounded-4 shadow-sm border border-light">
                    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" fill="currentColor" class="bi bi-people-fill" viewBox="0 0 16 16">
                        <path d="M7 14s-1 0-1-1 1-4 5-4 5 3 5 4-1 1-1 1h8zm4-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" />
                        <path fill-rule="evenodd" d="M5.216 14A2.238 2.238 0 0 1 5 13c0-1.355.68-2.75 1.936-3.72A6.325 6.325 0 0 0 5 9c-4 0-5 3-5 4s1 1 1 1h4.216z" />
                    </svg>
                </div>
                <div>
                    <h3 class="fs-4 text-body-emphasis fw-bold">Collaboration</h3>
                    <p class="text-muted">Invitez des collaborateurs par email, travaillez en équipe sur les mêmes projets et suivez qui fait quoi.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container text-center my-5 px-3">
        <h2 class="pb-2 border-bottom mb-4 fw-bold text-start">Statistiques Unify</h2>
        <div class="row row-cols-1 row-cols-md-3 g-4 mt-3">

            <div class="col">
                <div class="card shadow-sm p-4 h-100 border-0 rounded-4">
                    <h3 class="fw-bold fs-1 text-dark"><?php echo htmlspecialchars($userCount, ENT_QUOTES); ?></h3>
                    <p class="text-muted mb-0 fw-medium">Utilisateurs enregistrés</p>
                </div>
            </div>

            <div class="col">
                <div class="card shadow-sm p-4 h-100 border-0 rounded-4">
                    <h3 class="fw-bold fs-1 text-dark"><?php echo htmlspecialchars($projectCount, ENT_QUOTES); ?></h3>
                    <p class="text-muted mb-0 fw-medium">Projets créés</p>
                </div>
            </div>

            <div class="col">
                <div class="card shadow-sm p-4 h-100 border-0 rounded-4">
                    <h3 class="fw-bold fs-1 text-dark"><?php echo htmlspecialchars($taskCount, ENT_QUOTES); ?></h3>
                    <p class="text-muted mb-0 fw-medium">Tâches enregistrées</p>
                </div>
            </div>

        </div>
    </div>

    <!-- <div class="container px-4 py-5" id="reviews">
        <h2 class="pb-2 border-bottom mb-4 fw-bold">Avis de nos utilisateurs</h2>

        <?php if ($review_success): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm text-center mx-auto rounded-3" style="max-width: 600px;">
                <?= htmlspecialchars($review_success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($review_error): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm text-center mx-auto rounded-3" style="max-width: 600px;">
                <?= htmlspecialchars($review_error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($approvedReviews)): ?>
            <div class="text-center text-muted w-100 py-5 bg-white rounded-4 shadow-sm border border-light">
                <div class="mb-3 opacity-25">
                    <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="currentColor" class="bi bi-chat-right-quote" viewBox="0 0 16 16">
                        <path d="M2 1a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h9.586a2 2 0 0 1 1.414.586l2 2V2a1 1 0 0 0-1-1H2zm12-1a2 2 0 0 1 2 2v12.793a.5.5 0 0 1-.854.353l-2.853-2.853a1 1 0 0 0-.707-.293H2a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h12z" />
                        <path d="M7.066 4.76A1.665 1.665 0 0 0 4 5.668a1.667 1.667 0 0 0 2.561 1.406c-.131.389-.375.804-.777 1.22a.417.417 0 1 0 .6.58c1.486-1.54 1.293-3.214.682-4.112zm4 0A1.665 1.665 0 0 0 8 5.668a1.667 1.667 0 0 0 2.561 1.406c-.131.389-.375.804-.777 1.22a.417.417 0 1 0 .6.58c1.486-1.54 1.293-3.214.682-4.112z" />
                    </svg>
                </div>
                <p>Aucun avis n'a été publié pour le moment. Soyez le premier !</p>
            </div>
        <?php else: ?>

            <?php
            $reviewChunks = array_chunk($approvedReviews, 3);
            ?>

            <div id="reviewsCarousel" class="carousel slide" data-bs-ride="false">
                <div class="carousel-inner py-3">
                    <?php foreach ($reviewChunks as $index => $chunk): ?>
                        <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                            <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-lg-3 justify-content-center px-2">
                                <?php foreach ($chunk as $rev): ?>
                                    <div class="col">
                                        <div class="card shadow-sm h-100 border-0 rounded-4">
                                            <div class="card-body p-4">
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="bg-dark text-white rounded d-flex align-items-center justify-content-center fw-bold me-3 shadow-sm" style="width: 44px; height: 44px;">
                                                        <?= strtoupper(substr($rev['name'], 0, 1)) ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0 fw-bold"><?= htmlspecialchars($rev['name']) ?></h6>
                                                        <small class="text-muted"><?= date('d/m/Y', strtotime($rev['created_at'])) ?></small>
                                                    </div>
                                                </div>
                                                <div class="mb-2 text-warning">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <?php if ($i <= $rev['rating']): ?>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-star-fill" viewBox="0 0 16 16">
                                                                <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z" />
                                                            </svg>
                                                        <?php else: ?>
                                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-star" viewBox="0 0 16 16">
                                                                <path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z" />
                                                            </svg>
                                                        <?php endif; ?>
                                                    <?php endfor; ?>
                                                </div>
                                                <p class="text-muted mb-0">"<?= nl2br(htmlspecialchars($rev['comment'])) ?>"</p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if (count($reviewChunks) > 1): ?>
                    <div class="d-flex justify-content-center mt-4 gap-3">
                        <button class="btn btn-outline-dark rounded-circle shadow-sm p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" type="button" data-bs-target="#reviewsCarousel" data-bs-slide="prev">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-chevron-left" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z" />
                            </svg>
                            <span class="visually-hidden">Précédent</span>
                        </button>
                        <button class="btn btn-outline-dark rounded-circle shadow-sm p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;" type="button" data-bs-target="#reviewsCarousel" data-bs-slide="next">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-chevron-right" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z" />
                            </svg>
                            <span class="visually-hidden">Suivant</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>

        <?php if (isset($_SESSION['user_id']) && !$user_has_reviewed): ?>
            <div class="text-center mt-5">
                <button class="btn btn-outline-dark rounded px-4" data-bs-toggle="modal" data-bs-target="#reviewModal">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-pencil-square me-2 mb-1" viewBox="0 0 16 16">
                        <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z" />
                        <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5v11z" />
                    </svg>
                    Laisser un avis
                </button>
            </div>
        <?php elseif (isset($_SESSION['user_id']) && $user_has_reviewed): ?>
            <div class="text-center mt-5">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded shadow-sm">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-check-circle me-1 mb-1" viewBox="0 0 16 16">
                        <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z" />
                        <path d="M10.97 4.97a.235.235 0 0 0-.02.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05z" />
                    </svg>
                    Vous avez déjà partagé votre avis. Merci !
                </span>
            </div>
        <?php endif; ?>
    </div> -->

    <!-- <div class="container py-5 px-3 px-md-4" id="partners">
        <h2 class="pb-2 border-bottom mb-4 fw-bold">Nos Partenaires</h2>
        <div class="row g-4 justify-content-center">
            <div class="col-md-6 col-lg-4">
                <a href="https://cmd.suyken.fr/" target="_blank" class="text-decoration-none">
                    <div class="card shadow-sm border-0 rounded-4 bg-white h-100 partner-card">
                        <div class="card-body text-center p-4 p-md-5">
                            <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm border border-light" style="width: 60px; height: 60px;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="currentColor" class="bi bi-list-check text-dark" viewBox="0 0 16 16">
                                  <path fill-rule="evenodd" d="M5 11.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm0-4a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zM3.854 2.146a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 1 1 .708-.708L2 3.293l1.146-1.147a.5.5 0 0 1 .708 0zm0 4a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 1 1 .708-.708L2 7.293l1.146-1.147a.5.5 0 0 1 .708 0zm0 4a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 0 1 .708-.708l.146.147 1.146-1.147a.5.5 0 0 1 .708 0z"/>
                                </svg>
                            </div>
                            <h4 class="fw-bold text-dark mb-2">Nexus</h4>
                            <p class="text-muted small mb-3">Un organisateur de tâches performant pour booster votre productivité.</p>
                            <span class="btn btn-outline-dark btn-sm rounded-pill px-3 fw-medium">Découvrir</span>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div> -->

    <div class="container py-5 px-3 px-md-4" id="changelog">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-end mb-4 border-bottom pb-3 gap-3">
            <h2 class="fw-bold mb-0">Dernière mise à jour</h2>
            <a href="changelog.php" class="btn btn-outline-dark btn-sm rounded px-3 fw-medium">Voir tout l'historique</a>
        </div>

        <div class="list-group shadow-sm rounded-4">
            <div class="list-group-item d-flex gap-3 py-4 bg-white border-0">
                <div class="d-flex flex-column flex-sm-row gap-2 w-100 justify-content-between">
                    <div>
                        <h5 class="mb-0 fw-bold text-dark">v1.5.0 - Refonte UX & Fonctionnalités Avancées</h5>
                        <p class="mb-0 opacity-75 mt-2">Amélioration globale de l'interface et nouvelles interactions.</p>
                        <ul class="mt-3 mb-1 text-muted ps-3">
                            <li class="mb-1"><strong>Design Minimaliste :</strong> Passage à un design 100% Bootstrap natif ("Squircle", modales flottantes).</li>
                            <li class="mb-1"><strong>Kanban Premium :</strong> Refonte visuelle des cartes avec effets au survol et couleurs douces.</li>
                            <li class="mb-1"><strong>Tableaux Interactifs :</strong> Redimensionnement des colonnes au glisser-déposer et ajustement auto au double-clic.</li>
                            <li class="mb-1"><strong>Gestion des Fichiers :</strong> Sécurité renforcée avec une limite stricte de 10 MB pour les uploads.</li>
                            <li class="mb-1"><strong>États Vides (Empty States) :</strong> Ajout d'écrans illustrés pour guider les nouveaux utilisateurs.</li>
                        </ul>
                    </div>
                    <span class="badge bg-light text-secondary border rounded-pill align-self-start px-3 py-2 mt-2 mt-sm-0 text-nowrap">30 Mars 2026</span>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="reviewModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold">Partagez votre expérience</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="index.php#reviews">
                    <div class="modal-body pt-4">
                        <label class="form-label fw-semibold small text-muted">NOTE (SUR 5)</label>
                        <select name="rating" class="form-select mb-3 rounded" required>
                            <option value="5">⭐⭐⭐⭐⭐ Parfait !</option>
                            <option value="4">⭐⭐⭐⭐ Très bien</option>
                            <option value="3">⭐⭐⭐ Correct</option>
                            <option value="2">⭐⭐ Décevant</option>
                            <option value="1">⭐ Mauvais</option>
                        </select>

                        <label class="form-label fw-semibold small text-muted">VOTRE AVIS</label>
                        <textarea name="comment" class="form-control rounded" rows="4" placeholder="Qu'avez-vous pensé de Unify ?" required></textarea>
                    </div>
                    <div class="modal-footer border-top-0 pt-0 pb-4">
                        <button type="button" class="btn btn-light text-muted rounded" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" name="submit_review" class="btn btn-dark px-4 rounded">Envoyer l'avis</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div>
        <?php include 'footer.php'; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
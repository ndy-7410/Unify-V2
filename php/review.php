<?php
session_start();
require 'database.php';

// --- SÉCURITÉ : VÉRIFICATION DE L'ACCÈS ADMIN ---
// On vérifie si l'utilisateur est connecté, si son ID est 0 ET si son nom est "admin"
if (!isset($_SESSION["user_id"]) || $_SESSION["user_id"] != 0 || strtolower($_SESSION["name"]) !== 'admin') {
    // Si l'une des conditions n'est pas remplie, on l'éjecte vers la page d'erreur
    header("Location: error.php");
    exit();
}

// --- TRAITEMENT DES ACTIONS DE MODÉRATION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Action : Approuver un avis
    if (isset($_POST['approve_review'])) {
        $review_id = intval($_POST['review_id']);
        $stmt = $pdo->prepare("UPDATE review SET is_approved = 1 WHERE review_id = ?");
        $stmt->execute([$review_id]);
        $message = "L'avis a été approuvé et publié sur l'accueil.";
    }

    // Action : Masquer un avis (le remettre en attente)
    if (isset($_POST['hide_review'])) {
        $review_id = intval($_POST['review_id']);
        $stmt = $pdo->prepare("UPDATE review SET is_approved = 0 WHERE review_id = ?");
        $stmt->execute([$review_id]);
        $message = "L'avis a été retiré de l'accueil et remis en attente.";
    }

    // Action : Supprimer définitivement un avis
    if (isset($_POST['delete_review'])) {
        $review_id = intval($_POST['review_id']);
        $stmt = $pdo->prepare("DELETE FROM review WHERE review_id = ?");
        $stmt->execute([$review_id]);
        $message = "L'avis a été supprimé définitivement.";
    }

    // Redirection pour éviter la resoumission du formulaire en cas de rafraîchissement (F5)
    header("Location: review.php");
    exit();
}

// --- RÉCUPÉRATION DES DONNÉES ---
// 1. Avis en attente (is_approved = 0)
$stmtPending = $pdo->query("SELECT r.*, u.name as user_name, u.email 
                            FROM review r 
                            JOIN user u ON r.user_id = u.user_id 
                            WHERE r.is_approved = 0 
                            ORDER BY r.created_at ASC");
$pendingReviews = $stmtPending->fetchAll(PDO::FETCH_ASSOC);

// 2. Avis approuvés (is_approved = 1)
$stmtApproved = $pdo->query("SELECT r.*, u.name as user_name, u.email 
                             FROM review r 
                             JOIN user u ON r.user_id = u.user_id 
                             WHERE r.is_approved = 1 
                             ORDER BY r.created_at DESC");
$approvedReviews = $stmtApproved->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Modération des avis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .review-card {
            transition: all 0.2s;
            border: 1px solid rgba(0, 0, 0, .08);
        }

        .review-card:hover {
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .1) !important;
        }

        .admin-badge {
            background-color: #dc3545;
            color: white;
            font-size: 0.75rem;
            padding: 4px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 1px;
        }
    </style>
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <div>
        <?php include 'navbar.php'; ?>
    </div>

    <section class="py-5 container px-3 flex-grow-1">
        <div class="row mb-4 align-items-center">
            <div class="col">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <h1 class="fw-bold mb-0">Panneau d'administration</h1>
                    <span class="admin-badge shadow-sm">Zone Restreinte</span>
                </div>
                <p class="text-muted">Gérez les avis laissés par les utilisateurs sur la plateforme Unify.</p>
            </div>
        </div>

        <ul class="nav nav-pills mb-4 gap-2" id="reviewTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill px-4 fw-medium" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab">
                    En attente
                    <span class="badge bg-danger ms-2 rounded-pill"><?= count($pendingReviews) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4 fw-medium text-dark bg-white border shadow-sm" id="approved-tab" data-bs-toggle="tab" data-bs-target="#approved" type="button" role="tab">
                    Avis publiés
                    <span class="badge bg-secondary ms-2 rounded-pill"><?= count($approvedReviews) ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="reviewTabsContent">

            <div class="tab-pane fade show active" id="pending" role="tabpanel" tabindex="0">
                <?php if (empty($pendingReviews)): ?>
                    <div class="text-center py-5 bg-white rounded-4 shadow-sm border-0">
                        <div class="mb-3 text-success" style="opacity: 0.5;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="currentColor" class="bi bi-check-circle" viewBox="0 0 16 16">
                                <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z" />
                                <path d="M10.97 4.97a.235.235 0 0 0-.02.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05z" />
                            </svg>
                        </div>
                        <h5 class="text-dark fw-bold">Tout est à jour !</h5>
                        <p class="text-muted small">Aucun nouvel avis en attente de modération.</p>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-lg-2 g-4">
                        <?php foreach ($pendingReviews as $rev): ?>
                            <div class="col">
                                <div class="card review-card h-100 rounded-4 bg-white border-0 shadow-sm">
                                    <div class="card-body p-4 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 40px; height: 40px;">
                                                    <?= strtoupper(substr($rev['user_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-bold"><?= htmlspecialchars($rev['user_name']) ?></h6>
                                                    <small class="text-muted d-block" style="font-size: 0.75rem;"><?= htmlspecialchars($rev['email']) ?></small>
                                                </div>
                                            </div>
                                            <small class="text-muted" style="font-size: 0.75rem;"><?= date('d/m/Y H:i', strtotime($rev['created_at'])) ?></small>
                                        </div>

                                        <div class="mb-2 text-warning">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?= $i <= $rev['rating'] ? '★' : '☆' ?>
                                            <?php endfor; ?>
                                        </div>

                                        <p class="text-dark mb-4 flex-grow-1">"<?= nl2br(htmlspecialchars($rev['comment'])) ?>"</p>

                                        <div class="d-flex gap-2 mt-auto border-top pt-3">
                                            <form method="POST" class="flex-grow-1">
                                                <input type="hidden" name="review_id" value="<?= $rev['review_id'] ?>">
                                                <button type="submit" name="approve_review" class="btn btn-success w-100 fw-medium">
                                                    Approuver
                                                </button>
                                            </form>
                                            <form method="POST" class="flex-grow-1" onsubmit="return confirm('Supprimer définitivement cet avis ?');">
                                                <input type="hidden" name="review_id" value="<?= $rev['review_id'] ?>">
                                                <button type="submit" name="delete_review" class="btn btn-outline-danger w-100 fw-medium">
                                                    Supprimer
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane fade" id="approved" role="tabpanel" tabindex="0">
                <?php if (empty($approvedReviews)): ?>
                    <div class="text-center py-5 bg-white rounded-4 shadow-sm border-0">
                        <p class="text-muted mb-0">Aucun avis n'a été publié pour le moment.</p>
                    </div>
                <?php else: ?>
                    <div class="row row-cols-1 row-cols-lg-2 g-4">
                        <?php foreach ($approvedReviews as $rev): ?>
                            <div class="col">
                                <div class="card review-card h-100 rounded-4 bg-white border-0 shadow-sm opacity-75">
                                    <div class="card-body p-4 d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div class="d-flex align-items-center">
                                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-3" style="width: 40px; height: 40px;">
                                                    <?= strtoupper(substr($rev['user_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-bold"><?= htmlspecialchars($rev['user_name']) ?></h6>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle mt-1 px-2 py-1" style="font-size: 0.65rem;">En ligne</span>
                                                </div>
                                            </div>
                                            <small class="text-muted" style="font-size: 0.75rem;"><?= date('d/m/Y H:i', strtotime($rev['created_at'])) ?></small>
                                        </div>

                                        <div class="mb-2 text-warning">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?= $i <= $rev['rating'] ? '★' : '☆' ?>
                                            <?php endfor; ?>
                                        </div>

                                        <p class="text-dark mb-4 flex-grow-1">"<?= nl2br(htmlspecialchars($rev['comment'])) ?>"</p>

                                        <div class="d-flex gap-2 mt-auto border-top pt-3">
                                            <form method="POST" class="flex-grow-1">
                                                <input type="hidden" name="review_id" value="<?= $rev['review_id'] ?>">
                                                <button type="submit" name="hide_review" class="btn btn-warning w-100 fw-medium">
                                                    Masquer (Remettre en attente)
                                                </button>
                                            </form>
                                            <form method="POST" class="flex-shrink-0" onsubmit="return confirm('Supprimer définitivement cet avis ?');">
                                                <input type="hidden" name="review_id" value="<?= $rev['review_id'] ?>">
                                                <button type="submit" name="delete_review" class="btn btn-outline-danger px-3">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-trash3-fill" viewBox="0 0 16 16">
                                                        <path d="M11 1.5v1h3.5a.5.5 0 0 1 0 1h-.538l-.853 10.66A2 2 0 0 1 11.115 16h-6.23a2 2 0 0 1-1.994-1.84L2.038 3.5H1.5a.5.5 0 0 1 0-1H5v-1A1.5 1.5 0 0 1 6.5 0h3A1.5 1.5 0 0 1 11 1.5Zm-5 0v1h4v-1a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 0-.5.5ZM4.5 5.029l.5 8.5a.5.5 0 1 0 .998-.06l-.5-8.5a.5.5 0 1 0-.998.06Zm6.53-.528a.5.5 0 0 0-.528.47l-.5 8.5a.5.5 0 0 0 .998.058l.5-8.5a.5.5 0 0 0-.47-.528ZM8 4.5a.5.5 0 0 0-.5.5v8.5a.5.5 0 0 0 1 0V5a.5.5 0 0 0-.5-.5Z" />
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </section>

    <div>
        <?php include 'footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
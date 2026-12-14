<!doctype html>
<html lang="fr" data-bs-theme="auto">

<?php
require 'database.php';
require 'stat.php';
session_start();

// --- 1. GESTION DE LA RÉTROGRADATION (DOWNGRADE) ---
$success_msg = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['downgrade_plan'])) {
    if (isset($_SESSION["user_id"])) {
        $new_plan = $_POST['downgrade_plan'];

        // Mise à jour directe dans la base de données
        $stmt = $pdo->prepare("UPDATE user SET plan = ? WHERE user_id = ?");
        $stmt->execute([$new_plan, $_SESSION["user_id"]]);

        $success_msg = "Votre abonnement a bien été rétrogradé vers le forfait " . ucfirst($new_plan) . ".";
    }
}

// --- 2. RÉCUPÉRER LE PLAN ACTUEL DE L'UTILISATEUR ---
$current_plan = 'starter';
if (isset($_SESSION["user_id"])) {
    $stmtPlan = $pdo->prepare("SELECT plan FROM user WHERE user_id = ?");
    $stmtPlan->execute([$_SESSION["user_id"]]);
    $fetched_plan = $stmtPlan->fetchColumn();
    if ($fetched_plan) {
        $current_plan = $fetched_plan;
    }
}
?>

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Unify | Tarifs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex flex-column min-vh-100">
    <div>
        <?php include 'navbar.php'; ?>
    </div>

    <svg xmlns="http://www.w3.org/2000/svg" style="display: none;">
        <symbol id="check" viewBox="0 0 16 16">
            <path fill="currentColor" d="M13.854 3.646a.5.5 0 0 1 0 .708l-7 7a.5.5 0 0 1-.708 0l-3.5-3.5a.5.5 0 1 1 .708-.708L6.5 10.293l6.646-6.647a.5.5 0 0 1 .708 0z" />
        </symbol>
        <symbol id="x" viewBox="0 0 16 16">
            <path fill="currentColor" d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
        </symbol>
    </svg>

    <div class="container py-5 flex-grow-1">
        <header class="col-lg-6 col-md-8 mx-auto text-center mb-5">
            <h1 class="fw-bold mb-3">Nos Offres</h1>
            <p class="fs-5 text-muted">
                Commencez petit et grandissez avec nous. Choisissez l'offre parfaitement adaptée à la taille de votre équipe.
            </p>

            <?php if ($success_msg): ?>
                <div class="alert alert-success mt-4 shadow-sm border-0 rounded-3">
                    <?= htmlspecialchars($success_msg) ?>
                </div>
            <?php endif; ?>
        </header>

        <main>
            <div class="row row-cols-1 row-cols-md-3 mb-5 text-center g-4">

                <div class="col mt-4 mt-md-0">
                    <div class="card rounded-4 shadow-sm border-0 h-100 bg-white">
                        <div class="card-header py-4 bg-transparent border-0">
                            <h4 class="my-0 fw-bold">Starter</h4>
                        </div>
                        <div class="card-body d-flex flex-column px-4 pb-4">
                            <h1 class="card-title fw-bold mb-4">0€<small class="text-muted fw-normal fs-5">/mois</small></h1>
                            <ul class="list-unstyled mt-3 mb-4 text-start flex-grow-1">
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Jusqu'à 3 projets</li>
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Jusqu'à 30 tâches</li>
                                <li class="d-flex mb-3 align-items-center text-muted"><svg width="20" height="20" class="me-3 flex-shrink-0">
                                        <use xlink:href="#x" />
                                    </svg> Pas de collaboration</li>
                                <li class="d-flex mb-3 align-items-center text-muted"><svg width="20" height="20" class="me-3 flex-shrink-0">
                                        <use xlink:href="#x" />
                                    </svg> Support standard</li>
                            </ul>
                            <div class="mt-auto pt-3">
                                <?php if (isset($_SESSION["user_id"])) { ?>
                                    <?php if ($current_plan == 'starter') { ?>
                                        <button type="button" class="w-100 btn btn-lg btn-secondary rounded" disabled>Votre offre actuelle</button>
                                    <?php } else { ?>
                                        <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir rétrograder vers le forfait Starter ? Vous perdrez vos avantages Premium.');">
                                            <button type="submit" name="downgrade_plan" value="starter" class="w-100 btn btn-lg btn-danger rounded">Rétrograder vers Starter</button>
                                        </form>
                                    <?php } ?>
                                <?php } else { ?>
                                    <a href="register.php" class="w-100 btn btn-lg btn-outline-dark rounded">S'inscrire gratuitement</a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col mt-4 mt-md-0">
                    <div class="card rounded-4 shadow border border-dark h-100 bg-white position-relative">

                        <div class="position-absolute top-0 start-50 translate-middle w-100" style="z-index: 2;">
                            <span class="badge bg-white text-dark border border-dark rounded px-3 py-2 shadow-sm text-uppercase fw-bold" style="letter-spacing: 1px; font-size: 0.7rem;">
                                Le plus populaire
                            </span>
                        </div>

                        <div class="card-header py-4 bg-dark text-white border-0 rounded-top-4 pt-4">
                            <h4 class="my-0 fw-bold">Pro</h4>
                        </div>
                        <div class="card-body d-flex flex-column px-4 pb-4">
                            <h1 class="card-title fw-bold mb-4">5€<small class="text-muted fw-normal fs-5">/mois</small></h1>
                            <ul class="list-unstyled mt-3 mb-4 text-start flex-grow-1">
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> <strong>5 projets</strong> actifs</li>
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> <strong>50 tâches</strong> par projet</li>
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Collaboration (10 utilisateurs)</li>
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Support email prioritaire</li>
                            </ul>
                            <div class="mt-auto pt-3">
                                <?php if (isset($_SESSION["user_id"])) { ?>
                                    <?php if ($current_plan == 'pro') { ?>
                                        <button type="button" class="w-100 btn btn-lg btn-secondary rounded" disabled>Votre offre actuelle</button>
                                    <?php } elseif ($current_plan == 'business') { ?>
                                        <form method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir rétrograder vers le forfait Pro ?');">
                                            <button type="submit" name="downgrade_plan" value="pro" class="w-100 btn btn-lg btn-danger rounded">Rétrograder vers Pro</button>
                                        </form>
                                    <?php } else { ?>
                                        <a href="checkout.php?plan=pro" class="w-100 btn btn-lg btn-dark rounded">Passer en Pro</a>
                                    <?php } ?>
                                <?php } else { ?>
                                    <a href="login.php" class="w-100 btn btn-lg btn-dark rounded">Se connecter pour acheter</a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col mt-4 mt-md-0">
                    <div class="card rounded-4 shadow-sm border-0 h-100 bg-white">
                        <div class="card-header py-4 bg-transparent border-0">
                            <h4 class="my-0 fw-bold">Business</h4>
                        </div>
                        <div class="card-body d-flex flex-column px-4 pb-4">
                            <h1 class="card-title fw-bold mb-4">15€<small class="text-muted fw-normal fs-5">/mois</small></h1>
                            <ul class="list-unstyled mt-3 mb-4 text-start flex-grow-1">
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Projet <strong> illimités</strong></li>
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Tâches <strong>illimitées</strong></li>
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Collaboration <strong>illimitée</strong></li>
                                <li class="d-flex mb-3 align-items-center"><svg width="20" height="20" class="me-3 text-dark flex-shrink-0">
                                        <use xlink:href="#check" />
                                    </svg> Support dédié 24/7</li>
                            </ul>
                            <div class="mt-auto pt-3">
                                <?php if (isset($_SESSION["user_id"])) { ?>
                                    <?php if ($current_plan == 'business') { ?>
                                        <button type="button" class="w-100 btn btn-lg btn-secondary rounded" disabled>Votre offre actuelle</button>
                                    <?php } else { ?>
                                        <a href="checkout.php?plan=business" class="w-100 btn btn-lg btn-dark rounded">Passer en Business</a>
                                    <?php } ?>
                                <?php } else { ?>
                                    <a href="login.php" class="w-100 btn btn-lg btn-dark rounded">Se connecter pour acheter</a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <h2 class="fw-bold text-center mb-4 mt-5">Comparatif détaillé</h2>

            <div class="bg-white p-4 rounded-4 shadow-sm border-0 mb-5">
                <div class="table-responsive">
                    <table class="table text-center table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 34%;" class="border-bottom-0"></th>
                                <th style="width: 22%;" class="border-bottom-0 pb-3">Starter</th>
                                <th style="width: 22%;" class="border-bottom-0 pb-3">Pro</th>
                                <th style="width: 22%;" class="border-bottom-0 pb-3">Business</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row" class="text-start fw-medium py-3">Accès public</th>
                                <td><svg width="24" height="24" class="text-dark">
                                        <use xlink:href="#check" />
                                    </svg></td>
                                <td><svg width="24" height="24" class="text-dark">
                                        <use xlink:href="#check" />
                                    </svg></td>
                                <td><svg width="24" height="24" class="text-dark">
                                        <use xlink:href="#check" />
                                    </svg></td>
                            </tr>
                            <tr>
                                <th scope="row" class="text-start fw-medium py-3">Nombre de Projets</th>
                                <td class="text-muted">3</td>
                                <td class="fw-bold">5</td>
                                <td class="fw-bold">Illimité</td>
                            </tr>
                            <tr>
                                <th scope="row" class="text-start fw-medium py-3">Tâches par projet</th>
                                <td class="text-muted">30</td>
                                <td class="fw-bold">50</td>
                                <td class="fw-bold">Illimité</td>
                            </tr>
                            <tr>
                                <th scope="row" class="text-start fw-medium py-3">Membres d'équipe</th>
                                <td class="text-muted">-</td>
                                <td class="fw-bold">10</td>
                                <td class="fw-bold">Illimité</td>
                            </tr>
                            <tr>
                                <th scope="row" class="text-start fw-medium py-3">Statistiques avancées</th>
                                <td class="text-muted">-</td>
                                <td><svg width="24" height="24" class="text-dark">
                                        <use xlink:href="#check" />
                                    </svg></td>
                                <td><svg width="24" height="24" class="text-dark">
                                        <use xlink:href="#check" />
                                    </svg></td>
                            </tr>
                            <tr>
                                <th scope="row" class="text-start fw-medium border-bottom-0 py-3">Support</th>
                                <td class="text-muted border-bottom-0">Communauté</td>
                                <td class="border-bottom-0">Email</td>
                                <td class="fw-bold border-bottom-0">Dédié</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <div>
        <?php include 'footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
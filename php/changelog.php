<!DOCTYPE html>
<html lang="fr">
<?php
session_start();
?>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Mises à jour</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex flex-column min-vh-100">
    <div>
        <?php include 'navbar.php'; ?>
    </div>

    <div class="container py-5 px-3 px-md-4 flex-grow-1">
        <div class="text-center mb-5">
            <h1 class="fw-bold mb-3">Journal des modifications</h1>
            <p class="text-muted">Découvrez toutes les nouveautés et améliorations apportées à Unify.</p>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="list-group shadow-sm rounded-4">
                    
                    <div class="list-group-item d-flex gap-3 py-4 bg-white border-0 border-bottom">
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

                    <div class="list-group-item d-flex gap-3 py-4 border-0 border-bottom bg-white">
                        <div class="d-flex flex-column flex-sm-row gap-2 w-100 justify-content-between">
                            <div>
                                <h5 class="mb-0 fw-bold text-dark">v1.4.0 - Responsive & Simulateur de Paiement</h5>
                                <p class="mb-0 opacity-75 mt-2">Adaptation mobile et refonte du système d'abonnement.</p>
                                <ul class="mt-3 mb-1 text-muted ps-3">
                                    <li class="mb-1"><strong>Responsive Design :</strong> Optimisation de l'affichage sur téléphones et tablettes.</li>
                                    <li class="mb-1"><strong>Paiement :</strong> Remplacement de l'API externe par un simulateur interne.</li>
                                    <li class="mb-1"><strong>Abonnements :</strong> Possibilité de rétrograder (downgrade) son forfait.</li>
                                    <li class="mb-1"><strong>Interface :</strong> Ajout d'une fonctionnalité pour fermer la barre de navigation sur mobile.</li>
                                    <li class="mb-1"><strong>Maintenance :</strong> Création d'une page de maintenance personnalisée.</li>
                                </ul>
                            </div>
                            <span class="badge bg-light text-secondary border rounded-pill align-self-start px-3 py-2 mt-2 mt-sm-0 text-nowrap">16 Mars 2026</span>
                        </div>
                    </div>

                    <div class="list-group-item d-flex gap-3 py-4 border-0 border-bottom bg-white">
                        <div class="d-flex flex-column flex-sm-row gap-2 w-100 justify-content-between">
                            <div>
                                <h5 class="mb-0 fw-bold text-dark">v1.3.0 - Ergonomie & Temps réel</h5>
                                <p class="mb-0 opacity-75 mt-2">Refonte visuelle et sauvegarde automatique.</p>
                                <ul class="mt-3 mb-1 text-muted ps-3">
                                    <li class="mb-1"><strong>Auto-save :</strong> Sauvegarde automatique des tâches sans recharger la page.</li>
                                    <li class="mb-1"><strong>Design :</strong> Nouveaux menus déroulants et suppression du CSS personnalisé.</li>
                                    <li class="mb-1"><strong>Interface :</strong> Affichage des membres sous forme d'avatars "Squircle".</li>
                                    <li class="mb-1"><strong>Notifications :</strong> Nouvelles alertes de sauvegarde flottantes.</li>
                                </ul>
                            </div>
                            <span class="badge bg-light text-secondary border rounded-pill align-self-start px-3 py-2 mt-2 mt-sm-0 text-nowrap">26 Fév. 2026</span>
                        </div>
                    </div>

                    <div class="list-group-item d-flex gap-3 py-4 border-0 border-bottom bg-white">
                        <div class="d-flex flex-column flex-sm-row gap-2 w-100 justify-content-between">
                            <div>
                                <h5 class="mb-0 fw-bold text-dark">v1.2.0 - Module de Collaboration</h5>
                                <p class="mb-0 opacity-75 mt-2">Mise en place du travail d'équipe.</p>
                                <ul class="mt-3 mb-1 text-muted ps-3">
                                    <li class="mb-1">Système d'invitation par email.</li>
                                    <li class="mb-1">Gestion des membres (Ajouter/Exclure/Quitter).</li>
                                    <li class="mb-1">Notification des invitations dans la barre de navigation.</li>
                                </ul>
                            </div>
                            <span class="badge bg-light text-secondary border rounded-pill align-self-start px-3 py-2 mt-2 mt-sm-0 text-nowrap">25 Fév. 2026</span>
                        </div>
                    </div>

                    <div class="list-group-item d-flex gap-3 py-4 border-0 border-bottom bg-white">
                        <div class="d-flex flex-column flex-sm-row gap-2 w-100 justify-content-between">
                            <div>
                                <h5 class="mb-0 fw-bold text-dark">v1.1.0 - Gestion avancée</h5>
                                <p class="mb-0 opacity-75 mt-2">Amélioration du détail des tâches.</p>
                                <ul class="mt-3 mb-1 text-muted ps-3">
                                    <li class="mb-1">Ajout des niveaux de priorité.</li>
                                    <li class="mb-1">Ajout des statuts d'avancement.</li>
                                    <li class="mb-1">Tri des colonnes.</li>
                                </ul>
                            </div>
                            <span class="badge bg-light text-secondary border rounded-pill align-self-start px-3 py-2 mt-2 mt-sm-0 text-nowrap">15 Jan. 2026</span>
                        </div>
                    </div>

                    <div class="list-group-item d-flex gap-3 py-4 border-0 bg-white">
                        <div class="d-flex flex-column flex-sm-row gap-2 w-100 justify-content-between">
                            <div>
                                <h5 class="mb-0 fw-bold text-dark">v1.0.0 - Lancement</h5>
                                <p class="mb-0 opacity-75 mt-2">Première version publique.</p>
                                <ul class="mt-3 mb-1 text-muted ps-3">
                                    <li class="mb-1">Inscription et Authentification.</li>
                                    <li class="mb-1">CRUD Projets et Tâches.</li>
                                </ul>
                            </div>
                            <span class="badge bg-light text-secondary border rounded-pill align-self-start px-3 py-2 mt-2 mt-sm-0 text-nowrap">05 Jan. 2026</span>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div>
        <?php include 'footer.php'; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
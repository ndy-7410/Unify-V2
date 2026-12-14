<?php
session_start();
require 'database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// -------------------------------------------------------------------------
// 1. GESTION DU MOIS ET DE L'ANNÉE ACTUELS
// -------------------------------------------------------------------------
$month = isset($_GET['m']) ? intval($_GET['m']) : intval(date('m'));
$year = isset($_GET['y']) ? intval($_GET['y']) : intval(date('Y'));

// Calcul pour les boutons "Précédent" et "Suivant"
$prevMonth = $month - 1;
$prevYear = $year;
if ($prevMonth == 0) {
    $prevMonth = 12;
    $prevYear--;
}

$nextMonth = $month + 1;
$nextYear = $year;
if ($nextMonth == 13) {
    $nextMonth = 1;
    $nextYear++;
}

// Noms des mois en français
$months_fr = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$monthNameFr = $months_fr[$month];

// -------------------------------------------------------------------------
// 2. RÉCUPÉRATION DES DONNÉES DU MOIS SÉLECTIONNÉ
// -------------------------------------------------------------------------
// Projets du mois
$sqlProjects = "SELECT DISTINCT p.project_id, p.name, p.deadline
                FROM project p
                LEFT JOIN project_user pu ON p.project_id = pu.project_id
                WHERE (p.user_id = :user_id OR pu.user_id = :user_id) 
                AND p.deadline IS NOT NULL 
                AND MONTH(p.deadline) = :m AND YEAR(p.deadline) = :y";

$stmtProjects = $pdo->prepare($sqlProjects);
$stmtProjects->execute(['user_id' => $user_id, 'm' => $month, 'y' => $year]);
$projects = $stmtProjects->fetchAll(PDO::FETCH_ASSOC);

// Tâches du mois
$sqlTasks = "SELECT DISTINCT t.task_id, t.name, t.deadline, t.project_id
             FROM task t
             JOIN project p ON t.project_id = p.project_id
             LEFT JOIN project_user pu ON p.project_id = pu.project_id
             WHERE (p.user_id = :user_id OR pu.user_id = :user_id) 
             AND t.deadline IS NOT NULL
             AND MONTH(t.deadline) = :m AND YEAR(t.deadline) = :y";

$stmtTasks = $pdo->prepare($sqlTasks);
$stmtTasks->execute(['user_id' => $user_id, 'm' => $month, 'y' => $year]);
$tasks = $stmtTasks->fetchAll(PDO::FETCH_ASSOC);

// -------------------------------------------------------------------------
// 3. ORGANISATION DES DONNÉES PAR JOUR
// -------------------------------------------------------------------------
$calendar_data = [];

// Grouper les projets par jour
foreach ($projects as $p) {
    $day = intval(date('j', strtotime($p['deadline'])));
    $calendar_data[$day]['projects'][] = $p;
}

// Grouper les tâches par jour
foreach ($tasks as $t) {
    $day = intval(date('j', strtotime($t['deadline'])));
    $calendar_data[$day]['tasks'][] = $t;
}

// -------------------------------------------------------------------------
// 4. CALCULS DU CALENDRIER
// -------------------------------------------------------------------------
$firstDayOfMonth = mktime(0, 0, 0, $month, 1, $year);
$numberDays = date('t', $firstDayOfMonth);
$dateComponents = getdate($firstDayOfMonth);
$dayOfWeek = $dateComponents['wday']; // 0 = Dimanche, 1 = Lundi, ...
if ($dayOfWeek == 0) $dayOfWeek = 7; // On passe Dimanche à 7 pour que Lundi soit 1
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Calendrier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        /* Uniquement pour assurer que les cases du tableau aient toutes la même hauteur minimale */
        .calendar-cell {
            min-height: 120px;
            height: 120px;
            width: 14.28%;
            vertical-align: top;
        }
        .event-badge {
            transition: transform 0.2s ease;
        }
        .event-badge:hover {
            transform: scale(1.02);
            filter: brightness(1.1);
        }
    </style>
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <?php include 'navbar.php'; ?>

    <section class="py-5 container px-3">
        <div class="row py-lg-3">
            <div class="col-lg-10 mx-auto text-center">
                <h1 class="fw-bold mb-3 text-dark">Calendrier</h1>
                <p class="text-muted mb-4 lead">Toutes vos échéances organisées dans une vue mensuelle épurée.</p>

                <div class="d-flex justify-content-center align-items-center gap-3 mb-2">
                    <span class="badge bg-dark rounded-3 px-3 py-2 shadow-sm d-flex align-items-center gap-2" style="font-size: 0.85rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-folder2-open" viewBox="0 0 16 16">
                          <path d="M1 3.5A1.5 1.5 0 0 1 2.5 2h2.764c.958 0 1.76.56 2.311 1.184C7.985 3.648 8.48 4 9 4h4.5A1.5 1.5 0 0 1 15 5.5v.64c.57.265.94.876.856 1.546l-.64 5.124A2.5 2.5 0 0 1 12.733 15H3.266a2.5 2.5 0 0 1-2.481-2.19l-.64-5.124A1.5 1.5 0 0 1 1 6.14V3.5zM2 6h12v-.5a.5.5 0 0 0-.5-.5H9c-.964 0-1.71-.629-2.174-1.154C6.374 3.334 5.82 3 5.264 3H2.5a.5.5 0 0 0-.5.5V6zm-.367 1a.5.5 0 0 0-.496.562l.64 5.124A1.5 1.5 0 0 0 3.266 14h9.468a1.5 1.5 0 0 0 1.489-1.314l.64-5.124A.5.5 0 0 0 14.367 7H1.633z"/>
                        </svg>
                        Projets
                    </span>
                    <span class="badge bg-primary rounded-3 px-3 py-2 shadow-sm d-flex align-items-center gap-2" style="font-size: 0.85rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-check2-circle" viewBox="0 0 16 16">
                          <path d="M2.5 8a5.5 5.5 0 0 1 8.25-4.764.5.5 0 0 0 .5-.866A6.5 6.5 0 1 0 14.5 8a.5.5 0 0 0-1 0 5.5 5.5 0 1 1-11 0z"/>
                          <path d="M15.354 3.354a.5.5 0 0 0-.708-.708L8 9.293 5.354 6.646a.5.5 0 1 0-.708.708l3 3a.5.5 0 0 0 .708 0l7-7z"/>
                        </svg>
                        Tâches
                    </span>
                </div>
            </div>
        </div>
    </section>

    <div class="container pb-5 flex-grow-1 px-3 px-xl-5">
        
        <div class="d-flex justify-content-between align-items-center mb-4 bg-white p-3 rounded-4 shadow-sm border">
            <a href="?m=<?= $prevMonth ?>&y=<?= $prevYear ?>" class="btn btn-light border text-secondary rounded-3 d-flex align-items-center gap-2 fw-medium">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-left" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M11.354 1.646a.5.5 0 0 1 0 .708L5.707 8l5.647 5.646a.5.5 0 0 1-.708.708l-6-6a.5.5 0 0 1 0-.708l6-6a.5.5 0 0 1 .708 0z"/>
                </svg>
                Précédent
            </a>
            
            <h3 class="fw-bold mb-0 text-dark text-capitalize">
                <?= $monthNameFr ?> <?= $year ?>
            </h3>
            
            <a href="?m=<?= $nextMonth ?>&y=<?= $nextYear ?>" class="btn btn-light border text-secondary rounded-3 d-flex align-items-center gap-2 fw-medium">
                Suivant
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-chevron-right" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M4.646 1.646a.5.5 0 0 1 .708 0l6 6a.5.5 0 0 1 0 .708l-6 6a.5.5 0 0 1-.708-.708L10.293 8 4.646 2.354a.5.5 0 0 1 0-.708z"/>
                </svg>
            </a>
        </div>

        <div class="rounded-4 shadow-sm border overflow-hidden bg-white">
            <div class="table-responsive mb-0">
                <table class="table table-bordered mb-0" style="table-layout: fixed; min-width: 800px;">
                    <thead class="table-light text-center small text-muted text-uppercase fw-bold">
                        <tr>
                            <th class="py-3">Lundi</th>
                            <th class="py-3">Mardi</th>
                            <th class="py-3">Mercredi</th>
                            <th class="py-3">Jeudi</th>
                            <th class="py-3">Vendredi</th>
                            <th class="py-3">Samedi</th>
                            <th class="py-3">Dimanche</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        <tr>
                        <?php
                        // Cellules vides avant le premier jour du mois
                        for ($i = 1; $i < $dayOfWeek; $i++) {
                            echo '<td class="bg-light border-light bg-opacity-50 calendar-cell"></td>';
                        }

                        // Boucle sur tous les jours du mois
                        $currentDay = 1;
                        while ($currentDay <= $numberDays) {
                            
                            // Si c'est Lundi (8), on crée une nouvelle ligne
                            if ($dayOfWeek == 8) {
                                echo '</tr><tr>';
                                $dayOfWeek = 1;
                            }

                            // Colorer la case si c'est aujourd'hui
                            $isToday = ($currentDay == date('j') && $month == date('m') && $year == date('Y'));
                            $tdClass = $isToday ? 'bg-primary-subtle bg-opacity-25 border-primary-subtle' : '';
                            $dateNumClass = $isToday ? 'bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm' : 'text-muted';
                            $dateNumStyle = $isToday ? 'width: 24px; height: 24px;' : '';

                            echo '<td class="p-2 border-light calendar-cell ' . $tdClass . '">';
                            echo '<div class="fw-bold text-end small mb-2"><span class="' . $dateNumClass . '" style="' . $dateNumStyle . '">' . $currentDay . '</span></div>';

                            // Conteneur des événements avec overflow
                            echo '<div class="d-flex flex-column gap-1" style="max-height: 80px; overflow-y: auto; overflow-x: hidden;">';

                            // Affichage des Projets
                            if (isset($calendar_data[$currentDay]['projects'])) {
                                foreach ($calendar_data[$currentDay]['projects'] as $proj) {
                                    echo '<a href="project.php" class="badge bg-dark text-white text-start text-truncate p-2 rounded-3 text-decoration-none shadow-sm fw-medium event-badge" title="Projet: ' . htmlspecialchars($proj['name']) . '">';
                                    echo '📁 ' . htmlspecialchars($proj['name']);
                                    echo '</a>';
                                }
                            }

                            // Affichage des Tâches
                            if (isset($calendar_data[$currentDay]['tasks'])) {
                                foreach ($calendar_data[$currentDay]['tasks'] as $task) {
                                    echo '<a href="task.php?project_id=' . $task['project_id'] . '" class="badge bg-primary text-white text-start text-truncate p-2 rounded-3 text-decoration-none shadow-sm fw-medium event-badge" title="Tâche: ' . htmlspecialchars($task['name']) . '">';
                                    echo '✓ ' . htmlspecialchars($task['name']);
                                    echo '</a>';
                                }
                            }

                            echo '</div>'; // Fin conteneur événements
                            echo '</td>';

                            $currentDay++;
                            $dayOfWeek++;
                        }

                        // Cellules vides après le dernier jour du mois pour finir la grille proprement
                        if ($dayOfWeek != 1) {
                            $remainingDays = 8 - $dayOfWeek;
                            for ($i = 0; $i < $remainingDays; $i++) {
                                echo '<td class="bg-light border-light bg-opacity-50 calendar-cell"></td>';
                            }
                        }
                        ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <?php include 'footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
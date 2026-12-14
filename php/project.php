<?php
session_start();
require 'database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// --- CRÉATION DU DOSSIER D'UPLOAD SI INEXISTANT ---
if (!is_dir('uploads/projects')) {
    mkdir('uploads/projects', 0777, true);
}

// --- GESTION DES LIVRABLES (UPLOAD) AVEC LIMITE DE 10 MB ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_project_deliverable'])) {
    $proj_id = intval($_POST['project_id']);

    if (isset($_FILES['deliverable_file']) && $_FILES['deliverable_file']['error'] === UPLOAD_ERR_OK) {

        // Vérification de la taille : 10 MB = 10 * 1024 * 1024 octets = 10485760
        if ($_FILES['deliverable_file']['size'] <= 10485760) {
            $fileTmpPath = $_FILES['deliverable_file']['tmp_name'];
            $fileName = $_FILES['deliverable_file']['name'];

            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $dest_path = 'uploads/projects/' . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $stmt = $pdo->prepare("INSERT INTO project_deliverable (project_id, user_id, file_name, file_path, uploaded_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([$proj_id, $user_id, $fileName, $dest_path]);
            }
            header("Location: project.php");
            exit();
        } else {
            $error = "Le fichier joint dépasse la taille maximale autorisée de 10 MB.";
        }
    } else {
        header("Location: project.php");
        exit();
    }
}

// --- GESTION DES LIVRABLES (RENOMMAGE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rename_project_deliverable'])) {
    $del_id = intval($_POST['deliverable_id']);
    $new_name = trim($_POST['new_file_name']);

    if (!empty($new_name)) {
        $stmt = $pdo->prepare("SELECT file_name FROM project_deliverable WHERE deliverable_id = ?");
        $stmt->execute([$del_id]);
        $del = $stmt->fetch();

        if ($del) {
            $old_name = $del['file_name'];
            $ext = pathinfo($old_name, PATHINFO_EXTENSION);
            $new_ext = pathinfo($new_name, PATHINFO_EXTENSION);

            if (strtolower($new_ext) !== strtolower($ext) && !empty($ext)) {
                $new_name .= '.' . $ext;
            }

            $stmtUpdate = $pdo->prepare("UPDATE project_deliverable SET file_name = ? WHERE deliverable_id = ?");
            $stmtUpdate->execute([$new_name, $del_id]);
        }
    }
    header("Location: project.php");
    exit();
}

// --- GESTION DES LIVRABLES (SUPPRESSION) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project_deliverable'])) {
    $del_id = intval($_POST['deliverable_id']);

    $stmt = $pdo->prepare("SELECT file_path FROM project_deliverable WHERE deliverable_id = ?");
    $stmt->execute([$del_id]);
    $del = $stmt->fetch();

    if ($del) {
        if (file_exists($del['file_path'])) {
            unlink($del['file_path']);
        }
        $stmtDel = $pdo->prepare("DELETE FROM project_deliverable WHERE deliverable_id = ?");
        $stmtDel->execute([$del_id]);
    }
    header("Location: project.php");
    exit();
}

// --- GESTION DES FAVORIS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_favorite'])) {
    $fav_project_id = $_POST['project_id'] ?? '';
    $is_fav = $_POST['is_fav'] ?? '0';

    if ($fav_project_id !== '') {
        if ($is_fav == '1') {
            $stmt = $pdo->prepare("DELETE FROM project_favorite WHERE user_id = ? AND project_id = ?");
            $stmt->execute([$user_id, $fav_project_id]);
        } else {
            $stmt = $pdo->prepare("INSERT IGNORE INTO project_favorite (user_id, project_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $fav_project_id]);
        }
        header("Location: project.php");
        exit();
    }
}

// --- CRÉATION D'UN PROJET ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_project'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

    if ($name !== '') {
        $stmtPlan = $pdo->prepare("SELECT plan FROM user WHERE user_id = ?");
        $stmtPlan->execute([$user_id]);
        $userPlan = $stmtPlan->fetchColumn() ?: 'starter';

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM project WHERE user_id = ?");
        $stmtCount->execute([$user_id]);
        $projectCount = $stmtCount->fetchColumn();

        $maxProjects = 3;
        if ($userPlan === 'pro') $maxProjects = 5;
        if ($userPlan === 'business') $maxProjects = 999999;

        if ($projectCount >= $maxProjects) {
            $error = "Limite atteinte. Votre forfait " . ucfirst($userPlan) . " vous limite à $maxProjects projets. Veuillez améliorer votre abonnement dans l'onglet Prix.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO project (user_id, name, description, deadline, created_at, updated_at)
                                   VALUES (?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$user_id, $name, $description, $deadline]);
            header("Location: project.php");
            exit();
        }
    } else {
        $error = "Le nom du projet est obligatoire.";
    }
}

// --- MODIFICATION D'UN PROJET ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project'])) {
    $project_id = $_POST['project_id'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

    if ($name !== '' && $project_id !== '') {
        $stmt = $pdo->prepare("UPDATE project
                               SET name = ?, description = ?, deadline = ?, updated_at = NOW()
                               WHERE project_id = ? AND user_id = ?");
        $stmt->execute([$name, $description, $deadline, $project_id, $user_id]);
        header("Location: project.php");
        exit();
    } else {
        $update_error = "Le nom du projet est obligatoire.";
    }
}

// --- SUPPRESSION D'UN PROJET ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_project'])) {
    $project_id = $_POST['project_id'] ?? '';
    if ($project_id !== '') {
        $stmtFav = $pdo->prepare("DELETE FROM project_favorite WHERE project_id = ?");
        $stmtFav->execute([$project_id]);

        $stmtDeliv = $pdo->prepare("SELECT file_path FROM project_deliverable WHERE project_id = ?");
        $stmtDeliv->execute([$project_id]);
        while ($f = $stmtDeliv->fetch()) {
            if (file_exists($f['file_path'])) unlink($f['file_path']);
        }

        $stmt = $pdo->prepare("DELETE FROM project WHERE project_id = ? AND user_id = ?");
        $stmt->execute([$project_id, $user_id]);
        header("Location: project.php");
        exit();
    }
}

// --- RÉCUPÉRATION DES PROJETS ---
$sql = "SELECT DISTINCT p.project_id, p.name, p.description, p.deadline, p.created_at, p.updated_at, p.user_id as owner_id, u.name as owner_name,
        (CASE WHEN pf.project_id IS NOT NULL THEN 1 ELSE 0 END) as is_favorite
        FROM project p
        LEFT JOIN project_user pu ON p.project_id = pu.project_id
        JOIN user u ON p.user_id = u.user_id 
        LEFT JOIN project_favorite pf ON p.project_id = pf.project_id AND pf.user_id = :user_id
        WHERE p.user_id = :user_id OR pu.user_id = :user_id
        ORDER BY is_favorite DESC, p.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $user_id]);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- RÉCUPÉRATION DES LIVRABLES ---
$sqlDeliverables = "SELECT d.*, u.name as uploader_name 
                    FROM project_deliverable d 
                    JOIN user u ON d.user_id = u.user_id";
$stmtDeliv = $pdo->query($sqlDeliverables);
$allDeliverables = $stmtDeliv->fetchAll(PDO::FETCH_ASSOC);

$deliverablesByProject = [];
foreach ($allDeliverables as $d) {
    $deliverablesByProject[$d['project_id']][] = $d;
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Mes Projets</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <?php include 'navbar.php'; ?>

    <section class="py-5 text-center container px-3">
        <div class="row py-lg-3">
            <div class="col-lg-6 col-md-8 mx-auto">
                <h1 class="fw-bold mb-3 text-dark">Mes Projets</h1>
                <p class="text-muted mb-4">Gérez vos espaces de travail et collaborez avec votre équipe.</p>

                <div class="d-flex flex-column flex-sm-row justify-content-center align-items-center gap-2">
                    <input type="text" id="searchInput" class="form-control rounded shadow-sm py-2" placeholder="Rechercher un projet..." style="max-width: 300px;">
                    <a href="calendar.php" class="btn btn-secondary">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-calendar" viewBox="0 0 16 16">
                            <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>
                        </svg>
                        Calendrier
                    </a>
                    <button class="btn btn-dark" id="showFormBtn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-plus-lg" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M8 2a.5.5 0 0 1 .5.5v5h5a.5.5 0 0 1 0 1h-5v5a.5.5 0 0 1-1 0v-5h-5a.5.5 0 0 1 0-1h5v-5A.5.5 0 0 1 8 2" />
                        </svg>
                        Nouveau projet
                    </button>
                </div>
            </div>
        </div>
    </section>

    <div class="pb-5 flex-grow-1 px-3 px-md-0">
        <div class="container">

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger text-center mx-auto mb-5 rounded-3 shadow-sm" style="max-width: 600px;">
                    <strong>Action bloquée :</strong> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($projects)): ?>
                <div class="text-center text-muted py-5 bg-white rounded-4 shadow-sm border border-light mx-auto" style="max-width: 600px;">
                    <div class="mb-4 opacity-25">
                        <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" class="bi bi-folder-plus" viewBox="0 0 16 16">
                            <path d="m.5 3 .04.87a2 2 0 0 0-.342 1.311l.637 7A2 2 0 0 0 2.826 14H9v-1H2.826a1 1 0 0 1-.995-.91l-.637-7A1 1 0 0 1 2.19 4h11.62a1 1 0 0 1 .996 1.09L14.54 8h1.005l.256-2.819A2 2 0 0 0 13.81 3H9.828a2 2 0 0 1-1.414-.586l-.828-.828A2 2 0 0 0 6.172 1H2.5a2 2 0 0 0-2 2m5.672-1a1 1 0 0 1 .707.293L7.586 3H2.19c-.24 0-.47.042-.683.12L1.5 2.98a1 1 0 0 1 1-1z" />
                            <path d="M13.5 9a.5.5 0 0 1 .5.5V11h1.5a.5.5 0 0 1 0 1H14v1.5a.5.5 0 0 1-1 0V12h-1.5a.5.5 0 0 1 0-1H13V9.5a.5.5 0 0 1 .5-.5" />
                        </svg>
                    </div>
                    <h4 class="fw-bold text-dark">Aucun projet pour le moment</h4>
                    <p class="text-secondary small mb-0">Commencez par créer votre premier espace de travail en cliquant sur "Nouveau projet".</p>
                </div>
            <?php else: ?>

                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="projectList">
                    <?php foreach ($projects as $p):
                        $is_owner = ($p['owner_id'] == $user_id);
                        $proj_deliverables = $deliverablesByProject[$p['project_id']] ?? [];
                        $proj_deliverables_json = htmlspecialchars(json_encode($proj_deliverables), ENT_QUOTES, 'UTF-8');
                    ?>
                        <div class="col project-card-wrapper">
                            <div class="card h-100 shadow-sm rounded-4 border <?= $p['is_favorite'] ? 'border-warning border-2' : 'border-light bg-white' ?>">
                                <div class="card-body d-flex flex-column p-4">

                                    <div class="d-flex justify-content-between align-items-start mb-3 gap-2">
                                        <h5 class="card-title fw-bold text-truncate flex-grow-1 project-title text-dark" title="<?= htmlspecialchars($p['name']) ?>">
                                            <?= htmlspecialchars($p['name']) ?>
                                        </h5>

                                        <div class="d-flex align-items-center gap-2">
                                            <form method="POST" class="m-0">
                                                <input type="hidden" name="project_id" value="<?= $p['project_id'] ?>">
                                                <input type="hidden" name="is_fav" value="<?= $p['is_favorite'] ?>">
                                                <button type="submit" name="toggle_favorite" class="btn btn-link p-0 text-decoration-none shadow-none" title="<?= $p['is_favorite'] ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
                                                    <?php if ($p['is_favorite']): ?>
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="#ffc107" class="bi bi-star-fill mb-1" viewBox="0 0 16 16">
                                                            <path d="M3.612 15.443c-.386.198-.824-.149-.746-.592l.83-4.73L.173 6.765c-.329-.314-.158-.888.283-.95l4.898-.696L7.538.792c.197-.39.73-.39.927 0l2.184 4.327 4.898.696c.441.062.612.636.282.95l-3.522 3.356.83 4.73c.078.443-.36.79-.746.592L8 13.187l-4.389 2.256z" />
                                                        </svg>
                                                    <?php else: ?>
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" class="bi bi-star text-muted opacity-50 mb-1" viewBox="0 0 16 16">
                                                            <path d="M2.866 14.85c-.078.444.36.791.746.593l4.39-2.256 4.389 2.256c.386.198.824-.149.746-.592l-.83-4.73 3.522-3.356c.33-.314.16-.888-.282-.95l-4.898-.696L8.465.792a.513.513 0 0 0-.927 0L5.354 5.12l-4.898.696c-.441.062-.612.636-.283.95l3.523 3.356-.83 4.73zm4.905-2.767-3.686 1.894.694-3.957a.56.56 0 0 0-.163-.505L1.71 6.745l4.052-.576a.53.53 0 0 0 .393-.288L8 2.223l1.847 3.658a.53.53 0 0 0 .393.288l4.052.575-2.906 2.77a.56.56 0 0 0-.163.506l.694 3.957-3.686-1.894a.5.5 0 0 0-.461 0z" />
                                                        </svg>
                                                    <?php endif; ?>
                                                </button>
                                            </form>

                                            <?php if ($is_owner): ?>
                                                <span class="badge bg-dark text-white rounded px-2 flex-shrink-0 fw-medium">Propriétaire</span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-dark border rounded px-2 flex-shrink-0 fw-medium">Partagé</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <p class="card-text text-muted small flex-grow-1 mb-3 project-desc">
                                        <?= !empty($p['description']) ? htmlspecialchars($p['description']) : '<em>Aucune description renseignée.</em>' ?>
                                    </p>

                                    <?php if (!empty($p['deadline'])): ?>
                                        <div class="mb-4">
                                            <span class="badge bg-danger-subtle text-danger rounded px-2 py-1 small fw-medium">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" class="bi bi-clock me-1 mb-1" viewBox="0 0 16 16">
                                                    <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z" />
                                                    <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z" />
                                                </svg>
                                                Échéance : <?= date("d/m/Y", strtotime($p['deadline'])) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="mt-auto pt-3 border-top">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <small class="text-secondary d-flex align-items-center text-truncate pe-2">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-person-square me-1 flex-shrink-0" viewBox="0 0 16 16">
                                                    <path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0z" />
                                                    <path d="M2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2H2zm12 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1v-1c0-1-1-4-6-4s-6 3-6 4v1a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h12z" />
                                                </svg>
                                                <span class="text-truncate fw-medium"><?= htmlspecialchars($p['owner_name']) ?></span>
                                            </small>
                                            <small class="text-muted flex-shrink-0" style="font-size: 0.75rem;">
                                                <?= date("d/m/Y", strtotime($p['created_at'])) ?>
                                            </small>
                                        </div>

                                        <div class="d-flex gap-2">
                                            <a href="task.php?project_id=<?= $p['project_id'] ?>" class="btn btn-dark btn-sm flex-grow-1 py-2 rounded fw-medium">
                                                Accéder
                                            </a>

                                            <button class="btn btn-secondary btn-sm deliverableBtn position-relative rounded px-3 d-flex align-items-center justify-content-center"
                                                data-id="<?= $p['project_id'] ?>"
                                                data-name="<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>"
                                                data-deliverables="<?= $proj_deliverables_json ?>"
                                                title="Livrables">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-paperclip" viewBox="0 0 16 16">
                                                    <path d="M4.5 3a2.5 2.5 0 0 1 5 0v9a1.5 1.5 0 0 1-3 0V5a.5.5 0 0 1 1 0v7a.5.5 0 0 0 1 0V3a1.5 1.5 0 1 0-3 0v9a2.5 2.5 0 0 0 5 0V5a.5.5 0 0 1 1 0v7a3.5 3.5 0 1 1-7 0V3z" />
                                                </svg>
                                                <?php if (count($proj_deliverables) > 0): ?>
                                                    <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded">
                                                        <span class="visually-hidden">Fichiers</span>
                                                    </span>
                                                <?php endif; ?>
                                            </button>

                                            <?php if ($is_owner): ?>
                                                <button class="btn btn-secondary btn-sm editBtn rounded px-3 d-flex align-items-center justify-content-center"
                                                    data-id="<?= $p['project_id'] ?>"
                                                    data-name="<?= htmlspecialchars($p['name'], ENT_QUOTES) ?>"
                                                    data-description="<?= htmlspecialchars($p['description'], ENT_QUOTES) ?>"
                                                    data-deadline="<?= htmlspecialchars($p['deadline'] ?? '', ENT_QUOTES) ?>"
                                                    title="Paramètres">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-gear-fill" viewBox="0 0 16 16">
                                                        <path d="M9.405 1.05c-.413-1.4-2.397-1.4-2.81 0l-.1.34a1.464 1.464 0 0 1-2.105.872l-.31-.17c-1.283-.698-2.686.705-1.987 1.987l.169.311c.446.82.023 1.841-.872 2.105l-.34.1c-1.4.413-1.4 2.397 0 2.81l.34.1a1.464 1.464 0 0 1 .872 2.105l-.17.31c-.698 1.283.705 2.686 1.987 1.987l.311-.169a1.464 1.464 0 0 1 2.105.872l.1.34c.413 1.4 2.397 1.4 2.81 0l.1-.34a1.464 1.464 0 0 1 2.105-.872l.31.17c1.283.698 2.686-.705 1.987-1.987l-.169-.311a1.464 1.464 0 0 1-.872-2.105l.34-.1c1.4-.413 1.4-2.397 0-2.81l-.34-.1a1.464 1.464 0 0 1-.872-2.105l.17-.31c.698-1.283-.705-2.686-1.987-1.987l-.311.169a1.464 1.464 0 0 1-2.105-.872zM8 10.93a2.929 2.929 0 1 1 0-5.86 2.929 2.929 0 0 1 0 5.86" />
                                                    </svg>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="emptySearchMsg" class="text-center py-5 d-none bg-white rounded-4 shadow-sm border border-light mx-auto mt-4" style="max-width: 600px;">
                    <h5 class="text-dark fw-bold mb-1">Aucun résultat</h5>
                    <p class="text-muted small mb-0">Essayez de chercher avec d'autres mots-clés.</p>
                </div>

            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="createProjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-folder-plus text-primary" viewBox="0 0 16 16">
                            <path d="m.5 3 .04.87a2 2 0 0 0-.342 1.311l.637 7A2 2 0 0 0 2.826 14H9v-1H2.826a1 1 0 0 1-.995-.91l-.637-7A1 1 0 0 1 2.19 4h11.62a1 1 0 0 1 .996 1.09L14.54 8h1.005l.256-2.819A2 2 0 0 0 13.81 3H9.828a2 2 0 0 1-1.414-.586l-.828-.828A2 2 0 0 0 6.172 1H2.5a2 2 0 0 0-2 2m5.672-1a1 1 0 0 1 .707.293L7.586 3H2.19c-.24 0-.47.042-.683.12L1.5 2.98a1 1 0 0 1 1-1z" />
                            <path d="M13.5 9a.5.5 0 0 1 .5.5V11h1.5a.5.5 0 0 1 0 1H14v1.5a.5.5 0 0 1-1 0V12h-1.5a.5.5 0 0 1 0-1H13V9.5a.5.5 0 0 1 .5-.5z" />
                        </svg>
                        Nouveau projet
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <form method="POST">
                    <div class="modal-body px-4 pt-4 pb-2">
                        <label class="form-label fw-semibold small text-muted text-uppercase">Nom du projet</label>
                        <input type="text" name="name" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" placeholder="Ex: Refonte Site Web" required>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Description <span class="fw-normal text-lowercase opacity-75">(Optionnel)</span></label>
                        <textarea name="description" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" rows="3" placeholder="Court résumé de l'objectif..."></textarea>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Échéance <span class="fw-normal text-lowercase opacity-75">(Optionnel)</span></label>
                        <input type="date" name="deadline" class="form-control bg-light border-0 px-3 py-2 rounded-3">
                    </div>

                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2 border-0">
                        <div class="d-flex w-100 gap-2 flex-nowrap">
                            <button type="button" class="btn btn-light text-secondary w-50 rounded-3 fw-medium m-0" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="create_project" class="btn btn-dark w-50 rounded-3 fw-medium m-0">Créer le projet</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editProjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-gear-fill text-secondary" viewBox="0 0 16 16">
                            <path d="M9.405 1.05c-.413-1.4-2.397-1.4-2.81 0l-.1.34a1.464 1.464 0 0 1-2.105.872l-.31-.17c-1.283-.698-2.686.705-1.987 1.987l.169.311c.446.82.023 1.841-.872 2.105l-.34.1c-1.4.413-1.4 2.397 0 2.81l.34.1a1.464 1.464 0 0 1 .872 2.105l-.17.31c-.698 1.283.705 2.686 1.987 1.987l.311-.169a1.464 1.464 0 0 1 2.105.872l.1.34c.413 1.4 2.397 1.4 2.81 0l.1-.34a1.464 1.464 0 0 1 2.105-.872l.31.17c1.283.698 2.686-.705 1.987-1.987l-.169-.311a1.464 1.464 0 0 1-.872-2.105l.34-.1c1.4-.413 1.4-2.397 0-2.81l-.34-.1a1.464 1.464 0 0 1-.872-2.105l.17-.31c.698-1.283-.705-2.686-1.987-1.987l-.311.169a1.464 1.464 0 0 1-2.105-.872zM8 10.93a2.929 2.929 0 1 1 0-5.86 2.929 2.929 0 0 1 0 5.86" />
                        </svg>
                        Paramètres du projet
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <form method="POST">
                    <div class="modal-body px-4 pt-4 pb-2">
                        <input type="hidden" name="project_id" id="edit_project_id">

                        <label class="form-label fw-semibold small text-muted text-uppercase">Nom du projet</label>
                        <input type="text" name="name" id="edit_name" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" required>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Description</label>
                        <textarea name="description" id="edit_description" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" rows="3"></textarea>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Échéance <span class="fw-normal text-lowercase opacity-75">(Optionnel)</span></label>
                        <input type="date" name="deadline" id="edit_deadline" class="form-control bg-light border-0 px-3 py-2 rounded-3">

                        <?php if (!empty($update_error)): ?>
                            <div class="alert alert-danger mt-3 py-2 small rounded-3"><?= htmlspecialchars($update_error) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2 border-0">
                        <div class="d-flex w-100 gap-2 flex-nowrap">
                            <button type="submit" name="delete_project" class="btn btn-danger bg-danger-subtle text-danger border-0 w-50 rounded-3 fw-medium m-0"
                                onclick="return confirm('Attention : Cette action est irréversible. Tout le contenu du projet sera supprimé. Continuer ?')">
                                Supprimer
                            </button>
                            <button type="submit" name="update_project" class="btn btn-dark w-50 rounded-3 fw-medium m-0">Enregistrer</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deliverablesProjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-paperclip text-success" viewBox="0 0 16 16">
                            <path d="M4.5 3a2.5 2.5 0 0 1 5 0v9a1.5 1.5 0 0 1-3 0V5a.5.5 0 0 1 1 0v7a.5.5 0 0 0 1 0V3a1.5 1.5 0 1 0-3 0v9a2.5 2.5 0 0 0 5 0V5a.5.5 0 0 1 1 0v7a3.5 3.5 0 1 1-7 0V3z" />
                        </svg>
                        Livrables - <span id="deliverablesProjectName" class="text-dark ms-1"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-4">
                    <h6 class="fw-bold mb-3 small text-muted text-uppercase">Documents actuels</h6>

                    <ul id="deliverablesList" class="list-unstyled mb-4">
                    </ul>

                    <h6 class="fw-bold mb-3 small text-muted text-uppercase border-top pt-4">Joindre un nouveau document</h6>
                    <form method="POST" enctype="multipart/form-data" class="bg-light p-4 rounded-4 border-0">
                        <input type="hidden" name="project_id" id="deliverable_project_id">
                        <div class="mb-3">
                            <input type="file" name="deliverable_file" class="form-control bg-white border-0 px-3 py-2 rounded-3 shadow-sm" required>
                            <small class="text-muted mt-2 d-block px-1">Taille max autorisée : 10 MB (PDF, PNG, JPG, DOCX...)</small>
                        </div>
                        <button type="submit" name="upload_project_deliverable" class="btn btn-dark w-100 rounded-3 py-2 fw-medium shadow-sm">Importer le document</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" id="renameForm" style="display:none;">
        <input type="hidden" name="deliverable_id" id="rename_deliverable_id">
        <input type="hidden" name="new_file_name" id="rename_new_file_name">
        <input type="hidden" name="rename_project_deliverable" value="1">
    </form>

    <div>
        <?php include 'footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Modal de création
        document.getElementById('showFormBtn').addEventListener('click', function() {
            new bootstrap.Modal(document.getElementById('createProjectModal')).show();
        });

        // Modales d'édition
        document.querySelectorAll('.editBtn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('edit_project_id').value = btn.dataset.id;
                document.getElementById('edit_name').value = btn.dataset.name;
                document.getElementById('edit_description').value = btn.dataset.description;
                document.getElementById('edit_deadline').value = btn.dataset.deadline;
                new bootstrap.Modal(document.getElementById('editProjectModal')).show();
            });
        });

        // Fonction pour renommer via JS -> PHP
        function renameDeliverable(id, oldName) {
            let newName = prompt("Nouveau nom du fichier :", oldName);
            if (newName && newName.trim() !== "" && newName !== oldName) {
                document.getElementById('rename_deliverable_id').value = id;
                document.getElementById('rename_new_file_name').value = newName.trim();
                document.getElementById('renameForm').submit();
            }
        }

        // Modales Livrables avec nouveau Design UX (Cartes flottantes)
        document.querySelectorAll('.deliverableBtn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('deliverable_project_id').value = btn.dataset.id;
                document.getElementById('deliverablesProjectName').textContent = btn.dataset.name;

                const list = document.getElementById('deliverablesList');
                list.innerHTML = '';
                const deliverables = JSON.parse(btn.dataset.deliverables);

                if (deliverables.length === 0) {
                    list.innerHTML = '<li class="p-4 text-muted text-center bg-light rounded-4 border-0 small">Aucun document pour ce projet.</li>';
                } else {
                    deliverables.forEach(d => {
                        const safeFileName = d.file_name.replace(/'/g, "\\'");
                        list.innerHTML += `
                            <li class="d-flex justify-content-between align-items-center p-3 bg-light rounded-4 mb-2 border-0">
                                <div class="text-truncate me-3">
                                    <span class="fw-bold text-dark d-flex align-items-center text-truncate">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-file-earmark-text me-2 text-primary flex-shrink-0" viewBox="0 0 16 16">
                                          <path d="M5.5 7a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1h-5zM5 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm0 2a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5z"/>
                                          <path d="M9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V4.5L9.5 0zm0 1v2A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5z"/>
                                        </svg>
                                        <span class="text-truncate">${d.file_name}</span>
                                    </span>
                                    <small class="text-muted d-block mt-1">Importé par ${d.uploader_name}</small>
                                </div>
                                <div class="d-flex gap-2 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-white bg-white shadow-sm border-0 rounded-3 text-secondary" title="Renommer" onclick="renameDeliverable(${d.deliverable_id}, '${safeFileName}')">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-pencil" viewBox="0 0 16 16">
                                          <path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>
                                        </svg>
                                    </button>
                                    <a href="${d.file_path}" download="${d.file_name}" class="btn btn-sm btn-white bg-white shadow-sm border-0 rounded-3 text-primary" title="Télécharger">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-download" viewBox="0 0 16 16">
                                          <path d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z"/>
                                          <path d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z"/>
                                        </svg>
                                    </a>
                                    <form method="POST" class="m-0" onsubmit="return confirm('Voulez-vous vraiment supprimer ce fichier définitivement ?');">
                                        <input type="hidden" name="deliverable_id" value="${d.deliverable_id}">
                                        <button type="submit" name="delete_project_deliverable" class="btn btn-sm btn-white bg-white shadow-sm border-0 rounded-3 text-danger" title="Supprimer">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-trash3" viewBox="0 0 16 16">
                                              <path d="M6.5 1h3a.5.5 0 0 1 .5.5v1H6v-1a.5.5 0 0 1 .5-.5ZM11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3A1.5 1.5 0 0 0 5 1.5v1H2.506a.58.58 0 0 0-.01 0H1.5a.5.5 0 0 0 0 1h.538l.853 10.66A2 2 0 0 0 4.885 16h6.23a2 2 0 0 0 1.994-1.84l.853-10.66h.538a.5.5 0 0 0 0-1h-.995a.59.59 0 0 0-.01 0H11Zm1.813 1-.846 10.58a1 1 0 0 1-.997.92h-6.23a1 1 0 0 1-.997-.92L3.187 3.5h8.626Zm-7.315 2.5a.5.5 0 0 0-.5.5v7a.5.5 0 0 0 1 0v-7a.5.5 0 0 0-.5-.5Zm3 0a.5.5 0 0 0-.5.5v7a.5.5 0 0 0 1 0v-7a.5.5 0 0 0-.5-.5Zm3 0a.5.5 0 0 0-.5.5v7a.5.5 0 0 0 1 0v-7a.5.5 0 0 0-.5-.5Z"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </li>
                        `;
                    });
                }

                new bootstrap.Modal(document.getElementById('deliverablesProjectModal')).show();
            });
        });

        // Barre de recherche en direct
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const cards = document.querySelectorAll('.project-card-wrapper');
                let visibleCount = 0;

                cards.forEach(card => {
                    const title = card.querySelector('.project-title').textContent.toLowerCase();
                    const desc = card.querySelector('.project-desc').textContent.toLowerCase();

                    if (title.includes(filter) || desc.includes(filter)) {
                        card.style.display = '';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });

                const emptyMsg = document.getElementById('emptySearchMsg');
                if (emptyMsg) {
                    if (visibleCount === 0 && filter !== '') {
                        emptyMsg.classList.remove('d-none');
                    } else {
                        emptyMsg.classList.add('d-none');
                    }
                }
            });
        }
    </script>
</body>

</html>
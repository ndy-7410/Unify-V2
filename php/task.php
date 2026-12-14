<?php
require 'database.php';
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

if (!isset($_GET['project_id']) || !is_numeric($_GET['project_id'])) {
    die("ID de projet invalide !");
}

$project_id = intval($_GET['project_id']);

// --- FONCTION D'ENREGISTREMENT DE L'HISTORIQUE (LOGS) ---
function addProjectLog($pdo, $project_id, $user_id, $action_type, $details)
{
    $stmt = $pdo->prepare("INSERT INTO project_log (project_id, user_id, action_type, details, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$project_id, $user_id, $action_type, $details]);
}

// --- CRÉATION DU DOSSIER D'UPLOAD SI INEXISTANT ---
if (!is_dir('uploads/tasks')) {
    mkdir('uploads/tasks', 0777, true);
}

// -------------------------------------------------------------------------
// 1. RÉCUPÉRATION PROJET
// -------------------------------------------------------------------------
$sqlProject = "SELECT p.project_id, p.name, p.description, p.user_id AS owner_id, u.name AS owner_name 
               FROM project p
               JOIN user u ON p.user_id = u.user_id 
               LEFT JOIN project_user pu ON p.project_id = pu.project_id 
               WHERE p.project_id = :project_id 
               AND (p.user_id = :user_id OR pu.user_id = :user_id)";

$stmtProject = $pdo->prepare($sqlProject);
$stmtProject->execute(['project_id' => $project_id, 'user_id' => $user_id]);
$project = $stmtProject->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    die("Projet introuvable ou vous n'avez pas les droits pour y accéder !");
}

$is_owner = ($project['owner_id'] == $user_id);

// --- TRI ---
$sort_column = 't.created_at';
$sort_order = 'ASC';
$valid_columns = ['status', 'priority', 'deadline'];
$current_sort = '';

if (isset($_GET['sort']) && in_array($_GET['sort'], $valid_columns)) {
    $current_sort = $_GET['sort'];
    if ($_GET['sort'] == 'status') {
        $sort_column = 't.status_id';
    } elseif ($_GET['sort'] == 'priority') {
        $sort_column = 't.priority_id';
    } elseif ($_GET['sort'] == 'deadline') {
        $sort_column = 't.deadline';
    }
}

if (isset($_GET['order']) && in_array(strtoupper($_GET['order']), ['ASC', 'DESC'])) {
    $sort_order = strtoupper($_GET['order']);
}

// --- TRAITEMENT AJAX (AUTO-SAVE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_update'])) {
    header('Content-Type: application/json');

    $task_id = intval($_POST['task_id']);
    $field = $_POST['field'];
    $value = trim($_POST['value']);

    $allowed_fields = ['name', 'description', 'status_id', 'priority_id', 'deadline'];

    if (in_array($field, $allowed_fields)) {
        if ($field === 'deadline' && empty($value)) {
            $value = null;
        }

        $stmtName = $pdo->prepare("SELECT name FROM task WHERE task_id = ?");
        $stmtName->execute([$task_id]);
        $taskName = $stmtName->fetchColumn();

        $sql = "UPDATE task SET $field = :value, updated_at = NOW() WHERE task_id = :task_id AND project_id = :project_id";
        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            'value' => $value,
            'task_id' => $task_id,
            'project_id' => $project_id
        ]);

        if ($result) {
            $action_text = "a modifié la tâche '$taskName'";
            if ($field === 'status_id') $action_text = "a changé le statut de '$taskName'";
            elseif ($field === 'deadline') $action_text = "a modifié l'échéance de '$taskName'";

            addProjectLog($pdo, $project_id, $user_id, 'edit', $action_text);

            echo json_encode(['status' => 'success', 'message' => 'Enregistré']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Erreur SQL']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Champ invalide']);
    }
    exit;
}

// --- TRAITEMENT DES LIVRABLES (UPLOAD) AVEC LIMITE 10MB ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_task_deliverable'])) {
    $t_id = intval($_POST['task_id']);
    if (isset($_FILES['deliverable_file']) && $_FILES['deliverable_file']['error'] === UPLOAD_ERR_OK) {

        if ($_FILES['deliverable_file']['size'] <= 10485760) {
            $fileTmpPath = $_FILES['deliverable_file']['tmp_name'];
            $fileName = $_FILES['deliverable_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $dest_path = 'uploads/tasks/' . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $stmt = $pdo->prepare("INSERT INTO task_deliverable (task_id, user_id, file_name, file_path, uploaded_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([$t_id, $user_id, $fileName, $dest_path]);
                addProjectLog($pdo, $project_id, $user_id, 'file', "a joint le fichier '$fileName'");
            }
        }
    }
    header("Location: task.php?project_id=$project_id");
    exit();
}

// --- TRAITEMENT DES LIVRABLES (RENOMMAGE) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['rename_task_deliverable'])) {
    $del_id = intval($_POST['deliverable_id']);
    $new_name = trim($_POST['new_file_name']);
    if (!empty($new_name)) {
        $stmt = $pdo->prepare("SELECT file_name FROM task_deliverable WHERE deliverable_id = ?");
        $stmt->execute([$del_id]);
        $del = $stmt->fetch();
        if ($del) {
            $old_name = $del['file_name'];
            $ext = pathinfo($old_name, PATHINFO_EXTENSION);
            $new_ext = pathinfo($new_name, PATHINFO_EXTENSION);
            if (strtolower($new_ext) !== strtolower($ext) && !empty($ext)) {
                $new_name .= '.' . $ext;
            }
            $stmtUpdate = $pdo->prepare("UPDATE task_deliverable SET file_name = ? WHERE deliverable_id = ?");
            $stmtUpdate->execute([$new_name, $del_id]);

            addProjectLog($pdo, $project_id, $user_id, 'edit', "a renommé un fichier en '$new_name'");
        }
    }
    header("Location: task.php?project_id=$project_id");
    exit();
}

// --- TRAITEMENT DES LIVRABLES (SUPPRESSION) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_task_deliverable'])) {
    $del_id = intval($_POST['deliverable_id']);
    $stmt = $pdo->prepare("SELECT file_name, file_path FROM task_deliverable WHERE deliverable_id = ?");
    $stmt->execute([$del_id]);
    $del = $stmt->fetch();
    if ($del) {
        if (file_exists($del['file_path'])) unlink($del['file_path']);
        $stmtDel = $pdo->prepare("DELETE FROM task_deliverable WHERE deliverable_id = ?");
        $stmtDel->execute([$del_id]);

        addProjectLog($pdo, $project_id, $user_id, 'delete', "a supprimé le fichier '{$del['file_name']}'");
    }
    header("Location: task.php?project_id=$project_id");
    exit();
}

// --- TRAITEMENT CLASSIQUE ---
$member_error = '';
$member_success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['create_task'])) {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status_id = intval($_POST['status_id'] ?? 1);
        $priority_id = intval($_POST['priority_id'] ?? 1);
        $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

        if ($name != '') {
            $stmt = $pdo->prepare("INSERT INTO task(project_id,user_id,name,description,deadline,status_id,priority_id,created_at,updated_at)VALUES(?,?,?,?,?,?,?,NOW(),NOW())");
            $stmt->execute([$project_id, $user_id, $name, $description, $deadline, $status_id, $priority_id]);

            addProjectLog($pdo, $project_id, $user_id, 'add', "a créé la tâche '$name'");

            header("Location: task.php?project_id=$project_id");
            exit();
        }
    }

    if (isset($_POST['update_task'])) {
        $task_id = intval($_POST['task_id']);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status_id = intval($_POST['status_id'] ?? 1);
        $priority_id = intval($_POST['priority_id'] ?? 1);
        $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : null;

        if ($name != '') {
            $stmt = $pdo->prepare("UPDATE task SET name=?, description=?, deadline=?, status_id=?, priority_id=?, updated_at=NOW() WHERE task_id=? AND project_id=?");
            $stmt->execute([$name, $description, $deadline, $status_id, $priority_id, $task_id, $project_id]);

            addProjectLog($pdo, $project_id, $user_id, 'edit', "a modifié la tâche '$name'");

            header("Location: task.php?project_id=$project_id");
            exit();
        }
    }

    if (isset($_POST['delete_task'])) {
        $task_id = intval($_POST['task_id']);

        $stmtName = $pdo->prepare("SELECT name FROM task WHERE task_id = ?");
        $stmtName->execute([$task_id]);
        $tName = $stmtName->fetchColumn();

        $stmtDeliv = $pdo->prepare("SELECT file_path FROM task_deliverable WHERE task_id = ?");
        $stmtDeliv->execute([$task_id]);
        while ($f = $stmtDeliv->fetch()) {
            if (file_exists($f['file_path'])) unlink($f['file_path']);
        }
        $stmt = $pdo->prepare("DELETE FROM task WHERE task_id=? AND project_id=?");
        $stmt->execute([$task_id, $project_id]);

        if ($tName) addProjectLog($pdo, $project_id, $user_id, 'delete', "a supprimé la tâche '$tName'");

        header("Location: task.php?project_id=$project_id");
        exit();
    }

    if (isset($_POST['add_member'])) {
        $email = trim($_POST['email']);
        $stmtOwnerPlan = $pdo->prepare("SELECT plan FROM user WHERE user_id = ?");
        $stmtOwnerPlan->execute([$project['owner_id']]);
        $ownerPlan = $stmtOwnerPlan->fetchColumn() ?: 'starter';

        if ($ownerPlan === 'starter') {
            $member_error = "Le forfait actuel (Starter) ne permet pas d'inviter des collaborateurs. Le propriétaire du projet doit améliorer son abonnement.";
        } else {
            $stmtCountMembers = $pdo->prepare("SELECT COUNT(*) FROM project_user WHERE project_id = ? AND role = 'member'");
            $stmtCountMembers->execute([$project_id]);
            $memberCount = $stmtCountMembers->fetchColumn();
            $maxMembers = ($ownerPlan === 'pro') ? 10 : 999999;

            if ($memberCount >= $maxMembers) {
                $member_error = "Limite atteinte. Le forfait " . ucfirst($ownerPlan) . " permet un maximum de $maxMembers collaborateurs.";
            } else {
                $stmtUser = $pdo->prepare("SELECT user_id FROM user WHERE email = ?");
                $stmtUser->execute([$email]);
                $targetUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

                if ($targetUser) {
                    $targetUserId = $targetUser['user_id'];
                    $stmtCheckMember = $pdo->prepare("SELECT * FROM project_user WHERE project_id = ? AND user_id = ?");
                    $stmtCheckMember->execute([$project_id, $targetUserId]);

                    if ($targetUserId == $project['owner_id']) {
                        $member_error = "Cet utilisateur est déjà le propriétaire du projet.";
                    } elseif ($stmtCheckMember->fetch()) {
                        $member_error = "Cet utilisateur est déjà membre du projet.";
                    } else {
                        $stmtCheckInvite = $pdo->prepare("SELECT * FROM project_invitation WHERE project_id = ? AND email = ? AND status = 'pending'");
                        $stmtCheckInvite->execute([$project_id, $email]);

                        if ($stmtCheckInvite->fetch()) {
                            $member_error = "Une invitation est déjà en attente pour cet utilisateur.";
                        } else {
                            $token = bin2hex(random_bytes(16));
                            $stmtInvite = $pdo->prepare("INSERT INTO project_invitation (project_id, email, token, status, created_at) VALUES (?, ?, ?, 'pending', NOW())");
                            $stmtInvite->execute([$project_id, $email, $token]);

                            addProjectLog($pdo, $project_id, $user_id, 'user', "a invité $email à rejoindre le projet");
                            $member_success = "L'invitation a été envoyée à $email avec succès !";
                        }
                    }
                } else {
                    $member_error = "Aucun compte Unify trouvé avec cette adresse email.";
                }
            }
        }
    }

    if (isset($_POST['remove_member'])) {
        $target_user_id = intval($_POST['target_user_id']);

        $stmtTName = $pdo->prepare("SELECT name FROM user WHERE user_id = ?");
        $stmtTName->execute([$target_user_id]);
        $targetName = $stmtTName->fetchColumn();

        if ($is_owner || $target_user_id == $user_id) {
            $stmt = $pdo->prepare("DELETE FROM project_user WHERE project_id=? AND user_id=?");
            $stmt->execute([$project_id, $target_user_id]);

            if ($target_user_id == $user_id) {
                addProjectLog($pdo, $project_id, $user_id, 'user', "a quitté le projet");
                header("Location: project.php");
                exit;
            } else {
                addProjectLog($pdo, $project_id, $user_id, 'user', "a retiré $targetName du projet");
            }
        }
        header("Location: task.php?project_id=$project_id");
        exit();
    }
}

$sqlTasks = "SELECT t.task_id, t.name, t.description, t.deadline, t.created_at, t.updated_at, 
            t.status_id, t.priority_id, u.name as creator_name
          FROM task t
          JOIN user u ON t.user_id = u.user_id
          WHERE t.project_id=:project_id";

if ($sort_column === 't.deadline' && $sort_order === 'ASC') {
    $sqlTasks .= " ORDER BY t.deadline IS NULL, t.deadline ASC";
} else {
    $sqlTasks .= " ORDER BY $sort_column $sort_order";
}

$stmtTasks = $pdo->prepare($sqlTasks);
$stmtTasks->execute(['project_id' => $project_id]);
$tasks = $stmtTasks->fetchAll(PDO::FETCH_ASSOC);

$stmtDeliv = $pdo->prepare("SELECT d.*, u.name as uploader_name FROM task_deliverable d JOIN task t ON d.task_id = t.task_id JOIN user u ON d.user_id = u.user_id WHERE t.project_id = ?");
$stmtDeliv->execute([$project_id]);
$allDeliverables = $stmtDeliv->fetchAll(PDO::FETCH_ASSOC);

$deliverablesByTask = [];
foreach ($allDeliverables as $d) {
    $deliverablesByTask[$d['task_id']][] = $d;
}

$stmtMembers = $pdo->prepare("SELECT u.user_id, u.name, u.email FROM project_user pu JOIN user u ON pu.user_id = u.user_id WHERE pu.project_id = ?");
$stmtMembers->execute([$project_id]);
$members = $stmtMembers->fetchAll(PDO::FETCH_ASSOC);

$stmtLogs = $pdo->prepare("SELECT l.*, u.name as user_name 
                           FROM project_log l 
                           JOIN user u ON l.user_id = u.user_id 
                           WHERE l.project_id = ? 
                           ORDER BY l.created_at DESC LIMIT 50");
$stmtLogs->execute([$project_id]);
$projectLogs = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

// --- DESIGN KANBAN : Couleurs subtiles et icônes ---
$kanban_columns = [
    1 => [
        'title' => 'À faire',
        'border' => 'border-secondary',
        'text' => 'text-secondary',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-circle" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/></svg>'
    ],
    2 => [
        'title' => 'En cours',
        'border' => 'border-primary',
        'text' => 'text-primary',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-record-circle" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M11 8a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/></svg>'
    ],
    4 => [
        'title' => 'En test',
        'border' => 'border-info',
        'text' => 'text-info',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-eye" viewBox="0 0 16 16"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8zM1.173 8a13.133 13.133 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13.133 13.133 0 0 1 14.828 8c-.058.087-.122.183-.195.288-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5c-2.12 0-3.879-1.168-5.168-2.457A13.134 13.134 0 0 1 1.172 8z"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5zM4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0z"/></svg>'
    ],
    3 => [
        'title' => 'Terminé',
        'border' => 'border-success',
        'text' => 'text-success',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-check-circle" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M10.97 4.97a.235.235 0 0 0-.02.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05z"/></svg>'
    ],
    5 => [
        'title' => 'Bloqué',
        'border' => 'border-danger',
        'text' => 'text-danger',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-x-circle" viewBox="0 0 16 16"><path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z"/></svg>'
    ]
];

$kanban_tasks = [1 => [], 2 => [], 4 => [], 3 => [], 5 => []];
foreach ($tasks as $t) {
    $kanban_tasks[$t['status_id']][] = $t;
}

// Couleurs pastels modernes pour les badges
function getPriorityLabel($priority_id)
{
    switch ($priority_id) {
        case 1:
            return ['text' => 'Basse', 'class' => 'bg-secondary-subtle text-secondary border-secondary-subtle'];
        case 2:
            return ['text' => 'Moyenne', 'class' => 'bg-primary-subtle text-primary border-primary-subtle'];
        case 3:
            return ['text' => 'Haute', 'class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle'];
        case 4:
            return ['text' => 'Urgente', 'class' => 'bg-danger-subtle text-danger border-danger-subtle'];
        default:
            return ['text' => 'Aucune', 'class' => 'bg-light text-dark border-light'];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Tâches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

    <style>
        .form-control-transparent {
            border: 1px solid transparent;
            background: transparent;
            transition: 0.2s;
        }

        .form-control-transparent:hover,
        .form-control-transparent:focus {
            background: #f8f9fa;
            border-color: #dee2e6;
        }

        .table-mobile-responsive {
            min-width: 900px;
        }

        .select-minimal {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            border: 1px solid transparent;
            background-color: transparent;
            font-weight: 500;
            color: #495057;
            cursor: pointer;
            text-align: center;
            text-align-last: center;
            transition: all 0.2s ease-in-out;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23343a40' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m4 6 4 4 4-4'/%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 0.5rem center;
            background-size: 10px;
        }

        .select-minimal:hover,
        .select-minimal:focus {
            background-color: #f8f9fa;
            border-color: #dee2e6;
            color: #212529;
        }

        input[type="date"].form-control-transparent::-webkit-calendar-picker-indicator {
            cursor: pointer;
            opacity: 0.6;
            transition: 0.2s;
        }

        input[type="date"].form-control-transparent:hover::-webkit-calendar-picker-indicator {
            opacity: 1;
        }

        /* --- CSS POUR LE REDIMENSIONNEMENT DES COLONNES --- */
        th {
            position: relative;
        }

        .resizer {
            position: absolute;
            top: 0;
            right: 0;
            width: 5px;
            height: 100%;
            cursor: col-resize;
            user-select: none;
            z-index: 1;
        }

        .resizer:hover {
            background-color: rgba(0, 0, 0, 0.1);
        }

        .resizing * {
            cursor: col-resize !important;
            user-select: none;
        }

        /* KANBAN STYLES : Suppression des animations */
        .kanban-col {
            min-width: 280px;
            /* Plus fin pour plus de densité */
            max-width: 280px;
        }

        .kanban-card {
            cursor: grab;
        }

        .kanban-card:hover {
            border-color: #dee2e6 !important;
        }

        .kanban-card:active {
            cursor: grabbing;
        }

        /* Le "fantôme" lors du glisser-déposer */
        .kanban-card-ghost {
            opacity: 0.6;
            background-color: #f8f9fa !important;
            border: 2px dashed #ced4da !important;
            box-shadow: none !important;
        }

        .kanban-container {
            flex-wrap: nowrap;
            overflow-x: auto;
            padding-bottom: 20px;
        }

        .kanban-container::-webkit-scrollbar {
            height: 8px;
        }

        .kanban-container::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .kanban-container::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }

        .kanban-container::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        .kanban-edit-trigger {
            cursor: pointer;
        }

        /* TIMELINE STYLES (HISTORIQUE) */
        .timeline-item {
            position: relative;
            padding-left: 2rem;
            margin-bottom: 1.5rem;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: 11px;
            top: 0;
            bottom: -1.5rem;
            border-left: 2px solid #e9ecef;
        }

        .timeline-item:last-child::before {
            display: none;
        }

        .timeline-icon {
            position: absolute;
            left: 0;
            top: 0;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fff;
            border: 2px solid #dee2e6;
            z-index: 1;
        }
    </style>
</head>

<body class="bg-white d-flex flex-column min-vh-100">

    <?php include 'navbar.php'; ?>

    <section class="py-5 container px-3">
        <div class="row py-lg-3">
            <div class="col-lg-10 mx-auto">
                <div class="text-center mb-4">
                    <h1 class="fw-bold mb-3 text-dark"><?= htmlspecialchars($project['name']) ?></h1>
                    <p class="text-muted mb-4 lead"><?= htmlspecialchars($project['description']) ?></p>

                    <div class="d-flex justify-content-center align-items-center flex-wrap gap-2">
                        <div class="d-inline-flex align-items-center p-1 pe-3 border bg-white rounded-3 shadow-sm" title="Propriétaire">
                            <div class="d-flex align-items-center justify-content-center rounded text-white bg-dark fw-bold me-2" style="width: 32px; height: 32px;">
                                <?= strtoupper(substr($project['owner_name'], 0, 1)) ?>
                            </div>
                            <span class="fw-bold text-dark small"><?= htmlspecialchars($project['owner_name']) ?></span>
                            <?php if ($is_owner): ?><span class="ms-1 small text-muted">(Moi)</span><?php endif; ?>
                        </div>

                        <?php foreach ($members as $m): ?>
                            <div class="d-inline-flex align-items-center p-1 pe-2 border bg-white rounded-3 shadow-sm">
                                <div class="d-flex align-items-center justify-content-center rounded bg-light text-secondary fw-bold me-2 border" style="width: 32px; height: 32px;">
                                    <?= strtoupper(substr($m['name'], 0, 1)) ?>
                                </div>
                                <span class="fw-medium text-secondary small me-2"><?= htmlspecialchars($m['name']) ?></span>

                                <?php if ($is_owner): ?>
                                    <form method="POST" onsubmit="return confirm('Retirer ce membre ?');" class="m-0">
                                        <input type="hidden" name="target_user_id" value="<?= $m['user_id'] ?>">
                                        <button type="submit" name="remove_member" class="btn btn-sm btn-danger py-0 px-2 rounded">&times;</button>
                                    </form>
                                <?php elseif ($m['user_id'] == $user_id): ?>
                                    <form method="POST" onsubmit="return confirm('Quitter le projet ?');" class="m-0">
                                        <input type="hidden" name="target_user_id" value="<?= $m['user_id'] ?>">
                                        <button type="submit" name="remove_member" class="btn btn-sm btn-danger py-0 px-2 rounded">Quitter</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($is_owner): ?>
                            <button class="btn btn-dark rounded-3 shadow-sm d-flex align-items-center justify-content-center p-0" style="width: 42px; height: 42px;" id="showAddMember" title="Inviter">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-person-plus-fill" viewBox="0 0 16 16">
                                    <path d="M1 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1H1zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" />
                                    <path fill-rule="evenodd" d="M13.5 5a.5.5 0 0 1 .5.5V7h1.5a.5.5 0 0 1 0 1H14v1.5a.5.5 0 0 1-1 0V8h-1.5a.5.5 0 0 1 0-1H13V5.5a.5.5 0 0 1 .5-.5z" />
                                </svg>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($member_error): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm text-center mx-auto rounded-3" style="max-width: 600px;">
                        <?= htmlspecialchars($member_error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if ($member_success): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm text-center mx-auto rounded-3" style="max-width: 600px;">
                        <?= htmlspecialchars($member_success) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column flex-sm-row justify-content-center align-items-center gap-2 mt-4" id="action-bar">
                    <input type="text" id="searchInput" class="form-control rounded-3 shadow-sm py-2 bg-white" placeholder="Rechercher une tâche..." style="max-width: 250px;">

                    <button class="btn btn-dark px-4 py-2 rounded-3 shadow-sm d-flex align-items-center gap-2" id="showCreateTask">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-plus-lg" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M8 2a.5.5 0 0 1 .5.5v5h5a.5.5 0 0 1 0 1h-5v5a.5.5 0 0 1-1 0v-5h-5a.5.5 0 0 1 0-1h5v-5A.5.5 0 0 1 8 2" />
                        </svg>
                        Nouvelle tâche
                    </button>

                    <button class="btn btn-secondary px-3 py-2 rounded-3 shadow-sm d-flex align-items-center gap-2" data-bs-toggle="offcanvas" data-bs-target="#historyOffcanvas">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-clock-history" viewBox="0 0 16 16">
                            <path d="M8.515 1.019A7 7 0 0 0 8 1V0a8 8 0 0 1 .589.022l-.074.997zm2.004.45a7.003 7.003 0 0 0-.985-.299l.219-.976c.383.086.76.2 1.126.342l-.36.933zm1.37.71a7.01 7.01 0 0 0-.439-.27l.493-.87a8.025 8.025 0 0 1 .979.654l-.615.789a6.996 6.996 0 0 0-.418-.302zm1.834 1.79a6.99 6.99 0 0 0-.653-.796l.724-.69c.27.285.52.59.747.91l-.818.576zm.744 1.352a7.08 7.08 0 0 0-.214-.468l.893-.45a7.976 7.976 0 0 1 .45 1.088l-.95.313a7.023 7.023 0 0 0-.179-.483zm.53 2.507a6.991 6.991 0 0 0-.1-1.025l.985-.17c.067.386.106.778.116 1.17l-1 .025zm-.131 1.538c.033-.17.06-.339.081-.51l.993.123a7.957 7.957 0 0 1-.23 1.155l-.964-.267c.046-.165.086-.332.12-.501zm-.952 2.379c.184-.29.346-.594.486-.908l.914.405c-.16.36-.345.706-.555 1.038l-.845-.535zm-.964 1.205c.122-.122.239-.248.35-.378l.758.653a8.073 8.073 0 0 1-.401.432l-.707-.707z" />
                            <path d="M8 1a7 7 0 1 0 4.95 11.95l.707.707A8.001 8.001 0 1 1 8 0v1z" />
                            <path d="M7.5 3a.5.5 0 0 1 .5.5v5.21l3.248 1.856a.5.5 0 0 1-.496.868l-3.5-2A.5.5 0 0 1 7 9V3.5a.5.5 0 0 1 .5-.5z" />
                        </svg>
                        Historique
                    </button>
                </div>
            </div>
        </div>
    </section>

    <div class="container-fluid pb-5 flex-grow-1 px-4 px-xl-5">

        <div class="d-flex flex-wrap justify-content-between mb-3 align-items-center">
            <div class="btn-group shadow-sm bg-white rounded-3 p-1 border">
                <button type="button" class="btn btn-dark rounded-3 btn-sm px-3 fw-medium" id="btn-view-table">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-table me-1 mb-1" viewBox="0 0 16 16">
                        <path d="M0 2a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V2zm15 2h-4v3h4V4zm0 4h-4v3h4V8zm0 4h-4v3h3a1 1 0 0 0 1-1v-2zm-5 3v-3H6v3h4zm-5 0v-3H1v2a1 1 0 0 0 1 1h3zm-4-4h4V8H1v3zm0-4h4V4H1v3zm5-3v3h4V4H6z" />
                    </svg>
                    Tableau
                </button>
                <button type="button" class="btn btn-light rounded-3 btn-sm px-3 fw-medium text-muted border-0" id="btn-view-kanban">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-kanban me-1 mb-1" viewBox="0 0 16 16">
                        <path d="M13.5 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1h-11a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h11zm-11 1v12h11V2h-11z" />
                        <path d="M6.5 3a1 1 0 0 1 1-1h1a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1V3zm-4 0a1 1 0 0 1 1-1h1a1 1 0 0 1 1 1v7a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1V3zm8 0a1 1 0 0 1 1-1h1a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-1a1 1 0 0 1-1-1V3z" />
                    </svg>
                    Kanban
                </button>
            </div>

            <div id="table-filters" class="d-flex flex-wrap align-items-center small text-muted gap-2 mt-3 mt-md-0">
                <span>Trier par :</span>
                <div class="btn-group btn-group-sm">
                    <a href="?project_id=<?= $project_id ?>&sort=deadline&order=ASC" class="btn rounded-start-3 <?= $current_sort == 'deadline' ? 'btn-secondary' : 'btn-outline-secondary bg-white' ?>">Échéance</a>
                    <a href="?project_id=<?= $project_id ?>&sort=status&order=ASC" class="btn <?= $current_sort == 'status' ? 'btn-secondary' : 'btn-outline-secondary bg-white' ?>">Statut</a>
                    <a href="?project_id=<?= $project_id ?>&sort=priority&order=DESC" class="btn rounded-end-3 <?= $current_sort == 'priority' ? 'btn-secondary' : 'btn-outline-secondary bg-white' ?>">Priorité</a>
                    <?php if ($current_sort): ?>
                        <a href="?project_id=<?= $project_id ?>" class="btn btn-outline-danger ms-2 rounded-3 bg-white" title="Annuler le tri">&times;</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div id="view-table" class="table-responsive rounded-4 border shadow-sm bg-white">
            <table class="table table-hover table-sm mb-0 table-mobile-responsive align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 25%;" class="align-middle small text-muted text-uppercase fw-semibold py-2 ps-3">Tâche</th>
                        <th style="width: 25%;" class="align-middle small text-muted text-uppercase fw-semibold py-2">Description</th>
                        <th style="width: 15%;" class="text-center align-middle small text-muted text-uppercase fw-semibold py-2">Échéance</th>
                        <th style="width: 15%;" class="text-center align-middle small text-muted text-uppercase fw-semibold py-2">Statut</th>
                        <th style="width: 10%;" class="text-center align-middle small text-muted text-uppercase fw-semibold py-2">Priorité</th>
                        <th style="width: 10%;" class="text-center align-middle small text-muted text-uppercase fw-semibold py-2">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white border-top-0">
                    <?php if ($tasks): foreach ($tasks as $task):
                            $task_deliverables = $deliverablesByTask[$task['task_id']] ?? [];
                            $task_deliverables_json = htmlspecialchars(json_encode($task_deliverables), ENT_QUOTES, 'UTF-8');
                    ?>
                            <tr data-task-id="<?= $task['task_id'] ?>" class="task-row">
                                <td class="align-middle ps-2">
                                    <input type="text" class="form-control form-control-sm form-control-transparent fw-semibold task-input rounded-3 mb-0 w-100 py-1"
                                        data-field="name" value="<?= htmlspecialchars($task['name']) ?>"
                                        title="Créé par <?= htmlspecialchars($task['creator_name']) ?> le <?= date('d/m', strtotime($task['created_at'])) ?>">
                                </td>
                                <td class="align-middle">
                                    <input type="text" class="form-control form-control-sm form-control-transparent task-input rounded-3 mb-0 w-100 py-1"
                                        data-field="description" value="<?= htmlspecialchars($task['description']) ?>">
                                </td>

                                <td class="text-center align-middle">
                                    <input type="date" class="form-control form-control-sm form-control-transparent task-input text-center rounded-3 mb-0 w-100 py-1"
                                        style="font-weight: 500;"
                                        data-field="deadline" value="<?= htmlspecialchars($task['deadline'] ?? '') ?>">
                                </td>

                                <td class="text-center align-middle">
                                    <select class="form-select form-select-sm select-minimal task-input rounded-3 mb-0 w-100 py-1" data-field="status_id">
                                        <option value="1" <?= $task['status_id'] == 1 ? 'selected' : '' ?>>⚪ À faire</option>
                                        <option value="2" <?= $task['status_id'] == 2 ? 'selected' : '' ?>>🔵 En cours</option>
                                        <option value="4" <?= $task['status_id'] == 4 ? 'selected' : '' ?>>🟣 En test</option>
                                        <option value="3" <?= $task['status_id'] == 3 ? 'selected' : '' ?>>🟢 Terminé</option>
                                        <option value="5" <?= $task['status_id'] == 5 ? 'selected' : '' ?>>🔴 Bloqué</option>
                                    </select>
                                </td>
                                <td class="text-center align-middle">
                                    <select class="form-select form-select-sm select-minimal task-input rounded-3 mb-0 w-100 py-1" data-field="priority_id">
                                        <option value="1" <?= $task['priority_id'] == 1 ? 'selected' : '' ?>>⚪ Min</option>
                                        <option value="2" <?= $task['priority_id'] == 2 ? 'selected' : '' ?>>🔵 Moyen</option>
                                        <option value="3" <?= $task['priority_id'] == 3 ? 'selected' : '' ?>>🟠 Important</option>
                                        <option value="4" <?= $task['priority_id'] == 4 ? 'selected' : '' ?>>🔴 Urgent</option>
                                    </select>
                                </td>
                                <td class="text-center align-middle">
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-outline-secondary border-0 btn-sm deliverableTaskBtn position-relative rounded px-2"
                                            data-id="<?= $task['task_id'] ?>"
                                            data-name="<?= htmlspecialchars($task['name'], ENT_QUOTES) ?>"
                                            data-deliverables="<?= $task_deliverables_json ?>"
                                            title="Livrables">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-paperclip" viewBox="0 0 16 16">
                                                <path d="M4.5 3a2.5 2.5 0 0 1 5 0v9a1.5 1.5 0 0 1-3 0V5a.5.5 0 0 1 1 0v7a.5.5 0 0 0 1 0V3a1.5 1.5 0 1 0-3 0v9a2.5 2.5 0 0 0 5 0V5a.5.5 0 0 1 1 0v7a3.5 3.5 0 1 1-7 0V3z" />
                                            </svg>
                                            <?php if (count($task_deliverables) > 0): ?>
                                                <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded"></span>
                                            <?php endif; ?>
                                        </button>

                                        <form method="POST" onsubmit="return confirm('Supprimer cette tâche et tous ses fichiers ?');" class="m-0">
                                            <input type="hidden" name="task_id" value="<?= $task['task_id'] ?>">
                                            <button type="submit" name="delete_task" class="btn btn-outline-danger btn-sm border-0 rounded px-2" title="Supprimer">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-trash" viewBox="0 0 16 16">
                                                    <path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z" />
                                                    <path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4z" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach;
                    else: ?>
                        <tr class="empty-state-row">
                            <td colspan="6" class="text-center py-5 align-middle border-bottom-0">
                                <div class="mb-4 opacity-25">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="60" height="60" fill="currentColor" class="bi bi-ui-checks" viewBox="0 0 16 16">
                                        <path d="M7 2.5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5zM2 1a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm0 8a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2v-2a2 2 0 0 0-2-2zm.854-3.646a.5.5 0 0 1-.708 0l-1-1a.5.5 0 1 1 .708-.708l.646.647 1.646-1.647a.5.5 0 1 1 .708.708zm0 8a.5.5 0 0 1-.708 0l-1-1a.5.5 0 0 1 .708-.708l.646.647 1.646-1.647a.5.5 0 0 1 .708.708zM7 10.5a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-7a.5.5 0 0 1-.5-.5z" />
                                    </svg>
                                </div>
                                <h5 class="fw-bold text-dark">Aucune tâche pour le moment</h5>
                                <p class="text-muted small">Créez votre première tâche avec le bouton "Nouvelle tâche".</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div id="view-kanban" class="d-none">
            <div class="d-flex kanban-container gap-3 align-items-start">

                <?php foreach ($kanban_columns as $status_id => $col): ?>
                    <div class="kanban-col flex-shrink-0">
                        <div class="card border-0 shadow-sm rounded-4 bg-body-tertiary h-100 d-flex flex-column">

                            <div class="card-header border-0 bg-transparent pt-3 pb-2 px-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="fw-bold mb-0 <?= $col['text'] ?> text-uppercase small d-flex align-items-center gap-2">
                                        <?= $col['icon'] ?>
                                        <?= $col['title'] ?>
                                    </h6>
                                    <span class="badge bg-white text-secondary border rounded-pill shadow-sm kanban-count"><?= count($kanban_tasks[$status_id]) ?></span>
                                </div>
                                <div class="border-top border-3 <?= $col['border'] ?> rounded-pill w-100 opacity-75"></div>
                            </div>

                            <div class="card-body p-2 pb-3 kanban-column-dropzone d-flex flex-column gap-2" data-status-id="<?= $status_id ?>" style="min-height: 150px;">

                                <?php foreach ($kanban_tasks[$status_id] as $kTask):
                                    $prio = getPriorityLabel($kTask['priority_id']);
                                    $kTaskDeliv = $deliverablesByTask[$kTask['task_id']] ?? [];
                                    $kTask_deliverables_json = htmlspecialchars(json_encode($kTaskDeliv), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <div class="card kanban-card border-0 shadow-sm kanban-edit-trigger rounded-4 bg-white"
                                        data-task-id="<?= $kTask['task_id'] ?>"
                                        data-id="<?= $kTask['task_id'] ?>"
                                        data-name="<?= htmlspecialchars($kTask['name'], ENT_QUOTES) ?>"
                                        data-desc="<?= htmlspecialchars($kTask['description'], ENT_QUOTES) ?>"
                                        data-deadline="<?= htmlspecialchars($kTask['deadline'] ?? '', ENT_QUOTES) ?>"
                                        data-status="<?= $kTask['status_id'] ?>"
                                        data-priority="<?= $kTask['priority_id'] ?>"
                                        title="Cliquez pour modifier">

                                        <div class="card-body p-2 px-3">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <span class="badge <?= $prio['class'] ?> rounded px-2 py-1 fw-semibold border border-light" style="font-size: 0.65rem; letter-spacing: 0.5px;"><?= $prio['text'] ?></span>

                                                <?php if (count($kTaskDeliv) > 0): ?>
                                                    <button type="button" class="btn btn-light bg-light btn-sm px-2 py-1 rounded-3 d-flex align-items-center deliverableTaskBtn position-relative text-secondary border-0 hover-opacity"
                                                        style="cursor: pointer; z-index: 10; font-size: 0.75rem;"
                                                        data-id="<?= $kTask['task_id'] ?>"
                                                        data-name="<?= htmlspecialchars($kTask['name'], ENT_QUOTES) ?>"
                                                        data-deliverables="<?= $kTask_deliverables_json ?>"
                                                        title="Fichiers joints">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" class="bi bi-paperclip" viewBox="0 0 16 16">
                                                            <path d="M4.5 3a2.5 2.5 0 0 1 5 0v9a1.5 1.5 0 0 1-3 0V5a.5.5 0 0 1 1 0v7a.5.5 0 0 0 1 0V3a1.5 1.5 0 1 0-3 0v9a2.5 2.5 0 0 0 5 0V5a.5.5 0 0 1 1 0v7a3.5 3.5 0 1 1-7 0V3z" />
                                                        </svg>
                                                        <span class="fw-bold ms-1"><?= count($kTaskDeliv) ?></span>
                                                    </button>
                                                <?php endif; ?>
                                            </div>

                                            <h6 class="fw-bold mb-1 text-dark" style="line-height: 1.3; font-size: 0.95rem;"><?= htmlspecialchars($kTask['name']) ?></h6>

                                            <?php if (!empty($kTask['description'])): ?>
                                                <p class="text-muted small mb-2 text-truncate" style="font-size: 0.8rem;"><?= htmlspecialchars($kTask['description']) ?></p>
                                            <?php endif; ?>

                                            <div class="d-flex justify-content-between align-items-end mt-auto pt-2 border-top border-light">
                                                <?php if (!empty($kTask['deadline'])): ?>
                                                    <?php
                                                    $is_late = strtotime($kTask['deadline']) < strtotime('today');
                                                    $date_color = $is_late ? 'text-danger bg-danger-subtle px-2 py-1 rounded-3' : 'text-muted';
                                                    ?>
                                                    <small class="<?= $date_color ?> fw-medium d-flex align-items-center" style="font-size: 0.75rem;">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" fill="currentColor" class="bi bi-clock me-1" viewBox="0 0 16 16">
                                                            <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z" />
                                                            <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z" />
                                                        </svg>
                                                        <?= date('d M', strtotime($kTask['deadline'])) ?>
                                                    </small>
                                                <?php else: ?>
                                                    <span></span>
                                                <?php endif; ?>

                                                <div class="bg-light border text-secondary rounded-3 d-flex align-items-center justify-content-center fw-bold shadow-sm" title="<?= htmlspecialchars($kTask['creator_name']) ?>" style="width: 26px; height: 26px; font-size: 0.7rem;">
                                                    <?= strtoupper(substr($kTask['creator_name'], 0, 1)) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </div>

    </div>

    <div class="position-fixed bottom-0 end-0 p-4" style="z-index: 1055;">
        <div id="saveToast" class="toast align-items-center border-0 shadow-lg rounded-3 px-2 py-1" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="2000" style="background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px);">
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center fw-medium text-dark" style="font-size: 0.95rem;">
                    <div class="bg-success rounded d-flex align-items-center justify-content-center me-3 shadow-sm" style="width: 28px; height: 28px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="white" class="bi bi-check" viewBox="0 0 16 16">
                            <path d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.267.267 0 0 1 .02-.022z" />
                        </svg>
                    </div>
                    Modifications enregistrées
                </div>
            </div>
        </div>
    </div>

    <div class="offcanvas offcanvas-end shadow" tabindex="-1" id="historyOffcanvas" style="width: 400px;">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-clock-history me-2 text-dark" viewBox="0 0 16 16">
                    <path d="M8.515 1.019A7 7 0 0 0 8 1V0a8 8 0 0 1 .589.022l-.074.997zm2.004.45a7.003 7.003 0 0 0-.985-.299l.219-.976c.383.086.76.2 1.126.342l-.36.933zm1.37.71a7.01 7.01 0 0 0-.439-.27l.493-.87a8.025 8.025 0 0 1 .979.654l-.615.789a6.996 6.996 0 0 0-.418-.302zm1.834 1.79a6.99 6.99 0 0 0-.653-.796l.724-.69c.27.285.52.59.747.91l-.818.576zm.744 1.352a7.08 7.08 0 0 0-.214-.468l.893-.45a7.976 7.976 0 0 1 .45 1.088l-.95.313a7.023 7.023 0 0 0-.179-.483zm.53 2.507a6.991 6.991 0 0 0-.1-1.025l.985-.17c.067.386.106.778.116 1.17l-1 .025zm-.131 1.538c.033-.17.06-.339.081-.51l.993.123a7.957 7.957 0 0 1-.23 1.155l-.964-.267c.046-.165.086-.332.12-.501zm-.952 2.379c.184-.29.346-.594.486-.908l.914.405c-.16.36-.345.706-.555 1.038l-.845-.535zm-.964 1.205c.122-.122.239-.248.35-.378l.758.653a8.073 8.073 0 0 1-.401.432l-.707-.707z" />
                    <path d="M8 1a7 7 0 1 0 4.95 11.95l.707.707A8.001 8.001 0 1 1 8 0v1z" />
                    <path d="M7.5 3a.5.5 0 0 1 .5.5v5.21l3.248 1.856a.5.5 0 0 1-.496.868l-3.5-2A.5.5 0 0 1 7 9V3.5a.5.5 0 0 1 .5-.5z" />
                </svg>
                Activité du projet
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body bg-light">
            <?php if (empty($projectLogs)): ?>
                <div class="text-center text-muted mt-5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" fill="currentColor" class="bi bi-inbox opacity-50 mb-3" viewBox="0 0 16 16">
                        <path d="M4.98 4a.5.5 0 0 0-.39.188L1.54 8H6a.5.5 0 0 1 .5.5 1.5 1.5 0 1 0 3 0A.5.5 0 0 1 10 8h4.46l-3.05-3.812A.5.5 0 0 0 11.02 4H4.98zm-1.17-.437A1.5 1.5 0 0 1 4.98 3h6.04a1.5 1.5 0 0 1 1.17.563l3.7 4.625A.5.5 0 0 1 16 8.5V14a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V8.5a.5.5 0 0 1 .19-.412l3.7-4.625zM3.81 5h8.38l2 2.5H11.5a2.5 2.5 0 0 1-5 0H2.81l2-2.5zm10.69 4H10.5a3.5 3.5 0 0 0-5 0H1.5v5a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-5z" />
                    </svg>
                    <p>Aucune activité récente.</p>
                </div>
            <?php else: ?>
                <div class="timeline mt-2">
                    <?php foreach ($projectLogs as $log):
                        $icon = '<path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14zm0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16z"/><path d="M10.97 4.97a.235.235 0 0 0-.02.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-1.071-1.05z"/>'; // Defaut (Check)
                        $color = 'text-secondary';

                        if ($log['action_type'] === 'add') {
                            $icon = '<path fill-rule="evenodd" d="M8 2a.5.5 0 0 1 .5.5v5h5a.5.5 0 0 1 0 1h-5v5a.5.5 0 0 1-1 0v-5h-5a.5.5 0 0 1 0-1h5v-5A.5.5 0 0 1 8 2Z"/>';
                            $color = 'text-success';
                        }
                        if ($log['action_type'] === 'edit') {
                            $icon = '<path d="M12.146.146a.5.5 0 0 1 .708 0l3 3a.5.5 0 0 1 0 .708l-10 10a.5.5 0 0 1-.168.11l-5 2a.5.5 0 0 1-.65-.65l2-5a.5.5 0 0 1 .11-.168l10-10zM11.207 2.5 13.5 4.793 14.793 3.5 12.5 1.207 11.207 2.5zm1.586 3L10.5 3.207 4 9.707V10h.5a.5.5 0 0 1 .5.5v.5h.5a.5.5 0 0 1 .5.5v.5h.293l6.5-6.5zm-9.761 5.175-.106.106-1.528 3.821 3.821-1.528.106-.106A.5.5 0 0 1 5 12.5V12h-.5a.5.5 0 0 1-.5-.5V11h-.5a.5.5 0 0 1-.468-.325z"/>';
                            $color = 'text-primary';
                        }
                        if ($log['action_type'] === 'delete') {
                            $icon = '<path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/><path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4z"/>';
                            $color = 'text-danger';
                        }
                        if ($log['action_type'] === 'file') {
                            $icon = '<path d="M4.5 3a2.5 2.5 0 0 1 5 0v9a1.5 1.5 0 0 1-3 0V5a.5.5 0 0 1 1 0v7a.5.5 0 0 0 1 0V3a1.5 1.5 0 1 0-3 0v9a2.5 2.5 0 0 0 5 0V5a.5.5 0 0 1 1 0v7a3.5 3.5 0 1 1-7 0V3z"/>';
                            $color = 'text-info';
                        }
                        if ($log['action_type'] === 'user') {
                            $icon = '<path d="M11 6a3 3 0 1 1-6 0 3 3 0 0 1 6 0z"/><path fill-rule="evenodd" d="M0 8a8 8 0 1 1 16 0A8 8 0 0 1 0 8zm8-7a7 7 0 0 0-5.468 11.37C3.242 11.226 4.805 10 8 10s4.757 1.225 5.468 2.37A7 7 0 0 0 8 1z"/>';
                            $color = 'text-warning';
                        }
                    ?>
                        <div class="timeline-item">
                            <div class="timeline-icon <?= $color ?>">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                    <?= $icon ?>
                                </svg>
                            </div>
                            <div class="bg-white p-3 rounded-3 shadow-sm border">
                                <p class="mb-1 small"><strong><?= htmlspecialchars($log['user_name']) ?></strong> <?= htmlspecialchars($log['details']) ?></p>
                                <small class="text-muted d-block" style="font-size: 0.7rem;"><?= date('d/m/Y à H:i', strtotime($log['created_at'])) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal fade" id="createTaskModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-card-checklist text-primary" viewBox="0 0 16 16">
                            <path d="M14.5 3a.5.5 0 0 1 .5.5v9a.5.5 0 0 1-.5.5h-13a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h13zm-13-1A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h13a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 14.5 2h-13z" />
                            <path d="M7 5.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm-1.496-.854a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 1 1 .708-.708l.146.147 1.146-1.147a.5.5 0 0 1 .708 0zM7 9.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5zm-1.496-.854a.5.5 0 0 1 0 .708l-1.5 1.5a.5.5 0 0 1-.708 0l-.5-.5a.5.5 0 0 1 .708-.708l.146.147 1.146-1.147a.5.5 0 0 1 .708 0z" />
                        </svg>
                        Nouvelle tâche
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body px-4 pt-4 pb-2">
                        <label class="form-label fw-semibold small text-muted text-uppercase">Titre de la tâche</label>
                        <input type="text" name="name" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" placeholder="Ex: Rédiger le rapport..." required>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Description <span class="fw-normal text-lowercase opacity-75">(Optionnel)</span></label>
                        <textarea name="description" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" rows="3" placeholder="Détails supplémentaires..."></textarea>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Échéance <span class="fw-normal text-lowercase opacity-75">(Optionnel)</span></label>
                        <input type="date" name="deadline" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3">

                        <div class="row">
                            <div class="col-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Statut</label>
                                <select name="status_id" class="form-select bg-light border-0 py-2 rounded-3">
                                    <option value="1">⚪ À faire</option>
                                    <option value="2">🔵 En cours</option>
                                    <option value="4">🟣 En test</option>
                                    <option value="3">🟢 Terminé</option>
                                    <option value="5">🔴 Bloqué</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Priorité</label>
                                <select name="priority_id" class="form-select bg-light border-0 py-2 rounded-3">
                                    <option value="1">⚪ Minimum</option>
                                    <option value="2">🔵 Moyen</option>
                                    <option value="3">🟠 Important</option>
                                    <option value="4">🔴 Urgent</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2 border-0">
                        <div class="d-flex w-100 gap-2 flex-nowrap">
                            <button type="button" class="btn btn-light text-secondary w-50 rounded-3 fw-medium m-0" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="create_task" class="btn btn-dark w-50 rounded-3 fw-medium m-0">Créer la tâche</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="editTaskModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-pencil-square text-secondary" viewBox="0 0 16 16">
                            <path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z" />
                            <path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5v11z" />
                        </svg>
                        Modifier la tâche
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body px-4 pt-4 pb-2">
                        <input type="hidden" name="task_id" id="edit_task_id">

                        <label class="form-label fw-semibold small text-muted text-uppercase">Titre de la tâche</label>
                        <input type="text" name="name" id="edit_task_name" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" required>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Description</label>
                        <textarea name="description" id="edit_task_desc" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3" rows="3"></textarea>

                        <label class="form-label fw-semibold small text-muted text-uppercase">Échéance <span class="fw-normal text-lowercase opacity-75">(Optionnel)</span></label>
                        <input type="date" name="deadline" id="edit_task_deadline" class="form-control bg-light border-0 mb-4 px-3 py-2 rounded-3">

                        <div class="row">
                            <div class="col-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Statut</label>
                                <select name="status_id" id="edit_task_status_id" class="form-select bg-light border-0 py-2 rounded-3">
                                    <option value="1">⚪ À faire</option>
                                    <option value="2">🔵 En cours</option>
                                    <option value="4">🟣 En test</option>
                                    <option value="3">🟢 Terminé</option>
                                    <option value="5">🔴 Bloqué</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small text-muted text-uppercase">Priorité</label>
                                <select name="priority_id" id="edit_task_priority_id" class="form-select bg-light border-0 py-2 rounded-3">
                                    <option value="1">⚪ Minimum</option>
                                    <option value="2">🔵 Moyen</option>
                                    <option value="3">🟠 Important</option>
                                    <option value="4">🔴 Urgent</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2 border-0">
                        <div class="d-flex w-100 gap-2 flex-nowrap">
                            <button type="button" class="btn btn-light text-secondary w-50 rounded-3 fw-medium m-0" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="update_task" class="btn btn-dark w-50 rounded-3 fw-medium m-0">Enregistrer</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addMemberModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content shadow-lg border-0 rounded-4">
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-person-plus-fill text-warning" viewBox="0 0 16 16">
                            <path d="M1 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1H1zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z" />
                            <path fill-rule="evenodd" d="M13.5 5a.5.5 0 0 1 .5.5V7h1.5a.5.5 0 0 1 0 1H14v1.5a.5.5 0 0 1-1 0V8h-1.5a.5.5 0 0 1 0-1H13V5.5a.5.5 0 0 1 .5-.5z" />
                        </svg>
                        Inviter un collaborateur
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body px-4 pt-4 pb-2">
                        <label class="form-label fw-semibold small text-muted text-uppercase">Adresse Email</label>
                        <input type="email" name="email" class="form-control bg-light border-0 px-3 py-2 rounded-3" placeholder="exemple@mail.com" required>
                    </div>
                    <div class="modal-footer border-top-0 px-4 pb-4 pt-2 border-0">
                        <div class="d-flex w-100 gap-2 flex-nowrap">
                            <button type="button" class="btn btn-light text-secondary w-50 rounded-3 fw-medium m-0" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="add_member" class="btn btn-dark w-50 rounded-3 fw-medium m-0">Envoyer l'invitation</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="deliverablesTaskModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-fullscreen-sm-down">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-bottom-0 pt-4 px-4 pb-0">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" class="bi bi-paperclip text-success" viewBox="0 0 16 16">
                            <path d="M4.5 3a2.5 2.5 0 0 1 5 0v9a1.5 1.5 0 0 1-3 0V5a.5.5 0 0 1 1 0v7a.5.5 0 0 0 1 0V3a1.5 1.5 0 1 0-3 0v9a2.5 2.5 0 0 0 5 0V5a.5.5 0 0 1 1 0v7a3.5 3.5 0 1 1-7 0V3z" />
                        </svg>
                        Livrables - <span id="deliverablesTaskName" class="text-dark ms-1"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body px-4 py-4">
                    <h6 class="fw-bold mb-3 small text-muted text-uppercase">Documents actuels</h6>

                    <ul id="deliverablesList" class="list-unstyled mb-4">
                    </ul>

                    <h6 class="fw-bold mb-3 small text-muted text-uppercase border-top pt-4">Joindre un nouveau document</h6>
                    <form method="POST" enctype="multipart/form-data" class="bg-light p-4 rounded-4 border-0">
                        <input type="hidden" name="task_id" id="deliverable_task_id">
                        <div class="mb-3">
                            <input type="file" name="deliverable_file" class="form-control bg-white border-0 px-3 py-2 rounded-3 shadow-sm" required>
                            <small class="text-muted mt-2 d-block px-1">Taille max autorisée : 10 MB (PDF, PNG, JPG, DOCX...)</small>
                        </div>
                        <button type="submit" name="upload_task_deliverable" class="btn btn-dark w-100 rounded-3 py-2 fw-medium shadow-sm">Importer le document</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <form method="POST" id="renameTaskForm" style="display:none;">
        <input type="hidden" name="deliverable_id" id="rename_task_deliverable_id">
        <input type="hidden" name="new_file_name" id="rename_task_new_file_name">
        <input type="hidden" name="rename_task_deliverable" value="1">
    </form>

    <div>
        <?php include 'footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('showCreateTask').onclick = () => new bootstrap.Modal('#createTaskModal').show();
        const addMemberBtn = document.getElementById('showAddMember');
        if (addMemberBtn) addMemberBtn.onclick = () => new bootstrap.Modal('#addMemberModal').show();

        const saveToast = new bootstrap.Toast(document.getElementById('saveToast'));
        const projectId = <?= $project_id ?>;

        const btnViewTable = document.getElementById('btn-view-table');
        const btnViewKanban = document.getElementById('btn-view-kanban');
        const viewTable = document.getElementById('view-table');
        const viewKanban = document.getElementById('view-kanban');
        const tableFilters = document.getElementById('table-filters');
        const searchInput = document.getElementById('searchInput');

        function setView(view) {
            localStorage.setItem('unify_task_view', view);
            if (view === 'kanban') {
                viewKanban.classList.remove('d-none');
                viewTable.classList.add('d-none');
                tableFilters.classList.add('d-none');
                if (searchInput) searchInput.classList.add('d-none');

                btnViewKanban.classList.replace('btn-light', 'btn-dark');
                btnViewKanban.classList.remove('text-muted');
                btnViewTable.classList.replace('btn-dark', 'btn-light');
                btnViewTable.classList.add('text-muted');
            } else {
                viewTable.classList.remove('d-none');
                tableFilters.classList.remove('d-none');
                viewKanban.classList.add('d-none');
                if (searchInput) searchInput.classList.remove('d-none');

                btnViewTable.classList.replace('btn-light', 'btn-dark');
                btnViewTable.classList.remove('text-muted');
                btnViewKanban.classList.replace('btn-dark', 'btn-light');
                btnViewKanban.classList.add('text-muted');
            }
        }

        btnViewTable.addEventListener('click', () => setView('table'));
        btnViewKanban.addEventListener('click', () => setView('kanban'));

        document.addEventListener('DOMContentLoaded', () => {
            const savedView = localStorage.getItem('unify_task_view') || 'table';
            setView(savedView);
        });

        document.querySelectorAll('.task-input').forEach(input => {
            input.addEventListener('change', function() {
                saveData(this.closest('tr').dataset.taskId, this.dataset.field, this.value);
            });
        });

        function saveData(taskId, field, value) {
            const formData = new FormData();
            formData.append('ajax_update', '1');
            formData.append('task_id', taskId);
            formData.append('field', field);
            formData.append('value', value);

            fetch('task.php?project_id=' + projectId, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') saveToast.show();
                })
                .catch(error => console.error('Error:', error));
        }

        // --- GESTION DU REDIMENSIONNEMENT DES COLONNES ---
        const table = document.querySelector('.table-mobile-responsive');
        if (table) {
            const cols = table.querySelectorAll('thead th');
            cols.forEach((th, index) => {
                if (index === cols.length - 1) return; // Pas de redimensionnement sur la colonne "Actions"

                th.style.position = 'relative';
                const resizer = document.createElement('div');
                resizer.classList.add('resizer');
                th.appendChild(resizer);

                let startX, startWidth;

                // 1. Glisser pour redimensionner (Drag)
                resizer.addEventListener('mousedown', function(e) {
                    startX = e.pageX;
                    startWidth = th.offsetWidth;
                    document.documentElement.classList.add('resizing');

                    const onMouseMove = (e) => {
                        const newWidth = startWidth + (e.pageX - startX);
                        th.style.width = newWidth + 'px';
                        th.style.minWidth = newWidth + 'px';
                        th.style.maxWidth = newWidth + 'px';
                    };

                    const onMouseUp = () => {
                        document.documentElement.classList.remove('resizing');
                        document.removeEventListener('mousemove', onMouseMove);
                        document.removeEventListener('mouseup', onMouseUp);
                    };

                    document.addEventListener('mousemove', onMouseMove);
                    document.addEventListener('mouseup', onMouseUp);
                });

                // 2. Double-clic pour ajuster automatiquement (Auto-fit)
                resizer.addEventListener('dblclick', function(e) {
                    let maxWidth = 0;

                    const span = document.createElement('span');
                    span.style.position = 'absolute';
                    span.style.visibility = 'hidden';
                    span.style.whiteSpace = 'pre';
                    document.body.appendChild(span);

                    // Titre colonne
                    span.style.font = window.getComputedStyle(th).font;
                    span.textContent = th.textContent.trim();
                    maxWidth = Math.max(maxWidth, span.offsetWidth);

                    // Contenu
                    const rows = table.querySelectorAll('tbody tr:not(.empty-state-row)');
                    rows.forEach(row => {
                        const cell = row.children[index];
                        if (!cell) return;

                        let text = '';
                        const input = cell.querySelector('input[type="text"]');
                        const select = cell.querySelector('select');
                        const date = cell.querySelector('input[type="date"]');

                        if (input) text = input.value;
                        else if (select) text = select.options[select.selectedIndex].text;
                        else if (date) text = date.value || '12/12/2025';
                        else text = cell.textContent.trim();

                        const sourceElem = input || select || date || cell;
                        if (sourceElem) span.style.font = window.getComputedStyle(sourceElem).font;
                        span.textContent = text || ' ';
                        maxWidth = Math.max(maxWidth, span.offsetWidth);
                    });

                    document.body.removeChild(span);

                    const finalWidth = maxWidth + 50;
                    th.style.width = finalWidth + 'px';
                    th.style.minWidth = finalWidth + 'px';
                    th.style.maxWidth = finalWidth + 'px';
                });
            });
        }

        document.querySelectorAll('.kanban-edit-trigger').forEach(function(card) {
            card.addEventListener('click', function(e) {
                if (e.target.closest('.deliverableTaskBtn')) {
                    return;
                }
                document.getElementById('edit_task_id').value = card.dataset.id;
                document.getElementById('edit_task_name').value = card.dataset.name;
                document.getElementById('edit_task_desc').value = card.dataset.desc;
                document.getElementById('edit_task_deadline').value = card.dataset.deadline;
                document.getElementById('edit_task_status_id').value = card.dataset.status;
                document.getElementById('edit_task_priority_id').value = card.dataset.priority;
                new bootstrap.Modal(document.getElementById('editTaskModal')).show();
            });
        });

        document.querySelectorAll('.kanban-column-dropzone').forEach(column => {
            new Sortable(column, {
                group: 'kanban',
                animation: 150,
                ghostClass: 'kanban-card-ghost',
                onEnd: function(evt) {
                    const itemEl = evt.item;
                    const fromColumn = evt.from;
                    const toColumn = evt.to;
                    const taskId = itemEl.dataset.taskId;
                    const newStatusId = toColumn.dataset.statusId;

                    if (evt.from !== evt.to) {
                        saveData(taskId, 'status_id', newStatusId);
                        const tableSelect = document.querySelector(`tr[data-task-id="${taskId}"] select[data-field="status_id"]`);
                        if (tableSelect) {
                            tableSelect.value = newStatusId;
                        }
                        const fromBadge = fromColumn.closest('.kanban-col').querySelector('.kanban-count');
                        const toBadge = toColumn.closest('.kanban-col').querySelector('.kanban-count');
                        if (fromBadge) fromBadge.textContent = fromColumn.querySelectorAll('.kanban-card').length;
                        if (toBadge) toBadge.textContent = toColumn.querySelectorAll('.kanban-card').length;
                    }
                }
            });
        });

        function renameTaskDeliverable(id, oldName) {
            let newName = prompt("Nouveau nom du fichier :", oldName);
            if (newName && newName.trim() !== "" && newName !== oldName) {
                document.getElementById('rename_task_deliverable_id').value = id;
                document.getElementById('rename_task_new_file_name').value = newName.trim();
                document.getElementById('renameTaskForm').submit();
            }
        }

        document.querySelectorAll('.deliverableTaskBtn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.getElementById('deliverable_task_id').value = btn.dataset.id;
                document.getElementById('deliverablesTaskName').textContent = btn.dataset.name;

                const list = document.getElementById('deliverablesList');
                list.innerHTML = '';
                const deliverables = JSON.parse(btn.dataset.deliverables);

                if (deliverables.length === 0) {
                    list.innerHTML = '<li class="p-4 text-muted text-center bg-light rounded-4 border-0 small">Aucun document pour cette tâche.</li>';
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
                                    <button type="button" class="btn btn-sm btn-white bg-white shadow-sm border-0 rounded-3 text-secondary" title="Renommer" onclick="renameTaskDeliverable(${d.deliverable_id}, '${safeFileName}')">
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
                                        <button type="submit" name="delete_task_deliverable" class="btn btn-sm btn-white bg-white shadow-sm border-0 rounded-3 text-danger" title="Supprimer">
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
                new bootstrap.Modal(document.getElementById('deliverablesTaskModal')).show();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = document.querySelectorAll('.task-row');
                rows.forEach(row => {
                    const titleInput = row.querySelector('input[data-field="name"]');
                    const descInput = row.querySelector('input[data-field="description"]');
                    const title = titleInput ? titleInput.value.toLowerCase() : '';
                    const desc = descInput ? descInput.value.toLowerCase() : '';
                    if (title.includes(filter) || desc.includes(filter)) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }

        const scrollKey = 'unify_scroll_' + projectId;
        window.addEventListener('beforeunload', function() {
            sessionStorage.setItem(scrollKey, window.scrollY);
        });
        document.addEventListener('DOMContentLoaded', function() {
            const savedScroll = sessionStorage.getItem(scrollKey);
            if (savedScroll) {
                window.scrollTo(0, parseInt(savedScroll, 10));
                sessionStorage.removeItem(scrollKey);
            }
        });
    </script>
</body>

</html>
<?php
session_start();
// On inclut la configuration pour la connexion à la base de données
require_once '../includes/config.php';

// Vérifie que l'utilisateur est connecté et qu'il est administrateur
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../pages/connexion.php?error=unauthorized');
    exit();
}

// On inclut les fonctions PHP communes si besoin
if (!function_exists('sendNotification')) {
    require_once '../database/functions.php';
}

// ------------------- Gestion de la suppression d'un utilisateur -------------------
if (isset($_GET['delete_id']) && !empty($_GET['delete_id'])) {
    $user_id = intval($_GET['delete_id']);
    
    // Empêche un admin de se supprimer lui-même
    if ($user_id == $_SESSION['user_id']) {
        $delete_error = "Vous ne pouvez pas supprimer votre propre compte administrateur.";
    } else {
        try {
            $pdo->beginTransaction(); // Démarre une transaction pour garantir la cohérence des suppressions

            // Vérifie si l'utilisateur a des trajets à venir
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM trajets WHERE conducteur_id = ? AND date_depart > NOW()");
            $stmt->execute([$user_id]);
            $has_upcoming_trajets = $stmt->fetchColumn() > 0;

            // Vérifie si l'utilisateur a des réservations actives
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE passager_id = ? AND statut IN ('En attente', 'Confirmée')");
            $stmt->execute([$user_id]);
            $has_active_reservations = $stmt->fetchColumn() > 0;

            // Si l'utilisateur a des trajets ou réservations actifs, on bloque la suppression
            if ($has_upcoming_trajets || $has_active_reservations) {
                $delete_error = "Impossible de supprimer cet utilisateur car il a des trajets ou des réservations actifs.";
            } else {
                // On récupère les infos de l'utilisateur pour afficher un message après suppression
                $stmt = $pdo->prepare("SELECT nom, prenom FROM utilisateurs WHERE id = ?");
                $stmt->execute([$user_id]);
                $user_info = $stmt->fetch(PDO::FETCH_ASSOC);

                // Suppression des réservations où il est passager
                $stmt = $pdo->prepare("DELETE FROM reservations WHERE passager_id = ?");
                $stmt->execute([$user_id]);

                // Suppression des trajets où il est conducteur
                $stmt = $pdo->prepare("DELETE FROM trajets WHERE conducteur_id = ?");
                $stmt->execute([$user_id]);

                // Suppression des messages où il est expéditeur ou destinataire
                $stmt = $pdo->prepare("DELETE FROM messages WHERE expediteur_id = ? OR destinataire_id = ?");
                $stmt->execute([$user_id, $user_id]);

                // Suppression de l'utilisateur
                $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
                $stmt->execute([$user_id]);

                $pdo->commit(); // Valide toutes les suppressions
                $delete_success = "L'utilisateur " . htmlspecialchars($user_info['prenom'] . ' ' . $user_info['nom']) . " a été supprimé avec succès.";
            }
        } catch (PDOException $e) {
            $pdo->rollBack(); // Annule tout en cas d'erreur
            $delete_error = "Erreur lors de la suppression : " . $e->getMessage();
        }
    }
}

// ------------------- Gestion de l'activation/désactivation d'un utilisateur -------------------
if (isset($_GET['toggle_status']) && !empty($_GET['toggle_status'])) {
    $user_id = intval($_GET['toggle_status']);
    $new_status = $_GET['status'] === '1' ? 1 : 0;

    // Empêche un admin de désactiver son propre compte
    if ($user_id == $_SESSION['user_id']) {
        $status_error = "Vous ne pouvez pas modifier le statut de votre propre compte.";
    } else {
        try {
            // Met à jour le statut (actif/inactif) de l'utilisateur
            $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = ? WHERE id = ?");
            $stmt->execute([$new_status, $user_id]);

            $status_type = $new_status == 1 ? "activé" : "désactivé";
            $status_success = "L'utilisateur a été $status_type avec succès.";
        } catch (PDOException $e) {
            $status_error = "Erreur lors de la modification du statut : " . $e->getMessage();
        }
    }
}

// ------------------- Statistiques globales sur les utilisateurs -------------------
$stats_queries = [
    'total' => "SELECT COUNT(*) as total FROM utilisateurs",
    'actifs' => "SELECT COUNT(*) as total FROM utilisateurs WHERE actif = 1",
    'inactifs' => "SELECT COUNT(*) as total FROM utilisateurs WHERE actif = 0",
    'admins' => "SELECT COUNT(*) as total FROM utilisateurs WHERE is_admin = 1"
];

$stats = [];
foreach ($stats_queries as $key => $query) {
    $stmt = $pdo->query($query);
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// ------------------- Statistiques des inscriptions par mois (pour le graphique) -------------------
try {
    $stmt = $pdo->query("SELECT CONCAT(YEAR(date_inscription), '-', LPAD(MONTH(date_inscription), 2, '0')) as mois, COUNT(*) as count 
                         FROM utilisateurs 
                         GROUP BY YEAR(date_inscription), MONTH(date_inscription) 
                         ORDER BY YEAR(date_inscription) DESC, MONTH(date_inscription) DESC 
                         LIMIT 12");
    $inscriptions_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $inscriptions_par_mois = [];
}

// ------------------- Gestion des filtres et recherche utilisateurs -------------------
$where_conditions = [];
$params = [];

// Filtre par statut (actif/inactif)
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
if ($status_filter !== '') {
    $where_conditions[] = "u.actif = ?";
    $params[] = $status_filter;
}

// Filtre par rôle (admin ou non)
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
if ($role_filter !== '') {
    $where_conditions[] = "u.is_admin = ?";
    $params[] = $role_filter;
}

// Filtre par recherche texte (nom, prénom, email)
$search_filter = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($search_filter)) {
    $where_conditions[] = "(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search_filter%";
    $params[] = "%$search_filter%";
    $params[] = "%$search_filter%";
}

// Filtre par date d'inscription (depuis)
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
if (!empty($date_from)) {
    $where_conditions[] = "u.date_inscription >= ?";
    $params[] = $date_from . ' 00:00:00';
}

// Filtre par date d'inscription (jusqu'à)
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
if (!empty($date_to)) {
    $where_conditions[] = "u.date_inscription <= ?";
    $params[] = $date_to . ' 23:59:59';
}

// ------------------- Construction de la requête SQL principale -------------------
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM trajets WHERE conducteur_id = u.id) as nombre_trajets,
        (SELECT COUNT(*) FROM reservations WHERE passager_id = u.id) as nombre_reservations
        FROM utilisateurs u";

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

// Gestion du tri (par défaut : date d'inscription décroissante)
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_inscription';
$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';
$valid_sort_fields = ['id', 'nom', 'prenom', 'email', 'date_inscription', 'actif', 'is_admin'];
if (!in_array($sort, $valid_sort_fields)) {
    $sort = 'date_inscription';
}
$sql .= " ORDER BY u.$sort $order";

// ------------------- Pagination -------------------
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Compte le nombre total d'utilisateurs pour la pagination
$sql_count = "SELECT COUNT(*) FROM utilisateurs u";
if (!empty($where_conditions)) {
    $sql_count .= " WHERE " . implode(" AND ", $where_conditions);
}
try {
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($params);
    $total_records = $stmt_count->fetchColumn();
    $total_pages = ceil($total_records / $records_per_page);
} catch (PDOException $e) {
    $total_pages = 1;
}

// Ajoute la limite pour la pagination à la requête principale
$sql .= " LIMIT $offset, $records_per_page";

// Exécute la requête pour récupérer les utilisateurs à afficher
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ------------------- Fonction pour compléter les données mensuelles du graphique -------------------
function completeMonthlyData($data, $months = 12) {
    $complete_data = [];
    $now = new DateTime();
    for ($i = $months - 1; $i >= 0; $i--) {
        $date = clone $now;
        $date->modify("-$i months");
        $month_key = $date->format('Y-m');
        $month_label = $date->format('M Y');
        $complete_data[$month_key] = [
            'month' => $month_label,
            'count' => 0
        ];
    }
    foreach ($data as $item) {
        $month_key = $item['mois'];
        if (isset($complete_data[$month_key])) {
            $complete_data[$month_key]['count'] = (int)$item['count'];
        }
    }
    return array_values($complete_data);
}
$data_inscriptions_mois = completeMonthlyData(array_reverse($inscriptions_par_mois));

// ------------------- Fonction utilitaire pour la pagination (garde les filtres actifs) -------------------
function generatePaginationQueryString() {
    $params = $_GET;
    unset($params['page']);
    if (empty($params)) {
        return '';
    }
    return '&' . http_build_query($params);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Admin | Covoiturage</title>
    
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <div class="d-flex">
        <?php include_once '../includes/sidebar_admin.php'; ?>

        <div class="main-content">
            <div class="container-fluid px-4">
                <h1 class="mt-4"><i class="fas fa-users me-2"></i>Gestion des utilisateurs</h1>
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item active">Utilisateurs</li>
                </ol>

                <!-- Messages -->
                <?php if (isset($delete_success) && !empty($delete_success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?= $delete_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($delete_error) && !empty($delete_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i> <?= $delete_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($status_success) && !empty($status_success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?= $status_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($status_error) && !empty($status_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i> <?= $status_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistiques -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-primary text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= number_format($stats['total'], 0, ',', ' '); ?></h3>
                                        <div>Utilisateurs inscrits</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-users fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-success text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= number_format($stats['actifs'], 0, ',', ' '); ?></h3>
                                        <div>Utilisateurs actifs</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-user-check fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-danger text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= number_format($stats['inactifs'], 0, ',', ' '); ?></h3>
                                        <div>Utilisateurs inactifs</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-user-slash fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-info text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= number_format($stats['admins'], 0, ',', ' '); ?></h3>
                                        <div>Administrateurs</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-user-shield fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Graphique -->
                <div class="row mb-4">
                    <div class="col-xl-12">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-user-plus me-2"></i>Inscriptions par mois</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="inscriptionsParMoisChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtres -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="mb-0"><i class="fas fa-filter me-2"></i>Filtrer les utilisateurs</h2>
                    </div>
                    <div class="card-body">
                        <form class="filter-form" method="GET" action="">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label for="search">Recherche</label>
                                        <input type="text" id="search" name="search" class="form-control" placeholder="Nom, prénom ou email" value="<?php echo htmlspecialchars($search_filter); ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label for="status">Statut</label>
                                        <select id="status" name="status" class="form-control">
                                            <option value="">Tous les statuts</option>
                                            <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Actif</option>
                                            <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Inactif</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label for="role">Rôle</label>
                                        <select id="role" name="role" class="form-control">
                                            <option value="">Tous les rôles</option>
                                            <option value="1" <?php echo $role_filter === '1' ? 'selected' : ''; ?>>Administrateur</option>
                                            <option value="0" <?php echo $role_filter === '0' ? 'selected' : ''; ?>>Utilisateur</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label for="date_from">Date d'inscription (depuis)</label>
                                        <input type="date" id="date_from" name="date_from" class="form-control date-picker" value="<?php echo htmlspecialchars($date_from); ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label for="date_to">Date d'inscription (jusqu'à)</label>
                                        <input type="date" id="date_to" name="date_to" class="form-control date-picker" value="<?php echo htmlspecialchars($date_to); ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label for="sort">Trier par</label>
                                        <select id="sort" name="sort" class="form-control">
                                            <option value="date_inscription" <?php echo $sort === 'date_inscription' ? 'selected' : ''; ?>>Date d'inscription</option>
                                            <option value="nom" <?php echo $sort === 'nom' ? 'selected' : ''; ?>>Nom</option>
                                            <option value="prenom" <?php echo $sort === 'prenom' ? 'selected' : ''; ?>>Prénom</option>
                                            <option value="email" <?php echo $sort === 'email' ? 'selected' : ''; ?>>Email</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group mb-3">
                                        <label for="order">Ordre</label>
                                        <select id="order" name="order" class="form-control">
                                            <option value="desc" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Décroissant</option>
                                            <option value="asc" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Croissant</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3 align-self-end">
                                    <div class="form-group mb-3">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="fas fa-filter me-2"></i>Filtrer
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Liste des utilisateurs -->
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h2 class="mb-0"><i class="fas fa-list me-2"></i>Liste des utilisateurs (<?php echo $total_records; ?>)</h2>
                            <a href="../pages/inscription.php?admin=1" class="btn btn-primary">
                                <i class="fas fa-user-plus me-2"></i>Ajouter un utilisateur
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($users)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>Aucun utilisateur trouvé.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Nom</th>
                                            <th>Prénom</th>
                                            <th>Email</th>
                                            <th>Date d'inscription</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                            <tr>
                                                <td><?php echo $user['id']; ?></td>
                                                <td><?php echo htmlspecialchars($user['nom'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($user['prenom'] ?? ''); ?></td>
                                                <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                                                <td><?php echo (new DateTime($user['date_inscription']))->format('d/m/Y H:i'); ?></td>
                                                <td>
                                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                                        <span class="badge bg-<?php echo $user['actif'] ? 'success' : 'danger'; ?>">
                                                            <?php echo $user['actif'] ? 'Actif' : 'Inactif'; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input" type="checkbox" role="switch" id="status_<?php echo $user['id']; ?>" 
                                                                   <?php echo $user['actif'] ? 'checked' : ''; ?> 
                                                                   onchange="toggleUserStatus(<?php echo $user['id']; ?>, this.checked)">
                                                            <label class="form-check-label" for="status_<?php echo $user['id']; ?>">
                                                                <?php echo $user['actif'] ? 'Actif' : 'Inactif'; ?>
                                                            </label>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if ($user['is_admin']): ?>
                                                        <span class="badge bg-info">Admin</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#modalUserDetails"
                                                                data-user-id="<?php echo $user['id']; ?>"
                                                                data-user-nom="<?php echo htmlspecialchars($user['nom'] ?? ''); ?>"
                                                                data-user-prenom="<?php echo htmlspecialchars($user['prenom'] ?? ''); ?>"
                                                                data-user-email="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                                                data-user-trajets="<?php echo $user['nombre_trajets']; ?>"
                                                                data-user-reservations="<?php echo $user['nombre_reservations']; ?>"
                                                                data-user-date="<?php echo (new DateTime($user['date_inscription']))->format('d/m/Y H:i'); ?>">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <a href="../pages/modifier_utilisateur.php?id=<?php echo $user['id']; ?>&admin=1" class="btn btn-sm btn-warning">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#modalSuppression"
                                                                    data-user-id="<?php echo $user['id']; ?>"
                                                                    data-user-nom="<?php echo htmlspecialchars(($user['prenom'] ?? '') . ' ' . ($user['nom'] ?? '')); ?>">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <a href="mailto:<?php echo htmlspecialchars($user['email'] ?? ''); ?>" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-envelope"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Pagination -->
                            <?php if ($total_pages > 1): ?>
                                <nav aria-label="Pagination" class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=1<?php echo generatePaginationQueryString(); ?>">
                                                    <i class="fas fa-angle-double-left"></i>
                                                </a>
                                            </li>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?php echo $page - 1; ?><?php echo generatePaginationQueryString(); ?>">
                                                    <i class="fas fa-angle-left"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                        
                                        <?php
                                        $start_page = max(1, $page - 2);
                                        $end_page = min($total_pages, $start_page + 4);
                                        if ($end_page - $start_page < 4) {
                                            $start_page = max(1, $end_page - 4);
                                        }
                                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                                            <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                                <a class="page-link" href="?page=<?php echo $i; ?><?php echo generatePaginationQueryString(); ?>">
                                                    <?php echo $i; ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>
                                        
                                        <?php if ($page < $total_pages): ?>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?php echo $page + 1; ?><?php echo generatePaginationQueryString(); ?>">
                                                    <i class="fas fa-angle-right"></i>
                                                </a>
                                            </li>
                                            <li class="page-item">
                                                <a class="page-link" href="?page=<?php echo $total_pages; ?><?php echo generatePaginationQueryString(); ?>">
                                                    <i class="fas fa-angle-double-right"></i>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div class="modal fade" id="modalSuppression" tabindex="-1" aria-labelledby="modalSuppressionLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalSuppressionLabel"><i class="fas fa-trash-alt me-2"></i>Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer cet utilisateur ?</p>
                    <p><strong id="user-details"></strong></p>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Cette action supprimera également tous les trajets, réservations et messages associés.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a id="btn-confirmer-suppression" href="#" class="btn btn-danger">Supprimer</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal détails utilisateur -->
    <div class="modal fade" id="modalUserDetails" tabindex="-1" aria-labelledby="modalUserDetailsLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalUserDetailsLabel">Détails de l'utilisateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modalUserDetailsContent">
                    <p><strong>ID :</strong> <span id="user-id"></span></p>
                    <p><strong>Nom :</strong> <span id="user-nom"></span></p>
                    <p><strong>Prénom :</strong> <span id="user-prenom"></span></p>
                    <p><strong>Email :</strong> <span id="user-email"></span></p>
                    <p><strong>Nombre de trajets :</strong> <span id="user-trajets"></span></p>
                    <p><strong>Nombre de réservations :</strong> <span id="user-reservations"></span></p>
                    <p><strong>Date d'inscription :</strong> <span id="user-date"></span></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/fr.js"></script>
    <script>
        // Initialiser Flatpickr
        flatpickr(".date-picker", {
            dateFormat: "Y-m-d",
            locale: "fr"
        });

        // Gestion du modal de suppression
        const deleteModal = document.getElementById('modalSuppression');
        const userDetailsSpan = document.getElementById('user-details');
        const confirmDeleteLink = document.getElementById('btn-confirmer-suppression');

        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const userId = button.getAttribute('data-user-id');
            const userNom = button.getAttribute('data-user-nom');

            userDetailsSpan.textContent = `${userNom} (ID: ${userId})`;
            confirmDeleteLink.href = `?delete_id=${userId}${generatePaginationQueryString()}`;
        });

        // Gestion du modal de détails utilisateur
        const userDetailsModal = document.getElementById('modalUserDetails');
        userDetailsModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const userId = button.getAttribute('data-user-id');
            const userNom = button.getAttribute('data-user-nom');
            const userPrenom = button.getAttribute('data-user-prenom');
            const userEmail = button.getAttribute('data-user-email');
            const userTrajets = button.getAttribute('data-user-trajets');
            const userReservations = button.getAttribute('data-user-reservations');
            const userDate = button.getAttribute('data-user-date');

            document.getElementById('user-id').textContent = userId;
            document.getElementById('user-nom').textContent = userNom;
            document.getElementById('user-prenom').textContent = userPrenom;
            document.getElementById('user-email').textContent = userEmail;
            document.getElementById('user-trajets').textContent = userTrajets;
            document.getElementById('user-reservations').textContent = userReservations;
            document.getElementById('user-date').textContent = userDate;
        });

        // Fonction pour gérer l'activation/désactivation
        function toggleUserStatus(userId, isActive) {
            window.location.href = `?toggle_status=${userId}&status=${isActive ? '1' : '0'}${generatePaginationQueryString()}`;
        }

        // Fonction pour générer la query string pour la pagination
        function generatePaginationQueryString() {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.delete('delete_id');
            urlParams.delete('toggle_status');
            urlParams.delete('status');
            
            const queryString = urlParams.toString();
            return queryString ? '&' + queryString : '';
        }

        // Gestion du sidebar
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.querySelector('.sidebar-toggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    document.querySelector('.sidebar').classList.toggle('collapsed');
                    document.querySelector('.main-content').classList.toggle('expanded');
                });
            }

            // Initialisation du graphique
            const canvas = document.getElementById('inscriptionsParMoisChart');
            if (!canvas) {
                console.error('Canvas element not found');
                return;
            }

            const labels = <?= json_encode(array_column($data_inscriptions_mois, 'month'), JSON_HEX_QUOT | JSON_HEX_TAG); ?>;
            const data = <?= json_encode(array_column($data_inscriptions_mois, 'count'), JSON_HEX_QUOT | JSON_HEX_TAG); ?>;
            console.log('Chart Labels:', labels);
            console.log('Chart Data:', data);

            const chartColors = ['rgba(61, 90, 254, 0.7)'];
            const commonOptions = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            padding: 15
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0,0,0,0.7)',
                        padding: 10,
                        titleFont: { size: 14 },
                        bodyFont: { size: 13 }
                    }
                }
            };

            try {
                const inscriptionsParMoisChart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Nouveaux utilisateurs',
                            data: data,
                            backgroundColor: chartColors[0],
                            borderColor: chartColors[0].replace('0.7', '1'),
                            borderWidth: 2,
                            tension: 0.3,
                            fill: true
                        }]
                    },
                    options: {
                        ...commonOptions,
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { drawBorder: false },
                                title: { display: true, text: 'Nombre d\'inscriptions' }
                            },
                            x: {
                                grid: { display: false },
                                title: { display: true, text: 'Mois' }
                            }
                        }
                    }
                });
            } catch (error) {
                console.error('Error initializing chart:', error);
            }
        });
    </script>
    <style>
        .card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        #inscriptionsParMoisChart {
            width: 100%;
            max-height: 400px;
        }
        @media (max-width: 768px) {
            #inscriptionsParMoisChart {
                max-height: 300px;
            }
        }
    </style>
</body>
</html>
<?php
session_start();
// On inclut la configuration pour la connexion à la base de données
require_once '../includes/config.php';

// Fonction utilitaire pour garder les filtres lors de la pagination
function generatePaginationQueryString() {
    $params = $_GET;
    unset($params['page']); // On enlève le paramètre page pour éviter les doublons
    if (empty($params)) {
        return '';
    }
    return '&' . http_build_query($params);
}

// On inclut les fonctions PHP communes si besoin
if (!function_exists('sendNotification')) {
    require_once '../database/functions.php';
}

// Vérifie que l'utilisateur est connecté ET qu'il est administrateur
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../pages/connexion.php?error=unauthorized');
    exit();
}

// Initialisation des variables pour les messages d'erreur ou de succès
$delete_error = '';
$delete_success = '';

// Gestion de la suppression d'un trajet
if (isset($_GET['delete_id']) && !empty($_GET['delete_id'])) {
    $trajet_id = intval($_GET['delete_id']);
    try {
        // On vérifie d'abord s'il existe des réservations pour ce trajet
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE trajet_id = ?");
        $stmt->execute([$trajet_id]);
        $reservationCount = $stmt->fetchColumn();

        if ($reservationCount > 0) {
            // Si le trajet a des réservations, on empêche la suppression
            $delete_error = "Impossible de supprimer ce trajet car il possède des réservations. Supprimez d'abord les réservations associées.";
        } else {
            // Sinon, on supprime le trajet
            $stmt = $pdo->prepare("DELETE FROM trajets WHERE id_trajet = ?");
            $stmt->execute([$trajet_id]);
            $delete_success = "Trajet supprimé avec succès.";
        }
    } catch (PDOException $e) {
        $delete_error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// ------------------- Gestion des filtres de recherche -------------------
$where_conditions = [];
$params = [];

// On récupère les valeurs des filtres depuis l'URL (GET)
$ville_depart_filter = isset($_GET['departure']) ? htmlspecialchars($_GET['departure']) : '';
$ville_arrivee_filter = isset($_GET['arrival']) ? htmlspecialchars($_GET['arrival']) : '';
$conducteur_filter = isset($_GET['driver']) ? htmlspecialchars($_GET['driver']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$driver_filter = isset($_GET['driver']) ? trim($_GET['driver']) : '';
$departure_filter = isset($_GET['departure']) ? trim($_GET['departure']) : '';
$arrival_filter = isset($_GET['arrival']) ? trim($_GET['arrival']) : '';

// Filtre par statut du trajet (ex : En cours, Terminé, Annulé)
if ($status_filter !== '') {
    $where_conditions[] = "t.statut = ?";
    $params[] = $status_filter;
}

// Filtre par conducteur (nom ou prénom)
if (!empty($driver_filter)) {
    $where_conditions[] = "(u.nom LIKE ? OR u.prenom LIKE ?)";
    $params[] = "%$driver_filter%";
    $params[] = "%$driver_filter%";
}

// Filtre par ville de départ
if (!empty($departure_filter)) {
    $where_conditions[] = "t.ville_depart LIKE ?";
    $params[] = "%$departure_filter%";
}

// Filtre par ville d'arrivée
if (!empty($arrival_filter)) {
    $where_conditions[] = "t.ville_arrivee LIKE ?";
    $params[] = "%$arrival_filter%";
}

// Filtre par date de départ (à partir de)
if (!empty($date_from)) {
    $where_conditions[] = "t.date_depart >= ?";
    $params[] = $date_from;
}

// Filtre par date de départ (jusqu'à)
if (!empty($date_to)) {
    $where_conditions[] = "t.date_depart <= ?";
    $params[] = $date_to;
}

// ------------------- Construction de la requête SQL principale -------------------
$sql = "SELECT t.*, u.nom AS conducteur_nom, u.prenom AS conducteur_prenom, u.email AS conducteur_email, 
        (SELECT COUNT(*) FROM reservations r WHERE r.trajet_id = t.id_trajet) as nb_reservations 
        FROM trajets t 
        LEFT JOIN utilisateurs u ON t.conducteur_id = u.id";

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

// Gestion du tri (par défaut : date de départ décroissante)
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_depart';
$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';
$sql .= " ORDER BY t.$sort $order";

// ------------------- Pagination -------------------
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// On compte le nombre total de trajets pour la pagination
$stmt_count = $pdo->prepare("SELECT COUNT(*) FROM (" . $sql . ") as counted");
$stmt_count->execute($params);
$total_records = $stmt_count->fetchColumn();
$total_pages = ceil($total_records / $records_per_page);

// On ajoute la limite pour la pagination à la requête principale
$sql .= " LIMIT $offset, $records_per_page";

// On exécute la requête pour récupérer les trajets à afficher
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trajets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ------------------- Statistiques pour les cartes du haut -------------------
$stmt = $pdo->query("SELECT COUNT(*) as total FROM trajets");
$total_trajets = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM trajets WHERE statut = 'À venir'");
$trajets_a_venir = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM trajets WHERE statut = 'En cours'");
$trajets_en_cours = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM trajets WHERE statut = 'Terminé'");
$trajets_termines = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM trajets WHERE statut = 'Annulé'");
$trajets_annules = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Variable pour contrôler l'état de la sidebar (affichée ou cachée)
$sidebar_hidden = isset($_COOKIE['sidebar_hidden']) ? $_COOKIE['sidebar_hidden'] : 'false';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Trajets - Admin | Covoiturage</title>
    
    <!-- Liens vers les feuilles de style et librairies externes -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>

<body>
    <div class="d-flex">
        <!-- Barre latérale d'administration -->
        <?php include_once '../includes/sidebar_admin.php'; ?>

        <div class="main-content">
            <div class="container-fluid px-4">
                <h1 class="mt-4"><i class="fas fa-route me-2"></i>Gestion des Trajets</h1>
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                    <li class="breadcrumb-item active">Gestion des trajets</li>
                </ol>

                <!-- Affichage des messages de succès ou d'erreur -->
                <?php if (isset($delete_success) && !empty($delete_success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= $delete_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($delete_error) && !empty($delete_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $delete_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Cartes de statistiques principales (total, en cours, terminés, annulés) -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-primary text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $total_trajets; ?></h3>
                                        <div>Total des trajets</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-route fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_trajets.php">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-warning text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $trajets_en_cours; ?></h3>
                                        <div>En cours</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-car fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_trajets.php?status=En+cours">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-success text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $trajets_termines; ?></h3>
                                        <div>Terminés</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-check-circle fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_trajets.php?status=Terminé">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-danger text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $trajets_annules; ?></h3>
                                        <div>Annulés</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-times-circle fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_trajets.php?status=Annulé">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            
                <!-- Filtres de recherche et tri -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="mb-0"><i class="fas fa-filter me-2"></i>Filtrer les trajets</h2>
                    </div>
                    <div class="card-body">
                        <form class="row g-3" method="GET" action="">
                            <?php if (isset($conducteur_id) && $conducteur_id > 0): ?>
                                <input type="hidden" name="conducteur_id" value="<?php echo $conducteur_id; ?>">
                            <?php endif; ?>
                            
                            <div class="col-md-3">
                                <label for="status" class="form-label">Statut</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="">Tous les statuts</option>
                                    <option value="En cours" <?php echo $status_filter === 'En cours' ? 'selected' : ''; ?>>En cours</option>
                                    <option value="Terminé" <?php echo $status_filter === 'Terminé' ? 'selected' : ''; ?>>Terminé</option>
                                    <option value="Annulé" <?php echo $status_filter === 'Annulé' ? 'selected' : ''; ?>>Annulé</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="ville_depart" class="form-label">Ville de départ</label>
                                <input type="text" id="ville_depart" name="ville_depart" class="form-control" value="<?php echo htmlspecialchars($ville_depart_filter); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="ville_arrivee" class="form-label">Ville d'arrivée</label>
                                <input type="text" id="ville_arrivee" name="ville_arrivee" class="form-control" value="<?php echo htmlspecialchars($ville_arrivee_filter); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="conducteur" class="form-label">Conducteur</label>
                                <input type="text" id="conducteur" name="conducteur" class="form-control" placeholder="Nom, prénom ou email" value="<?php echo htmlspecialchars($conducteur_filter); ?>">
                            </div>

                            <div class="col-md-3">
                                <label for="date_from" class="form-label">Date de départ (depuis)</label>
                                <input type="date" id="date_from" name="date_from" class="form-control date-picker" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="date_to" class="form-label">Date de départ (jusqu'à)</label>
                                <input type="date" id="date_to" name="date_to" class="form-control date-picker" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="sort" class="form-label">Trier par</label>
                                <select id="sort" name="sort" class="form-select">
                                    <option value="date_depart" <?php echo $sort === 'date_depart' ? 'selected' : ''; ?>>Date de départ</option>
                                    <option value="id_trajet" <?php echo $sort === 'id_trajet' ? 'selected' : ''; ?>>ID de trajet</option>
                                    <option value="ville_depart" <?php echo $sort === 'ville_depart' ? 'selected' : ''; ?>>Ville de départ</option>
                                    <option value="ville_arrivee" <?php echo $sort === 'ville_arrivee' ? 'selected' : ''; ?>>Ville d'arrivée</option>
                                    <option value="prix" <?php echo $sort === 'prix' ? 'selected' : ''; ?>>Prix</option>
                                    <option value="places_dispo" <?php echo $sort === 'places_dispo' ? 'selected' : ''; ?>>Places disponibles</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="order" class="form-label">Ordre</label>
                                <select id="order" name="order" class="form-select">
                                    <option value="asc" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Croissant</option>
                                    <option value="desc" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Décroissant</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-2"></i>Filtrer
                                </button>
                                <?php if (isset($conducteur_id) && $conducteur_id > 0): ?>
                                    <a href="gestion_trajets.php?conducteur_id=<?php echo $conducteur_id; ?>" class="btn btn-secondary">
                                        <i class="fas fa-sync-alt me-2"></i>Réinitialiser filtres
                                    </a>
                                <?php else: ?>
                                    <a href="gestion_trajets.php" class="btn btn-secondary">
                                        <i class="fas fa-sync-alt me-2"></i>Réinitialiser
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            
                <!-- Tableau des trajets -->
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h2 class="mb-0"><i class="fas fa-list me-2"></i>Liste des trajets (<?php echo $total_records; ?>)</h2>
                            <a href="../pages/ajouter_trajet.php?admin=1" class="btn btn-success">
                                <i class="fas fa-plus me-2"></i>Nouveau trajet
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($trajets)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>Aucun trajet ne correspond à vos critères de recherche.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Trajet</th>
                                            <th>Conducteur</th>
                                            <th>Date & Heure</th>
                                            <th>Places</th>
                                            <th>Prix</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($trajets as $trajet): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($trajet['id_trajet']); ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($trajet['ville_depart']); ?> → <?= htmlspecialchars($trajet['ville_arrivee']); ?></strong>
                                                    <!-- Suppression de l'affichage de distance et duree -->
                                                </td>
                                                <td>
                                                    <a href="gestion_trajets.php?conducteur_id=<?= $trajet['conducteur_id']; ?>" class="text-decoration-none">
                                                        <?= htmlspecialchars(($trajet['conducteur_prenom'] ?? '') . ' ' . ($trajet['conducteur_nom'] ?? '')); ?><br>
                                                        <small class="text-muted"><?= htmlspecialchars($trajet['conducteur_email'] ?? ''); ?></small>
                                                    </a>
                                                </td>
                                                <td>
                                                    <?= (new DateTime($trajet['date_depart']))->format('d/m/Y H:i'); ?>
                                                </td>
                                                <td class="text-center">
                                                    <?= $trajet['places_dispo']; ?>
                                                </td>
                                                <td class="text-end">
                                                    <?= number_format($trajet['prix'], 0, ',', ' ') . 'dt'; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch ($trajet['statut']) {
                                                        case 'En cours':
                                                            $status_class = 'bg-warning';
                                                            break;
                                                        case 'Terminé':
                                                            $status_class = 'bg-success';
                                                            break;
                                                        case 'Annulé':
                                                            $status_class = 'bg-danger';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge <?= $status_class; ?>">
                                                        <?= htmlspecialchars($trajet['statut']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" id="dropdownMenuButton<?= $trajet['id_trajet']; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                                            Actions
                                                        </button>
                                                        <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton<?= $trajet['id_trajet']; ?>">
                                                            <!-- Changer statut -->
                                                            <li><h6 class="dropdown-header">Changer statut</h6></li>
                                                            <?php if ($trajet['statut'] != 'En cours'): ?>
                                                                <li><a class="dropdown-item" href="gestion_trajets.php?change_status=<?= $trajet['id_trajet']; ?>&status=En+cours<?= generatePaginationQueryString(); ?>">En cours</a></li>
                                                            <?php endif; ?>
                                                            <?php if ($trajet['statut'] != 'Terminé'): ?>
                                                                <li><a class="dropdown-item" href="gestion_trajets.php?change_status=<?= $trajet['id_trajet']; ?>&status=Terminé<?= generatePaginationQueryString(); ?>">Terminé</a></li>
                                                            <?php endif; ?>
                                                            <?php if ($trajet['statut'] != 'Annulé'): ?>
                                                                <li><a class="dropdown-item" href="gestion_trajets.php?change_status=<?= $trajet['id_trajet']; ?>&status=Annulé<?= generatePaginationQueryString(); ?>">Annulé</a></li>
                                                            <?php endif; ?>
                                                            
                                                            <li><hr class="dropdown-divider"></li>
                                                            
                                                            <!-- Autres actions -->
                                                            <li><a class="dropdown-item" href="../pages/details_trajet.php?id=<?= $trajet['id_trajet']; ?>&admin=1">Voir détails</a></li>
                                                            <li><a class="dropdown-item" href="../pages/modifier_trajet.php?id=<?= $trajet['id_trajet']; ?>&admin=1">Modifier</a></li>
                                                            <li><a class="dropdown-item" href="gestion_reservations.php?trajet_id=<?= $trajet['id_trajet']; ?>">Voir réservations</a></li>
                                                            <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal" 
                                                                   data-trajet-id="<?= $trajet['id_trajet']; ?>" 
                                                                   data-trajet-route="<?= htmlspecialchars($trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee']); ?>"
                                                                   data-trajet-date="<?= (new DateTime($trajet['date_depart']))->format('d/m/Y H:i'); ?>"
                                                                   data-trajet-conducteur="<?= htmlspecialchars(($trajet['conducteur_prenom'] ?? '') . ' ' . ($trajet['conducteur_nom'] ?? '')); ?>">
                                                                   Supprimer
                                                            </a></li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Pagination des résultats -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Navigation des pages">
                                <ul class="pagination justify-content-center">
                                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="<?php echo $page <= 1 ? '#' : '?page=' . ($page - 1) . generatePaginationQueryString(); ?>">Précédent</a>
                                    </li>
                                    
                                    <?php if ($page > 3): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=1<?php echo generatePaginationQueryString(); ?>">1</a>
                                        </li>
                                        <?php if ($page > 4): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    
                                    <?php
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i . generatePaginationQueryString(); ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php if ($page < $total_pages - 2): ?>
                                        <?php if ($page < $total_pages - 3): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?php echo $total_pages . generatePaginationQueryString(); ?>"><?php echo $total_pages; ?></a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="<?php echo $page >= $total_pages ? '#' : '?page=' . ($page + 1) . generatePaginationQueryString(); ?>">Suivant</a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel"><i class="fas fa-trash-alt me-2"></i>Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle me-2"></i>Attention : Cette action est irréversible.
                    </div>
                    <p>Êtes-vous sûr de vouloir supprimer le trajet <strong id="trajet-id"></strong> ?</p>
                    <div class="card mb-3">
                        <div class="card-header">Détails du trajet</div>
                        <div class="card-body">
                            <p><strong>Trajet :</strong> <span id="trajet-route"></span></p>
                            <p><strong>Date et heure :</strong> <span id="trajet-date"></span></p>
                            <p><strong>Conducteur :</strong> <span id="trajet-conducteur"></span></p>
                        </div>
                    </div>
                    <p>Cette action supprimera également toutes les réservations associées à ce trajet.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <a href="#" id="confirm-delete" class="btn btn-danger">Confirmer la suppression</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/fr.js"></script>
    <script>
        // Active les sélecteurs de date pour les filtres
        flatpickr(".date-picker", {
            locale: "fr",
            dateFormat: "Y-m-d",
            allowInput: true
        });

        // Gère l'affichage du modal de suppression avec les infos du trajet
        const deleteModal = document.getElementById('deleteModal');
        const trajetIdSpan = document.getElementById('trajet-id');
        const trajetRouteSpan = document.getElementById('trajet-route');
        const trajetDateSpan = document.getElementById('trajet-date');
        const trajetConducteurSpan = document.getElementById('trajet-conducteur');
        const confirmDeleteLink = document.getElementById('confirm-delete');

        deleteModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const trajetId = button.getAttribute('data-trajet-id');
            const trajetRoute = button.getAttribute('data-trajet-route');
            const trajetDate = button.getAttribute('data-trajet-date');
            const trajetConducteur = button.getAttribute('data-trajet-conducteur');

            trajetIdSpan.textContent = trajetId;
            trajetRouteSpan.textContent = trajetRoute;
            trajetDateSpan.textContent = trajetDate;
            trajetConducteurSpan.textContent = trajetConducteur;
            confirmDeleteLink.href = `gestion_trajets.php?delete_id=${trajetId}${generatePaginationQueryString()}`;
        });

        // Fonction pour générer la query string pour la pagination côté JS
        function generatePaginationQueryString() {
            const urlParams = new URLSearchParams(window.location.search);
            urlParams.delete('delete_id');
            const queryString = urlParams.toString();
            return queryString ? '&' + queryString : '';
        }

        // Gestion du menu latéral (sidebar) : replier/déplier
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.getElementById('sidebar');
            
            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('hidden');
                    // Stocke la préférence utilisateur dans un cookie
                    const isSidebarHidden = sidebar.classList.contains('hidden');
                    document.cookie = `sidebar_hidden=${isSidebarHidden}; path=/; max-age=86400`;
                    // Change l'icône du bouton selon l'état
                    if (isSidebarHidden) {
                        sidebarToggle.innerHTML = '<i class="fas fa-bars"></i>';
                    } else {
                        sidebarToggle.innerHTML = '<i class="fas fa-times"></i>';
                    }
                });
                // Met à jour l'icône au chargement
                if (sidebar.classList.contains('hidden')) {
                    sidebarToggle.innerHTML = '<i class="fas fa-bars"></i>';
                } else {
                    sidebarToggle.innerHTML = '<i class="fas fa-times"></i>';
                }
            }

            // Gestion du tri des colonnes du tableau
            const tableHeaders = document.querySelectorAll('th[data-sort]');
            tableHeaders.forEach(header => {
                header.addEventListener('click', function() {
                    const sortField = this.getAttribute('data-sort');
                    const currentOrder = this.classList.contains('sort-asc') ? 'desc' : 'asc';
                    // Réinitialise les icônes de tri
                    tableHeaders.forEach(h => {
                        h.classList.remove('sort-asc', 'sort-desc');
                        h.querySelector('.sort-icon')?.remove();
                    });
                    // Applique le tri actuel
                    this.classList.add(`sort-${currentOrder}`);
                    // Ajoute l'icône de tri
                    const sortIcon = document.createElement('span');
                    sortIcon.className = 'sort-icon';
                    sortIcon.innerHTML = currentOrder === 'asc' ? ' ▲' : ' ▼';
                    this.appendChild(sortIcon);
                    // Redirige avec les nouveaux paramètres de tri
                    const urlParams = new URLSearchParams(window.location.search);
                    urlParams.set('sort', sortField);
                    urlParams.set('order', currentOrder);
                    window.location.href = `gestion_trajets.php?${urlParams.toString()}`;
                });
            });

            // Gestion de l'affichage des filtres avancés
            const toggleFilters = document.getElementById('toggle-filters');
            const filtersPanel = document.getElementById('filters-panel');
            if (toggleFilters && filtersPanel) {
                toggleFilters.addEventListener('click', function() {
                    filtersPanel.classList.toggle('hidden');
                    this.innerHTML = filtersPanel.classList.contains('hidden') 
                        ? 'Afficher les filtres <i class="fas fa-chevron-down"></i>' 
                        : 'Masquer les filtres <i class="fas fa-chevron-up"></i>';
                });
            }

            // Gestion des dates dans les filtres (flatpickr)
            const dateInputs = document.querySelectorAll('input[type="date"]');
            dateInputs.forEach(input => {
                if (window.flatpickr) {
                    flatpickr(input, {
                        dateFormat: "Y-m-d",
                        locale: "fr"
                    });
                }
            });

            // Gestion de l'export des données (CSV, Excel, etc.)
            const exportBtn = document.getElementById('export-data');
            if (exportBtn) {
                exportBtn.addEventListener('click', function() {
                    const format = document.getElementById('export-format').value;
                    const urlParams = new URLSearchParams(window.location.search);
                    urlParams.set('export', format);
                    window.location.href = `gestion_trajets.php?${urlParams.toString()}`;
                });
            }
        });
    </script>
</body>
</html>
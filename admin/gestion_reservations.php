<?php
session_start();
// On inclut les fichiers nécessaires pour la configuration, l'initialisation et les fonctions
require_once '../includes/init.php';
require_once '../includes/config.php';
require_once '../database/functions.php';

// Vérifie que l'utilisateur est connecté et qu'il est administrateur
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: ../pages/connexion.php?error=unauthorized');
    exit();
}

// Gestion de la suppression d'une réservation
if (isset($_GET['delete_id']) && !empty($_GET['delete_id'])) {
    $reservation_id = intval($_GET['delete_id']);
    try {
        // On récupère les infos de la réservation à supprimer
        $stmt = $pdo->prepare("SELECT reserv_id, trajet_id, places_reservee FROM reservations WHERE reserv_id = ?");
        $stmt->execute([$reservation_id]);
        $reservation = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($reservation) {
            // On remet les places réservées à disposition dans le trajet
            $stmt = $pdo->prepare("UPDATE trajets SET places_dispo = places_dispo + ? WHERE id_trajet = ?");
            $stmt->execute([$reservation['places_reservee'], $reservation['trajet_id']]);
            // On supprime la réservation
            $stmt = $pdo->prepare("DELETE FROM reservations WHERE reserv_id = ?");
            $stmt->execute([$reservation_id]);
            $delete_success = "Réservation #$reservation_id supprimée avec succès et places libérées.";
        } else {
            $delete_error = "Réservation introuvable.";
        }
    } catch (PDOException $e) {
        $delete_error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Gestion du changement de statut d'une réservation (ex : confirmée, annulée, etc.)
if (isset($_GET['change_status']) && !empty($_GET['change_status']) && isset($_GET['status']) && !empty($_GET['status'])) {
    $reservation_id = intval($_GET['change_status']);
    $new_status = $_GET['status'];
    // Liste des statuts valides
    $valid_statuses = ['en attente', 'confirmée', 'annulée', 'terminée'];
    if (in_array(strtolower($new_status), $valid_statuses)) {
        try {
            // Si on annule une réservation, on libère les places
            if (strtolower($new_status) == 'annulée') {
                $stmt = $pdo->prepare("SELECT reserv_id, trajet_id, places_reservee, statut FROM reservations WHERE reserv_id = ?");
                $stmt->execute([$reservation_id]);
                $reservation = $stmt->fetch(PDO::FETCH_ASSOC);
                // On libère les places seulement si ce n'était pas déjà annulé
                if ($reservation && strtolower($reservation['statut']) != 'annulée') {
                    $stmt = $pdo->prepare("UPDATE trajets SET places_dispo = places_dispo + ? WHERE id_trajet = ?");
                    $stmt->execute([$reservation['places_reservee'], $reservation['trajet_id']]);
                }
            }
            // On met à jour le statut de la réservation
            $stmt = $pdo->prepare("UPDATE reservations SET statut = ? WHERE reserv_id = ?");
            $stmt->execute([strtolower($new_status), $reservation_id]);
            $status_success = "Statut de la réservation #$reservation_id modifié en \"$new_status\".";
        } catch (PDOException $e) {
            $status_error = "Erreur lors de la modification du statut : " . $e->getMessage();
        }
    } else {
        $status_error = "Statut invalide.";
    }
}

// Gestion des filtres de recherche (trajet, statut, passager, dates)
$where_conditions = [];
$params = [];

// Filtre par trajet
$trajet_id_filter = isset($_GET['trajet_id']) ? intval($_GET['trajet_id']) : 0;
if ($trajet_id_filter > 0) {
    $where_conditions[] = "r.trajet_id = ?";
    $params[] = $trajet_id_filter;
    // On récupère les infos du trajet pour l'afficher en haut de page
    $stmt = $pdo->prepare("SELECT t.*, u.nom as conducteur_nom, u.prenom as conducteur_prenom 
                           FROM trajets t 
                           JOIN utilisateurs u ON t.conducteur_id = u.id 
                           WHERE t.id_trajet = ?");
    $stmt->execute([$trajet_id_filter]);
    $trajet_details = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Filtre par statut de réservation
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
if ($status_filter !== '') {
    $where_conditions[] = "r.statut = ?";
    $params[] = strtolower($status_filter);
}

// Filtre par passager (nom, prénom ou email)
$passenger_filter = isset($_GET['passenger']) ? trim($_GET['passenger']) : '';
if (!empty($passenger_filter)) {
    $where_conditions[] = "(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)";
    $params[] = "%$passenger_filter%";
    $params[] = "%$passenger_filter%";
    $params[] = "%$passenger_filter%";
}

// Filtre par date de réservation (à partir de)
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
if (!empty($date_from)) {
    $where_conditions[] = "r.date_reservation >= ?";
    $params[] = $date_from . ' 00:00:00';
}

// Filtre par date de réservation (jusqu'à)
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
if (!empty($date_to)) {
    $where_conditions[] = "r.date_reservation <= ?";
    $params[] = $date_to . ' 23:59:59';
}

// Construction de la requête SQL principale pour afficher les réservations
$sql = "SELECT r.*, 
        u.nom as passager_nom, u.prenom as passager_prenom, u.email as passager_email,
        t.id_trajet as trajet_id, t.ville_depart, t.ville_arrivee, t.date_depart, t.prix,
        c.nom as conducteur_nom, c.prenom as conducteur_prenom
        FROM reservations r 
        JOIN utilisateurs u ON r.passager_id = u.id
        JOIN trajets t ON r.trajet_id = t.id_trajet
        JOIN utilisateurs c ON t.conducteur_id = c.id";

if (!empty($where_conditions)) {
    $sql .= " WHERE " . implode(" AND ", $where_conditions);
}

// Gestion du tri (par défaut : date de réservation décroissante)
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date_reservation';
$order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';
$valid_sort_fields = ['reserv_id', 'date_reservation', 'places_reservee', 'prix_total', 'statut'];
if (!in_array($sort, $valid_sort_fields)) {
    $sort = 'date_reservation';
}
$sql .= " ORDER BY r.$sort $order";

// Pagination (10 réservations par page)
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Compte le nombre total de réservations pour la pagination
$sql_count = "SELECT COUNT(*) 
              FROM reservations r 
              JOIN utilisateurs u ON r.passager_id = u.id 
              JOIN trajets t ON r.trajet_id = t.id_trajet 
              JOIN utilisateurs c ON t.conducteur_id = c.id";
if (!empty($where_conditions)) {
    $sql_count .= " WHERE " . implode(" AND ", $where_conditions);
}
try {
    $stmt_count = $pdo->prepare($sql_count);
    $stmt_count->execute($params);
    $total_records = $stmt_count->fetchColumn();
    $total_pages = ceil($total_records / $records_per_page);
} catch (PDOException $e) {
    echo "Erreur de comptage : " . $e->getMessage();
    $total_pages = 1;
}

// Ajoute la limite pour la pagination à la requête principale
$sql .= " LIMIT $offset, $records_per_page";

// Exécute la requête pour récupérer les réservations à afficher
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Statistiques simples pour les cartes en haut de page
try {
    // Nombre total de réservations
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations");
    $total_reservations = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    // Nombre de réservations par statut
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE statut = 'en attente'");
    $reservations_en_attente = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE statut = 'confirmée'");
    $reservations_confirmees = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE statut = 'annulée'");
    $reservations_annulees = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE statut = 'terminée'");
    $reservations_terminees = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    // Si erreur, on met tout à zéro
    $total_reservations = 0;
    $reservations_en_attente = 0;
    $reservations_confirmees = 0;
    $reservations_annulees = 0;
    $reservations_terminees = 0;
}

// Fonction utilitaire pour générer la query string de la pagination (garde les filtres actifs)
function generatePaginationQueryString() {
    $params = $_GET;
    unset($params['page']);
    if (empty($params)) {
        return '';
    }
    return '&' . http_build_query($params);
}
?>

<!-- Partie HTML -->
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Réservations - Admin | Covoiturage</title>
    <!-- Liens vers les feuilles de style et librairies externes -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>

<body>
    <div class="d-flex">
        <!-- Sidebar d'administration -->
        <?php include_once '../includes/sidebar_admin.php'; ?>

        <div class="main-content">
            <div class="container-fluid px-4">
                <h1 class="mt-4"><i class="fas fa-ticket-alt me-2"></i>Gestion des Réservations</h1>
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item"><a href="dashboard.php">Tableau de bord</a></li>
                    <li class="breadcrumb-item active">Gestion des réservations</li>
                </ol>

                <!-- Affichage des détails du trajet si filtré -->
                <?php if (isset($trajet_details)): ?>
                    <nav aria-label="breadcrumb" class="mb-4">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="gestion_reservations.php">Toutes les réservations</a></li>
                            <li class="breadcrumb-item active">Réservations pour le trajet #<?php echo htmlspecialchars($trajet_id_filter); ?></li>
                        </ol>
                    </nav>

                    <div class="card mb-4">
                        <div class="card-header">
                            <h2 class="card-title"><i class="fas fa-route me-2"></i>Détails du trajet #<?php echo htmlspecialchars($trajet_id_filter); ?></h2>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-map-marker-alt me-2"></i>Trajet:</strong> <?= htmlspecialchars($trajet_details['ville_depart']); ?> → <?= htmlspecialchars($trajet_details['ville_arrivee']); ?></p>
                                    <p><strong><i class="fas fa-calendar-alt me-2"></i>Date:</strong> <?= (new DateTime($trajet_details['date_depart']))->format('d/m/Y à H:i'); ?></p>
                                    <p><strong><i class="fas fa-user me-2"></i>Conducteur:</strong> <?= htmlspecialchars($trajet_details['conducteur_prenom'] . ' ' . $trajet_details['conducteur_nom']); ?></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong><i class="fas fa-coins me-2"></i>Prix par place:</strong> 
                                        <?php 
                                        if ($trajet_details['prix'] == 0) {
                                            echo "Non défini";
                                        } else {
                                            echo number_format($trajet_details['prix'], 0, ',', ' ') . 'dt'; 
                                        }
                                        ?>
                                    </p>
                                    <p><strong><i class="fas fa-info-circle me-2"></i>Statut:</strong> 
                                        <span class="badge bg-<?= strtolower($trajet_details['statut']) === 'en cours' ? 'primary' : (strtolower($trajet_details['statut']) === 'terminé' ? 'success' : (strtolower($trajet_details['statut']) === 'annulé' ? 'danger' : 'warning')); ?>">
                                            <?= htmlspecialchars($trajet_details['statut']); ?>
                                        </span>
                                    </p>
                                    <p><strong><i class="fas fa-users me-2"></i>Places:</strong> <?= $trajet_details['places_totales']; ?> totales / <?= $trajet_details['places_dispo']; ?> disponibles</p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <a href="../pages/modifier_trajet.php?id=<?= $trajet_details['id_trajet']; ?>&admin=1" class="btn btn-primary">
                                    <i class="fas fa-edit me-2"></i>Modifier le trajet
                                </a>
                                <a href="gestion_trajets.php" class="btn btn-secondary ms-2">
                                    <i class="fas fa-list me-2"></i>Tous les trajets
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Affichage des messages de succès ou d'erreur -->
                <?php if (isset($delete_success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= $delete_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($delete_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $delete_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($status_success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= $status_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($status_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $status_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Cartes de statistiques (total, en attente, confirmées, annulées) -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-primary text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $total_reservations; ?></h3>
                                        <div>Total des réservations</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-ticket-alt fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_reservations.php">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-warning text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $reservations_en_attente; ?></h3>
                                        <div>En attente</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-clock fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_reservations.php?status=en+attente">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-success text-white mb-4">
                            <div class="card-body">
                                <div class "d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $reservations_confirmees; ?></h3>
                                        <div>Confirmées</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-check-circle fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_reservations.php?status=confirmée">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-danger text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= $reservations_annulees; ?></h3>
                                        <div>Annulées</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-times-circle fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_reservations.php?status=annulée">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                </div>
            
                <!-- Filtres de recherche et tri -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 class="mb-0"><i class="fas fa-filter me-2"></i>Filtrer les réservations</h2>
                    </div>
                    <div class="card-body">
                        <form class="row g-3" method="GET" action="">
                            <?php if ($trajet_id_filter > 0): ?>
                                <input type="hidden" name="trajet_id" value="<?php echo $trajet_id_filter; ?>">
                            <?php endif; ?>
                            
                            <div class="col-md-3">
                                <label for="status" class="form-label">Statut</label>
                                <select id="status" name="status" class="form-select">
                                    <option value="">Tous les statuts</option>
                                    <option value="en attente" <?php echo $status_filter === 'en attente' ? 'selected' : ''; ?>>En attente</option>
                                    <option value="confirmée" <?php echo $status_filter === 'confirmée' ? 'selected' : ''; ?>>Confirmée</option>
                                    <option value="annulée" <?php echo $status_filter === 'annulée' ? 'selected' : ''; ?>>Annulée</option>
                                    <option value="terminée" <?php echo $status_filter === 'terminée' ? 'selected' : ''; ?>>Terminée</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="passenger" class="form-label">Passager</label>
                                <input type="text" id="passenger" name="passenger" class="form-control" placeholder="Nom, prénom ou email" value="<?php echo htmlspecialchars($passenger_filter); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="date_from" class="form-label">Date (depuis)</label>
                                <input type="date" id="date_from" name="date_from" class="form-control date-picker" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="date_to" class="form-label">Date (jusqu'à)</label>
                                <input type="date" id="date_to" name="date_to" class="form-control date-picker" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            
                            <div class="col-md-3">
                                <label for="sort" class="form-label">Trier par</label>
                                <select id="sort" name="sort" class="form-select">
                                    <option value="date_reservation" <?php echo $sort === 'date_reservation' ? 'selected' : ''; ?>>Date de réservation</option>
                                    <option value="reserv_id" <?php echo $sort === 'reserv_id' ? 'selected' : ''; ?>>ID de réservation</option>
                                    <option value="places_reservee" <?php echo $sort === 'places_reservee' ? 'selected' : ''; ?>>Nombre de places</option>
                                    <option value="prix_total" <?php echo $sort === 'prix_total' ? 'selected' : ''; ?>>Prix total</option>
                                    <option value="statut" <?php echo $sort === 'statut' ? 'selected' : ''; ?>>Statut</option>
                                </select>
                            </div>
                            
                            <div class="col-md-3">
                                <label for="order" class="form-label">Ordre</label>
                                <select id="order" name="order" class="form-select">
                                    <option value="desc" <?php echo $order === 'DESC' ? 'selected' : ''; ?>>Décroissant</option>
                                    <option value="asc" <?php echo $order === 'ASC' ? 'selected' : ''; ?>>Croissant</option>
                                </select>
                            </div>
                            
                            <div class="col-md-6 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-2"></i>Filtrer
                                </button>
                                <?php if ($trajet_id_filter > 0): ?>
                                    <a href="gestion_reservations.php?trajet_id=<?php echo $trajet_id_filter; ?>" class="btn btn-secondary">
                                        <i class="fas fa-sync-alt me-2"></i>Réinitialiser filtres
                                    </a>
                                <?php else: ?>
                                    <a href="gestion_reservations.php" class="btn btn-secondary">
                                        <i class="fas fa-sync-alt me-2"></i>Réinitialiser
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            
                <!-- Tableau des réservations -->
                <div class="card mb-4">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <h2 class="mb-0"><i class="fas fa-list me-2"></i>Liste des réservations (<?php echo $total_records; ?>)</h2>
                            <a href="../pages/ajouter_reservation.php?admin=1" class="btn btn-success">
                                <i class="fas fa-plus me-2"></i>Nouvelle réservation
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reservations)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>Aucune réservation ne correspond à vos critères de recherche.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Trajet</th>
                                            <th>Passager</th>
                                            <th>Date réservation</th>
                                            <th>Places</th>
                                            <th>Prix total</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservations as $reservation): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($reservation['reserv_id']); ?></td>
                                                <td>
                                                    <a href="gestion_reservations.php?trajet_id=<?= $reservation['trajet_id']; ?>" class="text-decoration-none">
                                                        <strong>#<?= htmlspecialchars($reservation['trajet_id']); ?></strong><br>
                                                        <?= htmlspecialchars($reservation['ville_depart']); ?> → <?= htmlspecialchars($reservation['ville_arrivee']); ?><br>
                                                        <small class="text-muted">
                                                            <?= (new DateTime($reservation['date_depart']))->format('d/m/Y H:i'); ?>
                                                        </small>
                                                    </a>
                                                </td>
                                                <td>
                                                    <a href="gestion_utilisateurs.php?search=<?= urlencode($reservation['passager_email']); ?>" class="text-decoration-none">
                                                        <?= htmlspecialchars($reservation['passager_prenom'] . ' ' . $reservation['passager_nom']); ?><br>
                                                        <small class="text-muted"><?= htmlspecialchars($reservation['passager_email']); ?></small>
                                                    </a>
                                                </td>
                                                <td>
                                                    <?= (new DateTime($reservation['date_reservation']))->format('d/m/Y H:i'); ?>
                                                </td>
                                                <td class="text-center">
                                                    <?= htmlspecialchars($reservation['places_reservee']); ?>
                                                </td>
                                                <td class="text-end">
                                                    <?php
                                                    if ($reservation['prix_total'] == 0) {
                                                        echo "Non défini";
                                                    } else {
                                                        echo number_format($reservation['prix_total'], 0, ',', ' ') . 'dt';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = '';
                                                    switch (strtolower($reservation['statut'])) {
                                                        case 'en attente':
                                                            $status_class = 'bg-warning';
                                                            break;
                                                        case 'confirmée':
                                                            $status_class = 'bg-success';
                                                            break;
                                                        case 'annulée':
                                                            $status_class = 'bg-danger';
                                                            break;
                                                        case 'terminée':
                                                            $status_class = 'bg-secondary';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge <?= $status_class; ?>">
                                                        <?= htmlspecialchars($reservation['statut']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" id="dropdownMenuButton<?= $reservation['reserv_id']; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                                            Actions
                                                        </button>
                                                        <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton<?= $reservation['reserv_id']; ?>">
                                                            <!-- Changer statut -->
                                                            <li><h6 class="dropdown-header">Changer statut</h6></li>
                                                            <?php if (strtolower($reservation['statut']) != 'en attente'): ?>
                                                                <li><a class="dropdown-item" href="gestion_reservations.php?change_status=<?= $reservation['reserv_id']; ?>&status=en+attente<?= generatePaginationQueryString(); ?>">En attente</a></li>
                                                            <?php endif; ?>
                                                            <?php if (strtolower($reservation['statut']) != 'confirmée'): ?>
                                                                <li><a class="dropdown-item" href="gestion_reservations.php?change_status=<?= $reservation['reserv_id']; ?>&status=confirmée<?= generatePaginationQueryString(); ?>">Confirmée</a></li>
                                                            <?php endif; ?>
                                                            <?php if (strtolower($reservation['statut']) != 'annulée'): ?>
                                                                <li><a class="dropdown-item" href="gestion_reservations.php?change_status=<?= $reservation['reserv_id']; ?>&status=annulée<?= generatePaginationQueryString(); ?>">Annulée</a></li>
                                                            <?php endif; ?>
                                                            <?php if (strtolower($reservation['statut']) != 'terminée'): ?>
                                                                <li><a class="dropdown-item" href="gestion_reservations.php?change_status=<?= $reservation['reserv_id']; ?>&status=terminée<?= generatePaginationQueryString(); ?>">Terminée</a></li>
                                                            <?php endif; ?>
                                                            
                                                            <li><hr class="dropdown-divider"></li>
                                                            
                                                            <!-- Autres actions -->
                                                            <li><a class="dropdown-item" href="../pages/details_reservation.php?id=<?= $reservation['reserv_id']; ?>&admin=1">Voir détails</a></li>
                                                            <li><a class="dropdown-item" href="../pages/modifier_reservation.php?id=<?= $reservation['reserv_id']; ?>&admin=1">Modifier</a></li>
                                                            <li><a class="dropdown-item text-danger" href="#" data-bs-toggle="modal" data-bs-target="#deleteModal" 
                                                                   data-reservation-id="<?= $reservation['reserv_id']; ?>" 
                                                                   data-reservation-trajet="<?= htmlspecialchars($reservation['ville_depart'] . ' → ' . $reservation['ville_arrivee']); ?>"
                                                                   data-reservation-passager="<?= htmlspecialchars($reservation['passager_prenom'] . ' ' . $reservation['passager_nom']); ?>">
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
                    <p>Êtes-vous sûr de vouloir supprimer la réservation <strong id="reservation-id"></strong> ?</p>
                    <div class="card mb-3">
                        <div class="card-header">Détails de la réservation</div>
                        <div class="card-body">
                            <p><strong>Trajet :</strong> <span id="reservation-trajet"></span></p>
                            <p><strong>Passager :</strong> <span id="reservation-passager"></span></p>
                        </div>
                    </div>
                    <p>Cette action libérera les places réservées pour ce trajet.</p>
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

        // Gère l'affichage du modal de suppression avec les infos de la réservation
        document.addEventListener('DOMContentLoaded', function() {
            const deleteModal = document.getElementById('deleteModal');
            if (deleteModal) {
                deleteModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const reservationId = button.getAttribute('data-reservation-id');
                    const reservationTrajet = button.getAttribute('data-reservation-trajet');
                    const reservationPassager = button.getAttribute('data-reservation-passager');
                    document.getElementById('reservation-id').textContent = '#' + reservationId;
                    document.getElementById('reservation-trajet').textContent = reservationTrajet;
                    document.getElementById('reservation-passager').textContent = reservationPassager;
                    document.getElementById('confirm-delete').href = 'gestion_reservations.php?delete_id=' + reservationId + '<?= generatePaginationQueryString(); ?>';
                });
            }
        });

        // Animation pour faire disparaître automatiquement les messages de succès/erreur
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert-success, .alert-danger');
                alerts.forEach(function(alert) {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
        });

        // Gestion du bouton pour replier/déplier la sidebar (menu admin)
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.querySelector('.sidebar-toggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    document.querySelector('.sidebar').classList.toggle('collapsed');
                    document.querySelector('.main-content').classList.toggle('expanded');
                });
            }
        });
    </script>

    <style>
        /* Styles CSS pour la présentation des tableaux, badges, cartes, pagination, etc. */
        .table td, .table th {
            vertical-align: middle;
        }
        
        .badge {
            font-size: 0.9em;
            padding: 0.5em 0.75em;
        }
        
        /* Statut avec icônes */
        .badge.bg-warning::before {
            content: "\f017"; /* horloge */
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            margin-right: 5px;
        }
        
        .badge.bg-success::before {
            content: "\f00c"; /* check */
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            margin-right: 5px;
        }
        
        .badge.bg-danger::before {
            content: "\f00d"; /* X */
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            margin-right: 5px;
        }
        
        .badge.bg-secondary::before {
            content: "\f023"; /* cadenas */
            font-family: "Font Awesome 5 Free";
            font-weight: 900;
            margin-right: 5px;
        }
        
        /* Effets au survol */
        .table-hover tbody tr:hover {
            background-color: rgba(0, 123, 255, 0.05);
            transition: background-color 0.2s ease-in-out;
        }
        
        /* Animation pour les badges */
        .badge {
            transition: all 0.2s ease-in-out;
        }
        
        .badge:hover {
            transform: scale(1.1);
        }
        
        /* Style pour les cartes de statistiques */
        .card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        /* Style pour la pagination */
        .pagination {
            margin-top: 20px;
        }
        
        .page-link {
            color: #0d6efd;
            background-color: #fff;
            border: 1px solid #dee2e6;
        }
        
        .page-item.active .page-link {
            z-index: 3;
            color: #fff;
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
        
        /* Styles pour les actions en dropdown */
        .dropdown-menu {
            min-width: 200px;
        }
        
        .dropdown-item:hover {
            background-color: #f8f9fa;
        }
        
        .dropdown-item.text-danger:hover {
            background-color: #f8d7da;
        }
        
        /* Style pour le modal */
        .modal-header.bg-danger {
            color: white;
        }
        
        /* Responsive sidebar */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .card-stats {
                margin-bottom: 15px;
            }
        }
    </style>
</body>
</html>
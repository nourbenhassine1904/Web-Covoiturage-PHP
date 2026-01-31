<?php
// Inclut la configuration pour la connexion à la base de données
require_once '../includes/config.php';
// Démarre la session pour accéder aux variables de session (utilisateur connecté, etc.)
session_start();

// Vérifie si l'utilisateur est connecté ET s'il est administrateur
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Si non, redirige vers la page de connexion
    header('Location: ../pages/connexion.php');
    exit();
}

// Récupérer les statistiques pour le dashboard
try {
    // Récupère le nombre total d'utilisateurs inscrits
    $stmt = $pdo->query("SELECT COUNT(*) AS total_users FROM utilisateurs");
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];
    
    // Récupère le nombre total de trajets proposés
    $stmt = $pdo->query("SELECT COUNT(*) AS total_trips FROM trajets");
    $total_trips = $stmt->fetch(PDO::FETCH_ASSOC)['total_trips'];
    
    // Récupère le nombre total de réservations
    $stmt = $pdo->query("SELECT COUNT(*) AS total_bookings FROM reservations");
    $total_bookings = $stmt->fetch(PDO::FETCH_ASSOC)['total_bookings'];
    
    // Récupère le nombre de réservations par statut (confirmé, en attente, annulé, refusé)
    $stmt = $pdo->query("SELECT 
        SUM(CASE WHEN statut = 'confirmé' THEN 1 ELSE 0 END) AS confirmed,
        SUM(CASE WHEN statut = 'en attente' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN statut = 'annulé' THEN 1 ELSE 0 END) AS canceled,
        SUM(CASE WHEN statut = 'refusé' THEN 1 ELSE 0 END) AS refused
        FROM reservations");
    $booking_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupère les 5 derniers utilisateurs inscrits
    $stmt = $pdo->query("SELECT id, nom, prenom, email, date_inscription 
                        FROM utilisateurs 
                        ORDER BY date_inscription DESC 
                        LIMIT 5");
    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupère les 5 derniers trajets proposés
    $stmt = $pdo->query("SELECT t.id_trajet as id, t.ville_depart, t.ville_arrivee, t.date_depart, 
                    t.places_dispo as places_disponibles, u.nom, u.prenom 
                    FROM trajets t 
                    JOIN utilisateurs u ON t.conducteur_id = u.id 
                    ORDER BY t.date_depart DESC
                    LIMIT 5");
    $recent_trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupère les 5 dernières réservations effectuées
    $stmt = $pdo->query("SELECT r.reserv_id as id, r.date_reservation, r.statut, r.places_reservee AS nombre_places,
                    u.nom AS passager_nom, u.prenom AS passager_prenom,
                    t.ville_depart, t.ville_arrivee, t.date_depart
                    FROM reservations r
                    JOIN utilisateurs u ON r.passager_id = u.id
                    JOIN trajets t ON r.trajet_id = t.id_trajet
                    ORDER BY r.date_reservation DESC
                    LIMIT 5");
    $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupère les trajets prévus pour aujourd'hui
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT t.id_trajet, t.ville_depart, t.ville_arrivee, t.date_depart, 
                          t.heure_depart, u.nom, u.prenom, 
                          (SELECT COUNT(*) FROM reservations r WHERE r.trajet_id = t.id_trajet AND r.statut = 'confirmé') AS nb_passagers
                          FROM trajets t
                          JOIN utilisateurs u ON t.conducteur_id = u.id
                          WHERE DATE(t.date_depart) = ?
                          ORDER BY t.heure_depart ASC");
    $stmt->execute([$today]);
    $today_trips = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Compte le nombre de trajets aujourd'hui
    $today_trips_count = count($today_trips);
    
    // Prépare les données pour les graphiques d'activité des 6 derniers mois
    $months = [];
    $new_users_data = [];
    $new_trips_data = [];
    $new_bookings_data = [];
    
    // Boucle sur les 6 derniers mois pour récupérer les statistiques mensuelles
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m-01', strtotime("-$i months"));
        $next_month = date('Y-m-01', strtotime("-" . ($i-1) . " months"));
        $month_name = date('M Y', strtotime("-$i months"));
        
        // Nombre de nouveaux utilisateurs ce mois
        $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM utilisateurs WHERE date_inscription >= ? AND date_inscription < ?");
        $stmt->execute([$month, $next_month]);
        $new_users_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Nombre de nouveaux trajets ce mois
        $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM trajets WHERE date_depart >= ? AND date_depart < ?");
        $stmt->execute([$month, $next_month]);
        $new_trips_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Nombre de nouvelles réservations ce mois
        $stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM reservations WHERE date_reservation >= ? AND date_reservation < ?");
        $stmt->execute([$month, $next_month]);
        $new_bookings_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        // Stocke les résultats pour les graphiques
        $months[] = $month_name;
        $new_users_data[] = $new_users_count;
        $new_trips_data[] = $new_trips_count;
        $new_bookings_data[] = $new_bookings_count;
    }
    
    // Récupère les 5 trajets les plus populaires (ceux avec le plus de réservations confirmées)
    $stmt = $pdo->query("SELECT t.ville_depart, t.ville_arrivee, COUNT(r.reserv_id) AS reservation_count
                        FROM trajets t
                        JOIN reservations r ON t.id_trajet = r.trajet_id
                        WHERE r.statut = 'confirmé'
                        GROUP BY t.ville_depart, t.ville_arrivee
                        ORDER BY reservation_count DESC
                        LIMIT 5");
    $popular_routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // En cas d'erreur lors de la récupération des statistiques, on affiche un message d'erreur
    $error_message = "Erreur lors de la récupération des statistiques : " . $e->getMessage();
}

// Titre de la page
$page_title = "Tableau de bord - Administration";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Covoiturage</title>
    <!-- Liens vers Bootstrap, Bootstrap Icons, CSS personnalisé et Chart.js -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Styles pour la mise en page et les cartes statistiques */
        .admin-container {
            display: flex;
        }
        .main-content {
            flex: 1;
            padding: 20px;
            transition: margin-left 0.3s;
        }
        .stats-card {
            transition: transform 0.3s;
            border-radius: 0.5rem;
            border-left: 4px solid;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stats-card-users {
            border-left-color: #0d6efd;
        }
        .stats-card-trips {
            border-left-color: #198754;
        }
        .stats-card-bookings {
            border-left-color: #6f42c1;
        }
        .stats-card-today {
            border-left-color: #fd7e14;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(13, 110, 253, 0.05);
        }
        .status-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .status-confirmed {
            background-color: #198754;
        }
        .status-pending {
            background-color: #ffc107;
        }
        .status-refused {
            background-color: #dc3545;
        }
        .status-canceled {
            background-color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Barre latérale d'administration -->
        <?php include_once '../includes/sidebar_admin.php'; ?>
        
        <!-- Contenu principal du dashboard -->
        <div class="main-content">
            <div class="container-fluid">
                <h1 class="h3 mb-4"><i class="bi bi-speedometer2 me-2"></i>Tableau de bord</h1>
                
                <!-- Affiche un message d'erreur si besoin -->
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Cartes de statistiques principales -->
                <div class="row mb-4">
                    <!-- Carte : nombre d'utilisateurs -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card shadow-sm stats-card stats-card-users h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Utilisateurs inscrits</div>
                                        <div class="h3 mb-0 font-weight-bold"><?php echo $total_users; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-people-fill text-primary" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2">
                                <a href="gestion_utilisateurs.php" class="text-decoration-none">
                                    <small class="text-primary">Voir les détails <i class="bi bi-arrow-right"></i></small>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Carte : nombre de trajets -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card shadow-sm stats-card stats-card-trips h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Trajets proposés</div>
                                        <div class="h3 mb-0 font-weight-bold"><?php echo $total_trips; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-geo-alt-fill text-success" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2">
                                <a href="gestion_trajets.php" class="text-decoration-none">
                                    <small class="text-success">Voir les détails <i class="bi bi-arrow-right"></i></small>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Carte : nombre de réservations -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card shadow-sm stats-card stats-card-bookings h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-purple text-uppercase mb-1" style="color: #6f42c1;">
                                            Réservations totales</div>
                                        <div class="h3 mb-0 font-weight-bold"><?php echo $total_bookings; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-bookmark-check-fill" style="font-size: 2rem; color: #6f42c1;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2">
                                <a href="gestion_reservations.php" class="text-decoration-none">
                                    <small style="color: #6f42c1;">Voir les détails <i class="bi bi-arrow-right"></i></small>
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Carte : trajets du jour -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card shadow-sm stats-card stats-card-today h-100">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Trajets aujourd'hui</div>
                                        <div class="h3 mb-0 font-weight-bold"><?php echo $today_trips_count; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="bi bi-calendar-date text-warning" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-0 py-2">
                                <small class="text-muted">Date: <?php echo date('d/m/Y'); ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-lg-8 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Activité des 6 derniers mois</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="activityChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Statut des réservations</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="bookingStatusChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Activity and Today's Trips -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Activité récente</h5>
                                <!-- Onglets pour afficher utilisateurs, trajets ou réservations récents -->
                                <ul class="nav nav-tabs card-header-tabs" id="activityTabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab" aria-controls="users" aria-selected="true">Utilisateurs</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="trips-tab" data-bs-toggle="tab" data-bs-target="#trips" type="button" role="tab" aria-controls="trips" aria-selected="false">Trajets</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="bookings-tab" data-bs-toggle="tab" data-bs-target="#bookings" type="button" role="tab" aria-controls="bookings" aria-selected="false">Réservations</button>
                                    </li>
                                </ul>
                            </div>
                            <div class="card-body">
                                <div class="tab-content" id="activityTabsContent">
                                    <!-- Tableau des utilisateurs récents -->
                                    <div class="tab-pane fade show active" id="users" role="tabpanel" aria-labelledby="users-tab">
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Nom</th>
                                                        <th>Email</th>
                                                        <th>Date d'inscription</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($recent_users)): ?>
                                                        <tr>
                                                            <td colspan="5" class="text-center">Aucun utilisateur récent</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($recent_users as $user): ?>
                                                            <tr>
                                                                <td><?php echo $user['id']; ?></td>
                                                                <td><?php echo htmlspecialchars($user['prenom']) . ' ' . htmlspecialchars($user['nom']); ?></td>
                                                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                                                <td><?php echo date('d/m/Y H:i', strtotime($user['date_inscription'])); ?></td>
                                                                <td>
                                                                    <a href="gestion_utilisateurs.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                        <i class="bi bi-eye"></i>
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <!-- Tableau des trajets récents -->
                                    <div class="tab-pane fade" id="trips" role="tabpanel" aria-labelledby="trips-tab">
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Trajet</th>
                                                        <th>Date</th>
                                                        <th>Conducteur</th>
                                                        <th>Places</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($recent_trips)): ?>
                                                        <tr>
                                                            <td colspan="6" class="text-center">Aucun trajet récent</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($recent_trips as $trip): ?>
                                                            <tr>
                                                                <td><?php echo $trip['id']; ?></td>
                                                                <td>
                                                                    <div><?php echo htmlspecialchars($trip['ville_depart']); ?></div>
                                                                    <i class="bi bi-arrow-down text-muted"></i>
                                                                    <div><?php echo htmlspecialchars($trip['ville_arrivee']); ?></div>
                                                                </td>
                                                                <td><?php echo date('d/m/Y', strtotime($trip['date_depart'])); ?></td>
                                                                <td><?php echo htmlspecialchars($trip['prenom']) . ' ' . htmlspecialchars($trip['nom']); ?></td>
                                                                <td><?php echo $trip['places_disponibles']; ?></td>
                                                                <td>
                                                                    <a href="gestion_trajets.php?id=<?php echo $trip['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                        <i class="bi bi-eye"></i>
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    
                                    <!-- Tableau des réservations récentes -->
                                    <div class="tab-pane fade" id="bookings" role="tabpanel" aria-labelledby="bookings-tab">
                                        <div class="table-responsive">
                                            <table class="table table-hover align-middle">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Trajet</th>
                                                        <th>Passager</th>
                                                        <th>Places</th>
                                                        <th>Statut</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($recent_bookings)): ?>
                                                        <tr>
                                                            <td colspan="6" class="text-center">Aucune réservation récente</td>
                                                        </tr>
                                                    <?php else: ?>
                                                        <?php foreach ($recent_bookings as $booking): ?>
                                                            <tr>
                                                                <td><?php echo $booking['id']; ?></td>
                                                                <td>
                                                                    <div><?php echo htmlspecialchars($booking['ville_depart']); ?></div>
                                                                    <i class="bi bi-arrow-down text-muted"></i>
                                                                    <div><?php echo htmlspecialchars($booking['ville_arrivee']); ?></div>
                                                                    <small class="text-muted"><?php echo date('d/m/Y', strtotime($booking['date_depart'])); ?></small>
                                                                </td>
                                                                <td><?php echo htmlspecialchars($booking['passager_prenom']) . ' ' . htmlspecialchars($booking['passager_nom']); ?></td>
                                                                <td><?php echo $booking['nombre_places']; ?></td>
                                                                <td>
                                                                    <?php
                                                                    // Détermine la couleur du statut de la réservation
                                                                    $status_class = '';
                                                                    switch($booking['statut']) {
                                                                        case 'confirmé':
                                                                            $status_class = 'status-confirmed';
                                                                            break;
                                                                        case 'en attente':
                                                                            $status_class = 'status-pending';
                                                                            break;
                                                                        case 'refusé':
                                                                            $status_class = 'status-refused';
                                                                            break;
                                                                        case 'annulé':
                                                                            $status_class = 'status-canceled';
                                                                            break;
                                                                    }
                                                                    ?>
                                                                    <span><span class="status-indicator <?php echo $status_class; ?>"></span><?php echo ucfirst($booking['statut']); ?></span>
                                                                </td>
                                                                <td>
                                                                    <a href="gestion_reservations.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                                        <i class="bi bi-eye"></i>
                                                                    </a>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Liens pour voir toutes les données -->
                            <div class="card-footer bg-transparent text-end">
                                <div class="btn-group">
                                    <a href="gestion_utilisateurs.php" class="btn btn-sm btn-outline-primary">Tous les utilisateurs</a>
                                    <a href="gestion_trajets.php" class="btn btn-sm btn-outline-success">Tous les trajets</a>
                                    <a href="gestion_reservations.php" class="btn btn-sm btn-outline-purple" style="color: #6f42c1; border-color: #6f42c1;">Toutes les réservations</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Colonne de droite : trajets du jour et trajets populaires -->
                    <div class="col-lg-4">
                        <!-- Liste des trajets du jour -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Trajets du jour (<?php echo date('d/m/Y'); ?>)</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($today_trips)): ?>
                                    <p class="text-center my-4">Aucun trajet prévu aujourd'hui</p>
                                <?php else: ?>
                                    <div class="list-group">
                                        <?php foreach ($today_trips as $trip): ?>
                                            <a href="gestion_trajets.php?id=<?php echo $trip['id_trajet']; ?>" class="list-group-item list-group-item-action">
                                                <div class="d-flex w-100 justify-content-between align-items-center">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($trip['ville_depart']); ?> → <?php echo htmlspecialchars($trip['ville_arrivee']); ?></h6>
                                                    <span class="badge bg-primary rounded-pill"><?php echo $trip['nb_passagers']; ?> passager(s)</span>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center mt-2">
                                                    <small class="text-muted">
                                                        <i class="bi bi-clock me-1"></i><?php echo $trip['heure_depart']; ?>
                                                    </small>
                                                    <small class="text-muted">
                                                        <i class="bi bi-person me-1"></i><?php echo htmlspecialchars($trip['prenom']) . ' ' . htmlspecialchars($trip['nom']); ?>
                                                    </small>
                                                </div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Tableau des trajets les plus populaires -->
                        <div class="card shadow-sm mb-4">
                            <div class="card-header bg-white">
                                <h5 class="card-title mb-0">Trajets les plus populaires</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($popular_routes)): ?>
                                    <p class="text-center my-4">Pas encore assez de données</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Trajet</th>
                                                    <th class="text-end">Réservations</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($popular_routes as $route): ?>
                                                    <tr>
                                                        <td>
                                                            <?php echo htmlspecialchars($route['ville_depart']); ?> → <?php echo htmlspecialchars($route['ville_arrivee']); ?>
                                                        </td>
                                                        <td class="text-end">
                                                            <span class="badge bg-success"><?php echo $route['reservation_count']; ?></span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts Bootstrap et Chart.js pour les graphiques et l'interactivité -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Graphique d'activité des 6 derniers mois (utilisateurs, trajets, réservations)
        const activityChart = document.getElementById('activityChart');
        new Chart(activityChart, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [
                    {
                        label: 'Nouveaux utilisateurs',
                        data: <?php echo json_encode($new_users_data); ?>,
                        borderColor: '#0d6efd',
                        backgroundColor: 'rgba(13, 110, 253, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Nouveaux trajets',
                        data: <?php echo json_encode($new_trips_data); ?>,
                        borderColor: '#198754',
                        backgroundColor: 'rgba(25, 135, 84, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Nouvelles réservations',
                        data: <?php echo json_encode($new_bookings_data); ?>,
                        borderColor: '#6f42c1',
                        backgroundColor: 'rgba(111, 66, 193, 0.1)',
                        tension: 0.4,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                }
            }
        });
        
        // Graphique en camembert pour le statut des réservations
        const bookingStatusChart = document.getElementById('bookingStatusChart');
        new Chart(bookingStatusChart, {
            type: 'doughnut',
            data: {
                labels: ['Confirmées', 'En attente', 'Refusées', 'Annulées'],
                datasets: [{
                    data: [
                        <?php echo $booking_stats['confirmed'] ?? 0; ?>,
                        <?php echo $booking_stats['pending'] ?? 0; ?>,
                        <?php echo $booking_stats['refused'] ?? 0; ?>,
                        <?php echo $booking_stats['canceled'] ?? 0; ?>
                    ],
                    backgroundColor: [
                        '#198754',  // vert - confirmées
                        '#ffc107',  // jaune - en attente
                        '#dc3545',  // rouge - refusées
                        '#6c757d'   // gris - annulées
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                },
                cutout: '65%'
            }
        });
    </script>
</body>
</html>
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

// Taux de change utilisé pour convertir les revenus en dinars tunisiens
$taux_change_eur_dt = 3.4;

// On prépare les requêtes pour obtenir les statistiques principales du site
$queries = [
    'utilisateurs' => "SELECT COUNT(*) as total FROM utilisateurs", // Nombre total d'utilisateurs
    'trajets' => "SELECT COUNT(*) as total FROM trajets",           // Nombre total de trajets
    'reservations' => "SELECT COUNT(*) as total FROM reservations", // Nombre total de réservations
    'avis' => "SELECT COUNT(*) as total FROM avis"                  // Nombre total d'avis
];

// On exécute chaque requête et on stocke les résultats dans un tableau associatif
$stats = [];
foreach ($queries as $key => $query) {
    $stmt = $pdo->query($query);
    $stats[$key] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
}

// On extrait les statistiques principales pour les afficher dans les cartes du dashboard
$total_utilisateurs = $stats['utilisateurs'];
$total_trajets = $stats['trajets'];
$total_reservations = $stats['reservations'];
$total_avis = $stats['avis'];

// --------- Statistiques détaillées pour les graphiques et analyses ---------

// Nombre de trajets par statut (ex : À venir, Terminé, Annulé)
try {
    $stmt = $pdo->query("SELECT statut, COUNT(*) as count FROM trajets GROUP BY statut");
    $trajets_par_statut = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Erreur lors de la récupération des trajets par statut : " . $e->getMessage();
    $trajets_par_statut = [];
}

// Nombre d'utilisateurs inscrits par mois (12 derniers mois)
try {
    $stmt = $pdo->query("SELECT CONCAT(YEAR(date_inscription), '-', LPAD(MONTH(date_inscription), 2, '0')) as mois, COUNT(*) as count 
                         FROM utilisateurs 
                         GROUP BY YEAR(date_inscription), MONTH(date_inscription) 
                         ORDER BY YEAR(date_inscription) DESC, MONTH(date_inscription) DESC 
                         LIMIT 12");
    $utilisateurs_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Erreur lors de la récupération des utilisateurs par mois : " . $e->getMessage();
    $utilisateurs_par_mois = [];
}

// Nombre de trajets publiés par mois (12 derniers mois)
try {
    $stmt = $pdo->query("SELECT CONCAT(YEAR(date_depart), '-', LPAD(MONTH(date_depart), 2, '0')) as mois, COUNT(*) as count 
                         FROM trajets 
                         GROUP BY YEAR(date_depart), MONTH(date_depart) 
                         ORDER BY YEAR(date_depart) DESC, MONTH(date_depart) DESC 
                         LIMIT 12");
    $trajets_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Erreur lors de la récupération des trajets par mois : " . $e->getMessage();
    $trajets_par_mois = [];
}

// Nombre de réservations effectuées par mois (12 derniers mois)
try {
    $stmt = $pdo->query("SELECT CONCAT(YEAR(date_reservation), '-', LPAD(MONTH(date_reservation), 2, '0')) as mois, COUNT(*) as count 
                         FROM reservations 
                         GROUP BY YEAR(date_reservation), MONTH(date_reservation) 
                         ORDER BY YEAR(date_reservation) DESC, MONTH(date_reservation) DESC 
                         LIMIT 12");
    $reservations_par_mois = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Erreur lors de la récupération des réservations par mois : " . $e->getMessage();
    $reservations_par_mois = [];
}

// Villes de départ les plus populaires (top 10)
$stmt = $pdo->query("SELECT ville_depart, COUNT(*) as count 
                     FROM trajets 
                     GROUP BY ville_depart 
                     ORDER BY count DESC 
                     LIMIT 10");
$villes_depart_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Villes d'arrivée les plus populaires (top 10)
$stmt = $pdo->query("SELECT ville_arrivee, COUNT(*) as count 
                     FROM trajets 
                     GROUP BY ville_arrivee 
                     ORDER BY count DESC 
                     LIMIT 10");
$villes_arrivee_populaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Répartition des prix des trajets en différentes tranches (pour un graphique)
$stmt = $pdo->query("SELECT 
                     CASE 
                         WHEN prix < 10 THEN 'Moins de 10€' 
                         WHEN prix >= 10 AND prix < 20 THEN '10€ - 20€' 
                         WHEN prix >= 20 AND prix < 30 THEN '20€ - 30€'
                         WHEN prix >= 30 AND prix < 50 THEN '30€ - 50€'
                         ELSE 'Plus de 50€'
                     END as tranche_prix, 
                     COUNT(*) as count 
                     FROM trajets 
                     GROUP BY tranche_prix 
                     ORDER BY 
                         CASE tranche_prix
                             WHEN 'Moins de 10€' THEN 1
                             WHEN '10€ - 20€' THEN 2
                             WHEN '20€ - 30€' THEN 3
                             WHEN '30€ - 50€' THEN 4
                             WHEN 'Plus de 50€' THEN 5
                         END");
$repartition_prix = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top 10 des conducteurs les plus actifs (ceux qui ont proposé le plus de trajets)
$stmt = $pdo->query("SELECT u.id, u.nom, u.prenom, COUNT(t.id_trajet) as nb_trajets 
                     FROM utilisateurs u 
                     JOIN trajets t ON u.id = t.conducteur_id 
                     GROUP BY u.id, u.nom, u.prenom 
                     ORDER BY nb_trajets DESC 
                     LIMIT 10");
$conducteurs_actifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top 10 des passagers les plus actifs (ceux qui ont réservé le plus de trajets)
$stmt = $pdo->query("SELECT u.id, u.nom, u.prenom, COUNT(r.reserv_id) as nb_reservations 
                     FROM utilisateurs u 
                     JOIN reservations r ON u.id = r.passager_id 
                     GROUP BY u.id, u.nom, u.prenom 
                     ORDER BY nb_reservations DESC 
                     LIMIT 10");
$passagers_actifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calcul du taux d'occupation moyen des trajets terminés (pourcentage de places réservées)
$stmt = $pdo->query("SELECT 
                     IFNULL(ROUND(AVG(
                         (SELECT COUNT(*) FROM reservations r WHERE r.trajet_id = t.id_trajet) / t.places_dispo * 100
                     ), 2), 0) as taux_occupation
                     FROM trajets t 
                     WHERE t.statut = 'Terminé'");
$taux_occupation = $stmt->fetch(PDO::FETCH_ASSOC)['taux_occupation'];

// Calcul du revenu total généré par les trajets (converti en dinars tunisiens)
$stmt = $pdo->query("SELECT IFNULL(SUM(t.prix * (SELECT COUNT(*) FROM reservations r WHERE r.trajet_id = t.id_trajet)) * $taux_change_eur_dt, 0) as revenu_total
                     FROM trajets t");
$revenu_total = $stmt->fetch(PDO::FETCH_ASSOC)['revenu_total'];

// Fonction utilitaire pour compléter les données mensuelles (remplit les mois manquants à zéro)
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

// On prépare les données mensuelles pour les graphiques (utilisateurs, trajets, réservations)
$data_utilisateurs_mois = completeMonthlyData(array_reverse($utilisateurs_par_mois));
$data_trajets_mois = completeMonthlyData(array_reverse($trajets_par_mois));
$data_reservations_mois = completeMonthlyData(array_reverse($reservations_par_mois));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Admin | Covoiturage</title>
    
    <!-- Feuilles de style -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    <!-- Chart.js pour les graphiques -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <?php include_once '../includes/sidebar_admin.php'; ?>

        <div class="main-content">
            <div class="container-fluid px-4">
                <h1 class="mt-4"><i class="fas fa-chart-line me-2"></i>Tableau de bord statistiques</h1>
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item active">Statistiques</li>
                </ol>

                <!-- Statistiques -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-primary text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= number_format($total_utilisateurs, 0, ',', ' '); ?></h3>
                                        <div>Utilisateurs inscrits</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-users fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="gestion_utilisateurs.php">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card bg-success text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= number_format($total_trajets, 0, ',', ' '); ?></h3>
                                        <div>Trajets publiés</div>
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
                                        <h3 class="display-4 mb-0"><?= number_format($total_reservations, 0, ',', ' '); ?></h3>
                                        <div>Réservations effectuées</div>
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
                        <div class="card bg-danger text-white mb-4">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h3 class="display-4 mb-0"><?= number_format($revenu_total, 2, ',', ' '); ?> DT</h3>
                                        <div>Revenu total</div>
                                    </div>
                                    <div class="text-white-50">
                                        <i class="fas fa-tunisian-dinar-sign fa-3x"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small text-white stretched-link" href="#">Voir détails</a>
                                <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Graphiques -->
                <div class="row mb-4">
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Trajets par statut</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="trajetsParStatutChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-user-plus me-2"></i>Inscriptions par mois</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="utilisateursParMoisChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-map-marked-alt me-2"></i>Trajets par mois</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="trajetsParMoisChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-clipboard-check me-2"></i>Réservations par mois</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="reservationsParMoisChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-map-marker-alt me-2"></i>Villes de départ populaires</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="villesDepartChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-flag-checkered me-2"></i>Villes d'arrivée populaires</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="villesArriveeChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-tags me-2"></i>Répartition des prix</h2>
                            </div>
                            <div class="card-body">
                                <canvas id="prixChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-tachometer-alt me-2"></i>Taux d'occupation moyen</h2>
                            </div>
                            <div class="card-body">
                                <div class="progress">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $taux_occupation; ?>%" aria-valuenow="<?= $taux_occupation; ?>" aria-valuemin="0" aria-valuemax="100"><?= $taux_occupation; ?>%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-car me-2"></i>Top 10 conducteurs actifs</h2>
                            </div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <?php $i = 1; foreach ($conducteurs_actifs as $conducteur): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><strong><?= $i++; ?>.</strong> <?= htmlspecialchars($conducteur['prenom'] . ' ' . $conducteur['nom']); ?></span>
                                            <span class="badge bg-primary rounded-pill"><?= $conducteur['nb_trajets']; ?> trajets</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h2 class="mb-0"><i class="fas fa-user-friends me-2"></i>Top 10 passagers actifs</h2>
                            </div>
                            <div class="card-body">
                                <ul class="list-group">
                                    <?php $i = 1; foreach ($passagers_actifs as $passager): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <span><strong><?= $i++; ?>.</strong> <?= htmlspecialchars($passager['prenom'] . ' ' . $passager['nom']); ?></span>
                                            <span class="badge bg-primary rounded-pill"><?= $passager['nb_reservations']; ?> réservations</span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gestion du sidebar collapse/expand
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.querySelector('.sidebar-toggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    document.querySelector('.sidebar').classList.toggle('collapsed');
                    document.querySelector('.main-content').classList.toggle('expanded');
                });
            }
        });

        // Initialisation des graphiques
        document.addEventListener('DOMContentLoaded', function() {
            const chartColors = [
                'rgba(61, 90, 254, 0.7)',  // Bleu principal
                'rgba(0, 200, 83, 0.7)',   // Vert
                'rgba(255, 171, 0, 0.7)',  // Jaune
                'rgba(255, 64, 129, 0.7)', // Rose
                'rgba(156, 39, 176, 0.7)', // Violet
                'rgba(3, 169, 244, 0.7)',  // Bleu clair
                'rgba(0, 188, 212, 0.7)',  // Cyan
                'rgba(255, 87, 34, 0.7)',  // Orange
                'rgba(121, 85, 72, 0.7)',  // Marron
                'rgba(96, 125, 139, 0.7)'  // Bleu gris
            ];

            const commonOptions = {
                responsive: true,
                maintainAspectRatio: true,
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

            // Trajets par statut (Doughnut)
            const trajetsParStatutChart = new Chart(document.getElementById('trajetsParStatutChart'), {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode(array_column($trajets_par_statut, 'statut')); ?>,
                    datasets: [{
                        data: <?= json_encode(array_column($trajets_par_statut, 'count')); ?>,
                        backgroundColor: chartColors.slice(0, <?= count($trajets_par_statut); ?>),
                        borderColor: chartColors.slice(0, <?= count($trajets_par_statut); ?>).map(c => c.replace('0.7', '1')),
                        borderWidth: 1
                    }]
                },
                options: {
                    ...commonOptions,
                    cutout: '40%',
                    plugins: {
                        ...commonOptions.plugins,
                        legend: { ...commonOptions.plugins.legend, position: 'right' }
                    }
                }
            });

            // Inscriptions par mois (Line)
            const utilisateursParMoisChart = new Chart(document.getElementById('utilisateursParMoisChart'), {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($data_utilisateurs_mois, 'month')); ?>,
                    datasets: [{
                        label: 'Nouveaux utilisateurs',
                        data: <?= json_encode(array_column($data_utilisateurs_mois, 'count')); ?>,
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
                        y: { beginAtZero: true, grid: { drawBorder: false } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Trajets par mois (Bar)
            const trajetsParMoisChart = new Chart(document.getElementById('trajetsParMoisChart'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($data_trajets_mois, 'month')); ?>,
                    datasets: [{
                        label: 'Trajets publiés',
                        data: <?= json_encode(array_column($data_trajets_mois, 'count')); ?>,
                        backgroundColor: chartColors[1],
                        borderColor: chartColors[1].replace('0.7', '1'),
                        borderWidth: 1
                    }]
                },
                options: {
                    ...commonOptions,
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.05)' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Réservations par mois (Line)
            const reservationsParMoisChart = new Chart(document.getElementById('reservationsParMoisChart'), {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($data_reservations_mois, 'month')); ?>,
                    datasets: [{
                        label: 'Réservations',
                        data: <?= json_encode(array_column($data_reservations_mois, 'count')); ?>,
                        backgroundColor: 'transparent',
                        borderColor: chartColors[2].replace('0.7', '1'),
                        borderWidth: 3,
                        pointBackgroundColor: chartColors[2].replace('0.7', '1'),
                        tension: 0.4
                    }]
                },
                options: {
                    ...commonOptions,
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.05)' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Villes de départ (Horizontal Bar)
            const villesDepartChart = new Chart(document.getElementById('villesDepartChart'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($villes_depart_populaires, 'ville_depart')); ?>,
                    datasets: [{
                        label: 'Nombre de trajets',
                        data: <?= json_encode(array_column($villes_depart_populaires, 'count')); ?>,
                        backgroundColor: chartColors[3],
                        borderColor: chartColors[3].replace('0.7', '1'),
                        borderWidth: 1
                    }]
                },
                options: {
                    ...commonOptions,
                    indexAxis: 'y',
                    scales: {
                        x: { beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.05)' } },
                        y: { grid: { display: false } }
                    },
                    plugins: { ...commonOptions.plugins, legend: { display: false } }
                }
            });

            // Villes d'arrivée (Horizontal Bar)
            const villesArriveeChart = new Chart(document.getElementById('villesArriveeChart'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($villes_arrivee_populaires, 'ville_arrivee')); ?>,
                    datasets: [{
                        label: 'Nombre de trajets',
                        data: <?= json_encode(array_column($villes_arrivee_populaires, 'count')); ?>,
                        backgroundColor: chartColors[4],
                        borderColor: chartColors[4].replace('0.7', '1'),
                        borderWidth: 1
                    }]
                },
                options: {
                    ...commonOptions,
                    indexAxis: 'y',
                    scales: {
                        x: { beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.05)' } },
                        y: { grid: { display: false } }
                    },
                    plugins: { ...commonOptions.plugins, legend: { display: false } }
                }
            });

            // Répartition des prix (Bar)
            const prixChart = new Chart(document.getElementById('prixChart'), {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_column($repartition_prix, 'tranche_prix')); ?>,
                    datasets: [{
                        label: 'Nombre de trajets',
                        data: <?= json_encode(array_column($repartition_prix, 'count')); ?>,
                        backgroundColor: chartColors[5],
                        borderColor: chartColors[5].replace('0.7', '1'),
                        borderWidth: 1
                    }]
                },
                options: {
                    ...commonOptions,
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.05)' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        });

        // Animation de la barre de progression
        document.addEventListener('DOMContentLoaded', function() {
            const progressBar = document.querySelector('.progress-bar');
            if (progressBar) {
                setTimeout(() => {
                    progressBar.style.transition = 'width 1s ease';
                    progressBar.style.width = '<?= $taux_occupation; ?>%';
                }, 300);
            }
        });
    </script>

    <style>
        /* Styles spécifiques à la page statistiques */
        .card {
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .badge {
            font-size: 0.9em;
            padding: 0.5em 0.75em;
        }
        
        .list-group-item {
            transition: background-color 0.2s ease-in-out;
        }
        
        .list-group-item:hover {
            background-color: rgba(0, 123, 255, 0.05);
        }
        
        .progress {
            height: 1.5rem;
        }
        
        .progress-bar {
            transition: width 1s ease;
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
        }
    </style>
</body>
</html>
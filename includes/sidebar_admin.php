<?php
// Déterminer la page active pour mettre en évidence le lien correspondant dans le menu
$current_page = basename($_SERVER['PHP_SELF']);

// Vérifier que l'utilisateur est un administrateur
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Rediriger vers la page de connexion si non autorisé
    header('Location: ../pages/connexion.php');
    exit();
}

// Récupérer les alertes/notifications pour l'admin (statistiques rapides)
try {
    // Nouvelles inscriptions utilisateurs (dernières 24h)
    $yesterday = date('Y-m-d H:i:s', strtotime('-24 hours'));
    $stmt = $pdo->prepare("SELECT COUNT(*) AS new_users FROM utilisateurs WHERE date_inscription >= ?");
    $stmt->execute([$yesterday]);
    $new_users = $stmt->fetch(PDO::FETCH_ASSOC)['new_users'];
    
    // Trajets créés aujourd'hui
    $today = date('Y-m-d 00:00:00');
    $stmt = $pdo->prepare("SELECT COUNT(*) AS new_trips FROM trajets WHERE date_creation >= ?");
    $stmt->execute([$today]);
    $new_trips = $stmt->fetch(PDO::FETCH_ASSOC)['new_trips'];
    
    // Réservations en attente de validation
    $stmt = $pdo->prepare("SELECT COUNT(*) AS pending_bookings FROM reservations WHERE statut = 'en attente'");
    $stmt->execute();
    $pending_bookings = $stmt->fetch(PDO::FETCH_ASSOC)['pending_bookings'];
    
    // Trajets ayant lieu aujourd'hui
    $today_date = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT COUNT(*) AS today_trips FROM trajets WHERE date_depart = ?");
    $stmt->execute([$today_date]);
    $today_trips = $stmt->fetch(PDO::FETCH_ASSOC)['today_trips'];
    
    // Permis de conduire en attente de validation
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE est_conducteur = 1 AND numero_permis IS NOT NULL AND permis_valide = 0");
    $pending_permits = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

} catch (PDOException $e) {
    // En cas d'erreur, initialiser les compteurs à zéro
    $new_users = $new_trips = $pending_bookings = $today_trips = $pending_permits = 0;
}
?>

<div class="admin-sidebar" style="background-color: #fff0f0; color: #333333;">
    <!-- En-tête de la barre latérale admin -->
    <div class="sidebar-header p-3 border-bottom" style="border-color: #87ceeb;">
        <h3 class="text-center">
            <i class="bi bi-speedometer2 me-2" style="color: #87ceeb;"></i>
            Administration
        </h3>
        <div class="text-center small text-muted">
            Connecté en tant qu'administrateur
        </div>
    </div>
    
    <!-- Menu de navigation admin -->
    <div class="sidebar-menu p-2">
        <ul class="nav flex-column">
            <!-- Lien vers le tableau de bord -->
            <li class="nav-item">
                <a class="nav-link <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>" href="dashboard.php" style="color: #333333;">
                    <i class="bi bi-house-door me-2" style="color: #87ceeb;"></i> Tableau de bord
                    <?php if ($new_users > 0 || $new_trips > 0): ?>
                        <span class="badge" style="background-color: #ff69b4; color: white;" class="ms-2"><?php echo $new_users + $new_trips; ?> new</span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Lien vers la gestion des utilisateurs -->
            <li class="nav-item mt-2">
                <a class="nav-link <?php echo ($current_page == 'gestion_utilisateurs.php') ? 'active' : ''; ?>" href="gestion_utilisateurs.php" style="color: #333333;">
                    <i class="bi bi-people me-2" style="color: #87ceeb;"></i> Gestion des utilisateurs
                    <?php if ($new_users > 0): ?>
                        <span class="badge" style="background-color: #87ceeb; color: white;" class="ms-2"><?php echo $new_users; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Lien vers la gestion des trajets -->
            <li class="nav-item mt-2">
                <a class="nav-link <?php echo ($current_page == 'gestion_trajets.php') ? 'active' : ''; ?>" href="gestion_trajets.php" style="color: #333333;">
                    <i class="bi bi-geo-alt me-2" style="color: #87ceeb;"></i> Gestion des trajets
                    <?php if ($new_trips > 0): ?>
                        <span class="badge" style="background-color: #87ceeb; color: white;" class="ms-2"><?php echo $new_trips; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Lien vers la gestion des réservations -->
            <li class="nav-item mt-2">
                <a class="nav-link <?php echo ($current_page == 'gestion_reservations.php') ? 'active' : ''; ?>" href="gestion_reservations.php" style="color: #333333;">
                    <i class="bi bi-bookmark-check me-2" style="color: #87ceeb;"></i> Gestion des réservations
                    <?php if ($pending_bookings > 0): ?>
                        <span class="badge" style="background-color: #fff3cd; color: #333333;" class="ms-2"><?php echo $pending_bookings; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Lien vers la validation des permis de conduire -->
            <li class="nav-item mt-2">
                <a class="nav-link <?php echo ($current_page == 'admin_valider_permis.php') ? 'active' : ''; ?>" href="admin_valider_permis.php" style="color: #333333;">
                    <i class="bi bi-shield-check me-2" style="color: #87ceeb;"></i> Validation des permis
                    <?php if ($pending_permits > 0): ?>
                        <span class="badge" style="background-color: #fff3cd; color: #333333;" class="ms-2"><?php echo $pending_permits; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <!-- Lien vers la page de statistiques -->
            <li class="nav-item mt-2">
                <a class="nav-link <?php echo ($current_page == 'statistiques.php') ? 'active' : ''; ?>" href="statistiques.php" style="color: #333333;">
                    <i class="bi bi-bar-chart me-2" style="color: #87ceeb;"></i> Statistiques
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Bloc d'informations rapides sur la journée -->
    <div class="sidebar-info p-3 mt-auto">
        <div class="card" style="background-color: #ff69b4; color: white; border: 1px solid #87ceeb;">
            <div class="card-body p-2">
                <h6 class="card-title">
                    <i class="bi bi-info-circle me-2"></i>Aujourd'hui
                </h6>
                <ul class="list-unstyled small mb-0">
                    <li><i class="bi bi-calendar-event me-1" style="color: #87ceeb;"></i> <?php echo date('d/m/Y'); ?></li>
                    <li><i class="bi bi-car-front me-1" style="color: #87ceeb;"></i> <?php echo $today_trips; ?> trajets programmés</li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Pied de la barre latérale : liens rapides vers le site public et la déconnexion -->
    <div class="sidebar-footer border-top p-3" style="border-color: #87ceeb;">
        <div class="d-flex justify-content-between">
            <a href="../index.php" class="btn btn-sm" style="color: #333333; border: 1px solid #87ceeb; background-color: #fff0f0;" title="Retour au site">
                <i class="bi bi-box-arrow-left" style="color: #87ceeb;"></i> Site
            </a>
            <a href="../pages/deconnexion.php" class="btn btn-sm" style="background-color: #ff69b4; color: white; border: 1px solid #87ceeb;" title="Déconnexion">
                <i class="bi bi-power" style="color: #87ceeb;"></i> Déconnexion
            </a>
        </div>
    </div>
</div>

<style>
/* Styles pour la barre latérale admin (fixée à gauche, couleurs personnalisées) */
.admin-sidebar {
    display: flex;
    flex-direction: column;
    width: 280px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    overflow-y: auto;
    z-index: 1000;
    background-color: #fff0f0;
    color: #333333;
    border-right: 2px solid #87ceeb;
}

.sidebar-menu {
    flex-grow: 1;
}

.sidebar-menu .nav-link {
    color: #333333;
    border-radius: 5px;
    padding: 10px 15px;
    transition: all 0.3s;
}

.sidebar-menu .nav-link:hover {
    background-color: rgba(255, 105, 180, 0.1);
    color: #ff69b4;
}

.sidebar-menu .nav-link.active {
    background-color: #ff69b4;
    color: white;
}

.main-content {
    margin-left: 280px;
    padding: 20px;
    min-height: 100vh;
}

/* Responsive pour petits écrans : la sidebar devient plus étroite et n'affiche que les icônes */
@media (max-width: 768px) {
    .admin-sidebar {
        width: 60px;
    }
    
    .admin-sidebar .sidebar-header h3,
    .admin-sidebar .text-muted,
    .admin-sidebar .nav-link span,
    .admin-sidebar .sidebar-info,
    .admin-sidebar .sidebar-footer span {
        display: none;
    }
    
    .admin-sidebar .nav-link {
        text-align: center;
        padding: 10px;
    }
    
    .admin-sidebar .nav-link i {
        font-size: 1.25rem;
        margin: 0 !important;
    }
    
    .admin-sidebar .sidebar-footer {
        text-align: center;
    }
    
    .admin-sidebar .sidebar-footer .btn {
        padding: 5px;
        margin: 0 auto;
        display: block;
    }
    
    .main-content {
        margin-left: 60px;
    }
}
</style>
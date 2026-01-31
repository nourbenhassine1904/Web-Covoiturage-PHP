<?php
// Activer l'affichage des erreurs pour le débogage (à désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // Démarre la session pour accéder aux variables de session

include '../includes/header.php'; // Inclut le header du site
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)

// Vérification de la session et du rôle de conducteur
if (!isUserLoggedIn()) { // Vérifie si l'utilisateur est connecté (fonction utilitaire)
    redirect('connexion.php'); // Redirige vers la page de connexion si non connecté
}

$user_id = $_SESSION['user_id']; // Récupère l'ID de l'utilisateur connecté

// Vérifier si l'utilisateur est un conducteur
$stmt_check = $conn->prepare("SELECT est_conducteur, role FROM utilisateurs WHERE id = ?");
$stmt_check->execute([$user_id]);
$user = $stmt_check->fetch(PDO::FETCH_ASSOC);

if (!$user || ($user['est_conducteur'] != 1 && $user['role'] != 'conducteur')) {
    // Si l'utilisateur n'est pas conducteur, affiche un message d'erreur et arrête le script
    echo "<div class='alert alert-danger'>Vous n'êtes pas autorisé à accéder à cette page.</div>";
    include '../includes/footer.php';
    exit;
}

// Récupérer les trajets du conducteur avec le véhicule associé
$stmt_trajets = $conn->prepare("SELECT t.*, u.vehicule 
                                FROM trajets t 
                                INNER JOIN utilisateurs u ON t.conducteur_id = u.id 
                                WHERE t.conducteur_id = ? 
                                ORDER BY date_depart ASC, heure_depart ASC");
$stmt_trajets->execute([$user_id]);
$trajets = $stmt_trajets->fetchAll(PDO::FETCH_ASSOC); // Tableau de tous les trajets du conducteur
?>

<div class="container py-5">
    <h1 class="text-center mb-5 text-gradient animate__animated animate__fadeIn">
        <i class="fas fa-car me-2" style="color: #87ceeb;"></i>
        Mes trajets
    </h1>

    <div class="row">
        <div class="col-lg-12">
            <?php if (count($trajets) > 0) : ?>
                <?php foreach ($trajets as $trajet) : 
                    // Calcule l'heure de départ et l'heure d'arrivée estimée (+4h)
                    $heure_depart = date('H:i', strtotime($trajet['heure_depart']));
                    $heure_arrivee = date('H:i', strtotime($trajet['heure_depart'] . ' +4 hours'));
                    $isAvailable = $trajet['places_dispo'] > 0; // Vérifie si des places sont disponibles
                ?>
                <div class="card mb-4 trajet-card shadow-lg rounded-4 animate__animated animate__fadeInUp" style="background-color: #fff0f0; border: 2px solid #87ceeb;">
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <!-- Affiche le trajet (départ -> arrivée) -->
                                <h5 class="mb-3 text-dark fw-bold" style="color: #ff69b4;"><?php echo htmlspecialchars($trajet['ville_depart']); ?> <i class="fas fa-arrow-right" style="color: #ff69b4;"></i> <?php echo htmlspecialchars($trajet['ville_arrivee']); ?></h5>
                                <div class="row mb-3">
                                    <div class="col-md-5">
                                        <div class="trajet-details">
                                            <i class="fas fa-map-marker-alt" style="color: #87ceeb; font-size: 1.2rem;"></i>
                                            <span class="text-muted"><?php echo htmlspecialchars($trajet['ville_depart']); ?></span>
                                        </div>
                                        <div class="trajet-details">
                                            <i class="fas fa-clock" style="color: #87ceeb; font-size: 1.2rem;"></i>
                                            <span class="text-muted"><?php echo $heure_depart; ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-2 d-flex justify-content-center align-items-center">
                                        <!-- Flèche de l'itinéraire -->
                                        <div class="timeline-arrow">
                                            <svg width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="#ff69b4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-arrow-right">
                                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                                <polyline points="12 5 19 12 12 19"></polyline>
                                            </svg>
                                            <small class="text-muted">~4h</small>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="trajet-details">
                                            <i class="fas fa-map-marker-alt" style="color: #87ceeb; font-size: 1.2rem;"></i>
                                            <span class="text-muted"><?php echo htmlspecialchars($trajet['ville_arrivee']); ?></span>
                                        </div>
                                        <div class="trajet-details">
                                            <i class="fas fa-clock" style="color: #87ceeb; font-size: 1.2rem;"></i>
                                            <span class="text-muted"><?php echo $heure_arrivee; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <!-- Date du trajet -->
                                    <span class="badge" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                                        <i class="fas fa-calendar-alt me-1" style="color: #87ceeb;"></i> <?php echo date('d/m/Y', strtotime($trajet['date_depart'])); ?>
                                    </span>
                                    <!-- Véhicule utilisé -->
                                    <span class="badge" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                                        <i class="fas fa-car-side me-1" style="color: #87ceeb;"></i> 
                                        <?php echo isset($trajet['vehicule']) ? htmlspecialchars($trajet['vehicule']) : 'Véhicule non précisé'; ?>
                                    </span>
                                    <!-- Badge climatisation si activée -->
                                    <?php if ($trajet['climatisation']) : ?>
                                    <span class="badge" style="background-color: #fff3cd; border: 1px solid #87ceeb; color: #333333;">
                                        <i class="fas fa-snowflake me-1" style="color: #87ceeb;"></i> Climatisation
                                    </span>
                                    <?php endif; ?>
                                    <!-- Badge fumeur/non-fumeur -->
                                    <?php if (!$trajet['accepte_fumeur']) : ?>
                                    <span class="badge" style="background-color: #fdeded; border: 1px solid #ff69b4; color: #333333;">
                                        <i class="fas fa-smoking-ban me-1" style="color: #ff69b4;"></i> Non-fumeur
                                    </span>
                                    <?php else : ?>
                                    <span class="badge" style="background-color: #fff3cd; border: 1px solid #87ceeb; color: #333333;">
                                        <i class="fas fa-smoking me-1" style="color: #87ceeb;"></i> Fumeur accepté
                                    </span>
                                    <?php endif; ?>
                                    <!-- Badge disponibilité -->
                                    <span class="badge" style="background-color: <?php echo $isAvailable ? '#e6f4ea' : '#fdeded'; ?>; border: 1px solid <?php echo $isAvailable ? '#87ceeb' : '#ff69b4'; ?>; color: #333333;">
                                        <i class="fas fa-users me-1" style="color: <?php echo $isAvailable ? '#87ceeb' : '#ff69b4'; ?>;"></i> <?php echo $isAvailable ? 'Disponible' : 'Complet'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4 text-center text-md-end mt-3 mt-md-0">
                                <!-- Affiche le prix du trajet -->
                                <div class="trajet-price" style="font-size: 2rem; font-weight: bold; color: #ff69b4;">
                                    <?php echo number_format($trajet['prix'], 1); ?> <span style="color: #ff69b4;">DT</span>
                                </div>
                                <div class="mt-3">
                                    <!-- Nombre de places disponibles -->
                                    <small class="text-muted mb-2 d-block">
                                        <i class="fas fa-users me-1" style="color: #87ceeb;"></i> <?php echo $trajet['places_dispo']; ?> place<?php echo ($trajet['places_dispo'] > 1) ? 's' : ''; ?> disponible<?php echo ($trajet['places_dispo'] > 1) ? 's' : ''; ?>
                                    </small>
                                    <!-- Lien pour supprimer le trajet -->
                                    <a href="supprimer_trajet.php?id_trajet=<?php echo $trajet['id_trajet']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce trajet ?');">Supprimer</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else : ?>
                <!-- Message si aucun trajet n'est enregistré -->
                <div class="alert alert-warning text-center animate__animated animate__bounceIn" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                    <i class="fas fa-exclamation-triangle me-2" style="color: #87ceeb;"></i>
                    Vous n'avez aucun trajet enregistré.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Styles CSS -->
<style>
.text-gradient {
    background: linear-gradient(90deg, #ff69b4, #ff99cc);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.trajet-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    border-radius: 15px;
}
.trajet-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 1rem 3rem rgba(255, 105, 180, 0.2);
}

.trajet-details { margin-bottom: 0.5rem; }
.trajet-details i { width: 20px; margin-right: 8px; }
.timeline-arrow { text-align: center; }
.badge { font-weight: normal; padding: 0.5em 0.8em; border-radius: 10px; }
</style>

<?php include '../includes/footer.php'; // Inclut le footer du site ?>
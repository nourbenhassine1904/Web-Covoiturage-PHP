<?php
// Activer l'affichage des erreurs pour le débogage (à désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // Démarre la session pour accéder aux variables de session
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)

// Vérifier la connexion à la base de données
if (!$conn) {
    die("Connexion à la base de données échouée."); // Arrête le script si la connexion échoue
}

// Vérifier si l'utilisateur est connecté
if (!isUserLoggedIn()) {
    $_SESSION['error'] = "Vous devez être connecté pour réserver un trajet."; // Message d'erreur
    header("Location: connexion.php"); // Redirige vers la page de connexion
    exit();
}

// Récupérer les paramètres de la requête (ID du trajet, nombre de passagers, action)
$trajet_id = isset($_GET['trajet_id']) ? intval($_GET['trajet_id']) : 0;
$passagers = isset($_GET['passagers']) ? max(1, min(5, intval($_GET['passagers']))) : 1;
$action = isset($_GET['action']) ? htmlspecialchars($_GET['action']) : '';

// Vérifier que l'ID du trajet est valide
if ($trajet_id <= 0) {
    $_SESSION['error'] = "Trajet invalide.";
    header("Location: recherche_trajet.php"); // Redirige vers la recherche si l'ID est invalide
    exit();
}

$user_id = $_SESSION['user_id']; // Récupère l'ID de l'utilisateur connecté

// Vérifier si le trajet existe et récupérer les informations du trajet et du conducteur
try {
    $stmt = $conn->prepare("SELECT t.*, u.nom, u.prenom 
                            FROM trajets t 
                            INNER JOIN utilisateurs u ON t.conducteur_id = u.id 
                            WHERE t.id_trajet = ? AND t.statut = 'actif'");
    $stmt->execute([$trajet_id]);
    $trajet = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$trajet) {
        $_SESSION['error'] = "Trajet introuvable ou non disponible.";
        header("Location: recherche_trajet.php"); // Redirige si le trajet n'existe pas
        exit();
    }

    // Vérifier les places disponibles pour ce trajet
    $stmt = $conn->prepare("SELECT SUM(places_reservee) as total 
                            FROM reservations 
                            WHERE trajet_id = ? AND statut IN ('confirmée', 'en attente')");
    $stmt->execute([$trajet_id]);
    $places_reservees = (int)$stmt->fetchColumn();
    $places_dispo = $trajet['places_dispo'] - $places_reservees; // Calcule les places restantes

    if ($places_dispo < $passagers) {
        $_SESSION['error'] = "Il n'y a pas assez de places disponibles pour ce trajet.";
        header("Location: recherche_trajet.php"); // Redirige si pas assez de places
        exit();
    }

    // Vérifier si l'utilisateur a déjà une réservation pour ce trajet
    $stmt = $conn->prepare("SELECT * FROM reservations 
                            WHERE trajet_id = ? AND passager_id = ? AND statut IN ('confirmée', 'en attente')");
    $stmt->execute([$trajet_id, $user_id]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "Vous avez déjà une réservation pour ce trajet.";
        header("Location: recherche_trajet.php"); // Redirige si déjà réservé
        exit();
    }

    // Si l'action est "reserve", on effectue la réservation
    if ($action === 'reserve') {
        // Insérer la réservation avec le statut "en attente"
        $stmt = $conn->prepare("INSERT INTO reservations (trajet_id, passager_id, places_reservee, statut, date_reservation) 
                                VALUES (?, ?, ?, 'en attente', NOW())");
        $stmt->execute([$trajet_id, $user_id, $passagers]);

        // Ajouter une notification pour le conducteur du trajet
        $message = "Nouvelle réservation en attente de " . htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) . " pour votre trajet de " . 
                   htmlspecialchars($trajet['ville_depart']) . " à " . htmlspecialchars($trajet['ville_arrivee']) . ".";
        $stmt = $conn->prepare("INSERT INTO notifications (utilisateur_id, message, date_notification, statut) 
                                VALUES (?, ?, NOW(), 'non_lue')");
        $stmt->execute([$trajet['conducteur_id'], $message]);

        $_SESSION['success'] = "Réservation effectuée avec succès ! En attente de confirmation par le conducteur.";
        header("Location: recherche_trajet.php"); // Redirige après réservation
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Erreur lors de la réservation : " . $e->getMessage();
    header("Location: recherche_trajet.php"); // Redirige en cas d'erreur
    exit();
}
?>

<div class="container py-5">
    <h1 class="text-center mb-5 text-gradient">
        <i class="fas fa-ticket-alt me-2"></i>
        Confirmer votre réservation
    </h1>

    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-body">
            <h5 class="card-title mb-4 text-gradient">Détails du trajet</h5>
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="trajet-details">
                        <i class="fas fa-map-marker-alt"></i>
                        <strong>Départ :</strong> <?php echo htmlspecialchars($trajet['ville_depart']); ?>
                    </div>
                    <div class="trajet-details">
                        <i class="fas fa-clock"></i>
                        <span><?php echo date('H:i', strtotime($trajet['heure_depart'])); ?></span>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="trajet-details">
                        <i class="fas fa-map-marker-alt"></i>
                        <strong>Arrivée :</strong> <?php echo htmlspecialchars($trajet['ville_arrivee']); ?>
                    </div>
                    <div class="trajet-details">
                        <i class="fas fa-clock"></i>
                        <span><?php echo date('H:i', strtotime($trajet['heure_depart'] . ' +4 hours')); ?></span>
                    </div>
                </div>
            </div>
            <div class="mb-3">
                <strong>Conducteur :</strong> <?php echo htmlspecialchars($trajet['prenom'] . ' ' . $trajet['nom']); ?>
            </div>
            <div class="mb-3">
                <strong>Prix :</strong> <?php echo number_format($trajet['prix'], 1); ?> DT
            </div>
            <div class="mb-3">
                <strong>Nombre de passagers :</strong> <?php echo $passagers; ?>
            </div>
            <div class="mb-3">
                <strong>Places disponibles :</strong> <?php echo $places_dispo; ?>
            </div>

            <div class="d-flex justify-content-center gap-3">
                <!-- Bouton pour annuler et revenir à la recherche -->
                <a href="recherche_trajet.php" class="btn btn-secondary rounded-pill">
                    Annuler
                </a>
                <!-- Bouton pour confirmer la réservation (relance la page avec action=reserve) -->
                <a href="?trajet_id=<?php echo $trajet_id; ?>&passagers=<?php echo $passagers; ?>&action=reserve" class="btn btn-primary rounded-pill">
                    Confirmer la réservation
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Styles CSS spécifiques à cette page -->
<style>
.text-gradient {
    background: linear-gradient(90deg, #0d6efd, #1a73e8);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.trajet-details {
    margin-bottom: 0.5rem;
    font-size: 1rem;
}

.trajet-details i {
    width: 20px;
    color: #6c757d;
    margin-right: 8px;
}

.btn-primary {
    background: linear-gradient(90deg, #0d6efd, #1a73e8);
    border: none;
    transition: background 0.3s ease, transform 0.3s ease;
}

.btn-primary:hover {
    background: linear-gradient(90deg, #1a73e8, #0d6efd);
    transform: scale(1.02);
}

.btn-secondary {
    transition: transform 0.3s ease;
}

.btn-secondary:hover {
    transform: scale(1.02);
}
</style>

<?php include '../includes/footer.php'; // Inclut le footer du site ?>
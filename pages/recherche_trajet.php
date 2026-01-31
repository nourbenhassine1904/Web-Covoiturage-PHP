<?php 
// Activer l'affichage des erreurs pour le débogage (à désactiver en production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start(); // Démarre la session pour accéder aux variables de session
include '../includes/header.php'; // Inclut le header du site
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)

// Vérifier la connexion à la base de données
if (!$conn) {
    die("Connexion à la base de données échouée.");
}

// Test de la connexion avec une requête simple
try {
    $test = $conn->query("SELECT 1");
    if ($test->fetchColumn() !== 1) {
        die("Problème avec la connexion à la base de données.");
    }
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Vérification de la session utilisateur (déconnexion si inactif trop longtemps)
if (isUserLoggedIn()) {
    $_SESSION['last_activity'] = time();
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_DURATION)) {
        session_unset();
        session_destroy();
        redirect('connexion.php');
    }
}

// Récupérer la liste des conducteurs pour le filtre du formulaire
try {
    $stmt_conducteurs = $conn->prepare("SELECT id, prenom, nom FROM utilisateurs WHERE role = 'conducteur' ORDER BY prenom, nom");
    $stmt_conducteurs->execute();
    $conducteurs = $stmt_conducteurs->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur lors de la récupération des conducteurs : " . $e->getMessage());
}

// Initialisation des variables de recherche à partir des paramètres GET
$ville_depart = isset($_GET['depart']) ? htmlspecialchars(trim($_GET['depart'])) : '';
$ville_arrivee = isset($_GET['arrivee']) ? htmlspecialchars(trim($_GET['arrivee'])) : '';
$date_depart = isset($_GET['date']) ? htmlspecialchars($_GET['date']) : '';
$passagers = isset($_GET['passagers']) ? max(1, min(5, intval($_GET['passagers']))) : 1;
$prix_max = isset($_GET['prix_max']) && $_GET['prix_max'] !== '' ? max(0, intval($_GET['prix_max'])) : null;
$ignore_prix_max = isset($_GET['ignore_prix_max']) ? 1 : 0;
$accepte_fumeur = isset($_GET['accepte_fumeur']) ? 1 : 0;
$climatisation = isset($_GET['climatisation']) ? 1 : 0;
$conducteur_id = isset($_GET['conducteur_id']) && !empty($_GET['conducteur_id']) ? intval($_GET['conducteur_id']) : null;

// Construction de la requête SQL pour récupérer les trajets selon les critères
$sql = "SELECT t.*, u.nom, u.prenom, u.id as user_id, u.vehicule, 
        COALESCE((SELECT AVG(note) FROM avis WHERE avis.auteur_id = u.id), 0) as note_moyenne,
        (SELECT COUNT(*) FROM avis WHERE avis.auteur_id = u.id) as nb_avis
        FROM trajets t 
        INNER JOIN utilisateurs u ON t.conducteur_id = u.id
        WHERE t.statut = 'actif'";
$params = [];

// Ajout des conditions de recherche selon les filtres du formulaire
if (!empty($ville_depart)) {
    $sql .= " AND ville_depart LIKE ?";
    $params[] = "%$ville_depart%";
}
if (!empty($ville_arrivee)) {
    $sql .= " AND ville_arrivee LIKE ?";
    $params[] = "%$ville_arrivee%";
}
if (!empty($date_depart)) {
    $sql .= " AND date_depart >= ?";
    $params[] = $date_depart;
}
if ($prix_max !== null && !$ignore_prix_max) {
    $sql .= " AND prix <= ?";
    $params[] = $prix_max;
}
if ($accepte_fumeur) {
    $sql .= " AND accepte_fumeur = 1";
}
if ($climatisation) {
    $sql .= " AND climatisation = 1";
}
if ($conducteur_id !== null) {
    $sql .= " AND t.conducteur_id = ?";
    $params[] = $conducteur_id;
}

// Tri des résultats selon le choix de l'utilisateur
$orderBy = isset($_GET['tri']) ? $_GET['tri'] : 'date_depart';
switch ($orderBy) {
    case 'heure':
        $sql .= " ORDER BY date_depart ASC, heure_depart ASC";
        break;
    case 'note':
        $sql .= " ORDER BY note_moyenne DESC";
        break;
    case 'prix':
        $sql .= " ORDER BY prix ASC";
        break;
    case 'date_depart':
    default:
        $sql .= " ORDER BY date_depart ASC, heure_depart ASC";
        break;
}

// Préparation et exécution de la requête SQL pour récupérer les trajets
try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $trajets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer dynamiquement les places disponibles et vérifier les réservations pour chaque trajet
    $user_id = isUserLoggedIn() ? $_SESSION['user_id'] : null;
    foreach ($trajets as &$trajet) {
        // Calcul des places disponibles (places totales - réservées)
        $stmt = $conn->prepare("SELECT SUM(places_reservee) as total FROM reservations WHERE trajet_id = ? AND statut IN ('confirmée', 'en attente')");
        $stmt->execute([$trajet['id_trajet']]);
        $places_reservees = (int)$stmt->fetchColumn();
        $trajet['places_dispo'] = $trajet['places_dispo'] - $places_reservees;

        // Vérifier si l'utilisateur a une réservation "en attente" pour ce trajet
        $trajet['has_pending_reservation'] = false;
        if ($user_id) {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM reservations WHERE trajet_id = ? AND passager_id = ? AND statut = 'en attente'");
            $stmt->execute([$trajet['id_trajet'], $user_id]);
            $trajet['has_pending_reservation'] = $stmt->fetchColumn() > 0;
        }
    }
    unset($trajet);
    
    // Filtrer les trajets ayant assez de places disponibles pour le nombre de passagers demandé
    $trajets = array_filter($trajets, fn($t) => $t['places_dispo'] >= $passagers);
    $count = count($trajets); // Nombre total de trajets trouvés
} catch (PDOException $e) {
    die("Erreur lors de la récupération des trajets : " . $e->getMessage());
}

// Message personnalisé si aucun trajet trouvé pour un conducteur précis
$no_trajet_message = '';
if ($conducteur_id !== null && $count === 0) {
    $conducteur = array_filter($conducteurs, fn($c) => $c['id'] == $conducteur_id);
    $conducteur_name = !empty($conducteur) ? reset($conducteur)['prenom'] . ' ' . reset($conducteur)['nom'] : 'le conducteur sélectionné';
    $no_trajet_message = "Aucun trajet disponible pour $conducteur_name avec ces critères.";
}
?>

<!-- Début du contenu HTML -->
<div class="container py-5">
    <h1 class="text-center mb-5 text-gradient">
        <i class="fas fa-search me-2" style="color: #87ceeb;"></i>
        Rechercher un trajet
    </h1>
    
    <!-- Affichage des messages de feedback (succès ou erreur) -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" style="background-color: #e6f4ea; border: 1px solid #87ceeb;">
            <?php echo htmlspecialchars($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            <?php unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert" style="background-color: #fdeded; border: 1px solid #ff69b4;">
            <?php echo htmlspecialchars($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            <?php unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-lg-4 mb-4 mb-lg-0">
            <!-- Formulaire de recherche de trajets -->
            <div class="card shadow-sm border-0 rounded-3" style="background-color: #fff0f0; border: 2px solid #87ceeb;">
                <div class="card-body">
                    <h5 class="card-title mb-4 text-gradient">Critères de recherche</h5>
                    <form id="searchForm" method="GET" action="">
                        <!-- Champ ville de départ -->
                        <div class="mb-3">
                            <label for="depart" class="form-label" style="color: #333333;">Départ</label>
                            <div class="input-icon">
                                <i class="fas fa-map-marker-alt" style="color: #87ceeb;"></i>
                                <input type="text" class="form-control rounded-3" id="depart" name="depart" 
                                    placeholder="Ville de départ" value="<?php echo htmlspecialchars($ville_depart); ?>" style="border: 1px solid #87ceeb;">
                            </div>
                        </div>
                        <!-- Champ ville d'arrivée -->
                        <div class="mb-3">
                            <label for="arrivee" class="form-label" style="color: #333333;">Arrivée</label>
                            <div class="input-icon">
                                <i class="fas fa-map-marker-alt" style="color: #87ceeb;"></i>
                                <input type="text" class="form-control rounded-3" id="arrivee" name="arrivee" 
                                    placeholder="Ville d'arrivée" value="<?php echo htmlspecialchars($ville_arrivee); ?>" style="border: 1px solid #87ceeb;">
                            </div>
                        </div>
                        <!-- Champ date de départ -->
                        <div class="mb-3">
                            <label for="date" class="form-label" style="color: #333333;">Date (optionnel)</label>
                            <div class="input-icon">
                                <i class="fas fa-calendar" style="color: #87ceeb;"></i>
                                <input type="date" class="form-control rounded-3" id="date" name="date" 
                                    value="<?php echo htmlspecialchars($date_depart); ?>" style="border: 1px solid #87ceeb;">
                            </div>
                        </div>
                        <!-- Sélection du nombre de passagers -->
                        <div class="mb-3">
                            <label for="passagers" class="form-label" style="color: #333333;">Nombre de passagers</label>
                            <select class="form-select rounded-3" id="passagers" name="passagers" style="border: 1px solid #87ceeb;">
                                <?php for ($i = 1; $i <= 5; $i++) : ?>
                                    <option value="<?php echo $i; ?>" <?php echo ($passagers == $i) ? 'selected' : ''; ?>>
                                        <?php echo $i; ?> passager<?php echo ($i > 1) ? 's' : ''; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <!-- Filtre par conducteur -->
                        <div class="mb-3">
                            <label for="conducteur_id" class="form-label" style="color: #333333;">Conducteur</label>
                            <select class="form-select rounded-3" id="conducteur_id" name="conducteur_id" style="border: 1px solid #87ceeb;">
                                <option value="">Tous les conducteurs</option>
                                <?php foreach ($conducteurs as $conducteur): ?>
                                    <option value="<?php echo $conducteur['id']; ?>" <?php echo $conducteur_id == $conducteur['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($conducteur['prenom'] . ' ' . $conducteur['nom']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <hr class="my-4" style="border-color: #87ceeb;">
                        
                        <h6 class="mb-3 text-gradient">Filtres</h6>
                        <!-- Filtre accepte fumeur -->
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="accepte_fumeur" name="accepte_fumeur" 
                                    <?php echo $accepte_fumeur ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="accepte_fumeur" style="color: #333333;">Accepte les fumeurs</label>
                            </div>
                        </div>
                        <!-- Filtre climatisation -->
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="climatisation" name="climatisation" 
                                    <?php echo $climatisation ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="climatisation" style="color: #333333;">Climatisation</label>
                            </div>
                        </div>
                        <!-- Filtre prix maximum -->
                        <div class="mb-3">
                            <label for="prix_max" class="form-label" style="color: #333333;">Prix maximum: <span id="prix_value"><?php echo $prix_max !== null ? $prix_max : 'Non défini'; ?></span> DT</label>
                            <input type="range" class="form-range" min="0" max="100" step="5" value="<?php echo $prix_max !== null ? $prix_max : 0; ?>" id="prix_max" name="prix_max">
                        </div>
                        <!-- Option pour ignorer le prix maximum -->
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="ignore_prix_max" name="ignore_prix_max" 
                                    <?php echo $ignore_prix_max ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="ignore_prix_max" style="color: #333333;">Ignorer le prix maximum</label>
                            </div>
                        </div>
                        <!-- Bouton de soumission du formulaire -->
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary rounded-pill">
                                <i class="fas fa-search me-2" style="color: #87ceeb;"></i>Rechercher
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Carte interactive des trajets (Leaflet) -->
            <div class="card shadow-sm border-0 rounded-3 mt-4" style="background-color: #fff0f0; border: 2px solid #87ceeb;">
                <div class="card-body text-center">
                    <h5 class="card-title mb-3 text-gradient">Carte des trajets</h5>
                    <div id="trajet-map" style="height: 200px; border-radius: 10px;"></div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <!-- Résultats de recherche -->
            <div class="alert alert-info mb-4 rounded-3" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                <i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i>
                <span id="result-count"><?php echo $count; ?> trajet<?php echo ($count > 1) ? 's trouvés' : ' trouvé'; ?></span>
                <?php if (!empty($ville_depart) && !empty($ville_arrivee)) : ?>
                    de <?php echo htmlspecialchars($ville_depart); ?> à <?php echo htmlspecialchars($ville_arrivee); ?>
                <?php endif; ?>
                <?php if (!empty($date_depart)) : ?>
                    le <?php echo date('d/m/Y', strtotime($date_depart)); ?>
                <?php endif; ?>
            </div>
            
            <!-- Tri des résultats (date, heure, prix, note) -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <label class="me-2" style="color: #333333;">Trier par:</label>
                    <div class="btn-group">
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['tri' => 'date_depart'])); ?>" 
                           class="btn btn-outline-primary rounded-pill <?php echo ($orderBy == 'date_depart' || empty($orderBy)) ? 'active' : ''; ?>">Date</a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['tri' => 'heure'])); ?>" 
                           class="btn btn-outline-primary rounded-pill <?php echo ($orderBy == 'heure') ? 'active' : ''; ?>">Heure</a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['tri' => 'prix'])); ?>" 
                           class="btn btn-outline-primary rounded-pill <?php echo ($orderBy == 'prix') ? 'active' : ''; ?>">Prix</a>
                        <a href="?<?php echo http_build_query(array_merge($_GET, ['tri' => 'note'])); ?>" 
                           class="btn btn-outline-primary rounded-pill <?php echo ($orderBy == 'note') ? 'active' : ''; ?>">Note</a>
                    </div>
                </div>
                <div>
                    <span class="text-muted">Page 1/1</span>
                </div>
            </div>
            
            <!-- Liste des trajets trouvés -->
            <div class="trajet-list">
                <?php if ($count > 0) : ?>
                    <?php foreach ($trajets as $trajet) : 
                        // Calcul de la note en étoiles pour le conducteur
                        $note_moyenne = $trajet['note_moyenne'] ?? 0;
                        $nb_avis = $trajet['nb_avis'] ?? 0;
                        $note = round($note_moyenne * 2) / 2; // Arrondi à la demi-étoile
                        $full_stars = floor($note);
                        $half_star = ($note - $full_stars) >= 0.5;
                        $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                        
                        // Formatage des heures de départ et d'arrivée
                        $heure_depart = date('H:i', strtotime($trajet['heure_depart']));
                        $heure_arrivee = date('H:i', strtotime($trajet['heure_depart'] . ' +4 hours'));
                    ?>
                    <div class="card mb-3 trajet-card shadow-sm border-0 rounded-3">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-9">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="me-3">
                                            <i class="fas fa-user-circle fa-3x" style="color: #87ceeb;"></i>
                                        </div>
                                        <div>
                                            <!-- Affiche le nom du conducteur -->
                                            <h5 class="mb-0" style="color: #ff69b4;"><?php echo htmlspecialchars($trajet['prenom'] . ' ' . substr($trajet['nom'], 0, 1) . '.'); ?></h5>
                                            <div class="text-warning">
                                                <?php if ($nb_avis > 0) : ?>
                                                    <?php for ($i = 0; $i < $full_stars; $i++) : ?>
                                                        <i class="fas fa-star"></i>
                                                    <?php endfor; ?>
                                                    <?php if ($half_star) : ?>
                                                        <i class="fas fa-star-half-alt"></i>
                                                    <?php endif; ?>
                                                    <?php for ($i = 0; $i < $empty_stars; $i++) : ?>
                                                        <i class="far fa-star"></i>
                                                    <?php endfor; ?>
                                                    <span class="text-muted ms-1">(<?php echo number_format($note_moyenne, 1); ?>)</span>
                                                <?php else : ?>
                                                    <span class="text-muted">Aucun avis</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-5">
                                            <div class="trajet-details">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <strong><?php echo htmlspecialchars($trajet['ville_depart']); ?></strong>
                                            </div>
                                            <div class="trajet-details">
                                                <i class="fas fa-clock"></i>
                                                <span><?php echo $heure_depart; ?></span>
                                            </div>
                                        </div>
                                        <div class="col-md-2 d-flex justify-content-center align-items-center">
                                            <div class="d-flex flex-column align-items-center">
                                                <i class="fas fa-arrow-right" style="color: #ff69b4;"></i>
                                                <small class="text-muted">4h</small>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <div class="trajet-details">
                                                <i class="fas fa-map-marker-alt"></i>
                                                <strong><?php echo htmlspecialchars($trajet['ville_arrivee']); ?></strong>
                                            </div>
                                            <div class="trajet-details">
                                                <i class="fas fa-clock"></i>
                                                <span><?php echo $heure_arrivee; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex flex-wrap gap-2">
                                        <!-- Date du trajet -->
                                        <span class="badge rounded-pill" style="background-color: #87ceeb; color: white;">
                                            <i class="fas fa-calendar me-1"></i> <?php echo date('d/m/Y', strtotime($trajet['date_depart'])); ?>
                                        </span>
                                        <!-- Véhicule utilisé -->
                                        <span class="badge rounded-pill" style="background-color: #ced4da; color: #333333;">
                                            <i class="fas fa-car me-1"></i> <?php echo !empty($trajet['vehicule']) ? htmlspecialchars($trajet['vehicule']) : 'Véhicule non précisé'; ?>
                                        </span>
                                        <!-- Badge climatisation -->
                                        <?php if ($trajet['climatisation']) : ?>
                                            <span class="badge rounded-pill" style="background-color: #e6f4ea; color: #333333;">
                                                <i class="fas fa-snowflake me-1" style="color: #87ceeb;"></i> Climatisation
                                            </span>
                                        <?php endif; ?>
                                        <!-- Badge fumeur/non-fumeur -->
                                        <?php if (!$trajet['accepte_fumeur']) : ?>
                                            <span class="badge rounded-pill" style="background-color: #fdeded; color: #333333;">
                                                <i class="fas fa-smoking-ban me-1" style="color: #ff69b4;"></i> Non-fumeur
                                            </span>
                                        <?php else : ?>
                                            <span class="badge rounded-pill" style="background-color: #fff3cd; color: #333333;">
                                                <i class="fas fa-smoking me-1" style="color: #ff69b4;"></i> Fumeur accepté
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-3 d-flex align-items-center justify-content-center">
                                    <div class="trajet-action-box">
                                        <div class="trajet-action-info">
                                            <!-- Affiche le prix du trajet -->
                                            <span class="trajet-price">
                                                <i class="fas fa-coins me-1" style="color: #ff69b4;"></i>
                                                <?php echo number_format($trajet['prix'], 1); ?> DT
                                            </span>
                                            <!-- Affiche le nombre de places disponibles ou "Complet" -->
                                            <?php if ($trajet['places_dispo'] > 0) : ?>
                                                <span class="trajet-places text-success">
                                                    <i class="fas fa-users me-1" style="color: #87ceeb;"></i>
                                                    <?php echo $trajet['places_dispo']; ?> place<?php echo ($trajet['places_dispo'] > 1) ? 's' : ''; ?>
                                                </span>
                                            <?php else : ?>
                                                <span class="trajet-places text-danger">
                                                    <i class="fas fa-users-slash me-1" style="color: #ff69b4;"></i>
                                                    Complet
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="trajet-action-btn mt-2">
                                            <!-- Bouton de réservation ou état -->
                                            <?php if ($trajet['places_dispo'] > 0) : ?>
                                                <?php if (isUserLoggedIn()): ?>
                                                    <?php if ($trajet['has_pending_reservation']) : ?>
                                                        <button class="btn btn-warning rounded-pill" disabled>
                                                            En attente
                                                        </button>
                                                    <?php else : ?>
                                                        <a href="reservation.php?trajet_id=<?php echo $trajet['id_trajet']; ?>&passagers=<?php echo $passagers; ?>&action=reserve" class="btn btn-primary rounded-pill">
                                                            Réserver
                                                        </a>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <a href="connexion.php" class="btn btn-primary rounded-pill">
                                                        Connectez-vous
                                                    </a>
                                                <?php endif; ?>
                                            <?php else : ?>
                                                <button class="btn btn-secondary rounded-pill" disabled>
                                                    Complet
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else : ?>
                    <!-- Message si aucun trajet trouvé -->
                    <div class="alert alert-warning rounded-3" style="background-color: #fff3cd; border: 1px solid #ff69b4; color: #333333;">
                        <i class="fas fa-exclamation-triangle me-2" style="color: #ff69b4;"></i>
                        <?php echo $no_trajet_message ?: 'Aucun trajet ne correspond à votre recherche. Veuillez modifier vos critères.'; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Pagination (statique pour l'instant) -->
                <?php if ($count > 10) : ?>
                <div class="d-flex justify-content-center mt-4">
                    <nav aria-label="Page navigation">
                        <ul class="pagination">
                            <li class="page-item disabled">
                                <a class="page-link rounded-pill" href="#" aria-label="Previous">
                                    <span aria-hidden="true">«</span>
                                </a>
                            </li>
                            <li class="page-item active"><a class="page-link rounded-pill" href="#">1</a></li>
                            <li class="page-item"><a class="page-link rounded-pill" href="#">2</a></li>
                            <li class="page-item"><a class="page-link rounded-pill" href="#">3</a></li>
                            <li class="page-item">
                                <a class="page-link rounded-pill" href="#" aria-label="Next">
                                    <span aria-hidden="true">»</span>
                                </a>
                            </li>
                        </ul>
                    </nav>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Inclure Leaflet pour la carte interactive -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<!-- Script JavaScript pour la carte et les interactions -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialisation de la carte Leaflet centrée sur la Tunisie
    var map = L.map('trajet-map').setView([36.8065, 10.1815], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Ajouter des marqueurs pour chaque trajet (ici, coordonnées fictives)
    <?php foreach ($trajets as $trajet): ?>
        // Coordonnées approximatives (à remplacer par des coordonnées réelles via une API de géocodage)
        var depart = [36.8065, 10.1815]; // Exemple : Tunis
        var arrivee = [35.8256, 10.6411]; // Exemple : Sousse
        L.marker(depart).addTo(map).bindPopup("<?php echo htmlspecialchars($trajet['ville_depart']); ?>");
        L.marker(arrivee).addTo(map).bindPopup("<?php echo htmlspecialchars($trajet['ville_arrivee']); ?>");
        L.polyline([depart, arrivee], {color: '#ff69b4'}).addTo(map);
    <?php endforeach; ?>

    // Mettre à jour dynamiquement la valeur affichée du prix maximum lors du déplacement du curseur
    document.getElementById('prix_max').addEventListener('input', function() {
        document.getElementById('prix_value').textContent = this.value === '0' ? 'Non défini' : this.value;
    });

    // Afficher la valeur initiale du prix maximum
    document.getElementById('prix_value').textContent = '<?php echo $prix_max !== null ? $prix_max : "Non défini"; ?>';
});
</script>

<?php include '../includes/footer.php'; // Inclut le footer du site ?>
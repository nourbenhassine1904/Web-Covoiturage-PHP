<?php
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)
session_start(); // Démarre la session pour accéder aux variables de session

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php'); // Redirige vers la page de connexion si non connecté
    exit();
}

// Vérifier si l'ID du trajet est fourni dans l'URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: mes_trajets.php'); // Redirige vers la liste des trajets si pas d'ID
    exit();
}

$trajet_id = intval($_GET['id']); // Récupère l'ID du trajet à modifier
$user_id = $_SESSION['user_id']; // Récupère l'ID de l'utilisateur connecté

// Vérifier si le trajet appartient à l'utilisateur connecté
$stmt = $pdo->prepare("SELECT * FROM trajets WHERE id_trajet = ? AND conducteur_id = ?");
$stmt->execute([$trajet_id, $user_id]);
$trajet = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$trajet) {
    header('Location: mes_trajets.php'); // Redirige si le trajet n'existe pas ou n'appartient pas à l'utilisateur
    exit();
}

// Vérifier si le trajet a déjà des réservations actives
$stmt = $pdo->prepare("SELECT COUNT(*) as nb_reservations FROM reservations WHERE trajet_id = ? AND statut IN ('confirmee', 'en attente')");
$stmt->execute([$trajet_id]);
$reservations = $stmt->fetch(PDO::FETCH_ASSOC);
$has_reservations = ($reservations['nb_reservations'] > 0); // Vrai si des réservations existent

// Traitement du formulaire de modification
$errors = []; // Tableau pour stocker les erreurs
$success_message = ''; // Message de succès

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupération des données du formulaire et sécurisation
    $ville_depart = trim($_POST['ville_depart'] ?? '');
    $adresse_depart = trim($_POST['adresse_depart'] ?? '');
    $ville_arrivee = trim($_POST['ville_arrivee'] ?? '');
    $adresse_arrivee = trim($_POST['adresse_arrivee'] ?? '');
    $date_depart = trim($_POST['date_depart'] . ' ' . $_POST['heure_depart'] ?? ''); // Combine date et heure
    $places_disponibles = intval($_POST['places_disponibles'] ?? 1);
    $prix = floatval(str_replace(',', '.', $_POST['prix'] ?? 0));
    $description = trim($_POST['description'] ?? '');
    $options = isset($_POST['options']) ? $_POST['options'] : [];
    $options_json = json_encode($options); // Stocke les options sous forme de JSON

    // Validation des données du formulaire
    if (empty($ville_depart)) {
        $errors[] = 'La ville de départ est obligatoire.';
    }
    
    if (empty($ville_arrivee)) {
        $errors[] = 'La ville d\'arrivée est obligatoire.';
    }
    
    if (empty($date_depart)) {
        $errors[] = 'La date et l\'heure de départ sont obligatoires.';
    } else {
        $date_now = new DateTime();
        $date_selected = new DateTime($date_depart);
        
        if ($date_selected < $date_now) {
            $errors[] = 'La date et l\'heure de départ doivent être ultérieures à maintenant.';
        }
    }
    
    if ($places_disponibles < 1) {
        $errors[] = 'Le nombre de places disponibles doit être au moins 1.';
    }
    
    if ($prix < 0) {
        $errors[] = 'Le prix ne peut pas être négatif.';
    }

    // Si aucune erreur, on met à jour le trajet dans la base de données
    if (empty($errors)) {
        try {
            // Prépare la requête SQL de mise à jour
            $stmt = $pdo->prepare("
                UPDATE trajets SET
                    ville_depart = ?,
                    adresse_depart = ?,
                    ville_arrivee = ?,
                    adresse_arrivee = ?,
                    date_depart = ?,
                    places_disponibles = ?,
                    prix = ?,
                    description = ?,
                    options = ?
                WHERE id_trajet = ? AND conducteur_id = ?
            ");
            
            // Exécute la requête avec les nouvelles valeurs
            $stmt->execute([
                $ville_depart,
                $adresse_depart,
                $ville_arrivee,
                $adresse_arrivee,
                $date_depart,
                $places_disponibles,
                $prix,
                $description,
                $options_json,
                $trajet_id,
                $user_id
            ]);
            
            $success_message = 'Le trajet a été mis à jour avec succès.'; // Message de succès
            
            // Recharge les infos du trajet pour l'affichage après modification
            $stmt = $pdo->prepare("SELECT * FROM trajets WHERE id_trajet = ?");
            $stmt->execute([$trajet_id]);
            $trajet = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            $errors[] = 'Une erreur est survenue lors de la mise à jour du trajet : ' . $e->getMessage();
        }
    }
}

// Décodage des options pour pré-cocher les cases dans le formulaire
$options = json_decode($trajet['options'] ?? '[]', true);
if (!is_array($options)) {
    $options = [];
}

// Formater la date et l'heure pour les champs du formulaire
$date_depart_value = $trajet['date_depart'] ? date('Y-m-d', strtotime($trajet['date_depart'])) : '';
$heure_depart_value = $trajet['date_depart'] ? date('H:i', strtotime($trajet['date_depart'])) : '';

// Titre de la page
$page_title = "Modifier mon trajet";
include_once '../includes/header.php'; // Inclut le header du site
?>

<div class="container my-5">
    <div class="row">
        <div class="col-lg-10 mx-auto">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="../index.php">Accueil</a></li>
                    <li class="breadcrumb-item"><a href="mes_trajets.php">Mes trajets</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Modifier un trajet</li>
                </ol>
            </nav>
            
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h3 class="card-title mb-0">Modifier mon trajet</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <!-- Affiche les erreurs de validation -->
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($success_message)): ?>
                        <!-- Affiche le message de succès -->
                        <div class="alert alert-success">
                            <?php echo htmlspecialchars($success_message); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($has_reservations): ?>
                        <!-- Avertissement si des réservations existent -->
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>Attention :</strong> Ce trajet a déjà des réservations. Certaines modifications peuvent impacter les passagers qui ont réservé.
                        </div>
                    <?php endif; ?>
                    
                    <!-- Formulaire de modification du trajet -->
                    <form method="post" id="modifyTripForm">
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="border-bottom pb-2"><i class="bi bi-geo-alt-fill text-primary me-2"></i>Itinéraire</h5>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ville_depart" class="form-label">Ville de départ <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ville_depart" name="ville_depart" value="<?php echo htmlspecialchars($trajet['ville_depart'] ?? ''); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="adresse_depart" class="form-label">Adresse précise de départ</label>
                                    <input type="text" class="form-control" id="adresse_depart" name="adresse_depart" value="<?php echo htmlspecialchars($trajet['adresse_depart'] ?? ''); ?>">
                                    <small class="text-muted">Point de rendez-vous précis (facultatif)</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ville_arrivee" class="form-label">Ville d'arrivée <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ville_arrivee" name="ville_arrivee" value="<?php echo htmlspecialchars($trajet['ville_arrivee'] ?? ''); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label for="adresse_arrivee" class="form-label">Adresse précise d'arrivée</label>
                                    <input type="text" class="form-control" id="adresse_arrivee" name="adresse_arrivee" value="<?php echo htmlspecialchars($trajet['adresse_arrivee'] ?? ''); ?>">
                                    <small class="text-muted">Point de dépose précis (facultatif)</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="border-bottom pb-2"><i class="bi bi-calendar-event me-2"></i>Date et heure</h5>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_depart" class="form-label">Date de départ <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="date_depart" name="date_depart" value="<?php echo $date_depart_value; ?>" min="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="heure_depart" class="form-label">Heure de départ <span class="text-danger">*</span></label>
                                    <input type="time" class="form-control" id="heure_depart" name="heure_depart" value="<?php echo $heure_depart_value; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="border-bottom pb-2"><i class="bi bi-people-fill me-2"></i>Places et tarif</h5>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="places_disponibles" class="form-label">Nombre de places disponibles <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="places_disponibles" name="places_disponibles" min="1" max="8" value="<?php echo intval($trajet['places_disponibles'] ?? $trajet['places_dispo'] ?? 1); ?>" required>
                                    <?php if ($has_reservations): ?>
                                        <small class="text-warning">
                                            <i class="bi bi-exclamation-triangle-fill"></i> 
                                            Attention : réduire le nombre de places peut annuler certaines réservations
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="prix" class="form-label">Prix par passager (DT) <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="prix" name="prix" value="<?php echo number_format($trajet['prix'] ?? 0, 2, ',', ' '); ?>" required>
                                        <span class="input-group-text">DT</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="border-bottom pb-2"><i class="bi bi-info-circle-fill me-2"></i>Informations complémentaires</h5>
                            </div>
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="description" class="form-label">Description du trajet</label>
                                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo htmlspecialchars($trajet['description'] ?? ''); ?></textarea>
                                    <small class="text-muted">Précisez des détails utiles pour les passagers (étapes, flexibilité horaire, etc.)</small>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Options disponibles</label>
                                    <div class="row">
                                        <!-- Cases à cocher pour les options du trajet -->
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="options[]" value="bagage_l" id="option_bagage_l" <?php echo in_array('bagage_l', $options) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="option_bagage_l">
                                                    <i class="bi bi-bag-check"></i> Bagages volumineux
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="options[]" value="animaux" id="option_animaux" <?php echo in_array('animaux', $options) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="option_animaux">
                                                    <i class="bi bi-flower1"></i> Animaux acceptés
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="options[]" value="fumeur" id="option_fumeur" <?php echo in_array('fumeur', $options) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="option_fumeur">
                                                    <i class="bi bi-wind"></i> Fumeur autorisé
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="options[]" value="musique" id="option_musique" <?php echo in_array('musique', $options) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="option_musique">
                                                    <i class="bi bi-music-note-beamed"></i> Musique à bord
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="options[]" value="climatisation" id="option_climatisation" <?php echo in_array('climatisation', $options) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="option_climatisation">
                                                    <i class="bi bi-thermometer-snow"></i> Climatisation
                                                </label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="options[]" value="deux_devant" id="option_deux_devant" <?php echo in_array('deux_devant', $options) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="option_deux_devant">
                                                    <i class="bi bi-person-plus"></i> 2 places avant
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between">
                            <a href="mes_trajets.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Retour à mes trajets
                            </a>
                            <div>
                                <?php if (!$has_reservations): ?>
                                <!-- Bouton pour supprimer le trajet si aucune réservation -->
                                <a href="#" class="btn btn-danger me-2" data-bs-toggle="modal" data-bs-target="#deleteModal">
                                    <i class="bi bi-trash"></i> Supprimer ce trajet
                                </a>
                                <?php endif; ?>
                                <!-- Bouton pour enregistrer les modifications -->
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle"></i> Enregistrer les modifications
                                </button>
                            </div>
                        </div>
                    </form>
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
                <h5 class="modal-title" id="deleteModalLabel">Confirmation de suppression</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer ce trajet ? Cette action est irréversible.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <a href="supprimer_trajet.php?id=<?php echo $trajet_id; ?>" class="btn btn-danger">
                    <i class="bi bi-trash"></i> Confirmer la suppression
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Script pour la validation du formulaire côté client -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('modifyTripForm');
    
    form.addEventListener('submit', function(event) {
        let isValid = true;
        const dateDepart = document.getElementById('date_depart').value;
        const heureDepart = document.getElementById('heure_depart').value;
        
        // Vérifier que la date et l'heure sont dans le futur
        if (dateDepart && heureDepart) {
            const now = new Date();
            const tripDate = new Date(dateDepart + 'T' + heureDepart);
            
            if (tripDate <= now) {
                isValid = false;
                alert('La date et l\'heure de départ doivent être ultérieures à maintenant.');
            }
        }
        
        // Valider le prix (accepter le format avec virgule ou point)
        const prix = document.getElementById('prix').value;
        const prixClean = prix.replace(',', '.').replace(/\s/g, '');
        if (isNaN(prixClean) || parseFloat(prixClean) < 0) {
            isValid = false;
            alert('Veuillez saisir un prix valide.');
        }
        
        if (!isValid) {
            event.preventDefault(); // Empêche l'envoi du formulaire si erreur
        }
    });
    
    // Formatage du prix lors de la saisie (remplace virgule par point et arrondit à 2 décimales)
    const prixInput = document.getElementById('prix');
    prixInput.addEventListener('blur', function() {
        let value = this.value.replace(',', '.').replace(/\s/g, '');
        if (!isNaN(value) && value !== '') {
            this.value = parseFloat(value).toFixed(2).replace('.', ',');
        }
    });
});
</script>

<?php include_once '../includes/footer.php'; // Inclut le footer du site ?>
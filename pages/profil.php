<?php
session_start();
require_once '../includes/config.php';

// Vérification connexion
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

// Récupération données utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Vérifier si l'utilisateur existe
if (!$user) {
    header('Location: connexion.php');
    exit();
}

// Calculer le nombre de trajets actifs pour l'utilisateur
$stmt_trajets = $pdo->prepare("SELECT COUNT(*) as total FROM trajets WHERE conducteur_id = ? AND statut = 'actif'");
$stmt_trajets->execute([$_SESSION['user_id']]);
$nb_trajets = $stmt_trajets->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Récupérer les trajets proposés par l'utilisateur (pour l'onglet Mes trajets)
$stmt_trajets_list = $pdo->prepare("
    SELECT t.id_trajet, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.prix, t.places_dispo,
           (SELECT COUNT(*) FROM reservations r WHERE r.trajet_id = t.id_trajet AND r.statut NOT IN ('annulee', 'rejetee')) AS reservations_count
    FROM trajets t
    WHERE t.conducteur_id = ?
    ORDER BY t.date_depart DESC, t.heure_depart DESC
");
$stmt_trajets_list->execute([$_SESSION['user_id']]);
$trajets = $stmt_trajets_list->fetchAll(PDO::FETCH_ASSOC);

// Fonction pour parser les informations du véhicule à partir de la colonne vehicule
function parseVehicule($vehicule_string) {
    if (empty($vehicule_string)) {
        return null;
    }

    // Supposons que le format est "Marque Modèle, Couleur, X places, Climatisée/Non Climatisée"
    $parts = array_map('trim', explode(',', $vehicule_string));
    if (count($parts) < 4) {
        return null; // Format invalide
    }

    $marque_modele = $parts[0];
    $couleur = $parts[1];
    $places = str_replace(' places', '', $parts[2]);
    $climatisation = (strtolower($parts[3]) === 'climatisée') ? 1 : 0;

    // Séparer marque et modèle (supposons que le premier mot est la marque)
    $marque_modele_parts = explode(' ', $marque_modele, 2);
    $marque = $marque_modele_parts[0];
    $modele = isset($marque_modele_parts[1]) ? $marque_modele_parts[1] : '';

    return [
        'marque' => $marque,
        'modele' => $modele,
        'couleur' => $couleur,
        'places' => $places,
        'climatisation' => $climatisation
    ];
}

// Parser les informations du véhicule de l'utilisateur
$vehicule_data = parseVehicule($user['vehicule']);

// Gérer l'ajout ou la modification d'un véhicule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter_vehicule') {
    $marque = $_POST['marque'] ?? '';
    $modele = $_POST['modele'] ?? '';
    $couleur = $_POST['couleur'] ?? '';
    $places = $_POST['places'] ?? 0;
    $climatisation = isset($_POST['climatisation']) ? 'Climatisée' : 'Non Climatisée';

    // Construire la chaîne pour la colonne vehicule
    $vehicule_string = "$marque $modele, $couleur, $places places, $climatisation";

    try {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET vehicule = ? WHERE id = ?");
        $stmt->execute([$vehicule_string, $_SESSION['user_id']]);
        header('Location: profil.php?tab=vehicles&success=updated');
        exit();
    } catch (PDOException $e) {
        $error_vehicule = "Erreur lors de la mise à jour du véhicule : " . $e->getMessage();
    }
}

// Gérer la suppression d'un véhicule
if (isset($_GET['action']) && $_GET['action'] === 'supprimer_vehicule') {
    try {
        $stmt = $pdo->prepare("UPDATE utilisateurs SET vehicule = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        header('Location: profil.php?tab=vehicles&success=deleted');
        exit();
    } catch (PDOException $e) {
        $error_vehicule = "Erreur lors de la suppression du véhicule : " . $e->getMessage();
    }
}

// Récupérer les données pour modification si demandé
$vehicule_to_edit = null;
if (isset($_GET['action']) && $_GET['action'] === 'modifier_vehicule_form') {
    $vehicule_to_edit = parseVehicule($user['vehicule']);
}

include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card shadow">
                <div class="profile-header d-flex flex-column flex-md-row align-items-center gap-4 p-4">
                    <div class="profile-avatar">
                        <img src="../uploads/profiles/<?= htmlspecialchars($user['photo_profil'] ?? 'default.jpg') ?>" 
                             alt="Photo de profil"
                             class="rounded-circle"
                             style="width: 100px; height: 100px; object-fit: cover;">
                    </div>
                    <div>
                        <h2 class="mb-1"><?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?></h2>
                        <p class="mb-2"><i class="fas fa-map-marker-alt me-2"></i>
                            <span class="<?php echo empty($user['ville']) ? 'text-muted' : ''; ?>">
                                <?= htmlspecialchars($user['ville'] ?? 'Ville non renseignée') ?>
                            </span>
                        </p>
                        <div class="d-flex align-items-center mb-3">
                            <div class="me-3">
                                <i class="fas fa-star text-warning me-1"></i>
                                <span><?= number_format($user['note_moyenne'] ?? 0, 1) ?>/5</span>
                            </div>
                            <div>
                                <span class="badge bg-success"><?= $nb_trajets ?> trajet<?php echo ($nb_trajets != 1) ? 's' : ''; ?></span>
                            </div>
                        </div>
                        <a href="modifier_profil.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-pen me-2"></i>Modifier mon profil
                        </a>
                    </div>
                </div>
                <div class="card-body p-4">
                    <ul class="nav nav-tabs mb-4" id="profileTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button" role="tab" aria-controls="info" aria-selected="true">
                                <i class="fas fa-user me-2"></i>Informations
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="vehicles-tab" data-bs-toggle="tab" data-bs-target="#vehicles" type="button" role="tab" aria-controls="vehicles" aria-selected="false">
                                <i class="fas fa-car me-2"></i>Véhicules
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab" aria-controls="reviews" aria-selected="false">
                                <i class="fas fa-comment me-2"></i>Avis
                            </button>
                        </li>
                        <!-- Ajout de l'onglet Mes trajets -->
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="trajets-tab" data-bs-toggle="tab" data-bs-target="#trajets" type="button" role="tab" aria-controls="trajets" aria-selected="false">
                                <i class="fas fa-road me-2"></i>Mes trajets
                            </button>
                        </li>
                    </ul>
                    
                    <div class="tab-content" id="profileTabContent">
                        <!-- Tab Informations -->
                        <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab">
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h5 class="mb-3"><i class="fas fa-info-circle text-primary me-2"></i>Informations personnelles</h5>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span><i class="fas fa-envelope text-muted me-2"></i>Email</span>
                                            <span><?= htmlspecialchars($user['email'] ?? 'Non renseigné') ?></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span><i class="fas fa-phone text-muted me-2"></i>Téléphone</span>
                                            <span><?= htmlspecialchars($user['telephone'] ?? 'Non renseigné') ?></span>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                            <span><i class="fas fa-calendar text-muted me-2"></i>Membre depuis</span>
                                            <span><?= htmlspecialchars($user['date_inscription'] ?? 'Non renseigné') ?></span>
                                        </li>
                                    </ul>
                                </div>

                                <div class="col-md-6">
                                    <h5 class="mb-3"><i class="fas fa-cog text-primary me-2"></i>Préférences</h5>
                                    <div class="list-group">
                                        <!-- Musique -->
                                        <div class="mb-3">
                                            <p class="fw-bold"><i class="fas fa-music text-muted me-2"></i>Musique :</p>
                                            <div class="bg-light p-3 rounded">
                                                <?= !empty($user['musique_pref']) 
                                                    ? nl2br(htmlspecialchars_decode($user['musique_pref'])) 
                                                    : 'Aucune préférence renseignée' ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Fumeur -->
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between">
                                                <span><i class="fas fa-smoking-ban text-muted me-2"></i> Fumeur</span>
                                                <span><?= htmlspecialchars_decode($user['fumeur_pref'] ?? 'Non spécifié') ?></span>
                                            </div>
                                        </div>
                                        
                                        <!-- Discussion -->
                                        <div class="list-group-item">
                                            <div class="d-flex justify-content-between">
                                                <span><i class="fas fa-comment text-muted me-2"></i> Discussion</span>
                                                <span><?= htmlspecialchars_decode($user['discussion_pref'] ?? 'Non spécifié') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <h5 class="mb-3">
                                    <i class="fas fa-quote-left text-primary me-2"></i>À propos de moi
                                </h5>
                                <div class="card">
                                    <div class="card-body">
                                        <?php if (!empty(trim($user['bio'] ?? ''))): ?>
                                            <div class="user-bio">
                                                <?= nl2br(htmlspecialchars_decode($user['bio'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <p class="text-muted mb-0">Cet utilisateur n'a pas encore rédigé de description.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Tab Véhicules -->
                        <div class="tab-pane fade" id="vehicles" role="tabpanel" aria-labelledby="vehicles-tab">
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5><i class="fas fa-car text-primary me-2"></i>Mes véhicules</h5>
                                    <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#ajouterVehiculeForm" aria-expanded="false" aria-controls="ajouterVehiculeForm">
                                        <i class="fas fa-plus me-2"></i>Ajouter un véhicule
                                    </button>
                                </div>

                                <!-- Messages d'erreur ou de succès -->
                                <?php if (isset($error_vehicule)): ?>
                                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_vehicule); ?></div>
                                <?php endif; ?>
                                <?php if (isset($_GET['success'])): ?>
                                    <?php if ($_GET['success'] === 'updated'): ?>
                                        <div class="alert alert-success">Véhicule mis à jour avec succès.</div>
                                    <?php elseif ($_GET['success'] === 'deleted'): ?>
                                        <div class="alert alert-success">Véhicule supprimé avec succès.</div>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <!-- Formulaire d'ajout ou de modification de véhicule -->
                                <div class="collapse" id="ajouterVehiculeForm">
                                    <div class="card card-body mb-4">
                                        <h6><?php echo $vehicule_to_edit ? 'Modifier le véhicule' : 'Ajouter un véhicule'; ?></h6>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="ajouter_vehicule">
                                            <div class="mb-3">
                                                <label for="marque" class="form-label">Marque</label>
                                                <input type="text" class="form-control" id="marque" name="marque" value="<?php echo htmlspecialchars($vehicule_to_edit['marque'] ?? ''); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="modele" class="form-label">Modèle</label>
                                                <input type="text" class="form-control" id="modele" name="modele" value="<?php echo htmlspecialchars($vehicule_to_edit['modele'] ?? ''); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="couleur" class="form-label">Couleur</label>
                                                <input type="text" class="form-control" id="couleur" name="couleur" value="<?php echo htmlspecialchars($vehicule_to_edit['couleur'] ?? ''); ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label for="places" class="form-label">Nombre de places</label>
                                                <input type="number" class="form-control" id="places" name="places" min="1" value="<?php echo htmlspecialchars($vehicule_to_edit['places'] ?? ''); ?>" required>
                                            </div>
                                            <div class="mb-3 form-check">
                                                <input type="checkbox" class="form-check-input" id="climatisation" name="climatisation" <?php echo ($vehicule_to_edit && $vehicule_to_edit['climatisation']) ? 'checked' : ''; ?>>
                                                <label class="form-check-label" for="climatisation">Climatisation</label>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm"><?php echo $vehicule_to_edit ? 'Modifier' : 'Ajouter'; ?></button>
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#ajouterVehiculeForm">Annuler</button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Affichage du véhicule -->
                                <?php if (!$vehicule_data): ?>
                                    <div class="alert alert-info">Vous n'avez aucun véhicule enregistré.</div>
                                <?php else: ?>
                                    <div class="card mb-3">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h5 class="card-title"><?php echo htmlspecialchars($vehicule_data['marque'] . ' ' . $vehicule_data['modele']); ?></h5>
                                                    <div class="text-muted">
                                                        <i class="fas fa-palette me-2"></i><?php echo htmlspecialchars($vehicule_data['couleur']); ?>
                                                    </div>
                                                    <div class="mt-2">
                                                        <span class="badge bg-info me-2"><?php echo htmlspecialchars($vehicule_data['places']); ?> places</span>
                                                        <?php if ($vehicule_data['climatisation']): ?>
                                                            <span class="badge bg-success">Climatisé</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="d-flex">
                                                    <a href="profil.php?action=modifier_vehicule_form&tab=vehicles" class="btn btn-sm btn-outline-primary me-2">
                                                        <i class="fas fa-pen"></i>
                                                    </a>
                                                    <a href="profil.php?action=supprimer_vehicule&tab=vehicles" class="btn btn-sm btn-outline-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce véhicule ?');">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Tab Avis -->
                        <div class="tab-pane fade" id="reviews" role="tabpanel" aria-labelledby="reviews-tab">
                            <div class="mb-4">
                                <h5 class="mb-3"><i class="fas fa-star text-primary me-2"></i>Avis reçus (15)</h5>
                                
                                <!-- Avis 1 -->
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between mb-2">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user-circle fa-2x text-primary me-2"></i>
                                                <div>
                                                    <h6 class="mb-0">Sophie L.</h6>
                                                    <small class="text-muted">12 mars 2025</small>
                                                </div>
                                            </div>
                                            <div class="text-warning">
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                            </div>
                                        </div>
                                        <p class="mb-0">Conducteur très ponctuel et sympathique. Trajet agréable avec de bonnes conversations. Je recommande vivement !</p>
                                    </div>
                                </div>
                                
                                <!-- Avis 2 -->
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between mb-2">
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user-circle fa-2x text-primary me-2"></i>
                                                <div>
                                                    <h6 class="mb-0">Marc D.</h6>
                                                    <small class="text-muted">23 février 2025</small>
                                                </div>
                                            </div>
                                            <div class="text-warning">
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="fas fa-star"></i>
                                                <i class="far fa-star"></i>
                                            </div>
                                        </div>
                                        <p class="mb-0">Bonne expérience globale. Voiture propre et confortable. Petit retard au départ mais bon trajet dans l'ensemble.</p>
                                    </div>
                                </div>
                                
                                <div class="text-center mt-3">
                                    <a href="#" class="btn btn-outline-primary">
                                        <i class="fas fa-chevron-down me-2"></i>Voir plus d'avis
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Tab Mes trajets -->
                        <div class="tab-pane fade" id="trajets" role="tabpanel" aria-labelledby="trajets-tab">
                            <div class="mb-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5><i class="fas fa-road text-primary me-2"></i>Mes trajets</h5>
                                    <a href="proposer_trajet.php" class="btn btn-sm btn-primary">
                                        <i class="fas fa-plus me-2"></i>Proposer un trajet
                                    </a>
                                </div>

                                <?php if (empty($trajets)): ?>
                                    <div class="alert alert-info">Vous n'avez pas encore proposé de trajets.</div>
                                    <a href="proposer_trajet.php" class="btn btn-primary">Proposer un trajet</a>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Trajet</th>
                                                    <th>Date de départ</th>
                                                    <th>Prix par passager</th>
                                                    <th>Places disponibles</th>
                                                    <th>Réservations</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($trajets as $trajet): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($trajet['ville_depart']) . ' → ' . htmlspecialchars($trajet['ville_arrivee']); ?></td>
                                                        <td><?php echo date('d/m/Y à H:i', strtotime($trajet['date_depart'] . ' ' . $trajet['heure_depart'])); ?></td>
                                                        <td><?php echo number_format($trajet['prix'], 1); ?> DT</td>
                                                        <td><?php echo $trajet['places_dispo']; ?> place(s)</td>
                                                        <td>
                                                            <span class="badge bg-primary"><?php echo $trajet['reservations_count']; ?> réservation(s)</span>
                                                        </td>
                                                        <td>
                                                            <a href="voir_reservations.php?id=<?php echo $trajet['id_trajet']; ?>" class="btn btn-sm btn-outline-primary me-2">
                                                                <i class="fas fa-eye"></i> Voir les réservations
                                                            </a>
                                                            <a href="modifier_trajet.php?id=<?php echo $trajet['id_trajet']; ?>" class="btn btn-sm btn-outline-success">
                                                                <i class="fas fa-pen"></i> Modifier
                                                            </a>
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
</div>

<?php include '../includes/footer.php'; ?>

<script>
    // Activer l'onglet correspondant si un paramètre "tab" est dans l'URL
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const tab = urlParams.get('tab');
        if (tab) {
            const tabElement = document.querySelector(`#${tab}-tab`);
            if (tabElement) {
                const tabInstance = new bootstrap.Tab(tabElement);
                tabInstance.show();
            }
        }
    });
</script>
<?php
session_start();
require_once '../includes/config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Récupérer les informations de l'utilisateur connecté
$query = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$query->execute([$user_id]);
$user = $query->fetch(PDO::FETCH_ASSOC);

// Vérifie si l'utilisateur est conducteur et si son permis est validé
$est_conducteur = $user['est_conducteur'] ?? false;
$permis_valide = $user['permis_valide'] ?? false;

// Vérifie s'il y a déjà une demande de validation de permis en attente
$query = $pdo->prepare("SELECT id FROM soumissions_permis WHERE utilisateur_id = ? AND statut = 'en_attente'");
$query->execute([$user_id]);
$soumission_en_attente = $query->fetch();

// Traitement du formulaire pour devenir conducteur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['devenir_conducteur'])) {
    if ($soumission_en_attente) {
        $error_message = "Vous avez déjà une soumission de permis en attente de validation.";
    } else {
        $numero_permis = trim($_POST['numero_permis']);
        $date_emission = $_POST['date_emission'];
        $date_expiration = $_POST['date_expiration'];

        // Vérification des champs obligatoires et validité des dates
        if (empty($numero_permis) || empty($date_emission) || empty($date_expiration)) {
            $error_message = "Tous les champs sont obligatoires";
        } elseif (strtotime($date_expiration) < time()) {
            $error_message = "La date d'expiration du permis ne peut pas être dans le passé";
        } else {
            try {
                // Enregistre la demande de validation de permis dans la table soumissions_permis
                $query = $pdo->prepare("
                    INSERT INTO soumissions_permis (utilisateur_id, numero_permis, date_emission_permis, date_expiration_permis, statut)
                    VALUES (?, ?, ?, ?, 'en_attente')
                ");
                $query->execute([$user_id, $numero_permis, $date_emission, $date_expiration]);

                // Met à jour les informations du permis dans la table utilisateurs
                $query = $pdo->prepare("
                    UPDATE utilisateurs SET 
                        numero_permis = ?,
                        date_emission_permis = ?,
                        date_expiration_permis = ?,
                        est_conducteur = 1,
                        permis_valide = 0
                    WHERE id = ?
                ");
                $query->execute([$numero_permis, $date_emission, $date_expiration, $user_id]);

                $_SESSION['success'] = "Votre demande a été enregistrée et sera vérifiée par nos équipes.";
                header('Location: ajout_trajet.php');
                exit();
            } catch (PDOException $e) {
                $error_message = "Une erreur est survenue : " . $e->getMessage();
            }
        }
    }
}

// Traitement du formulaire d'ajout de trajet
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_trajet'])) {
    // Récupère et sécurise les données du formulaire
    $ville_depart = trim($_POST['ville_depart']);
    $ville_arrivee = trim($_POST['ville_arrivee']);
    $date_depart = $_POST['date_depart'];
    $heure_depart = $_POST['heure_depart'];
    $nombre_places = intval($_POST['nombre_places']);
    $prix = floatval(str_replace(',', '.', $_POST['prix']));
    
    $errors = [];
    
    // Vérifie que tous les champs obligatoires sont remplis et valides
    if (empty($ville_depart)) $errors[] = "La ville de départ est obligatoire";
    if (empty($ville_arrivee)) $errors[] = "La ville d'arrivée est obligatoire";
    if (empty($date_depart)) $errors[] = "La date de départ est obligatoire";
    if (empty($heure_depart)) $errors[] = "L'heure de départ est obligatoire";
    if ($nombre_places < 1 || $nombre_places > 8) $errors[] = "Le nombre de places doit être compris entre 1 et 8";
    if ($prix <= 0) $errors[] = "Le prix doit être supérieur à 0";
    
    // Vérifie que la date et l'heure de départ ne sont pas dans le passé
    $date_heure_depart = $date_depart . ' ' . $heure_depart;
    if (strtotime($date_heure_depart) < time()) {
        $errors[] = "La date et l'heure de départ ne peuvent pas être dans le passé";
    }
    
    // Si aucune erreur, on enregistre le trajet dans la base de données
    if (empty($errors)) {
        try {
            $query = $pdo->prepare("INSERT INTO trajets (
                conducteur_id, ville_depart, ville_arrivee, 
                date_depart, heure_depart, places_dispo, prix
            ) VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $query->execute([
                $user_id, $ville_depart, $ville_arrivee,
                $date_depart, $heure_depart, $nombre_places, $prix
            ]);
            
            $_SESSION['success'] = "Votre trajet a été ajouté avec succès";
            header('Location: mes_trajets.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = "Une erreur est survenue lors de l'enregistrement du trajet: " . $e->getMessage();
        }
    }
}

// Récupérer les 3 derniers trajets proposés par l'utilisateur pour affichage
$query = $pdo->prepare("
    SELECT * FROM trajets 
    WHERE conducteur_id = ? 
    ORDER BY id_trajet DESC 
    LIMIT 3
");
$query->execute([$user_id]);
$mes_trajets_recents = $query->fetchAll(PDO::FETCH_ASSOC);

// Taux de conversion (1 € = 3 DT) pour l'affichage du prix en dinars tunisiens
$taux_conversion = 3;

// Titre de la page
$page_title = "Proposer un trajet";
include_once '../includes/header.php';
?>

<div class="container ajout-trajet-page">
    <div class="row">
        <div class="col-md-12">
            <h1 class="page-title">Proposer un trajet</h1>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?= $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>
            
            <?php if (!$est_conducteur): ?>
            <!-- Bloc affiché si l'utilisateur n'est pas encore conducteur -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3>Devenir conducteur</h3>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <p><i class="fas fa-info-circle"></i> Pour proposer des trajets, vous devez d'abord vous inscrire en tant que conducteur et valider votre permis de conduire.</p>
                    </div>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger"><?= $error_message ?></div>
                    <?php endif; ?>
                    
                    <!-- Formulaire pour soumettre une demande de validation de permis -->
                    <form method="post" action="" class="devenir-conducteur-form">
                        <div class="form-group">
                            <label for="numero_permis">Numéro de permis de conduire</label>
                            <input type="text" class="form-control" id="numero_permis" name="numero_permis" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="date_emission">Date d'émission du permis</label>
                                <input type="date" class="form-control" id="date_emission" name="date_emission" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="date_expiration">Date d'expiration du permis</label>
                                <input type="date" class="form-control" id="date_expiration" name="date_expiration" required>
                            </div>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="certifie" required>
                            <label class="form-check-label" for="certifie">
                                Je certifie que les informations fournies sont exactes
                            </label>
                        </div>
                        
                        <button type="submit" name="devenir_conducteur" class="btn btn-primary">Devenir conducteur</button>
                    </form>
                </div>
            </div>
            <?php elseif (!$permis_valide): ?>
            <!-- Bloc affiché si la validation du permis est en cours -->
            <div class="card shadow-lg rounded-4 p-4" style="background: linear-gradient(135deg, #fff3cd, #ffeeba);">
                <div class="card-body text-center">
                    <div class="alert-icon animate__animated animate__pulse infinite">
                        <i class="fas fa-spinner fa-3x text-warning" style="animation: spin 1s linear infinite;"></i>
                    </div>
                    <h4 class="mt-3 text-dark">Validation en cours</h4>
                    <p class="text-muted mb-4">Votre permis de conduire est en cours de vérification par nos équipes. Vous pourrez proposer des trajets dès que votre profil sera validé (estimation : 24-48h).</p>

                    <!-- Affichage des étapes de validation -->
                    <div class="progress-steps mb-4">
                        <div class="step active">
                            <i class="fas fa-upload"></i> Soumission effectuée
                        </div>
                        <div class="step">
                            <i class="fas fa-check"></i> Vérification en cours
                        </div>
                        <div class="step">
                            <i class="fas fa-check-circle"></i> Profil validé
                        </div>
                    </div>

                    <!-- Suggestions d'actions pendant l'attente -->
                    <div class="mt-4">
                        <p class="text-muted">En attendant, vous pouvez :</p>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item bg-transparent border-0">
                                <i class="fas fa-user-edit text-success me-2"></i>
                                <a href="profil.php" class="text-primary">Vérifier ou mettre à jour votre profil</a>
                            </li>
                            <li class="list-group-item bg-transparent border-0">
                                <i class="fas fa-envelope text-info me-2"></i>
                                <a href="mailto:support@covoiturage.com" class="text-primary">Contacter notre support</a>
                            </li>
                        </ul>
                    </div>

                    <a href="mes_trajets.php" class="btn btn-primary mt-4 animate__animated animate__fadeInUp">
                        <i class="fas fa-car me-1"></i> Retourner à mes trajets
                    </a>
                </div>
            </div>
            <?php else: ?>
            <!-- Bloc affiché si l'utilisateur est conducteur validé : formulaire d'ajout de trajet -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3>Informations sur le trajet</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <h5>Des erreurs sont survenues :</h5>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?= $error ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Formulaire pour proposer un nouveau trajet -->
                    <form method="post" action="" class="ajout-trajet-form">
                        <h4>Itinéraire</h4>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="ville_depart">Ville de départ</label>
                                <input type="text" class="form-control" id="ville_depart" name="ville_depart" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="ville_arrivee">Ville d'arrivée</label>
                                <input type="text" class="form-control" id="ville_arrivee" name="ville_arrivee" required>
                            </div>
                        </div>
                        
                        <h4 class="mt-4">Date et heure</h4>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="date_depart">Date de départ</label>
                                <input type="date" class="form-control" id="date_depart" name="date_depart" min="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="heure_depart">Heure de départ</label>
                                <input type="time" class="form-control" id="heure_depart" name="heure_depart" required>
                            </div>
                        </div>
                        
                        <h4 class="mt-4">Détails du trajet</h4>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="nombre_places">Nombre de places disponibles</label>
                                <select class="form-control" id="nombre_places" name="nombre_places" required>
                                    <?php for ($i = 1; $i <= 8; $i++): ?>
                                        <option value="<?= $i ?>"><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="prix">Prix par place (DT)</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="prix" name="prix" placeholder="10.00" required pattern="[0-9]+(\.[0-9]{1,2})?" title="Veuillez entrer un nombre valide (ex: 10.50)">
                                    <div class="input-group-append">
                                        <span class="input-group-text">DT</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-buttons mt-4">
                            <button type="reset" class="btn btn-outline-secondary">Réinitialiser</button>
                            <button type="submit" name="ajouter_trajet" class="btn btn-primary">Proposer ce trajet</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Affichage des trajets récemment proposés par l'utilisateur -->
            <?php if (!empty($mes_trajets_recents)): ?>
            <div class="card">
                <div class="card-header">
                    <h3>Vos trajets récemment proposés</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($mes_trajets_recents as $trajet): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card trajet-card">
                                <div class="card-body">
                                    <div class="trajet-date mb-2">
                                        <i class="far fa-calendar-alt"></i>
                                        <span><?= date('d/m/Y', strtotime($trajet['date_depart'])) ?> à <?= date('H:i', strtotime($trajet['heure_depart'])) ?></span>
                                    </div>
                                    <div class="trajet-itineraire">
                                        <div class="depart">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <div class="lieu">
                                                <span class="valeur"><?= htmlspecialchars($trajet['ville_depart']) ?></span>
                                            </div>
                                        </div>
                                        <div class="ligne-verticale"></div>
                                        <div class="arrivee">
                                            <i class="fas fa-flag-checkered"></i>
                                            <div class="lieu">
                                                <span class="valeur"><?= htmlspecialchars($trajet['ville_arrivee']) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="trajet-details mt-2">
                                        <div><i class="fas fa-users"></i> <?= $trajet['places_dispo'] ?> place(s)</div>
                                        <div><i class="fas fa-coins"></i> <?= number_format($trajet['prix'] * $taux_conversion, 2, ',', ' ') ?> DT</div>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <a href="mes_trajets.php" class="btn btn-sm btn-outline-primary">Voir tous mes trajets</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Script JS pour améliorer l'expérience utilisateur sur le formulaire
document.addEventListener('DOMContentLoaded', function() {
    // Empêche de sélectionner une date de départ dans le passé
    const today = new Date().toISOString().split('T')[0];
    const dateDepart = document.getElementById('date_depart');
    if (dateDepart) {
        dateDepart.setAttribute('min', today);
    }
    
    // Remplace automatiquement la virgule par un point dans le champ prix
    const prixInput = document.getElementById('prix');
    if (prixInput) {
        prixInput.addEventListener('input', function(e) {
            let value = e.target.value;
            if (value.includes(',')) {
                value = value.replace(',', '.');
                e.target.value = value;
            }
        });
    }
});
</script>

<!-- Styles CSS personnalisés pour la page -->
<style>
.text-gradient {
    background: linear-gradient(90deg, #00c4cc, #7bf1a2);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.alert-icon {
    margin-bottom: 1rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.progress-steps {
    display: flex;
    justify-content: space-around;
    margin: 1rem 0;
}

.step {
    display: flex;
    flex-direction: column;
    align-items: center;
    color: #6c757d;
}

.step.active {
    color: #ffc107;
}

.step i {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
}

.trajet-card {
    transition: transform 0.2s ease;
}

.trajet-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 .5rem 1rem rgba(0,0,0,.15) !important;
}
</style>

<?php include_once '../includes/footer.php'; ?>
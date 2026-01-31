<?php
session_start(); // Démarre la session pour accéder aux variables de session
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)

// Vérifie si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php'); // Redirige vers la page de connexion si non connecté
    exit();
}

$user_id = $_SESSION['user_id']; // Récupère l'ID de l'utilisateur connecté
$message = ''; // Variable pour afficher un message de succès ou d'erreur

// Récupérer les données de l'utilisateur AVANT le traitement POST (pour pré-remplir le formulaire)
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupère et sécurise les données du formulaire
    $prenom = htmlspecialchars($_POST['prenom'] ?? '');
    $nom = htmlspecialchars($_POST['nom'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $telephone = htmlspecialchars($_POST['telephone'] ?? '');
    $vehicule = htmlspecialchars($_POST['vehicule'] ?? '');
    $bio = htmlspecialchars($_POST['bio'] ?? '');
    $musique_pref = htmlspecialchars($_POST['musique_pref'] ?? '');
    $fumeur_pref = htmlspecialchars($_POST['fumeur_pref'] ?? '');
    $discussion_pref = htmlspecialchars($_POST['discussion_pref'] ?? '');
    $photo_profil = $user['photo_profil'] ?? 'default.png'; // Par défaut, garde l'ancienne photo

    // Gestion de l'upload de la photo de profil
    if (isset($_FILES['photo_profil']) && $_FILES['photo_profil']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/profiles/'; // Dossier de destination
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true); // Crée le dossier s'il n'existe pas
        }

        $allowedTypes = ['image/jpeg', 'image/png']; // Types de fichiers acceptés
        $fileType = mime_content_type($_FILES['photo_profil']['tmp_name']); // Type du fichier uploadé

        if (in_array($fileType, $allowedTypes)) {
            $extension = pathinfo($_FILES['photo_profil']['name'], PATHINFO_EXTENSION); // Récupère l'extension
            $newFilename = 'profile_'.uniqid().'.'.$extension; // Nouveau nom unique pour la photo
            
            // Déplace le fichier uploadé dans le dossier de destination
            if (move_uploaded_file($_FILES['photo_profil']['tmp_name'], $uploadDir.$newFilename)) {
                // Supprime l'ancienne photo si ce n'est pas la photo par défaut
                if ($user['photo_profil'] !== 'default.png') {
                    @unlink($uploadDir.$user['photo_profil']);
                }
                $photo_profil = $newFilename; // Met à jour le nom de la photo à enregistrer en base
            }
        }
    }

    try {
        // Prépare la requête SQL pour mettre à jour les informations de l'utilisateur
        $stmt = $pdo->prepare("
        UPDATE utilisateurs SET
            prenom = ?,
            nom = ?,
            email = ?,
            telephone = ?,
            vehicule = ?,
            photo_profil = ?,
            bio = ?,
            musique_pref = ?,
            fumeur_pref = ?,
            discussion_pref = ?
        WHERE id = ?
    ");
        // Exécute la requête avec les nouvelles valeurs
        $stmt->execute([
            $prenom, 
            $nom, 
            $email, 
            $telephone, 
            $vehicule, 
            $photo_profil, 
            $bio, 
            $musique_pref, 
            $fumeur_pref, 
            $discussion_pref, 
            $user_id
        ]);
        $message = '<div class="alert alert-success">Profil mis à jour !</div>'; // Message de succès
        
        // Recharge les données de l'utilisateur pour afficher les modifications
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    } catch (PDOException $e) {
        // Affiche un message d'erreur en cas de problème avec la base de données
        $message = '<div class="alert alert-danger">Erreur: '.$e->getMessage().'</div>';
    }
}

include '../includes/header.php'; // Inclut le header du site
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h3><i class="fas fa-user-edit me-2"></i>Modifier mon profil</h3>
                </div>
                <div class="card-body">
                    <?= $message // Affiche le message de succès ou d'erreur ?>
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-4 text-center">
                            <!-- Affiche la photo de profil actuelle -->
                            <img src="../uploads/profiles/<?= htmlspecialchars($user['photo_profil'] ?? 'default.png') ?>" 
                                 alt="Votre photo de profil" 
                                 class="rounded-circle mb-2" 
                                 style="width: 150px; height: 150px; object-fit: cover;">
                            <div class="mb-3">
                                <label class="form-label">Changer la photo de profil</label>
                                <input type="file" name="photo_profil" class="form-control" accept="image/jpeg, image/png">
                                <small class="text-muted">Formats acceptés: JPG, PNG (max 2MB)</small>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" name="prenom" class="form-control" 
                                   value="<?= htmlspecialchars($user['prenom'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input type="text" name="nom" class="form-control" 
                                   value="<?= htmlspecialchars($user['nom'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control" 
                                   value="<?= htmlspecialchars($user['telephone'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Véhicule</label>
                            <input type="text" name="vehicule" class="form-control" 
                                   value="<?= htmlspecialchars($user['vehicule'] ?? '') ?>" 
                                   placeholder="Modèle et places disponibles">
                        </div>

                        <!-- Section Préférences - Style simple et efficace -->
<div class="mb-4">
    <h5 class="mb-3">Préférences</h5>
    
    <!-- Musique - Zone de texte libre -->
    <div class="mb-3">
        <label class="form-label">
            <i class="fas fa-music me-2"></i>Musique en voiture
        </label>
        <textarea name="musique_pref" class="form-control" rows="3"
                  placeholder="Ex: J'aime le rock, pas de métal, volume modéré..."><?= 
                  htmlspecialchars($user['musique_pref'] ?? '') ?></textarea>
    </div>
    
    <!-- Fumeur -->
    <div class="mb-3">
        <label class="form-label">Fumeur</label>
        <select name="fumeur_pref" class="form-select">
            <option value="Non spécifié" <?= ($user['fumeur_pref'] === "Non spécifié") ? 'selected' : '' ?>>Non spécifié</option>
            <option value="Oui" <?= ($user['fumeur_pref'] === "Oui") ? 'selected' : '' ?>>Oui</option>
            <option value="Non" <?= ($user['fumeur_pref'] === "Non") ? 'selected' : '' ?>>Non</option>
        </select>
    </div>
    
    <!-- Discussion -->
    <div class="mb-3">
        <label class="form-label">Discussion</label>
        <select name="discussion_pref" class="form-select">
            <option value="J'aime discuter" <?= ($user['discussion_pref'] === "J'aime discuter") ? 'selected' : '' ?>>J'aime discuter</option>
            <option value="Je préfère le silence" <?= ($user['discussion_pref'] === "Je préfère le silence") ? 'selected' : '' ?>>Je préfère le silence</option>
        </select>
    </div>
</div>
<div class="mb-4">
    
    <!-- Section À propos de moi -->
    <div class="mb-3">
        <label class="form-label">
            <i class="fas fa-quote-left text-primary me-2"></i>À propos de moi
        </label>
        <textarea name="bio" class="form-control" rows="5" 
                  placeholder="Parlez un peu de vous (vos centres d'intérêt, votre attitude en voiture...)"><?= 
                  htmlspecialchars($user['bio'] ?? '') ?></textarea>
        <div class="d-flex justify-content-between mt-2">
            <small class="text-muted">Minimum 20 caractères</small>
            <small><span id="bio-counter"><?= strlen($user['bio'] ?? '') ?></span>/500 max</small>
        </div>
    </div>
    
    <!-- Bouton Enregistrer -->
    <div class="text-end mt-4">
        <button type="submit" class="btn btn-primary px-4">
            <i class="fas fa-save me-2"></i>Enregistrer les modifications
        </button>
    </div>
</div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; // Inclut le footer du site ?>
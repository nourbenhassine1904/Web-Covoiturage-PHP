<?php 
require_once '../includes/init.php'; // Inclut le fichier d'initialisation (connexion, session, etc.)

// Initialisation des variables pour le formulaire
$prenom = $nom = $email = $telephone = $mot_de_passe = $password_confirm = $role = $vehicule = '';
$errors = [];      // Tableau pour stocker les messages d'erreur
$success = false;  // Indique si l'inscription a réussi

// Traitement du formulaire lors de la soumission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération et nettoyage des données du formulaire
    $prenom = trim(htmlspecialchars($_POST['prenom']));
    $nom = trim(htmlspecialchars($_POST['nom']));
    $email = trim(htmlspecialchars($_POST['email']));
    $telephone = trim(htmlspecialchars($_POST['telephone']));
    $mot_de_passe = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $role = isset($_POST['role']) ? $_POST['role'] : '';
    $vehicule = isset($_POST['vehicule']) ? trim(htmlspecialchars($_POST['vehicule'])) : '';
    $conditions = isset($_POST['conditions']) ? true : false;

    // Validation des données du formulaire
    if (empty($prenom)) {
        $errors[] = "Le prénom est requis.";
    }
    
    if (empty($nom)) {
        $errors[] = "Le nom est requis.";
    }
    
    if (empty($email)) {
        $errors[] = "L'email est requis.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format d'email invalide.";
    } else {
        // Vérifie si l'email existe déjà dans la base
        $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email = :email");
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        if ($stmt->fetch()) {
            $errors[] = "Cette adresse email est déjà utilisée.";
        }
    }
    
    if (empty($telephone)) {
        $errors[] = "Le numéro de téléphone est requis.";
    } elseif (!preg_match("/^[0-9]{8}$/", $telephone)) {
        $errors[] = "Format de téléphone invalide (10 chiffres attendus).";
    }
    
    if (empty($mot_de_passe)) {
        $errors[] = "Le mot de passe est requis.";
    } elseif (strlen($mot_de_passe) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    
    if ($mot_de_passe !== $password_confirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }
    
    if (empty($role)) {
        $errors[] = "Veuillez sélectionner votre type d'utilisateur.";
    }
    
    if (!$conditions) {
        $errors[] = "Vous devez accepter les conditions d'utilisation.";
    }

    // Si aucune erreur, on enregistre l'utilisateur dans la base de données
    if (empty($errors)) {
        // Hasher le mot de passe pour la sécurité
        $hashed_password = password_hash($mot_de_passe, PASSWORD_DEFAULT);
        
        // Préparer et exécuter la requête d'insertion selon la structure de la base
        $stmt = $conn->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, telephone, role, vehicule, date_inscription) 
                        VALUES (:nom, :prenom, :email, :mot_de_passe, :telephone, :role, :vehicule, NOW())");

        $stmt->bindValue(':prenom', $prenom);
        $stmt->bindValue(':nom', $nom);
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':telephone', $telephone);
        $stmt->bindValue(':mot_de_passe', $hashed_password);
        $stmt->bindValue(':role', $role);
        $stmt->bindValue(':vehicule', $vehicule);
        
        if ($stmt->execute()) {
            $success = true; // Inscription réussie
            // Redirection automatique après 2 secondes vers la page de connexion
            header("Refresh: 2; URL=connexion.php");
        } else {
            $errors[] = "Erreur lors de l'inscription: " . $conn->errorInfo()[2];
        }
    }
}
include '../includes/header.php'; // Inclut le header du site
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if ($success): ?>
                <!-- Message de succès après inscription -->
                <div class="alert alert-success">
                    <i class="fas fa-check-circle me-2"></i>
                    Votre compte a été créé avec succès! Vous allez être redirigé vers la page de connexion.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <!-- Affichage des erreurs de validation -->
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Erreur(s):</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card shadow">
                <div class="card-header bg-white py-3">
                    <h2 class="text-center mb-0">
                        <i class="fas fa-user-plus text-primary me-2"></i>
                        Créer un compte
                    </h2>
                </div>
                <div class="card-body p-4">
                    <!-- Formulaire d'inscription -->
                    <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="needs-validation" novalidate>
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="prenom" class="form-label">Prénom</label>
                                <div class="input-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="prenom" name="prenom" value="<?= $prenom; ?>" required>
                                </div>
                                <div class="invalid-feedback">
                                    Veuillez entrer votre prénom.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="nom" class="form-label">Nom</label>
                                <div class="input-icon">
                                    <i class="fas fa-user"></i>
                                    <input type="text" class="form-control" id="nom" name="nom" value="<?= $nom; ?>" required>
                                </div>
                                <div class="invalid-feedback">
                                    Veuillez entrer votre nom.
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label">Adresse email</label>
                            <div class="input-icon">
                                <i class="fas fa-envelope"></i>
                                <input type="email" class="form-control" id="email" name="email" value="<?= $email; ?>" required>
                            </div>
                            <div class="invalid-feedback">
                                Veuillez entrer une adresse email valide.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="telephone" class="form-label">Numéro de téléphone</label>
                            <div class="input-icon">
                                <i class="fas fa-phone"></i>
                                <input type="tel" class="form-control" id="telephone" name="telephone" value="<?= $telephone; ?>" required>
                            </div>
                            <div class="invalid-feedback">
                                Veuillez entrer un numéro de téléphone valide.
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="password" class="form-label">Mot de passe</label>
                                <div class="input-icon">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="8">
                                </div>
                                <div class="invalid-feedback">
                                    Le mot de passe doit contenir au moins 8 caractères.
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="password_confirm" class="form-label">Confirmer le mot de passe</label>
                                <div class="input-icon">
                                    <i class="fas fa-lock"></i>
                                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                                </div>
                                <div class="invalid-feedback">
                                    Les mots de passe ne correspondent pas.
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Vous êtes principalement</label>
                            <div class="d-flex gap-3">
                                <!-- Choix du rôle utilisateur -->
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="conducteur" value="conducteur" <?= $role == 'conducteur' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="conducteur">
                                        <i class="fas fa-car text-primary me-1"></i> Conducteur
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="passager" value="passager" <?= $role == 'passager' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="passager">
                                        <i class="fas fa-walking text-primary me-1"></i> Passager
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="role" id="admin" value="admin" <?= $role == 'admin' ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="admin">
                                        <i class="fas fa-user-shield text-primary me-1"></i> Admin
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3 driver-info">
                            <label for="vehicule" class="form-label">Véhicule (optionnel si conducteur)</label>
                            <input type="text" class="form-control" id="vehicule" name="vehicule" value="<?= $vehicule; ?>" placeholder="Ex: Renault Clio, 5 places">
                        </div>

                        <div class="mb-3">
                            <div class="form-check">
                                <!-- Case à cocher pour accepter les conditions d'utilisation -->
                                <input class="form-check-input" type="checkbox" id="conditions" name="conditions" required>
                                <label class="form-check-label" for="conditions">
                                    J'accepte les <a href="#" data-bs-toggle="modal" data-bs-target="#conditionsModal">conditions d'utilisation</a> et la <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">politique de confidentialité</a>.
                                </label>
                                <div class="invalid-feedback">
                                    Vous devez accepter les conditions d'utilisation.
                                </div>
                            </div>
                        </div>

                        <div class="text-center mt-4">
                            <!-- Bouton pour soumettre le formulaire -->
                            <button type="submit" class="btn btn-primary px-5 py-2">
                                <i class="fas fa-user-plus me-2"></i> Créer mon compte
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <!-- Lien vers la page de connexion -->
                        <p>Vous avez déjà un compte ? <a href="connexion.php">Connectez-vous</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Conditions d'utilisation -->
<div class="modal fade" id="conditionsModal" tabindex="-1" aria-labelledby="conditionsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="conditionsModalLabel">Conditions d'utilisation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Conditions d'utilisation du service CoVoiturage...</p>
                <!-- Contenu des conditions -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Politique de confidentialité -->
<div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="privacyModalLabel">Politique de confidentialité</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Politique de confidentialité du service CoVoiturage...</p>
                <!-- Contenu de la politique -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Script de validation côté client -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Validation du formulaire Bootstrap (empêche l'envoi si champs invalides)
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Vérification de la correspondance des mots de passe en direct
    const password = document.getElementById('password');
    const passwordConfirm = document.getElementById('password_confirm');
    passwordConfirm.addEventListener('input', function() {
        if (password.value !== passwordConfirm.value) {
            passwordConfirm.setCustomValidity('Les mots de passe ne correspondent pas.');
        } else {
            passwordConfirm.setCustomValidity('');
        }
    });

    // Afficher/masquer le champ véhicule selon le type d'utilisateur
    const typeUtilisateur = document.querySelectorAll('input[name="role"]');
    const vehiculeInfo = document.querySelector('.driver-info');
    
    function toggleVehiculeField() {
        const selectedType = document.querySelector('input[name="role"]:checked');
        if (selectedType && selectedType.value === 'passager') {
            vehiculeInfo.style.display = 'none';
        } else {
            vehiculeInfo.style.display = 'block';
        }
    }
    
    typeUtilisateur.forEach(function(radio) {
        radio.addEventListener('change', toggleVehiculeField);
    });
    
    // Exécuter au chargement pour définir l'état initial du champ véhicule
    if (document.querySelector('input[name="role"]:checked')) {
        toggleVehiculeField();
    }
});
</script>

<?php include '../includes/footer.php'; // Inclut le footer du site ?>
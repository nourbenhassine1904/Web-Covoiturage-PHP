<?php
// Inclusion du fichier d'initialisation (au tout début)
require_once '../includes/init.php';

// Ensuite seulement inclure les autres fichiers

// Rediriger si l'utilisateur est déjà connecté
if (isset($_SESSION['user_id'])) {
    // Si l'utilisateur est déjà connecté, on le renvoie vers la page d'accueil
    header('Location: ../index.php');
    exit();
}

// Initialisation des variables
$email = '';         // Pour pré-remplir le champ email en cas d'erreur
$errors = [];        // Tableau pour stocker les messages d'erreur
$success = false;    // Indique si la connexion a réussi

// Traitement du formulaire lors de la soumission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération et nettoyage des données du formulaire
    $email = trim(htmlspecialchars($_POST['email']));
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false; // "Se souvenir de moi" coché ou non

    // Validation de base
    if (empty($email)) {
        $errors[] = "L'adresse email est requise.";
    }

    if (empty($password)) {
        $errors[] = "Le mot de passe est requis.";
    }

    // Si pas d'erreurs, vérifier les identifiants
    if (empty($errors)) {
        try {
            // Préparer et exécuter la requête pour trouver l'utilisateur par email
            $stmt = $conn->prepare("SELECT id, prenom, nom, email, mot_de_passe, role FROM utilisateurs WHERE email = :email");
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->execute();

            // Récupérer les résultats de la requête
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Vérifier si un utilisateur a été trouvé
            if ($user) {
                // Vérifier le mot de passe avec password_verify
                if (password_verify($password, $user['mot_de_passe'])) {
                    // Connexion réussie, créer la session utilisateur
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_nom'] = $user['nom'];
                    $_SESSION['user_prenom'] = $user['prenom'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['logged_in'] = true;

                    // Vérifier si l'utilisateur est un administrateur
                    if ($user['role'] === 'admin') {
                        $_SESSION['is_admin'] = 1; // Ajouter ce flag pour identifier un admin

                        // Rediriger vers le tableau de bord admin
                        header('Location: ../admin/dashboard.php');
                        exit();
                    }

                    // Gestion du "Se souvenir de moi"
                    if ($remember) {
                        // Générer un token unique pour l'utilisateur
                        $token = bin2hex(random_bytes(32));
                        $hashed_token = hash('sha256', $token);

                        // Supprimer les anciens tokens pour cet utilisateur
                        $delete_stmt = $conn->prepare("DELETE FROM auth_tokens WHERE user_id = :user_id");
                        $delete_stmt->bindParam(':user_id', $user['id'], PDO::PARAM_INT);
                        $delete_stmt->execute();

                        // Stocker le nouveau token (expire dans 30 jours)
                        $expiry = date('Y-m-d H:i:s', time() + 30 * 24 * 60 * 60);
                        $token_stmt = $conn->prepare("INSERT INTO auth_tokens (user_id, token, expiry) VALUES (:user_id, :token, :expiry)");
                        $token_stmt->bindParam(':user_id', $user['id'], PDO::PARAM_INT);
                        $token_stmt->bindParam(':token', $hashed_token, PDO::PARAM_STR);
                        $token_stmt->bindParam(':expiry', $expiry, PDO::PARAM_STR);
                        $token_stmt->execute();

                        // Définir le cookie (expire dans 30 jours)
                        setcookie(
                            'remember_token',
                            $token,
                            [
                                'expires' => time() + 30 * 24 * 60 * 60,
                                'path' => '/',
                                'secure' => true,     // Uniquement pour HTTPS
                                'httponly' => true,   // Non accessible en JavaScript
                                'samesite' => 'Strict' // Protection CSRF
                            ]
                        );
                    }

                    // Redirection vers la page d'accueil ou la page demandée avant connexion
                    $redirect = isset($_SESSION['redirect_url']) ? $_SESSION['redirect_url'] : '../index.php';
                    unset($_SESSION['redirect_url']); // Nettoyer la variable de session

                    header("Location: $redirect");
                    exit();
                } else {
                    // Mot de passe incorrect
                    $errors[] = "Email ou mot de passe incorrect.";
                }
            } else {
                // Aucun utilisateur trouvé avec cet email
                $errors[] = "Email ou mot de passe incorrect.";
            }
        } catch (PDOException $e) {
            // Gestion des erreurs de connexion à la base de données
            $errors[] = "Erreur de connexion: " . $e->getMessage();
        }
    }
}
// APRÈS tout traitement qui pourrait utiliser header(), inclure l'en-tête HTML
include '../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <?php if (!empty($errors)): ?>
                <!-- Affichage des messages d'erreur -->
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
                        <i class="fas fa-sign-in-alt text-primary me-2"></i>
                        Connexion
                    </h2>
                </div>
                <div class="card-body p-4">
                    <!-- Formulaire de connexion -->
                    <form action="<?= htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label for="email" class="form-label">Adresse email</label>
                            <div class="input-icon">
                                <i class="fas fa-envelope"></i>
                                <input type="email" class="form-control" id="email" name="email" value="<?= $email; ?>" required>
                            </div>
                            <div class="invalid-feedback">
                                Veuillez entrer une adresse email valide.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label">Mot de passe</label>
                            <div class="input-icon">
                                <i class="fas fa-lock"></i>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="invalid-feedback">
                                Veuillez entrer votre mot de passe.
                            </div>
                        </div>

                        <div class="mb-4 d-flex justify-content-between">
                            <div class="form-check">
                                <!-- Case à cocher "Se souvenir de moi" -->
                                <input class="form-check-input" type="checkbox" id="remember" name="remember">
                                <label class="form-check-label" for="remember">
                                    Se souvenir de moi
                                </label>
                            </div>
                            <!-- Lien pour réinitialiser le mot de passe -->
                            <a href="mot_de_passe_oublie.php" class="text-primary">Mot de passe oublié ?</a>
                        </div>

                        <div class="text-center">
                            <!-- Bouton de soumission du formulaire -->
                            <button type="submit" class="btn btn-primary px-5 py-2">
                                <i class="fas fa-sign-in-alt me-2"></i> Se connecter
                            </button>
                        </div>
                    </form>

                    <div class="text-center mt-4">
                        <!-- Lien vers la page d'inscription -->
                        <p>Vous n'avez pas de compte ? <a href="inscription.php">Inscrivez-vous</a></p>
                    </div>
                </div>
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
})
</script>

<?php include '../includes/footer.php'; ?>
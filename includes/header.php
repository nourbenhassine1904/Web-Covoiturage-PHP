<?php
// Démarre la session si ce n'est pas déjà fait (pour gérer la connexion utilisateur)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifie si l'utilisateur est connecté (sert à afficher les bons liens dans le menu)
$loggedIn = isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;

// Fonction utilitaire pour obtenir le bon chemin relatif selon la page (utile pour les liens et les assets)
function getRelativePath() {
    $currentPath = $_SERVER['PHP_SELF'];
    return strpos($currentPath, '/pages/') !== false ? '../' : '';
}
$path = getRelativePath();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CoVoiturage - Partagez vos trajets</title>
    <!-- Inclusion de Bootstrap et FontAwesome pour le style et les icônes -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Feuille de style personnalisée du projet (avec version pour forcer le rafraîchissement du cache) -->
    <link rel="stylesheet" href="<?php echo $path; ?>assets/css/style.css?v=<?php echo time(); ?>">
    <style>
        /* Styles personnalisés pour la barre de navigation */
        .navbar {
            background-color: #ffffff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            border-bottom: 2px solid #87ceeb;
        }
        .navbar-brand {
            color: #ff69b4 !important;
            transition: color 0.3s;
        }
        .navbar-brand:hover {
            color: #87ceeb !important;
        }
        .nav-link {
            color: #333333 !important;
            transition: color 0.3s;
        }
        .nav-link:hover {
            color: #ff69b4 !important;
        }
        .navbar-toggler {
            border-color: #87ceeb;
        }
        .dropdown-menu {
            background-color: #fff0f0;
            border: 1px solid #87ceeb;
            border-radius: 10px;
        }
        .dropdown-item {
            color: #333333 !important;
        }
        .dropdown-item:hover {
            background-color: #ff69b4;
            color: white !important;
        }
    </style>
</head>
<body>
    <header>
        <!-- Barre de navigation principale du site -->
        <nav class="navbar navbar-expand-lg navbar-light">
            <div class="container">
                <!-- Logo et nom du site (cliquable, retourne à l'accueil) -->
                <a class="navbar-brand" href="<?php echo $path; ?>index.php">
                    <i class="fas fa-car-side me-2" style="color: #87ceeb;"></i>
                    <span class="fw-bold">Co</span>Voiturage
                </a>
                <!-- Bouton pour afficher/cacher le menu sur mobile -->
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <!-- Menu de navigation (liens à droite) -->
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ms-auto">
                        <!-- Lien vers la page de recherche de trajets -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>pages/recherche_trajet.php">
                                <i class="fas fa-search me-1" style="color: #87ceeb;"></i> Rechercher
                            </a>
                        </li>
                        <!-- Lien pour proposer un nouveau trajet -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>pages/ajout_trajet.php">
                                <i class="fas fa-plus-circle me-1" style="color: #87ceeb;"></i> Proposer un trajet
                            </a>
                        </li>
                        <?php if (!$loggedIn): ?>
                        <!-- Si l'utilisateur n'est PAS connecté, on affiche les liens Connexion et Inscription -->
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>pages/connexion.php">
                                <i class="fas fa-sign-in-alt me-1" style="color: #87ceeb;"></i> Connexion
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $path; ?>pages/inscription.php">
                                <i class="fas fa-user-plus me-1" style="color: #87ceeb;"></i> Inscription
                            </a>
                        </li>
                        <?php else: ?>
                        <!-- Si l'utilisateur est connecté, on affiche un menu déroulant avec son prénom et des liens utiles -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1" style="color: #87ceeb;"></i> <?php echo htmlspecialchars($_SESSION['user_prenom']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="<?php echo $path; ?>pages/profil.php">Mon profil</a></li>
                                <li><a class="dropdown-item" href="<?php echo $path; ?>pages/mes_reservations.php">Mes réservations</a></li>
                                <li><hr class="dropdown-divider" style="border-color: #87ceeb;"></li>
                                <li><a class="dropdown-item" href="<?php echo $path; ?>pages/deconnexion.php">Déconnexion</a></li>
                            </ul>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </nav>
    </header>
    <!-- Début du contenu principal de la page -->
    <main class="container py-4">
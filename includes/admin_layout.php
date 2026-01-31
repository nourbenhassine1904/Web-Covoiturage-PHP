<?php
// Démarrer la session si ce n'est pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifie que l'utilisateur est connecté ET qu'il est administrateur
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Si l'utilisateur n'est pas admin, on sauvegarde l'URL actuelle pour le rediriger après connexion
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header('Location: ../pages/connexion.php');
    exit();
}

// Fonction utilitaire pour obtenir le chemin relatif des fichiers CSS/JS
function getAdminRelativePath() {
    return '../';
}
$path = getAdminRelativePath();

// Connexion à la base de données si ce n'est pas déjà fait
if (!isset($conn)) {
    require_once __DIR__ . '/config.php';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration - CoVoiturage</title>
    <!-- Inclusion de Bootstrap et des icônes pour le style de l'interface admin -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Feuille de style personnalisée du projet -->
    <link rel="stylesheet" href="<?php echo $path; ?>assets/css/style.css">
</head>
<body>
    <!-- Inclusion de la barre latérale d'administration (menu de navigation admin) -->
    <?php include_once __DIR__ . "/sidebar_admin.php"; ?>
    
    <!-- Début du contenu principal de la page admin -->
    <div class="main-content">
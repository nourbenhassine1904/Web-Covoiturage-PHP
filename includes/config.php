<?php
/**
 * Configuration de la base de données et constantes du projet
 * Ce fichier centralise tous les paramètres importants pour le site de covoiturage.
 */

// Empêche de charger ce fichier plusieurs fois (évite les conflits)
if (!defined('CONFIG_LOADED')) {
    define('CONFIG_LOADED', true);
}

// Empêche l'accès direct à ce fichier depuis le navigateur pour des raisons de sécurité
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    exit('Accès direct interdit.');
}

// ---------- Paramètres de connexion à la base de données ----------
// Ces constantes servent à se connecter à la base de données du projet
define('DB_HOST', 'localhost');      // Adresse du serveur de base de données (ici, local)
define('DB_PORT', '3307');           // Port utilisé par MariaDB (à adapter selon votre config)
define('DB_NAME', 'covoiturage');    // Nom de la base de données utilisée pour le projet
define('DB_USER', 'root');           // Nom d'utilisateur pour se connecter à la base
define('DB_PASS', '');               // Mot de passe (vide par défaut sur WAMP)

// ---------- Chemins et URLs utiles pour le projet ----------
// Ces constantes facilitent la gestion des chemins et liens dans le code
define('SITE_URL', 'http://localhost/Projet_WEB_Covoiturage_VF'); // URL de base du site
define('ROOT_PATH', dirname(__DIR__));                         // Chemin absolu du dossier racine du projet
define('BASE_DIR', __DIR__);                                   // Chemin du dossier actuel (includes)

// ---------- Autres constantes de configuration ----------
// Informations générales et paramètres globaux du site
define('APP_NAME', 'EcoDrive');                                // Nom de l'application
define('EMAIL_ADMIN', 'admin@ecodrive.fr');                    // Email de l'administrateur
define('UPLOAD_DIR', ROOT_PATH . '/uploads/');                 // Dossier où seront stockés les fichiers uploadés
define('MAX_FILE_SIZE', 5242880);                              // Taille maximale des fichiers uploadés (5 Mo)

// ---------- Durée de la session utilisateur ----------
// Définit la durée de validité d'une session utilisateur (ici, 1 heure)
define('SESSION_DURATION', 3600); // Durée en secondes (ici, 1 heure)

// ---------- Connexion à la base de données avec PDO ----------
// Création de l'objet PDO pour se connecter à la base de données
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,         // Affiche les erreurs SQL
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,    // Retourne les résultats sous forme de tableau associatif
            PDO::ATTR_EMULATE_PREPARES => false                  // Utilise les vraies requêtes préparées
        ]
    );

    $db = $pdo;   // Alias pour compatibilité avec d'autres fichiers
    $conn = $pdo; // Autre alias pour compatibilité

} catch (PDOException $e) {
    // Si la connexion échoue, on affiche un message d'erreur et on arrête le script
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}

// ---------- Fonctions utilitaires pour la gestion des sessions et des rôles ----------

// Vérifie si un utilisateur est connecté (retourne true/false)
if (!function_exists('isUserLoggedIn')) {
    function isUserLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}

// Vérifie si l'utilisateur connecté est un administrateur
if (!function_exists('isAdmin')) {
    function isAdmin() {
        return isUserLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }
}

// Vérifie si l'utilisateur connecté est un conducteur
if (!function_exists('isConducteur')) {
    function isConducteur() {
        return isUserLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'conducteur';
    }
}

// Vérifie si l'utilisateur connecté est un passager
if (!function_exists('isPassager')) {
    function isPassager() {
        return isUserLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] === 'passager';
    }
}

// Fonction pour rediriger l'utilisateur vers une autre page du site
if (!function_exists('redirect')) {
    function redirect($path) {
        header('Location: ' . SITE_URL . '/' . ltrim($path, '/'));
        exit;
    }
}
?>
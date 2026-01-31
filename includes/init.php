<?php
// init.php - À placer dans le dossier includes/
// Ce fichier centralise l'initialisation des ressources communes pour tout le projet

// Démarrer la session si elle n'est pas déjà active
// (Nécessaire pour gérer l'authentification et les variables de session)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Inclure la configuration du projet (connexion à la base, constantes, etc.)
require_once __DIR__ . '/config.php';

// Définir des fonctions utilitaires globales

/**
 * Retourne l'URL de base du site, utile pour générer des liens absolus dynamiquement.
 * Exemple : http://localhost/Projet_WEB_Covoiturage_VF
 */
function get_base_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $base_path = dirname($_SERVER['PHP_SELF'], 2); // Remonte de 2 niveaux depuis le script actuel
    return $protocol . $host . $base_path;
}

// D'autres fonctions utilitaires globales peuvent être ajoutées ici si besoin...
?>
<?php
session_start(); // Démarre la session pour accéder aux variables de session

// Détruire toutes les variables de session
$_SESSION = array(); // Vide le tableau $_SESSION (supprime toutes les données de session)

// Détruire la session
session_destroy(); // Termine la session côté serveur (l'utilisateur est déconnecté)

// Rediriger vers la page d'accueil
header('Location: ../index.php'); // Envoie l'utilisateur vers la page d'accueil du site
exit(); // Arrête l'exécution du script pour éviter tout code supplémentaire
?>
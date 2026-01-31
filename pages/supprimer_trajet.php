<?php
session_start(); // Démarre la session pour accéder aux variables de session
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php'); // Redirige vers la page de connexion si non connecté
    exit();
}

$user_id = $_SESSION['user_id']; // Récupère l'ID de l'utilisateur connecté

// Vérifier si l'ID du trajet est passé en paramètre dans l'URL
if (!isset($_GET['id_trajet']) || empty($_GET['id_trajet'])) {
    $_SESSION['error'] = "ID du trajet manquant."; // Message d'erreur si l'ID n'est pas fourni
    header('Location: mes_trajets.php'); // Redirige vers la liste des trajets
    exit();
}

$id_trajet = intval($_GET['id_trajet']); // Récupère l'ID du trajet à supprimer

// Vérifier que le trajet appartient bien à l'utilisateur connecté
$query = $pdo->prepare("SELECT conducteur_id FROM trajets WHERE id_trajet = ?");
$query->execute([$id_trajet]);
$trajet = $query->fetch(PDO::FETCH_ASSOC);

if (!$trajet || $trajet['conducteur_id'] != $user_id) {
    // Si le trajet n'existe pas ou n'appartient pas à l'utilisateur, on bloque la suppression
    $_SESSION['error'] = "Vous n'êtes pas autorisé à supprimer ce trajet.";
    header('Location: mes_trajets.php');
    exit();
}

// Supprimer le trajet de la base de données
try {
    $query = $pdo->prepare("DELETE FROM trajets WHERE id_trajet = ?");
    $query->execute([$id_trajet]);
    $_SESSION['success'] = "Trajet supprimé avec succès."; // Message de succès
} catch (PDOException $e) {
    $_SESSION['error'] = "Erreur lors de la suppression du trajet : " . $e->getMessage(); // Message d'erreur si problème SQL
}

// Rediriger vers la page "Mes trajets" après la suppression ou en cas d'erreur
header('Location: mes_trajets.php');
exit();
?>
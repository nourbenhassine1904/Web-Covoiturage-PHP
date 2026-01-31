<?php
session_start(); // Démarre la session pour accéder aux variables de session
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php'); // Redirige vers la page de connexion si non connecté
    exit();
}

$user_id = $_SESSION['user_id']; // Récupère l'ID de l'utilisateur connecté

// Vérifier si l'ID du trajet est fourni dans l'URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "ID du trajet invalide."; // Message d'erreur si l'ID est absent ou invalide
    header('Location: mes_trajets.php'); // Redirige vers la liste des trajets
    exit();
}

$trajet_id = intval($_GET['id']); // Récupère l'ID du trajet

// Vérifier que le trajet existe et appartient au conducteur connecté
$query = $pdo->prepare("SELECT * FROM trajets WHERE id_trajet = :trajet_id AND conducteur_id = :user_id");
$query->execute([':trajet_id' => $trajet_id, ':user_id' => $user_id]);
$trajet = $query->fetch(PDO::FETCH_ASSOC);

if (!$trajet) {
    // Si le trajet n'existe pas ou n'appartient pas à l'utilisateur, on bloque l'accès
    $_SESSION['error'] = "Ce trajet n'existe pas ou vous n'êtes pas autorisé à voir ses réservations.";
    header('Location: mes_trajets.php');
    exit();
}

// Récupérer toutes les réservations pour ce trajet
$query = $pdo->prepare("
    SELECT r.reserv_id, r.passager_id, r.places_reservee, r.statut, r.date_reservation,
           u.prenom, u.nom
    FROM reservations r
    JOIN utilisateurs u ON r.passager_id = u.id
    WHERE r.trajet_id = :trajet_id
    ORDER BY r.date_reservation DESC
");
$query->execute([':trajet_id' => $trajet_id]);
$reservations = $query->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les messages échangés entre le conducteur et chaque passager pour chaque réservation
$messages = [];
foreach ($reservations as $reservation) {
    $passager_id = $reservation['passager_id'];
    $conducteur_id = $user_id;
    $query = $pdo->prepare("
        SELECT m.message_id, m.expediteur_id, m.destinataire_id, m.contenu, m.date_envoi, m.lu,
               u.prenom AS expediteur_prenom
        FROM messages m
        JOIN utilisateurs u ON m.expediteur_id = u.id
        WHERE (m.expediteur_id = :conducteur_id1 AND m.destinataire_id = :passager_id1)
           OR (m.expediteur_id = :passager_id2 AND m.destinataire_id = :conducteur_id2)
        ORDER BY m.date_envoi ASC
    ");
    $query->execute([
        ':conducteur_id1' => $conducteur_id,
        ':passager_id1' => $passager_id,
        ':passager_id2' => $passager_id,
        ':conducteur_id2' => $conducteur_id
    ]);
    $reservation_messages = $query->fetchAll(PDO::FETCH_ASSOC);
    $messages[$reservation['reserv_id']] = $reservation_messages;
}

// Marquer un message comme lu si demandé via l'URL
if (isset($_GET['mark_as_read']) && is_numeric($_GET['mark_as_read'])) {
    $message_id = intval($_GET['mark_as_read']);
    $query = $pdo->prepare("UPDATE messages SET lu = 1 WHERE message_id = :message_id AND destinataire_id = :user_id");
    $query->execute([':message_id' => $message_id, ':user_id' => $user_id]);
    header("Location: voir_reservations.php?id=$trajet_id"); // Recharge la page après action
    exit();
}

// Traitement de l'envoi d'un message au passager (formulaire POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyer_message'])) {
    $passager_id = intval($_POST['passager_id']); // ID du passager destinataire
    $message = trim($_POST['message']); // Contenu du message
    $conducteur_id = $_SESSION['user_id'];

    if (!empty($message)) {
        // Insère le message dans la base de données
        $query = $pdo->prepare("
            INSERT INTO messages (expediteur_id, destinataire_id, contenu, date_envoi, lu) 
            VALUES (:expediteur_id, :destinataire_id, :contenu, NOW(), 0)
        ");
        $query->execute([
            ':expediteur_id' => $conducteur_id,
            ':destinataire_id' => $passager_id,
            ':contenu' => htmlspecialchars($message)
        ]);
        $_SESSION['success'] = "Message envoyé avec succès au passager.";
    } else {
        $_SESSION['error'] = "Le message ne peut pas être vide.";
    }
    header("Location: voir_reservations.php?id=$trajet_id"); // Recharge la page après envoi
    exit();
}

// Accepter ou refuser une réservation (via lien GET)
if (isset($_GET['action']) && isset($_GET['reserv_id']) && is_numeric($_GET['reserv_id'])) {
    $reservation_id = intval($_GET['reserv_id']);
    $action = $_GET['action'];

    // Vérifier que la réservation appartient bien à ce trajet et à ce conducteur
    $query = $pdo->prepare("
        SELECT r.reserv_id 
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.id_trajet
        WHERE r.reserv_id = :reserv_id AND t.id_trajet = :trajet_id AND t.conducteur_id = :user_id
    ");
    $query->execute([
        ':reserv_id' => $reservation_id,
        ':trajet_id' => $trajet_id,
        ':user_id' => $user_id
    ]);
    $reservation_exists = $query->fetch(PDO::FETCH_ASSOC);

    if ($reservation_exists) {
        // Si l'action est "confirmer", on termine la réservation
        if ($action === 'confirmer') {
            $query = $pdo->prepare("UPDATE reservations SET statut = 'terminée' WHERE reserv_id = :reserv_id");
            $query->execute([':reserv_id' => $reservation_id]);
            $_SESSION['success'] = "Réservation terminée avec succès.";
        // Si l'action est "rejeter", on rejette la réservation
        } elseif ($action === 'rejeter') {
            $query = $pdo->prepare("UPDATE reservations SET statut = 'rejetee' WHERE reserv_id = :reserv_id");
            $query->execute([':reserv_id' => $reservation_id]);
            $_SESSION['success'] = "Réservation rejetée avec succès.";
        }
    } else {
        $_SESSION['error'] = "Action non autorisée ou réservation introuvable.";
    }
    header("Location: voir_reservations.php?id=$trajet_id"); // Recharge la page après action
    exit();
}

$page_title = "Réservations reçues"; // Titre de la page
include_once '../includes/header.php'; // Inclut le header du site
?>

<!-- Début du contenu HTML -->
<div class="container py-5">
    <h1 class="page-title text-center mb-5 text-gradient animate__animated animate__fadeIn">
        <i class="fas fa-ticket-alt me-2" style="color: #87ceeb;"></i> Réservations reçues
    </h1>
    
    <!-- Affichage des messages de succès ou d'erreur -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success fade show animate__animated animate__bounceIn" role="alert" style="background-color: #e6f4ea; border: 1px solid #87ceeb;">
            <?php echo htmlspecialchars($_SESSION['success']); ?>
            <button type="button" class="btn-close" onclick="this.parentElement.style.display='none';"></button>
            <?php unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger fade show animate__animated animate__bounceIn" role="alert" style="background-color: #fdeded; border: 1px solid #ff69b4;">
            <?php echo htmlspecialchars($_SESSION['error']); ?>
            <button type="button" class="btn-close" onclick="this.parentElement.style.display='none';"></button>
            <?php unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-lg border-0 rounded-4 animate__animated animate__fadeInUp" style="background-color: #fff0f0; border: 2px solid #87ceeb;">
                <div class="card-header d-flex justify-content-between align-items-center text-white" style="background: linear-gradient(90deg, #ff69b4, #ff99cc);">
                    <h3 class="mb-0">Trajet : <?php echo htmlspecialchars($trajet['ville_depart'] . ' → ' . $trajet['ville_arrivee']); ?></h3>
                    <a href="mes_trajets.php" class="btn btn-light rounded-pill"><i class="fas fa-arrow-left" style="color: #87ceeb;"></i> Retour à mes trajets</a>
                </div>
                <div class="card-body">
                    <?php if (empty($reservations)): ?>
                        <!-- Message si aucune réservation pour ce trajet -->
                        <div class="alert alert-info rounded-3 animate__animated animate__fadeIn" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                            <p><i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i> Aucune réservation pour ce trajet.</p>
                        </div>
                    <?php else: ?>
                        <!-- Tableau des réservations -->
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Passager</th>
                                    <th>Date de réservation</th>
                                    <th>Places réservées</th>
                                    <th>Statut</th>
                                    <th>Conversation</th>
                                    <th>Envoyer un message</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservations as $reservation): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar me-2" style="background-color: #87ceeb;">
                                                    <?php echo strtoupper(substr($reservation['prenom'], 0, 1) . substr($reservation['nom'], 0, 1)); ?>
                                                </div>
                                                <span style="color: #ff69b4;"><?php echo htmlspecialchars($reservation['prenom'] . ' ' . substr($reservation['nom'], 0, 1) . '.'); ?></span>
                                            </div>
                                        </td>
                                        <td><?php echo date('d/m/Y à H:i', strtotime($reservation['date_reservation'])); ?></td>
                                        <td><?php echo $reservation['places_reservee']; ?> place(s)</td>
                                        <td>
                                            <?php 
                                            // Affiche le statut de la réservation avec badge et boutons d'action si besoin
                                            switch ($reservation['statut']) {
                                                case 'en attente':
                                                    echo '<span class="badge" style="background-color: #fff3cd; color: #333333;" class="animate__animated animate__pulse">En attente</span>';
                                                    echo '<div class="mt-2">';
                                                    echo '<a href="voir_reservations.php?id=' . $trajet_id . '&action=confirmer&reserv_id=' . $reservation['reserv_id'] . '" class="btn btn-sm btn-success rounded-pill me-1">Confirmée</a>';
                                                    echo '<a href="voir_reservations.php?id=' . $trajet_id . '&action=rejeter&reserv_id=' . $reservation['reserv_id'] . '" class="btn btn-sm btn-danger rounded-pill">Rejetée</a>';
                                                    echo '</div>';
                                                    break;
                                                case 'terminée':
                                                    echo '<span class="badge" style="background-color: #e6f4ea; color: #333333;" class="animate__animated animate__bounce">Terminée</span>';
                                                    break;
                                                case 'rejetee':
                                                    echo '<span class="badge" style="background-color: #fdeded; color: #333333;">Rejetée</span>';
                                                    break;
                                                case 'annulée':
                                                    echo '<span class="badge" style="background-color: #ced4da; color: #333333;">Annulée</span>';
                                                    break;
                                                default:
                                                    echo '<span class="badge" style="background-color: #ced4da; color: #333333;">Inconnu</span>';
                                                    break;
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <!-- Affichage de la conversation avec le passager -->
                                            <div class="conversation-section">
                                                <h4 class="conversation-title text-gradient">Conversation avec <?php echo htmlspecialchars($reservation['prenom']); ?></h4>
                                                <div class="chat-container">
                                                    <?php if (!empty($messages[$reservation['reserv_id']])): ?>
                                                        <?php foreach ($messages[$reservation['reserv_id']] as $message): ?>
                                                            <div class="chat-message <?php echo $message['expediteur_id'] == $user_id ? 'sent' : 'received'; ?>">
                                                                <div class="message-header d-flex justify-content-between align-items-center">
                                                                    <span class="sender-name">
                                                                        <?php echo $message['expediteur_id'] == $user_id ? 'Vous' : htmlspecialchars($message['expediteur_prenom']); ?>
                                                                    </span>
                                                                    <small class="text-muted"><?php echo date('d/m/Y à H:i', strtotime($message['date_envoi'])); ?></small>
                                                                </div>
                                                                <p class="message-content"><?php echo htmlspecialchars($message['contenu']); ?></p>
                                                                <?php if ($message['expediteur_id'] != $user_id && $message['lu'] == 0): ?>
                                                                    <!-- Lien pour marquer le message comme lu -->
                                                                    <a href="voir_reservations.php?id=<?php echo $trajet_id; ?>&mark_as_read=<?php echo $message['message_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill mt-1">Marquer comme lu</a>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <div class="alert alert-info rounded-3" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                                                            <p><i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i> Aucun message échangé avec ce passager.</p>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <!-- Formulaire pour envoyer un message au passager -->
                                            <form method="post" class="chat-form mt-3">
                                                <div class="input-group">
                                                    <input type="hidden" name="passager_id" value="<?php echo $reservation['passager_id']; ?>">
                                                    <textarea name="message" class="form-control" rows="2" placeholder="Écrivez votre message..." required></textarea>
                                                    <button type="submit" name="envoyer_message" class="btn btn-primary rounded-pill">
                                                        <i class="fas fa-paper-plane" style="color: #87ceeb;"></i>
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Inclure Animate.css pour les animations -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<script>
// Script JS pour améliorer l'expérience utilisateur
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide des alertes après 5 secondes
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Faire défiler automatiquement vers le bas de la conversation
    document.querySelectorAll('.chat-container').forEach(container => {
        container.scrollTop = container.scrollHeight;
    });
});
</script>

<!-- Les styles CSS sont en bas du fichier pour personnaliser l'affichage -->

<?php include_once '../includes/footer.php'; // Inclut le footer du site ?>
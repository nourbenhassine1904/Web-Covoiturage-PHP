<?php
session_start(); // Démarre la session pour accéder aux variables de session
require_once '../includes/config.php'; // Inclut la configuration (connexion à la base, etc.)

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php'); // Redirige vers la connexion si non connecté
    exit();
}

$user_id = $_SESSION['user_id']; // Récupère l'ID de l'utilisateur connecté

// Marquer un message comme lu
if (isset($_GET['mark_as_read']) && is_numeric($_GET['mark_as_read'])) {
    $message_id = intval($_GET['mark_as_read']); // Récupère l'ID du message à marquer comme lu
    $query = $pdo->prepare("UPDATE messages SET lu = 1 WHERE message_id = ? AND destinataire_id = ?");
    $query->execute([$message_id, $user_id]);
    header("Location: mes_reservations.php"); // Recharge la page après l'action
    exit();
}

// Envoyer un message au conducteur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['envoyer_message'])) {
    $conducteur_id = intval($_POST['conducteur_id']); // ID du conducteur destinataire
    $message = trim($_POST['message']); // Contenu du message

    if (!empty($message)) {
        // Insère le message dans la base de données
        $query = $pdo->prepare("INSERT INTO messages (expediteur_id, destinataire_id, contenu, date_envoi, lu) 
                               VALUES (?, ?, ?, NOW(), 0)");
        $query->execute([$user_id, $conducteur_id, htmlspecialchars($message)]);

        $_SESSION['success'] = "Message envoyé avec succès au conducteur.";
    } else {
        $_SESSION['error'] = "Le message ne peut pas être vide.";
    }
    header("Location: mes_reservations.php"); // Recharge la page après l'envoi
    exit();
}

// Récupérer les réservations de l'utilisateur
$query = $pdo->prepare("
    SELECT r.reserv_id AS id_reservation, r.places_reservee, r.statut, r.date_reservation,
           t.id_trajet, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, 
           t.prix, t.conducteur_id, u.prenom, u.nom, IFNULL(u.note_moyenne, 0) AS note_moyenne
    FROM reservations r
    JOIN trajets t ON r.trajet_id = t.id_trajet
    JOIN utilisateurs u ON t.conducteur_id = u.id
    WHERE r.passager_id = ?
    ORDER BY t.date_depart DESC, t.heure_depart DESC
");
$query->execute([$user_id]);
$reservations = $query->fetchAll(PDO::FETCH_ASSOC); // Tableau de toutes les réservations

// Récupérer les messages échangés entre le passager et le conducteur pour chaque réservation
$messages = [];
foreach ($reservations as $reservation) {
    $conducteur_id = $reservation['conducteur_id'];
    $query = $pdo->prepare("
        SELECT m.message_id, m.expediteur_id, m.destinataire_id, m.contenu, m.date_envoi, m.lu,
               u.prenom AS expediteur_prenom
        FROM messages m
        JOIN utilisateurs u ON m.expediteur_id = u.id
        WHERE (m.expediteur_id = ? AND m.destinataire_id = ?)
           OR (m.expediteur_id = ? AND m.destinataire_id = ?)
        ORDER BY m.date_envoi ASC
    ");
    $query->execute([$user_id, $conducteur_id, $conducteur_id, $user_id]);
    $reservation_messages = $query->fetchAll(PDO::FETCH_ASSOC);
    $messages[$reservation['id_reservation']] = $reservation_messages; // Stocke les messages par réservation
}

// Traitement de l'annulation d'une réservation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['annuler_reservation'])) {
    $reservation_id = intval($_POST['reservation_id']); // ID de la réservation à annuler

    // Vérifier que la réservation appartient bien à l'utilisateur
    $query = $pdo->prepare("
        SELECT r.*, t.conducteur_id, t.date_depart, t.heure_depart, t.ville_depart, t.ville_arrivee
        FROM reservations r 
        JOIN trajets t ON r.trajet_id = t.id_trajet 
        WHERE r.reserv_id = ? AND r.passager_id = ?
    ");
    $query->execute([$reservation_id, $user_id]);
    $reservation = $query->fetch(PDO::FETCH_ASSOC);

    if ($reservation) {
        // Vérifier qu'on peut encore annuler (au moins 24h avant le départ)
        $date_depart = new DateTime($reservation['date_depart'] . ' ' . $reservation['heure_depart']);
        $maintenant = new DateTime();
        $interval = $maintenant->diff($date_depart);
        $heures_restantes = $interval->days * 24 + $interval->h;

        if ($heures_restantes >= 24) {
            // Met à jour les places disponibles sur le trajet
            $query = $pdo->prepare("UPDATE trajets SET places_dispo = places_dispo + ? WHERE id_trajet = ?");
            $query->execute([$reservation['places_reservee'], $reservation['trajet_id']]);

            // Notifie le conducteur de l'annulation
            $message = "Une réservation pour votre trajet de " . htmlspecialchars($reservation['ville_depart']) . " à " . 
                       htmlspecialchars($reservation['ville_arrivee']) . " a été annulée par " . 
                       htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']) . ".";
            $query = $pdo->prepare("INSERT INTO notifications (utilisateur_id, message, date_notification, statut) 
                                   VALUES (?, ?, NOW(), 'non_lue')");
            $query->execute([$reservation['conducteur_id'], $message]);

            // Supprime la réservation de la base
            $query = $pdo->prepare("DELETE FROM reservations WHERE reserv_id = ? AND passager_id = ?");
            $query->execute([$reservation_id, $user_id]);

            $_SESSION['success'] = "Votre réservation a été annulée et supprimée avec succès. Vous pouvez maintenant réserver à nouveau ce trajet.";
            header('Location: mes_reservations.php');
            exit();
        } else {
            $_SESSION['error'] = "Impossible d'annuler : l'annulation doit se faire au moins 24h avant le départ.";
        }
    } else {
        $_SESSION['error'] = "Erreur lors de l'annulation de la réservation.";
    }
    header('Location: mes_reservations.php');
    exit();
}

// Titre de la page
$page_title = "Mes réservations";
include_once '../includes/header.php'; // Inclut le header du site
?>

<div class="container mes-reservations-page py-5">
    <h1 class="page-title text-center mb-5 text-gradient animate__animated animate__fadeIn">
        <i class="fas fa-ticket-alt me-2" style="color: #87ceeb;"></i> Mes réservations
    </h1>
    
    <?php if (isset($_SESSION['success'])): ?>
        <!-- Affiche un message de succès si besoin -->
        <div class="alert alert-success alert-dismissible fade show animate__animated animate__bounceIn" role="alert" style="background-color: #e6f4ea; border: 1px solid #87ceeb;">
            <?php echo htmlspecialchars($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            <?php unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
        <!-- Affiche un message d'erreur si besoin -->
        <div class="alert alert-danger alert-dismissible fade show animate__animated animate__bounceIn" role="alert" style="background-color: #fdeded; border: 1px solid #ff69b4;">
            <?php echo htmlspecialchars($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            <?php unset($_SESSION['error']); ?>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-lg border-0 rounded-4 animate__animated animate__fadeInUp" style="background-color: #fff0f0; border: 2px solid #87ceeb;">
                <div class="card-header d-flex justify-content-between align-items-center text-white" style="background: linear-gradient(90deg, #ff69b4, #ff99cc);">
                    <h3 class="mb-0">Historique de vos réservations</h3>
                    <a href="recherche_trajet.php" class="btn btn-light rounded-pill"><i class="fas fa-search" style="color: #87ceeb;"></i> Rechercher un trajet</a>
                </div>
                <div class="card-body">
                    <?php if (empty($reservations)): ?>
                        <!-- Message si aucune réservation -->
                        <div class="alert alert-info rounded-3 animate__animated animate__fadeIn" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                            <p><i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i> Vous n'avez pas encore réservé de trajet.</p>
                            <a href="recherche_trajet.php" class="btn btn-outline-primary mt-2 rounded-pill">Rechercher un trajet</a>
                        </div>
                    <?php else: ?>
                        <!-- Onglets pour séparer les trajets à venir et passés -->
                        <ul class="nav nav-tabs" id="reservationsTabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" id="upcoming-tab" data-toggle="tab" href="#upcoming" role="tab">À venir</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="past-tab" data-toggle="tab" href="#past" role="tab">Passés</a>
                            </li>
                        </ul>
                        <div class="tab-content mt-3" id="reservationsTabsContent">
                            <!-- Trajets à venir -->
                            <div class="tab-pane fade show active" id="upcoming" role="tabpanel">
                                <?php
                                $found_upcoming = false;
                                $today = date('Y-m-d H:i:s');
                                foreach ($reservations as $reservation): 
                                    $depart_datetime = $reservation['date_depart'] . ' ' . $reservation['heure_depart'];
                                    if ($depart_datetime >= $today):
                                        $found_upcoming = true;
                                ?>
                                <!-- Affichage d'une réservation à venir -->
                                <div class="reservation-item card mb-3 shadow-sm border-0 rounded-3 animate__animated animate__zoomIn">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <!-- En-tête de la réservation -->
                                                <div class="reservation-header d-flex align-items-center justify-content-between mb-3" style="background-color: #fff0f0; border: 1px solid #87ceeb;">
                                                    <div class="trajet-date">
                                                        <i class="far fa-calendar-alt me-2" style="color: #87ceeb;"></i>
                                                        <span><?php echo date('d/m/Y', strtotime($reservation['date_depart'])); ?></span>
                                                    </div>
                                                    <div class="trajet-heure">
                                                        <i class="far fa-clock me-2" style="color: #87ceeb;"></i>
                                                        <span><?php echo date('H:i', strtotime($reservation['heure_depart'])); ?></span>
                                                    </div>
                                                    <div class="reservation-status <?php echo $reservation['statut']; ?>">
                                                        <?php 
                                                        // Affiche le statut de la réservation
                                                        switch ($reservation['statut']) {
                                                            case 'en attente':
                                                                echo '<span class="badge" style="background-color: #fff3cd; color: #333333;" class="animate__animated animate__pulse">En attente</span>';
                                                                break;
                                                            case 'terminée':
                                                            case 'confirmee':
                                                                echo '<span class="badge" style="background-color: #e6f4ea; color: #333333;" class="animate__animated animate__bounce">Confirmée</span>';
                                                                break;
                                                            case 'rejetee':
                                                                echo '<span class="badge" style="background-color: #fdeded; color: #333333;">Rejetée</span>';
                                                                break;
                                                            default:
                                                                echo '<span class="badge" style="background-color: #ced4da; color: #333333;">Inconnue</span>';
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                                <!-- Itinéraire du trajet -->
                                                <div class="trajet-itineraire d-flex align-items-center mb-3">
                                                    <div class="depart">
                                                        <i class="fas fa-map-marker-alt me-2" style="color: #87ceeb;"></i>
                                                        <div class="lieu">
                                                            <span class="etiquette">Départ</span>
                                                            <span class="valeur"><?php echo htmlspecialchars($reservation['ville_depart']); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="itineraire-line mx-3">
                                                        <i class="fas fa-arrow-right" style="color: #ff69b4;"></i>
                                                    </div>
                                                    <div class="arrivee">
                                                        <i class="fas fa-flag-checkered me-2" style="color: #87ceeb;"></i>
                                                        <div class="lieu">
                                                            <span class="etiquette">Arrivée</span>
                                                            <span class="valeur"><?php echo htmlspecialchars($reservation['ville_arrivee']); ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- Détails de la réservation -->
                                                <div class="reservation-details d-flex flex-wrap gap-3">
                                                    <div>
                                                        <span>Conducteur :</span>
                                                        <strong style="color: #ff69b4;"><?php echo htmlspecialchars($reservation['prenom'] . ' ' . substr($reservation['nom'], 0, 1) . '.'); ?></strong>
                                                        <div class="conducteur-note text-warning">
                                                            <?php
                                                            // Affiche la note moyenne du conducteur sous forme d'étoiles
                                                            $note = $reservation['note_moyenne'] ?: 0;
                                                            $full_stars = floor($note);
                                                            $half_star = ($note - $full_stars) >= 0.5;
                                                            $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);
                                                            for ($i = 0; $i < $full_stars; $i++) {
                                                                echo '<i class="fas fa-star"></i>';
                                                            }
                                                            if ($half_star) {
                                                                echo '<i class="fas fa-star-half-alt"></i>';
                                                            }
                                                            for ($i = 0; $i < $empty_stars; $i++) {
                                                                echo '<i class="far fa-star"></i>';
                                                            }
                                                            ?>
                                                        </div>
                                                    </div>
                                                    <div>
                                                        <span>Places réservées :</span>
                                                        <strong><?php echo $reservation['places_reservee']; ?></strong>
                                                    </div>
                                                    <div>
                                                        <span>Prix total :</span>
                                                        <strong style="color: #ff69b4;"><?php echo htmlspecialchars(number_format($reservation['places_reservee'] * $reservation['prix'], 1)); ?> DT</strong>
                                                    </div>
                                                </div>
                                                <!-- Conversation avec le conducteur -->
                                                <div class="conversation-section mt-3">
                                                    <h4 class="conversation-title text-gradient">Conversation avec le conducteur</h4>
                                                    <div class="chat-container">
                                                        <?php if (!empty($messages[$reservation['id_reservation']])): ?>
                                                            <?php foreach ($messages[$reservation['id_reservation']] as $message): ?>
                                                                <div class="chat-message <?php echo $message['expediteur_id'] == $user_id ? 'sent' : 'received'; ?>">
                                                                    <div class="message-header d-flex justify-content-between align-items-center">
                                                                        <span class="sender-name">
                                                                            <?php echo $message['expediteur_id'] == $user_id ? 'Vous' : htmlspecialchars($message['expediteur_prenom']); ?>
                                                                        </span>
                                                                        <small class="text-muted"><?php echo date('d/m/Y à H:i', strtotime($message['date_envoi'])); ?></small>
                                                                    </div>
                                                                    <p class="message-content"><?php echo htmlspecialchars($message['contenu']); ?></p>
                                                                    <?php if ($message['expediteur_id'] != $user_id && $message['lu'] == 0): ?>
                                                                        <a href="mes_reservations.php?mark_as_read=<?php echo $message['message_id']; ?>" class="btn btn-sm btn-outline-primary rounded-pill mt-1">Marquer comme lu</a>
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <div class="alert alert-info rounded-3" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                                                                <p><i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i> Aucun message échangé avec ce conducteur.</p>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <!-- Formulaire pour répondre au conducteur -->
                                                    <form method="post" class="chat-form mt-3">
                                                        <div class="input-group">
                                                            <input type="hidden" name="conducteur_id" value="<?php echo $reservation['conducteur_id']; ?>">
                                                            <textarea name="message" class="form-control" rows="2" placeholder="Écrivez votre message..." required style="border: 1px solid #87ceeb;"></textarea>
                                                            <button type="submit" name="envoyer_message" class="btn btn-primary rounded-pill">
                                                                <i class="fas fa-paper-plane" style="color: #87ceeb;"></i>
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                            <div class="col-md-4 d-flex flex-column justify-content-between align-items-end">
                                                <div class="reservation-date-creation text-muted">
                                                    <small>Réservé le <?php echo date('d/m/Y à H:i', strtotime($reservation['date_reservation'])); ?></small>
                                                </div>
                                                <div class="reservation-actions mt-3 d-flex flex-column gap-2">
                                                    <a href="reservation.php?trajet_id=<?php echo $reservation['id_trajet']; ?>" class="btn btn-outline-primary btn-sm rounded-pill">
                                                        <i class="fas fa-eye me-2" style="color: #87ceeb;"></i> Détails
                                                    </a>
                                                    <?php if ($reservation['statut'] != 'rejetee'): ?>
                                                        <?php
                                                        // Vérifie si l'annulation est possible (24h avant le départ)
                                                        $date_depart = new DateTime($reservation['date_depart'] . ' ' . $reservation['heure_depart']);
                                                        $maintenant = new DateTime();
                                                        $interval = $maintenant->diff($date_depart);
                                                        $heures_restantes = $interval->days * 24 + $interval->h;
                                                        
                                                        if ($heures_restantes >= 24):
                                                        ?>
                                                        <!-- Bouton pour annuler la réservation -->
                                                        <form method="post" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler cette réservation ? Elle sera supprimée et vous pourrez réserver à nouveau.')">
                                                            <input type="hidden" name="reservation_id" value="<?php echo $reservation['id_reservation']; ?>">
                                                            <button type="submit" name="annuler_reservation" class="btn btn-outline-danger btn-sm rounded-pill">
                                                                <i class="fas fa-times me-2" style="color: #ff69b4;"></i> Annuler
                                                            </button>
                                                        </form>
                                                        <?php else: ?>
                                                        <!-- Bouton désactivé si annulation impossible -->
                                                        <button class="btn btn-outline-secondary btn-sm rounded-pill" disabled title="L'annulation doit se faire au moins 24h avant le départ">
                                                            <i class="fas fa-times me-2" style="color: #87ceeb;"></i> Annulation impossible
                                                        </button>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php 
                                    endif;
                                endforeach;
                                
                                if (!$found_upcoming):
                                ?>
                                <!-- Message si aucun trajet à venir -->
                                <div class="alert alert-info rounded-3 animate__animated animate__fadeIn" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                                    <p><i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i> Vous n'avez pas de trajets à venir.</p>
                                    <a href="recherche_trajet.php" class="btn btn-outline-primary mt-2 rounded-pill">Rechercher un trajet</a>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Trajets passés -->
                            <div class="tab-pane fade" id="past" role="tabpanel">
                                <?php
                                $found_past = false;
                                $today = date('Y-m-d H:i:s');
                                foreach ($reservations as $reservation): 
                                    $depart_datetime = $reservation['date_depart'] . ' ' . $reservation['heure_depart'];
                                    if ($depart_datetime < $today):
                                        $found_past = true;
                                ?>
                                <!-- Affichage d'une réservation passée -->
                                <div class="reservation-item card mb-3 shadow-sm border-0 rounded-3 animate__animated animate__zoomIn">
                                    <div class="card-body">
                                        <div class="row align-items-center">
                                            <div class="col-md-8">
                                                <!-- En-tête de la réservation -->
                                                <div class="reservation-header d-flex align-items-center justify-content-between mb-3" style="background-color: #fff0f0; border: 1px solid #87ceeb;">
                                                    <div class="trajet-date">
                                                        <i class="far fa-calendar-alt me-2" style="color: #87ceeb;"></i>
                                                        <span><?php echo date('d/m/Y', strtotime($reservation['date_depart'])); ?></span>
                                                    </div>
                                                    <div class="trajet-heure">
                                                        <i class="far fa-clock me-2" style="color: #87ceeb;"></i>
                                                        <span><?php echo date('H:i', strtotime($reservation['heure_depart'])); ?></span>
                                                    </div>
                                                    <div class="reservation-status <?php echo $reservation['statut']; ?>">
                                                        <?php 
                                                        // Affiche le statut de la réservation
                                                        switch ($reservation['statut']) {
                                                            case 'en attente':
                                                                echo '<span class="badge" style="background-color: #fff3cd; color: #333333;" class="animate__animated animate__pulse">En attente</span>';
                                                                break;
                                                            case 'terminée':
                                                            case 'confirmee':
                                                                echo '<span class="badge" style="background-color: #e6f4ea; color: #333333;" class="animate__animated animate__bounce">Confirmée</span>';
                                                                break;
                                                            case 'rejetee':
                                                                echo '<span class="badge" style="background-color: #fdeded; color: #333333;">Rejetée</span>';
                                                                break;
                                                            default:
                                                                echo '<span class="badge" style="background-color: #ced4da; color: #333333;">Inconnue</span>';
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                                <!-- Itinéraire du trajet -->
                                                <div class="trajet-itineraire d-flex align-items-center mb-3">
                                                    <div class="depart">
                                                        <i class="fas fa-map-marker-alt me-2" style="color: #87ceeb;"></i>
                                                        <div class="lieu">
                                                            <span class="etiquette">Départ</span>
                                                            <span class="valeur"><?php echo htmlspecialchars($reservation['ville_depart']); ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="itineraire-line mx-3">
                                                        <i class="fas fa-arrow-right" style="color: #ff69b4;"></i>
                                                    </div>
                                                    <div class="arrivee">
                                                        <i class="fas fa-flag-checkered me-2" style="color: #87ceeb;"></i>
                                                        <div class="lieu">
                                                            <span class="etiquette">Arrivée</span>
                                                            <span class="valeur"><?php echo htmlspecialchars($reservation['ville_arrivee']); ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <!-- Détails de la réservation -->
                                                <div class="reservation-details d-flex flex-wrap gap-3">
                                                    <div>
                                                        <span>Conducteur :</span>
                                                        <strong style="color: #ff69b4;"><?php echo htmlspecialchars($reservation['prenom'] . ' ' . substr($reservation['nom'], 0, 1) . '.'); ?></strong>
                                                    </div>
                                                    <div>
                                                        <span>Places réservées :</span>
                                                        <strong><?php echo $reservation['places_reservee']; ?></strong>
                                                    </div>
                                                    <div>
                                                        <span>Prix total :</span>
                                                        <strong style="color: #ff69b4;"><?php echo htmlspecialchars(number_format($reservation['places_reservee'] * $reservation['prix'], 1)); ?> DT</strong>
                                                    </div>
                                                </div>
                                                <!-- Conversation avec le conducteur -->
                                                <div class="conversation-section mt-3">
                                                    <h4 class="conversation-title text-gradient">Conversation avec le conducteur</h4>
                                                    <div class="chat-container">
                                                        <?php if (!empty($messages[$reservation['id_reservation']])): ?>
                                                            <?php foreach ($messages[$reservation['id_reservation']] as $message): ?>
                                                                <div class="chat-message <?php echo $message['expediteur_id'] == $user_id ? 'sent' : 'received'; ?>">
                                                                    <div class="message-header d-flex justify-content-between align-items-center">
                                                                        <span class="sender-name">
                                                                            <?php echo $message['expediteur_id'] == $user_id ? 'Vous' : htmlspecialchars($message['expediteur_prenom']); ?>
                                                                        </span>
                                                                        <small class="text-muted"><?php echo date('d/m/Y à H:i', strtotime($message['date_envoi'])); ?></small>
                                                                    </div>
                                                                    <p class="message-content"><?php echo htmlspecialchars($message['contenu']); ?></p>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <div class="alert alert-info rounded-3" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                                                                <p><i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i> Aucun message échangé avec ce conducteur.</p>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-4 d-flex flex-column justify-content-between align-items-end">
                                                <div class="reservation-date-creation text-muted">
                                                    <small>Réservé le <?php echo date('d/m/Y à H:i', strtotime($reservation['date_reservation'])); ?></small>
                                                </div>
                                                <div class="reservation-actions mt-3 d-flex flex-column gap-2">
                                                    <a href="reservation.php?trajet_id=<?php echo $reservation['id_trajet']; ?>" class="btn btn-outline-primary btn-sm rounded-pill">
                                                        <i class="fas fa-eye me-2" style="color: #87ceeb;"></i> Détails
                                                    </a>
                                                    <?php if ($reservation['statut'] == 'terminée' || $reservation['statut'] == 'confirmee'): ?>
                                                        <!-- Lien pour évaluer le conducteur après un trajet terminé -->
                                                        <a href="avis.php?trajet_id=<?php echo $reservation['id_trajet']; ?>&type=conducteur" class="btn btn-outline-success btn-sm rounded-pill">
                                                            <i class="fas fa-star me-2" style="color: #87ceeb;"></i> Évaluer le conducteur
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php 
                                    endif;
                                endforeach;
                                
                                if (!$found_past):
                                ?>
                                <!-- Message si aucun trajet passé -->
                                <div class="alert alert-info rounded-3 animate__animated animate__fadeIn" style="background-color: #fff0f0; border: 1px solid #87ceeb; color: #333333;">
                                    <p><i class="fas fa-info-circle me-2" style="color: #87ceeb;"></i> Vous n'avez pas encore effectué de trajets.</p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Inclure Animate.css pour les animations -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gestion des onglets (affiche le bon onglet selon l'URL)
    const urlParams = new URLSearchParams(window.location.search);
    const tab = urlParams.get('tab');
    
    if (tab) {
        const tabToShow = document.getElementById(tab + '-tab');
        if (tabToShow) {
            $(tabToShow).tab('show');
        }
    }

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

<?php include_once '../includes/footer.php'; // Inclut le footer du site ?>
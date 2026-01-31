<?php
/**
 * Fonctions PHP communes pour le projet de covoiturage
 * 
 * Ce fichier contient les fonctions réutilisables à travers le site
 */

// Vérifie si la configuration de la base de données est chargée
if (!defined('DB_HOST')) {
    require_once __DIR__ . '/../includes/config.php';
}

/**
 * =========================
 * FONCTIONS UTILISATEURS
 * =========================
 */

/**
 * Récupère un utilisateur par son ID
 */
function getUserById($user_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
    $stmt->execute(['id' => $user_id]);
    return $stmt->fetch();
}

/**
 * Récupère un utilisateur par son email
 */
function getUserByEmail($email) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    return $stmt->fetch();
}

/**
 * Crée un nouvel utilisateur dans la base de données
 */
function createUser($userData) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('
            INSERT INTO users (nom, prenom, email, password, telephone, date_naissance, adresse, code_postal, ville, role, photo_profil, date_inscription)
            VALUES (:nom, :prenom, :email, :password, :telephone, :date_naissance, :adresse, :code_postal, :ville, :role, :photo_profil, NOW())
        ');
        // Hachage du mot de passe pour la sécurité
        $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
        // Valeur par défaut pour le rôle si non spécifié
        if (!isset($userData['role']) || empty($userData['role'])) {
            $userData['role'] = 'user';
        }
        $stmt->execute($userData);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        // Enregistre l'erreur dans les logs
        error_log('Erreur lors de la création d\'un utilisateur: ' . $e->getMessage());
        return false;
    }
}

/**
 * Met à jour les informations d'un utilisateur
 */
function updateUser($user_id, $userData) {
    global $pdo;
    // Prépare dynamiquement la requête SQL selon les champs à modifier
    $fields = [];
    $values = ['id' => $user_id];
    foreach ($userData as $field => $value) {
        // Si le champ est password, on le hache
        if ($field === 'password' && !empty($value)) {
            $value = password_hash($value, PASSWORD_DEFAULT);
        }
        $fields[] = "$field = :$field";
        $values[$field] = $value;
    }
    // Si rien à mettre à jour, on retourne true
    if (empty($fields)) {
        return true;
    }
    $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
    try {
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($values);
    } catch (PDOException $e) {
        error_log('Erreur lors de la mise à jour d\'un utilisateur: ' . $e->getMessage());
        return false;
    }
}

/**
 * Supprime un utilisateur de la base de données
 */
function deleteUser($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        return $stmt->execute(['id' => $user_id]);
    } catch (PDOException $e) {
        error_log('Erreur lors de la suppression d\'un utilisateur: ' . $e->getMessage());
        return false;
    }
}

/**
 * =========================
 * FONCTIONS TRAJETS
 * =========================
 */

/**
 * Récupère un trajet par son ID
 */
function getTrajetById($trajet_id) {
    global $pdo;
    $stmt = $pdo->prepare('
        SELECT t.*, u.nom, u.prenom, u.photo_profil 
        FROM trajets t
        JOIN users u ON t.conducteur_id = u.id
        WHERE t.id = :id
    ');
    $stmt->execute(['id' => $trajet_id]);
    return $stmt->fetch();
}

/**
 * Récupère tous les trajets disponibles avec filtres et pagination
 */
function getTrajets($filters = [], $limit = 10, $offset = 0) {
    global $pdo;
    $conditions = [];
    $params = [];
    // Application des filtres (ville, date, etc.)
    if (!empty($filters['ville_depart'])) {
        $conditions[] = 'ville_depart LIKE :ville_depart';
        $params['ville_depart'] = '%' . $filters['ville_depart'] . '%';
    }
    if (!empty($filters['ville_arrivee'])) {
        $conditions[] = 'ville_arrivee LIKE :ville_arrivee';
        $params['ville_arrivee'] = '%' . $filters['ville_arrivee'] . '%';
    }
    if (!empty($filters['date'])) {
        $conditions[] = 'date_depart >= :date';
        $params['date'] = $filters['date'];
    }
    // On ne montre que les trajets à venir et avec des places disponibles
    $conditions[] = 'date_depart >= CURDATE()';
    $conditions[] = 'places_disponibles > 0';
    $whereClause = '';
    if (!empty($conditions)) {
        $whereClause = 'WHERE ' . implode(' AND ', $conditions);
    }
    $sql = "
        SELECT t.*, u.nom, u.prenom, u.photo_profil 
        FROM trajets t
        JOIN users u ON t.conducteur_id = u.id
        $whereClause
        ORDER BY t.date_depart ASC, t.heure_depart ASC
        LIMIT :limit OFFSET :offset
    ";
    $stmt = $pdo->prepare($sql);
    // Binding des paramètres
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Crée un nouveau trajet
 */
function createTrajet($trajetData) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('
            INSERT INTO trajets (
                conducteur_id, ville_depart, adresse_depart, ville_arrivee, adresse_arrivee, 
                date_depart, heure_depart, places_disponibles, prix, description, 
                autoroute, flexibilite, date_creation
            ) VALUES (
                :conducteur_id, :ville_depart, :adresse_depart, :ville_arrivee, :adresse_arrivee, 
                :date_depart, :heure_depart, :places_disponibles, :prix, :description, 
                :autoroute, :flexibilite, NOW()
            )
        ');
        $stmt->execute($trajetData);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('Erreur lors de la création d\'un trajet: ' . $e->getMessage());
        return false;
    }
}

/**
 * Met à jour un trajet existant
 */
function updateTrajet($trajet_id, $trajetData) {
    global $pdo;
    $fields = [];
    $values = ['id' => $trajet_id];
    foreach ($trajetData as $field => $value) {
        $fields[] = "$field = :$field";
        $values[$field] = $value;
    }
    if (empty($fields)) {
        return true;
    }
    $sql = 'UPDATE trajets SET ' . implode(', ', $fields) . ' WHERE id = :id';
    try {
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($values);
    } catch (PDOException $e) {
        error_log('Erreur lors de la mise à jour d\'un trajet: ' . $e->getMessage());
        return false;
    }
}

/**
 * Supprime un trajet (ou l'annule s'il y a des réservations)
 */
function deleteTrajet($trajet_id) {
    global $pdo;
    try {
        // Vérifie s'il y a des réservations pour ce trajet
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE trajet_id = :id');
        $stmt->execute(['id' => $trajet_id]);
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            // Si des réservations existent, on annule le trajet
            $stmt = $pdo->prepare('UPDATE trajets SET statut = "annulé" WHERE id = :id');
            return $stmt->execute(['id' => $trajet_id]);
        } else {
            // Sinon, on supprime complètement le trajet
            $stmt = $pdo->prepare('DELETE FROM trajets WHERE id = :id');
            return $stmt->execute(['id' => $trajet_id]);
        }
    } catch (PDOException $e) {
        error_log('Erreur lors de la suppression d\'un trajet: ' . $e->getMessage());
        return false;
    }
}

/**
 * =========================
 * FONCTIONS RESERVATIONS
 * =========================
 */

/**
 * Récupère une réservation par son ID
 */
function getReservationById($reservation_id) {
    global $pdo;
    $stmt = $pdo->prepare('
        SELECT r.*, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart, t.prix,
               u.nom as passager_nom, u.prenom as passager_prenom,
               c.nom as conducteur_nom, c.prenom as conducteur_prenom
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.id
        JOIN users u ON r.passager_id = u.id
        JOIN users c ON t.conducteur_id = c.id
        WHERE r.id = :id
    ');
    $stmt->execute(['id' => $reservation_id]);
    return $stmt->fetch();
}

/**
 * Crée une nouvelle réservation et met à jour les places disponibles
 */
function createReservation($reservationData) {
    global $pdo;
    try {
        // Début de la transaction pour garantir la cohérence
        $pdo->beginTransaction();
        // Vérifie les places disponibles
        $stmt = $pdo->prepare('SELECT places_disponibles FROM trajets WHERE id = :trajet_id FOR UPDATE');
        $stmt->execute(['trajet_id' => $reservationData['trajet_id']]);
        $trajet = $stmt->fetch();
        if (!$trajet || $trajet['places_disponibles'] < $reservationData['nb_places']) {
            $pdo->rollBack();
            return false;
        }
        // Insère la réservation
        $stmt = $pdo->prepare('
            INSERT INTO reservations (
                passager_id, trajet_id, nb_places, prix_total, statut, date_reservation
            ) VALUES (
                :passager_id, :trajet_id, :nb_places, :prix_total, :statut, NOW()
            )
        ');
        // Statut par défaut si non précisé
        if (!isset($reservationData['statut']) || empty($reservationData['statut'])) {
            $reservationData['statut'] = 'confirmé';
        }
        $stmt->execute($reservationData);
        $reservation_id = $pdo->lastInsertId();
        // Met à jour le nombre de places disponibles
        $stmt = $pdo->prepare('
            UPDATE trajets 
            SET places_disponibles = places_disponibles - :nb_places 
            WHERE id = :trajet_id
        ');
        $stmt->execute([
            'nb_places' => $reservationData['nb_places'],
            'trajet_id' => $reservationData['trajet_id']
        ]);
        $pdo->commit();
        return $reservation_id;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Erreur lors de la création d\'une réservation: ' . $e->getMessage());
        return false;
    }
}

/**
 * Annule une réservation et remet les places à disposition
 */
function cancelReservation($reservation_id) {
    global $pdo;
    try {
        $pdo->beginTransaction();
        // Récupère la réservation
        $stmt = $pdo->prepare('
            SELECT r.*, t.id as trajet_id
            FROM reservations r
            JOIN trajets t ON r.trajet_id = t.id
            WHERE r.id = :id
        ');
        $stmt->execute(['id' => $reservation_id]);
        $reservation = $stmt->fetch();
        if (!$reservation) {
            $pdo->rollBack();
            return false;
        }
        // Met à jour le statut de la réservation
        $stmt = $pdo->prepare('UPDATE reservations SET statut = "annulé" WHERE id = :id');
        $stmt->execute(['id' => $reservation_id]);
        // Remet les places à disposition
        $stmt = $pdo->prepare('
            UPDATE trajets 
            SET places_disponibles = places_disponibles + :nb_places 
            WHERE id = :trajet_id
        ');
        $stmt->execute([
            'nb_places' => $reservation['nb_places'],
            'trajet_id' => $reservation['trajet_id']
        ]);
        $pdo->commit();
        return true;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('Erreur lors de l\'annulation d\'une réservation: ' . $e->getMessage());
        return false;
    }
}

/**
 * Récupère toutes les réservations d'un utilisateur (en tant que passager ou conducteur)
 */
function getUserReservations($user_id, $role = 'passager') {
    global $pdo;
    $sql = '';
    $params = ['user_id' => $user_id];
    if ($role === 'passager') {
        $sql = '
            SELECT r.*, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart,
                   u.nom as conducteur_nom, u.prenom as conducteur_prenom, u.photo_profil
            FROM reservations r
            JOIN trajets t ON r.trajet_id = t.id
            JOIN users u ON t.conducteur_id = u.id
            WHERE r.passager_id = :user_id
            ORDER BY t.date_depart DESC
        ';
    } else {
        $sql = '
            SELECT r.*, t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart,
                   u.nom as passager_nom, u.prenom as passager_prenom, u.photo_profil
            FROM reservations r
            JOIN trajets t ON r.trajet_id = t.id
            JOIN users u ON r.passager_id = u.id
            WHERE t.conducteur_id = :user_id
            ORDER BY t.date_depart DESC
        ';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * =========================
 * FONCTIONS UTILES
 * =========================
 */

/**
 * Nettoie une entrée utilisateur (sécurité)
 */
function cleanInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Génère une chaîne aléatoire (pour noms de fichiers, tokens, etc.)
 */
function generateRandomString($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    return $randomString;
}

/**
 * Formate une date SQL en format lisible (ex : 2024-06-01 => 01/06/2024)
 */
function formatDate($date, $format = 'd/m/Y') {
    $dateObj = new DateTime($date);
    return $dateObj->format($format);
}

/**
 * Gère l'upload d'une image (vérifie le type, la taille, et déplace le fichier)
 */
function uploadImage($file, $destination = UPLOAD_DIR, $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'], $maxSize = MAX_FILE_SIZE) {
    // Vérifie si le fichier existe
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return false;
    }
    // Vérifie le type MIME
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $fileType = $finfo->file($file['tmp_name']);
    if (!in_array($fileType, $allowedTypes)) {
        return false;
    }
    // Vérifie la taille
    if ($file['size'] > $maxSize) {
        return false;
    }
    // Crée le dossier de destination si besoin
    if (!file_exists($destination)) {
        mkdir($destination, 0777, true);
    }
    // Génère un nom unique
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFilename = generateRandomString(10) . '_' . time() . '.' . $extension;
    $targetPath = $destination . '/' . $newFilename;
    // Déplace le fichier
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return $newFilename;
    }
    return false;
}

/**
 * Récupère les statistiques globales du site (nombre d'utilisateurs, trajets, etc.)
 */
function getSiteStats() {
    global $pdo;
    $stats = [];
    $stmt = $pdo->query('SELECT COUNT(*) FROM users');
    $stats['total_users'] = $stmt->fetchColumn();
    $stmt = $pdo->query('SELECT COUNT(*) FROM trajets');
    $stats['total_trajets'] = $stmt->fetchColumn();
    $stmt = $pdo->query('SELECT COUNT(*) FROM trajets WHERE date_depart >= CURDATE()');
    $stats['trajets_a_venir'] = $stmt->fetchColumn();
    $stmt = $pdo->query('SELECT COUNT(*) FROM reservations');
    $stats['total_reservations'] = $stmt->fetchColumn();
    $stmt = $pdo->query('SELECT COUNT(*) FROM reservations WHERE statut = "confirmé"');
    $stats['reservations_confirmees'] = $stmt->fetchColumn();
    // Calcul fictif d'économie de CO2
    $stmt = $pdo->query('
        SELECT SUM(r.nb_places) 
        FROM reservations r 
        JOIN trajets t ON r.trajet_id = t.id
        WHERE r.statut = "confirmé"
    ');
    $places_partagees = $stmt->fetchColumn() ?: 0;
    $stats['co2_economise'] = $places_partagees * 2.3; // 2.3 kg de CO2 par personne
    return $stats;
}

/**
 * Vérifie si un trajet appartient à un utilisateur (sécurité)
 */
function isTrajetOwner($trajet_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM trajets WHERE id = :trajet_id AND conducteur_id = :user_id');
    $stmt->execute([
        'trajet_id' => $trajet_id,
        'user_id' => $user_id
    ]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Vérifie si une réservation appartient à un utilisateur (sécurité)
 */
function isReservationOwner($reservation_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM reservations WHERE id = :reservation_id AND passager_id = :user_id');
    $stmt->execute([
        'reservation_id' => $reservation_id,
        'user_id' => $user_id
    ]);
    return $stmt->fetchColumn() > 0;
}

/**
 * Calcule la distance à vol d'oiseau entre deux villes (exemple fictif)
 */
function calculateDistance($ville1, $ville2) {
    // Coordonnées fictives pour quelques villes françaises
    $villes = [
        'paris' => ['lat' => 48.8566, 'lng' => 2.3522],
        'lyon' => ['lat' => 45.75, 'lng' => 4.85],
        'marseille' => ['lat' => 43.2965, 'lng' => 5.3698],
        'toulouse' => ['lat' => 43.6043, 'lng' => 1.4437],
        'nice' => ['lat' => 43.7031, 'lng' => -7.2661],
        'nantes' => ['lat' => 47.2184, 'lng' => -1.5536],
        'strasbourg' => ['lat' => 48.5734, 'lng' => 7.7521],
        'bordeaux' => ['lat' => 44.8378, 'lng' => -0.5792],
        'lille' => ['lat' => 50.6292, 'lng' => 3.0573],
        'rennes' => ['lat' => 48.1173, 'lng' => -1.6778]
    ];
    $ville1 = strtolower($ville1);
    $ville2 = strtolower($ville2);
    if (!isset($villes[$ville1]) || !isset($villes[$ville2])) {
        return null;
    }
    // Formule de Haversine pour la distance
    $earthRadius = 6371; // Rayon de la Terre en km
    $latFrom = deg2rad($villes[$ville1]['lat']);
    $lngFrom = deg2rad($villes[$ville1]['lng']);
    $latTo = deg2rad($villes[$ville2]['lat']);
    $lngTo = deg2rad($villes[$ville2]['lng']);
    $latDelta = $latTo - $latFrom;
    $lngDelta = $lngTo - $lngFrom;
    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lngDelta / 2), 2)));
    return $angle * $earthRadius;
}

/**
 * =========================
 * FONCTIONS AVIS
 * =========================
 */

/**
 * Récupère les avis reçus par un utilisateur
 */
function getUserAvis($user_id) {
    global $pdo;
    $stmt = $pdo->prepare('
        SELECT a.*, u.nom, u.prenom, u.photo_profil 
        FROM avis a
        JOIN users u ON a.evaluateur_id = u.id
        WHERE a.user_id = :user_id
        ORDER BY a.date_creation DESC
    ');
    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetchAll();
}

/**
 * Ajoute un avis pour un utilisateur
 */
function createAvis($avisData) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('
            INSERT INTO avis (
                user_id, evaluateur_id, note, commentaire, date_creation
            ) VALUES (
                :user_id, :evaluateur_id, :note, :commentaire, NOW()
            )
        ');
        $stmt->execute($avisData);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('Erreur lors de la création d\'un avis: ' . $e->getMessage());
        return false;
    }
}

/**
 * Calcule la note moyenne d'un utilisateur
 */
function getUserRating($user_id) {
    global $pdo;
    $stmt = $pdo->prepare('
        SELECT AVG(note) as moyenne, COUNT(*) as total
        FROM avis
        WHERE user_id = :user_id
    ');
    $stmt->execute(['user_id' => $user_id]);
    $result = $stmt->fetch();
    return [
        'moyenne' => $result['moyenne'] ? round($result['moyenne'], 1) : 0,
        'total' => $result['total']
    ];
}

/**
 * =========================
 * FONCTIONS ADMINISTRATION
 * =========================
 */

/**
 * Récupère tous les utilisateurs pour l'administration (avec filtres et pagination)
 */
function getAllUsers($filters = [], $limit = 20, $offset = 0) {
    global $pdo;
    $sql = "SELECT * FROM users";
    $conditions = [];
    $params = [];
    // Filtres possibles : recherche, rôle, statut
    if (!empty($filters)) {
        if (isset($filters['search']) && !empty($filters['search'])) {
            $conditions[] = "(nom LIKE :search OR prenom LIKE :search OR email LIKE :search)";
            $params['search'] = "%" . $filters['search'] . "%";
        }
        if (isset($filters['role']) && !empty($filters['role'])) {
            $conditions[] = "role = :role";
            $params['role'] = $filters['role'];
        }
        if (isset($filters['statut']) && $filters['statut'] !== '') {
            $conditions[] = "statut = :statut";
            $params['statut'] = $filters['statut'];
        }
    }
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    $sql .= " ORDER BY date_inscription DESC";
    // Pagination
    if ($limit > 0) {
        $sql .= " LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;
    }
    $stmt = $pdo->prepare($sql);
    // Bind des paramètres
    foreach ($params as $key => $value) {
        if ($key == 'limit' || $key == 'offset') {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Compte le nombre total d'utilisateurs (pour la pagination)
 */
function countUsers($filters = []) {
    global $pdo;
    $sql = "SELECT COUNT(*) FROM users";
    $conditions = [];
    $params = [];
    if (!empty($filters)) {
        if (isset($filters['search']) && !empty($filters['search'])) {
            $conditions[] = "(nom LIKE :search OR prenom LIKE :search OR email LIKE :search)";
            $params['search'] = "%" . $filters['search'] . "%";
        }
        if (isset($filters['role']) && !empty($filters['role'])) {
            $conditions[] = "role = :role";
            $params['role'] = $filters['role'];
        }
        if (isset($filters['statut']) && $filters['statut'] !== '') {
            $conditions[] = "statut = :statut";
            $params['statut'] = $filters['statut'];
        }
    }
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

/**
 * Récupère tous les trajets pour l'administration (avec filtres et pagination)
 */
function getAllTrajets($filters = [], $limit = 20, $offset = 0) {
    global $pdo;
    $sql = "SELECT t.*, u.nom, u.prenom FROM trajets t
            JOIN users u ON t.conducteur_id = u.id";
    $conditions = [];
    $params = [];
    if (!empty($filters)) {
        if (isset($filters['search']) && !empty($filters['search'])) {
            $conditions[] = "(t.ville_depart LIKE :search OR t.ville_arrivee LIKE :search)";
            $params['search'] = "%" . $filters['search'] . "%";
        }
        if (isset($filters['date_min']) && !empty($filters['date_min'])) {
            $conditions[] = "t.date_depart >= :date_min";
            $params['date_min'] = $filters['date_min'];
        }
        if (isset($filters['date_max']) && !empty($filters['date_max'])) {
            $conditions[] = "t.date_depart <= :date_max";
            $params['date_max'] = $filters['date_max'];
        }
        if (isset($filters['statut']) && !empty($filters['statut'])) {
            $conditions[] = "t.statut = :statut";
            $params['statut'] = $filters['statut'];
        }
        if (isset($filters['conducteur_id']) && !empty($filters['conducteur_id'])) {
            $conditions[] = "t.conducteur_id = :conducteur_id";
            $params['conducteur_id'] = $filters['conducteur_id'];
        }
    }
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    $sql .= " ORDER BY t.date_depart DESC";
    if ($limit > 0) {
        $sql .= " LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;
    }
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        if ($key == 'limit' || $key == 'offset') {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Compte le nombre total de trajets (pour la pagination)
 */
function countTrajets($filters = []) {
    global $pdo;
    $sql = "SELECT COUNT(*) FROM trajets t";
    $conditions = [];
    $params = [];
    if (!empty($filters)) {
        if (isset($filters['search']) && !empty($filters['search'])) {
            $conditions[] = "(t.ville_depart LIKE :search OR t.ville_arrivee LIKE :search)";
            $params['search'] = "%" . $filters['search'] . "%";
        }
        if (isset($filters['date_min']) && !empty($filters['date_min'])) {
            $conditions[] = "t.date_depart >= :date_min";
            $params['date_min'] = $filters['date_min'];
        }
        if (isset($filters['date_max']) && !empty($filters['date_max'])) {
            $conditions[] = "t.date_depart <= :date_max";
            $params['date_max'] = $filters['date_max'];
        }
        if (isset($filters['statut']) && !empty($filters['statut'])) {
            $conditions[] = "t.statut = :statut";
            $params['statut'] = $filters['statut'];
        }
        if (isset($filters['conducteur_id']) && !empty($filters['conducteur_id'])) {
            $conditions[] = "t.conducteur_id = :conducteur_id";
            $params['conducteur_id'] = $filters['conducteur_id'];
        }
    }
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

/**
 * Récupère toutes les réservations pour l'administration (avec filtres et pagination)
 */
function getAllReservations($filters = [], $limit = 20, $offset = 0) {
    global $pdo;
    $sql = "SELECT r.*, 
                 t.ville_depart, t.ville_arrivee, t.date_depart, t.heure_depart,
                 p.nom as passager_nom, p.prenom as passager_prenom,
                 c.nom as conducteur_nom, c.prenom as conducteur_prenom
          FROM reservations r
          JOIN trajets t ON r.trajet_id = t.id
          JOIN users p ON r.passager_id = p.id
          JOIN users c ON t.conducteur_id = c.id";
    $conditions = [];
    $params = [];
    if (!empty($filters)) {
        if (isset($filters['search']) && !empty($filters['search'])) {
            $conditions[] = "(t.ville_depart LIKE :search OR t.ville_arrivee LIKE :search OR 
                              p.nom LIKE :search OR p.prenom LIKE :search OR 
                              c.nom LIKE :search OR c.prenom LIKE :search)";
            $params['search'] = "%" . $filters['search'] . "%";
        }
        if (isset($filters['date_min']) && !empty($filters['date_min'])) {
            $conditions[] = "t.date_depart >= :date_min";
            $params['date_min'] = $filters['date_min'];
        }
        if (isset($filters['date_max']) && !empty($filters['date_max'])) {
            $conditions[] = "t.date_depart <= :date_max";
            $params['date_max'] = $filters['date_max'];
        }
        if (isset($filters['statut']) && !empty($filters['statut'])) {
            $conditions[] = "r.statut = :statut";
            $params['statut'] = $filters['statut'];
        }
        if (isset($filters['passager_id']) && !empty($filters['passager_id'])) {
            $conditions[] = "r.passager_id = :passager_id";
            $params['passager_id'] = $filters['passager_id'];
        }
        if (isset($filters['conducteur_id']) && !empty($filters['conducteur_id'])) {
            $conditions[] = "t.conducteur_id = :conducteur_id";
            $params['conducteur_id'] = $filters['conducteur_id'];
        }
    }
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    $sql .= " ORDER BY t.date_depart DESC, r.date_reservation DESC";
    if ($limit > 0) {
        $sql .= " LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;
    }
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        if ($key == 'limit' || $key == 'offset') {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
        }
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Compte le nombre total de réservations (pour la pagination)
 */
function countReservations($filters = []) {
    global $pdo;
    $sql = "SELECT COUNT(*) FROM reservations r
            JOIN trajets t ON r.trajet_id = t.id
            JOIN users p ON r.passager_id = p.id
            JOIN users c ON t.conducteur_id = c.id";
    $conditions = [];
    $params = [];
    if (!empty($filters)) {
        if (isset($filters['search']) && !empty($filters['search'])) {
            $conditions[] = "(t.ville_depart LIKE :search OR t.ville_arrivee LIKE :search OR 
                              p.nom LIKE :search OR p.prenom LIKE :search OR 
                              c.nom LIKE :search OR c.prenom LIKE :search)";
            $params['search'] = "%" . $filters['search'] . "%";
        }
        if (isset($filters['date_min']) && !empty($filters['date_min'])) {
            $conditions[] = "t.date_depart >= :date_min";
            $params['date_min'] = $filters['date_min'];
        }
        if (isset($filters['date_max']) && !empty($filters['date_max'])) {
            $conditions[] = "t.date_depart <= :date_max";
            $params['date_max'] = $filters['date_max'];
        }
        if (isset($filters['statut']) && !empty($filters['statut'])) {
            $conditions[] = "r.statut = :statut";
            $params['statut'] = $filters['statut'];
        }
        if (isset($filters['passager_id']) && !empty($filters['passager_id'])) {
            $conditions[] = "r.passager_id = :passager_id";
            $params['passager_id'] = $filters['passager_id'];
        }
        if (isset($filters['conducteur_id']) && !empty($filters['conducteur_id'])) {
            $conditions[] = "t.conducteur_id = :conducteur_id";
            $params['conducteur_id'] = $filters['conducteur_id'];
        }
    }
    if (!empty($conditions)) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
    }
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

/**
 * =========================
 * FONCTIONS NOTIFICATIONS
 * =========================
 */

/**
 * Envoie une notification à un utilisateur
 */
function sendNotification($user_id, $titre, $message, $type = 'info') {
    global $pdo;
    try {
        $stmt = $pdo->prepare('
            INSERT INTO notifications (user_id, titre, message, type, date_creation, lu)
            VALUES (:user_id, :titre, :message, :type, NOW(), 0)
        ');
        $stmt->execute([
            'user_id' => $user_id,
            'titre' => $titre,
            'message' => $message,
            'type' => $type
        ]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('Erreur lors de l\'envoi d\'une notification: ' . $e->getMessage());
        return false;
    }
}

/**
 * Récupère les notifications d'un utilisateur
 */
function getUserNotifications($user_id, $unread_only = false, $limit = 10) {
    global $pdo;
    $sql = 'SELECT * FROM notifications WHERE user_id = :user_id';
    if ($unread_only) {
        $sql .= ' AND lu = 0';
    }
    $sql .= ' ORDER BY date_creation DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT :limit';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    if ($limit > 0) {
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    }
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Marque une notification comme lue
 */
function markNotificationAsRead($notification_id, $user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare('UPDATE notifications SET lu = 1 WHERE id = :id AND user_id = :user_id');
        return $stmt->execute([
            'id' => $notification_id,
            'user_id' => $user_id
        ]);
    } catch (PDOException $e) {
        error_log('Erreur lors du marquage d\'une notification comme lue: ' . $e->getMessage());
        return false;
    }
}

/**
 * Retourne le nombre de notifications non lues pour un utilisateur
 */
function getUnreadNotificationsCount($user_id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND lu = 0');
    $stmt->execute(['user_id' => $user_id]);
    return (int) $stmt->fetchColumn();
}
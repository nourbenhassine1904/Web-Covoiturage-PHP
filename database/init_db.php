<?php
/**
 * Script d'initialisation de la base de données
 * Ce fichier crée toutes les tables nécessaires pour l'application de covoiturage
 */

// Inclure le fichier de configuration (connexion à la base)
require_once dirname(__DIR__) . '/includes/config.php';

try {
    // Désactive temporairement les contraintes de clés étrangères pour éviter les erreurs lors de la suppression/création des tables
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    
    // =========================
    // Table des utilisateurs
    // =========================
    // Contient les informations de chaque utilisateur (conducteur ou passager)
    $pdo->exec("DROP TABLE IF EXISTS users");
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,         -- Nom d'utilisateur unique
        email VARCHAR(100) NOT NULL UNIQUE,           -- Email unique
        password VARCHAR(255) NOT NULL,               -- Mot de passe (haché)
        firstname VARCHAR(50) NOT NULL,               -- Prénom
        lastname VARCHAR(50) NOT NULL,                -- Nom de famille
        phone VARCHAR(20),                            -- Numéro de téléphone
        bio TEXT,                                     -- Courte biographie
        avatar VARCHAR(255) DEFAULT 'default_avatar.png', -- Photo de profil
        role ENUM('admin', 'user') DEFAULT 'user',    -- Rôle (admin ou simple utilisateur)
        status TINYINT(1) DEFAULT 1 COMMENT '0: inactif, 1: actif', -- Statut du compte
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP, -- Date de création
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des véhicules
    // =========================
    // Chaque utilisateur peut enregistrer un ou plusieurs véhicules
    $pdo->exec("DROP TABLE IF EXISTS vehicles");
    $pdo->exec("CREATE TABLE vehicles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,                         -- Propriétaire du véhicule
        brand VARCHAR(50) NOT NULL,                   -- Marque
        model VARCHAR(50) NOT NULL,                   -- Modèle
        color VARCHAR(30) NOT NULL,                   -- Couleur
        license_plate VARCHAR(20) NOT NULL,           -- Plaque d'immatriculation
        seats INT NOT NULL DEFAULT 4,                 -- Nombre de places
        comfort_level ENUM('basic', 'normal', 'comfortable', 'luxury') DEFAULT 'normal', -- Niveau de confort
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des trajets
    // =========================
    // Un trajet proposé par un conducteur avec toutes les infos nécessaires
    $pdo->exec("DROP TABLE IF EXISTS trips");
    $pdo->exec("CREATE TABLE trips (
        id INT AUTO_INCREMENT PRIMARY KEY,
        driver_id INT NOT NULL,                       -- Conducteur du trajet
        vehicle_id INT NOT NULL,                      -- Véhicule utilisé
        departure_city VARCHAR(100) NOT NULL,         -- Ville de départ
        departure_address VARCHAR(255) NOT NULL,      -- Adresse de départ
        departure_datetime DATETIME NOT NULL,         -- Date et heure de départ
        arrival_city VARCHAR(100) NOT NULL,           -- Ville d'arrivée
        arrival_address VARCHAR(255) NOT NULL,        -- Adresse d'arrivée
        estimated_arrival_datetime DATETIME NOT NULL, -- Date et heure d'arrivée estimée
        available_seats INT NOT NULL,                 -- Places disponibles
        price DECIMAL(10,2) NOT NULL,                 -- Prix par place
        description TEXT,                             -- Description du trajet
        luggage_size ENUM('small', 'medium', 'large') DEFAULT 'medium', -- Taille des bagages acceptés
        status ENUM('planned', 'ongoing', 'completed', 'cancelled') DEFAULT 'planned', -- Statut du trajet
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des points d'arrêt intermédiaires
    // =========================
    // Permet de gérer les arrêts entre le départ et l'arrivée d'un trajet
    $pdo->exec("DROP TABLE IF EXISTS trip_stops");
    $pdo->exec("CREATE TABLE trip_stops (
        id INT AUTO_INCREMENT PRIMARY KEY,
        trip_id INT NOT NULL,                          -- Trajet concerné
        city VARCHAR(100) NOT NULL,                    -- Ville de l'arrêt
        address VARCHAR(255) NOT NULL,                 -- Adresse de l'arrêt
        estimated_datetime DATETIME NOT NULL,          -- Date et heure estimée de passage
        stop_order INT NOT NULL COMMENT 'Ordre des arrêts dans le trajet', -- Ordre d'apparition
        FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des réservations
    // =========================
    // Un passager réserve une ou plusieurs places sur un trajet
    $pdo->exec("DROP TABLE IF EXISTS bookings");
    $pdo->exec("CREATE TABLE bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        trip_id INT NOT NULL,                          -- Trajet réservé
        passenger_id INT NOT NULL,                     -- Utilisateur qui réserve
        seats_booked INT NOT NULL DEFAULT 1,           -- Nombre de places réservées
        pickup_location VARCHAR(255) NOT NULL,         -- Lieu de prise en charge
        dropoff_location VARCHAR(255) NOT NULL,        -- Lieu de dépose
        status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending', -- Statut de la réservation
        total_price DECIMAL(10,2) NOT NULL,            -- Prix total payé
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
        FOREIGN KEY (passenger_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des évaluations (notes et commentaires)
    // =========================
    // Permet aux utilisateurs de s'évaluer après un trajet
    $pdo->exec("DROP TABLE IF EXISTS ratings");
    $pdo->exec("CREATE TABLE ratings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NOT NULL,                       -- Réservation concernée
        reviewer_id INT NOT NULL,                      -- Utilisateur qui laisse l'avis
        reviewed_id INT NOT NULL,                      -- Utilisateur évalué
        trip_id INT NOT NULL,                          -- Trajet concerné
        rating TINYINT NOT NULL COMMENT 'Note de 1 à 5', -- Note sur 5
        comment TEXT,                                  -- Commentaire
        reviewer_type ENUM('driver', 'passenger') NOT NULL, -- Type d'auteur de l'avis
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
        FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (reviewed_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des messages privés
    // =========================
    // Permet aux utilisateurs de communiquer entre eux (ex : avant un trajet)
    $pdo->exec("DROP TABLE IF EXISTS messages");
    $pdo->exec("CREATE TABLE messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,                        -- Expéditeur
        receiver_id INT NOT NULL,                      -- Destinataire
        trip_id INT,                                   -- Trajet concerné (optionnel)
        booking_id INT,                                -- Réservation concernée (optionnel)
        content TEXT NOT NULL,                         -- Contenu du message
        is_read BOOLEAN DEFAULT FALSE,                 -- Message lu ou non
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE SET NULL,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des préférences utilisateur
    // =========================
    // Stocke les préférences de chaque utilisateur (musique, animaux, fumeur, etc.)
    $pdo->exec("DROP TABLE IF EXISTS user_preferences");
    $pdo->exec("CREATE TABLE user_preferences (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,                   -- Utilisateur concerné
        smoking_allowed BOOLEAN DEFAULT FALSE,         -- Accepte fumeur
        pets_allowed BOOLEAN DEFAULT FALSE,            -- Accepte animaux
        music_preference ENUM('none', 'quiet', 'moderate', 'loud') DEFAULT 'moderate', -- Préférence musique
        chat_preference ENUM('silent', 'quiet', 'talkative') DEFAULT 'quiet', -- Préférence discussion
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des notifications
    // =========================
    // Notifications envoyées aux utilisateurs (nouvelle réservation, message, etc.)
    $pdo->exec("DROP TABLE IF EXISTS notifications");
    $pdo->exec("CREATE TABLE notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,                          -- Utilisateur concerné
        type VARCHAR(50) NOT NULL,                     -- Type de notification (info, alerte, etc.)
        content TEXT NOT NULL,                         -- Message de la notification
        link VARCHAR(255),                             -- Lien associé (optionnel)
        is_read BOOLEAN DEFAULT FALSE,                 -- Notification lue ou non
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Table des statistiques journalières
    // =========================
    // Permet de suivre l'évolution du site (nouveaux utilisateurs, trajets, réservations)
    $pdo->exec("DROP TABLE IF EXISTS statistics");
    $pdo->exec("CREATE TABLE statistics (
        id INT AUTO_INCREMENT PRIMARY KEY,
        date DATE NOT NULL,                            -- Date de la statistique
        new_users INT DEFAULT 0,                       -- Nouveaux utilisateurs ce jour-là
        new_trips INT DEFAULT 0,                       -- Nouveaux trajets ce jour-là
        new_bookings INT DEFAULT 0,                    -- Nouvelles réservations ce jour-là
        total_users INT DEFAULT 0,                     -- Total utilisateurs à cette date
        total_trips INT DEFAULT 0,                     -- Total trajets à cette date
        total_bookings INT DEFAULT 0,                  -- Total réservations à cette date
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY (date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    // =========================
    // Création d'un administrateur par défaut
    // =========================
    // Permet de se connecter la première fois à l'application
    $admin_password = password_hash("admin123", PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (username, email, password, firstname, lastname, role, status) 
                VALUES ('admin', 'admin@covoiturage.com', '$admin_password', 'Admin', 'System', 'admin', 1)");
    
    // Réactive les contraintes de clés étrangères après la création des tables
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    
    echo "Base de données initialisée avec succès !";
    
} catch (PDOException $e) {
    // Affiche un message d'erreur si la création échoue
    die("Erreur lors de l'initialisation de la base de données : " . $e->getMessage());
}
?>
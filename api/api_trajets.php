<?php
/**
 * API pour la recherche de trajets (AJAX)
 * Permet de rechercher des trajets de manière dynamique sans recharger la page
 */

// Inclusion des fichiers nécessaires
require_once '../includes/config.php';
require_once '../database/functions.php';

// Headers pour permettre l'accès à l'API via AJAX
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Initialisation de la réponse
$response = [
    'status' => 'error',
    'message' => 'Une erreur est survenue',
    'data' => []
];

// Vérification de la méthode HTTP
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Recherche de trajets par filtres
    $filters = [];
    
    // Récupération des paramètres de recherche
    if (isset($_GET['ville_depart'])) {
        $filters['ville_depart'] = htmlspecialchars(trim($_GET['ville_depart']));
    }
    
    if (isset($_GET['ville_arrivee'])) {
        $filters['ville_arrivee'] = htmlspecialchars(trim($_GET['ville_arrivee']));
    }
    
    if (isset($_GET['date_depart'])) {
        $filters['date_depart'] = htmlspecialchars(trim($_GET['date_depart']));
    }
    
    if (isset($_GET['places_min'])) {
        $filters['places_min'] = (int)$_GET['places_min'];
    }
    
    if (isset($_GET['prix_max'])) {
        $filters['prix_max'] = (float)$_GET['prix_max'];
    }
    
    // Pagination
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
    $offset = ($page - 1) * $limit;
    
    try {
        // Récupération des trajets correspondant aux critères
        $trajets = searchTrajets($filters, $limit, $offset);
        $total = countTrajets($filters);
        
        // Enrichir les données des trajets
        foreach ($trajets as &$trajet) {
            // Récupérer les infos du conducteur
            $conducteur = getUserById($trajet['id_conducteur']);
            $trajet['conducteur'] = [
                'id' => $conducteur['id'],
                'nom' => $conducteur['lastname'],
                'prenom' => $conducteur['firstname'],
                'note' => getUserRating($conducteur['id']),
                'nb_avis' => countUserReviews($conducteur['id'])
            ];
            
            // Nombre de places réservées
            $trajet['places_reservees'] = countReservationsByTrajet($trajet['id']);
            $trajet['places_disponibles'] = $trajet['places'] - $trajet['places_reservees'];
            
            // Format de date plus lisible
            $trajet['date_depart_formattee'] = date('d/m/Y à H:i', strtotime($trajet['date_depart']));
            
            // Temps de trajet approximatif (en minutes)
            $trajet['duree_estimee'] = calculateJourneyTime($trajet['ville_depart'], $trajet['ville_arrivee']);
            
            // Calcul du prix par passager
            $trajet['prix_par_personne'] = number_format($trajet['prix'], 2, ',', ' ') . ' €';
        }
        
        // Préparation de la réponse
        $response = [
            'status' => 'success',
            'message' => count($trajets) > 0 ? 'Trajets trouvés' : 'Aucun trajet ne correspond à vos critères',
            'data' => [
                'trajets' => $trajets,
                'pagination' => [
                    'total' => $total,
                    'page' => $page,
                    'limit' => $limit,
                    'pages' => ceil($total / $limit)
                ]
            ]
        ];
    } catch (Exception $e) {
        $response['message'] = 'Erreur lors de la recherche: ' . $e->getMessage();
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Si API appelée avec POST - par exemple pour recherche d'autocomplétion
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (isset($data['action'])) {
        switch ($data['action']) {
            case 'autocomplete_ville':
                // Autocomplétion des villes
                if (isset($data['term']) && strlen($data['term']) >= 2) {
                    $term = htmlspecialchars(trim($data['term']));
                    $villes = searchVilles($term, 10);
                    
                    $response = [
                        'status' => 'success',
                        'message' => count($villes) > 0 ? 'Villes trouvées' : 'Aucune ville ne correspond',
                        'data' => $villes
                    ];
                } else {
                    $response['message'] = 'Terme de recherche trop court';
                }
                break;
                
            case 'trajet_details':
                // Détails d'un trajet spécifique
                if (isset($data['id_trajet'])) {
                    $idTrajet = (int)$data['id_trajet'];
                    $trajet = getTrajetById($idTrajet);
                    
                    if ($trajet) {
                        // Enrichir avec détails du conducteur
                        $conducteur = getUserById($trajet['id_conducteur']);
                        $trajet['conducteur'] = [
                            'id' => $conducteur['id'],
                            'nom' => $conducteur['lastname'],
                            'prenom' => $conducteur['firstname'],
                            'note' => getUserRating($conducteur['id']),
                            'nb_avis' => countUserReviews($conducteur['id'])
                        ];
                        
                        // Ajouter info disponibilité
                        $trajet['places_reservees'] = countReservationsByTrajet($trajet['id']);
                        $trajet['places_disponibles'] = $trajet['places'] - $trajet['places_reservees'];
                        
                        // Autres étapes du trajet si disponibles
                        $trajet['etapes'] = getEtapesTrajet($idTrajet);
                        
                        $response = [
                            'status' => 'success',
                            'message' => 'Détails du trajet récupérés',
                            'data' => $trajet
                        ];
                    } else {
                        $response['message'] = 'Trajet non trouvé';
                    }
                } else {
                    $response['message'] = 'ID du trajet manquant';
                }
                break;
                
            case 'recherche_avancee':
                // Recherche avancée avec plus de filtres
                $filters = [];
                
                // Construction des filtres à partir des données envoyées
                if (isset($data['ville_depart'])) {
                    $filters['ville_depart'] = htmlspecialchars(trim($data['ville_depart']));
                }
                
                if (isset($data['ville_arrivee'])) {
                    $filters['ville_arrivee'] = htmlspecialchars(trim($data['ville_arrivee']));
                }
                
                if (isset($data['date_depart'])) {
                    $filters['date_depart'] = htmlspecialchars(trim($data['date_depart']));
                }
                
                if (isset($data['heure_depart_min'])) {
                    $filters['heure_depart_min'] = htmlspecialchars(trim($data['heure_depart_min']));
                }
                
                if (isset($data['heure_depart_max'])) {
                    $filters['heure_depart_max'] = htmlspecialchars(trim($data['heure_depart_max']));
                }
                
                if (isset($data['places_min'])) {
                    $filters['places_min'] = (int)$data['places_min'];
                }
                
                if (isset($data['prix_max'])) {
                    $filters['prix_max'] = (float)$data['prix_max'];
                }
                
                if (isset($data['options']) && is_array($data['options'])) {
                    $filters['options'] = $data['options'];
                }
                
                if (isset($data['note_conducteur_min'])) {
                    $filters['note_conducteur_min'] = (float)$data['note_conducteur_min'];
                }
                
                // Pagination
                $page = isset($data['page']) ? (int)$data['page'] : 1;
                $limit = isset($data['limit']) ? (int)$data['limit'] : 10;
                $offset = ($page - 1) * $limit;
                
                // Tri
                $sort = isset($data['sort']) ? $data['sort'] : 'date_depart';
                $order = isset($data['order']) ? $data['order'] : 'ASC';
                
                try {
                    $trajets = searchTrajetsAvances($filters, $sort, $order, $limit, $offset);
                    $total = countTrajetsAvances($filters);
                    
                    // Enrichir les résultats
                    foreach ($trajets as &$trajet) {
                        // Récupérer les infos du conducteur
                        $conducteur = getUserById($trajet['id_conducteur']);
                        $trajet['conducteur'] = [
                            'id' => $conducteur['id'],
                            'nom' => $conducteur['lastname'],
                            'prenom' => $conducteur['firstname'],
                            'note' => getUserRating($conducteur['id']),
                        ];
                        
                        // Nombre de places disponibles
                        $trajet['places_reservees'] = countReservationsByTrajet($trajet['id']);
                        $trajet['places_disponibles'] = $trajet['places'] - $trajet['places_reservees'];
                        
                        // Format de date plus lisible
                        $trajet['date_depart_formattee'] = date('d/m/Y à H:i', strtotime($trajet['date_depart']));
                    }
                    
                    $response = [
                        'status' => 'success',
                        'message' => count($trajets) > 0 ? 'Trajets trouvés' : 'Aucun trajet ne correspond à vos critères',
                        'data' => [
                            'trajets' => $trajets,
                            'pagination' => [
                                'total' => $total,
                                'page' => $page,
                                'limit' => $limit,
                                'pages' => ceil($total / $limit)
                            ]
                        ]
                    ];
                } catch (Exception $e) {
                    $response['message'] = 'Erreur lors de la recherche avancée: ' . $e->getMessage();
                }
                break;
                
            default:
                $response['message'] = 'Action non reconnue';
                break;
        }
    } else {
        $response['message'] = 'Action non spécifiée';
    }
} else {
    $response['message'] = 'Méthode HTTP non autorisée';
}

// Envoi de la réponse au format JSON
echo json_encode($response);
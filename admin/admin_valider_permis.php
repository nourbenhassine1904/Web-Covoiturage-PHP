<?php
// Démarre la session pour accéder aux variables de session (utilisateur connecté, etc.)
session_start();
// Inclut le fichier de configuration pour la connexion à la base de données
require_once '../includes/config.php';

// Vérifie si l'utilisateur est connecté ET s'il est administrateur
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    // Si non, redirige vers la page de connexion avec un message d'erreur
    header('Location: ../pages/connexion.php?error=unauthorized');
    exit();
}

// Variables pour afficher les messages de succès ou d'erreur après une action
$validation_success = '';
$validation_error = '';

// Vérifie si une action (valider ou rejeter) a été demandée via l'URL
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $user_id = intval($_GET['user_id']); // Récupère l'ID de l'utilisateur concerné
    $action = $_GET['action']; // Récupère l'action demandée

    try {
        // Si l'action est "valider", on met à jour le permis comme validé dans la base
        if ($action === 'valider') {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET permis_valide = 1 WHERE id = ?");
            $stmt->execute([$user_id]);
            $validation_success = "Le permis a été validé avec succès.";
        // Si l'action est "rejeter", on met à jour le permis comme non validé
        } elseif ($action === 'rejeter') {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET permis_valide = 0 WHERE id = ?");
            $stmt->execute([$user_id]);
            $validation_success = "Le permis a été rejeté.";
        }
    } catch (PDOException $e) {
        // En cas d'erreur lors de la mise à jour, on affiche un message d'erreur
        $validation_error = "Erreur lors de la mise à jour : " . $e->getMessage();
    }
}

// Récupère la liste des conducteurs ayant soumis un permis
try {
    // Sélectionne les conducteurs avec un numéro de permis renseigné
    $stmt = $pdo->query("SELECT u.id, u.nom, u.prenom, u.email, u.numero_permis, u.date_emission_permis, u.date_expiration_permis, u.permis_valide 
                         FROM utilisateurs u 
                         WHERE u.est_conducteur = 1 AND u.numero_permis IS NOT NULL 
                         ORDER BY u.permis_valide ASC");
    $permis_submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupère le nombre de permis en attente de validation
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE est_conducteur = 1 AND numero_permis IS NOT NULL AND permis_valide = 0");
    $pending_permits = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Récupère le nombre de permis déjà validés
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE est_conducteur = 1 AND numero_permis IS NOT NULL AND permis_valide = 1");
    $validated_permits = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Le nombre de permis rejetés n'est pas suivi (pas de champ dédié dans la base)
    $rejected_permits = 0;

} catch (PDOException $e) {
    // En cas d'erreur lors de la récupération, on initialise les variables à vide/0
    $permis_submissions = [];
    $pending_permits = $validated_permits = $rejected_permits = 0;
    $validation_error = "Erreur lors de la récupération des données : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validation des Permis - Admin | Covoiturage</title>
    <!-- Liens vers les feuilles de style (CSS) et les icônes -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        /* Styles CSS pour l'apparence des cartes, tableaux, boutons, etc. */
        .card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15) !important;
        }
        .card i {
            transition: transform 0.3s ease;
        }
        .card:hover i {
            transform: scale(1.2);
        }
        .badge-pending {
            background-color: #ffc107;
            color: #fff;
        }
        .badge-validated {
            background-color: #28a745;
            color: #fff;
        }
        .btn-action {
            padding: 5px 10px;
            font-size: 0.9rem;
            border-radius: 5px;
        }
        .btn-action i {
            margin-right: 5px;
        }
        .table thead th {
            background-color: #f8f9fa;
            color: #495057;
            font-weight: 600;
        }
        .table tbody tr {
            transition: background-color 0.3s ease;
        }
        .table tbody tr:hover {
            background-color: #f1f3f5;
        }
        .alert {
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        body {
            background-color: #f4f6f9;
        }
        .main-content {
            background-color: #fff;
            border-radius: 10px;
            padding: 20px;
            margin: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php 
        // Affiche la barre latérale d'administration (menu)
        include_once '../includes/sidebar_admin.php'; 
        ?>

        <div class="main-content">
            <div class="container-fluid px-4">
                <!-- Titre et fil d'Ariane -->
                <h1 class="mt-4 mb-3"><i class="fas fa-id-card me-2 text-primary"></i>Validation des Permis</h1>
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item"><a href="dashboard.php" class="text-primary">Tableau de bord</a></li>
                    <li class="breadcrumb-item active">Validation des permis</li>
                </ol>

                <!-- Affiche les messages de succès ou d'erreur après une action -->
                <?php if (!empty($validation_success)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i><?= $validation_success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                <?php if (!empty($validation_error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?= $validation_error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Affiche les statistiques sur les permis (en attente, validés, rejetés) -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card bg-warning text-white shadow">
                            <div class="card-body">
                                <h5 class="card-title"><i class="fas fa-clock me-2"></i>Permis en attente</h5>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="display-4"><?php echo $pending_permits; ?></div>
                                    <i class="fas fa-hourglass-half fa-2x opacity-50"></i>
                                </div>
                                <a href="#" class="card-link text-white mt-2 d-inline-block">Voir détails <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-success text-white shadow">
                            <div class="card-body">
                                <h5 class="card-title"><i class="fas fa-check-circle me-2"></i>Permis validés</h5>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="display-4"><?php echo $validated_permits; ?></div>
                                    <i class="fas fa-check-circle fa-2x opacity-50"></i>
                                </div>
                                <a href="#" class="card-link text-white mt-2 d-inline-block">Voir détails <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card bg-danger text-white shadow">
                            <div class="card-body">
                                <h5 class="card-title"><i class="fas fa-times-circle me-2"></i>Permis rejetés</h5>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="display-4"><?php echo $rejected_permits; ?></div>
                                    <i class="fas fa-times-circle fa-2x opacity-50"></i>
                                </div>
                                <a href="#" class="card-link text-white mt-2 d-inline-block">Voir détails <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Affiche la liste des conducteurs ayant soumis un permis -->
                <div class="card shadow">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-list me-2 text-primary"></i>Liste des soumissions de permis</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($permis_submissions)): ?>
                            <!-- Message si aucune soumission n'est trouvée -->
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>Aucune soumission de permis à valider pour le moment.
                            </div>
                        <?php else: ?>
                            <!-- Tableau des soumissions de permis -->
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Conducteur</th>
                                            <th>Email</th>
                                            <th>Numéro de permis</th>
                                            <th>Date d'émission</th>
                                            <th>Date d'expiration</th>
                                            <th>Statut</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($permis_submissions as $submission): ?>
                                            <tr>
                                                <!-- Affiche les informations du conducteur et de son permis -->
                                                <td><?php echo htmlspecialchars($submission['id']); ?></td>
                                                <td><?php echo htmlspecialchars($submission['prenom'] . ' ' . $submission['nom']); ?></td>
                                                <td><?php echo htmlspecialchars($submission['email']); ?></td>
                                                <td><?php echo htmlspecialchars($submission['numero_permis'] ?? 'Non spécifié'); ?></td>
                                                <td><?php echo htmlspecialchars($submission['date_emission_permis'] ?? 'Non spécifié'); ?></td>
                                                <td><?php echo htmlspecialchars($submission['date_expiration_permis'] ?? 'Non spécifié'); ?></td>
                                                <td>
                                                    <?php
                                                    // Détermine le statut du permis (validé ou en attente)
                                                    $status = $submission['permis_valide'] ? 'validé' : 'en attente';
                                                    $status_class = $submission['permis_valide'] ? 'badge-validated' : 'badge-pending';
                                                    ?>
                                                    <span class="badge <?php echo $status_class; ?>">
                                                        <?php echo ucfirst($status); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <?php if (!$submission['permis_valide']): ?>
                                                            <!-- Boutons pour valider ou rejeter le permis -->
                                                            <a href="?action=valider&user_id=<?php echo $submission['id']; ?>" 
                                                               class="btn btn-sm btn-success btn-action" 
                                                               onclick="return confirm('Confirmer la validation de ce permis ?')">
                                                                <i class="fas fa-check"></i> Valider
                                                            </a>
                                                            <a href="?action=rejeter&user_id=<?php echo $submission['id']; ?>" 
                                                               class="btn btn-sm btn-danger btn-action" 
                                                               onclick="return confirm('Confirmer le rejet de ce permis ?')">
                                                                <i class="fas fa-times"></i> Rejeter
                                                            </a>
                                                        <?php else: ?>
                                                            <!-- Si déjà validé, affiche juste "Validé" -->
                                                            <span class="text-muted">Validé</span>
                                                        <?php endif; ?>
                                                        <!-- Si vous ajoutez un champ permis_url, décommentez ceci pour afficher le document :
                                                        <a href="<?php echo htmlspecialchars($submission['permis_url']); ?>" 
                                                           target="_blank" 
                                                           class="btn btn-sm btn-primary btn-action">
                                                            <i class="fas fa-file-pdf"></i> Voir document
                                                        </a>
                                                        -->
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Script Bootstrap pour les composants interactifs (alertes, boutons, etc.) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
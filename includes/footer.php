</main> <!-- Fin du contenu principal de la page -->

<footer class="py-4 mt-5" style="background-color: #fff0f0; color: #333333; border-top: 2px solid #ff69b4;">
    <!-- Début du pied de page avec des styles personnalisés (marge, couleur de fond, couleur du texte, bordure en haut) -->
    <div class="container">
        <!-- Conteneur Bootstrap pour centrer et limiter la largeur du contenu -->
        <div class="row">
            <!-- Début d'une ligne Bootstrap pour organiser le contenu en colonnes -->
            <div class="col-md-4 mb-3 mb-md-0">
                <!-- Première colonne : nom du site et slogan -->
                <h5 style="color: #ff69b4;">CoVoiturage</h5>
                <p style="color: #333333;">Partagez vos trajets, économisez et préservez l'environnement.</p>
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <!-- Deuxième colonne : liens utiles pour naviguer sur le site -->
                <h5 style="color: #ff69b4;">Liens utiles</h5>
                <ul class="list-unstyled">
                    <li>
                        <a href="index.php" class="text-decoration-none" style="color: #333333;">
                            Accueil
                        </a>
                    </li> <!-- Lien vers la page d'accueil -->
                    <li>
                        <a href="pages/recherche_trajet.php" class="text-decoration-none" style="color: #333333;">
                            Rechercher un trajet
                        </a>
                    </li> <!-- Lien pour rechercher un trajet -->
                    <li>
                        <a href="pages/ajout_trajet.php" class="text-decoration-none" style="color: #333333;">
                            Proposer un trajet
                        </a>
                    </li> <!-- Lien pour proposer un trajet -->
                </ul>
            </div>
            <div class="col-md-4">
                <!-- Troisième colonne : informations de contact -->
                <h5 style="color: #ff69b4;">Contact</h5>
                <address>
                    <!-- Bloc d'adresse avec icônes pour l'email et le téléphone -->
                    <i class="fas fa-envelope me-2" style="color: #87ceeb;"></i> contactNHN@covoiturage.fr<br>
                    <i class="fas fa-phone me-2" style="color: #87ceeb;"></i> 96112013
                </address>
            </div>
        </div>
        <hr class="my-3" style="border-color: #ff69b4;">
        <div class="text-center">
            <!-- Mention légale et crédits du projet -->
            <small style="color: #333333;">
                © 2025 CoVoiturage - Projet de développement web JavaScript/PHP réalisé par NHN
            </small>
        </div>
    </div>
</footer>

<!-- Inclusion de Bootstrap JS pour les composants interactifs (modals, menus, etc.) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Inclusion du script principal du site (fonctions JavaScript personnalisées) -->
<script src="/assets/js/script.js"></script>
</body>
</html>
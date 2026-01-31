<?php include 'includes/header.php'; // Inclut le header du site (menu, liens CSS, etc.) ?>

<!-- Hero Section : section d'accueil principale avec un message fort et des boutons d'action -->
<section class="hero-section text-center" style="background: linear-gradient(135deg, #ff69b4, #ffffff); color: #333333; padding: 60px 20px; border-radius: 20px; margin-bottom: 40px; box-shadow: 0 8px 20px rgba(255, 105, 180, 0.3); position: relative; overflow: hidden;">
    <div class="container">
        <i class="fas fa-heart fa-2x" style="color: #87ceeb; position: absolute; top: 20px; left: 20px;"></i>
        <h1 style="font-size: 2.5rem; font-weight: bold; text-shadow: 1px 1px 5px rgba(0,0,0,0.1);">
            Partagez vos trajets, économisez et préservez l’environnement
        </h1>
        <p class="lead mt-3 mb-4" style="font-size: 1.2rem;">
            Trouvez des conducteurs ou des passagers pour vos déplacements quotidiens ou occasionnels.
        </p>
        <!-- Boutons principaux pour rechercher ou proposer un trajet -->
        <div class="d-flex flex-column flex-md-row justify-content-center gap-3">
            <a href="pages/recherche_trajet.php" class="btn btn-lg" style="background-color: #ff69b4; color: white; border: 2px solid #87ceeb; border-radius: 25px; padding: 10px 30px; transition: all 0.3s ease; position: relative; overflow: hidden;">
                <i class="fas fa-search me-2" style="color: #87ceeb;"></i> Rechercher un trajet
                <span style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0; transition: opacity 0.3s ease;">🔍</span>
            </a>
            <a href="pages/ajout_trajet.php" class="btn btn-lg" style="background-color: #87ceeb; color: white; border: 2px solid #ff69b4; border-radius: 25px; padding: 10px 30px; transition: all 0.3s ease; position: relative; overflow: hidden;">
                <i class="fas fa-plus-circle me-2" style="color: #ff69b4;"></i> Proposer un trajet
                <span style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0; transition: opacity 0.3s ease;">➕</span>
            </a>
        </div>
        <!-- Styles pour les effets visuels des boutons et du fond -->
        <style>
            .btn:hover {
                transform: scale(1.05); /* Agrandit le bouton au survol */
            }
            .btn:hover span {
                opacity: 1; /* Affiche l'emoji au survol */
            }
            .hero-section::before {
                content: '';
                position: absolute;
                top: -50%; left: -50%; width: 200%; height: 200%;
                background: radial-gradient(circle, rgba(135, 206, 235, 0.2) 0%, rgba(255, 255, 255, 0) 70%);
                animation: rotate 10s linear infinite;
            }
            @keyframes rotate {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        </style>
    </div>
</section>

<!-- Features Section : explique les étapes principales du service -->
<section class="py-5" style="background-color: #ffffff;">
    <div class="container">
        <h2 class="text-center mb-5" style="color: #ff69b4; font-size: 2rem; font-weight: bold; text-decoration: underline dotted #87ceeb; position: relative;">
            <i class="fas fa-magic me-2" style="color: #87ceeb;"></i> Comment ça marche ?
            <span style="position: absolute; bottom: -5px; left: 50%; transform: translateX(-50%); width: 50px; height: 2px; background: #87ceeb;"></span>
        </h2>
        <div class="row g-4">
            <!-- Étape 1 : Recherchez -->
            <div class="col-md-4">
                <div class="card h-100" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-search fa-3x" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                        </div>
                        <h3 class="card-title h5" style="color: #ff69b4;">Recherchez</h3>
                        <p class="card-text">Entrez votre point de départ, votre destination et la date de votre trajet pour trouver les conducteurs disponibles.</p>
                    </div>
                </div>
            </div>
            <!-- Étape 2 : Réservez -->
            <div class="col-md-4">
                <div class="card h-100" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-handshake fa-3x" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                        </div>
                        <h3 class="card-title h5" style="color: #ff69b4;">Réservez</h3>
                        <p class="card-text">Choisissez le trajet qui vous convient et réservez facilement votre place en quelques clics.</p>
                    </div>
                </div>
            </div>
            <!-- Étape 3 : Voyagez -->
            <div class="col-md-4">
                <div class="card h-100" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <i class="fas fa-car fa-3x" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                        </div>
                        <h3 class="card-title h5" style="color: #ff69b4;">Voyagez</h3>
                        <p class="card-text">Rencontrez votre conducteur au point de rendez-vous et profitez d'un trajet convivial et économique.</p>
                    </div>
                </div>
            </div>
        </div>
        <!-- Style pour l'effet au survol des cartes -->
        <style>
            .card:hover {
                transform: scale(1.05);
                box-shadow: 0 8px 20px rgba(255, 105, 180, 0.3);
            }
        </style>
    </div>
</section>

<!-- Popular Destinations : met en avant des destinations populaires -->
<section class="py-5" style="background-color: #ffffff;">
    <div class="container">
        <h2 class="text-center mb-5" style="color: #ff69b4; font-size: 2rem; font-weight: bold; text-decoration: underline dotted #87ceeb; position: relative;">
            <i class="fas fa-map-marker-alt me-2" style="color: #87ceeb;"></i> Destinations populaires
            <span style="position: absolute; bottom: -5px; left: 50%; transform: translateX(-50%); width: 50px; height: 2px; background: #87ceeb;"></span>
        </h2>
        <div class="row g-4">
            <!-- Exemple de destination populaire (Ariana) -->
            <div class="col-md-3 col-6">
                <div class="card" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body text-center">
                        <i class="fas fa-landmark fa-2x mb-3" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                        <h5 style="color: #ff69b4;">Ariana</h5>
                    </div>
                </div>
            </div>
            <!-- Autres destinations populaires -->
            <div class="col-md-3 col-6">
                <div class="card" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body text-center">
                        <i class="fas fa-sun fa-2x mb-3" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                        <h5 style="color: #ff69b4;">Boumhal</h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body text-center">
                        <i class="fas fa-water fa-2x mb-3" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                        <h5 style="color: #ff69b4;">Rades</h5>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body text-center">
                        <i class="fas fa-mountain fa-2x mb-3" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                        <h5 style="color: #ff69b4;">Hammemlif</h5>
                    </div>
                </div>
            </div>
        </div>
        <!-- Style pour l'effet au survol des cartes -->
        <style>
            .card:hover {
                transform: scale(1.05);
                box-shadow: 0 8px 20px rgba(255, 105, 180, 0.3);
            }
        </style>
    </div>
</section>

<!-- Testimonials Section : avis des utilisateurs pour rassurer les nouveaux venus -->
<section class="py-5" style="background-color: #ffffff;">
    <div class="container">
        <h2 class="text-center mb-5" style="color: #ff69b4; font-size: 2rem; font-weight: bold; text-decoration: underline dotted #87ceeb; position: relative;">
            <i class="fas fa-quote-left me-2" style="color: #87ceeb;"></i> Ce que disent nos utilisateurs
            <span style="position: absolute; bottom: -5px; left: 50%; transform: translateX(-50%); width: 50px; height: 2px; background: #87ceeb;"></span>
        </h2>
        <div class="row g-4">
            <!-- Exemple d'avis utilisateur -->
            <div class="col-md-4">
                <div class="card h-100" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="card-text">"J'utilise CoVoiturage depuis 3 mois pour mes déplacements professionnels. Économique et écologique, je recommande !"</p>
                        <div class="d-flex align-items-center mt-3">
                            <div class="flex-shrink-0">
                                <i class="fas fa-user-circle fa-2x" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0" style="color: #ff69b4;">Amal L.</h6>
                                <small class="text-muted">Utilisatrice régulière</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Autres avis utilisateurs -->
            <div class="col-md-4">
                <div class="card h-100" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                        <p class="card-text">"Excellente alternative aux transports en commun ! J'ai fait de belles rencontres et économisé beaucoup d'argent."</p>
                        <div class="d-flex align-items-center mt-3">
                            <div class="flex-shrink-0">
                                <i class="fas fa-user-circle fa-2x" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0" style="color: #ff69b4;">Mohamed M.</h6>
                                <small class="text-muted">Étudiant</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100" style="border: 2px solid #87ceeb; border-radius: 15px; overflow: hidden; transition: transform 0.3s; background-color: #fff0f0; box-shadow: 0 4px 10px rgba(135, 206, 235, 0.1);">
                    <div class="card-body">
                        <div class="mb-3 text-warning">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                        <p class="card-text">"En tant que conducteur, je rentabilise mes trajets tout en agissant pour l'environnement. Une solution gagnant-gagnant !"</p>
                        <div class="d-flex align-items-center mt-3">
                            <div class="flex-shrink-0">
                                <i class="fas fa-user-circle fa-2x" style="color: #87ceeb; text-shadow: 1px 1px 5px rgba(135, 206, 235, 0.3);"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0" style="color: #ff69b4;">Mahdi D.</h6>
                                <small class="text-muted">Conducteur régulier</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section : invite l'utilisateur à s'inscrire -->
<section class="cta-section py-5 text-center" style="background: linear-gradient(135deg, #ff69b4, #ffffff); color: #333333; padding: 60px 20px; border-radius: 20px; box-shadow: 0 8px 20px rgba(255, 105, 180, 0.3); position: relative; overflow: hidden;">
    <div class="container">
        <i class="fas fa-gift fa-2x" style="color: #87ceeb; position: absolute; top: 20px; right: 20px;"></i>
        <h2 class="mb-4" style="font-size: 2rem; font-weight: bold; text-shadow: 1px 1px 5px rgba(0,0,0,0.1);">
            Prêt à rejoindre notre communauté ?
        </h2>
        <p class="lead mb-4" style="font-size: 1.2rem;">
            Inscrivez-vous gratuitement et commencez à partager vos trajets dès aujourd’hui.
        </p>
        <!-- Bouton d'inscription -->
        <a href="pages/inscription.php" class="btn btn-lg" style="background-color: #87ceeb; color: white; border: 2px solid #ff69b4; border-radius: 25px; padding: 10px 30px; transition: all 0.3s ease; position: relative; overflow: hidden;">
            <i class="fas fa-user-plus me-2" style="color: #ff69b4;"></i> Créer un compte
            <span style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); opacity: 0; transition: opacity 0.3s ease;">👤</span>
        </a>
        <!-- Styles pour l'effet visuel du bouton et du fond -->
        <style>
            .btn:hover {
                transform: scale(1.05);
            }
            .btn:hover span {
                opacity: 1;
            }
            .cta-section::before {
                content: '';
                position: absolute;
                top: -50%; right: -50%; width: 200%; height: 200%;
                background: radial-gradient(circle, rgba(135, 206, 235, 0.2) 0%, rgba(255, 255, 255, 0) 70%);
                animation: rotate 10s linear infinite;
            }
            @keyframes rotate {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        </style>
    </div>
</section>

<?php include 'includes/footer.php'; // Inclut le footer du site ?>
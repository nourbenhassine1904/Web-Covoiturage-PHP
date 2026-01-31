/**
 * Fichier JavaScript principal pour l'application de covoiturage
 * Contient les fonctions communes utilisées sur l'ensemble du site
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialisation des composants
    initializeTooltips();
    initializeDropdowns();
    initializeModals();
    initializeDatepickers();
    initializeFormValidation();
    initializeNotifications();
    
    // Gestion des événements du site
    setupMobileMenu();
    setupSearchAutocomplete();
    setupTripFilters();
    setupUserPreferences();
    setupProfileImageUpload();
});

/**
 * Initialise les tooltips (infobulles) sur le site
 */
function initializeTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    
    tooltips.forEach(tooltip => {
        tooltip.addEventListener('mouseenter', (e) => {
            const tooltipText = e.target.getAttribute('data-tooltip');
            
            // Création de l'élément tooltip
            const tooltipElement = document.createElement('div');
            tooltipElement.className = 'tooltip';
            tooltipElement.textContent = tooltipText;
            
            // Ajout au DOM
            document.body.appendChild(tooltipElement);
            
            // Positionnement
            const rect = e.target.getBoundingClientRect();
            tooltipElement.style.left = `${rect.left + (rect.width / 2) - (tooltipElement.offsetWidth / 2)}px`;
            tooltipElement.style.top = `${rect.top - tooltipElement.offsetHeight - 10}px`;
            
            // Animation d'apparition
            setTimeout(() => {
                tooltipElement.classList.add('visible');
            }, 10);
        });
        
        tooltip.addEventListener('mouseleave', () => {
            const tooltipElement = document.querySelector('.tooltip');
            if (tooltipElement) {
                tooltipElement.classList.remove('visible');
                setTimeout(() => {
                    tooltipElement.remove();
                }, 300);
            }
        });
    });
}

/**
 * Initialise les menus déroulants sur le site
 */
function initializeDropdowns() {
    const dropdowns = document.querySelectorAll('.dropdown-toggle');
    
    dropdowns.forEach(dropdown => {
        dropdown.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            
            const dropdownMenu = dropdown.nextElementSibling;
            
            // Ferme tous les autres menus déroulants ouverts
            document.querySelectorAll('.dropdown-menu.active').forEach(menu => {
                if (menu !== dropdownMenu) {
                    menu.classList.remove('active');
                }
            });
            
            // Basculement du menu actuel
            dropdownMenu.classList.toggle('active');
        });
    });
    
    // Ferme les menus déroulants lors d'un clic à l'extérieur
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown-menu.active').forEach(menu => {
                menu.classList.remove('active');
            });
        }
    });
}

/**
 * Initialise les fenêtres modales sur le site
 */
function initializeModals() {
    // Ouvrir une modale
    document.querySelectorAll('[data-modal-target]').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            const modalId = button.getAttribute('data-modal-target');
            const modal = document.getElementById(modalId);
            
            if (modal) {
                modal.classList.add('active');
                document.body.classList.add('modal-open');
            }
        });
    });
    
    // Fermer une modale
    document.querySelectorAll('.modal-close, .modal-overlay').forEach(element => {
        element.addEventListener('click', (e) => {
            e.preventDefault();
            const modal = element.closest('.modal');
            
            if (modal) {
                modal.classList.remove('active');
                document.body.classList.remove('modal-open');
            }
        });
    });
    
    // Empêcher la fermeture lorsqu'on clique sur le contenu de la modale
    document.querySelectorAll('.modal-content').forEach(content => {
        content.addEventListener('click', (e) => {
            e.stopPropagation();
        });
    });
    
    // Fermer avec la touche Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal.active').forEach(modal => {
                modal.classList.remove('active');
                document.body.classList.remove('modal-open');
            });
        }
    });
}

/**
 * Initialise les sélecteurs de date
 */
function initializeDatepickers() {
    const dateInputs = document.querySelectorAll('.datepicker');
    
    dateInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.type = 'date';
            
            // S'assurer qu'il y a une date minimum (aujourd'hui)
            if (this.getAttribute('data-min-today') !== null) {
                const today = new Date().toISOString().split('T')[0];
                this.setAttribute('min', today);
            }
        });
        
        input.addEventListener('blur', function() {
            if (this.value === '') {
                this.type = 'text';
            }
        });
    });
    
    // Pour les sélecteurs de date et heure
    const dateTimeInputs = document.querySelectorAll('.datetimepicker');
    
    dateTimeInputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.type = 'datetime-local';
            
            // S'assurer qu'il y a une date minimum (aujourd'hui)
            if (this.getAttribute('data-min-today') !== null) {
                const now = new Date();
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                
                const today = `${year}-${month}-${day}T${hours}:${minutes}`;
                this.setAttribute('min', today);
            }
        });
        
        input.addEventListener('blur', function() {
            if (this.value === '') {
                this.type = 'text';
            }
        });
    });
}

/**
 * Initialise la validation des formulaires
 */
function initializeFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            // Vérification des champs requis
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Afficher un message d'erreur
                    let errorMessage = field.getAttribute('data-error-message') || 'Ce champ est requis';
                    
                    // Vérifier si un élément d'erreur existe déjà
                    let errorElement = field.nextElementSibling;
                    if (!errorElement || !errorElement.classList.contains('error-message')) {
                        errorElement = document.createElement('div');
                        errorElement.className = 'error-message';
                        field.parentNode.insertBefore(errorElement, field.nextSibling);
                    }
                    
                    errorElement.textContent = errorMessage;
                } else {
                    field.classList.remove('error');
                    
                    // Supprimer le message d'erreur s'il existe
                    const errorElement = field.nextElementSibling;
                    if (errorElement && errorElement.classList.contains('error-message')) {
                        errorElement.remove();
                    }
                }
            });
            
            // Vérification des formats de champs spécifiques
            const emailFields = form.querySelectorAll('input[type="email"]');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            emailFields.forEach(field => {
                if (field.value.trim() && !emailRegex.test(field.value.trim())) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Afficher un message d'erreur
                    let errorMessage = 'Format d\'email invalide';
                    
                    // Vérifier si un élément d'erreur existe déjà
                    let errorElement = field.nextElementSibling;
                    if (!errorElement || !errorElement.classList.contains('error-message')) {
                        errorElement = document.createElement('div');
                        errorElement.className = 'error-message';
                        field.parentNode.insertBefore(errorElement, field.nextSibling);
                    }
                    
                    errorElement.textContent = errorMessage;
                }
            });
            
            // Vérification des mots de passe
            const passwordFields = form.querySelectorAll('input[type="password"][data-min-length]');
            
            passwordFields.forEach(field => {
                const minLength = parseInt(field.getAttribute('data-min-length'));
                
                if (field.value.trim() && field.value.length < minLength) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Afficher un message d'erreur
                    let errorMessage = `Le mot de passe doit contenir au moins ${minLength} caractères`;
                    
                    // Vérifier si un élément d'erreur existe déjà
                    let errorElement = field.nextElementSibling;
                    if (!errorElement || !errorElement.classList.contains('error-message')) {
                        errorElement = document.createElement('div');
                        errorElement.className = 'error-message';
                        field.parentNode.insertBefore(errorElement, field.nextSibling);
                    }
                    
                    errorElement.textContent = errorMessage;
                }
            });
            
            // Vérification de la confirmation de mot de passe
            const passwordConfirmFields = form.querySelectorAll('input[type="password"][data-match]');
            
            passwordConfirmFields.forEach(field => {
                const matchSelector = field.getAttribute('data-match');
                const matchField = form.querySelector(matchSelector);
                
                if (matchField && field.value !== matchField.value) {
                    isValid = false;
                    field.classList.add('error');
                    
                    // Afficher un message d'erreur
                    let errorMessage = 'Les mots de passe ne correspondent pas';
                    
                    // Vérifier si un élément d'erreur existe déjà
                    let errorElement = field.nextElementSibling;
                    if (!errorElement || !errorElement.classList.contains('error-message')) {
                        errorElement = document.createElement('div');
                        errorElement.className = 'error-message';
                        field.parentNode.insertBefore(errorElement, field.nextSibling);
                    }
                    
                    errorElement.textContent = errorMessage;
                }
            });
            
            // Si le formulaire n'est pas valide, empêcher l'envoi
            if (!isValid) {
                e.preventDefault();
            }
        });
        
        // Nettoyer les erreurs lorsque l'utilisateur commence à saisir
        form.querySelectorAll('input, select, textarea').forEach(field => {
            field.addEventListener('input', function() {
                field.classList.remove('error');
                
                // Supprimer le message d'erreur s'il existe
                const errorElement = field.nextElementSibling;
                if (errorElement && errorElement.classList.contains('error-message')) {
                    errorElement.remove();
                }
            });
        });
    });
}

/**
 * Initialise le système de notifications
 */
function initializeNotifications() {
    // Chargement des notifications
    if (document.querySelector('#notifications-container')) {
        fetchNotifications();
        
        // Vérifier les nouvelles notifications toutes les 30 secondes
        setInterval(fetchNotifications, 30000);
    }
    
    // Gestion du bouton de notifications
    const notificationButton = document.querySelector('#notification-button');
    if (notificationButton) {
        notificationButton.addEventListener('click', function() {
            const notificationList = document.querySelector('#notification-list');
            notificationList.classList.toggle('active');
            
            // Marquer comme lues lorsqu'ouvert
            if (notificationList.classList.contains('active')) {
                markNotificationsAsRead();
            }
        });
    }
}

/**
 * Récupère les notifications de l'utilisateur connecté
 */
function fetchNotifications() {
    fetch('/api/notifications.php')
        .then(response => response.json())
        .then(data => {
            updateNotificationBadge(data.unread);
            updateNotificationList(data.notifications);
        })
        .catch(error => {
            console.error('Erreur lors du chargement des notifications:', error);
        });
}

/**
 * Met à jour le badge de notification avec le nombre de notifications non lues
 */
function updateNotificationBadge(unreadCount) {
    const badge = document.querySelector('#notification-badge');
    
    if (badge) {
        if (unreadCount > 0) {
            badge.textContent = unreadCount;
            badge.classList.add('active');
        } else {
            badge.textContent = '';
            badge.classList.remove('active');
        }
    }
}

/**
 * Met à jour la liste des notifications
 */
function updateNotificationList(notifications) {
    const notificationList = document.querySelector('#notification-list');
    
    if (notificationList) {
        // Vider la liste actuelle
        notificationList.innerHTML = '';
        
        if (notifications.length === 0) {
            const emptyMessage = document.createElement('div');
            emptyMessage.className = 'empty-notification';
            emptyMessage.textContent = 'Aucune notification';
            notificationList.appendChild(emptyMessage);
        } else {
            // Ajouter chaque notification
            notifications.forEach(notification => {
                const notificationItem = document.createElement('div');
                notificationItem.className = 'notification-item';
                
                if (!notification.is_read) {
                    notificationItem.classList.add('unread');
                }
                
                const content = document.createElement('div');
                content.className = 'notification-content';
                content.textContent = notification.content;
                
                const time = document.createElement('div');
                time.className = 'notification-time';
                time.textContent = formatTimeAgo(notification.created_at);
                
                notificationItem.appendChild(content);
                notificationItem.appendChild(time);
                
                // Ajouter un lien si présent
                if (notification.link) {
                    notificationItem.addEventListener('click', function() {
                        window.location.href = notification.link;
                    });
                }
                
                notificationList.appendChild(notificationItem);
            });
        }
    }
}

/**
 * Marque toutes les notifications comme lues
 */
function markNotificationsAsRead() {
    fetch('/api/notifications.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ action: 'mark_as_read' })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mettre à jour le badge
            updateNotificationBadge(0);
            
            // Mettre à jour la classe des éléments de notification
            document.querySelectorAll('.notification-item.unread').forEach(item => {
                item.classList.remove('unread');
            });
        }
    })
    .catch(error => {
        console.error('Erreur lors du marquage des notifications comme lues:', error);
    });
}

/**
 * Gestion du menu mobile
 */
function setupMobileMenu() {
    const menuToggle = document.querySelector('#mobile-menu-toggle');
    const mobileMenu = document.querySelector('#mobile-menu');
    
    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
            menuToggle.classList.toggle('active');
            document.body.classList.toggle('menu-open');
        });
        
        // Fermer le menu lorsqu'on clique sur un lien
        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', function() {
                mobileMenu.classList.remove('active');
                menuToggle.classList.remove('active');
                document.body.classList.remove('menu-open');
            });
        });
    }
}

/**
 * Configuration de l'autocomplétion pour la recherche de trajets
 */
function setupSearchAutocomplete() {
    const cityInputs = document.querySelectorAll('.city-autocomplete');
    
    cityInputs.forEach(input => {
        let autocompleteTimeoutId;
        let autocompleteList;
        
        input.addEventListener('input', function() {
            clearTimeout(autocompleteTimeoutId);
            
            // Supprimer la liste précédente
            if (autocompleteList) {
                autocompleteList.remove();
                autocompleteList = null;
            }
            
            if (this.value.length >= 2) {
                // Attendre 300ms avant de faire la requête
                autocompleteTimeoutId = setTimeout(() => {
                    fetchCities(this.value, this);
                }, 300);
            }
        });
        
        // Cliquer ailleurs ferme la liste d'autocomplétion
        document.addEventListener('click', function(e) {
            if (autocompleteList && !input.contains(e.target) && !autocompleteList.contains(e.target)) {
                autocompleteList.remove();
                autocompleteList = null;
            }
        });
        
        function fetchCities(query, inputElement) {
            fetch(`/api/api_trajets.php?action=autocomplete&query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    // Créer la liste d'autocomplétion
                    autocompleteList = document.createElement('div');
                    autocompleteList.className = 'autocomplete-list';
                    
                    // Positionner la liste sous l'input
                    const rect = inputElement.getBoundingClientRect();
                    autocompleteList.style.width = `${rect.width}px`;
                    autocompleteList.style.left = `${rect.left}px`;
                    autocompleteList.style.top = `${rect.bottom}px`;
                    
                    if (data.length === 0) {
                        const item = document.createElement('div');
                        item.className = 'autocomplete-item no-results';
                        item.textContent = 'Aucun résultat';
                        autocompleteList.appendChild(item);
                    } else {
                        data.forEach(city => {
                            const item = document.createElement('div');
                            item.className = 'autocomplete-item';
                            item.textContent = city;
                            
                            item.addEventListener('click', function() {
                                inputElement.value = city;
                                autocompleteList.remove();
                                autocompleteList = null;
                                
                                // Déclencher l'événement change pour que les écouteurs d'événements puissent réagir
                                const changeEvent = new Event('change', { bubbles: true });
                                inputElement.dispatchEvent(changeEvent);
                            });
                            
                            autocompleteList.appendChild(item);
                        });
                    }
                    
                    // Ajouter la liste au DOM
                    document.body.appendChild(autocompleteList);
                })
                .catch(error => {
                    console.error('Erreur lors de la recherche de villes:', error);
                });
        }
    });
}

/**
 * Configuration des filtres de trajets
 */
function setupTripFilters() {
    const filterForm = document.querySelector('#trip-filter-form');
    
    if (filterForm) {
        // Récupérer les filtres depuis l'URL
        const urlParams = new URLSearchParams(window.location.search);
        
        // Pré-remplir les filtres
        for (const [key, value] of urlParams.entries()) {
            const field = filterForm.querySelector(`[name="${key}"]`);
            if (field) {
                if (field.type === 'checkbox') {
                    field.checked = value === '1';
                } else {
                    field.value = value;
                }
            }
        }
        
        // Appliquer les filtres lors du changement
        filterForm.querySelectorAll('input, select').forEach(field => {
            field.addEventListener('change', function() {
                applyFilters();
            });
        });
        
        // Gérer le bouton de réinitialisation
        const resetButton = filterForm.querySelector('#reset-filters');
        if (resetButton) {
            resetButton.addEventListener('click', function(e) {
                e.preventDefault();
                resetFilters();
            });
        }
        
        // Filtrage des trajets
        function applyFilters() {
            const formData = new FormData(filterForm);
            const params = new URLSearchParams();
            
            for (const [key, value] of formData.entries()) {
                if (value) {
                    params.append(key, value);
                }
            }
            
            // Rediriger avec les nouveaux paramètres
            window.location.href = `${window.location.pathname}?${params.toString()}`;
        }
        
        // Réinitialiser les filtres
        function resetFilters() {
            filterForm.reset();
            window.location.href = window.location.pathname;
        }
    }
}

/**
 * Configuration des préférences utilisateur
 */
function setupUserPreferences() {
    const preferencesForm = document.querySelector('#user-preferences-form');
    
    if (preferencesForm) {
        preferencesForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(preferencesForm);
            
            // Conversion des valeurs pour les cases à cocher
            formData.forEach((value, key) => {
                if (preferencesForm.querySelector(`[name="${key}"][type="checkbox"]`)) {
                    formData.set(key, '1');
                }
            });
            
            // Ajouter les cases à cocher décochées
            preferencesForm.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
                if (!checkbox.checked && !formData.has(checkbox.name)) {
                    formData.append(checkbox.name, '0');
                }
            });
            
            // Envoyer les données
            fetch('/api/user_preferences.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Afficher un message de succès
                    showNotification('Vos préférences ont été mises à jour avec succès', 'success');
                } else {
                    showNotification('Erreur lors de la mise à jour des préférences', 'error');
                }
            })
            .catch(error => {
                console.error('Erreur lors de la mise à jour des préférences:', error);
                showNotification('Erreur lors de la mise à jour des préférences', 'error');
            });
        });
    }
}

/**
 * Configuration du téléchargement d'image de profil
 */
function setupProfileImageUpload() {
    const imageUpload = document.querySelector('#profile-image-upload');
    const imagePreview = document.querySelector('#profile-image-preview');
    
    if (imageUpload && imagePreview) {
        imageUpload.addEventListener('change', function() {
            const file = this.files[0];
            
            if (file) {
                // Vérifier le type de fichier
                if (!file.type.match('image.*')) {
                    showNotification('Veuillez sélectionner une image valide', 'error');
                    return;
                }
                
                // Vérifier la taille du fichier (max 2 Mo)
                if (file.size > 2 * 1024 * 1024) {
                    showNotification('L\'image ne doit pas dépasser 2 Mo', 'error');
                    return;
                }
                
                // Afficher l'aperçu
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    imagePreview.classList.add('active');
                };
                
                reader.readAsDataURL(file);
            }
        });
    }
}

/**
 * Affiche une notification temporaire
 */
function showNotification(message, type = 'info', duration = 3000) {
    // Vérifier si le conteneur existe
    let container = document.querySelector('#notification-toast-container');
    
    if (!container) {
        container = document.createElement('div');
        container.id = 'notification-toast-container';
        document.body.appendChild(container);
    }
    
    // Créer la notification
    const notification = document.createElement('div');
    notification.className = `notification-toast ${type}`;
    notification.textContent = message;
    
    // Ajouter la notification au conteneur
    container.appendChild(notification);
    
    // Afficher la notification après un bref délai
    setTimeout(() => {
        notification.classList.add('visible');
    }, 10);
    
    // Supprimer la notification après la durée spécifiée
    setTimeout(() => {
        notification.classList.remove('visible');
        
        // Supprimer l'élément après la fin de l'animation
        setTimeout(() => {
            notification.remove();
        }, 300);
    }, duration);
}

/**
 * Formate une date en format relatif (il y a X minutes, etc.)
 */
function formatTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) {
        return "À l'instant";
    }
    
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) {
        return `Il y a ${minutes} minute${minutes > 1 ? 's' : ''}`;
    }
    
    const hours = Math.floor(minutes / 60);
    if (hours < 24) {
        return `Il y a ${hours} heure${hours > 1 ? 's' : ''}`;
    }
    
    const days = Math.floor(hours / 24);
    if (days < 30) {
        return `Il y a ${days} jour${days > 1 ? 's' : ''}`;
    }
    
    const months = Math.floor(days / 30);
    if (months < 12) {
        return `Il y a ${months} mois`;
    }
    
    const years = Math.floor(months / 12);
    return `Il y a ${years} an${years > 1 ? 's' : ''}`;
}

/**
 * Fonction pour la pagination côté client
 */
function initializePagination(itemsSelector, itemsPerPage = 10) {
    const items = document.querySelectorAll(itemsSelector);
    const totalItems = items.length;
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    
    if (totalPages <= 1) {
        return;
    }
    
    let currentPage = 1;
    
    // Créer les éléments de pagination
    const paginationContainer = document.createElement('div');
    paginationContainer.className = 'pagination';
    
    // Bouton précédent
    const prevButton = document.createElement('button');
    prevButton.className = 'pagination-prev';
    prevButton.textContent = 'Précédent';
    prevButton.disabled = true;
    paginationContainer.appendChild(prevButton);
    
    // Numéros de page
    for (let i = 1; i <= totalPages; i++) {
        const pageButton = document.createElement('button');
        pageButton.className = 'pagination-page';
        pageButton.textContent = i;
        
        if (i === 1) {
            pageButton.classList.add('active');
        }
        
        pageButton.addEventListener('click', () => {
            changePage(i);
        });
        
        paginationContainer.appendChild(pageButton);
    }
    
    // Bouton suivant
    const nextButton = document.createElement('button');
    nextButton.className = 'pagination-next';
    nextButton.textContent = 'Suivant';
    paginationContainer.appendChild(nextButton);
    
    // Ajouter la pagination après les éléments
    const parent = items[0].parentNode;
    parent.after(paginationContainer);
    
    // Initialiser la première page
    changePage(1);
    
    // Gestionnaire d'événement pour les boutons précédent/suivant
    prevButton.addEventListener('click', () => {
        if (currentPage > 1) {
            changePage(currentPage - 1);
        }
    });
    
    nextButton.addEventListener('click', () => {
        if (currentPage < totalPages) {
            changePage(currentPage + 1);
        }
    });
    
    // Fonction pour changer de page
    function changePage(page) {
        currentPage = page;
        
        // Masquer tous les éléments
        items.forEach(item => {
            item.style.display = 'none';
        });
        
        // Afficher les éléments de la page actuelle
        const startIndex = (page - 1) * itemsPerPage;
        const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
        
        for (let i = startIndex; i < endIndex; i++) {
            items[i].style.display = '';
        }
        
        // Mettre à jour les boutons de pagination
        document.querySelectorAll('.pagination-page').forEach((button, index) => {
            button.classList.toggle('active', index + 1 === page);
        });
        
        // Mettre à jour les boutons précédent/suivant
        prevButton.disabled = (page === 1);
        nextButton.disabled = (page === totalPages);
        
        // Faire défiler vers le haut si nécessaire
        window.scrollTo({
            top: parent.offsetTop - 50,
            behavior: 'smooth'
        });
    }
}

/**
 * Fonction pour activer la carte dans les détails de trajet
 */
function initializeMap(containerId, startLocation, endLocation) {
    const mapContainer = document.getElementById(containerId);
    
    if (!mapContainer) {
        return;
    }
    
    // Si on utilise l'API Leaflet (gratuite et open source)
    if (typeof L !== 'undefined') {
        const map = L.map(containerId).setView([46.603354, 1.888334], 6); // Centrer sur la France
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);
        
        // Fonction pour géocoder les adresses
        function geocodeAddress(address, callback) {
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        callback([parseFloat(data[0].lat), parseFloat(data[0].lon)]);
                    }
                })
                .catch(error => {
                    console.error('Erreur de géocodage:', error);
                });
        }
        
        // Géocoder et ajouter les marqueurs
        geocodeAddress(startLocation, startCoords => {
            const startMarker = L.marker(startCoords).addTo(map);
            startMarker.bindPopup(`<b>Départ:</b> ${startLocation}`);
            
            geocodeAddress(endLocation, endCoords => {
                const endMarker = L.marker(endCoords).addTo(map);
                endMarker.bindPopup(`<b>Arrivée:</b> ${endLocation}`);
                
                // Tracer une ligne entre les deux points
                const routeLine = L.polyline([startCoords, endCoords], {color: '#4a89dc'}).addTo(map);
                
                // Ajuster la vue pour montrer les deux points
                const bounds = L.latLngBounds([startCoords, endCoords]);
                map.fitBounds(bounds, { padding: [50, 50] });
            });
        });
    }
}

/**
 * Gestion des réservations de trajets
 */
function setupReservationHandlers() {
    // Formulaire de réservation
    const reservationForm = document.getElementById('reservation-form');
    
    if (reservationForm) {
        reservationForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const tripId = formData.get('trip_id');
            const seats = formData.get('seats');
            
            fetch('/api/api_trajets.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'reserve',
                    trip_id: tripId,
                    seats: seats
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Réservation effectuée avec succès!', 'success');
                    
                    // Rediriger vers la page des réservations après 2 secondes
                    setTimeout(() => {
                        window.location.href = '/pages/mes_reservations.php';
                    }, 2000);
                } else {
                    showNotification(data.message || 'Erreur lors de la réservation', 'error');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                showNotification('Une erreur est survenue', 'error');
            });
        });
    }
    
    // Boutons d'annulation de réservation
    document.querySelectorAll('.cancel-reservation-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const reservationId = this.getAttribute('data-reservation-id');
            
            if (confirm('Êtes-vous sûr de vouloir annuler cette réservation?')) {
                fetch('/api/api_trajets.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'cancel_reservation',
                        reservation_id: reservationId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Réservation annulée avec succès', 'success');
                        
                        // Supprimer l'élément de réservation de la page
                        const reservationElement = button.closest('.reservation-item');
                        if (reservationElement) {
                            reservationElement.style.opacity = '0';
                            setTimeout(() => {
                                reservationElement.remove();
                                
                                // Si plus de réservations, afficher un message
                                const reservations = document.querySelectorAll('.reservation-item');
                                if (reservations.length === 0) {
                                    const emptyMessage = document.createElement('div');
                                    emptyMessage.className = 'empty-list';
                                    emptyMessage.textContent = 'Vous n\'avez aucune réservation';
                                    
                                    const container = document.querySelector('.reservations-list') || document.querySelector('.main-content');
                                    if (container) {
                                        container.appendChild(emptyMessage);
                                    }
                                }
                            }, 300);
                        }
                    } else {
                        showNotification(data.message || 'Erreur lors de l\'annulation', 'error');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showNotification('Une erreur est survenue', 'error');
                });
            }
        });
    });
}

/**
 * Gestion des trajets publiés par l'utilisateur
 */
function setupTripManagement() {
    // Boutons de suppression de trajet
    document.querySelectorAll('.delete-trip-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const tripId = this.getAttribute('data-trip-id');
            
            if (confirm('Êtes-vous sûr de vouloir supprimer ce trajet? Cette action est irréversible.')) {
                fetch('/api/api_trajets.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: 'delete_trip',
                        trip_id: tripId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification('Trajet supprimé avec succès', 'success');
                        
                        // Supprimer l'élément de trajet de la page
                        const tripElement = button.closest('.trip-item');
                        if (tripElement) {
                            tripElement.style.opacity = '0';
                            setTimeout(() => {
                                tripElement.remove();
                                
                                // Si plus de trajets, afficher un message
                                const trips = document.querySelectorAll('.trip-item');
                                if (trips.length === 0) {
                                    const emptyMessage = document.createElement('div');
                                    emptyMessage.className = 'empty-list';
                                    emptyMessage.textContent = 'Vous n\'avez publié aucun trajet';
                                    
                                    const container = document.querySelector('.trips-list') || document.querySelector('.main-content');
                                    if (container) {
                                        container.appendChild(emptyMessage);
                                    }
                                }
                            }, 300);
                        }
                    } else {
                        showNotification(data.message || 'Erreur lors de la suppression', 'error');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showNotification('Une erreur est survenue', 'error');
                });
            }
        });
    });
    
    // Boutons de modification du statut d'un trajet
    document.querySelectorAll('.toggle-trip-status').forEach(button => {
        button.addEventListener('click', function() {
            const tripId = this.getAttribute('data-trip-id');
            const currentStatus = this.getAttribute('data-current-status');
            const newStatus = currentStatus === '1' ? '0' : '1'; // Inverser le statut
            
            fetch('/api/api_trajets.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'update_trip_status',
                    trip_id: tripId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Mettre à jour le bouton
                    this.setAttribute('data-current-status', newStatus);
                    
                    if (newStatus === '1') {
                        this.textContent = 'Désactiver';
                        this.classList.replace('btn-success', 'btn-danger');
                        showNotification('Trajet activé avec succès', 'success');
                    } else {
                        this.textContent = 'Activer';
                        this.classList.replace('btn-danger', 'btn-success');
                        showNotification('Trajet désactivé avec succès', 'success');
                    }
                    
                    // Mettre à jour l'indicateur de statut si présent
                    const statusIndicator = button.closest('.trip-item').querySelector('.status-indicator');
                    if (statusIndicator) {
                        if (newStatus === '1') {
                            statusIndicator.className = 'status-indicator active';
                            statusIndicator.textContent = 'Actif';
                        } else {
                            statusIndicator.className = 'status-indicator inactive';
                            statusIndicator.textContent = 'Inactif';
                        }
                    }
                } else {
                    showNotification(data.message || 'Erreur lors de la mise à jour du statut', 'error');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                showNotification('Une erreur est survenue', 'error');
            });
        });
    });
}

/**
 * Fonction pour gérer les graphiques dans la section admin/statistiques
 */
function initializeStatisticsCharts() {
    // Vérifier si la page de statistiques est chargée
    const statsPage = document.getElementById('admin-statistics');
    if (!statsPage) return;
    
    // Vérifier si Chart.js est disponible
    if (typeof Chart === 'undefined') {
        console.error('Chart.js n\'est pas chargé');
        return;
    }
    
    // Charger les données des statistiques
    fetch('/api/admin_stats.php')
        .then(response => response.json())
        .then(data => {
            // Créer le graphique des trajets par mois
            if (document.getElementById('trips-chart')) {
                const tripsChart = new Chart(document.getElementById('trips-chart'), {
                    type: 'bar',
                    data: {
                        labels: data.trips_by_month.labels,
                        datasets: [{
                            label: 'Nombre de trajets',
                            data: data.trips_by_month.data,
                            backgroundColor: '#4a89dc',
                            borderColor: '#3973c5',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
                    }
                });
            }
            
            // Créer le graphique des réservations par mois
            if (document.getElementById('reservations-chart')) {
                const reservationsChart = new Chart(document.getElementById('reservations-chart'), {
                    type: 'line',
                    data: {
                        labels: data.reservations_by_month.labels,
                        datasets: [{
                            label: 'Nombre de réservations',
                            data: data.reservations_by_month.data,
                            backgroundColor: 'rgba(75, 192, 192, 0.2)',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 2,
                            tension: 0.3
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
                    }
                });
            }
            
            // Créer le graphique des utilisateurs par rôle
            if (document.getElementById('users-chart')) {
                const usersChart = new Chart(document.getElementById('users-chart'), {
                    type: 'pie',
                    data: {
                        labels: data.users_by_role.labels,
                        datasets: [{
                            data: data.users_by_role.data,
                            backgroundColor: [
                                '#FF6384',
                                '#36A2EB',
                                '#FFCE56',
                                '#4BC0C0'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom'
                            }
                        }
                    }
                });
            }
            
            // Créer le graphique des destinations populaires
            if (document.getElementById('destinations-chart')) {
                const destinationsChart = new Chart(document.getElementById('destinations-chart'), {
                    type: 'horizontalBar',
                    data: {
                        labels: data.popular_destinations.labels,
                        datasets: [{
                            label: 'Nombre de trajets',
                            data: data.popular_destinations.data,
                            backgroundColor: '#5cb85c',
                            borderColor: '#4cae4c',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: {
                                    precision: 0
                                }
                            }
                        }
                    }
                });
            }
        })
        .catch(error => {
            console.error('Erreur lors du chargement des statistiques:', error);
            showNotification('Impossible de charger les statistiques', 'error');
        });
}

/**
 * Gestion de la notation des utilisateurs
 */
function setupUserRating() {
    const ratingForm = document.getElementById('rating-form');
    const ratingStars = document.querySelectorAll('.rating-star');
    
    if (ratingForm && ratingStars.length > 0) {
        let selectedRating = 0;
        
        // Gestion du survol et du clic sur les étoiles
        ratingStars.forEach(star => {
            const ratingValue = parseInt(star.getAttribute('data-rating'));
            
            star.addEventListener('mouseover', () => {
                // Mettre à jour l'affichage au survol
                ratingStars.forEach(s => {
                    const value = parseInt(s.getAttribute('data-rating'));
                    if (value <= ratingValue) {
                        s.classList.add('hover');
                    } else {
                        s.classList.remove('hover');
                    }
                });
            });
            
            star.addEventListener('mouseout', () => {
                // Restaurer l'affichage après le survol
                ratingStars.forEach(s => {
                    s.classList.remove('hover');
                    
                    const value = parseInt(s.getAttribute('data-rating'));
                    if (value <= selectedRating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
            
            star.addEventListener('click', () => {
                selectedRating = ratingValue;
                
                // Mettre à jour le champ caché avec la valeur sélectionnée
                ratingForm.querySelector('input[name="rating"]').value = selectedRating;
                
                // Mettre à jour l'affichage des étoiles
                ratingStars.forEach(s => {
                    const value = parseInt(s.getAttribute('data-rating'));
                    if (value <= selectedRating) {
                        s.classList.add('active');
                    } else {
                        s.classList.remove('active');
                    }
                });
            });
        });
        
        // Soumission du formulaire
        ratingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (selectedRating === 0) {
                showNotification('Veuillez sélectionner une note', 'error');
                return;
            }
            
            const formData = new FormData(this);
            
            fetch('/api/user_rating.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Votre évaluation a été enregistrée', 'success');
                    
                    // Fermer la modale si présente
                    const modal = document.querySelector('.modal.active');
                    if (modal) {
                        modal.classList.remove('active');
                        document.body.classList.remove('modal-open');
                    }
                } else {
                    showNotification(data.message || 'Erreur lors de l\'enregistrement de l\'évaluation', 'error');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                showNotification('Une erreur est survenue', 'error');
            });
        });
    }
}

// Initialiser les fonctions supplémentaires au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    setupReservationHandlers();
    setupTripManagement();
    initializeStatisticsCharts();
    setupUserRating();
    
    // Initialiser la pagination pour les listes
    if (document.querySelector('.trips-list .trip-item')) {
        initializePagination('.trips-list .trip-item', 5);
    }
    
    if (document.querySelector('.reservations-list .reservation-item')) {
        initializePagination('.reservations-list .reservation-item', 5);
    }
    
    // Initialiser la carte pour les détails de trajet
    const mapContainer = document.getElementById('trip-map');
    if (mapContainer) {
        const startLocation = mapContainer.getAttribute('data-start');
        const endLocation = mapContainer.getAttribute('data-end');
        if (startLocation && endLocation) {
            initializeMap('trip-map', startLocation, endLocation);
        }
    }
});
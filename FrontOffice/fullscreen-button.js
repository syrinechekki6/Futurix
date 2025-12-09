/**
 * Script réutilisable pour le bouton plein écran
 * À inclure dans toutes les pages
 */

(function() {
    'use strict';
    
    // Créer le bouton plein écran
    function createFullscreenButton() {
        // Vérifier si le bouton existe déjà
        if (document.getElementById('fullscreenBtn')) {
            return;
        }
        
        const btn = document.createElement('button');
        btn.id = 'fullscreenBtn';
        btn.className = 'fullscreen-btn';
        btn.title = 'Plein écran';
        btn.innerHTML = '<i class="fa fa-expand"></i>';
        btn.onclick = toggleFullscreen;
        
        document.body.appendChild(btn);
        
        // Ajuster la position selon la présence du bouton de musique
        adjustFullscreenButtonPosition();
    }
    
    // Ajuster la position du bouton plein écran selon la présence du bouton de musique
    function adjustFullscreenButtonPosition() {
        const fullscreenBtn = document.getElementById('fullscreenBtn');
        if (!fullscreenBtn) return;
        
        // Attendre un peu pour que le bouton de musique soit créé
        setTimeout(() => {
            const musicBtn = document.getElementById('music-open-btn');
            if (musicBtn) {
                // Si le bouton de musique existe, positionner à gauche (90px depuis la droite)
                fullscreenBtn.style.right = '90px';
            } else {
                // Sinon, positionner à droite (20px depuis la droite)
                fullscreenBtn.style.right = '20px';
            }
        }, 500);
        
        // Vérifier aussi après un délai plus long
        setTimeout(() => {
            const musicBtn = document.getElementById('music-open-btn');
            if (musicBtn && fullscreenBtn.style.right !== '90px') {
                fullscreenBtn.style.right = '90px';
            }
        }, 1000);
    }
    
    // Fonctionnalité plein écran
    function toggleFullscreen() {
        const btn = document.getElementById('fullscreenBtn');
        if (!btn) return;
        
        const icon = btn.querySelector('i');
        
        if (!document.fullscreenElement && !document.webkitFullscreenElement && 
            !document.mozFullScreenElement && !document.msFullscreenElement) {
            // Entrer en plein écran
            if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            } else if (document.documentElement.webkitRequestFullscreen) {
                document.documentElement.webkitRequestFullscreen();
            } else if (document.documentElement.mozRequestFullScreen) {
                document.documentElement.mozRequestFullScreen();
            } else if (document.documentElement.msRequestFullscreen) {
                document.documentElement.msRequestFullscreen();
            }
            if (icon) {
                icon.classList.remove('fa-expand');
                icon.classList.add('fa-compress');
            }
            btn.title = 'Sortir du plein écran';
        } else {
            // Sortir du plein écran
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            } else if (document.mozCancelFullScreen) {
                document.mozCancelFullScreen();
            } else if (document.msExitFullscreen) {
                document.msExitFullscreen();
            }
            if (icon) {
                icon.classList.remove('fa-compress');
                icon.classList.add('fa-expand');
            }
            btn.title = 'Plein écran';
        }
    }
    
    // Mettre à jour l'icône selon l'état du plein écran
    function updateFullscreenIcon() {
        const btn = document.getElementById('fullscreenBtn');
        if (!btn) return;
        
        const icon = btn.querySelector('i');
        const isFullscreen = !!(document.fullscreenElement || document.webkitFullscreenElement || 
                               document.mozFullScreenElement || document.msFullscreenElement);
        
        if (icon) {
            if (isFullscreen) {
                icon.classList.remove('fa-expand');
                icon.classList.add('fa-compress');
                btn.title = 'Sortir du plein écran';
            } else {
                icon.classList.remove('fa-compress');
                icon.classList.add('fa-expand');
                btn.title = 'Plein écran';
            }
        }
    }
    
    // Écouter les changements de plein écran
    document.addEventListener('fullscreenchange', updateFullscreenIcon);
    document.addEventListener('webkitfullscreenchange', updateFullscreenIcon);
    document.addEventListener('mozfullscreenchange', updateFullscreenIcon);
    document.addEventListener('MSFullscreenChange', updateFullscreenIcon);
    
    // Créer le bouton au chargement
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            createFullscreenButton();
            
            // Observer les changements du DOM pour détecter l'ajout du bouton de musique
            if (typeof MutationObserver !== 'undefined') {
                const observer = new MutationObserver(function() {
                    adjustFullscreenButtonPosition();
                });
                
                observer.observe(document.body, {
                    childList: true,
                    subtree: true
                });
            }
        });
    } else {
        createFullscreenButton();
        
        // Observer les changements du DOM
        if (typeof MutationObserver !== 'undefined') {
            const observer = new MutationObserver(function() {
                adjustFullscreenButtonPosition();
            });
            
            observer.observe(document.body, {
                childList: true,
                subtree: true
            });
        }
    }
    
    // Exposer la fonction globalement pour compatibilité
    window.toggleFullscreen = toggleFullscreen;
})();


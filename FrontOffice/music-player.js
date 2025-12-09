/**
 * Music Player Component
 * Provides background music with 3 track selection, volume control, and click sound effects
 */

class MusicPlayer {
    constructor() {
        this.backgroundMusic = null;
        this.clickSound = null;
        this.isPlaying = false;
        this.currentTrack = 0; // Toujours commencer avec track1 (index 0)
        this.volume = 0.5; // Default volume 50%
        this.clickVolume = 0.3; // Click sound volume
        this.isMuted = false; // État du mute
        
        // Music tracks - Placez vos fichiers dans le dossier audio/
        this.tracks = [
            {
                name: "track1",
                url: "audio/track1.mp3" // Remplacez par votre fichier audio
            },
            {
                name: "track2",
                url: "audio/track2.mp3" // Remplacez par votre fichier audio
            },
            {
                name: "track3",
                url: "audio/track3.mp3" // Remplacez par votre fichier audio
            }
        ];
        
        // Click sound - Placez votre fichier dans le dossier audio/
        this.clickSoundUrl = "audio/click-sound.mp3"; // Son de clic court (0.1-0.5 secondes)
        
        this.init();
    }
    
    init() {
        // Load saved preferences from localStorage
        this.loadPreferences();
        
        // Initialize audio elements FIRST (before creating UI)
        this.initAudio();
        
        // Create music player UI
        this.createPlayerUI();
        
        // Attach click sound to all buttons
        this.attachClickSounds();
        
        // Update UI
        this.updateUI();
        
        // Démarrer automatiquement avec track1 au début - IMMÉDIATEMENT (pas de délai)
        // Toujours démarrer avec track1 au début
        this.currentTrack = 0; // track1
        
        // FORCER le démarrage automatique - ne pas vérifier savedPlaying ici
        // On veut toujours démarrer automatiquement sauf si l'utilisateur a explicitement mis en pause
        const savedPlaying = localStorage.getItem('musicPlaying');
        if (savedPlaying !== 'false') {
            // Si ce n'est pas explicitement en pause, démarrer automatiquement
            this.isPlaying = true;
            console.log('🎵 Forcer le démarrage automatique de track1');
        }
        
        // Essayer de démarrer IMMÉDIATEMENT, plusieurs fois si nécessaire
        console.log('🚀 Démarrage automatique de track1 (immédiat)...');
        this.startCurrentTrack();
        
        // Essayer aussi avec requestAnimationFrame pour être sûr
        requestAnimationFrame(() => {
            if (savedPlaying !== 'false' && (!this.isPlaying || (this.backgroundMusic && this.backgroundMusic.paused))) {
                console.log('🔄 Nouvelle tentative de démarrage...');
                this.isPlaying = true;
                this.startCurrentTrack();
            }
        });
        
        // Essayer encore après un court délai (pour contourner les restrictions d'autoplay)
        setTimeout(() => {
            if (savedPlaying !== 'false' && (!this.isPlaying || (this.backgroundMusic && this.backgroundMusic.paused))) {
                console.log('🔄 Tentative finale de démarrage automatique...');
                this.isPlaying = true;
                this.startCurrentTrack();
            }
        }, 100);
        
        // Essayer une dernière fois après 500ms
        setTimeout(() => {
            if (savedPlaying !== 'false' && (!this.isPlaying || (this.backgroundMusic && this.backgroundMusic.paused))) {
                console.log('🔄 Dernière tentative de démarrage automatique...');
                this.isPlaying = true;
                this.startCurrentTrack();
            }
        }, 500);
        
        // Écouter les changements depuis d'autres onglets/pages
        this.setupSyncListener();
    }
    
    loadPreferences() {
        const savedVolume = localStorage.getItem('musicVolume');
        const savedPlaying = localStorage.getItem('musicPlaying');
        const savedMuted = localStorage.getItem('musicMuted');
        const savedTrack = localStorage.getItem('currentTrack');
        
        // Charger les préférences sauvegardées, sinon utiliser les valeurs par défaut
        if (savedVolume !== null) {
            this.volume = parseFloat(savedVolume);
        }
        // Ne pas charger savedPlaying ici - on veut toujours démarrer automatiquement au premier chargement
        // if (savedPlaying === 'true') {
        //     this.isPlaying = true;
        // }
        if (savedMuted === 'true') {
            this.isMuted = true;
        }
        // Toujours commencer avec track1 au début (première visite)
        // Si une piste est sauvegardée, elle sera utilisée après le premier chargement
        if (savedTrack !== null && savedPlaying !== null) {
            // Si l'utilisateur a déjà utilisé le lecteur, utiliser sa préférence
            this.currentTrack = parseInt(savedTrack);
        } else {
            // Au premier chargement, toujours utiliser track1 (index 0)
            this.currentTrack = 0;
        }
    }
    
    savePreferences() {
        // Sauvegarder la position actuelle de la musique
        if (this.backgroundMusic && !isNaN(this.backgroundMusic.currentTime)) {
            localStorage.setItem('musicCurrentTime', this.backgroundMusic.currentTime.toString());
            localStorage.setItem('musicLastTimeUpdate', Date.now().toString());
        }
        
        localStorage.setItem('musicVolume', this.volume);
        localStorage.setItem('musicPlaying', this.isPlaying);
        localStorage.setItem('musicMuted', this.isMuted);
        localStorage.setItem('currentTrack', this.currentTrack);
        localStorage.setItem('musicLastUpdate', Date.now().toString());
        
        // Déclencher un événement personnalisé pour synchroniser les autres onglets
        window.dispatchEvent(new CustomEvent('musicPlayerUpdate', {
            detail: {
                volume: this.volume,
                isPlaying: this.isPlaying,
                isMuted: this.isMuted,
                currentTrack: this.currentTrack,
                currentTime: this.backgroundMusic ? this.backgroundMusic.currentTime : 0
            }
        }));
    }
    
    createPlayerUI() {
        // Create music player container
        const playerContainer = document.createElement('div');
        playerContainer.id = 'music-player-container';
        playerContainer.innerHTML = `
            <div id="music-player">
                <div class="music-player-header">
                    <button id="music-toggle-btn" class="music-btn" title="Play/Pause">
                        <span id="play-pause-icon">▶</span>
                    </button>
                </div>
                
                <div class="music-player-controls">
                    <div class="track-selector">
                        <label>Liste des musiques :</label>
                        <select id="track-select">
                            ${this.tracks.map((track, index) => 
                                `<option value="${index}">${track.name}</option>`
                            ).join('')}
                        </select>
                    </div>
                    
                    <div class="volume-control">
                        <label>
                            <button id="volume-mute-btn" class="volume-icon-btn" title="Mettre le son à 0%">🔊</button>
                            <span id="volume-value">${Math.round(this.volume * 100)}%</span>
                        </label>
                        <input type="range" id="volume-slider" min="0" max="100" value="${this.volume * 100}" step="1">
                    </div>
                </div>
                
                <div class="music-player-footer">
                    <button id="music-close-btn" class="music-btn-small" title="Réduire">−</button>
                </div>
            </div>
            
            <button id="music-open-btn" class="music-toggle-button" title="Ouvrir le lecteur de musique">
                <span class="music-icon-small">♪</span>
            </button>
        `;
        
        document.body.appendChild(playerContainer);
        
        // Add event listeners
        document.getElementById('music-toggle-btn').addEventListener('click', () => this.togglePlayPause());
        document.getElementById('track-select').addEventListener('change', (e) => this.changeTrack(parseInt(e.target.value)));
        document.getElementById('volume-slider').addEventListener('input', (e) => this.setVolume(e.target.value / 100));
        document.getElementById('volume-mute-btn').addEventListener('click', () => this.muteVolume());
        document.getElementById('music-close-btn').addEventListener('click', () => this.togglePlayer());
        document.getElementById('music-open-btn').addEventListener('click', () => this.togglePlayer());
        
        // Cacher le lecteur par défaut, montrer seulement le bouton
        const player = document.getElementById('music-player');
        if (player) {
            player.classList.add('collapsed');
        }
        
        // Fermer le lecteur quand on clique sur la page (en dehors du lecteur)
        document.addEventListener('click', (e) => {
            const playerContainer = document.getElementById('music-player-container');
            const musicPlayer = document.getElementById('music-player');
            const openBtn = document.getElementById('music-open-btn');
            
            // Si le lecteur est ouvert (pas collapsed) et qu'on clique en dehors
            if (playerContainer && musicPlayer && openBtn && !musicPlayer.classList.contains('collapsed')) {
                // Vérifier si le clic est en dehors du lecteur et du bouton d'ouverture
                const clickedInsidePlayer = playerContainer.contains(e.target);
                const clickedOnOpenBtn = openBtn.contains(e.target);
                
                if (!clickedInsidePlayer && !clickedOnOpenBtn) {
                    // Fermer le lecteur
                    this.togglePlayer();
                }
            }
        });
    }
    
    initAudio() {
        console.log('🎵 Initialisation de l\'audio...');
        
        // Create background music audio element
        this.backgroundMusic = new Audio();
        this.backgroundMusic.loop = true;
        this.backgroundMusic.volume = this.isMuted ? 0 : this.volume;
        this.backgroundMusic.preload = 'auto';
        // Essayer de charger immédiatement
        this.backgroundMusic.load();
        
        // Handle audio errors
        this.backgroundMusic.addEventListener('error', (e) => {
            console.error('❌ Erreur audio:', e);
            console.error('Code d\'erreur:', this.backgroundMusic.error?.code);
            console.error('Message:', this.backgroundMusic.error?.message);
        });
        
        // Handle when music ends (shouldn't happen with loop, but just in case)
        this.backgroundMusic.addEventListener('ended', () => {
            this.backgroundMusic.currentTime = 0;
            this.backgroundMusic.play();
        });
        
        // Create click sound audio element
        this.clickSound = new Audio();
        this.clickSound.volume = this.clickVolume;
        this.clickSound.src = this.clickSoundUrl;
        this.clickSound.preload = 'auto';
        
        // Preload click sound
        this.clickSound.load();
        
        console.log('✅ Audio initialisé');
    }
    
    startCurrentTrack() {
        if (!this.backgroundMusic) {
            console.error('❌ Audio not initialized yet');
            return;
        }
        
        // Utiliser la piste sauvegardée ou track1 par défaut
        if (this.currentTrack < 0 || this.currentTrack >= this.tracks.length) {
            this.currentTrack = 0;
        }
        
        const trackUrl = this.tracks[this.currentTrack].url;
        console.log('🎵 Chargement de la piste:', trackUrl, '(Index:', this.currentTrack + ')');
        
        // Ne changer la source que si elle est différente
        const currentSrc = this.backgroundMusic.src;
        if (!currentSrc || !currentSrc.includes(trackUrl)) {
            this.backgroundMusic.src = trackUrl;
        }
        
        // Gérer les erreurs de chargement
        const errorHandler = (e) => {
            console.error('❌ Erreur de chargement de la musique:', e);
            console.error('URL essayée:', trackUrl);
            console.error('Vérifiez que le fichier existe dans:', trackUrl);
            alert('Impossible de charger la musique.\nVérifiez que le fichier audio/track1.mp3 existe.');
        };
        
        this.backgroundMusic.addEventListener('error', errorHandler, { once: true });
        
        // Charger le fichier
        this.backgroundMusic.load();
        
        // Restaurer la position sauvegardée INSTANTANÉMENT
        const restorePosition = () => {
            const savedTime = localStorage.getItem('musicCurrentTime');
            const lastTimeUpdate = localStorage.getItem('musicLastTimeUpdate');
            
            if (savedTime && lastTimeUpdate) {
                const savedTimeValue = parseFloat(savedTime);
                const timeSinceUpdate = (Date.now() - parseInt(lastTimeUpdate)) / 1000; // en secondes
                
                // Calculer la nouvelle position (position sauvegardée + temps écoulé)
                let newTime = savedTimeValue;
                if (timeSinceUpdate > 0.05) { // Si plus de 50ms se sont écoulés
                    newTime = savedTimeValue + timeSinceUpdate;
                }
                
                // Ne pas dépasser la durée de la musique
                if (!isNaN(this.backgroundMusic.duration) && newTime < this.backgroundMusic.duration) {
                    this.backgroundMusic.currentTime = newTime;
                    console.log('⏱️ Position restaurée instantanément:', newTime.toFixed(2), 'secondes');
                } else if (!isNaN(this.backgroundMusic.duration)) {
                    this.backgroundMusic.currentTime = savedTimeValue;
                    console.log('⏱️ Position restaurée:', savedTimeValue.toFixed(2), 'secondes');
                }
            }
        };
        
        // Fonction pour démarrer la musique INSTANTANÉMENT
        const tryPlay = () => {
            // Vérifier l'état sauvegardé
            const savedPlaying = localStorage.getItem('musicPlaying');
            
            // Si l'utilisateur a explicitement mis en pause (savedPlaying === 'false'), ne pas démarrer
            if (savedPlaying === 'false' && this.backgroundMusic.paused) {
                console.log('⏸️ Musique en pause (état sauvegardé)');
                this.isPlaying = false;
                this.updateUI();
                restorePosition(); // Restaurer quand même la position
                return;
            }
            
            // TOUJOURS démarrer automatiquement (sauf si explicitement en pause)
            // FORCER le démarrage dans TOUS les autres cas
            console.log('🎵 Démarrage automatique de track1 (FORCÉ)');
            this.isPlaying = true;
            
            // Sauvegarder l'état comme "en cours" pour éviter les problèmes futurs
            if (savedPlaying !== 'true') {
                localStorage.setItem('musicPlaying', 'true');
            }
            
            // Si la musique est déjà en cours et qu'on est sur la même piste, juste restaurer la position
            const currentSrc = this.backgroundMusic.src;
            if (!this.backgroundMusic.paused && currentSrc && currentSrc.includes(trackUrl) && this.isPlaying) {
                console.log('⏭️ Musique déjà en cours, restauration position uniquement');
                restorePosition();
                return;
            }
            
            console.log('▶️ Démarrage immédiat de la musique...');
            this.isPlaying = true;
            
            // Restaurer la position AVANT de jouer
            restorePosition();
            
            // Essayer de jouer immédiatement - plusieurs tentatives si nécessaire
            const attemptPlay = (attempt = 1) => {
                // S'assurer que isPlaying est true
                this.isPlaying = true;
                
                const playPromise = this.backgroundMusic.play();
                
                if (playPromise !== undefined) {
                    playPromise.then(() => {
                        console.log('✅ Musique démarrée automatiquement !');
                        // Restaurer la position après le démarrage
                        restorePosition();
                        this.updateUI();
                        this.savePreferences();
                        this.startPositionSync();
                    }).catch(e => {
                        console.warn(`⚠️ Tentative ${attempt} échouée (${e.message})`);
                        
                        // Si c'est une erreur d'autoplay, essayer de contourner avec un événement utilisateur
                        if ((e.name === 'NotAllowedError' || e.message.includes('play') || e.message.includes('user gesture')) && attempt === 1) {
                            // Attendre une interaction utilisateur et réessayer automatiquement
                            const retryOnInteraction = () => {
                                console.log('🔄 Nouvelle tentative après interaction utilisateur...');
                                this.isPlaying = true;
                                this.backgroundMusic.play().then(() => {
                                    console.log('✅ Musique démarrée après interaction !');
                                    restorePosition();
                                    this.updateUI();
                                    this.savePreferences();
                                    this.startPositionSync();
                                }).catch(err => {
                                    console.warn('⚠️ Échec même après interaction:', err);
                                });
                                // Retirer l'écouteur après utilisation
                                document.removeEventListener('click', retryOnInteraction);
                                document.removeEventListener('touchstart', retryOnInteraction);
                                document.removeEventListener('mousedown', retryOnInteraction);
                                document.removeEventListener('mousemove', retryOnInteraction);
                            };
                            
                            // Écouter la prochaine interaction utilisateur (même un mouvement de souris)
                            document.addEventListener('click', retryOnInteraction, { once: true, passive: true });
                            document.addEventListener('touchstart', retryOnInteraction, { once: true, passive: true });
                            document.addEventListener('mousedown', retryOnInteraction, { once: true, passive: true });
                            document.addEventListener('mousemove', retryOnInteraction, { once: true, passive: true });
                        }
                        
                        // Essayer plusieurs fois avec des délais courts
                        if (attempt < 15) {
                            setTimeout(() => {
                                attemptPlay(attempt + 1);
                            }, 150 * attempt); // Délai progressif : 150ms, 300ms, 450ms, etc.
                        } else {
                            console.warn('⚠️ Impossible de démarrer automatiquement après 15 tentatives');
                            // Même si l'autoplay est bloqué, on garde l'état comme "en cours"
                            this.isPlaying = true;
                            this.updateUI();
                            this.savePreferences();
                        }
                    });
                } else {
                    // Fallback pour les anciens navigateurs
                    try {
                        this.backgroundMusic.play();
                        restorePosition();
                        this.updateUI();
                        this.savePreferences();
                        this.startPositionSync();
                    } catch (err) {
                        console.warn('⚠️ Erreur lors du démarrage:', err);
                        this.isPlaying = true;
                        this.updateUI();
                    }
                }
            };
            
            attemptPlay(1);
        };
        
        // Restaurer la position après le chargement des métadonnées
        this.backgroundMusic.addEventListener('loadedmetadata', () => {
            restorePosition();
        }, { once: true });
        
        // Essayer de jouer IMMÉDIATEMENT - ne pas attendre le chargement complet
        // Démarrer dès que possible, même si le fichier n'est pas complètement chargé
        console.log('⏳ Tentative de démarrage immédiat...');
        tryPlay(); // Essayer immédiatement, peu importe l'état
        
        // Également écouter les événements de chargement pour s'assurer que ça démarre
        this.backgroundMusic.addEventListener('loadedmetadata', () => {
            if (!this.isPlaying || this.backgroundMusic.paused) {
                console.log('✅ Métadonnées chargées, nouvelle tentative...');
                tryPlay();
            }
        }, { once: true });
        
        this.backgroundMusic.addEventListener('canplay', () => {
            if (!this.isPlaying || this.backgroundMusic.paused) {
                console.log('✅ Fichier peut être joué, nouvelle tentative...');
                tryPlay();
            }
        }, { once: true });
        
        this.backgroundMusic.addEventListener('canplaythrough', () => {
            if (!this.isPlaying || this.backgroundMusic.paused) {
                console.log('✅ Fichier complètement chargé, nouvelle tentative...');
                tryPlay();
            }
        }, { once: true });
        
        // Timeout très court pour forcer le démarrage
        setTimeout(() => {
            if (!this.isPlaying || this.backgroundMusic.paused) {
                console.log('⏰ Timeout 300ms - démarrage forcé...');
                tryPlay();
            }
        }, 300);
        
        // Timeout supplémentaire après 1 seconde
        setTimeout(() => {
            if (!this.isPlaying || this.backgroundMusic.paused) {
                console.log('⏰ Timeout 1s - démarrage forcé...');
                tryPlay();
            }
        }, 1000);
    }
    
    togglePlayPause() {
        this.playClickSound();
        
        if (this.isPlaying) {
            this.backgroundMusic.pause();
            this.isPlaying = false;
        } else {
            this.backgroundMusic.play().catch(e => {
                console.warn('Could not play music:', e);
                alert('Impossible de lire la musique. Veuillez interagir avec la page d\'abord.');
            });
            this.isPlaying = true;
        }
        
        this.updateUI();
        this.savePreferences();
    }
    
    changeTrack(trackIndex) {
        this.playClickSound();
        
        const wasPlaying = this.isPlaying;
        
        if (wasPlaying) {
            this.backgroundMusic.pause();
        }
        
        this.currentTrack = trackIndex;
        this.backgroundMusic.src = this.tracks[this.currentTrack].url;
        this.backgroundMusic.load();
        
        if (wasPlaying) {
            this.backgroundMusic.play().catch(e => {
                console.warn('Could not play new track:', e);
            });
        }
        
        this.updateUI();
        this.savePreferences(); // Synchronise avec les autres pages
    }
    
    setVolume(value) {
        this.volume = Math.max(0, Math.min(1, value));
        if (!this.isMuted) {
            this.backgroundMusic.volume = this.volume;
        }
        
        const volumeValue = document.getElementById('volume-value');
        if (volumeValue) {
            volumeValue.textContent = Math.round(this.volume * 100) + '%';
        }
        
        this.savePreferences(); // Synchronise avec les autres pages
    }
    
    muteVolume() {
        this.playClickSound();
        
        if (this.isMuted) {
            // Réactiver le son
            this.isMuted = false;
            this.backgroundMusic.volume = this.volume;
            const muteBtn = document.getElementById('volume-mute-btn');
            if (muteBtn) {
                muteBtn.textContent = '🔊';
                muteBtn.title = 'Mettre le son à 0%';
            }
            // Mettre à jour l'affichage du volume avec la valeur réelle
            const volumeValue = document.getElementById('volume-value');
            if (volumeValue) {
                volumeValue.textContent = Math.round(this.volume * 100) + '%';
            }
        } else {
            // Mettre le son à 0%
            this.isMuted = true;
            this.backgroundMusic.volume = 0;
            const muteBtn = document.getElementById('volume-mute-btn');
            if (muteBtn) {
                muteBtn.textContent = '🔇';
                muteBtn.title = 'Réactiver le son';
            }
            const volumeValue = document.getElementById('volume-value');
            if (volumeValue) {
                volumeValue.textContent = '0%';
            }
        }
        
        this.savePreferences();
    }
    
    updateUI() {
        const playPauseIcon = document.getElementById('play-pause-icon');
        if (playPauseIcon) {
            playPauseIcon.textContent = this.isPlaying ? '⏸' : '▶';
        }
        
        const trackSelect = document.getElementById('track-select');
        if (trackSelect) {
            trackSelect.value = this.currentTrack;
        }
        
        const volumeSlider = document.getElementById('volume-slider');
        if (volumeSlider) {
            volumeSlider.value = this.volume * 100;
        }
        
        const muteBtn = document.getElementById('volume-mute-btn');
        if (muteBtn) {
            muteBtn.textContent = this.isMuted ? '🔇' : '🔊';
            muteBtn.title = this.isMuted ? 'Réactiver le son' : 'Mettre le son à 0%';
        }
        
        const volumeValue = document.getElementById('volume-value');
        if (volumeValue) {
            volumeValue.textContent = this.isMuted ? '0%' : Math.round(this.volume * 100) + '%';
        }
    }
    
    togglePlayer() {
        const player = document.getElementById('music-player');
        const openBtn = document.getElementById('music-open-btn');
        
        if (player && openBtn) {
            if (player.classList.contains('collapsed')) {
                player.classList.remove('collapsed');
                openBtn.style.display = 'none';
            } else {
                player.classList.add('collapsed');
                openBtn.style.display = 'flex';
            }
        }
    }
    
    playClickSound() {
        if (this.clickSound) {
            // Reset and play click sound
            this.clickSound.currentTime = 0;
            this.clickSound.play().catch(e => {
                // Silently fail if click sound can't play
                console.debug('Click sound not available:', e);
            });
        }
    }
    
    attachClickSounds() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.attachClickSoundsToButtons());
        } else {
            this.attachClickSoundsToButtons();
        }
    }
    
    attachClickSoundsToButtons() {
        // Find all buttons, links with btn class, and clickable elements
        const buttons = document.querySelectorAll('button, a.btn, .btn, input[type="submit"], .clickable');
        
        buttons.forEach(button => {
            // Skip music player buttons to avoid double sounds
            if (button.closest('#music-player-container')) {
                return;
            }
            
            button.addEventListener('click', () => {
                this.playClickSound();
            });
        });
    }
    
    setupSyncListener() {
        // Vérifier périodiquement les changements dans localStorage (pour la synchronisation entre onglets)
        setInterval(() => {
            if (window.syncFromStorage) {
                window.syncFromStorage();
            }
        }, 500); // Vérifier toutes les 500ms
    }
    
    startPositionSync() {
        // Sauvegarder la position de la musique très fréquemment (toutes les 200ms) pour une synchronisation ultra-précise
        if (this.positionSyncInterval) {
            clearInterval(this.positionSyncInterval);
        }
        
        this.positionSyncInterval = setInterval(() => {
            if (this.backgroundMusic && this.isPlaying && !this.backgroundMusic.paused) {
                if (!isNaN(this.backgroundMusic.currentTime)) {
                    localStorage.setItem('musicCurrentTime', this.backgroundMusic.currentTime.toString());
                    localStorage.setItem('musicLastTimeUpdate', Date.now().toString());
                }
            }
        }, 200); // Sauvegarder toutes les 200ms pour une synchronisation ultra-précise
    }
}

// Fonction pour synchroniser depuis localStorage (autres onglets)
window.syncFromStorage = function() {
    if (!window.musicPlayer) return;
    
    const savedVolume = localStorage.getItem('musicVolume');
    const savedPlaying = localStorage.getItem('musicPlaying');
    const savedMuted = localStorage.getItem('musicMuted');
    const savedTrack = localStorage.getItem('currentTrack');
    
    let changed = false;
    
    if (savedVolume !== null && parseFloat(savedVolume) !== window.musicPlayer.volume) {
        window.musicPlayer.volume = parseFloat(savedVolume);
        if (!window.musicPlayer.isMuted) {
            window.musicPlayer.backgroundMusic.volume = window.musicPlayer.volume;
        }
        changed = true;
    }
    
    if (savedMuted !== null && (savedMuted === 'true') !== window.musicPlayer.isMuted) {
        window.musicPlayer.isMuted = (savedMuted === 'true');
        window.musicPlayer.backgroundMusic.volume = window.musicPlayer.isMuted ? 0 : window.musicPlayer.volume;
        changed = true;
    }
    
    if (savedTrack !== null && parseInt(savedTrack) !== window.musicPlayer.currentTrack) {
        const newTrack = parseInt(savedTrack);
        if (newTrack >= 0 && newTrack < window.musicPlayer.tracks.length) {
            const wasPlaying = window.musicPlayer.isPlaying;
            window.musicPlayer.currentTrack = newTrack;
            window.musicPlayer.backgroundMusic.src = window.musicPlayer.tracks[newTrack].url;
            window.musicPlayer.backgroundMusic.load();
            if (wasPlaying) {
                window.musicPlayer.backgroundMusic.play().catch(e => console.warn('Sync play error:', e));
            }
            changed = true;
        }
    }
    
    // Ne pas synchroniser savedPlaying ici - on veut toujours démarrer automatiquement
    // sauf si l'utilisateur a explicitement mis en pause
    // if (savedPlaying !== null) {
    //     const shouldPlay = savedPlaying === 'true';
    //     if (shouldPlay !== window.musicPlayer.isPlaying) {
    //         if (shouldPlay && window.musicPlayer.backgroundMusic.paused) {
    //             window.musicPlayer.backgroundMusic.play().catch(e => console.warn('Sync play error:', e));
    //             window.musicPlayer.isPlaying = true;
    //         } else if (!shouldPlay && !window.musicPlayer.backgroundMusic.paused) {
    //             window.musicPlayer.backgroundMusic.pause();
    //             window.musicPlayer.isPlaying = false;
    //         }
    //         changed = true;
    //     }
    // }
    
    if (changed) {
        window.musicPlayer.updateUI();
    }
};

// Initialize music player IMMÉDIATEMENT - Éviter la double initialisation
// Cela permet au lecteur de fonctionner dès le chargement de la page, MÊME PENDANT LE LOADING
// Le script s'exécute immédiatement, pas besoin d'attendre DOMContentLoaded ou window.load
if (!window.musicPlayer) {
    try {
        window.musicPlayer = new MusicPlayer();
        console.log('✅ Lecteur de musique initialisé (fonctionne pendant le loading)');
        
        // Détecter n'importe quelle interaction utilisateur pour démarrer la musique automatiquement
        // Cela contourne les restrictions d'autoplay des navigateurs
        let userInteracted = false;
        const startMusicOnInteraction = () => {
            if (!userInteracted && window.musicPlayer) {
                userInteracted = true;
                console.log('👆 Interaction utilisateur détectée - démarrage automatique de la musique');
                if (window.musicPlayer.backgroundMusic && window.musicPlayer.backgroundMusic.paused) {
                    const savedPlaying = localStorage.getItem('musicPlaying');
                    if (savedPlaying !== 'false') {
                        window.musicPlayer.isPlaying = true;
                        window.musicPlayer.startCurrentTrack();
                    }
                }
                // Retirer les écouteurs après la première interaction
                document.removeEventListener('click', startMusicOnInteraction);
                document.removeEventListener('touchstart', startMusicOnInteraction);
                document.removeEventListener('mousedown', startMusicOnInteraction);
                document.removeEventListener('keydown', startMusicOnInteraction);
                window.removeEventListener('scroll', startMusicOnInteraction);
            }
        };
        
        // Écouter plusieurs types d'interactions utilisateur (même un mouvement de souris)
        document.addEventListener('click', startMusicOnInteraction, { once: true, passive: true });
        document.addEventListener('touchstart', startMusicOnInteraction, { once: true, passive: true });
        document.addEventListener('mousedown', startMusicOnInteraction, { once: true, passive: true });
        document.addEventListener('keydown', startMusicOnInteraction, { once: true, passive: true });
        // Même un mouvement de souris peut déclencher le démarrage
        document.addEventListener('mousemove', startMusicOnInteraction, { once: true, passive: true });
        window.addEventListener('scroll', startMusicOnInteraction, { once: true, passive: true });
        
        // Essayer aussi de démarrer automatiquement après un court délai
        // Certains navigateurs permettent l'autoplay après un court délai
        setTimeout(() => {
            if (!userInteracted && window.musicPlayer && window.musicPlayer.backgroundMusic && window.musicPlayer.backgroundMusic.paused) {
                const savedPlaying = localStorage.getItem('musicPlaying');
                if (savedPlaying !== 'false') {
                    console.log('⏰ Tentative de démarrage automatique après délai...');
                    window.musicPlayer.isPlaying = true;
                    window.musicPlayer.startCurrentTrack();
                }
            }
        }, 500);
        
    } catch (e) {
        console.error('❌ Erreur lors de l\'initialisation du lecteur:', e);
    }
} else {
    // Si le lecteur existe déjà, synchroniser depuis localStorage
    if (window.syncFromStorage) {
        window.syncFromStorage();
    }
    if (window.musicPlayer && window.musicPlayer.updateUI) {
        window.musicPlayer.updateUI();
    }
}

// Écouter les événements de synchronisation depuis d'autres onglets
window.addEventListener('storage', (e) => {
    if (e.key === 'musicVolume' || e.key === 'musicPlaying' || e.key === 'musicMuted' || e.key === 'currentTrack') {
        window.syncFromStorage();
    }
});

// Écouter les événements personnalisés (même onglet)
window.addEventListener('musicPlayerUpdate', (e) => {
    if (e.detail && window.musicPlayer) {
        // Mettre à jour sans sauvegarder (éviter la boucle)
        const wasPlaying = window.musicPlayer.isPlaying;
        
        if (e.detail.volume !== undefined && e.detail.volume !== window.musicPlayer.volume) {
            window.musicPlayer.volume = e.detail.volume;
            if (!window.musicPlayer.isMuted) {
                window.musicPlayer.backgroundMusic.volume = window.musicPlayer.volume;
            }
        }
        
        if (e.detail.isMuted !== undefined && e.detail.isMuted !== window.musicPlayer.isMuted) {
            window.musicPlayer.isMuted = e.detail.isMuted;
            window.musicPlayer.backgroundMusic.volume = window.musicPlayer.isMuted ? 0 : window.musicPlayer.volume;
        }
        
        if (e.detail.currentTrack !== undefined && e.detail.currentTrack !== window.musicPlayer.currentTrack) {
            window.musicPlayer.currentTrack = e.detail.currentTrack;
            window.musicPlayer.backgroundMusic.src = window.musicPlayer.tracks[e.detail.currentTrack].url;
            window.musicPlayer.backgroundMusic.load();
            
            // Restaurer la position après le chargement
            window.musicPlayer.backgroundMusic.addEventListener('loadedmetadata', () => {
                if (e.detail.currentTime !== undefined) {
                    const time = parseFloat(e.detail.currentTime);
                    if (!isNaN(time) && time < window.musicPlayer.backgroundMusic.duration) {
                        window.musicPlayer.backgroundMusic.currentTime = time;
                    }
                }
            }, { once: true });
            
            if (wasPlaying) {
                window.musicPlayer.backgroundMusic.play().catch(err => console.warn('Sync play error:', err));
            }
        }
        
        // Synchroniser la position si fournie
        if (e.detail.currentTime !== undefined && window.musicPlayer.backgroundMusic) {
            const time = parseFloat(e.detail.currentTime);
            if (!isNaN(time)) {
                const currentTime = window.musicPlayer.backgroundMusic.currentTime;
                const timeDiff = Math.abs(currentTime - time);
                // Synchroniser si la différence est importante (plus de 1 seconde)
                if (timeDiff > 1) {
                    window.musicPlayer.backgroundMusic.currentTime = time;
                }
            }
        }
        
        if (e.detail.isPlaying !== undefined && e.detail.isPlaying !== wasPlaying) {
            window.musicPlayer.isPlaying = e.detail.isPlaying;
            if (e.detail.isPlaying) {
                window.musicPlayer.backgroundMusic.play().catch(err => console.warn('Sync play error:', err));
            } else {
                window.musicPlayer.backgroundMusic.pause();
            }
        }
        
        window.musicPlayer.updateUI();
    }
});

// Également initialiser quand le DOM est prêt (pour les pages avec loader)
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        // Le lecteur est déjà initialisé, synchroniser et mettre à jour l'UI
        if (window.musicPlayer) {
            window.syncFromStorage();
            window.musicPlayer.updateUI();
        }
    });
}


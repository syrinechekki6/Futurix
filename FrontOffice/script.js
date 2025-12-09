// Détection automatique de l'API (Node.js ou PHP)
const API_URL = window.location.origin;
const USE_PHP_API = true;

// Construire le chemin de base correctement
const currentPath = window.location.pathname;
const basePath = currentPath.substring(0, currentPath.lastIndexOf('/'));
const API_BASE = USE_PHP_API 
    ? `${API_URL}${basePath}/api` 
    : `${API_URL}/api`;

// Mode debug
const DEBUG = false;

// Éléments DOM
const messagesDiv = document.getElementById('messages');
const messageInput = document.getElementById('userInput');
const sendButton = document.getElementById('sendBtn');
const welcomeText = document.getElementById('welcomeText');
const typingIndicator = document.getElementById('typing');

// État
let isLoading = false;

// Loader au démarrage
window.onload = () => {
    setTimeout(() => {
        document.getElementById('loader').style.opacity = '0';
        setTimeout(() => {
            document.getElementById('loader').style.display = 'none';
        }, 300);
        scroll();
    }, 1000);
};

// Auto-resize du textarea
messageInput.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
});

// Envoyer avec le bouton
sendButton.addEventListener('click', send);

// Envoyer avec Enter (Shift+Enter pour nouvelle ligne)
messageInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        send();
    }
});

// Fonction pour envoyer un message
function send() {
    const message = messageInput.value.trim();
    
    if (!message || isLoading) return;
    
    // Masquer le message de bienvenue
    if (welcomeText) {
        welcomeText.remove();
    }
    
    // Ajouter le message de l'utilisateur
    addMessage(message, 'user');
    
    // Réinitialiser l'input
    messageInput.value = '';
    messageInput.style.height = 'auto';
    
    // Désactiver l'input pendant le chargement
    setLoading(true);
    
    // Afficher l'indicateur de frappe
    typingIndicator.classList.add('active');
    
    // Délai minimum pour montrer l'animation (1-2 secondes)
    const minDelay = 1000 + Math.random() * 1000;
    const startTime = Date.now();
    
    fetch(`${API_BASE}/chat.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ message }),
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status}`);
        }
        return response.text();
    })
    .then(text => {
        let data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            throw new Error('Réponse invalide du serveur');
        }
        
        const elapsed = Date.now() - startTime;
        const remainingDelay = Math.max(0, minDelay - elapsed);
        
        setTimeout(() => {
            typingIndicator.classList.remove('active');
            setLoading(false);
            
            if (data.response) {
                addMessage(data.response, 'ai', data.time);
            } else {
                addMessage('Désolé, je n\'ai pas pu traiter votre demande.', 'ai');
            }
        }, remainingDelay);
    })
    .catch(error => {
        const elapsed = Date.now() - startTime;
        const remainingDelay = Math.max(0, minDelay - elapsed);
        
        setTimeout(() => {
            typingIndicator.classList.remove('active');
            setLoading(false);
            addMessage('Désolé, une erreur est survenue. Veuillez réessayer.', 'ai');
        }, remainingDelay);
    });
}

// Fonction pour envoyer une suggestion
function sendSuggestion(text) {
    messageInput.value = text;
    send();
}

// Fonction pour ajouter un message
function addMessage(text, role, time) {
    const messageDiv = document.createElement('div');
    messageDiv.className = `msg ${role}`;
    
    // Formater le texte (support HTML et sauts de ligne)
    messageDiv.innerHTML = text + '<span class="time">' + (time || new Date().toLocaleTimeString('fr-FR', {hour: '2-digit', minute: '2-digit'})) + '</span>';
    
    // Insérer avant l'indicateur de frappe
    messagesDiv.insertBefore(messageDiv, typingIndicator);
    
    // Scroll vers le bas
    scroll();
}

// Fonction pour scroller
function scroll() {
    setTimeout(() => {
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }, 100);
}

// Fonction pour gérer l'état de chargement
function setLoading(loading) {
    isLoading = loading;
    sendButton.disabled = loading;
    messageInput.disabled = loading;
    
    if (!loading) {
        messageInput.focus();
    }
}

// Fonction pour effacer le chat
function clearChat() {
    if (confirm('Voulez-vous effacer l\'historique de la conversation ?')) {
        messagesDiv.innerHTML = '<div class="welcome-text" id="welcomeText"><p>💬 Écrivez votre message ci-dessous pour commencer la conversation...</p></div><div class="typing" id="typing"><span class="typing-text">Réflexion</span><span></span><span></span><span></span></div>';
        // Recharger les références
        const welcomeText = document.getElementById('welcomeText');
        const typingIndicator = document.getElementById('typing');
    }
}

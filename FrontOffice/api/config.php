<?php
// Configuration de l'API - MODE GRATUIT AVEC IA
// Options disponibles : 'local', 'gemini', 'openai'

// ============================================
// OPTION 1 : GOOGLE GEMINI (GRATUIT - RECOMMANDÉ)
// ============================================
// Obtenez votre clé API gratuite sur : https://makersuite.google.com/app/apikey
define('USE_EXTERNAL_API', true);
define('API_TYPE', 'gemini');
define('GEMINI_API_KEY', 'AIzaSyDAqq2bj_IbUy3yW3CYQV5HCzKu23VvJxY');

// ============================================
// OPTION 2 : MODE LOCAL (Réponses préprogrammées)
// ============================================
// define('USE_EXTERNAL_API', false);
// define('API_TYPE', 'local');

// ============================================
// OPTION 3 : OPENAI (PAYANT)
// ============================================
// define('USE_EXTERNAL_API', true);
// define('API_TYPE', 'openai');
// define('API_KEY', 'votre_cle_openai');

define('OPENAI_API_URL', 'https://api.openai.com/v1/chat/completions');
define('OPENAI_MODEL', 'gpt-3.5-turbo');

?>


# Configuration du Chatbot Futurix avec OpenAI

## 📋 Prérequis

1. Une clé API OpenAI (obtenez-la sur https://platform.openai.com/api-keys)
2. PHP avec l'extension cURL activée

## 🔧 Configuration

### Option 1: Configuration directe (simple mais moins sécurisé)

Ouvrez `chatbot.php` et remplacez `YOUR_OPENAI_API_KEY` par votre clé API :

```php
$apiKey = 'sk-votre-cle-api-ici';
```

### Option 2: Variable d'environnement (recommandé)

1. Créez un fichier `.env` à la racine du projet :
```
OPENAI_API_KEY=sk-votre-cle-api-ici
```

2. Dans `chatbot.php`, décommentez la ligne :
```php
$apiKey = getenv('OPENAI_API_KEY') ?: 'YOUR_OPENAI_API_KEY';
```

### Option 3: Fichier de configuration séparé

1. Créez un fichier `config_api.php` dans `View/FrontOffice/` :
```php
<?php
$OPENAI_API_KEY = 'sk-votre-cle-api-ici';
```

2. Dans `chatbot.php`, décommentez les lignes :
```php
if (file_exists('config_api.php')) {
    include 'config_api.php';
    $apiKey = $OPENAI_API_KEY ?? 'YOUR_OPENAI_API_KEY';
}
```

## 🚀 Fonctionnement

Le chatbot fonctionne en mode hybride intelligent :

1. **Réponses préprogrammées** : Uniquement pour les salutations et changements de langue (bonjour, hello, parle en français, etc.)
2. **IA OpenAI** : Pour **TOUTES** les questions sur Futurix (gestion des idées, validation, financement, équipe, processus, etc.)

L'IA reçoit un contexte détaillé sur Futurix (plateforme, fonctionnalités, équipe, processus) et répond intelligemment à **n'importe quelle question** sur le projet, même si elle n'est pas préprogrammée. C'est comme ChatGPT mais spécialisé dans Futurix !

## ⚠️ Important

- Ne commitez JAMAIS votre clé API dans le dépôt Git
- Ajoutez `config_api.php` et `.env` au `.gitignore`
- La clé API a des coûts associés selon l'utilisation

## 💡 Test

Une fois configuré, testez avec des questions comme :
- "Comment fonctionne le système de validation ?"
- "Quels sont les critères d'évaluation des idées ?"
- "Peux-tu m'expliquer le processus de financement ?"


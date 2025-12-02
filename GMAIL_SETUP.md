# Configuration Gmail pour Futurix

## 📧 Configuration Gmail SMTP

### Étape 1: Activer la vérification en deux étapes

1. Allez sur https://myaccount.google.com/security
2. Connectez-vous avec **chekkisyrine@gmail.com**
3. Activez la **Vérification en deux étapes** (si pas déjà activée)
   - C'est OBLIGATOIRE pour créer un mot de passe d'application

### Étape 2: Créer un mot de passe d'application

1. Allez sur https://myaccount.google.com/apppasswords
2. Sélectionnez **Application**: "Mail"
3. Sélectionnez **Appareil**: "Autre (nom personnalisé)"
4. Entrez: "Futurix Email System"
5. Cliquez sur **Générer**
6. **COPIEZ** le mot de passe de 16 caractères (format: xxxx xxxx xxxx xxxx)
   - ⚠️ Vous ne pourrez plus le voir après!

### Étape 3: Configurer le fichier email_config.php

1. Ouvrez `View/BackOffice/email_config.php`
2. Remplacez `VOTRE_MOT_DE_PASSE_APPLICATION_GMAIL_ICI` par le mot de passe de 16 caractères
3. **Important**: Supprimez les espaces du mot de passe (Gmail les affiche avec des espaces, mais utilisez-les sans espaces)

Exemple:
```php
$smtp_pass = 'abcd efgh ijkl mnop'; // Format affiché par Gmail
// Devient:
$smtp_pass = 'abcdefghijklmnop'; // Sans espaces
```

### Étape 4: Test

1. Ouvrez: `http://localhost/MVC_Projet_WEB/View/BackOffice/test_email.php`
2. Vérifiez que l'authentification fonctionne
3. Testez l'envoi d'email depuis le backoffice

## ⚠️ Problèmes courants

1. **"Username and Password not accepted"**
   - Vérifiez que vous utilisez le mot de passe d'application, pas le mot de passe du compte
   - Vérifiez que vous avez supprimé les espaces du mot de passe

2. **"Less secure app access"**
   - Gmail n'utilise plus "Less secure app access"
   - Vous DEVEZ utiliser un mot de passe d'application

3. **"Authentication failed"**
   - Vérifiez que la vérification en deux étapes est activée
   - Créez un nouveau mot de passe d'application

## ✅ Configuration Gmail SMTP

- **Host**: smtp.gmail.com
- **Port**: 587
- **Encryption**: TLS
- **Username**: chekkisyrine@gmail.com
- **Password**: Mot de passe d'application (16 caractères)


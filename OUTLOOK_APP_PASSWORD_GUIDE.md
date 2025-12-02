# Guide: Obtenir un mot de passe d'application Outlook.com

## 🎯 Pourquoi vous avez besoin de cela?

Outlook.com a **désactivé l'authentification basique** (mot de passe normal). Vous devez maintenant utiliser un **mot de passe d'application** (App Password) pour envoyer des emails via SMTP.

## 📝 Étapes pour obtenir un App Password

### Étape 1: Connectez-vous à votre compte Microsoft

1. Allez sur https://account.microsoft.com/security
2. Connectez-vous avec: **futurix_website@outlook.com**

### Étape 2: Activez la vérification en deux étapes

1. Dans la page de sécurité, cherchez **Vérification en deux étapes**
2. Cliquez sur **Activer** ou **Gérer**
3. Suivez les instructions pour activer la vérification en deux étapes
   - Vous pouvez utiliser un numéro de téléphone ou une application d'authentification

**Note:** La vérification en deux étapes DOIT être activée pour créer un mot de passe d'application.

### Étape 3: Créez un mot de passe d'application

1. Toujours sur https://account.microsoft.com/security
2. Cherchez **Mots de passe d'application** (App passwords) ou **Advanced security options**
3. Cliquez sur **Créer un nouveau mot de passe d'application**
4. Donnez-lui un nom, par exemple: "Futurix Email System"
5. Cliquez sur **Générer** ou **Créer**
6. **COPIEZ IMMÉDIATEMENT** le mot de passe de 16 caractères qui apparaît
   - Format: `xxxx-xxxx-xxxx-xxxx` ou `xxxxxxxxxxxxxxxx`
   - ⚠️ Vous ne pourrez plus le voir après! Si vous le perdez, vous devrez en créer un nouveau.

### Étape 4: Configurez le mot de passe dans votre projet

1. Créez un fichier `email_config.php` dans `View/BackOffice/`
2. Ajoutez ce code:

```php
<?php
// Configuration email Outlook.com
// Ce fichier contient le mot de passe d'application - NE PAS COMMITER DANS GIT

$smtp_pass = 'VOTRE_MOT_DE_PASSE_APPLICATION_ICI'; // Remplacez par le mot de passe de 16 caractères
```

3. Remplacez `VOTRE_MOT_DE_PASSE_APPLICATION_ICI` par le mot de passe de 16 caractères que vous avez copié

### Étape 5: Configurez php.ini

1. Ouvrez `C:\xampp4\php\php.ini`
2. Cherchez `[mail function]` (Ctrl+F)
3. Configurez:

```ini
[mail function]
SMTP = smtp-mail.outlook.com
smtp_port = 587
sendmail_from = futurix_website@outlook.com
```

4. Redémarrez Apache

## ✅ Vérification

Après configuration, testez:
1. Changez le statut d'une idée de "En attente" à "Approuvé" ou "Rejeté"
2. Vérifiez les logs dans `C:\xampp4\apache\logs\error.log`
3. Vous devriez voir: `Email envoyé avec succès`

## 🆘 Problèmes courants

- **"Je ne vois pas 'Mots de passe d'application'"**
  → Activez d'abord la vérification en deux étapes
  
- **"Le mot de passe ne fonctionne pas"**
  → Vérifiez que vous avez copié tout le mot de passe (16 caractères)
  → Créez un nouveau mot de passe d'application
  
- **"Toujours des erreurs d'authentification"**
  → Vérifiez que php.ini est bien configuré
  → Vérifiez que vous utilisez le mot de passe d'application, pas le mot de passe du compte


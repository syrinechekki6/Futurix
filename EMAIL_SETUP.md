# Configuration Email pour Futurix

## ⚠️ PROBLÈME IMPORTANT

D'après les logs, l'email est bien détecté mais l'envoi échoue car:
- Outlook.com a **désactivé l'authentification basique** 
- Vous devez utiliser un **mot de passe d'application (App Password)**

## 🔧 SOLUTION: Configurer Outlook.com avec App Password

### Étape 1: Créer un mot de passe d'application Outlook.com

1. Allez sur https://account.microsoft.com/security
2. Connectez-vous avec `futurix_website@outlook.com`
3. Allez dans **Sécurité** → **Sécurité avancée**
4. Activez la **Vérification en deux étapes** (si pas déjà activée)
5. Allez dans **Mots de passe d'application**
6. Créez un nouveau mot de passe d'application pour "Application mail"
7. **COPIEZ** le mot de passe généré (16 caractères)

### Étape 2: Créer le fichier de configuration

Créez un fichier `email_config.php` dans le dossier `View/BackOffice/`:

```php
<?php
// Configuration email Outlook.com
// NE PAS COMMITER DANS GIT - Ajoutez ce fichier au .gitignore

// Utilisez le mot de passe d'application (16 caractères) généré sur account.microsoft.com
$smtp_pass = 'VOTRE_MOT_DE_PASSE_APPLICATION_ICI';
```

**Important:** Remplacez `VOTRE_MOT_DE_PASSE_APPLICATION_ICI` par le mot de passe d'application de 16 caractères.

### Étape 3: Configurer php.ini pour Outlook.com

1. Ouvrez `C:\xampp4\php\php.ini`
2. Trouvez la section `[mail function]` (Ctrl+F)
3. Configurez:
```ini
[mail function]
SMTP = smtp-mail.outlook.com
smtp_port = 587
sendmail_from = futurix_website@outlook.com
```

4. Redémarrez Apache

### Étape 4: Alternative - Utiliser un service SMTP simple

Si Outlook.com ne fonctionne pas, utilisez un service gratuit comme:
- **Gmail** (avec mot de passe d'application)
- **SendGrid** (gratuit jusqu'à 100 emails/jour)
- **Mailgun** (gratuit jusqu'à 5000 emails/mois)

## 🔍 Diagnostic

### Vérifier que l'email existe dans la base de données

Exécutez dans phpMyAdmin:
```sql
SELECT id, titre, email, statut 
FROM idee 
WHERE id = VOTRE_ID;
```

### Vérifier les logs

Les logs sont dans: `C:\xampp4\apache\logs\error.log`

Cherchez:
- `Tentative d'envoi d'email` - L'email a été détecté ✓
- `Email envoyé avec succès` - L'envoi a réussi ✓
- `ÉCHEC envoi email` - L'envoi a échoué ✗
- `Authentication unsuccessful` - Problème d'authentification ✗

## ⚠️ Problèmes courants

1. **"Authentication unsuccessful, basic authentication is disabled"**
   - → Vous devez utiliser un **mot de passe d'application**, pas le mot de passe du compte
   - → Activez la vérification en deux étapes

2. **Email NULL dans la base**
   - → Les idées créées avant n'ont pas d'email
   - → Ajoutez l'email: `UPDATE idee SET email = 'email@example.com' WHERE id = X;`

3. **Emails dans les spams**
   - → Vérifiez le dossier spam
   - → Ajoutez `futurix_website@outlook.com` aux contacts

4. **La fonction mail() ne fonctionne toujours pas**
   - → XAMPP nécessite une configuration SMTP
   - → Essayez un service externe (SendGrid, Mailgun) plus simple

## 📧 Test

Après configuration:
1. Changez le statut d'une idée qui a un email
2. Vérifiez `error.log` pour voir "Email envoyé avec succès"
3. Vérifiez le dossier spam de l'email destinataire
4. La console du navigateur (F12) devrait montrer `email_sent: true`


-- Script pour vérifier les emails dans la base de données
-- Exécutez ce script dans phpMyAdmin pour voir quelles idées ont des emails

SELECT 
    id,
    titre,
    email,
    statut,
    CASE 
        WHEN email IS NULL OR email = '' THEN '❌ Pas d\'email'
        WHEN email NOT LIKE '%@%.%' THEN '❌ Email invalide'
        ELSE '✓ Email valide'
    END AS status_email
FROM idee
ORDER BY id DESC;

-- Pour voir seulement les idées sans email:
-- SELECT id, titre, statut FROM idee WHERE email IS NULL OR email = '';

-- Pour mettre à jour un email manuellement (remplacez ID et EMAIL):
-- UPDATE idee SET email = 'votre.email@example.com' WHERE id = VOTRE_ID;


# Music Player - Guide d'utilisation

## Fonctionnalités

Le lecteur de musique comprend :
- ✅ **Musique de fond** avec 3 pistes au choix
- ✅ **Contrôle Play/Pause** pour activer/désactiver la musique
- ✅ **Contrôle du volume** (0-100%)
- ✅ **Sons de clic** sur tous les boutons
- ✅ **Sauvegarde des préférences** (volume, piste, état play/pause)
- ✅ **Interface moderne** avec design Futurix

## Comment ajouter vos propres fichiers musicaux

### Option 1 : Fichiers locaux (recommandé)

1. **Créez un dossier pour vos fichiers audio** :
   ```
   View/FrontOffice/audio/
   ```

2. **Ajoutez vos fichiers musicaux** dans ce dossier :
   - `track1.mp3` (ou .ogg, .wav)
   - `track2.mp3`
   - `track3.mp3`
   - `click-sound.mp3` (son de clic court, ~0.5 secondes)

3. **Modifiez `music-player.js`** pour utiliser vos fichiers :
   
   Ouvrez `View/FrontOffice/music-player.js` et modifiez les lignes 20-35 :

   ```javascript
   // Remplacez ces URLs par vos fichiers locaux
   this.tracks = [
       {
           name: "Ambient Chill",
           url: "audio/track1.mp3"  // Chemin relatif depuis la page HTML
       },
       {
           name: "Relaxing Vibes",
           url: "audio/track2.mp3"
       },
       {
           name: "Upbeat Energy",
           url: "audio/track3.mp3"
       }
   ];
   
   // Son de clic
   this.clickSoundUrl = "audio/click-sound.mp3";
   ```

### Option 2 : URLs externes

Si vous préférez utiliser des fichiers hébergés en ligne, remplacez simplement les URLs dans `music-player.js` :

```javascript
this.tracks = [
    {
        name: "Ambient Chill",
        url: "https://votre-domaine.com/audio/track1.mp3"
    },
    // ...
];
```

## Recommandations pour les fichiers audio

### Musique de fond :
- **Format** : MP3 (meilleure compatibilité) ou OGG
- **Durée** : 2-5 minutes (la musique se répète en boucle)
- **Qualité** : 128-192 kbps (équilibre qualité/taille)
- **Volume** : Normalisé (évitez les fichiers trop forts ou trop faibles)

### Son de clic :
- **Format** : MP3 ou WAV
- **Durée** : 0.1-0.5 secondes
- **Type** : Son court et discret (ex: "click", "pop", "beep")

## Sources de musique gratuite

Vous pouvez trouver de la musique libre de droits sur :
- **Freesound.org** : Sons et effets sonores gratuits
- **Incompetech.com** : Musique de fond gratuite (Kevin MacLeod)
- **Bensound.com** : Musique libre de droits
- **YouTube Audio Library** : Musique gratuite pour vos projets

## Personnalisation

### Changer les noms des pistes

Dans `music-player.js`, modifiez la propriété `name` :

```javascript
this.tracks = [
    {
        name: "Votre Nom de Piste 1",  // Changez ici
        url: "audio/track1.mp3"
    },
    // ...
];
```

### Ajuster le volume par défaut

Dans `music-player.js`, ligne ~15 :

```javascript
this.volume = 0.5; // 0.5 = 50%, changez à 0.3 pour 30%, etc.
```

### Désactiver les sons de clic

Dans `music-player.js`, commentez ou supprimez l'appel à `attachClickSounds()` :

```javascript
// this.attachClickSounds(); // Désactivé
```

## Dépannage

### La musique ne joue pas automatiquement
- Les navigateurs modernes bloquent l'autoplay. L'utilisateur doit cliquer sur Play après avoir interagi avec la page.

### Les fichiers ne se chargent pas
- Vérifiez que les chemins des fichiers sont corrects
- Vérifiez que les fichiers existent dans le bon dossier
- Ouvrez la console du navigateur (F12) pour voir les erreurs

### Le son de clic ne fonctionne pas
- Vérifiez que le fichier `click-sound.mp3` existe
- Vérifiez que le volume du navigateur n'est pas à zéro
- Le son de clic peut être désactivé par les paramètres du navigateur

## Support

Pour toute question ou problème, vérifiez :
1. La console du navigateur (F12 → Console)
2. Les erreurs réseau (F12 → Network)
3. Que les fichiers audio sont accessibles


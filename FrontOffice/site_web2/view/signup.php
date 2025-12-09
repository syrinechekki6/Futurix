<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
    <link rel="stylesheet" href="tplt.css">
    <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
    <script src="control.js?v=2" defer></script>
    <style>
        .field-group {
            display: none;
        }
        .field-group.active {
            display: block;
        }
        .form-fields {
            display: none;
        }
        .form-fields.active {
            display: block;
        }
        /* Force email field to be visible when main-fields is active */
        .form-fields.active #email,
        .form-fields.active #email-label {
            display: block !important;
        }
        .overlay-box {
            max-width: 600px;
            text-align: left;
            margin-top: 5%;
        }
        .overlay-box form {
            display: flex;
            flex-direction: column;
        }
        .overlay-box label {
            color: #fff;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .overlay-box input,
        .overlay-box select {
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 4px;
            font-size: 16px;
            background-color: rgba(255, 255, 255, 0.9);
            color: #000;
            pointer-events: auto;
            z-index: 1;
        }
        .overlay-box input[type="password"] {
            background-color: rgba(255, 255, 255, 0.9) !important;
            color: #000 !important;
            pointer-events: auto !important;
            z-index: 10 !important;
            position: relative;
        }
        .overlay-box input[type="submit"] {
            background-color: rgba(15, 95, 55, 0.8);
            color: white;
            border: none;
            cursor: pointer;
            font-size: 18px;
            padding: 12px 25px;
            margin-top: 10px;
        }
        .overlay-box input[type="submit"]:hover {
            background-color: #1a3d2f;
        }
        .overlay-box input[type="submit"]:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        .overlay-box h1 {
            text-align: center;
            margin-bottom: 20px;
        }

        /* Face Verification Styles */
        .face-verification {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            padding: 20px;
            margin: 15px 0;
        }
        .face-verification h3 {
            color: #fff;
            margin-bottom: 15px;
            text-align: center;
        }
        .video-container {
            position: relative;
            width: 100%;
            max-width: 400px;
            margin: 0 auto 15px;
            background: #000;
            border-radius: 8px;
            overflow: hidden;
            display: none;
        }
        .video-container.active {
            display: block;
        }
        #faceVideo {
            width: 100%;
            height: auto;
            display: block;
        }
        #faceCanvas {
            position: absolute;
            top: 0;
            left: 0;
        }
        .face-status {
            background: rgba(255, 255, 255, 0.9);
            padding: 10px;
            border-radius: 4px;
            text-align: center;
            margin-bottom: 10px;
            font-weight: bold;
        }
        .face-status.loading {
            background: #fff3cd;
            color: #856404;
        }
        .face-status.success {
            background: #d4edda;
            color: #155724;
        }
        .face-status.error {
            background: #f8d7da;
            color: #721c24;
        }
        .face-btn {
            background: #2196F3;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            margin: 5px;
            transition: all 0.3s;
        }
        .face-btn:hover {
            background: #1976D2;
        }
        .face-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        .face-btn.success {
            background: #4CAF50;
        }
        .btn-container {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .verification-badge {
            display: inline-block;
            background: #4CAF50;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="logo">Futurix</div>
        <nav>
            <ul>
                <li><a href="../../index.html">Accueil</a></li>
                <li><a href="../../login.php">Connexion</a></li>
                <li><a href="../../signup.php">Inscription</a></li>
            </ul>
        </nav>
    </header>
    
    <!-- Hero / Form Section -->
    <section class="hero">
        <div class="overlay-box">
            <h1>Inscription</h1>
            <form action="javascript:void(0);" method="post" id="signupForm" onsubmit="return false;">
            <label for="user_type">Type d'utilisateur:</label>
            <select id="user_type" name="user_type" required>
                <option value="">Sélectionnez un type</option>
                <option value="porteur">Porteur d'Idées</option>
                <option value="donateur">Donateur</option>
                <option value="entreprise">Entreprise</option>
                <option value="admin">Admin</option>
            </select>
            <br>
            
            <div class="form-fields" id="main-fields">
                <label for="username">Username:</label><br>
                <input type="text" id="username" name="username" required>
                <br>

                <!-- Email field - Required for all user types - Always visible -->
                <label for="email" id="email-label" style="display: block !important; visibility: visible !important; color: #fff; margin-bottom: 5px; font-weight: bold;">Email:</label>
                <input type="text" id="email" name="email" required style="display: block !important; visibility: visible !important; width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 4px; font-size: 16px; background-color: rgba(255, 255, 255, 0.9);">
                <br>

                <!-- Fields for Porteur d'Idées and Donateur -->
                <div class="field-group" id="porteur-donateur-fields">
                    <label for="nom">Nom:</label><br>
                    <input type="text" id="nom" name="nom">
                    <br>
                    <label for="prenom">Prénom:</label><br>
                    <input type="text" id="prenom" name="prenom">
                    <br>
                    <label for="date_naissance">Date de Naissance:</label>
                    <br><input type="date" id="date_naissance" name="date_naissance">
                </div>

                <!-- Fields for Entreprise -->
                <div class="field-group" id="entreprise-fields">
                    <label for="nom_entreprise">Nom d'Entreprise:</label>
                    <br><input type="text" id="nom_entreprise" name="nom_entreprise">
                    <br>
                    <label for="lieu">Lieu:</label><br>
                    <input type="text" id="lieu" name="lieu">
                    <br>
                    <label for="domaine">Domaine:</label><br>
                    <input type="text" id="domaine" name="domaine">
                </div>

               <br> <label for="password">Mot de Passe:</label><br>
                <input type="password" id="password" name="password" required minlength="8" style="background-color: rgba(255, 255, 255, 0.9) !important; color: #000 !important; pointer-events: auto !important; z-index: 10 !important; position: relative;"><br>

                <label for="confirm_password">Confirmer Mot de Passe:</label><br>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8" style="background-color: rgba(255, 255, 255, 0.9) !important; color: #000 !important; pointer-events: auto !important; z-index: 10 !important; position: relative;"><br>

                <!-- Face Verification Section -->
                <div class="face-verification">
                    <h3>🔐 Vérification Humaine (Obligatoire) 
                        <span class="verification-badge" id="verificationBadge" style="display:none;">✓ Vérifié</span>
                    </h3>
                    
                    <div class="face-status loading" id="faceStatus">
                        ⏳ Chargement du système de vérification...
                    </div>

                    <div class="video-container" id="videoContainer">
                        <video id="faceVideo" autoplay muted playsinline></video>
                        <canvas id="faceCanvas"></canvas>
                    </div>

                    <div class="btn-container">
                        <button type="button" class="face-btn" id="startCameraBtn" disabled>
                            📸 Activer Caméra
                        </button>
                        <button type="button" class="face-btn" id="captureBtn" disabled>
                            ✓ Vérifier mon Visage
                        </button>
                    </div>
                </div>

                <input type="hidden" id="face_descriptor" name="face_descriptor">
                <input type="hidden" id="is_human_verified" name="is_human_verified" value="false">

                <input type="submit" value="S'inscrire" id="submitBtn" disabled>
            </div>
        </form>
        </div>
    </section>

    <script>
        // Variables pour la vérification faciale
        let faceStream = null;
        let isHumanVerified = false;
        let modelsLoaded = false;

        const faceVideo = document.getElementById('faceVideo');
        const faceCanvas = document.getElementById('faceCanvas');
        const startCameraBtn = document.getElementById('startCameraBtn');
        const captureBtn = document.getElementById('captureBtn');
        const submitBtn = document.getElementById('submitBtn');
        const faceStatus = document.getElementById('faceStatus');
        const videoContainer = document.getElementById('videoContainer');
        const verificationBadge = document.getElementById('verificationBadge');
        const signupForm = document.getElementById('signupForm');

        // Charger les modèles Face-API au démarrage
        window.addEventListener('load', async () => {
            setTimeout(loadFaceModels, 500);
        });

        async function loadFaceModels() {
            try {
                updateFaceStatus('⏳ Chargement des modèles de détection...', 'loading');
                
                const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api/model/';
                
                await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
                await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
                await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
                
                modelsLoaded = true;
                updateFaceStatus('✅ Prêt ! Cliquez sur "Activer Caméra" pour commencer', 'success');
                startCameraBtn.disabled = false;
            } catch (error) {
                updateFaceStatus('❌ Erreur de chargement: ' + error.message, 'error');
                console.error('Erreur:', error);
            }
        }

        // Démarrer la caméra
        startCameraBtn.addEventListener('click', async () => {
            try {
                faceStream = await navigator.mediaDevices.getUserMedia({ 
                    video: { 
                        width: 640, 
                        height: 480,
                        facingMode: 'user'
                    } 
                });
                
                faceVideo.srcObject = faceStream;
                videoContainer.classList.add('active');
                
                faceVideo.addEventListener('loadedmetadata', () => {
                    faceCanvas.width = faceVideo.videoWidth;
                    faceCanvas.height = faceVideo.videoHeight;
                    detectFacesRealtime();
                });

                startCameraBtn.disabled = true;
                captureBtn.disabled = false;
                updateFaceStatus('🎥 Positionnez votre visage devant la caméra', 'loading');
            } catch (error) {
                updateFaceStatus('❌ Impossible d\'accéder à la caméra', 'error');
                console.error('Erreur caméra:', error);
            }
        });

        // Détection en temps réel
        async function detectFacesRealtime() {
            if (!faceVideo.paused && !faceVideo.ended && faceStream) {
                const detections = await faceapi
                    .detectAllFaces(faceVideo, new faceapi.TinyFaceDetectorOptions())
                    .withFaceLandmarks()
                    .withFaceDescriptors();

                const ctx = faceCanvas.getContext('2d');
                ctx.clearRect(0, 0, faceCanvas.width, faceCanvas.height);

                if (detections.length > 0) {
                    faceapi.draw.drawDetections(faceCanvas, detections);
                    faceapi.draw.drawFaceLandmarks(faceCanvas, detections);
                    
                    if (detections.length === 1) {
                        updateFaceStatus('✨ Visage détecté ! Cliquez sur "Vérifier"', 'success');
                    } else {
                        updateFaceStatus('⚠️ Plusieurs visages détectés - Un seul autorisé', 'error');
                    }
                } else {
                    updateFaceStatus('👤 Aucun visage - Rapprochez-vous', 'loading');
                }

                requestAnimationFrame(detectFacesRealtime);
            }
        }

        // Capturer et vérifier le visage
        captureBtn.addEventListener('click', async () => {
            try {
                const detection = await faceapi
                    .detectSingleFace(faceVideo, new faceapi.TinyFaceDetectorOptions())
                    .withFaceLandmarks()
                    .withFaceDescriptor();

                if (detection) {
                    // Vérification basique : est-ce un vrai visage humain ?
                    const descriptor = Array.from(detection.descriptor);
                    
                    // Stocker le descripteur
                    document.getElementById('face_descriptor').value = JSON.stringify(descriptor);
                    document.getElementById('is_human_verified').value = 'true';
                    
                    isHumanVerified = true;
                    submitBtn.disabled = false;
                    captureBtn.classList.add('success');
                    captureBtn.textContent = '✓ Vérifié !';
                    captureBtn.disabled = true;
                    verificationBadge.style.display = 'inline-block';
                    
                    updateFaceStatus('🎉 Vérification réussie ! Vous êtes humain ✓', 'success');
                    
                    // Arrêter la caméra après 2 secondes
                    setTimeout(() => {
                        stopCamera();
                    }, 2000);
                } else {
                    updateFaceStatus('❌ Aucun visage détecté - Réessayez', 'error');
                }
            } catch (error) {
                updateFaceStatus('❌ Erreur lors de la capture', 'error');
                console.error('Erreur capture:', error);
            }
        });

        // Arrêter la caméra
        function stopCamera() {
            if (faceStream) {
                faceStream.getTracks().forEach(track => track.stop());
                faceVideo.srcObject = null;
                faceStream = null;
                videoContainer.classList.remove('active');
            }
        }

        // Mettre à jour le statut
        function updateFaceStatus(message, type) {
            faceStatus.textContent = message;
            faceStatus.className = `face-status ${type}`;
        }


        // Nettoyer la caméra si l'utilisateur quitte la page
        window.addEventListener('beforeunload', stopCamera);
    </script>
</body>
</html>
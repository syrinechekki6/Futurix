<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Charger la configuration
$configPath = __DIR__ . '/config.php';
if (file_exists($configPath)) {
    require_once $configPath;
} else {
    // Configuration par défaut si config.php n'existe pas
    define('USE_EXTERNAL_API', false);
    define('API_TYPE', 'local');
    define('API_KEY', '');
    error_log("⚠️ config.php non trouvé, utilisation du mode local");
}

// Base de connaissances sur Futurix
$futurixKnowledge = [
    "accueil" => [
        "keywords" => ["accueil", "présentation", "mission", "page d'accueil", "home"],
        "response" => "Futurix est une plateforme digitale collaborative créée pour connecter trois types d'utilisateurs : les entreprises, les porteurs d'idées et les donneurs. Le site sert d'espace où les idées innovantes peuvent être proposées, évaluées, développées et financées."
    ],
    "a propos" => [
        "keywords" => ["à propos", "histoire", "vision", "objectifs", "qui sommes-nous", "about"],
        "response" => "La section À propos de Futurix présente l'histoire, la vision et les objectifs de la plateforme. L'équipe est composée de Syrine Chekki, Ahmed Marnaoui, Yacine Belgacem, Mohamed Yassine Amri, Ghada Souissi et Sinda Dhaou. Leur objectif est de créer une plateforme qui facilite l'innovation, encourage la collaboration et soutient le financement de projets utiles."
    ],
    "projets" => [
        "keywords" => ["projets", "idées", "propositions", "projet", "idée"],
        "response" => "La section Projets est l'espace où sont affichées les idées, projets et propositions validées. Les porteurs d'idées peuvent publier leurs concepts, qui sont ensuite évalués et validés par les administrateurs."
    ],
    "evenements" => [
        "keywords" => ["événements", "événement", "event", "évènement"],
        "response" => "La section Événements liste les événements en rapport avec l'innovation, la collaboration ou la communauté Futurix. C'est un espace pour découvrir et participer à des activités liées à l'écosystème Futurix."
    ],
    "articles" => [
        "keywords" => ["articles", "commentaires", "contenu", "article", "commentaire"],
        "response" => "La section Articles et commentaires permet aux utilisateurs de lire, commenter et interagir avec le contenu publié sur la plateforme. C'est un espace d'échange et de discussion autour des sujets liés à l'innovation."
    ],
    "contact" => [
        "keywords" => ["contact", "formulaire", "collaboration", "demande"],
        "response" => "La section Contact propose un formulaire de contact pour toute demande ou collaboration. Vous pouvez y soumettre vos questions, suggestions ou demandes de partenariat."
    ],
    "connexion" => [
        "keywords" => ["connexion", "inscription", "compte", "profil", "login", "signup", "se connecter", "s'inscrire"],
        "response" => "L'espace Connexion/Inscription permet de créer un compte ou d'accéder à son profil. Une fois connectés, les utilisateurs accèdent à une zone membre avec des fonctionnalités adaptées à leur rôle (porteur d'idée, entreprise, donneur, administrateur)."
    ],
    "gestion idees" => [
        "keywords" => ["gestion des idées", "publier", "concept", "proposer une idée", "soumettre"],
        "response" => "Les porteurs d'idées peuvent publier leurs concepts et projets via la fonctionnalité de gestion des idées. Une fois soumise, l'idée est analysée par l'administrateur qui décide de l'approuver ou non."
    ],
    "validation" => [
        "keywords" => ["validation", "approuver", "valider", "évaluer", "administrateur"],
        "response" => "Le processus de validation des idées permet à l'administrateur d'analyser les nouvelles idées et de décider de les approuver ou non. Seules les idées validées deviennent visibles pour les entreprises."
    ],
    "entreprises" => [
        "keywords" => ["entreprise", "entreprises", "proposition", "prix", "solution technique", "délai"],
        "response" => "Une fois une idée approuvée, les entreprises peuvent la consulter et proposer leur prix, leurs solutions techniques et leurs délais. Le système compare ensuite automatiquement les propositions et choisit la plus pertinente selon des critères prédéfinis."
    ],
    "selection" => [
        "keywords" => ["sélection", "choisir", "comparer", "critères", "automatique"],
        "response" => "Le système de sélection automatique compare les propositions des entreprises et choisit la plus pertinente selon des critères prédéfinis (prix, solutions techniques, délais, etc.)."
    ],
    "dons" => [
        "keywords" => ["dons", "donneurs", "contribuer", "financer", "contribution", "financement"],
        "response" => "Après validation et sélection d'une entreprise, le projet devient visible pour les donneurs, qui peuvent contribuer financièrement à sa réalisation. C'est ainsi que les projets sont financés par la communauté."
    ],
    "communication" => [
        "keywords" => ["communication", "échange", "suivre", "évolution", "membres"],
        "response" => "Futurix offre un espace de communication interne où les membres peuvent échanger et suivre l'évolution des projets en temps réel."
    ],
    "equipe" => [
        "keywords" => ["équipe", "membres", "fondateurs", "créateurs", "syrine", "ahmed", "yacine", "mohamed", "ghada", "sinda"],
        "response" => "L'équipe derrière Futurix est composée de Syrine Chekki, Ahmed Marnaoui, Yacine Belgacem, Mohamed Yassine Amri, Ghada Souissi et Sinda Dhaou."
    ],
    "fonctionnement" => [
        "keywords" => ["fonctionnement", "comment ça marche", "processus", "workflow", "étapes"],
        "response" => "Futurix fonctionne en plusieurs étapes : 1) Les porteurs d'idées proposent leurs projets, 2) Les administrateurs les évaluent et les valident, 3) Les entreprises offrent leurs solutions, 4) Le système sélectionne la meilleure proposition, 5) Les donneurs financent les projets retenus. C'est un écosystème complet qui transforme une simple idée en projet concret."
    ],
    "roles" => [
        "keywords" => ["rôles", "types d'utilisateurs", "porteur", "donneur", "entreprise", "admin"],
        "response" => "Futurix connecte trois types d'utilisateurs principaux : les porteurs d'idées (qui proposent des projets), les entreprises (qui offrent des solutions), et les donneurs (qui financent les projets). Les administrateurs gèrent la validation et la modération."
    ]
];

// Fonction pour appeler Google Gemini (GRATUIT)
function callGemini($message, $apiKey) {
    if (!function_exists('curl_init')) {
        error_log("cURL n'est pas disponible");
        return false;
    }
    
    // Utiliser l'API v1beta avec gemini-2.5-flash (modèle disponible et rapide)
    $model = 'gemini-2.5-flash';
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . $apiKey;
    
    $systemPrompt = "Tu es un assistant virtuel expert sur la plateforme Futurix. Futurix est une plateforme digitale collaborative qui connecte les entreprises, les porteurs d'idées et les donneurs. 

IMPORTANT : 
- Réponds toujours en français de manière naturelle et amicale
- Pour les salutations simples (hi, hello, bonjour, how are you, etc.), réponds de manière courte et amicale, puis propose ton aide
- Pour les questions sur Futurix, sois précis et utile

Informations sur Futurix :
- Futurix permet aux porteurs d'idées de proposer leurs projets
- Les administrateurs valident les idées
- Les entreprises proposent leurs solutions (prix, délais, techniques)
- Le système sélectionne automatiquement la meilleure proposition
- Les donneurs peuvent financer les projets validés
- L'équipe est composée de : Syrine Chekki, Ahmed Marnaoui, Yacine Belgacem, Mohamed Yassine Amri, Ghada Souissi et Sinda Dhaou
- Sections du site : Accueil, À propos, Projets, Événements, Articles, Contact, Connexion/Inscription";
    
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $systemPrompt . "\n\nQuestion de l'utilisateur: " . $message]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 1000
        ]
    ];
    
    try {
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            error_log("Erreur cURL Gemini: " . $curlError);
            return false;
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $errorMsg = $errorData['error']['message'] ?? "Erreur HTTP $httpCode";
            error_log("Erreur Gemini API avec $model (HTTP $httpCode): $errorMsg");
            
            // Essayer avec d'autres modèles si le premier ne fonctionne pas (modèles disponibles)
            $modelsToTry = ['gemini-pro-latest', 'gemini-2.5-pro', 'gemini-2.0-flash'];
            foreach ($modelsToTry as $modelFallback) {
                if ($modelFallback === $model) continue; // Skip le modèle déjà essayé
                
                error_log("Tentative avec le modèle: $modelFallback");
                $urlFallback = 'https://generativelanguage.googleapis.com/v1beta/models/' . $modelFallback . ':generateContent?key=' . $apiKey;
                $chFallback = curl_init($urlFallback);
                curl_setopt($chFallback, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($chFallback, CURLOPT_POST, true);
                curl_setopt($chFallback, CURLOPT_POSTFIELDS, json_encode($data));
                curl_setopt($chFallback, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($chFallback, CURLOPT_TIMEOUT, 30);
                
                $responseFallback = curl_exec($chFallback);
                $httpCodeFallback = curl_getinfo($chFallback, CURLINFO_HTTP_CODE);
                curl_close($chFallback);
                
                if ($httpCodeFallback === 200) {
                    $resultFallback = json_decode($responseFallback, true);
                    if (isset($resultFallback['candidates'][0]['content']['parts'][0]['text'])) {
                        error_log("✅ Succès avec le modèle: $modelFallback");
                        return $resultFallback['candidates'][0]['content']['parts'][0]['text'];
                    }
                } else {
                    $errorDataFallback = json_decode($responseFallback, true);
                    $errorMsgFallback = $errorDataFallback['error']['message'] ?? "Erreur HTTP $httpCodeFallback";
                    error_log("Échec avec $modelFallback: $errorMsgFallback");
                }
            }
            
            return false;
        }
        
        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Erreur de décodage JSON Gemini: " . json_last_error_msg());
            return false;
        }
        
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $geminiResponse = $result['candidates'][0]['content']['parts'][0]['text'];
            error_log("✅ Réponse Gemini reçue: " . substr($geminiResponse, 0, 100) . "...");
            return $geminiResponse;
        }
        
        error_log("⚠️ Aucune réponse valide dans la structure JSON Gemini");
        error_log("Structure reçue: " . json_encode($result));
        return false;
    } catch (Exception $e) {
        error_log("Exception dans callGemini: " . $e->getMessage());
        return false;
    }
}

// Fonction helper pour essayer différents modèles
function callGeminiWithModel($message, $apiKey, $model) {
    // Utiliser v1beta (v1 ne supporte pas les modèles Gemini)
    $urls = [
        'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . $apiKey
    ];
    
    $systemPrompt = "Tu es un assistant virtuel expert sur la plateforme Futurix. Futurix est une plateforme digitale collaborative qui connecte les entreprises, les porteurs d'idées et les donneurs. 

IMPORTANT : 
- Réponds toujours en français de manière naturelle et amicale
- Pour les salutations simples (hi, hello, bonjour, how are you, etc.), réponds de manière courte et amicale, puis propose ton aide
- Pour les questions sur Futurix, sois précis et utile

Informations sur Futurix :
- Futurix permet aux porteurs d'idées de proposer leurs projets
- Les administrateurs valident les idées
- Les entreprises proposent leurs solutions (prix, délais, techniques)
- Le système sélectionne automatiquement la meilleure proposition
- Les donneurs peuvent financer les projets validés
- L'équipe est composée de : Syrine Chekki, Ahmed Marnaoui, Yacine Belgacem, Mohamed Yassine Amri, Ghada Souissi et Sinda Dhaou
- Sections du site : Accueil, À propos, Projets, Événements, Articles, Contact, Connexion/Inscription";
    
    $data = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $systemPrompt . "\n\nQuestion de l'utilisateur: " . $message]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 1000
        ]
    ];
    
    foreach ($urls as $url) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            error_log("Erreur cURL avec $model: " . $curlError);
            continue;
        }
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                error_log("✅ Succès avec $model via " . (strpos($url, 'v1beta') !== false ? 'v1beta' : 'v1'));
                return $result['candidates'][0]['content']['parts'][0]['text'];
            }
        } else {
            $errorData = json_decode($response, true);
            $errorMsg = $errorData['error']['message'] ?? "Erreur HTTP $httpCode";
            error_log("Erreur avec $model (HTTP $httpCode): $errorMsg");
        }
    }
    
    return false;
}

// Fonction pour appeler l'API OpenAI
function callOpenAI($message, $apiKey) {
    // Vérifier si cURL est disponible
    if (!function_exists('curl_init')) {
        error_log("cURL n'est pas disponible");
        return false;
    }
    
    $url = 'https://api.openai.com/v1/chat/completions';
    
    $systemPrompt = "Tu es un assistant virtuel expert sur la plateforme Futurix. Futurix est une plateforme digitale collaborative qui connecte les entreprises, les porteurs d'idées et les donneurs. 

IMPORTANT : 
- Réponds toujours en français de manière naturelle et amicale
- Pour les salutations simples (hi, hello, bonjour, how are you, etc.), réponds de manière courte et amicale, puis propose ton aide
- Pour les questions sur Futurix, sois précis et utile

Informations sur Futurix :
- Futurix permet aux porteurs d'idées de proposer leurs projets
- Les administrateurs valident les idées
- Les entreprises proposent leurs solutions (prix, délais, techniques)
- Le système sélectionne automatiquement la meilleure proposition
- Les donneurs peuvent financer les projets validés
- L'équipe est composée de : Syrine Chekki, Ahmed Marnaoui, Yacine Belgacem, Mohamed Yassine Amri, Ghada Souissi et Sinda Dhaou
- Sections du site : Accueil, À propos, Projets, Événements, Articles, Contact, Connexion/Inscription";
    
    $data = [
        'model' => 'gpt-3.5-turbo',
        'messages' => [
            [
                'role' => 'system',
                'content' => $systemPrompt
            ],
            [
                'role' => 'user',
                'content' => $message
            ]
        ],
        'temperature' => 0.7,
        'max_tokens' => 500
    ];
    
    try {
        $ch = curl_init($url);
        if ($ch === false) {
            error_log("Impossible d'initialiser cURL");
            return false;
        }
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        
        if ($curlError) {
            error_log("Erreur cURL: " . $curlError);
            return false;
        }
        
        if ($httpCode !== 200) {
            $errorData = json_decode($response, true);
            $errorMsg = $errorData['error']['message'] ?? "Erreur HTTP $httpCode";
            $errorType = $errorData['error']['type'] ?? 'unknown';
            
            error_log("Erreur OpenAI API (HTTP $httpCode): $errorMsg");
            
            // Retourner un message spécial pour les erreurs de quota
            if ($httpCode === 429 && $errorType === 'insufficient_quota') {
                return "⚠️ Désolé, le quota de l'API OpenAI a été dépassé. Le chatbot utilise actuellement la base de connaissances locale. Veuillez vérifier votre compte OpenAI ou utiliser une nouvelle clé API.";
            }
            
            return false;
        }
        
        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Erreur de décodage JSON: " . json_last_error_msg());
            return false;
        }
        
        if (isset($result['choices'][0]['message']['content'])) {
            return $result['choices'][0]['message']['content'];
        }
        
        return false;
    } catch (Exception $e) {
        error_log("Exception dans callOpenAI: " . $e->getMessage());
        return false;
    }
}

// Fonction pour trouver la réponse
function findAnswer($question, $knowledge) {
    $lowerQuestion = strtolower($question);
    
    // Recherche par mots-clés
    foreach ($knowledge as $topic => $data) {
        foreach ($data["keywords"] as $keyword) {
            if (strpos($lowerQuestion, $keyword) !== false) {
                return $data["response"];
            }
        }
    }
    
    // Réponses par défaut - Salutations en français et anglais
    $greetings = ["bonjour", "salut", "hello", "hi", "hey", "bonsoir", "bonne journée", "good morning", "good afternoon", "good evening"];
    foreach ($greetings as $greeting) {
        if (strpos($lowerQuestion, $greeting) !== false) {
            return "Bonjour ! Je suis l'assistant virtuel de Futurix. Comment puis-je vous aider aujourd'hui ?";
        }
    }
    
    // Salutations informelles et questions de bien-être
    if (strpos($lowerQuestion, "how u doing") !== false || strpos($lowerQuestion, "how are you") !== false ||
        strpos($lowerQuestion, "how's it going") !== false || strpos($lowerQuestion, "what's up") !== false ||
        strpos($lowerQuestion, "sup") !== false || strpos($lowerQuestion, "wassup") !== false ||
        strpos($lowerQuestion, "how do you do") !== false) {
        return "Je vais très bien, merci ! Je suis l'assistant virtuel de Futurix. Comment puis-je vous aider aujourd'hui ?";
    }
    
    // Salutations en dialecte tunisien/arabe
    if (strpos($lowerQuestion, "chnahwelek") !== false || strpos($lowerQuestion, "شنحولك") !== false ||
        strpos($lowerQuestion, "chnowa") !== false || strpos($lowerQuestion, "شنوة") !== false ||
        strpos($lowerQuestion, "kifek") !== false || strpos($lowerQuestion, "كيفك") !== false ||
        strpos($lowerQuestion, "labes") !== false || strpos($lowerQuestion, "لاباس") !== false ||
        strpos($lowerQuestion, "salam") !== false || strpos($lowerQuestion, "سلام") !== false ||
        strpos($lowerQuestion, "ahlan") !== false || strpos($lowerQuestion, "أهلا") !== false) {
        return "أهلاً وسهلاً ! Labes, merci ! Je suis l'assistant virtuel de Futurix. كيفاش نقدر نخدمك اليوم ؟ Comment puis-je vous aider aujourd'hui ?";
    }
    
    // Questions "comment allez-vous" en français et dialecte
    if (strpos($lowerQuestion, "ça va") !== false || strpos($lowerQuestion, "comment allez") !== false || 
        strpos($lowerQuestion, "comment vas") !== false || strpos($lowerQuestion, "tu vas bien") !== false ||
        strpos($lowerQuestion, "kifek") !== false || strpos($lowerQuestion, "كيفك") !== false ||
        strpos($lowerQuestion, "kif halek") !== false || strpos($lowerQuestion, "كيف حالك") !== false) {
        return "Je vais très bien, merci ! Labes, alhamdulillah ! Je suis là pour vous aider à découvrir Futurix. Comment puis-je vous assister aujourd'hui ?";
    }
    
    if (strpos($lowerQuestion, "merci") !== false || strpos($lowerQuestion, "au revoir") !== false || 
        strpos($lowerQuestion, "bye") !== false || strpos($lowerQuestion, "y3aychek") !== false ||
        strpos($lowerQuestion, "يعيشك") !== false || strpos($lowerQuestion, "barak allah fik") !== false ||
        strpos($lowerQuestion, "بارك الله فيك") !== false) {
        return "De rien ! Barak allah fik ! N'hésitez pas si vous avez d'autres questions sur Futurix. Bonne journée !";
    }
    
    if (strpos($lowerQuestion, "aide") !== false || strpos($lowerQuestion, "help") !== false ||
        strpos($lowerQuestion, "مساعدة") !== false || strpos($lowerQuestion, "musa3ada") !== false) {
        return "Je peux vous aider à comprendre Futurix, ses fonctionnalités, son fonctionnement, les différents rôles d'utilisateurs, et bien plus encore. Posez-moi vos questions !";
    }
    
    if (strpos($lowerQuestion, "qui es") !== false || strpos($lowerQuestion, "présente") !== false) {
        return "Je suis l'assistant virtuel de Futurix, votre guide pour découvrir la plateforme. Je peux vous expliquer comment fonctionne Futurix, ses différentes sections, les rôles des utilisateurs, et répondre à toutes vos questions sur cette plateforme collaborative qui transforme les idées en projets concrets.";
    }
    
    // Réponse générique améliorée
    return "Futurix est une plateforme digitale collaborative qui connecte les entreprises, les porteurs d'idées et les donneurs pour transformer des idées innovantes en projets concrets. 

Voici ce que je peux vous expliquer :
• Les différentes sections du site (Accueil, À propos, Projets, Événements, Articles, Contact)
• Le fonctionnement de la plateforme (validation, sélection, financement)
• Les rôles d'utilisateurs (porteurs d'idées, entreprises, donneurs, administrateurs)
• L'équipe derrière Futurix
• Comment proposer une idée ou participer

Pouvez-vous être plus précis dans votre question ?";
}

// Gestion des requêtes
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $message = null; // Initialiser la variable
    try {
        // Recharger la configuration à chaque requête pour être sûr
        $configPath = __DIR__ . '/config.php';
        if (file_exists($configPath)) {
            require_once $configPath;
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['message']) || empty(trim($input['message']))) {
            http_response_code(400);
            echo json_encode(['error' => 'Message invalide']);
            exit;
        }
        
        $message = trim($input['message']);
        $response = null;
        
        // Mode debug - activer pour voir les logs
        $debugMode = true;
        
        // Détecter quelle API utiliser - Vérifier à nouveau après rechargement
        $useExternalAPI = defined('USE_EXTERNAL_API') && USE_EXTERNAL_API;
        $apiType = defined('API_TYPE') ? API_TYPE : 'local';
        $hasOpenAI = defined('API_KEY') && !empty(API_KEY);
        $hasGemini = defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY);
        
        // Si Gemini n'est pas configuré, essayer de forcer avec la clé du fichier config
        if (!$hasGemini && file_exists($configPath)) {
            try {
                // Recharger une fois de plus
                $configContent = file_get_contents($configPath);
                // Essayer plusieurs patterns pour trouver la clé API
                $patterns = [
                    "/GEMINI_API_KEY['\"]\s*,\s*['\"]([^'\"]+)['\"]/",
                    "/GEMINI_API_KEY\s*=\s*['\"]([^'\"]+)['\"]/",
                    "/define\s*\(\s*['\"]GEMINI_API_KEY['\"]\s*,\s*['\"]([^'\"]+)['\"]/i"
                ];
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $configContent, $matches)) {
                        if (!defined('GEMINI_API_KEY')) {
                            define('GEMINI_API_KEY', $matches[1]);
                        }
                        $hasGemini = !empty($matches[1]);
                        if (!defined('USE_EXTERNAL_API')) {
                            define('USE_EXTERNAL_API', true);
                            $useExternalAPI = true;
                        }
                        if (!defined('API_TYPE')) {
                            define('API_TYPE', 'gemini');
                            $apiType = 'gemini';
                        }
                        break;
                    }
                }
            } catch (Exception $e) {
                error_log("Erreur lors de l'extraction de la clé API: " . $e->getMessage());
            }
        }
        
        if ($debugMode) {
            error_log("=== DEBUG CHAT.PHP ===");
            error_log("USE_EXTERNAL_API: " . ($useExternalAPI ? 'true' : 'false'));
            error_log("API_TYPE: " . $apiType);
            error_log("Message: " . $message);
            error_log("Has Gemini Key: " . ($hasGemini && defined('GEMINI_API_KEY') ? 'true (' . strlen(GEMINI_API_KEY) . ' caractères)' : 'false'));
            error_log("Has OpenAI Key: " . ($hasOpenAI ? 'true' : 'false'));
            if ($hasGemini) {
                error_log("GEMINI_API_KEY défini: " . (defined('GEMINI_API_KEY') ? 'OUI' : 'NON'));
            }
        }
        
        $response = null;
        
        // TOUJOURS utiliser l'API externe (Gemini) si configurée - pour toutes les réponses
        // Vérifier explicitement que tout est bien configuré
        if ($debugMode) {
            error_log("Vérification configuration Gemini:");
            error_log("  - useExternalAPI: " . ($useExternalAPI ? 'true' : 'false'));
            error_log("  - apiType: " . $apiType);
            error_log("  - hasGemini: " . ($hasGemini ? 'true' : 'false'));
            error_log("  - GEMINI_API_KEY définie: " . (defined('GEMINI_API_KEY') ? 'true' : 'false'));
            if (defined('GEMINI_API_KEY')) {
                error_log("  - GEMINI_API_KEY non vide: " . (!empty(GEMINI_API_KEY) ? 'true' : 'false'));
            }
        }
        
        // Forcer l'utilisation de Gemini si configuré
        if ($useExternalAPI && $apiType === 'gemini') {
            if (!$hasGemini || !defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
                if ($debugMode) {
                    error_log("⚠️ Gemini configuré mais clé API manquante - tentative de rechargement...");
                }
                // Recharger la config une dernière fois
                if (file_exists($configPath)) {
                    require_once $configPath;
                    $hasGemini = defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY);
                }
            }
            
            if ($hasGemini && defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY)) {
                if ($debugMode) {
                    error_log("🚀 Appel de Google Gemini avec la clé API...");
                    error_log("Clé API (premiers 10 caractères): " . substr(GEMINI_API_KEY, 0, 10) . "...");
                }
                $response = callGemini($message, GEMINI_API_KEY);
            } else {
                error_log("❌ Impossible d'appeler Gemini : clé API non définie ou vide");
                error_log("hasGemini: " . ($hasGemini ? 'true' : 'false'));
                error_log("GEMINI_API_KEY définie: " . (defined('GEMINI_API_KEY') ? 'true' : 'false'));
                if (defined('GEMINI_API_KEY')) {
                    error_log("GEMINI_API_KEY vide: " . (empty(GEMINI_API_KEY) ? 'true' : 'false'));
                }
                $response = false;
            }
            if ($debugMode) {
                if ($response !== false && !empty($response)) {
                    error_log("✅ Réponse Gemini reçue avec succès (" . strlen($response) . " caractères)");
                    error_log("Aperçu réponse: " . substr($response, 0, 200));
                } else {
                    error_log("❌ Échec de l'appel Gemini - réponse vide ou false");
                    error_log("Tentative de réessai avec un autre modèle...");
                }
            }
            
            // Si la première tentative échoue, réessayer avec un autre modèle
            if (($response === false || empty($response)) && $hasGemini && defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY)) {
                if ($debugMode) {
                    error_log("🔄 Réessai avec gemini-pro...");
                }
                $response = callGeminiWithModel($message, GEMINI_API_KEY, 'gemini-pro');
            }
        } elseif ($useExternalAPI && $apiType === 'openai' && $hasOpenAI) {
            if ($debugMode) {
                error_log("Appel de OpenAI...");
            }
            $response = callOpenAI($message, API_KEY);
            if ($debugMode) {
                error_log("Réponse OpenAI: " . ($response !== false ? "SUCCÈS" : "ÉCHEC"));
            }
        }
        
        // Si l'API externe a échoué, essayer d'autres modèles avant de tomber sur la base locale
        if (($response === false || empty($response)) && $useExternalAPI && $apiType === 'gemini') {
            // Vérifier à nouveau si on a la clé API
            if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
                if (file_exists($configPath)) {
                    require_once $configPath;
                }
            }
            
            if (defined('GEMINI_API_KEY') && !empty(GEMINI_API_KEY)) {
                if ($debugMode) {
                    error_log("⚠️ Premier appel Gemini échoué, essai avec d'autres modèles...");
                }
                // Essayer plusieurs modèles Gemini dans l'ordre (modèles disponibles)
                $modelsToTry = ['gemini-2.5-flash', 'gemini-pro-latest', 'gemini-2.5-pro', 'gemini-2.0-flash'];
                foreach ($modelsToTry as $model) {
                    if ($debugMode) {
                        error_log("🔄 Essai avec le modèle: $model");
                    }
                    $response = callGeminiWithModel($message, GEMINI_API_KEY, $model);
                    if ($response !== false && !empty($response)) {
                        if ($debugMode) {
                            error_log("✅ Succès avec le modèle: $model");
                            error_log("Réponse reçue: " . substr($response, 0, 200));
                        }
                        break;
                    } else {
                        if ($debugMode) {
                            error_log("❌ Échec avec le modèle: $model");
                        }
                    }
                }
            } else {
                if ($debugMode) {
                    error_log("❌ Impossible d'essayer d'autres modèles: GEMINI_API_KEY non disponible");
                }
            }
        }
        
        // Si l'API externe a échoué après tous les essais, utiliser la base locale comme fallback
        if ($response === false || empty($response)) {
            if ($debugMode) {
                error_log("⚠️ Tous les appels API ont échoué, utilisation de la base locale comme fallback...");
                error_log("USE_EXTERNAL_API: " . ($useExternalAPI ? 'true' : 'false'));
                error_log("API_TYPE: " . $apiType);
                error_log("hasGemini: " . ($hasGemini ? 'true' : 'false'));
                if ($useExternalAPI && $apiType === 'gemini') {
                    if (!$hasGemini) {
                        error_log("❌ PROBLÈME: Gemini est configuré mais hasGemini est false!");
                        error_log("Vérifiez que GEMINI_API_KEY est bien définie dans config.php");
                    } else {
                        error_log("❌ PROBLÈME: Gemini est configuré et hasGemini est true, mais tous les appels ont échoué!");
                        error_log("Vérifiez les logs ci-dessus pour voir les erreurs Gemini exactes.");
                        error_log("Testez directement: http://localhost/Integration2/View/FrontOffice/api/test-gemini-direct.php");
                    }
                }
            }
            // Seulement utiliser la base locale si vraiment nécessaire
            $response = findAnswer($message, $futurixKnowledge);
        } else {
            if ($debugMode) {
                error_log("✅ Gemini utilisé avec succès pour générer la réponse");
                error_log("Longueur de la réponse: " . strlen($response) . " caractères");
                error_log("Réponse complète: " . $response);
            }
        }
        
        if ($debugMode) {
            error_log("Réponse finale: " . substr($response, 0, 100) . "...");
            error_log("====================");
        }
        
        // S'assurer qu'on a une réponse
        if (empty($response)) {
            $response = "Je n'ai pas pu traiter votre demande. Pouvez-vous reformuler votre question ?";
        }
        
        // Simuler un délai (comme ChatGPT)
        usleep(500000 + rand(0, 1000000)); // 500ms à 1500ms
        
        // En mode debug, ajouter des informations supplémentaires
        $responseData = ['response' => $response];
        if ($debugMode && isset($_GET['debug'])) {
            $responseData['debug'] = [
                'useOpenAI' => $useOpenAI,
                'config_loaded' => defined('USE_EXTERNAL_API'),
                'api_type' => defined('API_TYPE') ? API_TYPE : 'N/A',
                'has_api_key' => defined('API_KEY') && !empty(API_KEY)
            ];
        }
        
        echo json_encode($responseData);
        
    } catch (Exception $e) {
        error_log("Erreur dans chat.php: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        error_log("Fichier: " . $e->getFile() . " Ligne: " . $e->getLine());
        
        // Toujours retourner une réponse valide
        $errorMessage = isset($message) && !empty($message) ? $message : 'aide';
        $fallbackResponse = findAnswer($errorMessage, $futurixKnowledge);
        echo json_encode(['response' => $fallbackResponse]);
    } catch (Error $e) {
        error_log("Erreur fatale dans chat.php: " . $e->getMessage());
        error_log("Fichier: " . $e->getFile() . " Ligne: " . $e->getLine());
        error_log("Stack trace: " . $e->getTraceAsString());
        
        // Réponse de secours avec fallback
        try {
            $errorMessage = isset($message) && !empty($message) ? $message : 'aide';
            $fallbackResponse = findAnswer($errorMessage, $futurixKnowledge);
            echo json_encode(['response' => $fallbackResponse]);
        } catch (Exception $e2) {
            echo json_encode(['response' => 'Désolé, une erreur est survenue. Veuillez réessayer plus tard.']);
        }
    }
    
} elseif ($method === 'GET' && isset($_GET['action'])) {
    
    if ($_GET['action'] === 'suggestions') {
        $suggestions = [
            "Qu'est-ce que Futurix ?",
            "Comment fonctionne la plateforme ?",
            "Quels sont les différents rôles d'utilisateurs ?",
            "Comment proposer une idée ?",
            "Comment les entreprises peuvent-elles participer ?",
            "Comment contribuer financièrement à un projet ?"
        ];
        echo json_encode(['suggestions' => $suggestions]);
        
    } elseif ($_GET['action'] === 'health') {
        echo json_encode([
            'status' => 'OK',
            'message' => 'API Futurix Chatbot est opérationnelle'
        ]);
    }
    
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint non trouvé']);
}
?>


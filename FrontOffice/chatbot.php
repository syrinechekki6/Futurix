<?php
// chat-ai.php - Futurix AI Assistant Multilingue (+ Tunisien)

session_start();

// Supprimer l'historique à chaque chargement de page (nouvelle visite)
// L'historique est conservé uniquement pendant les requêtes POST (envoi de messages)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['clear']) && !isset($_GET['continue'])) {
    // Nouvelle visite - supprimer l'historique pour commencer une nouvelle conversation
    unset($_SESSION['chat_history']);
    $_SESSION['chat_history'] = [];
}

if (!isset($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [];
}
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'fr';
}

// Définir les fonctions avant le bloc POST
function callOpenAI($message, $lang = 'fr') {
    // Vérifier si cURL est disponible
    if (!function_exists('curl_init')) {
        error_log("cURL n'est pas disponible sur ce serveur");
        return false;
    }
    
    // Clé API OpenAI - Lire depuis config_api.php en priorité
    $apiKey = '';
    
    // Option 1: Lire depuis un fichier de configuration (PRIORITAIRE)
    if (file_exists('config_api.php')) {
        include 'config_api.php';
        $apiKey = $OPENAI_API_KEY ?? '';
    }
    
    // Option 2: Utiliser une variable d'environnement
    if (empty($apiKey)) {
        $apiKey = getenv('OPENAI_API_KEY') ?: '';
    }
    
    // Option 3: Clé par défaut (fallback)
    if (empty($apiKey)) {
        $apiKey = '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';
    }
    
    if (empty($apiKey) || $apiKey === 'YOUR_OPENAI_API_KEY') {
        error_log("Clé API OpenAI non configurée");
        return false; // Retourne false si la clé n'est pas configurée
    }
    
    // Contexte détaillé sur Futurix pour l'IA
    $systemContext = "Tu es l'assistant virtuel intelligent de Futurix, une plateforme web interactive et collaborative conçue pour collecter, gérer et analyser les idées innovantes.
INFORMATIONS DÉTAILLÉES SUR FUTURIX:

Plateforme:
- Futurix est une plateforme web interactive et collaborative
- Conçue pour collecter, gérer et analyser les idées innovantes
- Transforme les idées en projets concrets

Fonctionnalités principales:
- Soumission d'idées via un formulaire détaillé
- Gestion et suivi des idées soumises
- Système de validation par les administrateurs
- Évaluation des idées selon leur potentiel
- Financement participatif (crowdfunding)
- Suivi en temps réel de l'évolution des projets

Processus complet:
1. Soumission: L'utilisateur remplit un formulaire avec son idée (titre, description, catégorie, impact, importance, priorité, fichier joint)
2. Validation: Les administrateurs examinent la proposition
3. Évaluation: L'idée est évaluée selon son potentiel
4. Financement: Les utilisateurs peuvent contribuer financièrement aux projets
5. Suivi: Suivi de l'évolution en temps réel

Catégories disponibles:
- Technologie
- Environnement
- Éducation
- Santé
- Humaine
- Autre (avec possibilité de créer une catégorie personnalisée)

Niveaux d'impact:
- Faible
- Moyen
- Élevé

Système de priorité:
- Échelle de 0 à 100
- Permet de classer les idées par importance

Équipe de développement:
- Syrine Chekki
- Ahmed Marnaoui
- Ghada Souissi
- Sinda Dhaou
- Mohamed Yassine Amri
- Yacine Belgacem

INSTRUCTIONS:
- Réponds de manière professionnelle, informative et amicale
- Utilise le contexte fourni pour répondre à toutes les questions sur Futurix
- Si une question n'est pas liée à Futurix, redirige poliment l'utilisateur vers Futurix
- Sois précis et détaillé dans tes réponses
- Adapte ton langage selon la langue de l'utilisateur (français, anglais, arabe, tunisien, espagnol, allemand)";
    
    $data = [
        'model' => 'gpt-3.5-turbo',
        'messages' => [
            ['role' => 'system', 'content' => $systemContext],
            ['role' => 'user', 'content' => $message]
        ],
        'temperature' => 0.7,
        'max_tokens' => 500
    ];
    
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Timeout de 30 secondes
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    // Vérifier les erreurs cURL
    if ($curlError) {
        error_log("cURL Error: $curlError");
        return false;
    }
    
    // Vérifier si la réponse est vide
    if (empty($response)) {
        error_log("OpenAI API: Réponse vide (HTTP Code: $httpCode)");
        return false;
    }
    
    if ($httpCode === 200) {
        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("OpenAI API: Erreur de décodage JSON - " . json_last_error_msg());
            return false;
        }
        if (isset($result['choices'][0]['message']['content'])) {
            return trim($result['choices'][0]['message']['content']);
        } else {
            error_log("OpenAI API: Structure de réponse inattendue - " . substr(json_encode($result), 0, 200));
            return false;
        }
        } else {
            // Log de l'erreur pour déboguer
            $errorMsg = "OpenAI API Error - HTTP Code: $httpCode";
            if ($response) {
                $errorData = json_decode($response, true);
                if (isset($errorData['error']['message'])) {
                    $errorMsg .= ", Message: " . $errorData['error']['message'];
                } else {
                    $errorMsg .= ", Response: " . substr($response, 0, 200);
                }
            }
            error_log($errorMsg);
            
            // Si c'est une erreur 429 (quota dépassé), retourner false pour utiliser le fallback amélioré
            // Le fallback amélioré fournira des réponses détaillées même sans l'IA
            return false;
        }
}
    
    function generateBasicGreeting($message, $lang) {
        $msg = strtolower($message);
        
        // Changements de langue uniquement
        if (preg_match('/(parle en anglais|speak english|english please|in english)/i', $msg)) {
            $_SESSION['lang'] = 'en';
            return "🌍 No problem! I'll now speak in English.<br><br>I'm the Futurix virtual assistant. How can I help you today?";
        }
        if (preg_match('/(parle en français|speak french|en français|french please)/i', $msg)) {
            $_SESSION['lang'] = 'fr';
            return "🌍 Pas de problème ! Je parle maintenant en français.<br><br>Je suis l'assistant Futurix. Comment puis-je vous aider ?";
        }
        if (preg_match('/(parle en arabe|speak arabic|بالعربية|عربي|parle arabe)/i', $msg)) {
            $_SESSION['lang'] = 'ar';
            return "🌍 حسناً! سأتحدث الآن بالعربية.<br><br>أنا مساعد Futurix الافتراضي. كيف يمكنني مساعدتك؟";
        }
        if (preg_match('/(parle en tunisien|parle tunisien|تونسي|بالتونسي|tounsi)/i', $msg)) {
            $_SESSION['lang'] = 'tn';
            return "🇹🇳 يا سلام! تو نحكي معاك بالتونسي.<br><br>أنا مساعد Futurix. شنوة تحب تعرف؟ 😊";
        }
        if (preg_match('/(parle en espagnol|speak spanish|en español|habla español)/i', $msg)) {
            $_SESSION['lang'] = 'es';
            return "🌍 ¡Por supuesto! Ahora hablaré en español.<br><br>Soy el asistente virtual de Futurix. ¿Cómo puedo ayudarte?";
        }
        if (preg_match('/(parle en allemand|speak german|auf deutsch|sprechen sie deutsch)/i', $msg)) {
            $_SESSION['lang'] = 'de';
            return "🌍 Natürlich! Ich spreche jetzt Deutsch.<br><br>Ich bin der virtuelle Assistent von Futurix. Wie kann ich Ihnen helfen?";
        }
        
        // Salutations simples uniquement
        if (preg_match('/(bonjour|salut|hello|hi|hey|coucou|bonsoir|good morning|good evening|مرحبا|السلام عليكم|hola|buenos|guten tag|hallo|aslema|أسلاما|اسلاما|سلام عليكم|عسلامة)/i', $msg)) {
            $responses = [
                'fr' => "Bonjour ! 👋 Comment puis-je vous aider sur Futurix aujourd'hui ?",
                'en' => "Hello! 👋 How can I help you with Futurix today?",
                'ar' => "مرحباً! 👋 كيف يمكنني مساعدتك في Futurix اليوم؟",
                'tn' => "أهلا! 👋 كيفاش نجم نعاونك على Futurix اليوم؟",
                'es' => "¡Hola! 👋 ¿Cómo puedo ayudarte con Futurix hoy?",
                'de' => "Hallo! 👋 Wie kann ich Ihnen heute bei Futurix helfen?"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // Merci
        if (preg_match('/(merci|thank|thanks|gracias|danke|شكرا|يعيشك|sahit)/i', $msg)) {
            $responses = [
                'fr' => "De rien ! 😊",
                'en' => "You're welcome! 😊",
                'ar' => "على الرحب والسعة! 😊",
                'tn' => "يعيشك! 😊",
                'es' => "¡De nada! 😊",
                'de' => "Gern geschehen! 😊"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // Au revoir
        if (preg_match('/(au revoir|goodbye|bye|adiós|auf wiedersehen|مع السلامة|بسلامة|beslama|à bientôt|see you)/i', $msg)) {
            $responses = [
                'fr' => "Au revoir ! 👋 À bientôt sur Futurix !",
                'en' => "Goodbye! 👋 See you soon on Futurix!",
                'ar' => "إلى اللقاء! 👋 نراك قريباً على Futurix!",
                'tn' => "بالسلامة! 👋 نراك قريباً!",
                'es' => "¡Adiós! 👋 ¡Hasta pronto en Futurix!",
                'de' => "Auf Wiedersehen! 👋 Bis bald bei Futurix!"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        return false; // Pas une salutation de base, utiliser l'IA
    }
    
    function generateDetailedFallback($message, $lang) {
        $msg = strtolower($message);
        
        // Questions sur "c'est quoi", "qu'est-ce que", "explique", "what is", etc.
        if (preg_match('/(c\'est quoi|qu\'est ce|qu\'est-ce que|what is|explique|explain|présente|present|décris|describe|quest ce que|qu est ce|ce site|this site|explique moi|explain to me|explique-moi|explique moi tout|explain everything|explique tout)/i', $msg)) {
            $responses = [
                'fr' => "🚀 <b>Futurix - Plateforme de Gestion d'Idées Innovantes</b><br><br><b>Qu'est-ce que Futurix ?</b><br>Futurix est une plateforme web interactive et collaborative conçue pour collecter, gérer et analyser les idées innovantes. Elle transforme les idées en projets concrets.<br><br><b>Fonctionnalités principales :</b><br>• <b>Création de compte</b> : Les utilisateurs créent un compte et choisissent leur rôle (Citoyen, Organisation, Porteur d'idée)<br>• <b>Soumission d'idées</b> : Formulaire détaillé pour soumettre des idées (titre, description, catégorie, impact, priorité)<br>• <b>Visualisation</b> : Voir toutes les idées soumises et vos idées personnelles<br>• <b>Modification</b> : Modifier ou mettre à jour vos idées à tout moment<br>• <b>Validation</b> : Les administrateurs examinent et valident les propositions<br>• <b>Évaluation</b> : Les idées sont évaluées selon leur potentiel<br>• <b>Financement</b> : Financement participatif pour les projets validés<br>• <b>Suivi</b> : Suivi en temps réel de l'évolution des projets<br><br><b>Catégories disponibles :</b> Technologie, Environnement, Éducation, Santé, Humaine, Autre<br><br><b>Équipe de développement :</b> Syrine Chekki, Ahmed Marnaoui, Ghada Souissi, Sinda Dhaou, Mohamed Yassine Amri, Yacine Belgacem",
                'en' => "🚀 <b>Futurix - Innovative Idea Management Platform</b><br><br><b>What is Futurix?</b><br>Futurix is an interactive and collaborative web platform designed to collect, manage, and analyze innovative ideas. It transforms ideas into concrete projects.<br><br><b>Main features:</b><br>• <b>Account creation</b>: Users create an account and choose their role (Citizen, Organization, Idea Carrier)<br>• <b>Idea submission</b>: Detailed form to submit ideas (title, description, category, impact, priority)<br>• <b>Viewing</b>: View all submitted ideas and your personal ideas<br>• <b>Editing</b>: Modify or update your ideas at any time<br>• <b>Validation</b>: Administrators review and validate proposals<br>• <b>Evaluation</b>: Ideas are evaluated based on their potential<br>• <b>Funding</b>: Crowdfunding for validated projects<br>• <b>Tracking</b>: Real-time tracking of project evolution<br><br><b>Available categories:</b> Technology, Environment, Education, Health, Human, Other<br><br><b>Development team:</b> Syrine Chekki, Ahmed Marnaoui, Ghada Souissi, Sinda Dhaou, Mohamed Yassine Amri, Yacine Belgacem",
                'ar' => "🚀 <b>Futurix - منصة إدارة الأفكار المبتكرة</b><br><br><b>ما هو Futurix؟</b><br>Futurix هي منصة ويب تفاعلية وتعاونية مصممة لجمع وإدارة وتحليل الأفكار المبتكرة. تحول الأفكار إلى مشاريع حقيقية.<br><br><b>الميزات الرئيسية:</b><br>• <b>إنشاء حساب</b>: المستخدمون ينشئون حساباً ويختارون دورهم (مواطن، منظمة، حامل فكرة)<br>• <b>تقديم الأفكار</b>: نموذج مفصل لتقديم الأفكار (العنوان، الوصف، الفئة، التأثير، الأولوية)<br>• <b>العرض</b>: عرض جميع الأفكار المقدمة وأفكارك الشخصية<br>• <b>التعديل</b>: تعديل أو تحديث أفكارك في أي وقت<br>• <b>التحقق</b>: المسؤولون يراجعون ويحققون الاقتراحات<br>• <b>التقييم</b>: يتم تقييم الأفكار حسب إمكانياتها<br>• <b>التمويل</b>: التمويل الجماعي للمشاريع المحققة<br>• <b>المتابعة</b>: متابعة تطور المشاريع في الوقت الفعلي<br><br><b>الفئات المتاحة:</b> التكنولوجيا، البيئة، التعليم، الصحة، الإنسان، أخرى<br><br><b>فريق التطوير:</b> سيرين شكي، أحمد مرناوي، غادة سويسي، سندة ضاوي، محمد ياسين عمري، ياسين بلقاسم",
                'tn' => "🚀 <b>Futurix - منصة إدارة الأفكار المبتكرة</b> 🇹🇳<br><br><b>شنوة Futurix؟</b><br>Futurix هي منصة ويب تفاعلية وتعاونية باش تجمع وتدير وتحلل الأفكار المبتكرة. تحول الأفكار لمشاريع حقيقية.<br><br><b>الميزات الرئيسية:</b><br>• <b>إنشاء حساب</b>: الناس تنشئ حساب وتختار دورها (مواطن، منظمة، حامل فكرة)<br>• <b>تقديم الأفكار</b>: فورم مفصل باش تقدم الأفكار (العنوان، الوصف، الفئة، التأثير، الأولوية)<br>• <b>العرض</b>: عرض جميع الأفكار المقدمة وأفكارك الشخصية<br>• <b>التعديل</b>: تعديل أو تحديث أفكارك في أي وقت<br>• <b>التحقق</b>: الإدارة تراجع وتحقق الاقتراحات<br>• <b>التقييم</b>: الأفكار تتقيم على حسب إمكانياتها<br>• <b>التمويل</b>: التمويل الجماعي للمشاريع المحققة<br>• <b>المتابعة</b>: متابعة تطور المشاريع في الوقت الحقيقي<br><br><b>الفئات المتاحة:</b> التكنولوجيا، البيئة، التعليم، الصحة، الإنسان، أخرى<br><br><b>فريق التطوير:</b> سيرين شكي، أحمد مرناوي، غادة سويسي، سندة ضاوي، محمد ياسين عمري، ياسين بلقاسم"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // Questions sur "pourquoi", "why"
        if (preg_match('/(pourquoi|why|علاش|لماذا|pour quoi|raison|reason)/i', $msg)) {
            $responses = [
                'fr' => "💡 <b>Pourquoi Futurix existe-t-il ?</b><br><br>Futurix a été créé pour :<br><br>• <b>Encourager l'innovation</b> : Offrir une plateforme où chacun peut partager ses idées<br>• <b>Faciliter la collaboration</b> : Rassembler citoyens, organisations et porteurs de projets<br>• <b>Transformer les idées en réalité</b> : De la soumission à la réalisation, avec financement et suivi<br>• <b>Démocratiser l'innovation</b> : Permettre à tous de contribuer au changement<br>• <b>Créer un écosystème</b> : Connecter les innovateurs, les financeurs et les administrateurs<br><br>Notre mission est de rendre l'innovation accessible à tous ! 🚀",
                'en' => "💡 <b>Why does Futurix exist?</b><br><br>Futurix was created to:<br><br>• <b>Encourage innovation</b>: Provide a platform where everyone can share their ideas<br>• <b>Facilitate collaboration</b>: Bring together citizens, organizations, and project carriers<br>• <b>Transform ideas into reality</b>: From submission to realization, with funding and tracking<br>• <b>Democratize innovation</b>: Allow everyone to contribute to change<br>• <b>Create an ecosystem</b>: Connect innovators, funders, and administrators<br><br>Our mission is to make innovation accessible to everyone! 🚀",
                'ar' => "💡 <b>لماذا يوجد Futurix؟</b><br><br>تم إنشاء Futurix لـ:<br><br>• <b>تشجيع الابتكار</b>: توفير منصة حيث يمكن للجميع مشاركة أفكارهم<br>• <b>تسهيل التعاون</b>: جمع المواطنين والمنظمات وحاملي المشاريع<br>• <b>تحويل الأفكار إلى واقع</b>: من التقديم إلى التحقيق، مع التمويل والمتابعة<br>• <b>ديمقراطية الابتكار</b>: السماح للجميع بالمساهمة في التغيير<br>• <b>إنشاء نظام بيئي</b>: ربط المبتكرين والمانحين والمسؤولين<br><br>مهمتنا هي جعل الابتكار في متناول الجميع! 🚀",
                'tn' => "💡 <b>علاش Futurix موجود؟</b> 🇹🇳<br><br>Futurix تم إنشاؤها باش:<br><br>• <b>تشجع الابتكار</b>: توفر منصة حيث الناس تنجم تشارك أفكارها<br>• <b>تسهل التعاون</b>: تجمع المواطنين والمنظمات وحاملي المشاريع<br>• <b>تحول الأفكار لحقيقة</b>: من التقديم للتحقيق، مع التمويل والمتابعة<br>• <b>ديمقراطية الابتكار</b>: تخلي الجميع يساهم في التغيير<br>• <b>تخلق نظام بيئي</b>: تربط المبتكرين والمانحين والإدارة<br><br>مهمتنا هي نخليو الابتكار في متناول الجميع! 🚀🔥"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        return false; // Pas de réponse spécifique trouvée
    }
    
    function generateResponse($message) {
        $msg = strtolower($message);
        $lang = $_SESSION['lang'] ?? 'fr';
        
        // Vérifier uniquement les salutations de base (bonjour, au revoir, merci, changements de langue)
        // Toutes les autres questions seront répondues par l'IA
        $basicGreeting = generateBasicGreeting($message, $lang);
        if ($basicGreeting !== false) {
            return $basicGreeting;
        }
        
        // Utiliser l'IA OpenAI pour toutes les autres questions
        $aiResponse = callOpenAI(trim($message), $lang);
        if ($aiResponse !== false && !empty(trim($aiResponse))) {
            return $aiResponse;
        }
        
        // Fallback amélioré avec réponses détaillées si l'API échoue
        // Détecter le type de question et fournir une réponse appropriée
        $detailedResponse = generateDetailedFallback($message, $lang);
        if ($detailedResponse !== false) {
            return $detailedResponse;
        }
        
        // Fallback générique si aucune réponse spécifique trouvée
        $responses = [
            'fr' => "Je comprends votre question. Voici des informations sur Futurix :<br><br><b>Futurix</b> est une plateforme web interactive pour collecter, gérer et analyser les idées innovantes.<br><br><b>Fonctionnalités principales :</b><br>• Création de compte avec choix de rôle (Citoyen, Organisation, Porteur d'idée)<br>• Soumission d'idées via formulaire détaillé<br>• Visualisation de toutes les idées et de vos idées personnelles<br>• Modification de vos idées<br>• Système de validation et évaluation<br>• Financement participatif<br>• Suivi en temps réel<br><br>Pour plus d'informations, posez-moi une question spécifique !",
            'en' => "I understand your question. Here's information about Futurix:<br><br><b>Futurix</b> is an interactive web platform to collect, manage and analyze innovative ideas.<br><br><b>Main features:</b><br>• Account creation with role selection (Citizen, Organization, Idea Carrier)<br>• Idea submission via detailed form<br>• View all ideas and your personal ideas<br>• Edit your ideas<br>• Validation and evaluation system<br>• Crowdfunding<br>• Real-time tracking<br><br>For more information, ask me a specific question!",
            'ar' => "أفهم سؤالك. إليك معلومات عن Futurix:<br><br><b>Futurix</b> هي منصة ويب تفاعلية لجمع وإدارة وتحليل الأفكار المبتكرة.<br><br><b>الميزات الرئيسية:</b><br>• إنشاء حساب مع اختيار الدور (مواطن، منظمة، حامل فكرة)<br>• تقديم الأفكار عبر نموذج مفصل<br>• عرض جميع الأفكار وأفكارك الشخصية<br>• تعديل أفكارك<br>• نظام التحقق والتقييم<br>• التمويل الجماعي<br>• المتابعة في الوقت الفعلي<br><br>لمزيد من المعلومات، اسألني سؤالاً محدداً!",
            'tn' => "فهمتك. هاك معلومات على Futurix:<br><br><b>Futurix</b> هي منصة ويب تفاعلية باش تجمع وتدير وتحلل الأفكار المبتكرة.<br><br><b>الميزات الرئيسية:</b><br>• إنشاء حساب مع اختيار الدور (مواطن، منظمة، حامل فكرة)<br>• تقديم الأفكار عبر فورم مفصل<br>• عرض جميع الأفكار وأفكارك الشخصية<br>• تعديل أفكارك<br>• نظام التحقق والتقييم<br>• التمويل الجماعي<br>• المتابعة في الوقت الفعلي<br><br>لمزيد من المعلومات، اسألني سؤال محدد!"
        ];
        return $responses[$lang] ?? $responses['fr'];
    }
    
    function generatePreprogrammedResponse($message, $lang) {
        // Cette fonction n'est plus utilisée - toutes les questions sont répondues par l'IA
        // Conservée pour compatibilité mais retourne toujours false
        return false;
    }
    
    /* ANCIEN CODE DÉSACTIVÉ - TOUTES LES QUESTIONS SONT MAINTENANT RÉPONDUES PAR L'IA
    function generatePreprogrammedResponse_OLD($message, $lang) {
        $msg = strtolower($message);
        
        // =============================================
        // DÉTECTION DE LANGUE & CHANGEMENT
        // =============================================
        if (preg_match('/(parle en anglais|speak english|english please|in english)/i', $msg)) {
            $_SESSION['lang'] = 'en';
            return "🌍 No problem! I'll now speak in English.<br><br>I'm the Futurix virtual assistant. How can I help you today?";
        }
        if (preg_match('/(parle en français|speak french|en français|french please)/i', $msg)) {
            $_SESSION['lang'] = 'fr';
            return "🌍 Pas de problème ! Je parle maintenant en français.<br><br>Je suis l'assistant Futurix. Comment puis-je vous aider ?";
        }
        if (preg_match('/(parle en arabe|speak arabic|بالعربية|عربي|parle arabe)/i', $msg)) {
            $_SESSION['lang'] = 'ar';
            return "🌍 حسناً! سأتحدث الآن بالعربية.<br><br>أنا مساعد Futurix الافتراضي. كيف يمكنني مساعدتك؟";
        }
        if (preg_match('/(parle en tunisien|parle tunisien|تونسي|بالتونسي|tounsi)/i', $msg)) {
            $_SESSION['lang'] = 'tn';
            return "🇹🇳 يا سلام! تو نحكي معاك بالتونسي.<br><br>أنا مساعد Futurix. شنوة تحب تعرف؟ 😊";
        }
        if (preg_match('/(parle en espagnol|speak spanish|en español|habla español)/i', $msg)) {
            $_SESSION['lang'] = 'es';
            return "🌍 ¡Por supuesto! Ahora hablaré en español.<br><br>Soy el asistente virtual de Futurix. ¿Cómo puedo ayudarte?";
        }
        if (preg_match('/(parle en allemand|speak german|auf deutsch|sprechen sie deutsch)/i', $msg)) {
            $_SESSION['lang'] = 'de';
            return "🌍 Natürlich! Ich spreche jetzt Deutsch.<br><br>Ich bin der virtuelle Assistent von Futurix. Wie kann ich Ihnen helfen?";
        }
        
        $lang = $_SESSION['lang'] ?? 'fr';
        
        // =============================================
        // SALUTATIONS TUNISIENNES
        // =============================================
        if (preg_match('/(aslema|أسلاما|اسلاما|سلام عليكم|عسلامة)/i', $msg)) {
            $_SESSION['lang'] = 'tn';
            return "عسلامة وأهلا بيك! 🇹🇳👋<br><br>أنا مساعد Futurix الذكي. كيفاش نجم نعاونك اليوم؟<br><br>تنجم تسألني على:<br>• 🚀 منصة Futurix<br>• 💡 كيفاش تقدم فكرة<br>• 👥 الفريق متاعنا<br>• 💰 التمويل<br><br>شنوة تحب تعرف؟ 😊";
        }
        
        if (preg_match('/(chnahwelek|chnowa|شنوة حوالك|شنحوالك|لاباس|labas|كيفك|kifek|cv|ça va)/i', $msg)) {
            if ($lang == 'tn' || preg_match('/(شنوة|لاباس|كيفك)/i', $msg)) {
                $_SESSION['lang'] = 'tn';
                return "لاباس الحمد لله! 😊 وانت شنوة حوالك؟<br><br>أنا هنا باش نعاونك. شنوة تحب تعرف على Futurix؟";
            }
            return "Je vais très bien, merci ! 😊 Et vous ?<br><br>Comment puis-je vous aider aujourd'hui ?";
        }
        
        if (preg_match('/(يعيشك|yaychek|yaishek|بارك الله فيك|sahit|صحيت)/i', $msg)) {
            $_SESSION['lang'] = 'tn';
            return "يعيشك خويا/أختي! 😊🇹🇳<br><br>محتاج حاجة أخرى؟ أنا هنا باش نعاونك!";
        }
        
        // =============================================
        // FUTURIX - INFORMATIONS PRINCIPALES
        // =============================================
        if (preg_match('/(c\'est quoi|qu\'est ce|qu\'est-ce que|what is|qué es|was ist|présente|about|qui est|who is|شنوة|شنية|ما هو|ce site|this site|ce site web|this website|quest ce que|qu est ce)/i', $msg)) {
            $responses = [
                'fr' => "🚀 <b>Futurix</b> est une plateforme web interactive et collaborative conçue pour collecter, gérer et analyser les idées innovantes.<br><br><b>Notre mission :</b><br>• Offrir un environnement centralisé pour soumettre des idées<br>• Permettre le suivi de l'évolution des projets<br>• Faciliter le financement participatif<br>• Créer une interaction fluide entre utilisateurs et administrateurs<br><br>Futurix transforme vos idées en projets concrets ! 💡<br><br><b>Comment ça fonctionne ?</b><br>1. 📝 Soumettez votre idée via le formulaire<br>2. ✅ Les administrateurs valident votre proposition<br>3. ⭐ Votre idée est évaluée selon son potentiel<br>4. 💰 Les utilisateurs peuvent financer votre projet<br>5. 📊 Suivez l'évolution en temps réel",
                'en' => "🚀 <b>Futurix</b> is an interactive and collaborative web platform designed to collect, manage, and analyze innovative ideas.<br><br><b>Our mission:</b><br>• Provide a centralized environment for submitting ideas<br>• Enable project evolution tracking<br>• Facilitate crowdfunding<br>• Create smooth interaction between users and administrators<br><br>Futurix transforms your ideas into concrete projects! 💡<br><br><b>How does it work?</b><br>1. 📝 Submit your idea via the form<br>2. ✅ Administrators validate your proposal<br>3. ⭐ Your idea is evaluated based on its potential<br>4. 💰 Users can fund your project<br>5. 📊 Track evolution in real-time",
                'ar' => "🚀 <b>Futurix</b> هي منصة ويب تفاعلية وتعاونية مصممة لجمع وإدارة وتحليل الأفكار المبتكرة.<br><br><b>مهمتنا:</b><br>• توفير بيئة مركزية لتقديم الأفكار<br>• تمكين تتبع تطور المشاريع<br>• تسهيل التمويل الجماعي<br>• خلق تفاعل سلس بين المستخدمين والمسؤولين<br><br>Futurix تحول أفكارك إلى مشاريع حقيقية! 💡<br><br><b>كيف يعمل؟</b><br>1. 📝 قدم فكرتك عبر النموذج<br>2. ✅ المسؤولون يحققون اقتراحك<br>3. ⭐ يتم تقييم فكرتك حسب إمكانياتها<br>4. 💰 يمكن للمستخدمين تمويل مشروعك<br>5. 📊 تابع التطور في الوقت الفعلي",
                'tn' => "🚀 <b>Futurix</b> هي منصة ويب تفاعلية وتعاونية باش تجمع وتدير وتحلل الأفكار المبتكرة.<br><br><b>مهمتنا:</b><br>• نوفرو بيئة مركزية باش تقدم أفكارك<br>• نخليوك تتبع تطور المشاريع<br>• نسهلو التمويل الجماعي<br>• نخلقو تفاعل بين المستخدمين والإدارة<br><br>Futurix تحول أفكارك لمشاريع حقيقية! 💡🇹🇳<br><br><b>كيفاش تخدم؟</b><br>1. 📝 قدم فكرتك عبر الفورم<br>2. ✅ الإدارة تحقق اقتراحك<br>3. ⭐ فكرتك تتقيم على حسب إمكانياتها<br>4. 💰 الناس تنجم تمول مشروعك<br>5. 📊 تابع التطور في الوقت الحقيقي"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // === Gestion des Idées ===
        if (preg_match('/(gestion des idées|idea management|gérer les idées|manage ideas|comment soumettre|how to submit|soumettre une idée|submit an idea|comment gérer|how to manage|كيفاش نقدم فكرة|كيف نقدم|comment gere|gestion|gérer|how can i apply|how can i put my idea|how to put idea|how to apply|comment appliquer|comment postuler|comment proposer|proposer une idée|propose an idea|appliquer|apply|postuler|put idea|submit idea|soumettre|submit)/i', $msg)) {
            $responses = [
                'fr' => "💡 <b>Comment Appliquer et Soumettre Votre Idée sur Futurix</b><br><br>Pour soumettre votre idée, suivez ces étapes :<br><br><b>1. Créer un Compte</b> 👤<br>Commencez par créer votre compte sur Futurix<br><br><b>2. Choisir Votre Rôle</b> 🎭<br>Sélectionnez votre rôle :<br>• <b>Citoyen</b> - Pour les utilisateurs individuels<br>• <b>Organisation</b> - Pour les entreprises ou groupes<br>• <b>Porteur d'idée</b> - Pour les porteurs de projets<br><br><b>3. Soumettre Votre Idée</b> 📝<br>Remplissez le formulaire de soumission avec :<br>• Titre de votre idée<br>• Description<br>• Catégorie (Technologie, Environnement, Éducation, Santé, Humaine, Autre)<br>• Niveau d'impact (Faible, Moyen, Élevé)<br>• Importance et priorité (0-100)<br>• Joindre un fichier si nécessaire<br><br><b>4. Voir les Idées</b> 👀<br>Vous pouvez consulter :<br>• Toutes les idées soumises sur la plateforme<br>• Vos idées personnelles<br><br><b>5. Gérer Vos Idées</b> ✏️<br>Vous pouvez modifier ou mettre à jour vos idées soumises à tout moment<br><br><b>6. Validation & Évaluation</b> ⭐<br>Les administrateurs examinent votre proposition, puis elle est évaluée selon son potentiel<br><br><b>7. Financement & Suivi</b> 💰<br>Une fois validée, les utilisateurs peuvent financer votre projet et vous pouvez suivre son évolution<br><br>Prêt à commencer ? Créez votre compte et choisissez votre rôle ! 🚀",
                'en' => "💡 <b>How to Apply and Submit Your Idea on Futurix</b><br><br>To submit your idea, follow these steps:<br><br><b>1. Create an Account</b> 👤<br>First, create your account on Futurix<br><br><b>2. Choose Your Role</b> 🎭<br>Select your role:<br>• <b>Citizen</b> (Citoyen) - For individual users<br>• <b>Organization</b> (Organisation) - For companies or groups<br>• <b>Idea Carrier</b> (Porteur d'idée) - For idea proposers<br><br><b>3. Submit Your Idea</b> 📝<br>Fill out the submission form with:<br>• Title of your idea<br>• Description<br>• Category (Technology, Environment, Education, Health, Human, Other)<br>• Impact level (Low, Medium, High)<br>• Importance and priority (0-100)<br>• Attach a file if needed<br><br><b>4. View Ideas</b> 👀<br>You can view:<br>• All ideas submitted on the platform<br>• Your personal ideas<br><br><b>5. Manage Your Ideas</b> ✏️<br>You can modify or update your submitted ideas at any time<br><br><b>6. Review & Evaluation</b> ⭐<br>Administrators review your proposal, then it's evaluated based on its potential<br><br><b>7. Funding & Tracking</b> 💰<br>Once validated, users can fund your project and you can track its evolution<br><br>Ready to get started? Create your account and choose your role! 🚀",
                'ar' => "💡 <b>كيفية التقديم وإرسال فكرتك على Futurix</b><br><br>لإرسال فكرتك، اتبع هذه الخطوات:<br><br><b>1. إنشاء حساب</b> 👤<br>ابدأ بإنشاء حسابك على Futurix<br><br><b>2. اختيار دورك</b> 🎭<br>اختر دورك:<br>• <b>مواطن</b> - للمستخدمين الأفراد<br>• <b>منظمة</b> - للشركات أو المجموعات<br>• <b>حامل فكرة</b> - لحاملي المشاريع<br><br><b>3. إرسال فكرتك</b> 📝<br>املأ نموذج الإرسال بـ:<br>• عنوان فكرتك<br>• الوصف<br>• الفئة (التكنولوجيا، البيئة، التعليم، الصحة، الإنسان، أخرى)<br>• مستوى التأثير (منخفض، متوسط، عالي)<br>• الأهمية والأولوية (0-100)<br>• إرفاق ملف إذا لزم الأمر<br><br><b>4. عرض الأفكار</b> 👀<br>يمكنك عرض:<br>• جميع الأفكار المرسلة على المنصة<br>• أفكارك الشخصية<br><br><b>5. إدارة أفكارك</b> ✏️<br>يمكنك تعديل أو تحديث أفكارك المرسلة في أي وقت<br><br><b>6. التحقق والتقييم</b> ⭐<br>يدقق المسؤولون اقتراحك، ثم يتم تقييمه حسب إمكانياته<br><br><b>7. التمويل والمتابعة</b> 💰<br>بمجرد التحقق، يمكن للمستخدمين تمويل مشروعك ويمكنك متابعة تطوره<br><br>هل أنت مستعد للبدء؟ أنشئ حسابك واختر دورك! 🚀",
                'tn' => "💡 <b>كيفاش تقدم وترسل فكرتك على Futurix</b> 🇹🇳<br><br>باش ترسل فكرتك، اتبع هاذ الخطوات:<br><br><b>1. إنشاء حساب</b> 👤<br>ابدأ بإنشاء حسابك على Futurix<br><br><b>2. اختيار دورك</b> 🎭<br>اختر دورك:<br>• <b>مواطن</b> - للمستخدمين الأفراد<br>• <b>منظمة</b> - للشركات أو المجموعات<br>• <b>حامل فكرة</b> - لحاملي المشاريع<br><br><b>3. إرسال فكرتك</b> 📝<br>عبي الفورم بـ:<br>• عنوان فكرتك<br>• الوصف<br>• الفئة (التكنولوجيا، البيئة، التعليم، الصحة، الإنسان، أخرى)<br>• مستوى التأثير (منخفض، متوسط، عالي)<br>• الأهمية والأولوية (0-100)<br>• إرفاق ملف إذا لزم الأمر<br><br><b>4. عرض الأفكار</b> 👀<br>تنجم تشوف:<br>• جميع الأفكار المرسلة على المنصة<br>• أفكارك الشخصية<br><br><b>5. إدارة أفكارك</b> ✏️<br>تنجم تعدل أو تحدث أفكارك المرسلة في أي وقت<br><br><b>6. التحقق والتقييم</b> ⭐<br>الإدارة تفحص اقتراحك، ثم يتقيم على حسب إمكانياته<br><br><b>7. التمويل والمتابعة</b> 💰<br>بمجرد التحقق، الناس تنجم تمول مشروعك وتنجم تتبع تطوره<br><br>مستعد تبدأ؟ أنشئ حسابك واختر دورك! 🚀🔥"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // === Équipe Futurix ===
        if (preg_match('/(équipe|team|membre|member|qui travaille|who works|développeur|developer|créateur|creator|qui sont|who are|qui a créé|who created|qui a fait|who made|الفريق|شكون الفريق|شكون يخدم|qui sont les membres|members|qui sont les développeurs)/i', $msg)) {
            $responses = [
                'fr' => "👥 <b>L'Équipe Futurix</b><br><br>Notre plateforme est développée par une équipe talentueuse :<br><br>🧑‍💻 <b>Syrine Chekki</b><br>🧑‍💻 <b>Ahmed Marnaoui</b><br>🧑‍💻 <b>Ghada Souissi</b><br>🧑‍💻 <b>Sinda Dhaou</b><br>🧑‍💻 <b>Mohamed Yassine Amri</b><br>🧑‍💻 <b>Yacine Belgacem</b><br><br>Une équipe passionnée et dévouée à l'innovation ! 💪",
                'en' => "👥 <b>The Futurix Team</b><br><br>Our platform is developed by a talented team:<br><br>🧑‍💻 <b>Syrine Chekki</b><br>🧑‍💻 <b>Ahmed Marnaoui</b><br>🧑‍💻 <b>Ghada Souissi</b><br>🧑‍💻 <b>Sinda Dhaou</b><br>🧑‍💻 <b>Mohamed Yassine Amri</b><br>🧑‍💻 <b>Yacine Belgacem</b><br><br>A passionate team dedicated to innovation! 💪",
                'ar' => "👥 <b>فريق Futurix</b><br><br>منصتنا مطورة من قبل فريق موهوب:<br><br>🧑‍💻 <b>سيرين شكي</b><br>🧑‍💻 <b>أحمد مرناوي</b><br>🧑‍💻 <b>غادة سويسي</b><br>🧑‍💻 <b>سندة ضاوي</b><br>🧑‍💻 <b>محمد ياسين عمري</b><br>🧑‍💻 <b>ياسين بلقاسم</b><br><br>فريق شغوف ومكرس للابتكار! 💪",
                'tn' => "👥 <b>الفريق متاع Futurix</b> 🇹🇳<br><br>المنصة متاعنا مطورة من فريق تونسي موهوب برشا:<br><br>🧑‍💻 <b>سيرين شكي</b><br>🧑‍💻 <b>أحمد مرناوي</b><br>🧑‍💻 <b>غادة سويسي</b><br>🧑‍💻 <b>سندة ضاوي</b><br>🧑‍💻 <b>محمد ياسين عمري</b><br>🧑‍💻 <b>ياسين بلقاسم</b><br><br>فريق يحب الابتكار وخدام بجد! 💪🔥",
                'es' => "👥 <b>El Equipo Futurix</b><br><br>Nuestra plataforma está desarrollada por un equipo talentoso:<br><br>🧑‍💻 <b>Syrine Chekki</b><br>🧑‍💻 <b>Ahmed Marnaoui</b><br>🧑‍💻 <b>Ghada Souissi</b><br>🧑‍💻 <b>Sinda Dhaou</b><br>🧑‍💻 <b>Mohamed Yassine Amri</b><br>🧑‍💻 <b>Yacine Belgacem</b><br><br>¡Un equipo apasionado dedicado a la innovación! 💪",
                'de' => "👥 <b>Das Futurix-Team</b><br><br>Unsere Plattform wird von einem talentierten Team entwickelt:<br><br>🧑‍💻 <b>Syrine Chekki</b><br>🧑‍💻 <b>Ahmed Marnaoui</b><br>🧑‍💻 <b>Ghada Souissi</b><br>🧑‍💻 <b>Sinda Dhaou</b><br>🧑‍💻 <b>Mohamed Yassine Amri</b><br>🧑‍💻 <b>Yacine Belgacem</b><br><br>Ein leidenschaftliches Team für Innovation! 💪"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // === Financement ===
        if (preg_match('/(financement|funding|argent|money|donner|donate|donation|contribuer|contribute|investir|invest|فلوس|تمويل|كيفاش نمول|comment financer|how to fund)/i', $msg)) {
            $responses = [
                'fr' => "💰 <b>Financement sur Futurix</b><br><br>Futurix permet le financement participatif :<br><br><b>Comment ça marche ?</b><br>• Parcourez les idées validées<br>• Choisissez les projets à soutenir<br>• Contribuez financièrement<br>• Suivez l'utilisation des fonds<br><br><b>Pourquoi financer ?</b><br>• Soutenez l'innovation<br>• Participez à des projets prometteurs<br>• Faites partie du changement<br><br>Ensemble, transformons les idées en réalité ! 🚀",
                'en' => "💰 <b>Funding on Futurix</b><br><br>Futurix enables crowdfunding:<br><br><b>How does it work?</b><br>• Browse validated ideas<br>• Choose projects to support<br>• Contribute financially<br>• Track fund usage<br><br><b>Why fund?</b><br>• Support innovation<br>• Participate in promising projects<br>• Be part of the change<br><br>Together, let's turn ideas into reality! 🚀",
                'tn' => "💰 <b>التمويل في Futurix</b> 🇹🇳<br><br>Futurix تخليك تمول الأفكار الي تعجبك:<br><br><b>كيفاش تخدم؟</b><br>• شوف الأفكار الي متحققة<br>• اختار المشاريع الي تحب تدعمها<br>• ساهم بالفلوس<br>• تابع كيفاش تستعمل الفلوس<br><br><b>علاش تمول؟</b><br>• ادعم الابتكار<br>• شارك في مشاريع واعدة<br>• كون جزء من التغيير<br><br>مع بعضنا، نحولو الأفكار لحقيقة! 🚀🔥"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // =============================================
        // SALUTATIONS MULTILINGUES
        // =============================================
        if (preg_match('/(bonjour|salut|hello|hi|hey|coucou|bonsoir|good morning|good evening|مرحبا|السلام عليكم|hola|buenos|guten tag|hallo)/i', $msg)) {
            $responses = [
                'fr' => "Bonjour et bienvenue sur Futurix ! 👋<br><br>Je suis votre assistant virtuel. Je peux vous aider avec :<br>• 💡 La plateforme Futurix<br>• 📝 La gestion des idées<br>• 👥 Notre équipe<br>• 💰 Le financement<br>• 🌍 Et bien plus encore !<br><br>Comment puis-je vous aider ?",
                'en' => "Hello and welcome to Futurix! 👋<br><br>I'm your virtual assistant. I can help you with:<br>• 💡 The Futurix platform<br>• 📝 Idea management<br>• 👥 Our team<br>• 💰 Funding<br>• 🌍 And much more!<br><br>How can I help you?",
                'ar' => "مرحباً وأهلاً بك في Futurix! 👋<br><br>أنا مساعدك الافتراضي. يمكنني مساعدتك في:<br>• 💡 منصة Futurix<br>• 📝 إدارة الأفكار<br>• 👥 فريقنا<br>• 💰 التمويل<br>• 🌍 والمزيد!<br><br>كيف يمكنني مساعدتك؟",
                'tn' => "أهلا وسهلا بيك في Futurix! 👋🇹🇳<br><br>أنا المساعد الافتراضي متاعك. نجم نعاونك في:<br>• 💡 منصة Futurix<br>• 📝 إدارة الأفكار<br>• 👥 الفريق متاعنا<br>• 💰 التمويل<br>• 🌍 وبرشا حاجات أخرى!<br><br>شنوة تحب تعرف؟",
                'es' => "¡Hola y bienvenido a Futurix! 👋<br><br>Soy tu asistente virtual. Puedo ayudarte con:<br>• 💡 La plataforma Futurix<br>• 📝 Gestión de ideas<br>• 👥 Nuestro equipo<br>• 💰 Financiación<br>• 🌍 ¡Y mucho más!<br><br>¿Cómo puedo ayudarte?",
                'de' => "Hallo und willkommen bei Futurix! 👋<br><br>Ich bin Ihr virtueller Assistent. Ich kann Ihnen helfen mit:<br>• 💡 Die Futurix-Plattform<br>• 📝 Ideenmanagement<br>• 👥 Unser Team<br>• 💰 Finanzierung<br>• 🌍 Und vieles mehr!<br><br>Wie kann ich Ihnen helfen?"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // === Qui es-tu === (désactivé - utilise l'IA maintenant)
        // Les questions sur l'identité du chatbot seront maintenant gérées par l'IA
        
        // =============================================
        // EXPRESSIONS TUNISIENNES
        // =============================================
        if (preg_match('/(برشا|barcha|barchaa)/i', $msg)) {
            $_SESSION['lang'] = 'tn';
            return "ايه برشا! 😄🇹🇳 شنوة تحب تعرف؟";
        }
        
        if (preg_match('/(يزي|yezzi|خلاص|كفى)/i', $msg)) {
            return "ماشي مشكل! 😊 إذا تحتاج حاجة أخرى، أنا هنا. يعيشك! 🇹🇳";
        }
        
        if (preg_match('/(فما|famma|كاين)/i', $msg)) {
            return "ايه فما برشا حاجات! 😊 شنوة تحب تعرف بالضبط؟ 🇹🇳";
        }
        
        if (preg_match('/(باهي|behi|bahi|مليح|mlih)/i', $msg)) {
            return "باهي برشا! 😊👍 شنوة نجم نعاونك فيه توا؟ 🇹🇳";
        }
        
        if (preg_match('/(انشالله|inchallah|ان شاء الله)/i', $msg)) {
            return "ان شاء الله! 🤲 ربي يوفقك. شنوة تحب تعرف على Futurix؟ 🇹🇳";
        }
        
        if (preg_match('/(خويا|khouya|خوي|صاحبي|sahbi)/i', $msg)) {
            $_SESSION['lang'] = 'tn';
            return "أهلا خويا! 🤝🇹🇳 كيفاش نجم نعاونك اليوم؟";
        }
        
        
        // Merci
        if (preg_match('/(merci|thank|thanks|gracias|danke|شكرا|يعيشك|sahit)/i', $msg)) {
            $responses = [
                'fr' => "Avec plaisir ! 😊 L'équipe Futurix est toujours là pour vous aider. N'hésitez pas si vous avez d'autres questions !",
                'en' => "You're welcome! 😊 The Futurix team is always here to help. Feel free to ask more questions!",
                'ar' => "على الرحب والسعة! 😊 فريق Futurix دائماً هنا للمساعدة.",
                'tn' => "يعيشك! 😊🇹🇳 فريق Futurix ديما هنا باش يعاونك. إذا تحتاج حاجة أخرى، قلي!",
                'es' => "¡De nada! 😊 El equipo Futurix siempre está aquí para ayudar.",
                'de' => "Gern geschehen! 😊 Das Futurix-Team ist immer für Sie da."
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // Au revoir
        if (preg_match('/(au revoir|goodbye|bye|adiós|auf wiedersehen|مع السلامة|بسلامة|beslama|à bientôt|see you)/i', $msg)) {
            $responses = [
                'fr' => "Au revoir et à bientôt sur Futurix ! 👋<br><br><b>Votre idée peut changer le monde !</b> 🚀<br><br>L'équipe vous souhaite une excellente journée ! ✨",
                'en' => "Goodbye and see you soon on Futurix! 👋<br><br><b>Your idea can change the world!</b> 🚀<br><br>The team wishes you a great day! ✨",
                'ar' => "إلى اللقاء ونراك قريباً على Futurix! 👋<br><br><b>فكرتك يمكن أن تغير العالم!</b> 🚀",
                'tn' => "بالسلامة وإلى اللقاء! 👋🇹🇳<br><br><b>فكرتك تنجم تغير العالم!</b> 🚀<br><br>الفريق يتمنالك نهار باهي! ✨",
                'es' => "¡Adiós y hasta pronto en Futurix! 👋<br><br><b>¡Tu idea puede cambiar el mundo!</b> 🚀",
                'de' => "Auf Wiedersehen und bis bald bei Futurix! 👋<br><br><b>Ihre Idee kann die Welt verändern!</b> 🚀"
            ];
            return $responses[$lang] ?? $responses['fr'];
        }
        
        // Aide (désactivé - utilise l'IA maintenant)
        // Les questions d'aide seront maintenant gérées par l'IA
        
        // Si aucune réponse préprogrammée trouvée, retourner false pour utiliser l'IA
        // L'IA gérera toutes les questions sur Futurix et redirigera les autres
        return false;
    }
    */
    
    // Traitement des requêtes POST (messages du chatbot)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
        header('Content-Type: application/json; charset=utf-8');
        
        $userMessage = trim($_POST['message']);
    
    $response = generateResponse($userMessage);
    $_SESSION['chat_history'][] = ['user' => $userMessage, 'ai' => $response, 'time' => date('H:i')];
    
    echo json_encode(['response' => $response, 'time' => date('H:i')], JSON_UNESCAPED_UNICODE);
    exit;
}


if (isset($_GET['clear'])) {
    $_SESSION['chat_history'] = [];
    $_SESSION['lang'] = 'fr';
    // Ne pas rediriger, juste supprimer
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Futurix - Assistant IA Intelligent</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
html,body{font-family:'Segoe UI',Arial,sans-serif;height:100%;overflow-x:hidden}
body{background-image:linear-gradient(rgba(0,0,0,0.5),rgba(0,0,0,0.5)),url('bg.jpeg');background-size:cover;background-position:center;background-attachment:fixed;color:#fff;display:flex;flex-direction:column}

.header{display:flex;justify-content:space-between;align-items:center;padding:15px 40px;background:linear-gradient(90deg,rgba(13,31,24,0.95),rgba(15,95,55,0.95));z-index:100;backdrop-filter:blur(10px)}
.header .logo{font-size:1.6rem;font-weight:bold}
.header .logo span{color:#00ff7f}
.header nav ul{display:flex;list-style:none;gap:25px}
.header nav ul li a{color:#fff;text-decoration:none;font-size:0.95rem;transition:color 0.3s}
.header nav ul li a:hover{color:#00ff7f}

.main-container{flex:1;display:flex;justify-content:center;align-items:flex-start;padding:20px}
.chat-box{width:100%;max-width:900px;background:rgba(0,0,0,0.85);border-radius:20px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 10px 40px rgba(0,0,0,0.5);border:1px solid rgba(0,255,127,0.2)}

.chat-header{background:linear-gradient(135deg,rgba(13,31,24,0.98),rgba(15,95,55,0.98));padding:20px 25px;display:flex;align-items:center;justify-content:space-between;border-bottom:2px solid rgba(0,255,127,0.3)}
.chat-header-left{display:flex;align-items:center;gap:15px}
.ai-avatar{width:55px;height:55px;background:linear-gradient(135deg,#00ff7f,#0f5f37);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.8rem;box-shadow:0 0 25px rgba(0,255,127,0.6);animation:pulse 2s infinite}
@keyframes pulse{0%,100%{box-shadow:0 0 25px rgba(0,255,127,0.6)}50%{box-shadow:0 0 35px rgba(0,255,127,0.9)}}
.chat-header-info h2{font-size:1.2rem;margin-bottom:5px}
.chat-header-info .status{font-size:0.85rem;color:#00ff7f;display:flex;align-items:center;gap:5px}
.status-dot{width:8px;height:8px;background:#00ff7f;border-radius:50%;animation:blink 1.5s infinite}
@keyframes blink{0%,100%{opacity:1}50%{opacity:0.5}}
.header-btns{display:flex;gap:8px;flex-wrap:wrap}
.lang-btn,.clear-btn,.back-btn{background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.3);color:#fff;padding:6px 10px;border-radius:8px;cursor:pointer;font-size:0.75rem;transition:all 0.3s;text-decoration:none;display:inline-block}
.lang-btn:hover{background:rgba(0,255,127,0.3);border-color:#00ff7f}
.clear-btn:hover{background:rgba(255,0,0,0.3);border-color:rgba(255,0,0,0.5)}
.back-btn:hover{background:rgba(0,255,127,0.3);border-color:#00ff7f}

.messages{flex:1;padding:25px;overflow-y:auto;display:flex;flex-direction:column;gap:15px;min-height:380px;max-height:480px;scroll-behavior:smooth}
.msg{max-width:80%;padding:15px 20px;border-radius:18px;line-height:1.7;animation:slideIn 0.3s ease}
@keyframes slideIn{from{opacity:0;transform:translateY(15px)}to{opacity:1;transform:translateY(0)}}
.msg.user{background:linear-gradient(135deg,rgba(15,95,55,0.9),rgba(10,70,40,0.9));align-self:flex-end;border-bottom-right-radius:5px}
.msg.ai{background:linear-gradient(135deg,rgba(40,40,40,0.95),rgba(30,30,30,0.95));align-self:flex-start;border-bottom-left-radius:5px;border-left:4px solid #00ff7f}
.msg .time{font-size:0.7rem;color:rgba(255,255,255,0.4);margin-top:10px;display:block;text-align:right}

.typing{display:none;align-items:center;gap:10px;padding:15px 20px;background:linear-gradient(135deg,rgba(40,40,40,0.95),rgba(30,30,30,0.95));border-radius:18px;border-left:4px solid #00ff7f;align-self:flex-start}
.typing.active{display:flex}
.typing-text{color:rgba(255,255,255,0.7);font-size:0.9rem;font-style:italic}
.typing span{width:8px;height:8px;background:#00ff7f;border-radius:50%;animation:bounce 1.4s infinite;box-shadow:0 0 8px rgba(0,255,127,0.6)}
.typing span:nth-child(2){animation-delay:0.2s}
.typing span:nth-child(3){animation-delay:0.4s}
@keyframes bounce{0%,80%,100%{transform:scale(0.6);opacity:0.4}40%{transform:scale(1.2);opacity:1}}

.suggestions{padding:12px 20px;border-top:1px solid rgba(0,255,127,0.15);display:flex;gap:8px;flex-wrap:wrap;background:rgba(0,0,0,0.3)}
.suggest-btn{padding:8px 14px;border:1px solid rgba(0,255,127,0.4);border-radius:20px;background:transparent;color:#00ff7f;cursor:pointer;font-size:0.8rem;transition:all 0.3s}
.suggest-btn:hover{background:rgba(0,255,127,0.15);transform:translateY(-2px)}

.input-area{padding:20px 25px;background:rgba(0,0,0,0.5);display:flex;gap:12px;align-items:flex-end;border-top:1px solid rgba(0,255,127,0.2)}
.input-area textarea{flex:1;padding:15px 20px;border-radius:15px;border:2px solid rgba(0,255,127,0.3);background:rgba(15,95,55,0.2);color:#fff;font-size:1rem;resize:none;font-family:inherit;transition:border-color 0.3s}
.input-area textarea::placeholder{color:rgba(255,255,255,0.5)}
.input-area textarea:focus{outline:none;border-color:rgba(0,255,127,0.7)}
.send-btn{padding:15px 30px;border:none;border-radius:15px;background:linear-gradient(135deg,#00ff7f,#0f5f37);color:#fff;font-weight:bold;cursor:pointer;font-size:1rem;transition:all 0.3s}
.send-btn:hover{transform:translateY(-2px);box-shadow:0 5px 20px rgba(0,255,127,0.4)}
.send-btn:disabled{opacity:0.5;cursor:not-allowed}

#loader{position:fixed;top:0;left:0;width:100%;height:100%;background:linear-gradient(135deg,#0a0f0d 0%,#1a2520 100%);display:flex;justify-content:center;align-items:center;z-index:9999;flex-direction:column;transition:opacity 0.5s}
.loader-ring{position:relative;width:120px;height:120px}
.loader-ring::before,.loader-ring::after{content:'';position:absolute;border-radius:50%}
.loader-ring::before{top:0;left:0;right:0;bottom:0;border:3px solid transparent;border-top-color:#00ff7f;animation:spin 1.2s linear infinite}
.loader-ring::after{top:15px;left:15px;right:15px;bottom:15px;border:3px solid transparent;border-top-color:#138f5d;animation:spin 1.8s linear infinite reverse}
.loader-logo{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-size:1.8rem;font-weight:800;color:#00ff7f;text-shadow:0 0 30px rgba(0,255,127,0.6)}
@keyframes spin{to{transform:rotate(360deg)}}
.loader-text{margin-top:30px;font-size:1rem;color:#00ff7f;font-weight:500;letter-spacing:3px;text-transform:uppercase;animation:pulse 1.5s ease-in-out infinite}
@keyframes pulse{0%,100%{opacity:0.5}50%{opacity:1}}

.messages::-webkit-scrollbar{width:6px}
.messages::-webkit-scrollbar-track{background:rgba(0,0,0,0.2)}
.messages::-webkit-scrollbar-thumb{background:rgba(0,255,127,0.5);border-radius:10px}

.welcome-text{text-align:center;padding:40px 20px;color:rgba(255,255,255,0.7)}
.welcome-text h3{color:#00ff7f;margin-bottom:15px;font-size:1.4rem}
.welcome-text p{margin-bottom:10px;line-height:1.6}

@media(max-width:768px){
.header{flex-direction:column;padding:15px;gap:15px}
.header nav ul{gap:15px;flex-wrap:wrap;justify-content:center}
.chat-box{margin:10px;border-radius:15px}
.msg{max-width:90%}
.input-area{flex-direction:column}
.send-btn{width:100%}
.suggestions{justify-content:center}
.header-btns{justify-content:center}
}
</style>
</head>
<body>

<div id="loader">
  <div class="loader-ring">
    <span class="loader-logo">F</span>
  </div>
  <div class="loader-text">Chargement</div>
</div>

<div class="header">
  <div class="logo"><span>Futurix</span> AI Assistant</div>
  <nav>
    <ul>
      <li><a href="index_okhra.html">Accueil</a></li>
      <li><a href="about.html">À propos</a></li>
      <li><a href="projects.html">Projets</a></li>
      <li><a href="contact.html">Contact</a></li>
      <li><a href="connect.html">Connecter</a></li>
    </ul>
  </nav>
</div>

<div class="main-container">
  <div class="chat-box">
    <div class="chat-header">
      <div class="chat-header-left">
        <div class="ai-avatar">🤖</div>
        <div class="chat-header-info">
          <h2>Futurix AI Assistant</h2>
          <div class="status"><span class="status-dot"></span> En ligne - Multilingue 🇫🇷🇬🇧🇹🇳🇸🇦</div>
        </div>
      </div>
      <div class="header-btns">
        <a href="frontoffice.php" class="back-btn" title="Retour">← Retour</a>
        <button class="lang-btn" onclick="q('Parle en français')">🇫🇷</button>
        <button class="lang-btn" onclick="q('Speak English')">🇬🇧</button>
        <button class="lang-btn" onclick="q('Parle tunisien')">🇹🇳</button>
        <button class="lang-btn" onclick="q('بالعربية')">🇸🇦</button>
        <button class="lang-btn" onclick="q('Habla español')">🇪🇸</button>
        <a href="?clear=1" class="clear-btn">🗑️</a>
      </div>
    </div>

    <div class="messages" id="messages">
      <?php if (empty($_SESSION['chat_history'])): ?>
      <div class="welcome-text">
        <p>💬 Écrivez votre message ci-dessous pour commencer la conversation...</p>
      </div>
      <?php else: ?>
        <?php foreach ($_SESSION['chat_history'] as $chat): ?>
        <div class="msg user"><?= htmlspecialchars($chat['user']) ?><span class="time"><?= $chat['time'] ?></span></div>
        <div class="msg ai"><?= $chat['ai'] ?><span class="time"><?= $chat['time'] ?></span></div>
        <?php endforeach; ?>
      <?php endif; ?>
      
      <div class="typing" id="typing"><span class="typing-text">Réflexion</span><span></span><span></span><span></span></div>
    </div>

    <div class="suggestions">
      <button class="suggest-btn" onclick="q('Aslema')">🇹🇳 Aslema</button>
      <button class="suggest-btn" onclick="q('C\'est quoi Futurix ?')">🚀 Futurix</button>
      <button class="suggest-btn" onclick="q('شكون الفريق؟')">👥 الفريق</button>
      <button class="suggest-btn" onclick="q('كيفاش نقدم فكرة؟')">💡 فكرة</button>
      <button class="suggest-btn" onclick="q('Comment financer ?')">💰 Financement</button>
      <button class="suggest-btn" onclick="q('Aide')">🆘 Aide</button>
    </div>

    <div class="input-area">
      <textarea id="userInput" placeholder="Écrivez votre message... (Aslema, Bonjour, Hello...)" rows="1" onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();send()}"></textarea>
      <button class="send-btn" id="sendBtn" onclick="send()">Envoyer ➤</button>
    </div>
    
    <!-- Badge Chatbot -->
    <div style="text-align:center;padding:12px 20px;background:rgba(0,0,0,0.4);border-top:1px solid rgba(0,255,127,0.2);">
      <div style="display:inline-flex;align-items:center;gap:10px;padding:8px 18px;background:linear-gradient(135deg,rgba(0,255,127,0.15),rgba(15,95,55,0.15));border-radius:20px;border:1px solid rgba(0,255,127,0.3);">
        <span style="font-size:1.3rem;">🤖</span>
        <div style="text-align:left;">
          <div style="font-weight:bold;color:#00ff7f;font-size:0.85rem;">Assistant IA Futurix</div>
          <div style="font-size:0.7rem;color:rgba(255,255,255,0.6);">Chatbot intelligent multilingue</div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Détecter une nouvelle visite
window.onload=()=>{
  // Vérifier si c'est une nouvelle visite (fermeture et réouverture du navigateur)
  const lastVisit = sessionStorage.getItem('last_visit');
  const now = Date.now();
  
  // Si pas de dernière visite ou plus de 1 seconde depuis la dernière visite = nouvelle session
  if (!lastVisit || (now - parseInt(lastVisit)) > 1000) {
    // Nouvelle visite - l'historique a déjà été supprimé côté serveur
    sessionStorage.setItem('last_visit', now.toString());
  }
  
  setTimeout(()=>{
    document.getElementById('loader').style.opacity='0';
    setTimeout(()=>document.getElementById('loader').style.display='none',300);
    scroll();
  },1000);
};

const ta=document.getElementById('userInput');
ta.addEventListener('input',function(){this.style.height='auto';this.style.height=Math.min(this.scrollHeight,120)+'px'});

function q(t){ta.value=t;send()}

function send(){
  const msg=ta.value.trim();
  if(!msg)return;
  
  // Remove welcome text if exists
  const welcome = document.querySelector('.welcome-text');
  if(welcome) welcome.remove();
  
  add(msg,'user');
  ta.value='';ta.style.height='auto';
  document.getElementById('typing').classList.add('active');
  document.getElementById('sendBtn').disabled=true;
  scroll();
  
  // Délai minimum pour montrer l'animation de réflexion (1-2 secondes)
  const minDelay = 1000 + Math.random() * 1000; // Entre 1 et 2 secondes
  const startTime = Date.now();
  
  fetch('',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'message='+encodeURIComponent(msg)})
  .then(r=>r.json())
  .then(d=>{
    const elapsed = Date.now() - startTime;
    const remainingDelay = Math.max(0, minDelay - elapsed);
    
    setTimeout(()=>{
    document.getElementById('typing').classList.remove('active');
    document.getElementById('sendBtn').disabled=false;
    add(d.response,'ai',d.time);
    }, remainingDelay);
  })
  .catch(()=>{
    const elapsed = Date.now() - startTime;
    const remainingDelay = Math.max(0, minDelay - elapsed);
    
    setTimeout(()=>{
    document.getElementById('typing').classList.remove('active');
    document.getElementById('sendBtn').disabled=false;
    add("Désolé, une erreur s'est produite. Réessayez.",'ai');
    }, remainingDelay);
  });
}

function add(t,type,time){
  const div=document.createElement('div');
  div.className='msg '+type;
  div.innerHTML=t+'<span class="time">'+(time||new Date().toLocaleTimeString('fr-FR',{hour:'2-digit',minute:'2-digit'}))+'</span>';
  document.getElementById('messages').insertBefore(div,document.getElementById('typing'));
  scroll();
}

function scroll(){setTimeout(()=>document.getElementById('messages').scrollTop=document.getElementById('messages').scrollHeight,100)}
</script>

</body>
</html>
?>
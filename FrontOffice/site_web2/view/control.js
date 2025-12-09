// ===== SIGNUP FORM =====
function initSignupForm() {
    const userTypeSelect = document.getElementById('user_type');
    const mainFields = document.getElementById('main-fields');
    const porteurDonateurFields = document.getElementById('porteur-donateur-fields');
    const entrepriseFields = document.getElementById('entreprise-fields');

    if (!userTypeSelect || !mainFields) return;

    function updateFields() {
        const userType = userTypeSelect.value;
        
        if (userType === '') {
            mainFields.classList.remove('active');
            return;
        }
        
        mainFields.classList.add('active');
        
        if (porteurDonateurFields) porteurDonateurFields.classList.remove('active');
        if (entrepriseFields) entrepriseFields.classList.remove('active');
        
        // Email is now always visible for all user types - Force display with !important
        const emailLabel = document.getElementById('email-label');
        const emailInput = document.getElementById('email');
        if (emailLabel) {
            emailLabel.setAttribute('style', 'display: block !important; visibility: visible !important; color: #fff; margin-bottom: 5px; font-weight: bold;');
        }
        if (emailInput) {
            emailInput.setAttribute('style', 'display: block !important; visibility: visible !important; width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid rgba(255, 255, 255, 0.3); border-radius: 4px; font-size: 16px; background-color: rgba(255, 255, 255, 0.9);');
            emailInput.required = true;
        }
        
        if (userType === 'porteur' || userType === 'donateur') {
            if (porteurDonateurFields) porteurDonateurFields.classList.add('active');
        } else if (userType === 'entreprise') {
            if (entrepriseFields) entrepriseFields.classList.add('active');
        }
    }

    userTypeSelect.addEventListener('change', updateFields);
    controleSaisie();
}

function controleSaisie() {
    // Validation nom et prenom
    const nomField = document.getElementById('nom');
    const prenomField = document.getElementById('prenom');
    
    const validateNameField = (field) => {
        field.addEventListener('input', function() {
            let value = this.value;
            let lettersOnly = '';
            
            for (let i = 0; i < value.length; i++) {
                const charCode = value.charCodeAt(i);
                if ((charCode >= 65 && charCode <= 90) || (charCode >= 97 && charCode <= 122)) {
                    lettersOnly += value[i];
                }
            }
            
            if (lettersOnly.length > 0) {
                let firstChar = lettersOnly[0].toUpperCase();
                let rest = lettersOnly.slice(1).toLowerCase();
                this.value = firstChar + rest;
            } else {
                this.value = '';
            }
        });
    };
    
    if (nomField) validateNameField(nomField);
    if (prenomField) validateNameField(prenomField);
    
    // Validation mot de passe
    const passwordField = document.getElementById('password');
    const confirmPasswordField = document.getElementById('confirm_password');
    
    if (passwordField) {
        let strengthIndicator = document.getElementById('password-strength');
        if (!strengthIndicator) {
            strengthIndicator = document.createElement('div');
            strengthIndicator.id = 'password-strength';
            strengthIndicator.style.marginTop = '5px';
            strengthIndicator.style.fontSize = '14px';
            passwordField.parentNode.insertBefore(strengthIndicator, passwordField.nextSibling);
        }
        
        passwordField.addEventListener('input', function() {
            const password = this.value;
            
            if (password.length > 0) {
                let strength = 0;
                
                if (password.length >= 8) strength++;
                if (password.length >= 12) strength++;
                if (/[a-z]/.test(password)) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^a-zA-Z0-9]/.test(password)) strength++;
                
                let level, emoji, color;
                if (strength <= 2) {
                    level = 'faible';
                    emoji = '🔴';
                    color = '#d32f2f';
                } else if (strength <= 4) {
                    level = 'moyen';
                    emoji = '🟡';
                    color = '#f57c00';
                } else {
                    level = 'fort';
                    emoji = '🟢';
                    color = '#388e3c';
                }
                
                strengthIndicator.textContent = emoji + ' Mot de passe ' + level;
                strengthIndicator.style.color = color;
            } else {
                strengthIndicator.textContent = '';
            }
            
            validatePasswordMatch();
        });
    }
    
    if (confirmPasswordField) {
        confirmPasswordField.addEventListener('input', validatePasswordMatch);
    }
    
    function validatePasswordMatch() {
        if (passwordField && confirmPasswordField) {
            const password = passwordField.value;
            const confirm = confirmPasswordField.value;
            
            if (confirm.length > 0) {
                if (password !== confirm) {
                    confirmPasswordField.setCustomValidity('Les mots de passe ne correspondent pas');
                } else {
                    confirmPasswordField.setCustomValidity('');
                }
            }
        }
    }
    
    // Validation email - Accept any valid email format (.com, .tn, .fr, etc.)
    const emailField = document.getElementById('email');
    if (emailField) {
        const validateEmail = () => {
            const value = emailField.value.trim();
            if (value.length > 0) {
                // Regex pour accepter n'importe quelle extension de domaine valide
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    emailField.setCustomValidity("Veuillez entrer une adresse email valide (ex: nom@domaine.com, nom@domaine.tn)");
                } else {
                    emailField.setCustomValidity('');
                }
            } else {
                emailField.setCustomValidity('');
            }
        };
        
        emailField.addEventListener('input', validateEmail);
        emailField.addEventListener('blur', validateEmail);
    }
}

function handleSignupForm() {
    const signupForm = document.getElementById('signupForm');
    if (!signupForm) return;

    signupForm.addEventListener('submit', async function(e) {
        e.preventDefault();

        const userType = document.getElementById('user_type').value;
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;

        if (password !== confirmPassword) {
            alert('Les mots de passe ne correspondent pas');
            return;
        }

        // Email is required for all user types
        const email = document.getElementById('email').value.trim();
        if (!email) {
            alert('L\'email est obligatoire');
            return;
        }
        // Validate email format
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            alert('Veuillez entrer une adresse email valide');
            return;
        }

        const formData = new FormData();
        formData.append('user_type', userType);
        formData.append('username', username);
        formData.append('password', password);
        formData.append('confirm_password', confirmPassword);
        formData.append('email', email);

        if (userType === 'porteur' || userType === 'donateur') {
            formData.append('nom', document.getElementById('nom').value);
            formData.append('prenom', document.getElementById('prenom').value);
            formData.append('date_naissance', document.getElementById('date_naissance').value);
        } else if (userType === 'entreprise') {
            formData.append('nom_entreprise', document.getElementById('nom_entreprise').value);
            formData.append('lieu', document.getElementById('lieu').value);
            formData.append('domaine', document.getElementById('domaine').value);
        }

        const submitBtn = signupForm.querySelector('input[type="submit"]');
        const originalValue = submitBtn.value;
        submitBtn.disabled = true;
        submitBtn.value = 'Inscription en cours...';

        try {
            const response = await fetch('../../../../index.php?controller=Auth&action=signup', {
                method: 'POST',
                body: formData
            });
            
            // Get response text first to check for errors
            const responseText = await response.text();
            console.log('Signup response status:', response.status);
            console.log('Signup response text:', responseText);
            
            // Check if response is OK
            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}: ${response.statusText}`);
            }
            
            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                console.error('JSON parse error:', parseError);
                console.error('Response was:', responseText);
                console.error('Response length:', responseText.length);
                // Try to extract error message from HTML if it's an error page
                const errorMatch = responseText.match(/<title>(.*?)<\/title>/i) || responseText.match(/Erreur[^<]*/i);
                const errorMsg = errorMatch ? errorMatch[0] : 'Réponse invalide du serveur';
                throw new Error('Invalid JSON response from server. ' + errorMsg + '\n\nResponse: ' + responseText.substring(0, 200));
            }
            
            submitBtn.disabled = false;
            submitBtn.value = originalValue;
            
            if (result.success) {
                alert('Inscription réussie !');
                signupForm.reset();
                document.getElementById('main-fields').classList.remove('active');
            } else {
                alert(result.message || 'Erreur lors de l\'inscription');
            }
        } catch (error) {
            submitBtn.disabled = false;
            submitBtn.value = originalValue;
            console.error('Erreur complète signup:', error);
            console.error('Stack:', error.stack);
            alert('Erreur de connexion au serveur: ' + (error.message || 'Erreur inconnue') + '\n\nVérifiez la console pour plus de détails.');
        }
    });
}

// ===== LOGIN FORM =====
function initLoginForm() {
    const userTypeSelect = document.getElementById('user_type');
    const mainFields = document.getElementById('main-fields');

    if (!userTypeSelect || !mainFields) return;

    userTypeSelect.addEventListener('change', function() {
        if (this.value === '') {
            mainFields.classList.remove('active');
        } else {
            mainFields.classList.add('active');
        }
    });
}

function handleLoginForm() {
    const loginForm = document.getElementById('loginForm');
    if (!loginForm) {
        console.error('Login form not found!');
        return;
    }

    console.log('Login form handler attached');
    loginForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        console.log('Login form submitted via JavaScript');

        const userType = document.getElementById('user_type').value;
        const username = document.getElementById('username').value;
        const password = document.getElementById('password').value;

        const formData = new FormData();
        formData.append('user_type', userType);
        formData.append('username', username);
        formData.append('password', password);

        const submitBtn = loginForm.querySelector('input[type="submit"]');
        const originalValue = submitBtn.value;
        submitBtn.disabled = true;
        submitBtn.value = 'Connexion en cours...';

        try {
            console.log('Sending POST request to index.php?controller=Auth&action=login');
            const response = await fetch('../../../../index.php?controller=Auth&action=login', {
                method: 'POST',
                body: formData
            });
            console.log('Response received:', response.status);
            
            // Get response text first to check for errors
            const responseText = await response.text();
            console.log('Response text:', responseText);
            
            let result;
            try {
                result = JSON.parse(responseText);
            } catch (parseError) {
                console.error('JSON parse error:', parseError);
                console.error('Response was:', responseText);
                throw new Error('Invalid JSON response from server. Check server output for errors.');
            }
            
            submitBtn.disabled = false;
            submitBtn.value = originalValue;
            
            if (result.success) {
                // Utiliser le user_type de la réponse serveur plutôt que celui du formulaire
                const actualUserType = result.user_type || userType;
                console.log('User type from server:', actualUserType);
                console.log('User type from form:', userType);
                
                // Normaliser le type d'utilisateur (insensible à la casse)
                const normalizedUserType = (actualUserType || '').toLowerCase().trim();
                
                if (normalizedUserType === 'admin') {
                    console.log('Redirecting to admin.php');
                    window.location.href = '/Integration2/View/BackOffice/admin.php';
                    return; // Arrêter l'exécution pour éviter d'autres redirections
                } else if (normalizedUserType === 'porteur') {
                    // Redirection vers la page de gestion des idées avec tous les boutons
                    console.log('User type is porteur');
                    window.location.href = '../../frontoffice.php';
                } else {
                    console.log('Other user type, redirecting to frontoffice');
                    alert('Connexion réussie !');
                    window.location.href = '../../frontoffice.php';
                }
            } else {
                alert(result.message || 'Nom d\'utilisateur ou mot de passe incorrect');
            }
        } catch (error) {
            submitBtn.disabled = false;
            submitBtn.value = originalValue;
            alert('Erreur de connexion au serveur');
            console.error(error);
        }
    });
}

// ===== INITIALIZATION =====
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('signupForm')) {
        initSignupForm();
        handleSignupForm();
    }

    if (document.getElementById('loginForm')) {
        initLoginForm();
        handleLoginForm();
    }
});
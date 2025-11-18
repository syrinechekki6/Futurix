# Testing Guide

## Prerequisites

1. **Start XAMPP Services**
   - Open XAMPP Control Panel
   - Start **Apache** server
   - Start **MySQL** server

2. **Database Setup**
   - Open phpMyAdmin: `http://localhost/phpmyadmin`
   - Create database named: `website`
   - The tables will be created automatically when you sign up users (or you can create them manually)

## Step-by-Step Testing

### 1. Test Database Connection

Open in browser:
```
http://localhost/site%20web/api/test_connection.php
```

**Note:** If this file has issues, you can test by trying to sign up a user instead.

---

### 2. Test Home Page

Open in browser:
```
http://localhost/site%20web/view/index.html
```

**Expected:**
- ✅ Page loads with "Bienvenue" heading
- ✅ Two buttons: "Se connecter" and "S'inscrire"
- ✅ CSS styles applied correctly
- ✅ Links work properly

---

### 3. Test User Signup

#### 3.1 Test Porteur d'Idées Signup

1. Go to: `http://localhost/site%20web/view/signup.html`
2. Select "Porteur d'Idées" from dropdown
3. Fill in the form:
   - Username: `test_porteur`
   - Nom: `Dupont`
   - Prénom: `Jean`
   - Date de Naissance: `1990-01-15`
   - Password: `Test1234!`
   - Confirm Password: `Test1234!`
4. Click "S'inscrire"

**Expected:**
- ✅ Form fields appear when user type is selected
- ✅ Password strength indicator shows
- ✅ Success message: "Inscription réussie !"
- ✅ Form resets after successful signup

#### 3.2 Test Donateur Signup

1. Select "Donateur" from dropdown
2. Fill in:
   - Username: `test_donateur`
   - Nom: `Martin`
   - Prénom: `Marie`
   - Date de Naissance: `1985-05-20`
   - Email: `marie@example.com` (must end with .com)
   - Password: `Test1234!`
   - Confirm Password: `Test1234!`
3. Click "S'inscrire"

**Expected:**
- ✅ Email field appears for donateur
- ✅ Email validation works (must contain @ and end with .com)
- ✅ Success message appears

#### 3.3 Test Entreprise Signup

1. Select "Entreprise" from dropdown
2. Fill in:
   - Username: `test_entreprise`
   - Nom d'Entreprise: `TechCorp`
   - Lieu: `Paris`
   - Domaine: `Technologie`
   - Password: `Test1234!`
   - Confirm Password: `Test1234!`
3. Click "S'inscrire"

**Expected:**
- ✅ Entreprise-specific fields appear
- ✅ Success message appears

#### 3.4 Test Admin Signup (if needed)

Create an admin user manually in the database or through phpMyAdmin.

---

### 4. Test User Login

#### 4.1 Test Porteur Login

1. Go to: `http://localhost/site%20web/view/login.html`
2. Select "Porteur d'Idées"
3. Enter:
   - Username: `test_porteur`
   - Password: `Test1234!`
4. Click "Se connecter"

**Expected:**
- ✅ Success message: "Connexion réussie !"
- ✅ Redirects to `index.html`

#### 4.2 Test Donateur Login

1. Select "Donateur"
2. Enter:
   - Username: `test_donateur`
   - Password: `Test1234!`
3. Click "Se connecter"

**Expected:**
- ✅ Success message
- ✅ Redirects to `index.html`

#### 4.3 Test Entreprise Login

1. Select "Entreprise"
2. Enter:
   - Username: `test_entreprise`
   - Password: `Test1234!`
3. Click "Se connecter"

**Expected:**
- ✅ Success message
- ✅ Redirects to `index.html`

#### 4.4 Test Admin Login

1. Select "Admin"
2. Enter admin credentials
3. Click "Se connecter"

**Expected:**
- ✅ Success message
- ✅ **Redirects to `admin.php`** (not index.html)

---

### 5. Test Admin Panel

#### 5.1 Access Admin Panel

1. Login as admin
2. Should automatically redirect to: `http://localhost/site%20web/view/admin.php`

**Expected:**
- ✅ Admin panel loads
- ✅ Shows statistics cards (Porteurs, Donateurs, Entreprises)
- ✅ Shows tables with all users
- ✅ Navigation links work

#### 5.2 Test User Management - View Users

**Expected:**
- ✅ All three tables display:
  - Porteurs d'Idées table
  - Donateurs table
  - Entreprises table
- ✅ User data displays correctly
- ✅ Empty message shows if no users exist

#### 5.3 Test Edit User

1. Click "Modifier" button on any user
2. Modal opens with user data
3. Modify some fields
4. Click "Enregistrer"

**Expected:**
- ✅ Modal opens with pre-filled data
- ✅ Fields show/hide based on user type
- ✅ Success message after save
- ✅ Page reloads with updated data

#### 5.4 Test Delete User

1. Click "Supprimer" button on any user
2. Confirm deletion in popup

**Expected:**
- ✅ Confirmation dialog appears
- ✅ User is deleted after confirmation
- ✅ Success message appears
- ✅ Page reloads without deleted user

#### 5.5 Test Logout

1. Click "Déconnexion" link in admin panel

**Expected:**
- ✅ Session destroyed
- ✅ Redirects to `login.html`

---

### 6. Test Form Validations

#### 6.1 Password Validation

1. Try password less than 8 characters
2. Try mismatched passwords
3. Check password strength indicator

**Expected:**
- ✅ Error message for short password
- ✅ Error message for mismatched passwords
- ✅ Strength indicator shows (🔴 faible, 🟡 moyen, 🟢 fort)

#### 6.2 Email Validation

1. Try email without @
2. Try email not ending with .com
3. Try valid email

**Expected:**
- ✅ Error messages for invalid emails
- ✅ Accepts valid email format

#### 6.3 Name Validation

1. Try entering numbers in Nom/Prenom fields
2. Try entering special characters

**Expected:**
- ✅ Only letters accepted
- ✅ Auto-capitalizes first letter

---

### 7. Test Navigation Links

Test all navigation links:

1. **index.html** → Links to login.html and signup.html ✅
2. **login.html** → Links to index.html, login.html, signup.html ✅
3. **signup.html** → Links to index.html, login.html, signup.html ✅
4. **admin.php** → Links to index.html and logout ✅

**Expected:**
- ✅ All links work correctly
- ✅ No 404 errors
- ✅ CSS and JS files load properly

---

### 8. Test Error Handling

#### 8.1 Test Invalid Login

1. Try login with wrong password
2. Try login with non-existent username

**Expected:**
- ✅ Error message: "Nom d'utilisateur ou mot de passe incorrect"

#### 8.2 Test Duplicate Username

1. Try to signup with existing username

**Expected:**
- ✅ Error message: "Ce nom d'utilisateur existe déjà"

#### 8.3 Test Missing Fields

1. Try to signup/login without filling required fields

**Expected:**
- ✅ Browser validation prevents submission
- ✅ Error messages appear

---

## Quick Test Checklist

- [ ] Database connection works
- [ ] Home page loads correctly
- [ ] Signup works for all user types (Porteur, Donateur, Entreprise)
- [ ] Login works for all user types
- [ ] Admin login redirects to admin panel
- [ ] Admin panel displays all users
- [ ] Edit user functionality works
- [ ] Delete user functionality works
- [ ] Logout works
- [ ] Form validations work (password, email, names)
- [ ] All navigation links work
- [ ] CSS styles load correctly
- [ ] JavaScript functions work
- [ ] Error messages display properly

---

## Common Issues & Solutions

### Issue: "Connection error" or database not found
**Solution:** 
- Check MySQL is running in XAMPP
- Verify database `website` exists in phpMyAdmin
- Check `config/Database.php` credentials

### Issue: 404 errors on links
**Solution:**
- Verify all file paths are correct
- Check that files are in the correct directories
- Use browser developer tools (F12) to see exact error

### Issue: Admin panel shows "Accès non autorisé"
**Solution:**
- Make sure you logged in as admin user type
- Check session is active
- Clear browser cache and cookies

### Issue: Forms not submitting
**Solution:**
- Check browser console (F12) for JavaScript errors
- Verify `control.js` is loaded
- Check API endpoints are accessible

---

## Browser Testing

Test in multiple browsers:
- ✅ Chrome/Edge
- ✅ Firefox
- ✅ Safari (if on Mac)

---

## API Endpoints to Test Directly

You can also test API endpoints directly using tools like Postman or curl:

1. **Signup API:**
   ```
   POST http://localhost/site%20web/api/signup.php
   ```

2. **Login API:**
   ```
   POST http://localhost/site%20web/api/login.php
   ```

3. **Logout:**
   ```
   GET http://localhost/site%20web/api/logout.php
   ```

---

## Notes

- All file paths have been corrected
- Make sure XAMPP Apache and MySQL are running
- Database name: `website`
- Default MySQL credentials: root (no password)
- Session management is active for admin panel


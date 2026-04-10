# 📚 GUIDE DE DÉPLOIEMENT — Portail Étudiant Université de Yassa
=========================================================

## 🗂️ Structure des fichiers à déposer sur le serveur

```
portail_yassa/
├── index.html              ← Ton fichier HTML principal (modifié)
├── .htaccess               ← Sécurité et réécriture d'URL
├── config/
│   └── db.php              ← ⚠️ Connexion MySQL (modifier les identifiants !)
├── api/
│   ├── students.php        ← API étudiants
│   ├── parents.php         ← API parents
│   ├── admin.php           ← API administration
│   └── messages.php        ← API messagerie
├── database/
│   └── schema.sql          ← Script SQL à exécuter UNE SEULE FOIS
└── js/
    └── api_client.js       ← Logique JavaScript côté client
```

---

## 🌐 OPTION 1 — Hébergement Partagé (InfinityFree, 000webhost, Hostinger, OVH, etc.)

### Étape 1 : Créer la base de données
1. Connecte-toi au **panneau de contrôle** de ton hébergeur (cPanel, Plesk, DirectAdmin)
2. Va dans **"MySQL Databases"** ou **"Base de données MySQL"**
3. Crée une base de données : `portail_yassa`
4. Crée un utilisateur MySQL avec un mot de passe fort
5. **Associe l'utilisateur à la base** avec tous les privilèges

### Étape 2 : Importer le schéma SQL
1. Dans le panneau, clique sur **phpMyAdmin**
2. Sélectionne la base `portail_yassa`
3. Clique sur l'onglet **"Importer"**
4. Sélectionne le fichier `database/schema.sql`
5. Clique **"Exécuter"** → Toutes les tables et données de démo seront créées

### Étape 3 : Modifier config/db.php
Ouvre `config/db.php` et change ces 4 lignes :
```php
define('DB_HOST', 'localhost');       // Souvent 'localhost', vérifier sur cPanel
define('DB_NAME', 'ton_user_portail_yassa'); // Format : NomCpanel_portail_yassa
define('DB_USER', 'ton_user_mysql');  // L'utilisateur MySQL que tu as créé
define('DB_PASS', 'ton_mot_de_passe'); // Le mot de passe de l'utilisateur
```
⚠️ Sur les hébergements partagés, le nom de la base est souvent préfixé avec ton nom de compte.
Ex : si ton compte s'appelle "univ123", la base sera "univ123_portail_yassa"

### Étape 4 : Modifier index.html
Ajoute cette ligne AVANT la balise `</body>` dans ton fichier HTML :
```html
<script src="js/api_client.js"></script>
```
Et **supprime le bloc JavaScript** en mémoire (tout le contenu entre les balises `<script>` en bas du HTML — à partir de `// DONNÉES EN MÉMOIRE`).

### Étape 5 : Uploader les fichiers
Via **FileZilla** ou le gestionnaire de fichiers du cPanel :
1. Connecte-toi en FTP à ton hébergeur
2. Va dans le dossier `public_html` (ou `www`)
3. Crée un dossier `portail_yassa`
4. Uploade tous les fichiers dedans

### Étape 6 : Tester
Accède à : `https://tondomaine.com/portail_yassa/`

---

## 🚀 OPTION 2 — Hébergement VPS/Serveur Dédié (Ubuntu/Debian)

### Installer Apache, PHP, MySQL
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install apache2 php php-mysql php-json libapache2-mod-php mysql-server -y
sudo systemctl start apache2 mysql
sudo systemctl enable apache2 mysql
```

### Créer la base de données
```bash
sudo mysql -u root -p
```
Puis dans MySQL :
```sql
CREATE DATABASE portail_yassa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'portail_user'@'localhost' IDENTIFIED BY 'MotDePasseForT#2024';
GRANT ALL PRIVILEGES ON portail_yassa.* TO 'portail_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Importer le schéma
```bash
mysql -u portail_user -p portail_yassa < /var/www/html/portail_yassa/database/schema.sql
```

### Déployer les fichiers
```bash
sudo cp -r portail_yassa/ /var/www/html/
sudo chown -R www-data:www-data /var/www/html/portail_yassa/
sudo chmod 755 /var/www/html/portail_yassa/
sudo chmod 644 /var/www/html/portail_yassa/config/db.php
```

### Activer mod_rewrite
```bash
sudo a2enmod rewrite
sudo systemctl restart apache2
```

### Configurer le VirtualHost (optionnel)
```bash
sudo nano /etc/apache2/sites-available/portail_yassa.conf
```
Contenu :
```apache
<VirtualHost *:80>
    ServerName tondomaine.com
    DocumentRoot /var/www/html/portail_yassa
    <Directory /var/www/html/portail_yassa>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```
```bash
sudo a2ensite portail_yassa
sudo systemctl reload apache2
```

---

## ☁️ OPTION 3 — Hébergement Cloud Gratuit (InfinityFree)

1. Crée un compte sur **infinityfree.net**
2. Crée un site → note le FTP hostname, username, password
3. Dans le cPanel InfinityFree → **MySQL Databases** → crée la base et l'utilisateur
4. Importe le SQL via phpMyAdmin
5. Modifie `config/db.php` avec les infos fournies (le host MySQL sera différent de localhost !)
6. Uploade via FileZilla

---

## 🔐 SÉCURITÉ IMPORTANTE (avant mise en production)

### 1. Hasher les mots de passe admin
Dans phpMyAdmin, mets à jour le mot de passe admin :
```sql
UPDATE admins SET password = '$2y$10$...' WHERE username = 'admin';
-- Génère le hash avec : echo password_hash('ton_mot_de_passe', PASSWORD_DEFAULT);
```

### 2. Protéger config/db.php
Le `.htaccess` fourni le protège déjà, mais vérifie que l'accès direct renvoie une erreur 403.

### 3. Utiliser HTTPS
Sur les hébergements mutualisés, active **Let's Encrypt SSL** depuis le cPanel.

### 4. Changer les mots de passe par défaut
- Admin : `admin` / `admin123` → À changer immédiatement !
- Étudiants démo : `etudiant123`, `etudiant456`, `etudiant789`
- Parents démo : `parent123`, `parent456`, `parent789`

---

## 🛠️ DÉPANNAGE

| Problème | Solution |
|----------|----------|
| "Erreur de connexion à la base de données" | Vérifier les 4 paramètres dans db.php |
| Page blanche | Activer `display_errors` dans php.ini ou ajouter `ini_set('display_errors',1);` en haut de db.php |
| Les APIs retournent du HTML au lieu de JSON | Vérifier que le fichier PHP existe au bon chemin |
| .htaccess ignoré | Activer `AllowOverride All` dans la config Apache |
| "Access denied" MySQL | Vérifier les privilèges de l'utilisateur MySQL |
| Problème de CORS | Vérifier les en-têtes dans db.php (fonction jsonHeaders) |

---

## 📊 Comptes de démonstration inclus

| Type | Identifiant | Mot de passe |
|------|-------------|--------------|
| Admin | admin | admin123 |
| Étudiant | ETU001 | etudiant123 |
| Étudiant | ETU002 | etudiant456 |
| Étudiant | ETU003 | etudiant789 |
| Parent | parent001 | parent123 |
| Parent | parent002 | parent456 |
| Parent | parent003 | parent789 |

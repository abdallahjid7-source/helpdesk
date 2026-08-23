# Helpdesk — Complexe Scolaire Bamoussokoro KALLE

Application web de gestion des incidents informatiques (PHP natif + MySQL/MariaDB),
conforme au cahier des charges fourni : enregistrement des tickets, suivi des statuts,
notifications, historique, statistiques, gestion des utilisateurs/catégories/priorités.

Aucun framework, aucune dépendance Composer/NPM : tout fonctionne directement sur un
WAMP (ou LAMP/MAMP) standard, PHP 8.1+ / MySQL 5.7+ ou MariaDB 10.4+.

---

## 1. Installation sur WAMP

1. **Copier le dossier** `helpdesk/` entier dans `C:\wamp64\www\` (ou l'équivalent de
   votre installation). L'URL de l'application sera alors `http://localhost/helpdesk`.

2. **Démarrer WAMP** (icône doit être verte : Apache + MySQL actifs).

3. **Créer la base de données** :
   - Ouvrez `http://localhost/phpmyadmin`
   - Onglet **Importer** → sélectionnez le fichier `database/helpdesk.sql` → **Exécuter**
   - Cela crée automatiquement la base `helpdesk_bk`, les tables, et des données de
     démarrage (catégories, priorités, un compte administrateur).
   - *En ligne de commande, si vous préférez :*
     ```
     mysql -u root --default-character-set=utf8mb4 < database/helpdesk.sql
     ```
     ⚠️ Le paramètre `--default-character-set=utf8mb4` est important : sans lui,
     certains clients tronquent les caractères accentués contenus dans le script.
     Le script lui-même contient une instruction `SET NAMES utf8mb4;` qui corrige
     ce point pour la plupart des imports (y compris phpMyAdmin).

4. **Vérifier les identifiants de connexion à la base** dans `config/database.php` :
   par défaut `root` sans mot de passe (installation WAMP standard). Adaptez si votre
   configuration diffère.

5. **Se connecter à l'application** : `http://localhost/helpdesk`
   - Compte administrateur de démonstration :
     - E-mail : `admin@helpdesk.local`
     - Mot de passe : `Admin@123`
   - **Changez ce mot de passe dès la première connexion** (menu "Mon profil").

---

## 2. Rôles applicatifs

| Rôle             | Peut faire |
|------------------|-----------|
| **Utilisateur**  | Déclarer un incident, suivre ses propres tickets, échanger des messages |
| **Technicien**   | Voir la file non assignée, s'auto-assigner un ticket, changer le statut, apporter une solution |
| **Administrateur** | Tout : gérer les utilisateurs, catégories, priorités, assigner/modifier/supprimer les tickets, consulter les statistiques |
| **Direction**    | Consultation seule : vue globale des tickets + statistiques (aucune action de modification) |

Un compte "Utilisateur" peut s'auto-créer via **Créer un compte** sur la page de
connexion. Les comptes technicien / administrateur / direction sont créés uniquement
par un administrateur (menu **Utilisateurs**).

---

## 3. Notifications par e-mail (optionnel)

Chaque évènement important (nouveau ticket, assignation, changement de statut,
nouveau message) est **toujours enregistré** dans l'application (icône cloche, en
haut à droite). L'envoi d'un e-mail réel est une option complémentaire.

Pour l'activer, éditez `config/config.php` :

```php
define('SMTP_ACTIVE', true);
define('SMTP_HOTE', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURISE', 'tls');
define('SMTP_UTILISATEUR', 'votre-adresse@gmail.com');
define('SMTP_MOT_DE_PASSE', 'mot-de-passe-application'); // PAS le mot de passe du compte
```

**Point de transparence important** : cette application utilise un petit client SMTP
écrit en PHP pur (`includes/SmtpMailer.php`), sans dépendance externe, car
l'environnement dans lequel ce projet a été généré n'avait pas accès à
Packagist/Composer pour embarquer une librairie comme PHPMailer. Ce client gère le cas
standard (connexion authentifiée, STARTTLS ou SSL, message texte) et a été testé avec
succès pour la logique d'assemblage des commandes SMTP. **Cependant, il n'a pas pu être
testé contre un vrai serveur SMTP externe (Gmail, Outlook...) dans cet environnement,
qui n'a pas d'accès Internet sortant.** Testez-le avec vos propres identifiants avant
une mise en production, et repliez-vous sur PHPMailer (`composer require
phpmailer/phpmailer`) si vous rencontrez un cas non couvert (pièces jointes dans le
corps de l'e-mail, DKIM, etc.).

Si `SMTP_ACTIVE` reste à `false` (valeur par défaut), l'application fonctionne
normalement : les notifications restent visibles dans l'interface, simplement aucun
e-mail n'est envoyé.

---

## 4. Arborescence du projet

```
helpdesk/
├── auth/                 Connexion, inscription, déconnexion
├── tickets/               Création, liste, détail, modification, suppression
├── users/                  Gestion des comptes (admin)
├── categories/             Gestion des catégories (admin)
├── priorites/               Gestion des priorités / délais SLA (admin)
├── rapports/                 Statistiques et graphiques (admin, direction)
├── mon_compte/                Profil personnel
├── includes/                   Fonctions communes, auth, notifications, SMTP, en-tête/pied de page
├── config/                      Configuration base de données et application
├── assets/css, assets/js         Feuille de style et scripts
├── uploads/                       Pièces jointes des tickets (protégé contre l'exécution de scripts)
├── database/helpdesk.sql           Script de création de la base de données
├── index.php, dashboard.php, 403.php
```

---

## 5. Sécurité mise en œuvre

- Mots de passe hachés avec `password_hash()` (bcrypt), jamais stockés en clair.
- Requêtes SQL **exclusivement préparées** (PDO, `ATTR_EMULATE_PREPARES` désactivé).
- Protection CSRF sur tous les formulaires (jeton par session).
- Contrôle d'accès par rôle sur **chaque page**, vérifié côté serveur (pas seulement
  masqué dans le menu).
- Upload de fichiers : extension et taille contrôlées côté serveur, nom de fichier
  aléatoire (pas d'exécution possible même si un `.php` déguisé passait le filtre —
  testé), dossier `uploads/` protégé par `.htaccess` contre l'exécution de scripts.
- Sessions avec cookies `HttpOnly`, régénération de l'identifiant de session à la
  connexion.

---

## 6. Limites connues et points de vigilance (transparence)

- **Client SMTP maison** : voir section 3 — fonctionnel dans sa logique mais non
  testé contre un vrai serveur externe faute d'accès réseau pendant le développement.
- **`.htaccess` sur `uploads/`** : fonctionne avec le module Apache `mod_authz_core`
  activé par défaut sur WAMP. Si vos pièces jointes redeviennent téléchargeables sans
  restriction après une modification de configuration Apache, vérifiez que ce module
  est actif.
- **Suppression d'utilisateurs** : un compte lié à des tickets existants n'est pas
  supprimé mais désactivé, afin de ne jamais casser l'historique/les clés étrangères.
- **Application testée** sur PHP 8.3 / MariaDB 10.11 dans l'environnement de
  génération (comportement attendu identique sous WAMP avec PHP 8.1+ / MySQL 5.7+,
  mais vérifiez tout de même après import).
- Le champ `APP_URL` dans `config/config.php` sert uniquement aux liens inclus dans
  les e-mails de notification : adaptez-le si votre dossier WAMP ne s'appelle pas
  `helpdesk`.

---

## 7. Support / évolutions possibles

Pistes non couvertes par ce livrable initial, mais pouvant être ajoutées facilement
sur cette base : export PDF/Excel des tickets, tableau de bord technicien avec
notifications push (websocket), pièces jointes multiples par glisser-déposer,
authentification via annuaire (LDAP/Active Directory) pour un établissement scolaire
déjà équipé.

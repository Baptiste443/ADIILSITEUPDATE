# Présentation technique de l'existant

## 1. Technologies utilisées

| Couche | Technologie |
|--------|-------------|
| Langage serveur | PHP (sans version fixée, testé sous WAMP) |
| Base de données | MySQL, accès via `mysqli` avec requêtes préparées |
| Serveur web | Apache (WAMP sous Windows) via mod_rewrite |
| Front-end | HTML/CSS/JavaScript bruts, sans framework |
| Configuration | Fichier `.env` chargé manuellement (pas de bibliothèque tierce) |
| Aucun framework tiers | Pas de Composer, pas de dépendances externes |

---

## 2. Architecture globale observée

Le projet repose sur un **framework MVC maison**, mais coexiste avec deux systèmes hérités non intégrés :

```
Adiil2/
├── .env                    # Variables d'environnement (DB, APP_URL, etc.)
├── .htaccess               # Redirige tout vers public/
├── script.sql              # Schéma complet de la base de données
│
├── config/
│   └── config.php          # Charge .env, définit les constantes globales
│
├── core/                   # Noyau du framework
│   ├── Router.php          # Routeur URL → contrôleur
│   ├── Controller.php      # Classe de base des contrôleurs
│   └── Database.php        # Wrapper mysqli
│
├── app/                    # Application MVC
│   ├── controllers/        # 17 contrôleurs
│   ├── models/             # 5 modèles
│   └── views/
│       ├── layouts/        # header.php, footer.php
│       └── pages/          # 18 vues PHP
│
├── public/                 # Point d'entrée public
│   ├── index.php           # Bootstrap de l'application
│   ├── .htaccess           # Redirige tout vers index.php?url=...
│   ├── assets/             # Images, logos
│   ├── styles/             # Feuilles CSS
│   ├── scripts/            # JavaScript
│   └── uploads/            # Fichiers uploadés par les utilisateurs
│
├── admin/                  # Panneau d'administration (hors MVC, legacy)
├── api/                    # API REST standalone (hors MVC, legacy)
└── old_files/              # Pages PHP en cours de migration
```

### Points critiques de structure

- **Trois systèmes cohabitent** : le MVC (`app/`), le panneau admin (`admin/`), et l'API (`api/`). Ils ne partagent ni routeur, ni authentification, ni couche base de données commune.
- `old_files/` contient une vingtaine de pages PHP hérités servant de référence lors de la migration vers le MVC.
- `api/` possède sa propre classe `DB.php` avec des identifiants de connexion différents de ceux définis dans `.env`.

---

## 3. Cycle de vie d'une requête

```
Navigateur : GET http://php/ADIIL2/Adiil2/events/details/3
```

### Étape 1 — Réécriture Apache (`.htaccess` racine)
```apache
RewriteRule ^(.*)$ public/$1 [L]
```
La requête est redirigée vers `public/events/details/3`.

### Étape 2 — Réécriture vers `index.php` (`public/.htaccess`)
```apache
RewriteRule ^(.*)$ index.php?url=$1 [QSA,L]
```
Si le chemin ne correspond pas à un fichier ou dossier réel, il est transmis à `public/index.php?url=events/details/3`.

### Étape 3 — Bootstrap (`public/index.php`)
```php
session_start();
require_once '../config/config.php';   // Chargement .env + constantes
require_once CORE . '/Database.php';
require_once CORE . '/Controller.php';
require_once CORE . '/Router.php';
new Router();
```
La session est démarrée, les constantes définies (`ROOT`, `APP`, `CORE`, `VIEWS`, `APP_URL`, etc.), puis le routeur est instancié.

### Étape 4 — Routage (`core/Router.php`)
- Parse `$_GET['url']` → `['events', 'details', '3']`
- Segment 1 → `EventsController` (`app/controllers/EventsController.php`)
- Segment 2 → méthode `details()`
- Segments suivants → paramètres (`$id = 3`)
- Contrôleur par défaut si URL vide : `HomeController::index()`

```php
$controller = new EventsController();
call_user_func_array([$controller, 'details'], ['3']);
```

### Étape 5 — Contrôleur (`app/controllers/EventsController.php`)
- Charge un modèle via `$this->model('Event')`
- Interroge la base de données
- Prépare un tableau `$data`
- Appelle `$this->view('pages/event_details', $data)`

### Étape 6 — Vue (`core/Controller.php` → `app/views/pages/event_details.php`)
```php
// Dans Controller::view()
extract($data);   // Expose les variables dans la vue
require_once VIEWS . '/pages/' . $view . '.php';
```
La vue inclut manuellement le header et le footer :
```php
require_once VIEWS . '/layouts/header.php';
// ... HTML ...
require_once VIEWS . '/layouts/footer.php';
```

### Résumé du flux

```
Requête HTTP
  → .htaccess (racine)       redirige vers public/
  → public/.htaccess         redirige vers index.php?url=...
  → public/index.php         démarre session, charge config, instancie Router
  → core/Router.php          parse l'URL, instancie le contrôleur, appelle la méthode
  → app/controllers/Xxx.php  logique métier, appels modèle/DB
  → app/models/Xxx.php       requêtes SQL via Database
  → core/Database.php        mysqli + requêtes préparées
  → app/views/pages/xxx.php  rendu HTML final
```

---

## 4. Modèles de données principaux

Le schéma SQL (`script.sql`) définit **16 tables** et **2 vues**. Les entités centrales sont :

| Table | Rôle |
|-------|------|
| `MEMBRE` | Utilisateurs (nom, email, mot de passe hashé, XP, photo) |
| `ROLE` / `ASSIGNATION` | Système de permissions par rôles (11 permissions bitfield) |
| `EVENEMENT` / `INSCRIPTION` | Événements et inscriptions des membres |
| `ARTICLE` / `COMMANDE` | Boutique et historique d'achats |
| `GRADE` / `ADHESION` | Grades/adhésions (avec réductions associées) |
| `ACTUALITE` | Articles de news |
| `MEDIA` | Photos/vidéos rattachées aux événements |
| `REUNION` / `COMPTABILITE` | Réunions et fichiers comptables |

Trois tables possèdent une colonne `deleted BOOLEAN` pour la **suppression logique** (soft-delete) : `EVENEMENT`, `GRADE`, `ARTICLE`.

Le schéma inclut également **5 procédures stockées** (achat, remboursement, suppression d'événement, création/suppression de compte) et **2 triggers** (vérification de places disponibles, contrôle des permissions à la création d'actualité).

---

## 5. Problèmes perçus avant analyse approfondie

### Sécurité

- **`InfoController`** : la route `/info` expose un `phpinfo()` complet — fuite d'information critique.
- **Connexion sans mot de passe** : dans `AuthController`, une branche permet de s'authentifier avec un mot de passe vide si le champ `password` en base est `NULL`.
- **Absence de protection CSRF** sur tous les formulaires POST (commandes, inscriptions, suppression de compte, etc.).
- **Identifiants dupliqués et divergents** : `api/DB.php` contient des credentials différents de ceux de `.env`, risquant des connexions incohérentes selon la couche utilisée.
- **Panneau admin hors MVC** : `admin/admin.php` est accessible directement, avec sa propre vérification de session — pas de couche d'authentification centralisée.

### Architecture

- **Modèles sous-utilisés** : plusieurs contrôleurs effectuent des requêtes SQL directement plutôt que de passer par les modèles, créant de la duplication.
- **Trois systèmes parallèles** (`app/`, `admin/`, `api/`) sans cohérence ni partage de code.
- **Connexion BD recréée à chaque opération** : `Database::connect()` ouvre une nouvelle connexion `mysqli` à chaque appel `select()` ou `query()` — aucun pooling.
- **`extract($data)` dans les vues** : risque de collisions de variables et difficulté de débogage.
- **Méthodes de modèles non implémentées** : `Event::create()`, `Event::update()`, `Event::delete()` sont des stubs retournant `true`.

### Fonctionnel

- `AgendaController` est un placeholder vide.
- `AccountController` référence une vue `HISTORIQUE_COMPLET` absente du schéma SQL.
- Un trigger est nommé `verif_places_eventb` (faute de frappe) au lieu de `verif_places_event`.
- `old_files/` contient encore une vingtaine de fichiers dont certains peuvent être accédés directement.

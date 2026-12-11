# E-Stock Pro — Rapport de mini-projet

**Module :** Programmation Web 2 (PHP)
**Sujet :** Application de gestion de stock en PHP orienté objet et MySQL
**Année universitaire :** 2026–2027

---

## 1. Présentation du projet

**E-Stock Pro** est une application web de gestion de stock développée en **PHP orienté
objet** avec une base de données **MySQL**, l'accès aux données étant assuré par **PDO**.
Elle a été réalisée dans le cadre du module de programmation web et répond aux exigences
fonctionnelles du sujet : authentification, tableau de bord, gestion des produits,
alertes de stock, contrôle des rôles et export CSV.

L'application gère un catalogue de produits répartis en catégories. Chaque produit
possède un prix, une quantité en stock et un seuil d'alerte. Lorsque la quantité
devient inférieure ou égale au seuil, le produit est automatiquement signalé comme
étant en état de **stock critique**. L'application propose deux profils utilisateurs :
**ADMIN** et **GESTIONNAIRE**, chacun disposant de droits différents.

---

## 2. Objectifs pédagogiques couverts

Le projet met en œuvre les notions étudiées durant le module :

- la définition de **classes**, d'**objets** et l'utilisation de `$this` ;
- l'**encapsulation** par la visibilité `private`, `public` et `protected` ;
- l'**héritage** avec `extends` et `parent::` ;
- les **classes abstraites** et les **méthodes magiques** (`__toString`) ;
- l'accès aux données avec **PDO** et les **requêtes préparées** ;
- la gestion des **sessions** et de l'**authentification** ;
- la séparation entre la **logique métier** (classes) et la **présentation** (pages PHP) ;
- la sécurisation d'une application web (XSS, injection SQL, CSRF).

---

## 3. Environnement technique

| Élément | Version / choix |
|---|---|
| Serveur web | Apache (XAMPP) |
| Langage | PHP 8 |
| Base de données | MySQL / MariaDB |
| Accès aux données | PDO |
| Interface | HTML5 + CSS3 (sans framework) |
| Éditeur | Visual Studio Code |
| Gestion de versions | Git et GitHub |

L'application est accessible à l'adresse `http://localhost/e-stock-pro/login.php`
après démarrage d'Apache et de MySQL depuis le panneau de contrôle XAMPP.

---

## 4. Architecture et conception orientée objet

Le projet suit la **structure de base demandée dans la section 6 du sujet**, à savoir une
organisation par dossiers (`classes/`, `config/`, `templates/`, `assets/`, `sql/`) sans
architecture MVC. Le MVC constituait un atout optionnel qui n'a pas été retenu afin de
rester fidèle au niveau attendu.

### 4.1 Diagramme des classes

```text
            ┌──────────────────────────┐
            │   Personne (abstraite)   │
            │--------------------------│
            │ # nom : string           │
            │ # prenom : string        │
            │ # email : string         │
            │--------------------------│
            │ + getNom()               │
            │ + getPrenom()            │
            │ + getEmail()             │
            │ + getNomComplet()        │
            └────────────┬─────────────┘
                         │ extends
            ┌────────────▼─────────────┐
            │       Utilisateur        │
            │--------------------------│
            │ - motDePasse : string    │
            │ - role : string          │
            │--------------------------│
            │ + verifierMotDePasse()   │
            │ + estAdmin()             │
            └──────────────────────────┘

            ┌──────────────────────────┐
            │         Produit          │
            │--------------------------│
            │ - id : int               │
            │ - libelle : string       │
            │ - prix : float           │
            │ - quantite : int         │
            │ - seuilAlerte : int      │
            │ - categorieId : int      │
            │--------------------------│
            │ + estEnAlerte()          │
            │ + getValeurStock()       │
            │ + __toString()           │
            └──────────────────────────┘

            ┌──────────────────────────┐
            │       StockManager       │
            │--------------------------│
            │ - connexion : PDO        │
            │--------------------------│
            │ + getAllProduits()       │
            │ + getProduitById()       │
            │ + ajouterProduit()       │
            │ + modifierProduit()      │
            │ + supprimerProduit()     │
            │ + ajusterQuantite()      │
            │ + getStatistiques()      │
            │ + exporterCSV()          │
            └──────────────────────────┘
```

### 4.2 Rôle des classes

- **`Personne`** : classe **abstraite** regroupant les propriétés communes
  (`nom`, `prenom`, `email`) et leurs accesseurs. Elle ne peut pas être instanciée
  directement et sert de base à la hiérarchie.
- **`Utilisateur`** : **hérite** de `Personne` et ajoute le mot de passe (stocké sous
  forme de hash) ainsi que le rôle. La méthode `verifierMotDePasse()` s'appuie sur
  `password_verify()`.
- **`Produit`** : entité représentant un article du stock. Toutes ses propriétés sont
  `private` (encapsulation) et accessibles via des getters et setters qui assurent la
  validation. La méthode `estEnAlerte()` centralise la règle métier de détection du
  stock critique et `__toString()` permet d'obtenir une représentation textuelle du
  produit.
- **`StockManager`** : couche d'accès aux données (DAO). Elle regroupe **toutes les
  requêtes SQL** de l'application et retourne des objets `Produit` plutôt que des
  tableaux associatifs, ce qui maintient la logique métier dans les classes.

### 4.3 Connexion à la base de données

La classe `ConnexionBDD` implantée dans `config/database.php` applique le patron
**Singleton** : une seule instance de `PDO` est créée puis réutilisée durant toute la
requête HTTP. La connexion est configurée avec :

- `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION` pour transformer les erreurs SQL en exceptions ;
- `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC` pour obtenir des tableaux associatifs ;
- `PDO::ATTR_EMULATE_PREPARES => false` pour utiliser de véritables requêtes préparées côté serveur.

---

## 5. Base de données

### 5.1 Modèle relationnel

La base s'appelle `gestion_stock_db` et utilise l'encodage `utf8mb4`
(collation `utf8mb4_unicode_ci`) afin de gérer correctement les accents et les
caractères spéciaux.

**Table `utilisateurs`**

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| nom | VARCHAR(50) | NOT NULL |
| prenom | VARCHAR(50) | NOT NULL |
| email | VARCHAR(150) | NOT NULL, UNIQUE |
| mot_de_passe | VARCHAR(255) | NOT NULL (hash) |
| role | ENUM('ADMIN','GESTIONNAIRE') | NOT NULL |

**Table `categories`**

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| libelle | VARCHAR(80) | NOT NULL, UNIQUE |

**Table `produits`**

| Colonne | Type | Contraintes |
|---|---|---|
| id | INT | PRIMARY KEY, AUTO_INCREMENT |
| libelle | VARCHAR(120) | NOT NULL |
| prix | DECIMAL(10,2) | NOT NULL, >= 0 |
| quantite | INT | NOT NULL, >= 0 |
| seuil_alerte | INT | NOT NULL, >= 0 |
| categorie_id | INT | FOREIGN KEY vers `categories(id)` |

La contrainte de clé étrangère garantit l'intégrité référentielle entre les produits et
leurs catégories.

### 5.2 Jeu de données de démonstration

Le script `sql/gestion_stock_db.sql` crée les tables, insère les catégories, six produits
de démonstration et deux comptes utilisateurs. Les mots de passe sont enregistrés sous
forme de hash généré par `password_hash()`, jamais en clair.

### 5.3 Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| ADMIN | `admin@estock.ma` | `password` |
| GESTIONNAIRE | `stock@estock.ma` | `password` |

Ces comptes servent uniquement à la démonstration et à l'évaluation du projet.

---

## 6. Fonctionnalités réalisées

### 6.1 Authentification et sessions

La page `login.php` vérifie les identifiants fournis à l'aide de `password_verify()`.
En cas de succès, l'utilisateur est enregistré dans `$_SESSION['user']` et l'identifiant
de session est régénéré avec `session_regenerate_id(true)`, ce qui protège contre la
fixation de session. La déconnexion (`logout.php`) détruit la session et le cookie
associé. Toutes les pages protégées commencent par un appel à `exigerConnexion()`.

### 6.2 Tableau de bord

La page `index.php` constitue le tableau de bord de l'application. Elle affiche trois
indicateurs calculés directement en SQL par la méthode `getStatistiques()` :

- **la valeur totale du stock**, obtenue par `SUM(prix * quantite)` ;
- **le nombre de références**, obtenu par `COUNT(*)` ;
- **le nombre de produits en alerte**, correspondant aux produits dont la quantité est
  inférieure ou égale au seuil d'alerte.

Le tableau présente ensuite chaque produit avec sa catégorie, son prix, sa quantité, son
statut et les actions disponibles. Les lignes concernées par une alerte sont mises en
évidence visuellement. Deux filtres permettent d'affiner l'affichage : une recherche
textuelle sur le libellé et une sélection par catégorie.

Les boutons `+` et `-` permettent d'ajuster la quantité directement depuis le tableau.
L'opération est envoyée en POST puis suivie d'une redirection (patron PRG), ce qui évite
qu'un rafraîchissement de la page ne rejoue la modification.

### 6.3 Gestion des produits

Les pages `ajouter.php`, `modifier.php` et `supprimer.php` sont réservées au rôle ADMIN.
Chaque formulaire fait l'objet d'une **validation côté serveur** : le libellé est
obligatoire, le prix et la quantité doivent être numériques et positifs, la catégorie
doit exister. Les erreurs sont collectées dans un tableau puis affichées à l'utilisateur.
La suppression s'effectue exclusivement en POST et nécessite une confirmation.

### 6.4 Contrôle des rôles

Deux fonctions centralisent les autorisations dans `config/init.php` :
`exigerConnexion()` interdit l'accès aux visiteurs non authentifiés et
`exigerAdmin()` réserve certaines pages au profil ADMIN. Le GESTIONNAIRE peut donc
consulter, rechercher, filtrer, ajuster les quantités et exporter le CSV, mais il ne
peut ni ajouter, ni modifier, ni supprimer un produit. Les boutons correspondants ne
sont pas affichés dans son interface et un accès direct par URL est refusé.

### 6.5 Export CSV

La page `export.php` génère un fichier nommé `inventaire_AAAA-MM-JJ.csv`. Le contenu est
produit avec `fputcsv()` en utilisant le point-virgule comme séparateur, adapté au
paramétrage régional français d'Excel. Un BOM UTF-8 est ajouté en tête de fichier afin
que les accents soient correctement interprétés. Les colonnes exportées sont :
`ID;Libelle;Prix;Quantite;Statut;Categorie`.

---

## 7. Sécurité

| Risque | Mesure appliquée |
|---|---|
| Injection SQL | Requêtes préparées PDO avec paramètres nommés ou marqueurs `?` |
| XSS | Échappement systématique via `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` |
| CSRF | Jeton aléatoire stocké en session et vérifié avec `hash_equals()` sur chaque POST |
| Accès non autorisé | Contrôle de session et de rôle en tête de chaque page protégée |
| Double soumission | Redirection après chaque traitement (PRG) |
| Fixation de session | Régénération de l'identifiant après connexion |
| Mots de passe | Hachage avec `password_hash()` et vérification avec `password_verify()` |
| Fuite d'informations | Exceptions PDO interceptées et message générique affiché |

Le dossier `sql/` est protégé par un fichier `.htaccess` qui interdit tout accès direct
au script de création de la base depuis un navigateur.

---

## 8. Tests et résultats

Une campagne de tests fonctionnels et de sécurité a été menée sur l'application. Les
résultats obtenus sont les suivants :

| Test | Résultat attendu | Résultat observé |
|---|---|---|
| Connexion ADMIN | Accès au tableau de bord | Conforme |
| Connexion GESTIONNAIRE | Accès limité, sans actions d'administration | Conforme |
| Mauvais mot de passe | Refus et message d'erreur | Conforme |
| Ajout d'un produit | Produit enregistré et visible | Conforme |
| Modification d'un produit | Données mises à jour | Conforme |
| Suppression d'un produit | Produit retiré du catalogue | Conforme |
| Ajustement de quantité | Quantité mise à jour sans doublon après F5 | Conforme |
| Recherche et filtre | Résultats correspondants uniquement | Conforme |
| Export CSV | Fichier téléchargé, accents corrects | Conforme |
| Injection SQL (`' OR '1'='1`) | Connexion refusée | Conforme |
| Injection de script (XSS) | Code affiché comme texte | Conforme |
| Requête POST sans jeton CSRF | Erreur 403 | Conforme |
| Accès direct sans session | Redirection vers la page de connexion | Conforme |
| Accès d'un GESTIONNAIRE à `ajouter.php` | Redirection vers le tableau de bord | Conforme |
| Accès direct au fichier SQL | Erreur 403 | Conforme |

L'ensemble des fichiers PHP a également été contrôlé avec `php -l` : aucune erreur de
syntaxe n'a été détectée.

---

## 9. Difficultés rencontrées et solutions

- **Encodage des caractères** : les accents n'apparaissaient pas correctement dans
  l'export CSV. La solution a consisté à forcer l'encodage `utf8mb4` lors de la création
  de la base et à ajouter un BOM UTF-8 en tête du fichier exporté.
- **Double soumission** : un rafraîchissement après un ajustement de quantité rejouait
  l'opération. La mise en place du patron PRG a résolu le problème.
- **Gestion des doublons** : l'insertion d'un libellé déjà existant provoquait une erreur
  SQL brute. Le code d'erreur 1062 de MySQL est désormais intercepté pour afficher un
  message compréhensible.
- **Contrôle des rôles** : la simple masquage des boutons ne suffisait pas, un utilisateur
  pouvait saisir l'URL directement. Des fonctions de vérification ont donc été ajoutées
  en tête de chaque page sensible.

---

## 10. Perspectives d'amélioration

- Ajouter une pagination du tableau des produits.
- Mettre en place une gestion de l'historique des mouvements de stock.
- Ajouter une page de gestion des catégories et des utilisateurs.
- Envisager une migration vers une architecture MVC pour faciliter la maintenance.
- Externaliser les paramètres de connexion dans un fichier `.env`.

---

## 11. Conclusion

Le projet **E-Stock Pro** met en œuvre les principaux concepts de la programmation
orientée objet en PHP : abstraction, héritage, encapsulation, méthodes magiques et
séparation des responsabilités. L'accès aux données repose sur PDO et des requêtes
préparées, ce qui assure la robustesse et la sécurité de l'application. Les
fonctionnalités demandées dans le sujet ont été implémentées et vérifiées par une série
de tests fonctionnels et de sécurité. Le projet constitue ainsi une base fonctionnelle
et cohérente, qui pourra être enrichie dans le cadre de travaux futurs.

---

## Annexe — Mise en route

1. Démarrer **Apache** et **MySQL** depuis XAMPP.
2. Importer `sql/gestion_stock_db.sql` dans phpMyAdmin si la base n'existe pas encore.
3. Ouvrir `http://localhost/e-stock-pro/login.php`.
4. Se connecter avec l'un des comptes de démonstration indiqués au paragraphe 5.3.

Les paramètres de connexion à la base se trouvent dans `config/database.php`.

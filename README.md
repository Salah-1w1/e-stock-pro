# E-Stock Pro — Mini-projet Développement Web 2

Application web de gestion de stock développée en **PHP orienté objet + MySQL (PDO)**.
Elle permet de gérer un catalogue de produits, de suivre les quantités, de détecter les
stocks critiques et d'exporter l'inventaire au format CSV.
L'application propose deux rôles : **ADMIN** et **GESTIONNAIRE**.

---

## 1. Installation et lancement

- **Dossier du projet :** `C:\xampp\htdocs\e-stock-pro`
- **URL :** <http://localhost/e-stock-pro/login.php>

### Étapes

1. Ouvrir **XAMPP Control Panel**.
2. Démarrer **Apache** et **MySQL**.
3. Ouvrir un navigateur et accéder à `http://localhost/e-stock-pro/login.php`.
4. Se connecter avec l'un des comptes de test ci-dessous.

> Remarque : si Apache utilise un autre port (par exemple 8080), l'URL devient
> `http://localhost:8080/e-stock-pro/login.php`.

---

## 2. Comptes de test

| Rôle | Email | Mot de passe |
|---|---|---|
| ADMIN | `admin@estock.ma` | `password` |
| GESTIONNAIRE | `stock@estock.ma` | `password` |

- **ADMIN** : consultation, recherche, filtres, ajout, modification, suppression,
  ajustement des quantités et export CSV.
- **GESTIONNAIRE** : consultation, recherche, filtres, ajustement des quantités (`+` / `-`)
  et export CSV. Il ne peut pas ajouter, modifier ou supprimer un produit.

---

## 3. Base de données

- **Nom :** `gestion_stock_db`
- **Encodage :** `utf8mb4` / `utf8mb4_unicode_ci`
- **Script :** `sql/gestion_stock_db.sql`
- **État :** base créée et script importé avec succès.

### Réimporter la base

1. Ouvrir phpMyAdmin : <http://localhost/phpmyadmin>
2. Sélectionner `gestion_stock_db` dans la colonne de gauche.
3. Cliquer sur **Importer**, choisir `sql/gestion_stock_db.sql`, puis **Exécuter**.

> Attention : le script recrée les tables. Une réimportation efface les données
> existantes et restaure les données de démonstration.

### Paramètres de connexion

Ils se trouvent dans `config/database.php` :

```php
private const DB_HOST = '127.0.0.1';
private const DB_NAME = 'gestion_stock_db';
private const DB_USER = 'root';
private const DB_PASS = '';
```

Si un mot de passe est défini pour l'utilisateur `root` de MySQL, modifier `DB_PASS`.

---

## 4. Fonctionnalités

### Authentification
- `login.php` : connexion vérifiée avec `password_verify()`.
- Utilisateur stocké dans `$_SESSION['user']`.
- `session_regenerate_id(true)` après la connexion (protection contre la fixation de session).
- `logout.php` : destruction de la session et du cookie.

### Tableau de bord (`index.php`)
- 3 indicateurs calculés directement en SQL :
  - **Valeur totale du stock** = `SUM(prix * quantite)`.
  - **Nombre de références** = `COUNT(*)`.
  - **Produits en alerte** = nombre de produits dont `quantite <= seuil_alerte`.
- Recherche par libellé et filtre par catégorie.
- Tableau des produits, avec une ligne colorée lorsque le stock est critique.
- Boutons `+` et `-` pour ajuster la quantité (envoi POST puis redirection).

### CRUD (réservé à l'ADMIN)
- `ajouter.php` : ajout d'un produit avec validation côté serveur.
- `modifier.php` : modification d'un produit.
- `supprimer.php` : suppression d'un produit (POST uniquement, avec jeton CSRF).

### Export CSV
- `export.php` génère un fichier `inventaire_AAAA-MM-JJ.csv`.
- En-tête : `ID;Libelle;Prix;Quantite;Statut;Categorie`
- Séparateur : `;`
- Statut : `EN STOCK` ou `ALERTE STOCK`
- Utilisation de `fputcsv()` et d'un BOM UTF-8 pour un affichage correct dans Excel.

---

## 5. Structure des fichiers

```text
e-stock-pro/
├── config/
│   ├── database.php        # ConnexionBDD (Singleton PDO) + fonction e()
│   └── init.php            # Session, autoload, authentification, CSRF, messages flash
├── classes/
│   ├── Personne.php        # Classe abstraite (nom, prénom, email)
│   ├── Utilisateur.php     # Hérite de Personne + mot de passe + rôle
│   ├── Produit.php         # Entité Produit (encapsulation, validation, alerte)
│   └── StockManager.php    # DAO : CRUD, statistiques, recherche, export CSV
├── assets/
│   └── css/
│       └── style.css       # Feuille de style (mise en page, tableau, formulaires)
├── templates/
│   ├── header.php          # En-tête, navigation, messages flash
│   └── footer.php          # Pied de page
├── sql/
│   └── gestion_stock_db.sql
├── index.php               # Tableau de bord
├── login.php
├── ajouter.php             # ADMIN
├── modifier.php            # ADMIN
├── supprimer.php           # ADMIN (POST)
├── export.php
├── logout.php
└── README.md
```

---

## 6. Sécurité mise en place

| Risque | Solution appliquée |
|---|---|
| Injection SQL | Requêtes préparées PDO partout (`prepare` + `execute` / `bindValue`) |
| XSS | Fonction `e()` = `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` sur chaque affichage |
| Validation | Validation côté serveur avec un tableau `$erreurs` (pas seulement en HTML) |
| Accès non autorisé | `exigerConnexion()` et `exigerAdmin()` sur chaque page protégée |
| Double soumission (F5) | Pattern PRG : `header('Location: ...'); exit;` après chaque INSERT / UPDATE / DELETE |
| CSRF | Jeton dans chaque formulaire POST, vérifié avec `hash_equals()` |
| Fixation de session | `session_regenerate_id(true)` après la connexion |
| Erreurs PDO | `try/catch (PDOException)` et gestion de l'erreur 1062 (doublon) |
| Mot de passe | Stocké en hash avec `password_hash()`, vérifié avec `password_verify()` |

---

## 7. Points clés pour la présentation

1. **POO**
   - `Personne` est une classe **abstraite** contenant les propriétés communes.
   - `Utilisateur` **hérite** de `Personne` (`extends`) et ajoute `motDePasse` et `role`.
   - `Produit` applique l'**encapsulation** : propriétés `private`, getters/setters et validation.
   - `Produit::estEnAlerte()` et `Produit::__toString()` (méthode magique).

2. **PDO**
   - `ConnexionBDD` est un **Singleton** : une seule connexion pour toute l'application.
   - Options : `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`.

3. **StockManager (DAO)**
   - Toutes les requêtes SQL sont regroupées dans une seule classe.
   - `getAllProduits()` retourne des **objets Produit**, pas des tableaux.
   - `getStatistiques()` utilise `SUM` et `COUNT`.

4. **PRG (Post / Redirect / Get)**
   - Après un clic sur `+` ou `-`, une redirection évite de rejouer l'opération avec F5.

5. **Export CSV**
   - `fputcsv($handle, [...], ';')` avec en-têtes HTTP et BOM UTF-8.

---

## 8. Scénarios de test

1. Se connecter avec `admin@estock.ma / password`.
2. Vérifier les indicateurs et les produits en alerte (Souris, Écran).
3. Ajouter un produit via **Ajouter un produit**.
4. Modifier ce produit via **Modifier**.
5. Le supprimer via **Supprimer** (avec confirmation).
6. Tester les boutons `+` et `-` dans le tableau.
7. Tester la recherche et le filtre par catégorie.
8. Exporter le CSV et l'ouvrir dans Excel.
9. Se déconnecter, puis se connecter avec `stock@estock.ma / password` :
   - les boutons d'ajout, de modification et de suppression ne sont pas affichés ;
   - un accès direct à `ajouter.php` redirige vers `index.php`.
10. Saisir un mauvais mot de passe : un message d'erreur s'affiche.
11. Saisir `' OR '1'='1` comme mot de passe : la connexion est refusée (requêtes préparées).

---

## 9. Remarques

- Le design utilise les polices système : aucune dépendance à Internet.
- L'interface reste volontairement simple, sans emojis, sans dégradés, sans ombres
  et sans animations.
- Le projet suit la **structure de base** demandée dans la section 6 du sujet (pas de MVC).
  Le MVC est un atout optionnel qui peut être ajouté par la suite.
- Avant toute démonstration, vérifier que **Apache** et **MySQL** sont démarrés dans XAMPP.

-- ============================================================
-- E-Stock Pro - Base de donnees : gestion_stock_db
-- A importer dans phpMyAdmin (onglet "Importer") ou en ligne de commande.
-- ATTENTION : ce script recree les tables (les donnees existantes seront ecrasees).
-- ============================================================

CREATE DATABASE IF NOT EXISTS gestion_stock_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE gestion_stock_db;

-- On supprime d'abord la table qui contient la cle etrangere
DROP TABLE IF EXISTS produits;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS utilisateurs;

-- 1. Table des categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table des produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    quantite INT NOT NULL DEFAULT 0,
    seuil_alerte INT NOT NULL DEFAULT 5,
    categorie_id INT,
    date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Table des utilisateurs
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL,
    prenom VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('ADMIN', 'GESTIONNAIRE') DEFAULT 'GESTIONNAIRE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jeu de donnees initial : categories
INSERT INTO categories (libelle) VALUES
('Informatique'),
('Périphériques'),
('Bureautique');

-- Comptes de test (mot de passe : password)
INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES
('Alami', 'Sara', 'admin@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN'),
('Bennani', 'Youssef', 'stock@estock.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'GESTIONNAIRE');

-- Quelques produits de demonstration (pratique pour tester les KPIs et les alertes)
INSERT INTO produits (libelle, prix, quantite, seuil_alerte, categorie_id) VALUES
('Laptop HP ProBook 450 G9', 8500.00, 12, 4, 1),
('Souris Logitech MX Master 3', 950.00, 3, 5, 2),
('Clavier mécanique Keychron K2', 1200.00, 8, 3, 2),
('Ramette papier A4 (500 feuilles)', 55.00, 40, 10, 3),
('Écran Dell 24 pouces', 1800.00, 2, 3, 2),
('Webcam Logitech C920', 790.00, 6, 2, 2);

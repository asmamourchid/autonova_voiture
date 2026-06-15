-- =============================================
-- AutoNova.ma - Base de données complète
-- Version Finale PFE
-- =============================================

DROP DATABASE IF EXISTS autonova;
CREATE DATABASE autonova;
USE autonova;

-- =============================================
-- 1. Utilisateurs
-- =============================================
CREATE TABLE utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    ville VARCHAR(50),
    photo_profil VARCHAR(255) DEFAULT 'default-avatar.png',
    role ENUM('acheteur', 'vendeur', 'admin') DEFAULT 'acheteur',
    est_verifie BOOLEAN DEFAULT FALSE,
    note_moyenne DECIMAL(3,2) DEFAULT 0,
    nombre_evaluations INT DEFAULT 0,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    dernier_connexion DATETIME,
    statut_compte ENUM('actif', 'suspendu', 'bloque') DEFAULT 'actif',
    INDEX idx_email (email)
);

-- =============================================
-- 2. Annonces
-- =============================================
CREATE TABLE annonces (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT NOT NULL,
    marque VARCHAR(50) NOT NULL,
    modele VARCHAR(50) NOT NULL,
    annee INT NOT NULL,
    kilometrage INT NOT NULL,
    boite VARCHAR(20),
    carburant VARCHAR(20),
    puissance INT,
    couleur VARCHAR(30),
    prix INT NOT NULL,
    historique_entretien ENUM('oui', 'partiel', 'non') DEFAULT 'non',
    nb_proprietaires INT DEFAULT 1,
    accident BOOLEAN DEFAULT FALSE,
    description TEXT,
    car_score INT DEFAULT 0,
    prix_recommande INT,
    prix_un_an INT,
    prix_trois_ans INT,
    statut ENUM('active', 'vendue', 'signalee') DEFAULT 'active',
    nb_vues INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_recherche (marque, modele, prix)
);

-- =============================================
-- 3. Messages
-- =============================================
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    expediteur_id INT NOT NULL,
    destinataire_id INT NOT NULL,
    annonce_id INT,
    contenu TEXT NOT NULL,
    lu BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (expediteur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE SET NULL
);

-- =============================================
-- 4. Signalements
-- =============================================
CREATE TABLE signalements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    annonce_id INT NOT NULL,
    utilisateur_id INT NOT NULL,
    motif VARCHAR(255) NOT NULL,
    description TEXT,
    statut ENUM('en_attente', 'traite', 'rejete') DEFAULT 'en_attente',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- =============================================
-- 5. Favoris
-- =============================================
CREATE TABLE favoris (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT NOT NULL,
    annonce_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favori (utilisateur_id, annonce_id)
);

-- =============================================
-- 6. Évaluations
-- =============================================
CREATE TABLE evaluations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    annonce_id INT NOT NULL,
    evaluateur_id INT NOT NULL,
    vendeur_id INT NOT NULL,
    note INT CHECK (note BETWEEN 1 AND 5),
    commentaire TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
    FOREIGN KEY (evaluateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (vendeur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- =============================================
-- 7. Logs
-- =============================================
CREATE TABLE logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT,
    action VARCHAR(100),
    details TEXT,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

-- =============================================
-- 8. Véhicules référence
-- =============================================
CREATE TABLE vehicules_references (
    id INT PRIMARY KEY AUTO_INCREMENT,
    marque VARCHAR(50),
    modele VARCHAR(50),
    annee_debut INT,
    annee_fin INT,
    prix_moyen_reference INT,
    popularite INT DEFAULT 50,
    fiabilite_note INT DEFAULT 7,
    entretien_annuel INT DEFAULT 4000
);

-- =============================================
-- 9. Problèmes fréquents
-- =============================================
CREATE TABLE problemes_frequents (
    id INT PRIMARY KEY AUTO_INCREMENT,
    marque VARCHAR(50),
    modele VARCHAR(50),
    annee_min INT,
    annee_max INT,
    probleme VARCHAR(255),
    cout_reparation INT,
    km_apparition INT,
    gravite ENUM('faible', 'moyenne', 'eleve')
);

-- =============================================
-- DONNÉES DE TEST
-- =============================================

-- Admin
INSERT INTO utilisateurs (nom, email, password, telephone, role, est_verifie) VALUES
('Admin AutoNova', 'admin@autonova.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0600000000', 'admin', 1);

-- Vendeurs test
INSERT INTO utilisateurs (nom, email, password, telephone, ville, role, est_verifie, note_moyenne) VALUES
('Mohammed Alami', 'mohammed@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0612345678', 'Casablanca', 'vendeur', 1, 4.8),
('Fatima Zahra', 'fatima@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0687654321', 'Rabat', 'vendeur', 1, 4.5);

-- Annonces test
INSERT INTO annonces (utilisateur_id, marque, modele, annee, kilometrage, boite, carburant, prix, historique_entretien, nb_proprietaires, accident, description, car_score, prix_recommande, statut) VALUES
(2, 'Renault', 'Clio', 2020, 85000, 'Manuelle', 'Essence', 75000, 'oui', 1, 0, 'Voiture très bien entretenue, révisions chez Renault. Carrosserie impeccable.', 87, 78000, 'active'),
(2, 'Dacia', 'Sandero', 2021, 45000, 'Manuelle', 'Essence', 68000, 'oui', 1, 0, 'Première main, état comme neuf.', 92, 70000, 'active'),
(3, 'Peugeot', '208', 2019, 110000, 'Automatique', 'Diesel', 82000, 'partiel', 2, 0, 'Bon état général, quelques rayures.', 71, 85000, 'active');

-- Véhicules référence
INSERT INTO vehicules_references (marque, modele, annee_debut, annee_fin, prix_moyen_reference, popularite, fiabilite_note, entretien_annuel) VALUES
('Renault', 'Clio', 2018, 2024, 85000, 90, 8, 3500),
('Dacia', 'Sandero', 2018, 2024, 75000, 85, 8, 3000),
('Peugeot', '208', 2018, 2024, 95000, 88, 7, 4000);

-- Problèmes fréquents
INSERT INTO problemes_frequents (marque, modele, annee_min, annee_max, probleme, cout_reparation, km_apparition, gravite) VALUES
('Renault', 'Clio', 2018, 2022, 'Problème de cardan', 2500, 120000, 'moyenne'),
('Dacia', 'Sandero', 2018, 2023, 'Embrayage fragile', 2200, 90000, 'moyenne'),
('Peugeot', '208', 2018, 2021, 'Problème AdBlue', 3500, 80000, 'eleve');
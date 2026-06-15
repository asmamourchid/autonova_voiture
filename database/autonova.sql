-- =============================================
-- AutoNova.ma - Base de données
-- =============================================

CREATE DATABASE IF NOT EXISTS autonova;
USE autonova;

-- 1. Utilisateurs
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    ville VARCHAR(50),
    role ENUM('acheteur', 'vendeur', 'admin') DEFAULT 'acheteur',
    est_verifie BOOLEAN DEFAULT FALSE,
    note_moyenne DECIMAL(3,2) DEFAULT 0,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut_compte ENUM('actif', 'suspendu', 'bloque') DEFAULT 'actif'
);

-- 2. Annonces
CREATE TABLE IF NOT EXISTS annonces (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT NOT NULL,
    marque VARCHAR(50) NOT NULL,
    modele VARCHAR(50) NOT NULL,
    annee INT NOT NULL,
    kilometrage INT NOT NULL,
    boite VARCHAR(20),
    carburant VARCHAR(20),
    prix INT NOT NULL,
    historique_entretien ENUM('oui', 'partiel', 'non') DEFAULT 'non',
    nb_proprietaires INT DEFAULT 1,
    accident BOOLEAN DEFAULT FALSE,
    description TEXT,
    car_score INT DEFAULT 0,
    prix_recommande INT,
    statut ENUM('active', 'vendue', 'signalee') DEFAULT 'active',
    nb_vues INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- 3. Messages
CREATE TABLE IF NOT EXISTS messages (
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

-- 4. Signalements
CREATE TABLE IF NOT EXISTS signalements (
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

-- 5. Favoris
CREATE TABLE IF NOT EXISTS favoris (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT NOT NULL,
    annonce_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (annonce_id) REFERENCES annonces(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favori (utilisateur_id, annonce_id)
);

-- 6. Logs
CREATE TABLE IF NOT EXISTS logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    utilisateur_id INT,
    action VARCHAR(100),
    details TEXT,
    ip_address VARCHAR(45),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 7. Véhicules référence
CREATE TABLE IF NOT EXISTS vehicules_references (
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

-- 8. Problèmes fréquents
CREATE TABLE IF NOT EXISTS problemes_frequents (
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

INSERT INTO utilisateurs (nom, email, password, telephone, role, est_verifie) VALUES
('Admin AutoNova', 'admin@autonova.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0600000000', 'admin', 1),
('Mohammed Alami', 'mohammed@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0612345678', 'vendeur', 1);

INSERT INTO annonces (utilisateur_id, marque, modele, annee, kilometrage, boite, carburant, prix, historique_entretien, nb_proprietaires, car_score) VALUES
(2, 'Renault', 'Clio', 2020, 85000, 'Manuelle', 'Essence', 75000, 'oui', 1, 87),
(2, 'Dacia', 'Sandero', 2021, 45000, 'Manuelle', 'Essence', 68000, 'oui', 1, 92);

INSERT INTO vehicules_references (marque, modele, annee_debut, annee_fin, prix_moyen_reference, popularite, fiabilite_note) VALUES
('Renault', 'Clio', 2018, 2024, 85000, 90, 8),
('Dacia', 'Sandero', 2018, 2024, 75000, 85, 8);
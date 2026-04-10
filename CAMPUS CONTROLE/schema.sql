-- ================================================================
-- BASE DE DONNÉES — Portail Étudiant Université de Yassa
-- Exécuter ce script une seule fois pour créer toutes les tables
-- ================================================================

CREATE DATABASE IF NOT EXISTS `portail_yassa`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `portail_yassa`;

-- ================================================================
-- TABLE : etudiants
-- ================================================================
CREATE TABLE IF NOT EXISTS `etudiants` (
    `id`               VARCHAR(20)  NOT NULL PRIMARY KEY,
    `nom`              VARCHAR(100) NOT NULL,
    `prenom`           VARCHAR(100) NOT NULL,
    `classe`           VARCHAR(150) NOT NULL,
    `cycle`            ENUM('bts','ing') DEFAULT NULL,
    `filiere`          VARCHAR(100) DEFAULT NULL,
    `annee`            TINYINT      DEFAULT NULL,
    `date_naissance`   DATE         DEFAULT NULL,
    `lieu_naissance`   VARCHAR(150) DEFAULT NULL,
    `email`            VARCHAR(150) DEFAULT NULL,
    `password`         VARCHAR(255) NOT NULL DEFAULT 'etudiant123',
    `hide_grades`      TINYINT(1)   NOT NULL DEFAULT 0,
    `hide_validation`  TINYINT(1)   NOT NULL DEFAULT 0,
    `tranche1`         ENUM('payee','non-payee') NOT NULL DEFAULT 'non-payee',
    `tranche2`         ENUM('payee','non-payee') NOT NULL DEFAULT 'non-payee',
    `tranche3`         ENUM('payee','non-payee') NOT NULL DEFAULT 'non-payee',
    `absences_just`    SMALLINT     NOT NULL DEFAULT 0,
    `absences_injust`  SMALLINT     NOT NULL DEFAULT 0,
    `statut_sem1`      ENUM('valide','non-valide') NOT NULL DEFAULT 'non-valide',
    `statut_sem2`      ENUM('valide','non-valide') NOT NULL DEFAULT 'non-valide',
    `parent_code`      VARCHAR(6)   DEFAULT NULL,
    `parent_code_expiry` BIGINT     DEFAULT NULL,
    `created_at`       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE : notes
-- ================================================================
CREATE TABLE IF NOT EXISTS `notes` (
    `id`          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `etudiant_id` VARCHAR(20)  NOT NULL,
    `semestre`    TINYINT      NOT NULL,
    `matiere`     VARCHAR(150) NOT NULL,
    `note`        DECIMAL(4,2) NOT NULL,
    `coefficient` TINYINT      NOT NULL DEFAULT 1,
    FOREIGN KEY (`etudiant_id`) REFERENCES `etudiants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE : observations
-- ================================================================
CREATE TABLE IF NOT EXISTS `observations` (
    `id`          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `etudiant_id` VARCHAR(20)  NOT NULL,
    `texte`       TEXT         NOT NULL,
    `auteur`      VARCHAR(150) NOT NULL DEFAULT 'Administration',
    `date_obs`    DATE         NOT NULL DEFAULT (CURRENT_DATE),
    FOREIGN KEY (`etudiant_id`) REFERENCES `etudiants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE : parents
-- ================================================================
CREATE TABLE IF NOT EXISTS `parents` (
    `id`          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `username`    VARCHAR(100) NOT NULL UNIQUE,
    `password`    VARCHAR(255) NOT NULL,
    `nom`         VARCHAR(150) NOT NULL,
    `child_id`    VARCHAR(20)  NOT NULL,
    `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`child_id`) REFERENCES `etudiants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE : admins
-- ================================================================
CREATE TABLE IF NOT EXISTS `admins` (
    `id`       INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE : messages
-- ================================================================
CREATE TABLE IF NOT EXISTS `messages` (
    `id`          INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `from_type`   ENUM('student','parent') NOT NULL,
    `sender_id`   VARCHAR(100) NOT NULL,
    `sender_name` VARCHAR(200) NOT NULL,
    `subject`     VARCHAR(250) NOT NULL,
    `body`        TEXT         NOT NULL,
    `created_at`  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- TABLE : message_replies (réponses admin)
-- ================================================================
CREATE TABLE IF NOT EXISTS `message_replies` (
    `id`         INT  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `message_id` INT  NOT NULL,
    `body`       TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`message_id`) REFERENCES `messages`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ================================================================
-- DONNÉES DE DÉMO
-- ================================================================

-- Admin par défaut (mot de passe : admin123)
INSERT IGNORE INTO `admins` (`username`, `password`)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
-- Note : hash bcrypt de 'admin123'
-- Si bcrypt ne fonctionne pas sur ton hébergeur, remplace par password('admin123') ou un hash MD5

-- Étudiants de démo
INSERT IGNORE INTO `etudiants` (`id`,`nom`,`prenom`,`classe`,`cycle`,`filiere`,`annee`,`date_naissance`,`lieu_naissance`,`email`,`password`,`tranche1`,`tranche2`,`tranche3`,`absences_just`,`absences_injust`,`statut_sem1`,`statut_sem2`)
VALUES
('ETU001','Dupont','Jean','BTS Génie Logiciel — 2ème année','bts','Génie Logiciel',2,'2000-03-15','Yaoundé, Cameroun','jean.dupont@uy.cm','etudiant123','payee','payee','non-payee',3,2,'valide','valide'),
('ETU002','Martin','Marie','BTS Marketing — 1ère année','bts','Marketing',1,'2001-07-22','Douala, Cameroun','marie.martin@uy.cm','etudiant456','payee','non-payee','non-payee',5,7,'valide','non-valide'),
('ETU003','Nguyen','Paul','Ingénieur Génie Logiciel — 3ème année','ing','Génie Logiciel',3,'1999-11-08','Bafoussam, Cameroun','paul.nguyen@uy.cm','etudiant789','payee','payee','payee',2,0,'valide','valide');

-- Notes ETU001 — Semestre 1
INSERT IGNORE INTO `notes` (`etudiant_id`,`semestre`,`matiere`,`note`,`coefficient`) VALUES
('ETU001',1,'Algorithmique',16,4),
('ETU001',1,'Bases de données',14,3),
('ETU001',1,'Réseaux',12,3),
('ETU001',2,'Intelligence Artificielle',15,4),
('ETU001',2,'Génie Logiciel',13,3),
('ETU001',2,'Sécurité Informatique',11,3);

-- Notes ETU002
INSERT IGNORE INTO `notes` (`etudiant_id`,`semestre`,`matiere`,`note`,`coefficient`) VALUES
('ETU002',1,'Principes du Marketing',14,4),
('ETU002',1,'Comportement du consommateur',13,3),
('ETU002',2,'Marketing Digital',9,4),
('ETU002',2,'Techniques de vente',8,3);

-- Notes ETU003
INSERT IGNORE INTO `notes` (`etudiant_id`,`semestre`,`matiere`,`note`,`coefficient`) VALUES
('ETU003',1,'Algorithmique avancée',17,4),
('ETU003',1,'Architecture des systèmes',16,3),
('ETU003',2,'Intelligence Artificielle',18,4),
('ETU003',2,'Machine Learning',15,3);

-- Observations de démo
INSERT IGNORE INTO `observations` (`etudiant_id`,`texte`,`auteur`,`date_obs`) VALUES
('ETU001','Étudiant sérieux, participe activement en cours.','Prof. Mballa','2024-02-10'),
('ETU001','Léger retard dans les rendus de TPs.','Prof. Nkodo','2024-03-05'),
('ETU002','Nombreuses absences non justifiées. Convocation en cours.','Directeur Académique','2024-01-20'),
('ETU003','Excellent dossier. Major de promotion probable.','Prof. Atangana','2024-03-01');

-- Parents de démo (mot de passe : parent123, parent456, parent789)
INSERT IGNORE INTO `parents` (`username`,`password`,`nom`,`child_id`) VALUES
('parent001','parent123','M. et Mme Dupont','ETU001'),
('parent002','parent456','M. et Mme Martin','ETU002'),
('parent003','parent789','M. et Mme Nguyen','ETU003');

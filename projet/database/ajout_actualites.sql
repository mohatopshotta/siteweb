-- À importer UNE FOIS dans la base hsp_gdh existante (phpMyAdmin > Importer)
CREATE TABLE IF NOT EXISTS `actualite` (
    `id_actualite` int UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_auteur` int UNSIGNED DEFAULT NULL,
    `titre` varchar(150) NOT NULL,
    `contenu` text NOT NULL,
    `date_publication` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_actualite`),
    CONSTRAINT `fk_actualite_auteur` FOREIGN KEY (`id_auteur`)
        REFERENCES `utilisateur` (`id_utilisateur`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

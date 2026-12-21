-- Comparo² : migration d'une base existante (MariaDB 10.x, latin1) vers MariaDB 11.8
--
-- ⚠ FAIRE UNE SAUVEGARDE AVANT :  mariadb-dump --default-character-set=binary comparo > comparo-avant-migration.sql
--
-- Ordre conseillé :
--   1. importer la sauvegarde dans MariaDB 11.8 (ou mettre à jour le serveur sur place) ;
--   2. lancer le DIAGNOSTIC ci-dessous ;
--   3. lancer ce script (cas normal), ou la variante « double encodage » en fin de fichier si le diagnostic l'indique.
--
-- ---------------------------------------------------------------------------
-- DIAGNOSTIC (à lancer seul, avant la migration)
-- Compte les noms de fichiers qui contiennent de l'UTF-8 « doublement encodé »
-- (des octets UTF-8 rangés tels quels dans une colonne latin1 : « Ã© » au lieu de « é »).
--
--   SELECT COUNT(*) AS double_encodage FROM comparos
--    WHERE HEX(CONCAT(nom_st1, nom_st2)) REGEXP '^(..)*C3[89AB][0-9A-F]';
--
--   SELECT COUNT(*) AS accents_normaux FROM comparos
--    WHERE HEX(CONCAT(nom_st1, nom_st2)) REGEXP '^(..)*E[0-9A-F]';
--
-- * double_encodage = 0 (cas attendu) : lancer ce script tel quel.
-- * double_encodage > 0 et accents_normaux ≈ 0 : utiliser la variante en fin de fichier.
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;

-- Dates « zéro » : refusées dans les valeurs par défaut lorsque NO_ZERO_DATE est actif
-- (on les remplace avant de changer les définitions de colonnes).
SET SESSION sql_mode = REPLACE(REPLACE(@@SESSION.sql_mode, 'NO_ZERO_DATE', ''), 'NO_ZERO_IN_DATE', '');

UPDATE comparos SET created = '1970-01-02 00:00:00' WHERE created = '0000-00-00 00:00:00';
UPDATE comparos SET last_view = '1970-01-02 00:00:00' WHERE last_view = '0000-00-00 00:00:00';
UPDATE posts SET post_time = '1970-01-02 00:00:00' WHERE post_time = '0000-00-00 00:00:00';
UPDATE erreurs SET heure = '1970-01-02 00:00:00' WHERE heure = '0000-00-00 00:00:00';

-- Colonnes et table utilisées par le module teams/ mais absentes du schéma d'origine
ALTER TABLE subtitles ADD COLUMN IF NOT EXISTS `timing` int(11) NOT NULL DEFAULT '0';
CREATE TABLE IF NOT EXISTS `dispatch_modes` (
  `subid` int(11) NOT NULL,
  `index` tinyint(4) NOT NULL,
  `mode` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`subid`,`index`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La clé primaire de `stats` (varchar(512)) dépasserait la limite de 1000 octets de MyISAM en utf8mb4.
-- Table non utilisée par le code : on réduit la colonne avant la conversion.
ALTER TABLE stats MODIFY `text` varchar(250) NOT NULL;

-- Conversion latin1 -> utf8mb4 (les TINYTEXT/TEXT sont agrandis automatiquement si besoin)
ALTER TABLE commentaires   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE compare        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE comparos       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE discuss        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE dispatch       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE erreurs        CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE files          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `groups`       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE groups_comparos CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE modified_lines CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE posts          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE stats          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE subtitles      CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE teams          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE teams_steps    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE userkeys       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE users          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE users_teams    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Valeurs par défaut compatibles avec le mode strict et sans date « zéro »
ALTER TABLE compare
  MODIFY `idvo` varchar(10) NOT NULL DEFAULT '',
  MODIFY `idsc` varchar(10) NOT NULL DEFAULT '',
  MODIFY `stats_total` tinyint(4) NOT NULL DEFAULT '0';
ALTER TABLE comparos
  MODIFY `nom_vo` varchar(128) NOT NULL DEFAULT '',
  MODIFY `nom_sc` varchar(128) NOT NULL DEFAULT '',
  MODIFY `created` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  MODIFY `last_view` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE discuss MODIFY `pseudo` varchar(32) NOT NULL DEFAULT '';
ALTER TABLE erreurs MODIFY `heure` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE groups_comparos MODIFY `nom` varchar(128) NOT NULL DEFAULT '';
ALTER TABLE posts MODIFY `post_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE users MODIFY `email` varchar(128) NOT NULL DEFAULT '';
ALTER TABLE users_teams MODIFY `status` enum('0','1') NOT NULL DEFAULT '0';
ALTER TABLE `teams` MODIFY `teamid` int(11) NOT NULL AUTO_INCREMENT, MODIFY `userid` int(11) NOT NULL;
ALTER TABLE teams_steps MODIFY `teamid` int(11) NOT NULL;
ALTER TABLE users MODIFY `uid` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE users_teams MODIFY `teamid` int(11) NOT NULL, MODIFY `userid` int(11) NOT NULL;

-- Mots de passe : password_hash() (60 caractères aujourd'hui, jusqu'à 255 pour les algorithmes à venir).
-- Les anciens hachages SHA-1 restent valables et sont convertis à la connexion suivante de chaque utilisateur.
ALTER TABLE users MODIFY `password` varchar(255) NOT NULL;

-- Sessions de connexion : le cookie ne contient plus le hachage du mot de passe mais un jeton aléatoire,
-- dont seule l'empreinte SHA-256 est stockée ici. (Les utilisateurs devront se reconnecter une fois.)
CREATE TABLE IF NOT EXISTS `user_sessions` (
  `token` char(64) NOT NULL,
  `uid` int(11) NOT NULL,
  `expires` datetime NOT NULL,
  PRIMARY KEY (`token`),
  KEY `uid` (`uid`),
  KEY `expires` (`expires`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index utiles (recherches faites à chaque comparaison / affichage)
ALTER TABLE files ADD INDEX IF NOT EXISTS `sha1` (`sha1`);
ALTER TABLE discuss ADD INDEX IF NOT EXISTS `comparo` (`comparo`);

-- ---------------------------------------------------------------------------
-- VARIANTE « DOUBLE ENCODAGE » (seulement si le diagnostic l'indique)
-- Les octets stockés sont déjà de l'UTF-8 : il ne faut pas les reconvertir, mais les relire tels quels.
-- Au lieu de lancer ce script directement :
--
--   mariadb-dump --default-character-set=latin1 --skip-set-charset comparo \
--     | sed -e 's/CHARSET=latin1/CHARSET=utf8mb4/g' -e 's/COLLATE=latin1_swedish_ci//g' > comparo-utf8.sql
--   mariadb --default-character-set=utf8mb4 comparo < comparo-utf8.sql
--
-- puis lancer ce script : les tables étant déjà en utf8mb4, les CONVERT TO ne changent plus rien.
-- ---------------------------------------------------------------------------

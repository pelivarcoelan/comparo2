-- Comparo² : structure de la base pour une installation neuve
-- Cible : MariaDB 11.8 LTS (compatible MariaDB 10.5+ et 12.x)
--
-- Pour mettre à jour une base existante, utilisez plutôt sql/migration-mariadb-11.8.sql
--
-- Changements par rapport au dump d'origine (MySQL 5.5, 2012) :
--  * jeu de caractères utf8mb4 au lieu de latin1 (l'application envoie de l'UTF-8) ;
--  * plus de dates par défaut '0000-00-00 00:00:00' (refusées avec NO_ZERO_DATE) ;
--  * valeurs par défaut sur les colonnes que l'application n'alimente pas toujours
--    (le mode strict, actif par défaut, refuse sinon l'INSERT) ;
--  * ajout de subtitles.timing et de la table dispatch_modes, utilisées par le module teams/
--    mais absentes du dump d'origine.

SET NAMES utf8mb4;
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `commentaires` (
  `comparo` varchar(10) NOT NULL,
  `index` int(11) NOT NULL,
  `text` text NOT NULL,
  `heure` datetime NOT NULL,
  PRIMARY KEY (`comparo`,`index`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `compare` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `idnonrelu` varchar(10) NOT NULL,
  `idrelu` varchar(10) NOT NULL,
  `idvo` varchar(10) NOT NULL DEFAULT '',
  `idsc` varchar(10) NOT NULL DEFAULT '',
  `file` varchar(10) NOT NULL,
  `charset` tinyint(4) NOT NULL DEFAULT '0',
  `keep` enum('1','0') NOT NULL DEFAULT '0',
  `tags` enum('1','0') NOT NULL DEFAULT '1',
  `highTolerance` enum('0','1') NOT NULL DEFAULT '0',
  `stats_total` tinyint(4) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `comparos` (
  `id` varchar(10) NOT NULL,
  `comparatif` int(11) NOT NULL,
  `nom_st1` varchar(128) NOT NULL,
  `nom_st2` varchar(128) NOT NULL,
  `nom_vo` varchar(128) NOT NULL DEFAULT '',
  `nom_sc` varchar(128) NOT NULL DEFAULT '',
  `created` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_view` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `code` varchar(10) NOT NULL,
  `discuss` enum('1','0') NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `discuss` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `comparo` varchar(10) NOT NULL,
  `pseudo` varchar(32) NOT NULL DEFAULT '',
  `value` varchar(256) NOT NULL,
  `ind` int(11) NOT NULL,
  `heure` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `comparo` (`comparo`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dispatch` (
  `userid` int(11) NOT NULL,
  `subid` int(11) NOT NULL,
  `index` tinyint(4) NOT NULL,
  `from` tinyint(4) NOT NULL DEFAULT '0',
  `to` tinyint(4) NOT NULL DEFAULT '0',
  `step` tinyint(4) NOT NULL,
  PRIMARY KEY (`userid`,`subid`,`index`,`step`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `dispatch_modes` (
  `subid` int(11) NOT NULL,
  `index` tinyint(4) NOT NULL,
  `mode` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`subid`,`index`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `erreurs` (
  `error` varchar(10) NOT NULL,
  `heure` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `files` (
  `id` varchar(10) NOT NULL,
  `sha1` varchar(40) NOT NULL,
  `size` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sha1` (`sha1`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `groups` (
  `id` varchar(10) NOT NULL,
  `name` varchar(128) NOT NULL,
  `public_key` varchar(10) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `groups_comparos` (
  `group` varchar(10) NOT NULL,
  `comparo` varchar(10) NOT NULL,
  `added` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nom` varchar(128) NOT NULL DEFAULT '',
  PRIMARY KEY (`group`,`comparo`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `modified_lines` (
  `comparoid` varchar(10) NOT NULL,
  `idline` mediumint(9) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`comparoid`,`idline`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `posts` (
  `postid` int(11) NOT NULL AUTO_INCREMENT,
  `subid` int(11) NOT NULL,
  `userid` int(11) NOT NULL,
  `post_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `post_text` text NOT NULL,
  PRIMARY KEY (`postid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table non utilisée par le code actuel, conservée pour compatibilité.
-- varchar(250) : une clé MyISAM est limitée à 1000 octets (4 octets par caractère en utf8mb4).
CREATE TABLE IF NOT EXISTS `stats` (
  `text` varchar(250) NOT NULL,
  `count` tinyint(4) NOT NULL DEFAULT '0',
  PRIMARY KEY (`text`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subtitles` (
  `subid` int(11) NOT NULL AUTO_INCREMENT,
  `teamid` int(11) NOT NULL,
  `episode` smallint(6) NOT NULL,
  `saison` smallint(6) NOT NULL,
  `episodename` varchar(128) NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '1',
  `created` datetime NOT NULL,
  `timing` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`subid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teams` (
  `teamid` int(11) NOT NULL AUTO_INCREMENT,
  `userid` int(11) NOT NULL,
  `name` varchar(128) NOT NULL,
  PRIMARY KEY (`teamid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teams_steps` (
  `teamid` int(11) NOT NULL,
  `index` int(1) NOT NULL,
  `name` varchar(64) NOT NULL,
  `color` varchar(7) NOT NULL,
  PRIMARY KEY (`teamid`,`index`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `userkeys` (
  `public` varchar(10) NOT NULL,
  `private` varchar(16) NOT NULL,
  PRIMARY KEY (`public`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `uid` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(128) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(128) NOT NULL DEFAULT '',
  PRIMARY KEY (`uid`),
  UNIQUE KEY `username` (`username`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `token` char(64) NOT NULL,
  `uid` int(11) NOT NULL,
  `expires` datetime NOT NULL,
  PRIMARY KEY (`token`),
  KEY `uid` (`uid`),
  KEY `expires` (`expires`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users_teams` (
  `teamid` int(11) NOT NULL,
  `userid` int(11) NOT NULL,
  `status` enum('0','1') NOT NULL DEFAULT '0',
  PRIMARY KEY (`teamid`,`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

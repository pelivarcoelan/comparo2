# Mettre à jour Comparo² sur le serveur

Ce document explique comment installer la nouvelle version sur un serveur qui fait tourner l'ancienne.
La liste des changements se trouve dans [CHANGELOG.md](CHANGELOG.md).

Il s'agit d'un hébergement PHP classique (Apache, PHP et MariaDB). Docker n'est pas nécessaire.

## Ce qu'il faut sur le serveur

- **PHP 8.4 ou plus récent**, avec les extensions `mysqli`, `mbstring`, `iconv` et `zlib`.
  Sous Debian ou Ubuntu : `apt install php8.4 php8.4-mysql php8.4-mbstring`. Les deux autres sont incluses d'office.
  S'il manque une extension, le site affiche son nom au lieu d'une page d'erreur.
- **MariaDB 10.5 ou plus récent**. La version visée est la 11.8.
- **Apache** avec `mod_rewrite` et `AllowOverride All` sur le dossier du site. Le fichier `.htaccess` gère
  les adresses du type `view-XXXX.html`.
- **Composer**, pour installer Smarty. Sans Composer sur le serveur, on peut lancer `composer install` sur un autre
  ordinateur et envoyer le dossier `vendor/` obtenu.

## 1. Sauvegarder

Avant toute chose, sauvegarder la base et le dossier des fichiers envoyés :

```sh
mariadb-dump --default-character-set=binary comparo > comparo-avant-migration.sql
```

## 2. Mettre à jour le code

```sh
git pull
composer install --no-dev
mkdir -p templates_c && chown www-data templates_c
rm -f templates_c/*.php
```

`templates_c` contient les pages préparées par Smarty. Le serveur web doit pouvoir y écrire, et l'ancien contenu
doit être vidé.

Pour savoir si une faille a été publiée depuis dans Smarty, lancer de temps en temps `composer audit`.
S'il signale quelque chose, `composer update` installe la version corrigée.

Les anciens dossiers `inc/smarty/`, `js/ui/`, `js/flot/`, `js/markitup/`, `js/theme/` et `styles/colorpicker/`
ne servent plus. `git pull` les supprime ; avec une copie manuelle des fichiers, il faut les effacer soi-même.

## 3. Vérifier la configuration

Le fichier `config.inc.php` existant reste valable. Deux réglages ont été ajoutés :

| Réglage | Valeur par défaut | Rôle |
|---|---|---|
| `mysql_charset` | `utf8mb4` | Encodage utilisé pour parler à la base. |
| `hide_sql_errors` | `true` | Cache le détail des erreurs SQL aux visiteurs. Ne mettre `false` que pour chercher un problème. |

Le réglage `grain_de_sel` ne doit pas changer : il sert à reconnaître les anciens mots de passe
jusqu'à ce qu'ils soient convertis.

Les dossiers `folder_uploads` et `folder_comparos` ne changent pas. Les comparos enregistrés par l'ancienne version
sont relus tels quels.

## 4. Mettre à jour la base

- **Base existante** : exécuter `sql/migration-mariadb-11.8.sql`. Le début du fichier contient deux requêtes
  de vérification à lancer avant. Elles indiquent si la base contient des accents mal enregistrés ; dans ce cas,
  il faut utiliser la variante proposée à la fin du fichier.
- **Nouvelle installation** : importer `comparo-structure.sql`.

Le script de migration :
- convertit les tables en `utf8mb4`, ce qui permet d'enregistrer les emoji ;
- remplace les dates « 0000-00-00 », refusées par MariaDB 11 ;
- ajoute les valeurs par défaut exigées par le mode strict de MariaDB ;
- crée les tables qui manquaient au module Teams ;
- prépare le nouveau système de connexion (colonne `password` agrandie, table `user_sessions`).

Après la mise à jour, chaque utilisateur devra se reconnecter une fois.

## Pour les développeurs

Les principales modifications du code :

- Les constructeurs à l'ancienne mode (`function db()`, `function User()`) sont devenus des `__construct()`.
  PHP 8 ne les appelait plus : c'est ce qui empêchait le site de démarrer.
- Les fonctions retirées de PHP (`mysql_*`, `ereg_replace`, `each`, `get_magic_quotes_gpc`) sont remplacées.
- `mysqli` ne lance pas d'exceptions, comme avant PHP 8.1, pour garder le même traitement des erreurs.
- `htmlspecialchars()` est appelée avec des options explicites, car ses valeurs par défaut ont changé en PHP 8.1.
- MariaDB 11 ignore le tri d'une sous-requête : la page « Gérer les teams » utilise maintenant `ROW_NUMBER()`.
- Certaines dates sont calculées en PHP plutôt qu'en SQL, car `FROM_UNIXTIME()` et `NOW()` dépendent
  du fuseau horaire du serveur MariaDB.
- Flot 4.2 utilise encore `jQuery.isFunction`, retirée de jQuery 4 : `js/vendor/jquery.flot-jquery4.js` la rétablit.
  Ce fichier pourra être supprimé quand une version de Flot s'en passera.
- `js/comparo-cookie.js` garde l'ancienne écriture `$.cookie()` en s'appuyant sur js-cookie.
- Les bibliothèques JavaScript sont dans `js/vendor/`, avec leurs licences dans `js/vendor/licenses/`.

## Limite connue

Les formulaires n'ont pas de protection CSRF dédiée. L'option `SameSite` des cookies bloque déjà
la plupart des attaques de ce type.

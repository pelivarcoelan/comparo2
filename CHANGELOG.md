# Journal des modifications

## Décembre 2026 : passage à PHP 8.4 et MariaDB 11.8

Comparo² fonctionne maintenant avec PHP 8.4 et MariaDB 11.8. L'ancienne version ne démarrait plus du tout sous PHP 8.

La procédure de mise à jour du serveur est décrite dans [MIGRATION.md](MIGRATION.md).

### Ce qui change pour les utilisateurs

- Les sous-titres en UTF-8 s'affichent correctement, même quand on laisse l'encodage proposé par défaut.
  Avant, les lettres accentuées devenaient « Ã© ».
- Les fichiers `.srt` enregistrés avec des fins de ligne Unix, courants sous Linux et macOS, sont acceptés.
  Ils étaient refusés avec le message « Impossible de décoder le sous-titre ».
- Le sous-titre relu téléchargé ne perd plus sa dernière réplique.
- Une ligne contenant un caractère inattendu n'apparaît plus vide : seul le caractère fautif est mal affiché.
- Les commentaires et les discussions acceptent les emoji et les textes longs. Avant, ils pouvaient disparaître
  sans aucun message d'erreur.
- L'ajout d'un comparo à un groupe fonctionne de nouveau.
- Supprimer le dernier message d'une discussion ne laisse plus un cadre vide.
- Chacun devra se reconnecter une fois après la mise à jour, à cause du nouveau système de connexion.

### Comparo Teams

Le module Teams, qui permet à une équipe de se répartir le travail sur un sous-titre, ne fonctionnait plus. Il est réparé.

- Le choix des couleurs des étapes utilise le sélecteur de couleur du navigateur.
- La barre de mise en forme du forum a été refaite avec les mêmes boutons. Les raccourcis Ctrl+B, Ctrl+I et Ctrl+U
  fonctionnent.
- Les smileys du forum s'affichent en emoji. Les images prévues n'avaient jamais été fournies.
- La page « Gérer les teams » indique bien le dernier sous-titre en cours de chaque équipe, et non un sous-titre
  pris au hasard.

### Sécurité

- Les mots de passe sont protégés par bcrypt au lieu de SHA-1, qui se cassait très vite en cas de vol de la base.
  Les comptes existants sont convertis automatiquement à leur prochaine connexion.
- Le cookie de connexion ne contient plus le mot de passe haché. C'est un jeton tiré au hasard, valable 30 jours
  et annulé à la déconnexion. Un cookie volé ne donne donc plus un accès définitif au compte.
- Seul le créateur d'un comparo peut activer ou désactiver ses discussions. N'importe qui pouvait le faire.
- Une faille d'injection SQL, exploitable par un cookie modifié, est corrigée.
- Un faux cookie de connexion ne fait plus passer le visiteur pour connecté.
- Dans le forum, les liens et les images n'acceptent que des adresses `http://` ou `https://`. Il n'est plus possible
  d'y glisser du JavaScript ou du code CSS.
- Un membre d'une équipe ne peut plus modifier le sous-titre d'une autre équipe.
- Les erreurs SQL ne sont plus affichées aux visiteurs.
- Les cookies du site ne sont plus envoyés quand la requête vient d'un autre site (option `SameSite`).
- Les bibliothèques JavaScript, qui avaient des failles connues, sont à jour (voir plus bas).

### Bibliothèques

Toutes les bibliothèques dataient de 2008 ou 2009.

| Rôle | Avant | Maintenant |
|---|---|---|
| Modèles de pages (PHP) | Smarty 2.6 | Smarty 5.9 |
| JavaScript de base | jQuery 1.2 et 1.3 | jQuery 4.1 |
| Animations, fenêtres, curseurs | jQuery UI 1.6 | jQuery UI 1.14 |
| Graphique des modifications | Flot 0.5 | Flot 4.2 |
| Cookies | plugin jQuery Cookies | js-cookie 3.0 |
| Fenêtre « Copier la ligne » | Thickbox | jQuery UI |
| Infobulle des timings | jTip | code propre au site |
| Choix des couleurs (Teams) | ColorPicker | sélecteur du navigateur |
| Barre de mise en forme du forum | markItUp | code propre au site |

Thickbox, jTip, ColorPicker et markItUp ne sont plus maintenus depuis des années. Il était plus simple et plus sûr
de les remplacer par quelques lignes de code que de les garder.

Text_Diff, qui calcule les différences entre deux textes, est conservée. Il n'en existe aucune version maintenue,
et le paquet que l'on trouve sur Composer donne des résultats faux. Elle a été adaptée à PHP 8 sans changer ses résultats.

### Performances

La création d'un comparo est environ deux fois plus rapide : 43 millisecondes au lieu de 83 en temps médian.
La mesure porte sur 500 comparaisons de vrais sous-titres, faites tour à tour par l'ancienne et la nouvelle
version, sur la même machine et avec les mêmes réglages. Le gain vient surtout de PHP 8, bien plus rapide que PHP 7.4.

L'affichage d'un comparo déjà créé ne change pas : il prenait déjà moins de 5 millisecondes.

### Comment ça a été vérifié

- 2 230 comparaisons faites avec de vrais sous-titres de films et de séries, ainsi que des versions retouchées
  et des fichiers piégés. Chaque comparaison a été envoyée à l'ancienne et à la nouvelle version, puis les pages
  obtenues ont été comparées. Les seules différences sont les corrections listées plus haut.
- Un parcours complet du site : création de comparos, commentaires, discussions, groupes, comptes et module Teams.
- 3 000 requêtes volontairement absurdes ou malveillantes, sans une seule erreur PHP.
- La migration d'une base remplie par l'ancienne version : ses 4 240 comparos s'affichent ensuite à l'identique.
- La connexion avec des comptes créés par l'ancienne version, y compris avec un mot de passe accentué :
  le mot de passe est reconnu, puis converti en bcrypt.
- Toutes les pages testées dans un navigateur, sans erreur JavaScript.

Versions utilisées pour ces tests : PHP 8.4.29, MariaDB 11.8.10 et Apache 2.4.72.
L'ancienne version servait de référence, sous PHP 7.4.33 et MariaDB 10.5.29.

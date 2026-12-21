// $.cookie() de l'ancien plugin jquery.cookies.js, réécrit sur js-cookie (js/vendor/js.cookie.min.js).
// Lecture : $.cookie(nom) renvoie null si le cookie n'existe pas, comme avant.
// Écriture : $.cookie(nom, valeur, { expires: jours }) ; valeur null = suppression.
(function ($) {
  $.cookie = function (name, value, options) {
    if ( value === undefined ) {
      var current = Cookies.get(name);
      return current === undefined ? null : current;
    }
    // path vide : chemin par défaut du navigateur (dossier de la page), comme l'ancien plugin,
    // pour que les cookies déjà enregistrés chez les visiteurs continuent d'être remplacés
    options = $.extend({ path: "", sameSite: "Lax" }, options || {});
    if ( value === null ) {
      Cookies.remove(name, options);
      return;
    }
    Cookies.set(name, String(value), options);
  };
})(jQuery);

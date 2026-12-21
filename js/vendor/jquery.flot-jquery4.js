// Flot 4.2.6 (dernière version publiée) appelle encore jQuery.isFunction(), retiré dans jQuery 4.
// Ce petit ajout le rétablit pour Flot ; à supprimer si une future version de Flot s'en passe.
if ( typeof jQuery.isFunction !== "function" ) {
  jQuery.isFunction = function (obj) {
    return typeof obj === "function";
  };
}

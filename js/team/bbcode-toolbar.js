// Barre d'outils BBCode du forum Teams (remplace markItUp!, plus maintenu).
// Mêmes boutons que l'ancien jeu « bbcode » ; les balises sont celles que comprend inc/markitup.bbcode-parser.php.
(function ($) {
  var buttons = [
    { name: "Gras (Ctrl+B)", icon: "bold", key: "B", open: "[b]", close: "[/b]" },
    { name: "Italique (Ctrl+I)", icon: "italic", key: "I", open: "[i]", close: "[/i]" },
    { name: "Souligné (Ctrl+U)", icon: "underline", key: "U", open: "[u]", close: "[/u]" },
    { separator: true },
    { name: "Image", icon: "picture", ask: "Adresse de l'image (http://…)", replace: function (url) { return "[img]" + url + "[/img]"; } },
    { name: "Lien", icon: "link", ask: "Adresse du lien (http://…)", open: function (url) { return "[url=" + url + "]"; }, close: "[/url]", placeholder: "texte du lien" },
    { separator: true },
    { name: "Grand", icon: "fonts", open: "[size=200]", close: "[/size]" },
    { name: "Petit", icon: "fonts", open: "[size=50]", close: "[/size]", className: "small" },
    { separator: true },
    { name: "Liste à puces", icon: "list-bullet", open: "[list]\n", close: "\n[/list]" },
    { name: "Liste numérotée", icon: "list-numeric", open: "[list=1]\n", close: "\n[/list]" },
    { name: "Élément de liste", icon: "list-item", open: "[*] ", close: "" },
    { separator: true },
    { name: "Citation", icon: "quotes", open: "[quote]", close: "[/quote]" },
    { name: "Code", icon: "code", open: "[code]", close: "[/code]" },
    { separator: true },
    { name: "Retirer les balises de la sélection", icon: "clean", clean: true }
  ];

  function insert(textarea, button) {
    var start = textarea.selectionStart, end = textarea.selectionEnd;
    var value = textarea.value, selection = value.substring(start, end), text;

    if ( button.clean ) {
      text = selection.replace(/\[(.*?)\]/g, "");
    }
    else {
      var answer = "";
      if ( button.ask ) {
        answer = window.prompt(button.ask, "http://");
        if ( answer === null ) return;
      }
      if ( button.replace ) {
        text = button.replace(answer);
      }
      else {
        var open = typeof button.open === "function" ? button.open(answer) : button.open;
        if ( selection === "" && button.placeholder ) selection = button.placeholder;
        text = open + selection + button.close;
      }
    }

    textarea.value = value.substring(0, start) + text + value.substring(end);
    textarea.focus();
    textarea.selectionStart = start;
    textarea.selectionEnd = start + text.length;
  }

  $.fn.bbcodeToolbar = function (imagesPath) {
    return this.each(function () {
      var textarea = this;
      var bar = $('<ul class="bbcode-toolbar"></ul>');

      $.each(buttons, function (i, button) {
        if ( button.separator ) {
          bar.append('<li class="separator"></li>');
          return;
        }
        var link = $('<a href="#"></a>').attr("title", button.name).text(button.name)
          .css("background-image", "url(" + imagesPath + button.icon + ".png)")
          .on("click", function () { insert(textarea, button); return false; });
        bar.append($("<li></li>").addClass(button.className || "").append(link));
      });
      $(textarea).before(bar);

      // Raccourcis Ctrl+B / Ctrl+I / Ctrl+U
      $(textarea).on("keydown", function (event) {
        if ( ! event.ctrlKey && ! event.metaKey ) return;
        for ( var i = 0; i < buttons.length; i++ ) {
          if ( buttons[i].key && buttons[i].key === String.fromCharCode(event.which) ) {
            insert(textarea, buttons[i]);
            return false;
          }
        }
      });
    });
  };
})(jQuery);

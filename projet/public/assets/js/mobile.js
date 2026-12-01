// ============================================================
// assets/js/mobile.js
// Affichage sur téléphone (le sujet demande un site utilisable sur
// ordinateur, tablette et smartphone). Chargé par includes/header.php.
//
// 1. Menu « hamburger » : sur petit écran, les liens du menu sont repliés
//    derrière un bouton « Menu ». Sans JavaScript, le menu reste affiché en entier.
// 2. Tableaux : chaque cellule reçoit le titre de sa colonne (data-label),
//    pour que le CSS puisse afficher chaque ligne comme une carte sur téléphone.
// ============================================================

document.addEventListener('DOMContentLoaded', function () {

    // ---------- 1. Menu hamburger ----------
    var menu = document.querySelector('.menu');
    var bouton = document.querySelector('.menu-bouton');

    if (menu && bouton) {
        menu.classList.add('menu-replie-possible');

        bouton.addEventListener('click', function () {
            var ouvert = menu.classList.toggle('menu-ouvert');
            bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
            bouton.textContent = ouvert ? '✕ Fermer' : '☰ Menu';
        });
    }

    // ---------- 2. Tableaux en cartes ----------
    document.querySelectorAll('table').forEach(function (tableau) {
        // La ligne de titres : celle du <thead>, sinon la première ligne qui contient des <th>
        var ligneTitres = tableau.querySelector('thead tr') || tableau.querySelector('tr:has(th)');
        if (!ligneTitres) {
            return;
        }

        var titres = Array.prototype.map.call(ligneTitres.children, function (cellule) {
            return cellule.textContent.trim();
        });

        ligneTitres.classList.add('ligne-titres');
        tableau.classList.add('tableau-cartes');

        tableau.querySelectorAll('tr').forEach(function (ligne) {
            if (ligne === ligneTitres) {
                return;
            }
            Array.prototype.forEach.call(ligne.children, function (cellule, i) {
                if (titres[i] && !cellule.hasAttribute('data-label')) {
                    cellule.setAttribute('data-label', titres[i]);
                }
            });
        });
    });
});

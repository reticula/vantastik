/**
 * Bulles d'accueil : une petite bulle animée au-dessus des boutons flottants, à la première visite d'une page.
 *
 * Une cible porte data-bulle="Texte" (et data-bulle-cote="droite" si elle est collée au bord droit de l'écran, "centre" si elle est centrée).
 * data-bulle-cle="nom" regroupe plusieurs pages sous une même mémoire (ex. tous les outils de calcul).
 * Une fois la bulle fermée (clic, touche, Échap ou après quelques secondes), la page est mémorisée dans le navigateur
 * (localStorage, clé « bulles-vues ») et la bulle ne revient plus. Une « page » = chemin + vue/onglet, car une vue
 * différente a d'autres boutons flottants. Pour la revoir : ajouter ?bulles=1 à l'adresse (rien n'est mémorisé alors).
 */
(function () {
    'use strict';
    var CLE = 'bulles-vues';

    function pageCle() {
        var u = new URL(window.location.href);
        return u.pathname + '|' + (u.searchParams.get('vue') || u.searchParams.get('onglet') || '');
    }
    function lire() {
        try { return JSON.parse(window.localStorage.getItem(CLE)) || {}; } catch (e) { return {}; }
    }
    function ecrire(m) {
        try { window.localStorage.setItem(CLE, JSON.stringify(m)); } catch (e) { /* mémorisation impossible : la bulle reviendra */ }
    }

    function init() {
        var cibles = [].slice.call(document.querySelectorAll('[data-bulle]'));
        if (!cibles.length) return;
        var force = new URL(window.location.href).searchParams.has('bulles');
        var avecCle = cibles.filter(function (c) { return c.getAttribute('data-bulle-cle'); })[0];
        var cle = avecCle ? avecCle.getAttribute('data-bulle-cle') : pageCle();
        if (!force && lire()[cle]) return;

        var bulles = [], timer = null;

        function placer() {
            bulles.forEach(function (b) {
                var r = b.cible.getBoundingClientRect();
                var el = b.el;
                var cote = b.cible.getAttribute('data-bulle-cote');
                var droite = cote === 'droite', centre = cote === 'centre';
                var largeur = el.offsetWidth;
                var gauche = centre ? r.left + r.width / 2 - largeur / 2 : (droite ? Math.max(8, r.right - largeur) : Math.max(8, r.left));
                gauche = Math.min(gauche, window.innerWidth - largeur - 8);
                el.style.left = gauche + 'px';
                el.style.bottom = Math.round(window.innerHeight - r.top + 14) + 'px';
                // La flèche pointe le centre de la cible (ou son bord droit pour une barre large).
                var pointe = droite ? Math.min(r.right - gauche - 24, largeur - 24) : (r.left + r.width / 2) - gauche;
                el.style.setProperty('--fleche', Math.max(14, Math.min(pointe, largeur - 26)) + 'px');
            });
        }

        function fermer() {
            if (!bulles.length) return;
            clearTimeout(timer);
            document.removeEventListener('pointerdown', fermer, true);
            document.removeEventListener('keydown', fermer, true);
            window.removeEventListener('resize', placer);
            bulles.forEach(function (b) {
                b.el.classList.add('is-sortie');
                setTimeout(function () { if (b.el.parentNode) b.el.parentNode.removeChild(b.el); }, 260);
            });
            bulles = [];
            if (!force) {
                var m = lire();
                m[cle] = 1;
                ecrire(m);
            }
        }

        function afficher() {
            cibles.forEach(function (c) {
                var r = c.getBoundingClientRect();
                if (!r.width || !r.height) return;
                var el = document.createElement('div');
                el.className = 'bulle';
                el.setAttribute('role', 'status');
                el.textContent = c.getAttribute('data-bulle');
                document.body.appendChild(el);
                bulles.push({ el: el, cible: c });
            });
            if (!bulles.length) return;
            placer();
            window.addEventListener('resize', placer);
            document.addEventListener('pointerdown', fermer, true);
            document.addEventListener('keydown', fermer, true);
            timer = setTimeout(fermer, 12000);
        }

        // Un court délai : la page a fini de se poser (barres flottantes, frise) avant que la bulle ne pointe dessus.
        setTimeout(afficher, 900);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();

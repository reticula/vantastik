(function () {
    'use strict';

    // Première lettre en majuscule (noms de mois/jours issus d'Intl, en minuscules en français).
    function ucfirst(s) { return s.charAt(0).toUpperCase() + s.slice(1); }

    // Vocabulaire métier (statuts, carburants…) : la base stocke ces valeurs dans la langue choisie à
    // l'installation (« Livré » ou « Delivered »), donc jamais de libellé en dur — on passe par la clé
    // (I18N.vocab, voir assets/i18n.js) et par l'option du <select> reconnue sous cette clé.
    // Sans option correspondante (valeur renommée ou retirée de la liste), le champ reste inchangé.
    function selectByKey(select, key) {
        var v = select ? I18N.vocab.optionValue(select, key) : null;
        if (v !== null) select.value = v;
        return v !== null;
    }

    // Restaure la position de défilement après une action qui recharge la page (modification
    // d'une entrée, changement de statut/date inline...) : par défaut le navigateur revient en
    // haut à chaque rechargement complet (POST-redirect-GET côté serveur, pas de navigation
    // SPA), ce qui est pénible en pleine série de modifications sur un même tableau/catégorie.
    // Mémorisée juste avant l'action, restaurée au chargement seulement si on retombe sur la
    // même URL (chemin + query — ex. filtres/tri conservés via le champ _retour des formulaires
    // d'édition), donc jamais après un changement de filtre ou une vraie navigation ailleurs.
    (function () {
        var KEY_PREFIX = 'scrollPos:';

        function scrollKey() {
            return KEY_PREFIX + location.pathname + location.search;
        }

        function saveScroll() {
            try { sessionStorage.setItem(scrollKey(), String(window.scrollY)); } catch (e) {}
        }

        // Formulaires "classiques" (bouton Enregistrer/Supprimer, Entrée dans un champ...).
        document.addEventListener('submit', saveScroll, true);

        // Champs à soumission automatique au changement (statut, date inline, poids/exclusion
        // inline sur la page Répartition des masses — voir badge_select()/date-inline-input/
        // poids_inline_input()/poids_exclu_inline_toggle() dans helpers.php) : appellent
        // form.submit() directement, ce qui ne déclenche PAS l'évènement "submit" écouté ci-dessus.
        document.addEventListener('change', function (event) {
            if (event.target.matches && event.target.matches('.badge-select, .date-inline-input, .poids-inline-input, .poids-exclu-toggle')) {
                saveScroll();
            }
        }, true);

        try {
            var saved = sessionStorage.getItem(scrollKey());
            if (saved !== null) {
                sessionStorage.removeItem(scrollKey());
                var y = parseInt(saved, 10);
                if (!isNaN(y)) window.scrollTo(0, y);
            }
        } catch (e) {}
    })();

    // Dates modifiables en ligne dans les tableaux (voir date_inline_input() dans src/helpers.php) :
    // se soumettent seules, mais PAS sur l'évènement 'change' natif d'un <input type="date"> --
    // celui-ci se déclenche à chaque segment de date qui devient valide pendant la frappe clavier
    // (jour, mois, puis année progressivement : "2", "20", "202" forment chacun une année valide),
    // pas seulement une fois la date entière saisie, et aucune temporisation ne s'est montrée fiable
    // (le temps entre deux chiffres tapés posément peut dépasser n'importe quel délai raisonnable).
    // La validation n'a donc lieu que sur une action explicite de l'utilisateur : touche Entrée, ou
    // perte de focus (tabulation, clic ailleurs). La valeur d'origine est comparée pour ne pas
    // soumettre (et donc recharger la page) quand le champ perd le focus sans avoir été modifié.
    // Exception : une date choisie dans le calendrier natif valide aussitôt le champ, sans attendre
    // la perte de focus. Un 'change' sans frappe clavier préalable sur le champ ne peut venir que
    // du calendrier (data-clavier est posé par keydown, retiré par un clic souris sur le champ) ;
    // un 'change' après frappe clavier (segments de date, flèches haut/bas) reste ignoré.
    function submitDateInlineIfChanged(input) {
        if (input.dataset.soumis) return;
        if (input.value !== input.defaultValue) {
            input.dataset.soumis = '1';
            input.form.submit();
        }
    }
    document.addEventListener('mousedown', function (event) {
        var input = event.target;
        if (input.matches && input.matches('.date-inline-input')) delete input.dataset.clavier;
    }, true);
    document.addEventListener('change', function (event) {
        var input = event.target;
        if (!(input.matches && input.matches('.date-inline-input'))) return;
        if (input.dataset.clavier) return;
        submitDateInlineIfChanged(input);
    }, true);
    document.addEventListener('keydown', function (event) {
        var input = event.target;
        if (!(input.matches && input.matches('.date-inline-input'))) return;
        if (event.key !== 'Enter') {
            if (event.key !== 'Tab' && event.key !== 'Escape' && !event.altKey && !event.ctrlKey && !event.metaKey) {
                input.dataset.clavier = '1';
            }
            return;
        }
        event.preventDefault();
        submitDateInlineIfChanged(input);
    });
    document.addEventListener('blur', function (event) {
        var input = event.target;
        if (!(input.matches && input.matches('.date-inline-input'))) return;
        submitDateInlineIfChanged(input);
    }, true); // 'blur' ne remonte pas (pas de bubbling) : écoute en phase de capture sur document

    // Compteur animé (ex. pourcentage de la jauge d'avancement des Phases) : monte de 0 à la valeur
    // de data-count-up en suivant la même durée que l'arc de la jauge (1,1 s). La valeur finale est
    // déjà dans le HTML : sans JS ou avec "réduire les animations", rien ne bouge.
    document.querySelectorAll('[data-count-up]').forEach(function (el) {
        var cible = parseInt(el.getAttribute('data-count-up'), 10);
        if (isNaN(cible) || cible <= 0) return;
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var duree = 1100;
        var debut = null;
        el.textContent = '0';
        function pas(t) {
            if (debut === null) debut = t;
            var p = Math.min((t - debut) / duree, 1);
            el.textContent = String(Math.round(cible * (1 - Math.pow(1 - p, 3))));
            if (p < 1) requestAnimationFrame(pas);
        }
        requestAnimationFrame(pas);
    });

    // Persistance des filtres (voir le script en tête de views/layout.php, qui mémorise/réapplique
    // la query string d'une page filtrable) : un clic sur "Réinitialiser" efface la mémorisation
    // AVANT de suivre le lien, sinon la page filtrée serait aussitôt réappliquée au chargement
    // suivant et le bouton semblerait ne rien faire. Même liste de pages et même logique de clé
    // que le script de layout.php (chemin, sans le préfixe base_path éventuel).
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('[data-reset-filters]');
        if (!link) return;
        var FILTER_PAGES = ['/phases', '/taches', '/pieces', '/livraisons', '/signets', '/repartition-masses'];
        var path = location.pathname;
        for (var i = 0; i < FILTER_PAGES.length; i++) {
            if (path.slice(-FILTER_PAGES[i].length) === FILTER_PAGES[i]) {
                try { localStorage.removeItem('filters:' + FILTER_PAGES[i]); } catch (e) {}
                break;
            }
        }
    }, true);

    // Confirmation par saisie du mot exact (ex. suppression d'un véhicule) : le bouton de
    // validation reste désactivé tant que le texte tapé ne correspond pas au mot attendu.
    function resetConfirmWord(scope) {
        scope.querySelectorAll('[data-confirm-word]').forEach(function (wrap) {
            var word = wrap.getAttribute('data-confirm-word');
            var input = wrap.querySelector('[data-confirm-input]');
            var submit = wrap.querySelector('[data-confirm-submit]');
            if (!word || !input || !submit) return;
            input.value = '';
            submit.disabled = true;
        });
    }

    document.querySelectorAll('[data-confirm-word]').forEach(function (wrap) {
        var word = wrap.getAttribute('data-confirm-word');
        var input = wrap.querySelector('[data-confirm-input]');
        var submit = wrap.querySelector('[data-confirm-submit]');
        if (!word || !input || !submit) return;
        input.addEventListener('input', function () {
            submit.disabled = input.value.trim().toLowerCase() !== word.toLowerCase();
        });
    });

    // Popovers d'édition (<dialog>) : ouverture, fermeture (bouton, clic sur le
    // fond, Échap déjà géré nativement par <dialog>).
    function openPopover(id) {
        var dialog = document.getElementById(id);
        if (!dialog || typeof dialog.showModal !== 'function') return false;
        resetConfirmWord(dialog);
        dialog.showModal();
        return true;
    }

    document.querySelectorAll('[data-open-popover]').forEach(function (opener) {
        opener.addEventListener('click', function () {
            openPopover(opener.getAttribute('data-open-popover'));
        });
    });

    // Popover « poids seul » (page Répartition des masses, voir views/pieces/_form.php, $lectureSeule) :
    // le lien « Modifier la pièce » du titre remplace les infos en texte par les champs modifiables.
    document.querySelectorAll('[data-piece-edition-toggle]').forEach(function (lien) {
        var dialog = lien.closest('dialog');
        if (!dialog) return;
        var titre = dialog.querySelector('[data-titre-complet]');
        var titreInitial = titre ? titre.textContent : '';

        function afficherEdition(edition) {
            dialog.querySelectorAll('[data-piece-lecture]').forEach(function (el) { el.hidden = edition; });
            dialog.querySelectorAll('[data-piece-edition]').forEach(function (el) { el.hidden = !edition; });
            if (titre) titre.textContent = edition ? titre.getAttribute('data-titre-complet') : titreInitial;
            lien.hidden = edition;
        }

        lien.addEventListener('click', function () { afficherEdition(true); });
        // Fermeture (Annuler, croix, Échap, clic sur le fond) : la prochaine ouverture repart en lecture.
        dialog.addEventListener('close', function () { afficherEdition(false); });
    });

    // Lien "Tâche" de la bannière d'alerte d'échéance (voir views/layout.php, affichée sur
    // n'importe quelle page) : ouvre directement le popover de la tâche visée une fois sur
    // /taches, via un fragment d'URL #tache-{id} (jamais envoyé au serveur, et ignoré par la
    // persistance des filtres ci-dessus qui ne regarde que location.search). Si la tâche n'est
    // pas rendue dans la vue/le filtre courant, ne fait simplement rien (pas d'erreur).
    (function () {
        var match = /^#tache-(\d+)$/.exec(location.hash);
        if (!match) return;
        if (openPopover('edit-task-' + match[1])) {
            history.replaceState(null, '', location.pathname + location.search);
        }
    })();

    // Même principe pour le lien « Voir la livraison » de Pièces & coûts (voir views/pieces/_row.php) :
    // le fragment #livraison-{id} ouvre le popover de cette livraison sur /livraisons (vue liste ou
    // statuts), sans rien faire si elle est masquée par un filtre mémorisé.
    (function () {
        var match = /^#livraison-(\d+)$/.exec(location.hash);
        if (!match) return;
        if (openPopover('edit-livraison-' + match[1])) {
            history.replaceState(null, '', location.pathname + location.search);
        }
    })();

    // Lien d'une pièce liée dans la popover d'une livraison : #piece-{id} ouvre le popover de la pièce sur /pieces.
    (function () {
        var match = /^#piece-(\d+)$/.exec(location.hash);
        if (!match) return;
        if (openPopover('edit-piece-' + match[1])) {
            history.replaceState(null, '', location.pathname + location.search);
        }
    })();

    document.querySelectorAll('dialog.popover').forEach(function (dialog) {
        dialog.querySelectorAll('[data-close-popover]').forEach(function (closer) {
            closer.addEventListener('click', function () { dialog.close(); });
        });
        // Clic sur le fond = fermeture, mais seulement si l'appui a aussi commencé sur le fond : sélectionner
        // du texte dans la fenêtre et relâcher la souris dehors ne doit pas la fermer.
        var appuiSurFond = false;
        dialog.addEventListener('mousedown', function (event) { appuiSurFond = event.target === dialog; });
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog && appuiSurFond) dialog.close();
            appuiSurFond = false;
        });
    });

    // Fenêtre d'une phase (#edit-phase-N) : changer le statut d'une de ses tâches liées recharge la page
    // (formulaire du <select>) — la fenêtre est alors rouverte au chargement, pour pouvoir enchaîner
    // les changements sans la rouvrir à chaque fois.
    document.addEventListener('change', function (event) {
        var select = event.target;
        if (!select.matches || !select.matches('select.badge-select')) return;
        var dialog = select.closest('dialog[id^="edit-phase-"]');
        if (dialog) {
            try { sessionStorage.setItem('phases:fenetre-ouverte', dialog.id); } catch (e) {}
        }
    }, true);
    (function () {
        var id = null;
        try { id = sessionStorage.getItem('phases:fenetre-ouverte'); sessionStorage.removeItem('phases:fenetre-ouverte'); } catch (e) {}
        var dialog = id ? document.getElementById(id) : null;
        if (dialog && typeof dialog.showModal === 'function') dialog.showModal();
    })();

    // Diagrammes de Gantt (Tâches et Phases, voir Charts::gantt()/ganttPhases()) : positionne le
    // défilement horizontal pour placer le repère "aujourd'hui" (.gantt-today) au premier quart
    // de la zone visible plutôt que de laisser la vue s'ouvrir sur le tout début de la frise (un
    // vrai centrage laissait trop peu de passé visible par rapport au futur, moins utile ici). Le
    // calcul ignore la largeur de la colonne libellé (.gantt-label-col, position:sticky) : elle
    // ne défile pas, donc elle n'entre ni dans la position du repère dans le contenu ni dans
    // celle visée dans la fenêtre — les deux s'annulent (voir le calcul ci-dessous). Ce calcul ne
    // s'exécute qu'au chargement de la page (visite normale) : un glissé dans le Gantt (plus bas)
    // ne recharge jamais la page, donc ne repasse jamais par ici.
    //
    // L'en-tête (mois + jours, .gantt-sticky-header) et le corps (.gantt-body) défilent chacun
    // dans leur propre .table-scroll — voir le commentaire sur .gantt-sticky-header dans
    // style.css pour pourquoi ils ne peuvent pas en partager un seul — d'où cette synchronisation
    // bidirectionnelle de leur scrollLeft, sans quoi faire défiler l'un désaligne ses dates de
    // celles de l'autre.
    document.querySelectorAll('.gantt-chart').forEach(function (chart) {
        var body = chart.querySelector('.gantt-body');
        var header = chart.querySelector('.gantt-sticky-header');
        if (!body) return;

        // Largeur visible du corps, pour le retour à la ligne des tâches sans date (.gantt-undated-list).
        function majLargeurVisible() { chart.style.setProperty('--gantt-visible', body.clientWidth + 'px'); }
        majLargeurVisible();
        if (window.ResizeObserver) new ResizeObserver(majLargeurVisible).observe(body);

        var today = chart.querySelector('.gantt-today');
        if (today) {
            var labelCol = chart.querySelector('.gantt-label-col');
            var labelWidth = labelCol ? labelCol.getBoundingClientRect().width : 0;
            // Téléphone (Phases) : le nom est au-dessus de la barre, donc rien ne masque le début de la frise.
            if (labelWidth >= body.clientWidth * 0.9) labelWidth = 0;
            var largeurVisible = body.clientWidth - labelWidth;
            body.scrollLeft = Math.max(0, today.offsetLeft - largeurVisible / 4);
        }

        if (header) {
            // Les événements scroll sont asynchrones : un drapeau remis à faux aussitôt ne reconnaît pas l'écho
            // du défilement qu'on vient de provoquer, et cet écho (position périmée) ramenait le corps en
            // arrière en plein défilement animé — "Aujourd'hui" et la navigation par mois n'aboutissaient pas.
            // On retient donc la position posée sur l'autre élément et on ignore l'événement qui la confirme.
            var posEnteteImposee = header.scrollLeft = body.scrollLeft;
            var posCorpsImposee = -1000;
            body.addEventListener('scroll', function () {
                if (Math.abs(body.scrollLeft - posCorpsImposee) < 1.5) return;
                posEnteteImposee = body.scrollLeft;
                header.scrollLeft = posEnteteImposee;
            });
            header.addEventListener('scroll', function () {
                if (Math.abs(header.scrollLeft - posEnteteImposee) < 1.5) return;
                posCorpsImposee = header.scrollLeft;
                body.scrollLeft = posCorpsImposee;
            });
        }
    });

    // Vues Gantt (Tâches et Phases, voir Charts::gantt()/ganttPhases()) : glisser une barre décale
    // sa période (date de début et de fin ensemble) ; tirer une de ses poignées de bord
    // (.gantt-bar-handle-start/-end) ne redimensionne qu'une extrémité. Persisté par un fetch en
    // arrière-plan vers l'endpoint JSON dédié de l'entité (task_gantt_dates()/phase_gantt_dates()
    // — distincts de task_update_dates()/phase_update_dates(), utilisées par les éditeurs de date
    // classiques, qui rechargent la page et affichent un toast : un glissé ne doit provoquer ni
    // l'un ni l'autre, la barre a déjà bougé à l'écran). Jamais de rechargement de page ici : ça
    // recentrerait le diagramme sur "aujourd'hui" et ferait perdre à l'utilisateur l'endroit de la
    // frise où il travaillait. Les attributs data-date-* sont mis à jour sur la barre après coup
    // pour que les glissés suivants recalculent leurs deltas depuis les nouvelles dates. Pointer
    // Events pour la même raison que la réorganisation par glisser-déposer plus bas : fonctionne
    // aussi bien à la souris qu'au tactile.
    function initGanttBarsDragResize(chart, dayWidth, csrfToken, opts) {
        function pad2(n) { return n < 10 ? '0' + n : '' + n; }
        function isoAddDays(iso, days) {
            var p = iso.split('-').map(Number);
            var d = new Date(p[0], p[1] - 1, p[2] + days);
            return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
        }
        function daysBetween(isoA, isoB) {
            var pa = isoA.split('-').map(Number);
            var pb = isoB.split('-').map(Number);
            var da = new Date(pa[0], pa[1] - 1, pa[2]);
            var db = new Date(pb[0], pb[1] - 1, pb[2]);
            return Math.round((db - da) / 86400000);
        }

        function persistDates(bar, dateDebut, dateFin, avantV, apresV) {
            var id = bar.getAttribute(opts.idAttr);
            var avantDebut = bar.getAttribute('data-date-debut');
            var avantFin = bar.getAttribute(opts.endAttr);
            var body = new URLSearchParams();
            body.set('_csrf', csrfToken);
            body.set('date_debut', dateDebut);
            body.set(opts.endField, dateFin);
            // Glissé vertical (Gantt des tâches) : phase et ligne choisies, voir initGanttVertical().
            if (apresV) {
                body.set('phase_id', apresV.phase);
                body.set('ligne', apresV.ligne === null ? '' : String(apresV.ligne));
            }
            fetch((window.APP_BASE || '') + opts.persistUrl(id), { method: 'POST', body: body })
                .catch(function () {});
            bar.setAttribute('data-date-debut', dateDebut);
            bar.setAttribute(opts.endAttr, dateFin);

            // La popover d'édition (rendue une fois au chargement, voir taches/_form.php et
            // phases/_form.php) garde sinon les dates d'avant le glissé tant que la page
            // n'est pas rechargée.
            var fieldIds = opts.popoverFieldIds(id);
            var startInput = document.getElementById(fieldIds.start);
            var endInput = document.getElementById(fieldIds.end);
            if (startInput) startInput.value = dateDebut;
            if (endInput) endInput.value = dateFin;
            var rangeWrapper = startInput && startInput.closest('[data-date-range]');
            if (rangeWrapper && rangeWrapper.refreshDateRangeDisplay) rangeWrapper.refreshDateRangeDisplay();
            if (opts.onPersist) opts.onPersist(bar, avantDebut, avantFin, dateDebut, dateFin, avantV || null, apresV || null);
        }

        function attachBar(bar) {
            function startDrag(startEvent, mode) {
                if (startEvent.button !== 0) return;
                startEvent.preventDefault();
                var startX = startEvent.clientX;
                var startY = startEvent.clientY;
                // Glisser vertical (Gantt des tâches seulement, déplacement entier de la barre).
                var vertical = mode === 'move' && opts.vertical ? opts.vertical : null;
                var verticalOrigine = vertical ? vertical.debut(bar) : null;
                // Bloc "soulevé" : un clone suit le curseur librement, tandis que la barre réelle reste en place dans
                // la frise comme prévisualisation (estompée, calée sur le jour et la ligne visés).
                var rectDepart = bar.getBoundingClientRect();
                var prise = { x: startX - rectDepart.left, y: startY - rectDepart.top };
                var flotteur = null;
                function soulever(event) {
                    if (mode !== 'move') return;
                    if (!flotteur) {
                        flotteur = bar.cloneNode(true);
                        ['data-task-id', 'data-phase-id', 'data-open-popover', 'data-tip-titre'].forEach(function (a) { flotteur.removeAttribute(a); });
                        flotteur.classList.add('gantt-bar-flotteur');
                        flotteur.style.width = rectDepart.width + 'px';
                        flotteur.style.height = rectDepart.height + 'px';
                        flotteur.style.minWidth = '0';
                        chart.appendChild(flotteur);
                        bar.classList.add('is-placeholder');
                    }
                    flotteur.style.left = (event.clientX - prise.x) + 'px';
                    flotteur.style.top = (event.clientY - prise.y) + 'px';
                }
                function reposer() {
                    if (flotteur) flotteur.remove();
                    flotteur = null;
                    bar.classList.remove('is-placeholder');
                }
                // Frise "zoom automatique" (Gantt des phases, positions en pourcentage) : largeur d'un
                // jour déduite de la largeur réelle de la frise, positions de départ lues en pixels ;
                // les barres du Gantt des tâches gardent une largeur de jour fixe, posée en pixels.
                var fluid = !!opts.totalDays;
                var timelineWidth = fluid ? bar.parentElement.clientWidth : 0;
                var dw = fluid ? timelineWidth / opts.totalDays : dayWidth;
                var origLeft = fluid ? bar.offsetLeft : parseFloat(bar.style.left);
                var origWidth = fluid ? bar.offsetWidth : parseFloat(bar.style.width);
                var dateDebut = bar.getAttribute('data-date-debut');
                var dateFin = bar.getAttribute(opts.endAttr);
                var span = daysBetween(dateDebut, dateFin);
                var dragged = false;
                var deltaDays = 0;
                var lastDelta = 0;

                function onMove(event) {
                    var deltaPx = event.clientX - startX;
                    if (Math.abs(deltaPx) > 3 || (vertical && Math.abs(event.clientY - startY) > 3)) dragged = true;
                    deltaDays = Math.round(deltaPx / dw);
                    // Ni le début ni la fin ne peuvent franchir l'autre : durée mini = 0 jour
                    // (tâche/phase sur une seule journée), jamais négative.
                    if (mode === 'resize-start') deltaDays = Math.min(deltaDays, span);
                    if (mode === 'resize-end') deltaDays = Math.max(deltaDays, -span);

                    if (mode === 'move') {
                        bar.style.left = (origLeft + deltaDays * dw) + 'px';
                    } else if (mode === 'resize-start') {
                        bar.style.left = (origLeft + deltaDays * dw) + 'px';
                        bar.style.width = (origWidth - deltaDays * dw) + 'px';
                    } else {
                        bar.style.width = (origWidth + deltaDays * dw) + 'px';
                    }
                    if (dragged) soulever(event);
                    if (vertical && dragged) vertical.survol(bar, event, verticalOrigine);
                    // Les barres se réorganisent en direct (Gantt des tâches : couloirs partagés).
                    if (opts.onChange && deltaDays !== lastDelta) {
                        lastDelta = deltaDays;
                        opts.onChange(bar);
                    }
                }

                // Repasse la barre en pourcentage après un glissé (frise fluide) : elle suit ainsi le
                // redimensionnement de la fenêtre au lieu de rester figée en pixels.
                function repasserEnPourcentage() {
                    if (!fluid || !timelineWidth) return;
                    bar.style.left = (bar.offsetLeft / timelineWidth * 100) + '%';
                    bar.style.width = 'calc(' + ((bar.offsetWidth + 2) / timelineWidth * 100) + '% - 2px)';
                }

                function onUp() {
                    document.removeEventListener('pointermove', onMove);
                    document.removeEventListener('pointerup', onUp);
                    reposer();
                    // Glissé négligeable (jitter) ou qui s'annule après arrondi/butée : rien à
                    // enregistrer, et surtout pas ouvrir la popover comme un simple clic le ferait.
                    if (!dragged) return;
                    document.addEventListener('click', function (event) {
                        event.stopPropagation();
                    }, { capture: true, once: true });
                    repasserEnPourcentage();
                    var avantV = null, apresV = null;
                    if (vertical) {
                        vertical.finaliser(bar, verticalOrigine);
                        var v = vertical.etat(bar);
                        if (v.groupe !== verticalOrigine.groupe || v.ligne !== verticalOrigine.ligne) {
                            avantV = verticalOrigine;
                            apresV = v;
                        }
                    }
                    if (deltaDays === 0 && !apresV) return;

                    var newDebut = dateDebut;
                    var newFin = dateFin;
                    if (mode === 'move') {
                        newDebut = isoAddDays(dateDebut, deltaDays);
                        newFin = isoAddDays(dateFin, deltaDays);
                    } else if (mode === 'resize-start') {
                        newDebut = isoAddDays(dateDebut, deltaDays);
                    } else {
                        newFin = isoAddDays(dateFin, deltaDays);
                    }
                    persistDates(bar, newDebut, newFin, avantV, apresV);
                }

                document.addEventListener('pointermove', onMove);
                document.addEventListener('pointerup', onUp, { once: true });
            }

            bar.addEventListener('pointerdown', function (event) { startDrag(event, 'move'); });
            var handleStart = bar.querySelector('.gantt-bar-handle-start');
            var handleEnd = bar.querySelector('.gantt-bar-handle-end');
            if (handleStart) {
                handleStart.addEventListener('pointerdown', function (event) {
                    event.stopPropagation();
                    startDrag(event, 'resize-start');
                });
            }
            if (handleEnd) {
                handleEnd.addEventListener('pointerdown', function (event) {
                    event.stopPropagation();
                    startDrag(event, 'resize-end');
                });
            }
        }

        chart.querySelectorAll(opts.barSelector).forEach(attachBar);
        // attach : branche glisser/redimensionner sur une barre créée après coup (tâche sans date
        // déposée sur la frise, voir initGanttUndatedDrag()) ; persist : enregistre ses dates.
        return { attach: attachBar, persist: persistDates };
    }

    // Vrai pendant un glissé vertical d'une barre (voir initGanttVertical()).
    var ganttEnGlisse = false;

    // Lignes d'un groupe du Gantt des tâches (data-groupe = nom de la phase, ou "Sans phase").
    function ganttRows(chart, groupe, selector) {
        return Array.prototype.filter.call(chart.querySelectorAll(selector), function (r) {
            return r.getAttribute('data-groupe') === groupe;
        });
    }

    // Phases repliables du Gantt des tâches (Charts::gantt()) : la flèche de la gélule masque les lignes de la
    // phase (.is-masquee), seule sa ligne reste, gélule collée au bord gauche visible (voir style.css). Les phases
    // passées et soldées sont repliées d'office (data-replie, posé par le serveur) ; le choix de l'utilisateur,
    // phase par phase, est mémorisé dans le navigateur et l'emporte sur ce défaut.
    var GANTT_REPLIS_CLE = 'gantt-phases-repliees';
    function ganttReplisMemorises() {
        try {
            var m = JSON.parse(localStorage.getItem(GANTT_REPLIS_CLE));
            return m && typeof m === 'object' ? m : {};
        } catch (e) { return {}; }
    }
    function ganttMemoriserReplis(groupes, replie) {
        var m = ganttReplisMemorises();
        groupes.forEach(function (g) { m[g] = replie; });
        try { localStorage.setItem(GANTT_REPLIS_CLE, JSON.stringify(m)); } catch (e) {}
    }
    function ganttDefinirReplie(chart, groupe, replie) {
        ganttRows(chart, groupe, '.gantt-row[data-groupe]').forEach(function (r) {
            if (!r.classList.contains('gantt-phase-row')) { r.classList.toggle('is-masquee', replie); return; }
            r.classList.toggle('is-replie', replie);
            var b = r.querySelector('.gantt-phase-toggle');
            if (!b) return;
            var libelle = b.getAttribute(replie ? 'data-label-deplier' : 'data-label-replier') || '';
            b.setAttribute('aria-expanded', replie ? 'false' : 'true');
            b.setAttribute('aria-label', libelle);
            b.setAttribute('title', libelle);
        });
    }
    // État d'un groupe (ou de tous) : choix mémorisé, sinon défaut du serveur.
    function ganttReappliquerReplis(chart, groupe) {
        var m = ganttReplisMemorises();
        chart.querySelectorAll('.gantt-phase-row[data-groupe]').forEach(function (r) {
            var g = r.getAttribute('data-groupe');
            if (groupe !== undefined && g !== groupe) return;
            ganttDefinirReplie(chart, g, Object.prototype.hasOwnProperty.call(m, g) ? !!m[g] : r.getAttribute('data-replie') === '1');
        });
    }
    // Bouton « Masquer / Afficher les phases terminées » : classe .masque-terminees sur la frise, qui masque toutes
    // les lignes marquées data-terminee (voir style.css) ; choix mémorisé dans le navigateur.
    var GANTT_TERMINEES_CLE = 'gantt-masque-terminees';
    function initGanttTerminees(chart) {
        var btn = document.querySelector('[data-gantt-terminees]');
        if (!btn) return;
        function appliquer(masque) {
            chart.classList.toggle('masque-terminees', masque);
            btn.setAttribute('aria-pressed', masque ? 'true' : 'false');
            if (masque) btn.setAttribute('data-masque', ''); else btn.removeAttribute('data-masque');
            var texte = btn.querySelector('[data-gantt-terminees-texte]');
            var libelle = btn.getAttribute(masque ? 'data-label-afficher' : 'data-label-masquer') || '';
            if (texte) texte.textContent = libelle;
            btn.setAttribute('title', libelle);
        }
        var memorise = false;
        try { memorise = localStorage.getItem(GANTT_TERMINEES_CLE) === '1'; } catch (e) {}
        appliquer(memorise);
        btn.addEventListener('click', function () {
            var masque = !chart.classList.contains('masque-terminees');
            appliquer(masque);
            try { localStorage.setItem(GANTT_TERMINEES_CLE, masque ? '1' : '0'); } catch (e) {}
        });
    }

    function initGanttReplis(chart) {
        ganttReappliquerReplis(chart);
        chart.addEventListener('click', function (e) {
            var b = e.target.closest('.gantt-phase-toggle');
            var row = b && b.closest('.gantt-phase-row[data-groupe]');
            if (!row) return;
            var groupe = row.getAttribute('data-groupe');
            var replie = !row.classList.contains('is-replie');
            ganttDefinirReplie(chart, groupe, replie);
            ganttMemoriserReplis([groupe], replie);
        });
    }


    // Ligne de tâche vide pour un groupe qui n'en a pas (phase dont toutes les tâches sont sans date) :
    // clonée depuis sa ligne de phase (fond de frise, position d'ajout), placée juste dessous.
    function ganttCreerLigne(chart, groupe) {
        var phaseRow = ganttRows(chart, groupe, '.gantt-phase-row[data-groupe]')[0];
        if (!phaseRow) return null;
        var row = phaseRow.cloneNode(true);
        row.className = 'gantt-row gantt-task-row' + (phaseRow.classList.contains('is-replie') ? ' is-masquee' : '');
        var tl = row.querySelector('.gantt-timeline');
        tl.classList.add('gantt-timeline-addable');
        tl.querySelectorAll('.gantt-bar, .gantt-phase-pill').forEach(function (n) { n.remove(); });
        if (groupe === 'Sans phase' && chart.hasAttribute('data-pack-libelle')) row.setAttribute('data-pack-libelle', '1');
        phaseRow.after(row);
        return row;
    }

    // Gantt des tâches (Charts::gantt()) : les tâches d'un groupe se partagent des couloirs (lignes) —
    // même règle que côté serveur, appliquée ici sur les positions en pixels après un glissé ou un
    // redimensionnement. Une tâche à ligne choisie à la main (attribut data-ligne, colonne tasks.ligne)
    // va dans cette ligne même si elle en recouvre une autre ; les autres prennent la première ligne
    // sans conflit ; les lignes restées vides disparaissent. Les lignes (.gantt-task-row[data-groupe])
    // sont créées ou retirées selon le besoin, et la barre récapitulative de la phase suit l'étendue
    // de ses tâches.
    function repackGanttGroupe(chart, bar) {
        var row = bar.closest('.gantt-task-row[data-groupe]');
        if (row) repackGanttGroupeNomme(chart, row.getAttribute('data-groupe'));
    }

    // Animation FLIP : les barres (tâches, gélules de phase, cartes sans date) qui changent de ligne glissent
    // jusqu'à leur nouvelle place au lieu d'y sauter — on mesure leur position, on exécute le changement, puis
    // chaque barre déplacée verticalement part de son ancienne position pour revenir à zéro.
    function ganttAnimer(chart, changement) {
        var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var barres = reduit || !Element.prototype.animate ? [] : Array.prototype.slice.call(chart.querySelectorAll('.gantt-bar:not(.gantt-bar-flotteur)'));
        var avant = barres.map(function (b) { return b.getBoundingClientRect().top; });
        changement();
        barres.forEach(function (b, i) {
            var dy = avant[i] - b.getBoundingClientRect().top;
            if (Math.abs(dy) < 1) return;
            b.animate(
                [{ transform: 'translateY(' + dy + 'px)' }, { transform: 'translateY(0)' }],
                { duration: 220, easing: 'cubic-bezier(.2, .8, .2, 1)' }
            );
        });
    }

    // Gélule compacte d'une phase sans tâche datée (.gantt-phase-pill) -> barre récapitulative
    // (.gantt-bar-phase), avec la même structure que celle rendue par Charts::gantt().
    function ganttGeluleEnBarre(phaseRow) {
        var pill = phaseRow.querySelector('.gantt-phase-pill');
        if (!pill) return null;
        var barre = document.createElement('div');
        barre.className = 'gantt-bar gantt-bar-phase gantt-bar-readonly';
        barre.setAttribute('style', pill.getAttribute('style') || '');
        var contenu = document.createElement('span');
        contenu.className = 'gantt-bar-content';
        var titre = pill.querySelector('.gantt-phase-title');
        var compte = pill.querySelector('.gantt-phase-count');
        var fleche = pill.querySelector('.gantt-phase-toggle');
        if (fleche) contenu.appendChild(fleche.cloneNode(true));
        if (titre) contenu.appendChild(titre.cloneNode(true));
        var pct = document.createElement('span');
        pct.className = 'chip chip-progress';
        pct.appendChild(document.createElement('span'));
        contenu.appendChild(pct);
        if (compte) contenu.appendChild(compte.cloneNode(true));
        barre.appendChild(contenu);
        pill.replaceWith(barre);
        return barre;
    }

    function repackGanttGroupeNomme(chart, groupe) {
        ganttAnimer(chart, function () { repackGanttGroupeSec(chart, groupe); });
    }

    function repackGanttGroupeSec(chart, groupe) {
        var rows = ganttRows(chart, groupe, '.gantt-task-row[data-groupe]');
        if (!rows.length) return;
        var bars = [];
        rows.forEach(function (r) {
            r.querySelectorAll('.gantt-bar[data-task-id]').forEach(function (b) { bars.push(b); });
        });
        // Groupe "Sans phase" (data-pack-libelle, voir Charts::gantt()) : chaque barre réserve aussi la
        // place de son intitulé (data-largeur-libelle) + 4 px, pour que les titres restent lisibles.
        var packLibelle = !!rows[0].getAttribute('data-pack-libelle');
        var ecart = packLibelle ? 4 : 0;
        function pos(b) {
            var w = parseFloat(b.style.width);
            // Barre élargie visuellement à la largeur de son intitulé (min-width) : elle la réserve dans son couloir.
            return { l: parseFloat(b.style.left), w: w, reserve: packLibelle ? Math.max(w, parseFloat(b.getAttribute('data-largeur-libelle')) || 0) : w };
        }
        function parPosition(a, b) {
            var pa = pos(a), pb = pos(b);
            return (pa.l - pb.l) || (pa.w - pb.w);
        }
        var manuelles = bars.filter(function (b) { return b.hasAttribute('data-ligne'); });
        var autres = bars.filter(function (b) { return !b.hasAttribute('data-ligne'); }).sort(parPosition);
        var intervalles = [];
        var lanes = [];
        var minL = Infinity, maxR = -Infinity;
        function placer(b, i) {
            var p = pos(b);
            minL = Math.min(minL, p.l);
            maxR = Math.max(maxR, p.l + p.w);
            (lanes[i] = lanes[i] || []).push(b);
            (intervalles[i] = intervalles[i] || []).push([p.l, p.l + p.reserve]);
        }
        manuelles.forEach(function (b) { placer(b, parseInt(b.getAttribute('data-ligne'), 10) || 0); });
        autres.forEach(function (b) {
            var p = pos(b);
            var i = 0;
            while ((intervalles[i] || []).some(function (iv) { return p.l <= iv[1] + ecart && p.l + p.reserve + ecart >= iv[0]; })) i++;
            placer(b, i);
        });
        // Lignes restées vides entre deux autres : supprimées (filter ignore les trous).
        var couloirs = lanes.filter(function (l) { return l && l.length; });

        // Largeur visuelle des barres : au moins celle de l'intitulé dans "Sans phase" (voir Charts::gantt()),
        // sans minimum ailleurs (une tâche qui rejoint ou quitte ce groupe change de régime).
        bars.forEach(function (b) {
            var libelle = packLibelle ? (parseFloat(b.getAttribute('data-largeur-libelle')) || 0) : 0;
            b.style.minWidth = libelle ? libelle + 'px' : '';
            b.classList.toggle('is-elargie', !!libelle && parseFloat(b.style.width) < libelle);
        });

        // Une ligne modèle (sans barres) pour les couloirs à créer.
        var modele = rows[0].cloneNode(true);
        modele.querySelectorAll('.gantt-bar').forEach(function (b) { b.remove(); });
        while (rows.length < couloirs.length) {
            var neuve = modele.cloneNode(true);
            rows[rows.length - 1].after(neuve);
            rows.push(neuve);
        }
        couloirs.forEach(function (barres, i) {
            var timeline = rows[i].querySelector('.gantt-timeline');
            barres.forEach(function (b) {
                if (b.parentElement !== timeline) timeline.appendChild(b);
            });
        });
        // Lignes devenues vides (après le déplacement des barres) : retirées, sauf pendant un glissé — la frise ne
        // doit pas se réorganiser sous le curseur ; elles disparaissent au relâchement (voir finaliser()).
        while (!ganttEnGlisse && rows.length > couloirs.length) {
            rows.pop().remove();
        }

        // Ligne de phase : nombre de tâches, et barre récapitulative (étendue des tâches datées).
        var phaseRow = ganttRows(chart, groupe, '.gantt-phase-row[data-groupe]')[0];
        var undatedRow = ganttRows(chart, groupe, '.gantt-undated-row[data-groupe]')[0];
        var phaseBar = phaseRow && phaseRow.querySelector('.gantt-bar-phase');
        // Phase qui n'avait encore aucune tâche datée (simple gélule) : sa première tâche datée la
        // transforme en barre récapitulative, comme le ferait le serveur au rechargement.
        if (phaseRow && !phaseBar && bars.length) phaseBar = ganttGeluleEnBarre(phaseRow);
        var compte = phaseRow && phaseRow.querySelector('.gantt-phase-count');
        if (compte) {
            var n = bars.length + (undatedRow ? undatedRow.querySelectorAll('.gantt-bar-undated').length : 0);
            compte.textContent = _n('%d tâche', '%d tâches', n);
        }
        if (phaseBar && bars.length) {
            phaseBar.style.left = minL + 'px';
            phaseBar.style.width = (maxR - minL) + 'px';
            // Avancement moyen des tâches datées (même calcul que le serveur : terminée = 100 %).
            var somme = 0;
            bars.forEach(function (b) {
                somme += b.classList.contains('is-done') ? 100 : (parseInt(b.getAttribute('data-tip-pct'), 10) || 0);
            });
            var moyenne = Math.round(somme / bars.length);
            var pctEl = phaseBar.querySelector('.chip-progress');
            if (pctEl) {
                pctEl.style.setProperty('--p', moyenne + '%');
                var pctTexte = pctEl.querySelector('span');
                if (pctTexte) pctTexte.textContent = __('%d %%', moyenne);
            }
            // Les tâches sans date restent calées sur la limite gauche de la phase.
            var undatedList = undatedRow && undatedRow.querySelector('.gantt-undated-list.is-anchored');
            if (undatedList) undatedList.style.left = minL + 'px';
        }
    }

    // Glisser vertical d'une barre du Gantt des tâches : en la faisant passer sur une autre ligne, la tâche
    // y est rangée à la main (ligne choisie, mémorisée dans tasks.ligne) ; sur une ligne d'une autre phase
    // — ou sur sa ligne de phase —, elle est rattachée à cette phase (ou à "Sans phase"). Branché sur
    // initGanttBarsDragResize() via opts.vertical ; le serveur reçoit phase_id et ligne avec les dates
    // (task_gantt_dates()).
    function initGanttVertical(chart, csrfToken) {
        var touches = {};
        var candidate = null;
        var dernierChangement = 0;

        function lignes(groupe) { return ganttRows(chart, groupe, '.gantt-task-row[data-groupe]'); }

        function etat(bar) {
            var row = bar.closest('.gantt-task-row[data-groupe]');
            var tl = row && row.querySelector('.gantt-timeline');
            var phase = tl ? tl.getAttribute('data-add-phase') : '';
            return {
                groupe: row ? row.getAttribute('data-groupe') : '',
                phase: phase && phase !== '0' ? phase : '',
                ligne: bar.hasAttribute('data-ligne') ? parseInt(bar.getAttribute('data-ligne'), 10) : null,
            };
        }

        function debut(bar) {
            touches = {};
            candidate = null;
            dernierChangement = 0;
            var e = etat(bar);
            e.index = lignes(e.groupe).indexOf(bar.closest('.gantt-task-row[data-groupe]'));
            touches[e.groupe] = true;
            return e;
        }

        function survol(bar, event, origine) {
            ganttEnGlisse = true;
            // Le clone soulevé et la prévisualisation ont pointer-events:none : elementFromPoint voit la frise dessous.
            var el = document.elementFromPoint(event.clientX, event.clientY);
            var cible = el && el.closest('.gantt-task-row[data-groupe], .gantt-phase-row[data-groupe]');
            if (!cible || !chart.contains(cible)) return;
            if (cible.classList.contains('is-replie')) return;
            var groupe = cible.getAttribute('data-groupe');
            var row = cible;
            if (cible.classList.contains('gantt-phase-row')) {
                row = lignes(groupe)[0] || ganttCreerLigne(chart, groupe);
                if (!row) return;
            }
            var actuelle = bar.closest('.gantt-task-row[data-groupe]');
            if (row === actuelle) { candidate = null; return; }
            // Anti-clignotement : la ligne visée doit l'être sur deux mouvements consécutifs, et pas juste après un
            // changement (la mise en page bouge alors sous le curseur).
            if (Date.now() - dernierChangement < 140) return;
            if (candidate !== row) { candidate = row; return; }
            candidate = null;
            dernierChangement = Date.now();
            var ancien = actuelle.getAttribute('data-groupe');
            var index = lignes(groupe).indexOf(row);
            row.querySelector('.gantt-timeline').appendChild(bar);
            // De retour sur sa ligne d'origine : rangement automatique comme avant.
            if (origine && groupe === origine.groupe && index === origine.index && origine.ligne === null) bar.removeAttribute('data-ligne');
            else bar.setAttribute('data-ligne', String(index));
            touches[groupe] = true;
            if (ancien !== groupe) repackGanttGroupeNomme(chart, ancien);
            repackGanttGroupeNomme(chart, groupe);
        }

        function persisterLigne(b) {
            var body = new URLSearchParams();
            body.set('_csrf', csrfToken);
            body.set('date_debut', b.getAttribute('data-date-debut') || '');
            body.set('echeance', b.getAttribute('data-echeance') || '');
            body.set('ligne', b.getAttribute('data-ligne') || '');
            fetch((window.APP_BASE || '') + '/taches/' + b.getAttribute('data-task-id') + '/gantt-dates', { method: 'POST', body: body }).catch(function () {});
        }

        // Fin du glissé : lignes vides refermées, numéros de ligne remis en phase avec les lignes réelles
        // (les autres tâches rangées à la main dont le numéro change sont enregistrées au passage), phase
        // affichée mise à jour (fiche au survol, formulaire d'édition).
        function finaliser(bar, origine) {
            ganttEnGlisse = false;
            Object.keys(touches).forEach(function (g) { repackGanttGroupeNomme(chart, g); });
            var e = etat(bar);
            [e.groupe, origine && origine.groupe].forEach(function (g) {
                if (!g) return;
                lignes(g).forEach(function (row, i) {
                    row.querySelectorAll('.gantt-bar[data-ligne]').forEach(function (b) {
                        if (parseInt(b.getAttribute('data-ligne'), 10) !== i) {
                            b.setAttribute('data-ligne', String(i));
                            if (b !== bar) persisterLigne(b);
                        }
                    });
                });
            });
            if (origine && e.groupe !== origine.groupe) {
                bar.setAttribute('data-tip-phase', e.groupe === 'Sans phase' ? '' : e.groupe);
                var select = document.getElementById('phase_id-task-' + bar.getAttribute('data-task-id'));
                if (select) select.value = e.phase;
            }
            touches = {};
        }

        return { etat: etat, debut: debut, survol: survol, finaliser: finaliser };
    }

    document.querySelectorAll('.gantt-chart[data-day-width]').forEach(function (chart) {
        var dayWidth = parseInt(chart.getAttribute('data-day-width'), 10);
        if (!dayWidth) return;
        var ganttCsrfMeta = document.querySelector('meta[name="csrf-token"]');
        var ganttCsrfToken = ganttCsrfMeta ? ganttCsrfMeta.getAttribute('content') : '';

        var ganttHistorique = null;
        var ganttApi = initGanttBarsDragResize(chart, dayWidth, ganttCsrfToken, {
            vertical: initGanttVertical(chart, ganttCsrfToken),
            onPersist: function (bar, avantD, avantF, apresD, apresF, avantV, apresV) {
                if (ganttHistorique) ganttHistorique.enregistrer(bar, avantD, avantF, apresD, apresF, avantV, apresV);
            },
            barSelector: '.gantt-bar[data-task-id]',
            idAttr: 'data-task-id',
            endAttr: 'data-echeance',
            endField: 'echeance',
            persistUrl: function (id) { return '/taches/' + id + '/gantt-dates'; },
            popoverFieldIds: function (id) { return { start: 'date_debut-task-' + id, end: 'echeance-task-' + id }; },
            onChange: function (bar) { repackGanttGroupe(chart, bar); },
        });

        initGanttTooltip(chart);
        initGanttAddOnClick(chart, dayWidth);
        initGanttUndatedDrag(chart, dayWidth, ganttApi, ganttCsrfToken);
        ganttHistorique = initGanttHistorique(chart, dayWidth, ganttApi, ganttCsrfToken);
        initGanttNavigation(chart, dayWidth);
        initGanttMenuContextuel(chart, ganttHistorique, ganttCsrfToken);
        initGanttReplis(chart);
        initGanttTerminees(chart);
    });

    // Listes déroulantes des badges éditables (statuts, priorités — voir badge_select() dans helpers.php) :
    // le menu natif du navigateur est remplacé par le même menu que le clic droit du Gantt (pastille de
    // couleur, coche sur la valeur actuelle, flèches du clavier). Le <select> reste le vrai contrôle : on y
    // pose la valeur choisie et on déclenche son événement change, qui envoie le formulaire comme avant.
    (function () {
        var menu = null;
        var origine = null;

        function fermer(rendreFocus) {
            if (menu) menu.remove();
            menu = null;
            document.removeEventListener('pointerdown', clicExterieur, true);
            window.removeEventListener('resize', fermer);
            window.removeEventListener('scroll', fermer, true);
            if (rendreFocus && origine) origine.focus();
            origine = null;
        }
        function clicExterieur(event) { if (menu && !menu.contains(event.target) && event.target !== origine) fermer(); }

        function ouvrir(select) {
            fermer();
            origine = select;
            menu = document.createElement('div');
            menu.className = 'gantt-ctx';
            menu.setAttribute('role', 'menu');
            var titre = document.createElement('div');
            titre.className = 'gantt-ctx-groupe';
            titre.textContent = select.getAttribute('data-titre') || __('Valeur');
            menu.appendChild(titre);
            Array.prototype.forEach.call(select.options, function (opt) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'gantt-ctx-item';
                b.setAttribute('role', 'menuitemradio');
                b.setAttribute('aria-checked', opt.selected ? 'true' : 'false');
                b.tabIndex = -1;
                var couleur = opt.getAttribute('data-couleur');
                if (couleur) {
                    var pastille = document.createElement('span');
                    pastille.className = 'gantt-ctx-pastille';
                    pastille.style.background = couleur;
                    b.appendChild(pastille);
                }
                var libelle = document.createElement('span');
                libelle.className = 'gantt-ctx-libelle';
                libelle.textContent = opt.textContent;
                b.appendChild(libelle);
                b.addEventListener('click', function () {
                    var change = select.value !== opt.value;
                    var cible = select;
                    fermer(true);
                    if (change) {
                        cible.value = opt.value;
                        cible.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
                menu.appendChild(b);
            });
            document.body.appendChild(menu);
            var r = select.getBoundingClientRect();
            var w = Math.max(menu.offsetWidth, r.width), h = menu.offsetHeight;
            menu.style.minWidth = Math.max(r.width, 200) + 'px';
            menu.style.left = Math.max(8, Math.min(r.left, document.documentElement.clientWidth - menu.offsetWidth - 8)) + 'px';
            var dessous = r.bottom + 4;
            menu.style.top = (dessous + h > window.innerHeight - 8 ? Math.max(8, r.top - h - 4) : dessous) + 'px';
            var premier = menu.querySelector('[aria-checked="true"]') || menu.querySelector('button');
            if (premier) premier.focus();
            menu.addEventListener('keydown', function (event) {
                var items = Array.prototype.slice.call(menu.querySelectorAll('button'));
                var i = items.indexOf(document.activeElement);
                if (event.key === 'Escape' || event.key === 'Tab') { event.preventDefault(); fermer(true); }
                else if (event.key === 'ArrowDown') { event.preventDefault(); items[(i + 1) % items.length].focus(); }
                else if (event.key === 'ArrowUp') { event.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
                else if (event.key === 'Home') { event.preventDefault(); items[0].focus(); }
                else if (event.key === 'End') { event.preventDefault(); items[items.length - 1].focus(); }
            });
            document.addEventListener('pointerdown', clicExterieur, true);
            window.addEventListener('resize', fermer);
            window.addEventListener('scroll', fermer, true);
        }

        document.querySelectorAll('select.badge-select').forEach(function (select) {
            // mousedown : empêche l'ouverture du menu natif ; clavier : Entrée, Espace et flèches ouvrent le nôtre.
            select.addEventListener('mousedown', function (event) {
                if (event.button !== 0) return;
                event.preventDefault();
                select.focus();
                if (menu && origine === select) fermer(); else ouvrir(select);
            });
            select.addEventListener('keydown', function (event) {
                if (['Enter', ' ', 'ArrowDown', 'ArrowUp'].indexOf(event.key) === -1) return;
                event.preventDefault();
                ouvrir(select);
            });
        });
    })();

    // Clic droit sur une tâche du Gantt (barre ou carte sans date) : menu contextuel pour changer son statut
    // ou sa priorité, ou la supprimer — sans recharger la page : le changement est enregistré (JSON) puis les
    // lignes de son groupe sont remplacées par celles du serveur (voir rafraichirGroupe() de l'historique).
    // Les listes de statuts et de priorités (avec leurs couleurs) viennent de data-statuts / data-priorites.
    function initGanttMenuContextuel(chart, historique, csrfToken) {
        var statuts = [], priorites = [];
        try {
            statuts = JSON.parse(chart.getAttribute('data-statuts') || '[]');
            priorites = JSON.parse(chart.getAttribute('data-priorites') || '[]');
        } catch (e) {}
        var menu = null;

        function fermer() {
            if (menu) menu.remove();
            menu = null;
            document.removeEventListener('pointerdown', surClicExterieur, true);
            window.removeEventListener('resize', fermer);
            window.removeEventListener('scroll', fermer, true);
        }
        function surClicExterieur(event) { if (menu && !menu.contains(event.target)) fermer(); }

        function el(tag, cls, texte) {
            var n = document.createElement(tag);
            if (cls) n.className = cls;
            if (texte != null) n.textContent = texte;
            return n;
        }
        function post(id, route, champs) {
            var body = new URLSearchParams();
            body.set('_csrf', csrfToken);
            Object.keys(champs || {}).forEach(function (k) { body.set(k, champs[k]); });
            return fetch((window.APP_BASE || '') + '/taches/' + id + '/' + route, { method: 'POST', body: body })
                .then(function (r) { if (!r.ok) throw new Error('http ' + r.status); return r.json(); });
        }
        function toast(type, message) { if (window.showToast) window.showToast(type, message); }
        function titreDe(bar) { return bar.getAttribute('data-tip-titre') || ''; }

        function option(texte, couleur, coche, onClick) {
            var b = el('button', 'gantt-ctx-item');
            b.type = 'button';
            b.setAttribute('role', 'menuitemradio');
            b.setAttribute('aria-checked', coche ? 'true' : 'false');
            b.tabIndex = -1;
            if (couleur) {
                var pastille = el('span', 'gantt-ctx-pastille');
                pastille.style.background = couleur;
                b.appendChild(pastille);
            }
            b.appendChild(el('span', 'gantt-ctx-libelle', texte));
            b.addEventListener('click', onClick);
            return b;
        }

        function appliquer(bar, champs, message) {
            var id = bar.getAttribute('data-task-id') || (bar.getAttribute('data-open-popover') || '').replace('edit-task-', '');
            var ligne = bar.closest('[data-groupe]');
            var groupe = ligne ? ligne.getAttribute('data-groupe') : '';
            fermer();
            post(id, 'gantt-attributs', champs).then(function (r) {
                // Formulaire d'édition (rendu une fois au chargement) : valeurs remises à jour.
                var s = document.getElementById('statut-task-' + id);
                var p = document.getElementById('priorite-task-' + id);
                var pct = document.getElementById('pct_termine-task-' + id);
                if (s && r.statut) s.value = r.statut;
                if (p && r.priorite) p.value = r.priorite;
                if (pct && r.pct != null) {
                    pct.value = r.pct;
                    var sortie = document.getElementById('pct_output-task-' + id);
                    if (sortie) sortie.textContent = __('%d %%', r.pct);
                }
                return historique && groupe ? historique.rafraichirGroupe(groupe) : window.location.reload();
            }).then(function () { toast('success', message); })
              .catch(function () { toast('error', __('Modification impossible.')); });
        }

        function supprimer(bar) {
            var id = bar.getAttribute('data-task-id') || (bar.getAttribute('data-open-popover') || '').replace('edit-task-', '');
            var ligne = bar.closest('[data-groupe]');
            var groupe = ligne ? ligne.getAttribute('data-groupe') : '';
            fermer();
            if (!window.confirm(__('Supprimer la tâche « %s » ?', titreDe(bar)))) return;
            post(id, 'gantt-supprimer').then(function () {
                var dialogue = document.getElementById('edit-task-' + id);
                if (dialogue) dialogue.remove();
                return historique && groupe ? historique.rafraichirGroupe(groupe) : window.location.reload();
            }).then(function () { toast('success', __('Tâche supprimée.')); })
              .catch(function () { toast('error', __('Suppression impossible.')); });
        }

        function ouvrir(bar, x, y) {
            fermer();
            var statutActuel = bar.getAttribute('data-tip-statut');
            var prioriteActuelle = bar.getAttribute('data-tip-priorite');
            menu = el('div', 'gantt-ctx');
            menu.setAttribute('role', 'menu');
            menu.setAttribute('aria-label', __('Actions sur la tâche %s', titreDe(bar)));
            menu.appendChild(el('div', 'gantt-ctx-titre', titreDe(bar)));

            menu.appendChild(el('div', 'gantt-ctx-groupe', __('Statut')));
            statuts.forEach(function (s) {
                menu.appendChild(option(__(s[0]), s[1], s[0] === statutActuel, function () {
                    if (s[0] !== statutActuel) appliquer(bar, { statut: s[0] }, __('Statut : %s', __(s[0])));
                    else fermer();
                }));
            });
            menu.appendChild(el('div', 'gantt-ctx-groupe', __('Priorité')));
            priorites.forEach(function (p) {
                menu.appendChild(option(__(p[0]), p[1], p[0] === prioriteActuelle, function () {
                    if (p[0] !== prioriteActuelle) appliquer(bar, { priorite: p[0] }, __('Priorité : %s', __(p[0])));
                    else fermer();
                }));
            });
            menu.appendChild(el('div', 'gantt-ctx-sep'));
            var sup = el('button', 'gantt-ctx-item is-danger', __('Supprimer la tâche'));
            sup.type = 'button';
            sup.setAttribute('role', 'menuitem');
            sup.tabIndex = -1;
            sup.addEventListener('click', function () { supprimer(bar); });
            menu.appendChild(sup);

            document.body.appendChild(menu);
            // Position : au curseur, ramenée dans la fenêtre.
            var w = menu.offsetWidth, h = menu.offsetHeight;
            menu.style.left = Math.max(8, Math.min(x, document.documentElement.clientWidth - w - 8)) + 'px';
            menu.style.top = Math.max(8, Math.min(y, window.innerHeight - h - 8)) + 'px';
            var premier = menu.querySelector('[aria-checked="true"]') || menu.querySelector('button');
            if (premier) premier.focus();

            menu.addEventListener('keydown', function (event) {
                var items = Array.prototype.slice.call(menu.querySelectorAll('button'));
                var i = items.indexOf(document.activeElement);
                if (event.key === 'Escape') { event.preventDefault(); fermer(); }
                else if (event.key === 'ArrowDown') { event.preventDefault(); items[(i + 1) % items.length].focus(); }
                else if (event.key === 'ArrowUp') { event.preventDefault(); items[(i - 1 + items.length) % items.length].focus(); }
                else if (event.key === 'Home') { event.preventDefault(); items[0].focus(); }
                else if (event.key === 'End') { event.preventDefault(); items[items.length - 1].focus(); }
                else if (event.key === 'Tab') { event.preventDefault(); fermer(); }
            });
            document.addEventListener('pointerdown', surClicExterieur, true);
            window.addEventListener('resize', fermer);
            window.addEventListener('scroll', fermer, true);
        }

        chart.addEventListener('contextmenu', function (event) {
            var bar = event.target.closest && event.target.closest('.gantt-bar[data-tip-titre]');
            if (!bar) return;
            event.preventDefault();
            ouvrir(bar, event.clientX, event.clientY);
        });
    }

    // Barre flottante du Gantt des tâches (taches/index.php) : niveaux de zoom, sélecteur de mois, retour à
    // aujourd'hui. Le zoom recharge la page avec ?zoom=… (les positions sont calculées côté serveur, voir
    // Charts::gantt()) en mémorisant la date au centre de l'écran, qu'on retrouve ensuite au centre.
    // Raccourcis : W semaine, M mois, Q 3 mois, A année, T aujourd'hui.
    function initGanttNavigation(chart, dayWidth) {
        var nav = document.querySelector('[data-gantt-nav]');
        var body = chart.querySelector('.gantt-body');
        var domainStart = chart.getAttribute('data-domain-start');
        var domainEnd = chart.getAttribute('data-domain-end');
        if (!nav || !body || !domainStart || !domainEnd) return;

        // Sur téléphone la barre s'efface dès qu'on fait défiler la page et revient en haut de l'écran (jamais pendant qu'un menu est ouvert).
        var mobileNav = window.matchMedia('(max-width: 899px)');
        function majMasqueNav() {
            var masque = mobileNav.matches && (window.scrollY || document.documentElement.scrollTop) > 24;
            nav.classList.toggle('is-masque', masque && !nav.querySelector('[aria-expanded="true"]'));
        }
        window.addEventListener('scroll', majMasqueNav, { passive: true });
        window.addEventListener('resize', majMasqueNav);
        majMasqueNav();

        var MOIS = [], MOIS_LONGS = [];
        for (var mi = 1; mi <= 12; mi++) {
            MOIS.push(ucfirst(I18N.monthName(mi, true)));
            MOIS_LONGS.push(I18N.monthName(mi, false));
        }
        function pad2(n) { return n < 10 ? '0' + n : '' + n; }
        function parse(iso) { var p = iso.split('-').map(Number); return new Date(p[0], p[1] - 1, p[2]); }
        function toIso(d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); }
        function daysBetween(a, b) { return Math.round((parse(b) - parse(a)) / 86400000); }
        function dateAt(px) {
            var d = parse(domainStart);
            d.setDate(d.getDate() + Math.floor(px / dayWidth));
            return d;
        }
        var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var statut = nav.querySelector('[data-gantt-statut]');
        function annoncer(texte) { if (statut) statut.textContent = texte; }
        function aller(iso, position, doux, annonce) {
            var cible = Math.max(0, daysBetween(domainStart, iso) * dayWidth - body.clientWidth * position);
            if (doux && !reduit && body.scrollTo) body.scrollTo({ left: cible, behavior: 'smooth' });
            else body.scrollLeft = cible;
            if (annonce) annoncer(annonce);
        }
        var debutFrise = parse(domainStart), finFrise = parse(domainEnd);

        // Date de référence : un tiers de l'écran depuis la gauche (année affichée, mois en surbrillance).
        function reference() { return dateAt(body.scrollLeft + body.clientWidth / 3); }

        var anneeLabel = nav.querySelector('[data-gantt-annee]');
        var anneeTitre = nav.querySelector('[data-gantt-annee-titre]');
        var grille = nav.querySelector('[data-gantt-mois-grille]');
        var anneeAffichee = reference().getFullYear();
        var enAttente = false;
        function majReference() {
            enAttente = false;
            var r = reference();
            anneeLabel.textContent = String(r.getFullYear());
            if (!nav.querySelector('[data-gantt-popup="mois"]').hidden) { anneeAffichee = r.getFullYear(); dessinerMois(); }
        }
        body.addEventListener('scroll', function () {
            if (!enAttente) { enAttente = true; requestAnimationFrame(majReference); }
        }, { passive: true });

        function dessinerMois() {
            var r = reference();
            anneeTitre.textContent = String(anneeAffichee);
            nav.querySelector('[data-gantt-annee-prec]').disabled = anneeAffichee <= debutFrise.getFullYear();
            nav.querySelector('[data-gantt-annee-suiv]').disabled = anneeAffichee >= finFrise.getFullYear();
            grille.textContent = '';
            MOIS.forEach(function (nom, m) {
                var premier = new Date(anneeAffichee, m, 1);
                var dernier = new Date(anneeAffichee, m + 1, 0);
                var b = document.createElement('button');
                b.type = 'button';
                var courant = r.getFullYear() === anneeAffichee && r.getMonth() === m;
                b.className = 'gantt-mois-btn' + (courant ? ' is-active' : '');
                b.textContent = nom.replace('.', '');
                b.setAttribute('aria-label', MOIS_LONGS[m] + ' ' + anneeAffichee);
                if (courant) b.setAttribute('aria-current', 'true');
                b.disabled = dernier < debutFrise || premier > finFrise;
                b.addEventListener('click', function () {
                    aller(toIso(premier < debutFrise ? debutFrise : premier), 0.04, true, MOIS_LONGS[m] + ' ' + anneeAffichee);
                    fermer(true);
                });
                grille.appendChild(b);
            });
        }

        // Fenêtres : une seule ouverte à la fois, fermées au clic ailleurs ou sur Échap.
        function fermer(rendreFocus) {
            nav.querySelectorAll('[data-gantt-popup]').forEach(function (p) {
                if (p.hidden) return;
                p.hidden = true;
                var btn = nav.querySelector('[data-gantt-menu="' + p.getAttribute('data-gantt-popup') + '"]');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                    if (rendreFocus) btn.focus();
                }
            });
        }
        nav.querySelectorAll('[data-gantt-menu]').forEach(function (btn) {
            btn.addEventListener('click', function (event) {
                event.stopPropagation();
                var popup = nav.querySelector('[data-gantt-popup="' + btn.getAttribute('data-gantt-menu') + '"]');
                var ouvrir = popup.hidden;
                fermer();
                popup.hidden = !ouvrir;
                btn.setAttribute('aria-expanded', ouvrir ? 'true' : 'false');
                if (!ouvrir) return;
                // Focus à l'ouverture : élément actif du menu de zoom, ou mois affiché dans le sélecteur.
                if (popup.getAttribute('data-gantt-popup') === 'mois') {
                    anneeAffichee = reference().getFullYear();
                    dessinerMois();
                    var cibleFocus = grille.querySelector('.is-active') || grille.querySelector('button:not(:disabled)');
                    if (cibleFocus) cibleFocus.focus();
                } else {
                    var actif = popup.querySelector('[aria-checked="true"]') || popup.querySelector('[role="menuitemradio"]');
                    if (actif) actif.focus();
                }
            });
        });
        document.addEventListener('click', function (event) {
            if (!nav.contains(event.target)) fermer();
        });
        // Clavier dans les fenêtres : Échap ferme et rend le focus au bouton ; flèches dans le menu de zoom
        // (haut/bas) et dans la grille des mois (gauche/droite/haut/bas) ; Tab reste dans la fenêtre ouverte.
        nav.addEventListener('keydown', function (event) {
            var popup = event.target.closest && event.target.closest('[data-gantt-popup]');
            if (event.key === 'Escape' && nav.querySelector('[data-gantt-popup]:not([hidden])')) {
                event.preventDefault();
                fermer(true);
                return;
            }
            if (!popup) return;
            var type = popup.getAttribute('data-gantt-popup');
            var elements = Array.prototype.slice.call(popup.querySelectorAll(type === 'zoom' ? '[role="menuitemradio"]' : '.gantt-mois-btn:not(:disabled)'));
            var i = elements.indexOf(document.activeElement);
            var pas = { ArrowDown: type === 'zoom' ? 1 : 4, ArrowUp: type === 'zoom' ? -1 : -4, ArrowRight: type === 'mois' ? 1 : 0, ArrowLeft: type === 'mois' ? -1 : 0 }[event.key];
            if (pas && i >= 0) {
                event.preventDefault();
                var suivant = elements[Math.max(0, Math.min(elements.length - 1, i + pas))];
                if (suivant) suivant.focus();
            } else if (event.key === 'Home' && elements.length) { event.preventDefault(); elements[0].focus(); }
            else if (event.key === 'End' && elements.length) { event.preventDefault(); elements[elements.length - 1].focus(); }
            else if (event.key === 'Tab') {
                var focalisables = Array.prototype.slice.call(popup.querySelectorAll('button:not(:disabled)'));
                if (!focalisables.length) return;
                var premier = focalisables[0], dernier = focalisables[focalisables.length - 1];
                if (event.shiftKey && document.activeElement === premier) { event.preventDefault(); dernier.focus(); }
                else if (!event.shiftKey && document.activeElement === dernier) { event.preventDefault(); premier.focus(); }
            }
        });
        nav.querySelector('[data-gantt-annee-prec]').addEventListener('click', function (event) {
            event.stopPropagation();
            anneeAffichee--;
            dessinerMois();
        });
        nav.querySelector('[data-gantt-annee-suiv]').addEventListener('click', function (event) {
            event.stopPropagation();
            anneeAffichee++;
            dessinerMois();
        });
        nav.querySelector('[data-gantt-mois-courant]').addEventListener('click', function () {
            var t = new Date();
            aller(toIso(new Date(t.getFullYear(), t.getMonth(), 1)), 0.04, true, MOIS_LONGS[t.getMonth()] + ' ' + t.getFullYear());
            fermer(true);
        });

        function aujourdhui() { aller(toIso(new Date()), 0.25, true, __('Aujourd\'hui')); }
        nav.querySelector('[data-gantt-today]').addEventListener('click', aujourdhui);

        // Zoom : recharge avec le niveau choisi, en gardant la même date au centre.
        function zoomer(niveau) {
            if (niveau === chart.getAttribute('data-zoom')) { fermer(true); return; }
            try { sessionStorage.setItem('gantt:centre', toIso(dateAt(body.scrollLeft + body.clientWidth / 2))); } catch (e) {}
            var url = new URL(window.location.href);
            url.searchParams.set('zoom', niveau);
            window.location.href = url.toString();
        }
        nav.querySelectorAll('[data-gantt-zoom]').forEach(function (btn) {
            btn.addEventListener('click', function () { zoomer(btn.getAttribute('data-gantt-zoom')); });
        });

        document.addEventListener('keydown', function (event) {
            if (event.ctrlKey || event.metaKey || event.altKey) return;
            if (event.target && event.target.closest && event.target.closest('input, textarea, select, [contenteditable="true"]')) return;
            if (document.querySelector('dialog[open]')) return;
            var k = (event.key || '').toLowerCase();
            var niveaux = { w: 'semaine', m: 'mois', q: 'trimestre', a: 'annee' };
            if (niveaux[k]) { event.preventDefault(); zoomer(niveaux[k]); }
            else if (k === 't') { event.preventDefault(); aujourdhui(); }
        });

        // Après un changement de zoom : retrouve la date mémorisée au centre.
        var centre = null;
        try { centre = sessionStorage.getItem('gantt:centre'); sessionStorage.removeItem('gantt:centre'); } catch (e) {}
        if (centre && /^\d{4}-\d{2}-\d{2}$/.test(centre)) aller(centre, 0.5, false);
        majReference();
    }

    // Phase, ligne et groupe actuels d'une barre du Gantt des tâches (null si la barre n'existe pas).
    function ganttVerticalEtat(bar) {
        if (!bar) return null;
        var row = bar.closest('.gantt-task-row[data-groupe]');
        var tl = row && row.querySelector('.gantt-timeline');
        var phase = tl ? tl.getAttribute('data-add-phase') : '';
        return {
            groupe: row ? row.getAttribute('data-groupe') : '',
            phase: phase && phase !== '0' ? phase : '',
            ligne: bar.hasAttribute('data-ligne') ? parseInt(bar.getAttribute('data-ligne'), 10) : null,
        };
    }

    // Annuler / rétablir (Ctrl+Z, Ctrl+Maj+Z ou Ctrl+Y) les changements de dates faits sur le Gantt des
    // tâches : glissé, redimensionnement, dépôt d'une tâche sans date. Historique en mémoire (perdu au
    // rechargement de la page), 100 actions. Un changement entre deux dates se rejoue directement sur la
    // barre ; le passage daté <-> sans date remplace les lignes du groupe par celles du serveur (la barre
    // redevient carte, ou l'inverse), sans recharger la page — sauf si la frise a changé d'étendue.
    function initGanttHistorique(chart, dayWidth, api, csrfToken) {
        var domainStart = chart.getAttribute('data-domain-start');
        if (!domainStart || !api) return null;
        var annulables = [], retablissables = [], applying = false, busy = false;

        function daysBetween(isoA, isoB) {
            var pa = isoA.split('-').map(Number), pb = isoB.split('-').map(Number);
            return Math.round((new Date(pb[0], pb[1] - 1, pb[2]) - new Date(pa[0], pa[1] - 1, pa[2])) / 86400000);
        }
        function barre(id) { return chart.querySelector('.gantt-bar[data-task-id="' + id + '"]'); }
        function titre(id) {
            var el = chart.querySelector('[data-open-popover="edit-task-' + id + '"]');
            return el ? el.getAttribute('data-tip-titre') || '' : '';
        }
        function majPopover(id, d, f) {
            var start = document.getElementById('date_debut-task-' + id);
            var end = document.getElementById('echeance-task-' + id);
            if (start) start.value = d || '';
            if (end) end.value = f || '';
            var wrapper = start && start.closest('[data-date-range]');
            if (wrapper && wrapper.refreshDateRangeDisplay) wrapper.refreshDateRangeDisplay();
        }
        function post(id, d, f, v) {
            var body = new URLSearchParams();
            body.set('_csrf', csrfToken);
            body.set('date_debut', d || '');
            body.set('echeance', f || '');
            if (v) {
                body.set('phase_id', v.phase);
                body.set('ligne', v.ligne === null ? '' : String(v.ligne));
            }
            return fetch((window.APP_BASE || '') + '/taches/' + id + '/gantt-dates', { method: 'POST', body: body });
        }
        function rafraichirGroupe(groupe) {
            return fetch(window.location.href, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var chartNeuf = doc.querySelector('.gantt-tasks');
                var tlNeuf = chartNeuf && chartNeuf.querySelector('.gantt-timeline');
                var tlActuel = chart.querySelector('.gantt-timeline');
                var memeFrise = !!(tlNeuf && tlActuel
                    && chartNeuf.getAttribute('data-domain-start') === domainStart
                    && tlNeuf.style.width === tlActuel.style.width);
                function duGroupe(racine) {
                    return Array.prototype.filter.call(racine.querySelectorAll('.gantt-row[data-groupe]'), function (r) {
                        return r.getAttribute('data-groupe') === groupe;
                    });
                }
                var anciennes = duGroupe(chart.querySelector('.gantt-body') || chart);
                var neuves = chartNeuf ? duGroupe(chartNeuf) : [];
                if (!memeFrise || !anciennes.length || !neuves.length) { window.location.reload(); return; }
                var ancre = anciennes[0];
                neuves.forEach(function (n) {
                    var copie = document.importNode(n, true);
                    ancre.before(copie);
                    copie.querySelectorAll('.gantt-bar[data-task-id]').forEach(api.attach);
                    copie.querySelectorAll('[data-open-popover]').forEach(function (opener) {
                        opener.addEventListener('click', function () { openPopover(opener.getAttribute('data-open-popover')); });
                    });
                });
                anciennes.forEach(function (r) { r.remove(); });
                ganttReappliquerReplis(chart, groupe);
            });
        }

        // Rejoue un état de dates ({d, f} ou null = sans date) sur la tâche de l'entrée.
        function appliquer(entree, etat) {
            var bar = barre(entree.id);
            var vers = etat && etat.v;
            var vertical = ganttVerticalEtat(bar);
            var change = !!(vers && vertical && (vers.phase !== vertical.phase || vers.ligne !== vertical.ligne));
            if (etat && bar && !change) {
                applying = true;
                bar.style.left = (daysBetween(domainStart, etat.d) * dayWidth) + 'px';
                bar.style.width = ((daysBetween(etat.d, etat.f) + 1) * dayWidth - 2) + 'px';
                api.persist(bar, etat.d, etat.f);
                repackGanttGroupe(chart, bar);
                applying = false;
                return Promise.resolve();
            }
            // Changement de phase ou de ligne (ou passage daté <-> sans date) : enregistré, puis les lignes des
            // groupes concernés sont remplacées par celles du serveur.
            var groupes = [vertical && vertical.groupe, vers && vers.groupe, entree.groupe].filter(function (g, i, tous) {
                return g && tous.indexOf(g) === i;
            });
            return post(entree.id, etat && etat.d, etat && etat.f, vers).then(function () {
                majPopover(entree.id, etat && etat.d, etat && etat.f);
                var select = document.getElementById('phase_id-task-' + entree.id);
                if (select && vers) select.value = vers.phase;
                return groupes.reduce(function (suite, g) {
                    return suite.then(function () { return rafraichirGroupe(g); });
                }, Promise.resolve());
            });
        }

        function rejouer(depuis, vers, cle, verbe) {
            if (busy) return;
            var entree = depuis.pop();
            if (!entree) {
                if (window.showToast) window.showToast('info', cle === 'avant' ? __('Rien à annuler.') : __('Rien à rétablir.'));
                return;
            }
            busy = true;
            appliquer(entree, entree[cle]).then(function () {
                vers.push(entree);
                if (window.showToast) window.showToast('success', cle === 'avant' ? __('Annulé : « %s »', titre(entree.id)) : __('Rétabli : « %s »', titre(entree.id)));
            }).catch(function () {
                depuis.push(entree);
            }).then(function () { busy = false; });
        }

        document.addEventListener('keydown', function (event) {
            if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
            var k = (event.key || '').toLowerCase();
            var annuler = k === 'z' && !event.shiftKey;
            var retablir = (k === 'z' && event.shiftKey) || k === 'y';
            if (!annuler && !retablir) return;
            if (event.target && event.target.closest && event.target.closest('input, textarea, select, [contenteditable="true"]')) return;
            if (document.querySelector('dialog[open]')) return;
            event.preventDefault();
            if (annuler) rejouer(annulables, retablissables, 'avant', 'Annulé');
            else rejouer(retablissables, annulables, 'apres', 'Rétabli');
        });

        return {
            // Remplace les lignes d'un groupe par celles du serveur (menu contextuel : statut, priorité, suppression).
            rafraichirGroupe: rafraichirGroupe,
            enregistrer: function (bar, avantD, avantF, apresD, apresF, avantV, apresV) {
                if (applying) return;
                var ligne = bar.closest('[data-groupe]');
                annulables.push({
                    id: bar.getAttribute('data-task-id'),
                    groupe: ligne ? ligne.getAttribute('data-groupe') : '',
                    // v : phase / ligne / groupe avant et après un glissé vertical (null si la barre est restée sur sa ligne).
                    avant: avantD ? { d: avantD, f: avantF, v: avantV } : (avantV ? { d: null, f: null, v: avantV } : null),
                    apres: { d: apresD, f: apresF, v: apresV },
                });
                if (annulables.length > 100) annulables.shift();
                retablissables.length = 0;
            },
        };
    }


    // Tâches sans date (cartes .gantt-bar-undated, voir Charts::gantt()) : on les glisse sur la frise,
    // dans une ligne de leur propre phase, pour leur donner une période d'un jour au jour visé (un repère
    // pointillé l'indique) — elles deviennent alors de vraies barres, glissables et redimensionnables,
    // rangées en couloirs par repackGanttGroupe(), sans recharger la page. Un simple clic (sans glissé)
    // ouvre toujours l'édition. Si le diagramme n'a encore aucune ligne de tâche (rien de daté), la page
    // est rechargée une fois les dates enregistrées.
    function initGanttUndatedDrag(chart, dayWidth, api, csrfToken) {
        var domainStart = chart.getAttribute('data-domain-start');
        if (!domainStart || !api) return;
        var dropGhost = document.createElement('div');
        dropGhost.className = 'gantt-add-ghost';

        function pad2(n) { return n < 10 ? '0' + n : '' + n; }
        function isoAt(idx) {
            var p = domainStart.split('-').map(Number);
            var d = new Date(p[0], p[1] - 1, p[2] + idx);
            return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());
        }
        function rowsOf(groupe, selector) {
            return Array.prototype.filter.call(chart.querySelectorAll(selector), function (r) {
                return r.getAttribute('data-groupe') === groupe;
            });
        }

        // Ligne de tâche vide pour un groupe qui n'en a pas (phase dont toutes les tâches sont sans date) :
        // clonée depuis sa ligne de phase (fond de frise, position d'ajout), placée juste dessous. Créée dès
        // le début d'un glissé pour que la frise s'ouvre sous la phase, comme quand le rangement en couloirs
        // ajoute une ligne.
        function creerLigne(groupe) { return ganttCreerLigne(chart, groupe); }

        function placer(chip, timeline, idx, groupe) {
            var id = chip.getAttribute('data-open-popover').replace('edit-task-', '');
            var iso = isoAt(idx);
            var row = rowsOf(groupe, '.gantt-task-row[data-groupe]')[0];
            if (!row) {
                row = creerLigne(groupe);
                if (!row) {
                    // Pas de ligne de phase à cloner : enregistre puis recharge.
                    var body = new URLSearchParams();
                    body.set('_csrf', csrfToken);
                    body.set('date_debut', iso);
                    body.set('echeance', iso);
                    var recharger = function () { window.location.reload(); };
                    fetch((window.APP_BASE || '') + '/taches/' + id + '/gantt-dates', { method: 'POST', body: body }).then(recharger, recharger);
                    return;
                }
            }

            // Carte -> barre : même structure que celles rendues par le serveur (poignées comprises).
            var undatedRow = chip.closest('.gantt-undated-row');
            chip.classList.remove('gantt-bar-undated', 'is-dragging');
            chip.setAttribute('data-task-id', id);
            chip.style.left = (idx * dayWidth) + 'px';
            chip.style.width = (dayWidth - 2) + 'px';
            var pct = parseInt(chip.getAttribute('data-tip-pct'), 10) || 0;
            if (pct > 0 && !chip.classList.contains('is-done') && !chip.querySelector('.gantt-bar-fill')) {
                var fill = document.createElement('div');
                fill.className = 'gantt-bar-fill';
                fill.style.width = pct + '%';
                chip.appendChild(fill);
            }
            var today = new Date();
            var todayIso = today.getFullYear() + '-' + pad2(today.getMonth() + 1) + '-' + pad2(today.getDate());
            if (iso < todayIso && !chip.classList.contains('is-done')) {
                chip.classList.add('is-late');
                chip.style.setProperty('--bar-color', '#e92426');
                chip.style.setProperty('--bar-ink', '#fff');
                chip.setAttribute('data-tip-couleur', '#e92426');
                chip.setAttribute('data-tip-echue', '1');
            }
            var hStart = document.createElement('div');
            hStart.className = 'gantt-bar-handle gantt-bar-handle-start';
            var hEnd = document.createElement('div');
            hEnd.className = 'gantt-bar-handle gantt-bar-handle-end';
            chip.insertBefore(hStart, chip.firstChild);
            chip.appendChild(hEnd);
            row.querySelector('.gantt-timeline').appendChild(chip);

            api.attach(chip);
            api.persist(chip, iso, iso);
            repackGanttGroupe(chart, chip);
            if (undatedRow && !undatedRow.querySelector('.gantt-bar-undated')) undatedRow.remove();
        }

        chart.addEventListener('pointerdown', function (event) {
            var chip = event.target.closest('.gantt-bar-undated');
            if (!chip || event.button !== 0) return;
            var undatedRow = chip.closest('.gantt-undated-row');
            var groupe = undatedRow && undatedRow.getAttribute('data-groupe');
            if (groupe === null) return;
            var startX = event.clientX, startY = event.clientY;
            var dragging = false, floater = null, target = null, idx = 0, ligneCreee = null;

            function cible(x, y) {
                var el = document.elementFromPoint(x, y);
                // Lignes de tâches uniquement : la ligne de phase n'accepte pas de dépôt (la ligne
                // nécessaire est ouverte dès le début du glissé, voir creerLigne()).
                var tl = el && el.closest('.gantt-task-row .gantt-timeline[data-add-phase]');
                if (!tl || !chart.contains(tl)) return null;
                var row = tl.closest('.gantt-row[data-groupe]');
                return row && row.getAttribute('data-groupe') === groupe ? tl : null;
            }
            function onMove(e) {
                if (!dragging) {
                    if (Math.hypot(e.clientX - startX, e.clientY - startY) < 5) return;
                    dragging = true;
                    floater = chip.cloneNode(true);
                    floater.classList.add('gantt-drag-floater');
                    floater.style.width = chip.offsetWidth + 'px';
                    document.body.appendChild(floater);
                    chip.classList.add('is-dragging');
                    if (!rowsOf(groupe, '.gantt-task-row[data-groupe]').length) ligneCreee = creerLigne(groupe);
                }
                floater.style.left = (e.clientX - 24) + 'px';
                floater.style.top = (e.clientY - 18) + 'px';
                target = cible(e.clientX, e.clientY);
                if (target) {
                    idx = Math.max(0, Math.floor((e.clientX - target.getBoundingClientRect().left) / dayWidth));
                    if (dropGhost.parentElement !== target) target.appendChild(dropGhost);
                    dropGhost.style.left = (idx * dayWidth) + 'px';
                    dropGhost.style.width = dayWidth + 'px';
                } else {
                    dropGhost.remove();
                }
            }
            function onUp() {
                document.removeEventListener('pointermove', onMove);
                if (floater) floater.remove();
                dropGhost.remove();
                chip.classList.remove('is-dragging');
                if (!dragging) return;
                document.addEventListener('click', function (e) { e.stopPropagation(); }, { capture: true, once: true });
                if (target) placer(chip, target, idx, groupe);
                // Glissé relâché ailleurs : la ligne ouverte pour l'occasion se referme.
                if (ligneCreee && !ligneCreee.querySelector('.gantt-bar')) ligneCreee.remove();
            }
            document.addEventListener('pointermove', onMove);
            document.addEventListener('pointerup', onUp, { once: true });
        });
    }

    // Clic sur un espace vide de la frise du Gantt des tâches : ouvre la popover d'ajout
    // (#ajouter-tache-gantt, voir views/taches/index.php) avec la phase de la ligne et le jour cliqué
    // en début et en échéance. Délégué sur le diagramme : les lignes créées par repackGanttGroupe()
    // (clones, attribut data-add-phase compris) en profitent aussi. Un repère "+" suit la souris sur
    // le jour visé ; les clics sur une barre (édition) ou après un glissé sont ignorés.
    function initGanttAddOnClick(chart, dayWidth) {
        var dialog = document.getElementById('ajouter-tache-gantt');
        var domainStart = chart.getAttribute('data-domain-start');
        if (!dialog || !domainStart) return;
        var ghost = document.createElement('div');
        ghost.className = 'gantt-add-ghost';
        ghost.textContent = '+';

        function pad2(n) { return n < 10 ? '0' + n : '' + n; }
        function dayIndex(event, timeline) {
            return Math.max(0, Math.floor((event.clientX - timeline.getBoundingClientRect().left) / dayWidth));
        }
        function emptyTimeline(event) {
            if (event.target.closest('.gantt-bar')) return null;
            return event.target.closest('.gantt-timeline-addable');
        }

        chart.addEventListener('mousemove', function (event) {
            var timeline = emptyTimeline(event);
            if (!timeline || event.buttons) { ghost.remove(); return; }
            if (ghost.parentElement !== timeline) timeline.appendChild(ghost);
            ghost.style.left = (dayIndex(event, timeline) * dayWidth) + 'px';
            ghost.style.width = dayWidth + 'px';
        });
        chart.addEventListener('mouseleave', function () { ghost.remove(); });

        chart.addEventListener('click', function (event) {
            var timeline = emptyTimeline(event);
            if (!timeline) return;
            var p = domainStart.split('-').map(Number);
            var d = new Date(p[0], p[1] - 1, p[2] + dayIndex(event, timeline));
            var iso = d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate());

            var form = dialog.querySelector('form');
            form.reset();
            var phase = form.querySelector('select[name="phase_id"]');
            var phaseId = timeline.getAttribute('data-add-phase');
            if (phase) {
                phase.value = phaseId && phaseId !== '0' ? phaseId : '';
                phase.dispatchEvent(new Event('change', { bubbles: true }));
            }
            var start = form.querySelector('[data-range-start]');
            var end = form.querySelector('[data-range-end]');
            if (start) start.value = iso;
            if (end) end.value = iso;
            var rangeWrapper = start && start.closest('[data-date-range]');
            if (rangeWrapper && rangeWrapper.refreshDateRangeDisplay) rangeWrapper.refreshDateRangeDisplay();
            if (end) end.dispatchEvent(new Event('change', { bubbles: true }));
            openPopover('ajouter-tache-gantt');
            var titre = form.querySelector('input[name="titre"]');
            if (titre) titre.focus();
        });
    }

    // Fiche d'infos au survol d'une barre du Gantt des tâches (attributs data-tip-* posés par
    // Charts::gantt()). Une seule fiche partagée, construite sans innerHTML (les valeurs viennent
    // de saisies utilisateur). Dates lues sur data-date-debut/data-echeance au moment du survol : elles
    // sont mises à jour après un glissé (voir persistDates()). Masquée pendant un glissé et au défilement.
    var ganttTip = null;
    function initGanttTooltip(chart) {
        var dragging = false;

        function el(tag, cls, text) {
            var node = document.createElement(tag);
            if (cls) node.className = cls;
            if (text != null) node.textContent = text;
            return node;
        }
        function parseIso(iso) {
            var p = iso.split('-').map(Number);
            return new Date(p[0], p[1] - 1, p[2]);
        }
        function fmt(date) {
            return I18N.formatDateLong(date, { day: 'numeric', month: 'short' });
        }
        function chip(text, extraClass, dotColor) {
            var c = el('span', 'chip' + (extraClass ? ' ' + extraClass : ''));
            if (dotColor) {
                var dot = el('span', 'gantt-tip-dot');
                dot.style.background = dotColor;
                c.appendChild(dot);
            }
            c.appendChild(document.createTextNode(text));
            return c;
        }
        function hide() { if (ganttTip) ganttTip.classList.remove('is-open'); }

        function show(bar) {
            if (!ganttTip) {
                ganttTip = el('div', 'gantt-tip');
                ganttTip.setAttribute('role', 'tooltip');
                document.body.appendChild(ganttTip);
            }
            var d = bar.dataset;
            // Tâche sans date (carte rangée sous sa phase) : pas de période à afficher.
            var datee = !!d.dateDebut;
            var start = datee ? parseIso(d.dateDebut) : null;
            var end = datee ? parseIso(d.echeance) : null;
            var days = datee ? Math.round((end - start) / 86400000) + 1 : 0;
            var today = new Date(); today.setHours(0, 0, 0, 0);
            var lateDays = datee && d.tipEchue ? Math.round((today - end) / 86400000) : 0;

            ganttTip.textContent = '';
            var accent = el('div', 'gantt-tip-accent');
            accent.style.background = d.tipCouleur;
            ganttTip.appendChild(accent);
            // Surtitre : la phase de la tâche, au-dessus de son nom — "Sans phase" quand elle n'en a pas, pour que toutes
            // les fiches aient la même structure (le poste, lui, est libellé à part plus bas).
            ganttTip.appendChild(el('div', 'gantt-tip-surtitre', d.tipPhase || __('Sans phase')));
            ganttTip.appendChild(el('div', 'gantt-tip-title', d.tipTitre));

            var dates = el('div', 'gantt-tip-chips');
            dates.appendChild(chip(!datee ? __('Sans date') : days > 1 ? fmt(start) + ' – ' + fmt(end) + ' · ' + __('%d j', days) : fmt(start)));
            if (lateDays > 0) dates.appendChild(chip(__('En retard de %d j', lateDays), 'chip-danger'));
            ganttTip.appendChild(dates);

            // Priorité puis statut sur la même ligne : les badges des vues planning et liste (classe .badge,
            // voir badge() dans helpers.php).
            var badges = el('div', 'gantt-tip-chips');
            if (d.tipPriorite) {
                var badgePrio = document.createElement('span');
                badgePrio.className = 'badge';
                badgePrio.style.setProperty('--badge-color', d.tipPrioriteCouleur || '#64748b');
                badgePrio.textContent = __('Priorité %s', I18N.lang === 'fr' ? __(d.tipPriorite).toLowerCase() : __(d.tipPriorite));
                badges.appendChild(badgePrio);
            }
            var badgeStatut = document.createElement('span');
            badgeStatut.className = 'badge';
            badgeStatut.style.setProperty('--badge-color', d.tipStatutCouleur || d.tipCouleur);
            badgeStatut.textContent = __(d.tipStatut) + (d.tipPct !== '0' ? ' · ' + __('%d %%', d.tipPct) : '');
            badges.appendChild(badgeStatut);
            ganttTip.appendChild(badges);

            var autres = el('div', 'gantt-tip-chips');
            if (d.tipPoste) autres.appendChild(chip(__('Poste : %s', __(d.tipPoste))));
            if (d.tipAlerte) autres.appendChild(chip(__('Alerte activée'), lateDays > 0 ? 'chip-danger' : ''));
            if (autres.children.length) ganttTip.appendChild(autres);

            if (d.tipNotes) ganttTip.appendChild(el('div', 'gantt-tip-notes', d.tipNotes));

            // Sous la barre, aligné à son bord gauche ; au-dessus s'il n'y a pas la place ; toujours dans la fenêtre.
            ganttTip.classList.add('is-open');
            var r = bar.getBoundingClientRect();
            var w = ganttTip.offsetWidth, h = ganttTip.offsetHeight;
            // Ancrée sur la partie visible de la barre : celle-ci peut passer sous la colonne libellé (sticky).
            var labelCol = chart.querySelector('.gantt-label-col');
            var visibleLeft = Math.max(r.left, labelCol ? labelCol.getBoundingClientRect().right : 0);
            var left = Math.max(8, Math.min(visibleLeft, window.innerWidth - w - 8));
            var top = r.bottom + 8;
            if (top + h > window.innerHeight - 8) top = Math.max(8, r.top - h - 8);
            ganttTip.style.left = left + 'px';
            ganttTip.style.top = top + 'px';
        }

        chart.addEventListener('mouseover', function (event) {
            var bar = event.target.closest('.gantt-bar[data-tip-titre]');
            if (!bar || dragging) return;
            if (event.relatedTarget && bar.contains(event.relatedTarget)) return;
            show(bar);
        });
        chart.addEventListener('mouseout', function (event) {
            var bar = event.target.closest('.gantt-bar[data-tip-titre]');
            if (!bar || (event.relatedTarget && bar.contains(event.relatedTarget))) return;
            hide();
        });
        chart.addEventListener('pointerdown', function () {
            dragging = true;
            hide();
            document.addEventListener('pointerup', function () { dragging = false; }, { once: true });
        }, true);
        chart.querySelectorAll('.table-scroll').forEach(function (s) { s.addEventListener('scroll', hide, { passive: true }); });
        window.addEventListener('scroll', hide, { passive: true });
    }

    // Gantt des phases : frise à zoom automatique (data-total-days au lieu de data-day-width, voir
    // Charts::ganttPhases()) — la largeur d'un jour se calcule au moment du glissé.
    document.querySelectorAll('.gantt-chart[data-total-days]').forEach(function (chart) {
        var totalDays = parseInt(chart.getAttribute('data-total-days'), 10);
        if (!totalDays) return;
        var ganttCsrfMeta = document.querySelector('meta[name="csrf-token"]');
        var ganttCsrfToken = ganttCsrfMeta ? ganttCsrfMeta.getAttribute('content') : '';

        // Historique des glissés (Ctrl+Z, Ctrl+Maj+Z ou Ctrl+Y), comme pour le Gantt des tâches : chaque
        // entrée garde les dates d'une phase avant/après ; rejouer une entrée replace la barre et
        // enregistre les dates par le même chemin qu'un glissé (api.persist).
        var annulables = [];
        var retablissables = [];
        var applying = false;
        var api = null;

        function isoShift(iso, days) {
            var p = iso.split('-').map(Number);
            var d = new Date(p[0], p[1] - 1, p[2] + days);
            return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
        }
        function daysBetween(a, b) {
            var pa = a.split('-').map(Number), pb = b.split('-').map(Number);
            return Math.round((new Date(pb[0], pb[1] - 1, pb[2]) - new Date(pa[0], pa[1] - 1, pa[2])) / 86400000);
        }
        // Premier jour de la frise, déduit d'une barre telle que rendue par le serveur (position en %).
        var domainStart = null;
        var premiere = chart.querySelector('.gantt-bar[data-phase-id]');
        if (premiere) domainStart = isoShift(premiere.getAttribute('data-date-debut'), -Math.round(parseFloat(premiere.style.left) / 100 * totalDays));

        function nomPhase(id) {
            var label = chart.querySelector('.gantt-label-col[data-open-popover="edit-phase-' + id + '"]');
            return label ? label.textContent.replace(/\s+/g, ' ').trim() : '';
        }
        function appliquer(entree, etat) {
            var bar = chart.querySelector('.gantt-bar[data-phase-id="' + entree.id + '"]');
            if (!bar || !api || !domainStart) return;
            applying = true;
            bar.style.left = (daysBetween(domainStart, etat.d) / totalDays * 100) + '%';
            bar.style.width = 'calc(' + ((daysBetween(etat.d, etat.f) + 1) / totalDays * 100) + '% - 2px)';
            api.persist(bar, etat.d, etat.f);
            applying = false;
        }
        function rejouer(depuis, vers, cle, verbe) {
            var entree = depuis.pop();
            if (!entree) {
                if (window.showToast) window.showToast('info', cle === 'avant' ? __('Rien à annuler.') : __('Rien à rétablir.'));
                return;
            }
            appliquer(entree, entree[cle]);
            vers.push(entree);
            if (window.showToast) window.showToast('success', cle === 'avant' ? __('Annulé : « %s »', nomPhase(entree.id)) : __('Rétabli : « %s »', nomPhase(entree.id)));
        }

        api = initGanttBarsDragResize(chart, 0, ganttCsrfToken, {
            totalDays: totalDays,
            barSelector: '.gantt-bar[data-phase-id]',
            idAttr: 'data-phase-id',
            endAttr: 'data-date-fin',
            endField: 'date_fin',
            persistUrl: function (id) { return '/phases/' + id + '/gantt-dates'; },
            popoverFieldIds: function (id) { return { start: 'date_debut-phase-' + id, end: 'date_fin-phase-' + id }; },
            onPersist: function (bar, avantD, avantF, apresD, apresF) {
                if (applying) return;
                annulables.push({ id: bar.getAttribute('data-phase-id'), avant: { d: avantD, f: avantF }, apres: { d: apresD, f: apresF } });
                if (annulables.length > 100) annulables.shift();
                retablissables.length = 0;
            },
        });

        document.addEventListener('keydown', function (event) {
            if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
            var k = (event.key || '').toLowerCase();
            var annuler = k === 'z' && !event.shiftKey;
            var retablir = (k === 'z' && event.shiftKey) || k === 'y';
            if (!annuler && !retablir) return;
            if (event.target && event.target.closest && event.target.closest('input, textarea, select, [contenteditable="true"]')) return;
            if (document.querySelector('dialog[open]')) return;
            event.preventDefault();
            if (annuler) rejouer(annulables, retablissables, 'avant', 'Annulé');
            else rejouer(retablissables, annulables, 'apres', 'Rétabli');
        });
    });

    // Défilement horizontal des tableaux (et diagrammes de Gantt) au clic droit maintenu +
    // déplacement de la souris, en plus du défilement tactile/molette déjà natif sur
    // .table-scroll — pratique quand le tableau dépasse la largeur de l'écran. Le clic droit
    // est intercepté (menu contextuel désactivé sur cette zone) plutôt que le gauche, qui reste
    // disponible pour les interactions normales (tri des colonnes, kebabs, sélection de texte).
    document.querySelectorAll('.table-scroll').forEach(function (scrollBox) {
        var dragging = false;
        var startX = 0;
        var startScrollLeft = 0;

        scrollBox.addEventListener('contextmenu', function (event) {
            event.preventDefault();
        });

        scrollBox.addEventListener('mousedown', function (event) {
            if (event.button !== 2) return;
            dragging = true;
            startX = event.clientX;
            startScrollLeft = scrollBox.scrollLeft;
            scrollBox.classList.add('is-panning');
            event.preventDefault();
        });

        document.addEventListener('mousemove', function (event) {
            if (!dragging) return;
            scrollBox.scrollLeft = startScrollLeft - (event.clientX - startX);
        });

        document.addEventListener('mouseup', function (event) {
            if (!dragging || event.button !== 2) return;
            dragging = false;
            scrollBox.classList.remove('is-panning');
        });
    });

    // Livraisons, vue « statuts » (voir livraisons/index.php) : tableau de colonnes par statut.
    //  - Clic droit maintenu + déplacement : fait défiler le tableau horizontalement uniquement, comme
    //    sur .table-scroll ci-dessus (le défilement vertical de la page reste à la molette).
    //  - Glisser-déposer d'une carte vers une autre colonne : change son statut. Le changement passe par
    //    le <select> de statut de la carte (même formulaire que le changement manuel, donc mêmes effets
    //    de bord côté serveur : date de réception, pièces liées…) ; la page se recharge ensuite, d'où la
    //    position de défilement mémorisée pour ne pas ramener le tableau au début.
    //    Pointer Events (souris/stylet) avec un seuil de déplacement, pour qu'un simple clic sur le titre
    //    ouvre toujours la fiche. Au toucher, le geste est réservé au défilement natif : le sélecteur de
    //    statut de la carte reste disponible.
    document.querySelectorAll('.statuts-board').forEach(function (board) {
        var SCROLL_KEY = 'livraisons:statuts-scroll';

        try {
            var saved = JSON.parse(sessionStorage.getItem(SCROLL_KEY));
            sessionStorage.removeItem(SCROLL_KEY);
            if (saved) {
                board.scrollLeft = saved.x;
                window.scrollTo(0, saved.y);
            }
        } catch (e) { /* stockage indisponible : on reste en haut à gauche */ }

        // --- Défilement au clic droit
        var panning = false;
        var lastX = 0;

        board.addEventListener('contextmenu', function (event) { event.preventDefault(); });
        board.addEventListener('mousedown', function (event) {
            if (event.button !== 2) return;
            panning = true;
            lastX = event.clientX;
            board.classList.add('is-panning');
            event.preventDefault();
        });
        document.addEventListener('mousemove', function (event) {
            if (!panning) return;
            board.scrollLeft -= event.clientX - lastX;
            lastX = event.clientX;
        });
        document.addEventListener('mouseup', function (event) {
            if (!panning || event.button !== 2) return;
            panning = false;
            board.classList.remove('is-panning');
        });

        // --- Glisser-déposer des cartes
        var DRAG_THRESHOLD = 5;
        var EDGE = 70;
        var card = null;
        var ghost = null;
        var started = false;
        var originX = 0;
        var originY = 0;
        var offsetX = 0;
        var offsetY = 0;
        var pointerX = 0;
        var targetColumn = null;
        var rafId = 0;

        function columnAt(x, y) {
            var el = document.elementFromPoint(x, y);
            var col = el ? el.closest('.statut-colonne') : null;
            return col && col.hasAttribute('data-statut') ? col : null;
        }

        function setTarget(col) {
            if (col === targetColumn) return;
            if (targetColumn) targetColumn.classList.remove('is-drop-target');
            targetColumn = col;
            if (targetColumn) targetColumn.classList.add('is-drop-target');
        }

        function autoScroll() {
            if (!started) return;
            var rect = board.getBoundingClientRect();
            if (pointerX < rect.left + EDGE) board.scrollLeft -= 14;
            else if (pointerX > rect.right - EDGE) board.scrollLeft += 14;
            rafId = requestAnimationFrame(autoScroll);
        }

        function startDrag(event) {
            started = true;
            var rect = card.getBoundingClientRect();
            offsetX = originX - rect.left;
            offsetY = originY - rect.top;
            ghost = card.cloneNode(true);
            ghost.classList.add('livraison-carte-fantome');
            ghost.style.width = rect.width + 'px';
            // Hors de sa colonne, le clone perd la couleur de statut héritée (variable CSS posée sur la colonne).
            ghost.style.setProperty('--statut-couleur', getComputedStyle(card).getPropertyValue('--statut-couleur'));
            document.body.appendChild(ghost);
            card.classList.add('is-drag-origin');
            document.body.classList.add('is-dragging-carte');
            if (window.getSelection) window.getSelection().removeAllRanges();
            rafId = requestAnimationFrame(autoScroll);
        }

        function onMove(event) {
            if (!card) return;
            pointerX = event.clientX;
            if (!started) {
                if (Math.abs(event.clientX - originX) < DRAG_THRESHOLD && Math.abs(event.clientY - originY) < DRAG_THRESHOLD) return;
                startDrag(event);
            }
            event.preventDefault();
            ghost.style.left = (event.clientX - offsetX) + 'px';
            ghost.style.top = (event.clientY - offsetY) + 'px';
            setTarget(columnAt(event.clientX, event.clientY));
        }

        function endDrag(event) {
            document.removeEventListener('pointermove', onMove);
            document.removeEventListener('pointerup', onUp);
            document.removeEventListener('pointercancel', onCancel);
            cancelAnimationFrame(rafId);
            var dragged = card;
            var wasStarted = started;
            var column = event && event.type === 'pointerup' ? targetColumn : null;
            setTarget(null);
            if (ghost) ghost.remove();
            document.body.classList.remove('is-dragging-carte');
            if (dragged) dragged.classList.remove('is-drag-origin');
            card = null;
            ghost = null;
            started = false;

            if (!wasStarted) return;
            // Le relâchement qui suit un vrai glisser ne doit pas compter comme un clic (ouverture de la fiche).
            var bloquerClic = function (e) { e.stopPropagation(); e.preventDefault(); };
            board.addEventListener('click', bloquerClic, true);
            // Retiré peu après : si le relâchement a eu lieu ailleurs, aucun clic n'arrive et l'écouteur
            // avalerait sinon le prochain vrai clic.
            setTimeout(function () { board.removeEventListener('click', bloquerClic, true); }, 50);

            if (!column || !dragged || column === dragged.closest('.statut-colonne')) return;
            var select = dragged.querySelector('select[name="statut"]');
            if (!select) return;
            var statut = column.getAttribute('data-statut');
            var option = Array.prototype.find.call(select.options, function (o) { return o.value === statut; });
            if (!option) return;

            column.querySelector('.statut-colonne-cartes').appendChild(dragged);
            var avant = select.value;
            select.value = statut;
            enregistrer(dragged, avant, statut);
            appliquerStatut(select);
        }

        // Enregistre la position de défilement puis soumet le formulaire de statut (la page se recharge).
        // dateReelle (optionnelle) : date de réception à redonner au serveur quand on revient à « Livré »
        // (annulation) — une livraison sortie de « Livré » perd sa date, voir livraison_update_statut().
        function appliquerStatut(select, dateReelle) {
            try { sessionStorage.setItem(SCROLL_KEY, JSON.stringify({ x: board.scrollLeft, y: window.scrollY })); } catch (e) { /* idem */ }
            if (dateReelle) {
                var champ = document.createElement('input');
                champ.type = 'hidden';
                champ.name = 'date_livraison_reelle';
                champ.value = dateReelle;
                select.form.appendChild(champ);
            }
            select.form.submit();
        }
        function onUp(event) { endDrag(event); }
        function onCancel(event) { endDrag(event); }

        board.addEventListener('pointerdown', function (event) {
            if (event.button !== 0 || event.pointerType === 'touch') return;
            var target = event.target.closest('.livraison-carte');
            if (!target || event.target.closest('a, select, input, textarea, .kebab, .statut-inline-form')) return;
            card = target;
            started = false;
            originX = event.clientX;
            originY = event.clientY;
            document.addEventListener('pointermove', onMove);
            document.addEventListener('pointerup', onUp);
            document.addEventListener('pointercancel', onCancel);
        });

        // --- Annuler / rétablir (Ctrl+Z, Ctrl+Maj+Z ou Ctrl+Y), comme sur le Gantt des phases
        // Chaque changement de statut (glissé ou sélecteur de la carte) recharge la page : l'historique
        // vit donc en sessionStorage plutôt qu'en mémoire. Rejouer une entrée remet le statut d'origine
        // (ou le nouveau) par le même formulaire qu'un changement manuel, donc avec les mêmes effets
        // côté serveur. Une carte absente (supprimée, masquée par un filtre) ou un statut qui n'existe
        // plus font passer à l'entrée suivante.
        var HISTORY_KEY = 'livraisons:statuts-historique';
        var TOAST_KEY = 'livraisons:statuts-toast';
        var applying = false;

        function lireHistorique() {
            try {
                var h = JSON.parse(sessionStorage.getItem(HISTORY_KEY));
                if (h && Array.isArray(h.annulables) && Array.isArray(h.retablissables)) return h;
            } catch (e) { /* historique illisible : on repart de zéro */ }
            return { annulables: [], retablissables: [] };
        }
        function ecrireHistorique(h) {
            try { sessionStorage.setItem(HISTORY_KEY, JSON.stringify(h)); } catch (e) { /* stockage indisponible */ }
        }
        function titreCarte(card) {
            var s = card.querySelector('.livraison-carte-tete strong');
            return s ? s.textContent.trim() : '';
        }
        function enregistrer(card, avant, apres) {
            if (applying || avant === apres) return;
            var h = lireHistorique();
            h.annulables.push({ id: card.getAttribute('data-livraison-id'), avant: avant, apres: apres, date: card.getAttribute('data-date-reelle') || '' });
            if (h.annulables.length > 100) h.annulables.shift();
            h.retablissables = [];
            ecrireHistorique(h);
        }
        function rejouer(annuler) {
            var h = lireHistorique();
            var depuis = annuler ? h.annulables : h.retablissables;
            var vers = annuler ? h.retablissables : h.annulables;
            var cle = annuler ? 'avant' : 'apres';
            while (depuis.length) {
                var entree = depuis.pop();
                var card = board.querySelector('.livraison-carte[data-livraison-id="' + entree.id + '"]');
                var select = card ? card.querySelector('select[name="statut"]') : null;
                var existe = select && Array.prototype.some.call(select.options, function (o) { return o.value === entree[cle]; });
                if (!existe) continue;
                vers.push(entree);
                ecrireHistorique(h);
                try {
                    sessionStorage.setItem(TOAST_KEY, annuler ? __('Annulé : « %s »', titreCarte(card)) : __('Rétabli : « %s »', titreCarte(card)));
                } catch (e) { /* idem */ }
                applying = true;
                select.value = entree[cle];
                appliquerStatut(select, annuler ? entree.date : '');
                return;
            }
            ecrireHistorique(h);
            if (window.showToast) window.showToast('info', annuler ? __('Rien à annuler.') : __('Rien à rétablir.'));
        }

        // Changement fait avec le sélecteur de statut de la carte : l'ancien statut est mémorisé au chargement.
        board.querySelectorAll('.livraison-carte select[name="statut"]').forEach(function (select) {
            select.setAttribute('data-statut-avant', select.value);
        });
        board.addEventListener('change', function (event) {
            var select = event.target;
            if (!select.matches || !select.matches('.livraison-carte select[name="statut"]')) return;
            enregistrer(select.closest('.livraison-carte'), select.getAttribute('data-statut-avant'), select.value);
        });

        document.addEventListener('keydown', function (event) {
            if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
            var k = (event.key || '').toLowerCase();
            var annuler = k === 'z' && !event.shiftKey;
            var retablir = (k === 'z' && event.shiftKey) || k === 'y';
            if (!annuler && !retablir) return;
            if (event.target && event.target.closest && event.target.closest('input, textarea, select, [contenteditable="true"]')) return;
            if (document.querySelector('dialog[open]')) return;
            event.preventDefault();
            if (started || applying) return;
            rejouer(annuler);
        });

        // Message de l'annulation/rétablissement qui vient de recharger la page.
        try {
            var message = sessionStorage.getItem(TOAST_KEY);
            if (message) {
                sessionStorage.removeItem(TOAST_KEY);
                setTimeout(function () { if (window.showToast) window.showToast('success', message); }, 0);
            }
        } catch (e) { /* idem */ }
    });

    // Vue planning (Tâches) : une table par phase (voir taches/index.php), chacune avec son
    // propre .table-scroll indépendant. Sans synchronisation, faire défiler l'une pour voir une
    // colonne cachée (Statut, Avancement...) désaligne visuellement ses colonnes de celles des
    // phases voisines tant qu'on ne les fait pas défiler pareil (constaté par l'utilisateur,
    // capture à l'appui) — d'où la synchronisation du défilement horizontal entre toutes les
    // tables de la vue dès que l'une d'elles défile.
    (function () {
        var scrollBoxes = [].slice.call(document.querySelectorAll('.table-planning'))
            .map(function (table) { return table.closest('.table-scroll'); })
            .filter(Boolean);
        if (scrollBoxes.length < 2) return;
        var syncing = false;
        scrollBoxes.forEach(function (scrollBox) {
            scrollBox.addEventListener('scroll', function () {
                if (syncing) return;
                syncing = true;
                scrollBoxes.forEach(function (other) {
                    if (other !== scrollBox) other.scrollLeft = scrollBox.scrollLeft;
                });
                syncing = false;
            });
        });
    })();

    // Champs mot de passe : bouton pour afficher/masquer la saisie en clair.
    // Les deux icônes (oeil / oeil barré) sont rendues côté serveur ; seule leur
    // visibilité change via l'attribut aria-pressed (voir style.css).
    document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
        var wrap = btn.closest('.password-field');
        var input = wrap ? wrap.querySelector('input') : null;
        if (!input) return;
        btn.addEventListener('click', function () {
            var shown = input.type === 'text';
            input.type = shown ? 'password' : 'text';
            btn.setAttribute('aria-pressed', String(!shown));
            btn.title = shown ? __('Afficher le mot de passe') : __('Masquer le mot de passe');
        });
    });

    // Indicateur de force du mot de passe (bloc rendu par password_strength_block()) :
    // 6 critères cochés en direct, niveau 0-4 d'après leur nombre ; sous 8 caractères, toujours « très faible ».
    document.querySelectorAll('[data-password-strength]').forEach(function (box) {
        var input = document.getElementById(box.getAttribute('data-password-strength'));
        if (!input) return;
        var labels = JSON.parse(box.getAttribute('data-labels') || '[]');
        var label = box.querySelector('.pw-strength-label');
        var idle = label.textContent;
        var tests = {
            len: function (v) { return v.length >= 8; },
            long: function (v) { return v.length >= 12; },
            lower: function (v) { return /[a-zà-ÿ]/.test(v); },
            upper: function (v) { return /[A-ZÀ-Ý]/.test(v); },
            digit: function (v) { return /[0-9]/.test(v); },
            symbol: function (v) { return /[^A-Za-z0-9À-ÿ]/.test(v); }
        };
        var update = function () {
            var v = input.value, score = 0;
            Object.keys(tests).forEach(function (k) {
                var ok = tests[k](v);
                if (ok) score++;
                box.querySelector('[data-rule="' + k + '"]').classList.toggle('ok', ok);
            });
            var level = !v ? -1 : (!tests.len(v) ? 0 : Math.min(4, Math.max(0, score - 1)));
            box.setAttribute('data-level', String(level));
            label.textContent = level < 0 ? idle : idle + ' : ' + labels[level];
        };
        input.addEventListener('input', update);
        update();
    });

    var toggle = document.getElementById('sidenav-toggle');
    var nav = document.getElementById('main-nav');
    var desktopQuery = window.matchMedia('(min-width: 900px)');

    if (toggle && nav) {
        var syncTooltip = function (expanded) {
            toggle.setAttribute('data-tooltip', expanded
                ? toggle.getAttribute('data-tooltip-expanded')
                : toggle.getAttribute('data-tooltip-collapsed'));
        };

        if (desktopQuery.matches) {
            var startsCollapsed = document.documentElement.classList.contains('sidenav-collapsed');
            toggle.setAttribute('aria-expanded', startsCollapsed ? 'false' : 'true');
            syncTooltip(!startsCollapsed);
        } else {
            toggle.setAttribute('aria-expanded', 'false');
            syncTooltip(false);
        }

        toggle.addEventListener('click', function () {
            if (desktopQuery.matches) {
                var collapsed = document.documentElement.classList.toggle('sidenav-collapsed');
                toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                syncTooltip(!collapsed);
                try { localStorage.setItem('sidenav_collapsed', collapsed ? '1' : '0'); } catch (e) {}
            } else {
                var isOpen = nav.classList.toggle('open');
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                syncTooltip(isOpen);
            }
        });

        nav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                nav.classList.remove('open');
                toggle.setAttribute('aria-expanded', 'false');
                syncTooltip(false);
            });
        });
    }

    // Sélecteur de véhicule : le <select> (caché, il garde la valeur et la navigation ci-dessous) est doublé d'une liste
    // maison qui montre la miniature de chaque véhicule — la liste native du navigateur ne peut pas afficher d'images.
    document.querySelectorAll('.vehicule-switcher-select').forEach(function (select) {
        var gabaritVan = document.getElementById('vs-van-icon');
        function miniature(photo) {
            var span = document.createElement('span');
            span.className = 'vs-thumb';
            span.setAttribute('aria-hidden', 'true');
            if (photo) {
                var img = document.createElement('img');
                img.src = photo;
                img.alt = '';
                span.appendChild(img);
            } else if (gabaritVan) {
                span.innerHTML = gabaritVan.innerHTML;
            }
            return span;
        }
        var svgChevron = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        var svgCoche = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
        var svgPlus = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>';

        var host = select.parentNode;
        var dansEntete = !!host.querySelector('.vehicule-thumb');
        var wrap = document.createElement('div');
        wrap.className = 'vs';
        host.insertBefore(wrap, select);
        wrap.appendChild(select);
        select.hidden = true;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'vs-btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('aria-label', select.getAttribute('aria-label') || '');
        var vignetteBouton = null;
        if (!dansEntete) { vignetteBouton = miniature(''); btn.appendChild(vignetteBouton); }
        var libelle = document.createElement('span');
        libelle.className = 'vs-btn-label';
        btn.appendChild(libelle);
        btn.insertAdjacentHTML('beforeend', svgChevron);

        var menu = document.createElement('ul');
        menu.className = 'vs-menu';
        menu.setAttribute('role', 'listbox');
        menu.tabIndex = -1;
        menu.hidden = true;
        var items = Array.prototype.map.call(select.options, function (option, i) {
            var li = document.createElement('li');
            var ajout = option.value === 'nouveau';
            li.className = 'vs-option' + (ajout ? ' vs-option-ajout' : '');
            li.setAttribute('role', 'option');
            li.id = 'vs-' + Math.random().toString(36).slice(2, 7) + '-' + i;
            if (ajout) {
                var rond = document.createElement('span');
                rond.className = 'vs-thumb';
                rond.setAttribute('aria-hidden', 'true');
                rond.innerHTML = svgPlus;
                li.appendChild(rond);
            } else {
                li.appendChild(miniature(option.getAttribute('data-photo')));
            }
            var texte = document.createElement('span');
            texte.className = 'vs-option-libelle';
            texte.textContent = ajout ? option.textContent.replace(/^\s*\+\s*/, '') : option.textContent;
            li.appendChild(texte);
            menu.appendChild(li);
            return li;
        });
        wrap.appendChild(btn);
        wrap.appendChild(menu);

        var actif = -1;
        function sync() {
            var courant = select.selectedIndex;
            var option = select.options[courant];
            libelle.textContent = option ? option.textContent : '';
            if (vignetteBouton && option) {
                var neuve = miniature(option.getAttribute('data-photo'));
                vignetteBouton.replaceWith(neuve);
                vignetteBouton = neuve;
            }
            items.forEach(function (li, i) {
                var estCourant = i === courant;
                li.setAttribute('aria-selected', estCourant ? 'true' : 'false');
                var coche = li.querySelector(':scope > .icon');
                if (estCourant && !coche) li.insertAdjacentHTML('beforeend', svgCoche);
                if (!estCourant && coche) coche.remove();
            });
        }
        function activer(i) {
            actif = Math.max(0, Math.min(items.length - 1, i));
            items.forEach(function (li, k) { li.classList.toggle('is-actif', k === actif); });
            menu.setAttribute('aria-activedescendant', items[actif].id);
            items[actif].scrollIntoView({ block: 'nearest' });
        }
        function ouvrir() {
            if (!menu.hidden) return;
            menu.hidden = false;
            btn.setAttribute('aria-expanded', 'true');
            activer(Math.max(0, select.selectedIndex));
            menu.focus({ preventScroll: true });
        }
        function fermer(rendreLeFocus) {
            if (menu.hidden) return;
            menu.hidden = true;
            btn.setAttribute('aria-expanded', 'false');
            if (rendreLeFocus) btn.focus({ preventScroll: true });
        }
        function choisir(i) {
            if (!select.options[i]) return;
            var change = select.selectedIndex !== i;
            select.selectedIndex = i;
            sync();
            fermer(true);
            if (change || select.options[i].value === 'nouveau') select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        btn.addEventListener('click', function () { if (menu.hidden) ouvrir(); else fermer(true); });
        btn.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); ouvrir(); }
        });
        menu.addEventListener('click', function (event) {
            var li = event.target.closest ? event.target.closest('.vs-option') : null;
            if (li) choisir(items.indexOf(li));
        });
        menu.addEventListener('mousemove', function (event) {
            var li = event.target.closest ? event.target.closest('.vs-option') : null;
            if (li) activer(items.indexOf(li));
        });
        menu.addEventListener('keydown', function (event) {
            var k = event.key;
            if (k === 'ArrowDown') { event.preventDefault(); activer(actif + 1); }
            else if (k === 'ArrowUp') { event.preventDefault(); activer(actif - 1); }
            else if (k === 'Home') { event.preventDefault(); activer(0); }
            else if (k === 'End') { event.preventDefault(); activer(items.length - 1); }
            else if (k === 'Enter' || k === ' ') { event.preventDefault(); choisir(actif); }
            else if (k === 'Escape') { event.preventDefault(); event.stopPropagation(); fermer(true); }
            else if (k === 'Tab') { fermer(false); }
        });
        document.addEventListener('click', function (event) { if (!wrap.contains(event.target)) fermer(false); });
        sync();
    });

    document.querySelectorAll('.vehicule-switcher-select').forEach(function (vehiculeSwitcher) {
        vehiculeSwitcher.addEventListener('change', function () {
            var value = vehiculeSwitcher.value;
            var base = window.APP_BASE || '';
            window.location.href = value === 'nouveau' ? base + '/vehicule/nouveau' : base + '/vehicule/activer/' + encodeURIComponent(value);
        });
    });

    var burgerToggle = document.getElementById('burger-toggle');
    var sidenavClose = document.getElementById('sidenav-close');
    var sidenavBackdrop = document.getElementById('sidenav-backdrop');
    if (burgerToggle && nav) {
        var setDrawerOpen = function (isOpen) {
            nav.classList.toggle('open', isOpen);
            if (sidenavBackdrop) sidenavBackdrop.classList.toggle('open', isOpen);
            burgerToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        };

        burgerToggle.addEventListener('click', function () {
            setDrawerOpen(!nav.classList.contains('open'));
        });
        document.querySelectorAll('[data-open-drawer]').forEach(function (btn) {
            btn.addEventListener('click', function () { setDrawerOpen(true); });
        });
        if (sidenavClose) {
            sidenavClose.addEventListener('click', function () { setDrawerOpen(false); });
        }
        if (sidenavBackdrop) {
            sidenavBackdrop.addEventListener('click', function () { setDrawerOpen(false); });
        }
        nav.querySelectorAll('a, .sidenav-account-button').forEach(function (el) {
            el.addEventListener('click', function () { setDrawerOpen(false); });
        });
    }

    // Onglets (ex. page Paramètres) : activation via le hash de l'URL, sans rechargement.
    // Paramètres, et page Véhicule : ses onglets sont recopiés dans l'en-tête sur grand écran (voir layout.php), les deux jeux de liens restent synchronisés.
    var tabLinks = document.querySelectorAll('.settings-tabs [data-tab], .topbar-tabs [data-tab], .tabs[data-topbar] [data-tab]');
    var tabPanels = document.querySelectorAll('[data-tab-panel]');
    if (tabLinks.length && tabPanels.length) {
        var activateTab = function (name) {
            tabLinks.forEach(function (l) { l.classList.toggle('active', l.getAttribute('data-tab') === name); });
            tabPanels.forEach(function (p) { p.style.display = (p.getAttribute('data-tab-panel') === name) ? '' : 'none'; });
        };
        tabLinks.forEach(function (link) {
            link.addEventListener('click', function (event) {
                event.preventDefault();
                var name = link.getAttribute('data-tab');
                activateTab(name);
                history.replaceState(null, '', '#' + name);
            });
        });
        var ouvrirOngletDuHash = function () {
            var wanted = location.hash ? location.hash.slice(1) : '';
            var exists = Array.prototype.some.call(tabPanels, function (p) { return p.getAttribute('data-tab-panel') === wanted; });
            activateTab(exists ? wanted : tabLinks[0].getAttribute('data-tab'));
        };
        ouvrirOngletDuHash();
        // Sous-menu du bouton « Paramètres » (barre du haut) : sur la page déjà ouverte, il ne fait que changer le hash.
        window.addEventListener('hashchange', ouvrirOngletDuHash);
    }

    // Personnalisation des couleurs (Paramètres) : un aperçu en direct par palette (claire et
    // sombre, chacun toujours fidèle à ses propres champs, indépendamment du thème réellement
    // actif) avant d'enregistrer, et bascule thème clair/sombre du site (case à cocher, jamais
    // envoyée avec le formulaire puisqu'elle n'a pas d'attribut name — elle ne fait que poser
    // data-theme sur <html>, mémorisé pour les prochaines visites, voir le script inline en tête
    // de layout.php). Les variables de chaque bloc d'aperçu sont posées uniquement sur ce bloc
    // (pas sur <html>) pour ne jamais changer le style du reste de la page tant que rien n'est
    // enregistré ; les couleurs extrapolées (survol des boutons, lignes de tableau, bordures)
    // sont recalculées ici en JS pour rester en phase avec ce que fait theme_colors() côté serveur.
    (function () {
        var previewCards = document.querySelectorAll('.theme-preview-card');
        var themeInputs = document.querySelectorAll('[data-theme-preview]');
        var themeToggle = document.querySelector('[data-theme-toggle]');
        if (!previewCards.length && !themeToggle) return;

        function hexToRgb(hex) {
            hex = hex.replace('#', '');
            return [parseInt(hex.substr(0, 2), 16), parseInt(hex.substr(2, 2), 16), parseInt(hex.substr(4, 2), 16)];
        }
        function rgbToHex(r, g, b) {
            return '#' + [r, g, b].map(function (v) {
                return Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0');
            }).join('');
        }
        function hexDarken(hex, amount) {
            var rgb = hexToRgb(hex);
            return rgbToHex(rgb[0] * (1 - amount), rgb[1] * (1 - amount), rgb[2] * (1 - amount));
        }
        function hexLighten(hex, amount) {
            var rgb = hexToRgb(hex);
            return rgbToHex(rgb[0] + (255 - rgb[0]) * amount, rgb[1] + (255 - rgb[1]) * amount, rgb[2] + (255 - rgb[2]) * amount);
        }
        // Couleur principale du thème sombre déduite de celle du thème clair : même teinte, saturation +10 points
        // (100 % au plus, inchangée pour un gris), luminosité ramenée entre 81 % et 90 % — pour rester en phase
        // avec hex_dark_variant() côté serveur.
        function hexDarkVariant(hex) {
            var rgb = hexToRgb(hex);
            var r = rgb[0] / 255, g = rgb[1] / 255, b = rgb[2] / 255;
            var max = Math.max(r, g, b), min = Math.min(r, g, b);
            var l = (max + min) / 2, h, s;
            if (max === min) {
                h = 0; s = 0;
            } else {
                var d = max - min;
                s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
                if (max === r) h = (g - b) / d + (g < b ? 6 : 0);
                else if (max === g) h = (b - r) / d + 2;
                else h = (r - g) / d + 4;
                h /= 6;
            }
            s = s < 0.05 ? s : Math.min(1, s + 0.10);
            l = Math.max(0.81, Math.min(0.90, l));
            var rr, gg, bb;
            if (s === 0) {
                rr = gg = bb = l;
            } else {
                var q = l < 0.5 ? l * (1 + s) : l + s - l * s;
                var p = 2 * l - q;
                var hue2rgb = function (p, q, t) {
                    if (t < 0) t += 1;
                    if (t > 1) t -= 1;
                    if (t < 1 / 6) return p + (q - p) * 6 * t;
                    if (t < 1 / 2) return q;
                    if (t < 2 / 3) return p + (q - p) * (2 / 3 - t) * 6;
                    return p;
                };
                rr = hue2rgb(p, q, h + 1 / 3);
                gg = hue2rgb(p, q, h);
                bb = hue2rgb(p, q, h - 1 / 3);
            }
            return rgbToHex(rr * 255, gg * 255, bb * 255);
        }
        // Couleur de texte lisible (blanc ou sombre) : celle des deux qui offre le meilleur
        // ratio de contraste WCAG contre hex — pour rester en phase avec readable_text_color()
        // côté serveur.
        function readableTextColor(hex) {
            var white = '#ffffff', dark = '#181918';
            return hexContrastRatio(hex, white) >= hexContrastRatio(hex, dark) ? white : dark;
        }
        function hexRelativeLuminance(hex) {
            var rgb = hexToRgb(hex);
            var channel = function (c) {
                c /= 255;
                return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
            };
            return 0.2126 * channel(rgb[0]) + 0.7152 * channel(rgb[1]) + 0.0722 * channel(rgb[2]);
        }
        function hexContrastRatio(hexA, hexB) {
            var lA = hexRelativeLuminance(hexA);
            var lB = hexRelativeLuminance(hexB);
            var lighter = Math.max(lA, lB);
            var darker = Math.min(lA, lB);
            return (lighter + 0.05) / (darker + 0.05);
        }
        // Variante de hex garantie lisible EN TEXTE sur la surface de référence du thème (claire
        // ou sombre), par ratio de contraste WCAG (pas une simple luminosité perçue) — pour rester
        // en phase avec readable_accent_color() côté serveur.
        function readableAccentColor(hex, onLightSurface) {
            var reference = onLightSurface ? '#ffffff' : '#17181a';
            var target = 4.0;
            if (hexContrastRatio(hex, reference) >= target) return hex;
            var best = hex;
            for (var i = 1; i <= 20; i++) {
                var amount = i * 0.05;
                best = onLightSurface ? hexDarken(hex, amount) : hexLighten(hex, amount);
                if (hexContrastRatio(best, reference) >= target) break;
            }
            return best;
        }

        // Constantes non personnalisables (voir assets/style.css :root / :root[data-theme="dark"]) :
        // posées explicitement sur chaque bloc d'aperçu pour qu'il reste fidèle à SON thème,
        // indépendamment du thème réellement actif sur le reste de la page (sinon --surface/
        // --text/--text-muted, non fixés par ailleurs, seraient hérités du data-theme courant).
        var FIXED_NEUTRALS = {
            light: { surface: '#ffffff', text: '#181918', textMuted: '#707070' },
            dark: { surface: '#202226', text: '#ececea', textMuted: '#9a9da3' },
        };

        // Reflète la valeur de chaque sélecteur de couleur dans son champ hexadécimal jumeau
        // (sauf celui en cours de saisie, pour ne pas écraser ce que l'utilisateur est en train
        // de taper) — appelé après tout changement de couleur, y compris programmatique (liaison
        // clair/sombre ci-dessous).
        function syncHexInputs() {
            document.querySelectorAll('.color-field').forEach(function (wrap) {
                var colorInput = wrap.querySelector('input[type="color"]');
                var hexInput = wrap.querySelector('.color-hex-input');
                if (colorInput && hexInput && document.activeElement !== hexInput) {
                    hexInput.value = colorInput.value;
                }
            });
        }

        function applyPreview() {
            syncHexInputs();
            previewCards.forEach(function (card) {
                var mode = card.getAttribute('data-preview-mode') === 'dark' ? 'dark' : 'light';
                var primary = document.querySelector('[data-theme-preview="--primary"][data-preview-mode="' + mode + '"]');
                var bg = document.querySelector('[data-theme-preview="--bg"][data-preview-mode="' + mode + '"]');
                var neutrals = FIXED_NEUTRALS[mode];
                card.style.setProperty('--surface', neutrals.surface);
                card.style.setProperty('--text', neutrals.text);
                card.style.setProperty('--text-muted', neutrals.textMuted);
                if (primary) {
                    card.style.setProperty('--primary', primary.value);
                    card.style.setProperty('--primary-dark', hexDarken(primary.value, .25));
                    card.style.setProperty('--primary-text', readableTextColor(primary.value));
                    card.style.setProperty('--primary-accent', readableAccentColor(primary.value, mode === 'light'));
                }
                if (bg) {
                    card.style.setProperty('--bg', bg.value);
                    card.style.setProperty('--table-stripe', mode === 'dark' ? hexLighten(bg.value, .06) : hexLighten(bg.value, .5));
                    card.style.setProperty('--border', mode === 'dark' ? hexLighten(bg.value, .12) : hexDarken(bg.value, .08));
                }
            });
        }

        themeInputs.forEach(function (input) {
            input.addEventListener('input', applyPreview);
        });

        // Champ hexadécimal jumeau de chaque sélecteur de couleur : toute saisie valide (#rrggbb)
        // met à jour le sélecteur et déclenche son événement input, pour rester sur le même
        // circuit que si l'utilisateur avait choisi la couleur directement (aperçu, liaison
        // clair/sombre…).
        document.querySelectorAll('.color-field').forEach(function (wrap) {
            var colorInput = wrap.querySelector('input[type="color"]');
            var hexInput = wrap.querySelector('.color-hex-input');
            if (!colorInput || !hexInput) return;
            colorInput.addEventListener('input', function () {
                if (document.activeElement !== hexInput) hexInput.value = colorInput.value;
            });
            hexInput.addEventListener('input', function () {
                var v = hexInput.value.trim();
                if (/^#[0-9a-fA-F]{6}$/.test(v)) {
                    colorInput.value = v;
                    colorInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
            hexInput.addEventListener('blur', function () {
                hexInput.value = colorInput.value;
            });
        });

        // Couleur principale du thème sombre : déduite automatiquement de celle du thème clair (même règle que
        // hex_dark_variant() côté serveur) tant que l'utilisateur ne l'a pas modifiée à la main ; une fois
        // modifiée, elle devient indépendante.
        var lightPrimaryInput = document.getElementById('couleur_primaire');
        var darkPrimaryInput = document.getElementById('couleur_primaire_dark');
        if (lightPrimaryInput && darkPrimaryInput) {
            var darkPrimaryManuallyEdited = false;
            lightPrimaryInput.addEventListener('input', function () {
                if (!darkPrimaryManuallyEdited) {
                    darkPrimaryInput.value = hexDarkVariant(lightPrimaryInput.value);
                    applyPreview();
                }
            });
            darkPrimaryInput.addEventListener('input', function () {
                darkPrimaryManuallyEdited = true;
            });
        }

        // Annuler / rétablir (Ctrl+Z, Ctrl+Maj+Z ou Ctrl+Y) les changements de couleurs. Un état = les
        // valeurs des sélecteurs + le lien clair/sombre de la couleur principale (qui dérive l'une de
        // l'autre tant que les deux n'ont pas été modifiées à la main). Une série de modifications
        // rapprochées (glisser dans le sélecteur, taper un code hexadécimal) ne forme qu'une étape :
        // elle se termine au « change » du sélecteur ou après une courte pause. Le Ctrl+Z natif des
        // champs hexadécimaux est remplacé par celui-ci, qui couvre aussi les sélecteurs.
        (function () {
            var champs = Array.prototype.slice.call(themeInputs);
            if (!champs.length) return;
            var annulables = [];
            var retablissables = [];
            var courant = instantane();
            var enCours = false;
            var minuteur = null;

            function instantane() {
                return {
                    valeurs: champs.map(function (c) { return c.value; }),
                    liens: typeof darkPrimaryManuallyEdited !== 'undefined' ? { dark: darkPrimaryManuallyEdited } : null,
                };
            }
            function terminer() {
                clearTimeout(minuteur);
                if (!enCours) return;
                enCours = false;
                courant = instantane();
            }
            champs.forEach(function (champ) {
                champ.addEventListener('input', function () {
                    if (!enCours) {
                        enCours = true;
                        annulables.push(courant);
                        if (annulables.length > 100) annulables.shift();
                        retablissables.length = 0;
                    }
                    clearTimeout(minuteur);
                    minuteur = setTimeout(terminer, 700);
                });
                champ.addEventListener('change', terminer);
            });

            function appliquer(etat) {
                champs.forEach(function (c, i) { c.value = etat.valeurs[i]; });
                if (etat.liens && typeof darkPrimaryManuallyEdited !== 'undefined') {
                    darkPrimaryManuallyEdited = etat.liens.dark;
                }
                courant = etat;
                applyPreview();
            }
            function rejouer(depuis, vers, verbe) {
                terminer();
                var etat = depuis.pop();
                if (!etat) {
                    if (window.showToast) window.showToast('info', verbe === 'Annulé' ? __('Rien à annuler.') : __('Rien à rétablir.'));
                    return;
                }
                vers.push(instantane());
                appliquer(etat);
                if (window.showToast) window.showToast('success', verbe === 'Annulé' ? __('Annulé : couleurs') : __('Rétabli : couleurs'));
            }

            document.addEventListener('keydown', function (event) {
                if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
                var k = (event.key || '').toLowerCase();
                var annuler = k === 'z' && !event.shiftKey;
                var retablir = (k === 'z' && event.shiftKey) || k === 'y';
                if (!annuler && !retablir) return;
                var panneau = champs[0].closest('[data-tab-panel]') || document;
                if (panneau.offsetParent === null) return;
                var cible = event.target;
                if (cible && cible.closest && cible.closest('input, textarea, select, [contenteditable="true"]') && !cible.closest('.color-field')) return;
                if (document.querySelector('dialog[open]')) return;
                event.preventDefault();
                if (annuler) rejouer(annulables, retablissables, 'Annulé');
                else rejouer(retablissables, annulables, 'Rétabli');
            });
        })();

        if (themeToggle) {
            if (themeToggle.matches('input[type="checkbox"]')) {
                themeToggle.checked = document.documentElement.getAttribute('data-theme') === 'dark';
            }
            themeToggle.addEventListener('change', function () {
                var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                try { localStorage.setItem('theme', next); } catch (e) {}
            });
        }

        applyPreview();
    })();

    // Confirmation avant une action (suppression, déconnexion, mise à jour…) : une fenêtre à l'image du site, à la place du window.confirm()
    // du navigateur. Les messages qui commencent par « Supprimer » prennent le bouton rouge et la corbeille ; les autres, le bouton violet.
    var confirmDialog = null;
    function demanderConfirmation(message, surOk) {
        var danger = /^\s*(supprimer|delete|remove|retirer)/i.test(message);
        if (!confirmDialog) {
            confirmDialog = document.createElement('dialog');
            confirmDialog.className = 'popover dlg-confirm';
            confirmDialog.innerHTML =
                '<div class="dlg-confirm-corps"><span class="dlg-icone"></span><p class="dlg-confirm-message"></p>' +
                '<div class="dlg-actions"><button type="button" class="btn" data-dlg-annuler></button><button type="button" class="btn dlg-confirm-ok" data-dlg-ok></button></div></div>';
            document.body.appendChild(confirmDialog);
            var appuiSurFond = false;
            confirmDialog.addEventListener('mousedown', function (event) { appuiSurFond = event.target === confirmDialog; });
            confirmDialog.addEventListener('click', function (event) { if (event.target === confirmDialog && appuiSurFond) confirmDialog.close(); appuiSurFond = false; });
            confirmDialog.querySelector('[data-dlg-annuler]').addEventListener('click', function () { confirmDialog.close(); });
            confirmDialog.querySelector('[data-dlg-ok]').addEventListener('click', function () {
                var rappel = confirmDialog.__surOk;
                confirmDialog.close();
                if (rappel) rappel();
            });
        }
        var iconeCorbeille = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>';
        var iconeQuestion = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>';
        confirmDialog.classList.toggle('is-danger', danger);
        confirmDialog.querySelector('.dlg-icone').innerHTML = danger ? iconeCorbeille : iconeQuestion;
        confirmDialog.querySelector('.dlg-confirm-message').textContent = message;
        confirmDialog.querySelector('[data-dlg-annuler]').textContent = __('Annuler');
        confirmDialog.querySelector('[data-dlg-ok]').textContent = danger ? __('Supprimer') : __('Confirmer');
        confirmDialog.__surOk = surOk;
        confirmDialog.showModal();
        confirmDialog.querySelector('[data-dlg-annuler]').focus();
    }

    window.demanderConfirmation = demanderConfirmation;

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.__confirme) {
                form.__confirme = false;
                return;
            }
            event.preventDefault();
            var declencheur = event.submitter || null;
            demanderConfirmation(form.getAttribute('data-confirm'), function () {
                form.__confirme = true;
                if (typeof form.requestSubmit === 'function') form.requestSubmit(declencheur); else form.submit();
            });
        });
    });

    // Formulaire long (rechargement du van d'exemple…) : une fois réellement envoyé (après la confirmation éventuelle), un voile avec un
    // indicateur de chargement bloque la page et le bouton se désactive jusqu'à ce que la page suivante s'affiche.
    document.querySelectorAll('form[data-chargement]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) return;
            var voile = document.createElement('div');
            voile.className = 'voile-chargement';
            voile.setAttribute('role', 'status');
            voile.innerHTML = '<div class="voile-chargement-boite"><span class="voile-spinner" aria-hidden="true"></span><span></span></div>';
            voile.querySelector('span:last-child').textContent = form.getAttribute('data-chargement');
            document.body.appendChild(voile);
            setTimeout(function () {
                form.querySelectorAll('button').forEach(function (b) { b.disabled = true; });
            }, 0);
        });
    });

    // Remplissage visuel des curseurs (input range) jusqu'à la position du curseur : voir la piste
    // en pilule dans assets/style.css, qui lit la variable --range-progress posée ici. Calculé après
    // DOMContentLoaded (et non immédiatement, contrairement au reste de ce fichier) : sur Outils,
    // les curseurs sont restaurés depuis localStorage par assets/outils.js, chargé en <script defer>
    // donc exécuté après ce fichier-ci mais avant DOMContentLoaded -- un calcul immédiat verrait
    // encore la valeur par défaut du curseur (avant restauration), pas celle restaurée.
    document.addEventListener('DOMContentLoaded', function () {
        function updateRangeProgress(range) {
            var min = parseFloat(range.min) || 0;
            var max = parseFloat(range.max);
            if (!isFinite(max)) max = 100;
            var val = parseFloat(range.value);
            var pct = max > min ? Math.min(100, Math.max(0, (val - min) / (max - min) * 100)) : 0;
            range.style.setProperty('--range-progress', pct + '%');
        }
        document.querySelectorAll('input[type="range"]').forEach(updateRangeProgress);
        document.addEventListener('input', function (event) {
            if (event.target.matches && event.target.matches('input[type="range"]')) {
                updateRangeProgress(event.target);
            }
        });
    });

    // Synchronise les curseurs "% terminé" avec leur valeur affichée.
    document.querySelectorAll('input[type="range"][data-pct-output]').forEach(function (range) {
        var output = document.getElementById(range.getAttribute('data-pct-output'));
        if (!output) return;
        var sync = function () { output.textContent = __('%d %%', range.value); };
        range.addEventListener('input', sync);
        sync();
    });

    // Statut <-> % terminé (tâches) : bouger le curseur bascule automatiquement le statut
    // (« Non commencé » à 0 %, « En cours » entre les deux, « Terminé » à 100 %), et choisir
    // « Non commencé »/« Terminé » recale le curseur à 0/100 % — un seul formulaire à la fois
    // est concerné par ce couplage (le champ pct_termine n'existe que sur les formulaires de
    // tâche, jamais sur ceux de phase/pièce/etc.).
    document.querySelectorAll('form').forEach(function (form) {
        var statutSelect = form.querySelector('select[name="statut"]');
        var pctInput = form.querySelector('input[name="pct_termine"]');
        if (!statutSelect || !pctInput) return;

        pctInput.addEventListener('input', function () {
            var pct = parseInt(pctInput.value, 10);
            if (pct === 100) {
                selectByKey(statutSelect, 'done');
            } else if (pct === 0) {
                selectByKey(statutSelect, 'not_started');
            } else {
                selectByKey(statutSelect, 'in_progress');
            }
        });

        statutSelect.addEventListener('change', function () {
            var pct = parseInt(pctInput.value, 10);
            var wanted = I18N.vocab.is(statutSelect.value, 'done') ? 100 : (I18N.vocab.is(statutSelect.value, 'not_started') ? 0 : null);
            if (wanted !== null && pct !== wanted) {
                pctInput.value = wanted;
                pctInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });

    // Formulaire de tâche (views/taches/_form.php) : les pastilles statut/priorité pilotent les <select> cachés
    // (qui restent la source de vérité : envoi du formulaire, couplage statut ↔ % ci-dessus), la couleur du
    // statut teinte le formulaire, et sous la période s'affichent la durée et le délai avant l'échéance.
    document.querySelectorAll('form[data-tache-form]').forEach(function (form) {
        var statutSelect = form.querySelector('select[name="statut"]');
        var pctInput = form.querySelector('input[name="pct_termine"]');
        var start = form.querySelector('[data-range-start]');
        var end = form.querySelector('[data-range-end]');
        var delai = form.querySelector('[data-tf-delai]');

        function syncChips() {
            form.querySelectorAll('[data-tf-chips]').forEach(function (group) {
                var nom = group.getAttribute('data-tf-chips');
                var select = form.querySelector('select[name="' + nom + '"]');
                if (!select) return;
                group.querySelectorAll('.chip-pick').forEach(function (chip) {
                    var actif = chip.getAttribute('data-tf-valeur') === select.value;
                    chip.setAttribute('aria-pressed', actif ? 'true' : 'false');
                    if (actif && nom === 'statut' && chip.getAttribute('data-tf-couleur')) {
                        form.style.setProperty('--statut-couleur', chip.getAttribute('data-tf-couleur'));
                    }
                });
            });
            majDelai();
        }

        function lireDate(valeur) {
            var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(valeur || '');
            return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
        }
        function majDelai() {
            if (!delai || !start || !end) return;
            var debut = lireDate(start.value);
            var fin = lireDate(end.value);
            var morceaux = [];
            delai.className = 'form-delay';
            if (debut && fin && fin >= debut) {
                var n = Math.round((fin - debut) / 86400000) + 1;
                morceaux.push(_n('Durée : %d jour', 'Durée : %d jours', n));
            }
            if (fin && !(statutSelect && (I18N.vocab.is(statutSelect.value, 'done') || I18N.vocab.is(statutSelect.value, 'delivered')))) {
                var auj = new Date();
                auj = new Date(auj.getFullYear(), auj.getMonth(), auj.getDate());
                var j = Math.round((fin - auj) / 86400000);
                morceaux.push(j < 0 ? _n('En retard de %d j', 'En retard de %d j', -j)
                    : (j === 0 ? __("Aujourd'hui") : (j === 1 ? __('Demain') : _n('Dans %d j', 'Dans %d j', j))));
                if (j < 0) delai.classList.add('is-late');
                else if (j <= 2) delai.classList.add('is-soon');
            }
            delai.textContent = '';
            morceaux.forEach(function (texte) {
                var span = document.createElement('span');
                span.textContent = texte;
                delai.appendChild(span);
            });
        }

        form.addEventListener('click', function (event) {
            var chip = event.target.closest ? event.target.closest('.chip-pick') : null;
            var groupe = chip && chip.closest('[data-tf-chips]');
            var select = groupe && form.querySelector('select[name="' + groupe.getAttribute('data-tf-chips') + '"]');
            if (!select) return;
            select.value = chip.getAttribute('data-tf-valeur');
            select.dispatchEvent(new Event('change', { bubbles: true }));
            syncChips();
        });
        // Le curseur recale le statut en silence (couplage ci-dessus) : on rafraîchit les pastilles après lui.
        if (pctInput) pctInput.addEventListener('input', syncChips);
        if (statutSelect) statutSelect.addEventListener('change', syncChips);
        // Un <select> rempli en JS (ex. catégorie d'un signet) recale aussi ses pastilles.
        form.querySelectorAll('[data-tf-chips]').forEach(function (groupe) {
            var cible = form.querySelector('select[name="' + groupe.getAttribute('data-tf-chips') + '"]');
            if (cible && cible !== statutSelect) cible.addEventListener('change', syncChips);
        });
        [start, end].forEach(function (champ) { if (champ) { champ.addEventListener('change', majDelai); champ.addEventListener('input', majDelai); } });
        form.addEventListener('reset', function () { setTimeout(syncChips, 0); });
        // Ctrl/Cmd + Entrée enregistre sans quitter le clavier.
        form.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
                event.preventDefault();
                form.requestSubmit();
            }
        });
        syncChips();
    });

    // Listes déroulantes du formulaire de tâche (Phase, Poste) : le <select> natif ouvre sa liste au-dessus du champ
    // dès que la place manque en bas de l'écran. Ce remplaçant s'ouvre toujours vers le bas, dans la fenêtre (qui défile
    // si besoin) ; le <select> reste la source de vérité (valeur envoyée, remplie en JS par la frise du Gantt).
    document.querySelectorAll('form[data-tache-form] .form-panel select:not([hidden])').forEach(function (select) {
        if (select.closest('[data-autocomplete-field]')) return; // déjà remplacé par le champ de recherche (initAutocompleteField)
        var wrap = document.createElement('div');
        wrap.className = 'drop';
        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);
        select.hidden = true;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'drop-btn';
        btn.setAttribute('aria-haspopup', 'listbox');
        btn.setAttribute('aria-expanded', 'false');
        if (select.id) btn.setAttribute('aria-labelledby', '');
        var valeur = document.createElement('span');
        valeur.className = 'drop-value';
        btn.appendChild(valeur);
        btn.insertAdjacentHTML('beforeend', '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>');
        var libelle = select.id ? document.querySelector('label[for="' + select.id + '"]') : null;
        if (libelle) {
            if (!libelle.id) libelle.id = select.id + '-etiquette';
            btn.setAttribute('aria-labelledby', libelle.id);
        } else {
            btn.removeAttribute('aria-labelledby');
        }

        var menu = document.createElement('ul');
        menu.className = 'drop-menu';
        menu.setAttribute('role', 'listbox');
        menu.tabIndex = -1;
        var coche = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
        var items = Array.prototype.map.call(select.options, function (option, i) {
            var li = document.createElement('li');
            li.className = 'drop-option' + (option.value === '' ? ' is-vide' : '');
            li.setAttribute('role', 'option');
            li.setAttribute('data-valeur', option.value);
            li.id = (select.id || 'tf-select') + '-option-' + i;
            li.textContent = option.textContent;
            menu.appendChild(li);
            return li;
        });
        wrap.appendChild(btn);
        wrap.appendChild(menu);

        var actif = -1;
        function sync() {
            var courant = select.selectedIndex;
            var option = select.options[courant];
            valeur.textContent = option ? option.textContent : '';
            valeur.classList.toggle('is-vide', !option || option.value === '');
            items.forEach(function (li, i) {
                li.setAttribute('aria-selected', i === courant ? 'true' : 'false');
                var existante = li.querySelector('.icon');
                if (i === courant && !existante) li.insertAdjacentHTML('beforeend', coche);
                if (i !== courant && existante) existante.remove();
            });
        }
        function activer(i) {
            if (!items.length) return;
            actif = Math.max(0, Math.min(items.length - 1, i));
            items.forEach(function (li, k) { li.classList.toggle('is-actif', k === actif); });
            menu.setAttribute('aria-activedescendant', items[actif].id);
            items[actif].scrollIntoView({ block: 'nearest' });
        }
        // La liste est en position fixe (comme le calendrier des périodes et la recherche de tâche) pour
        // pouvoir dépasser de la fenêtre au lieu d'être rognée par son défilement : elle s'ouvre vers le bas,
        // et seulement vers le haut quand l'écran n'a pas la place en dessous.
        function placer() {
            var r = btn.getBoundingClientRect();
            var dessous = window.innerHeight - r.bottom - 12;
            var dessus = r.top - 12;
            var voulu = Math.min(240, menu.scrollHeight + 2);
            var versHaut = dessous < voulu && dessus > dessous;
            menu.style.position = 'fixed';
            menu.style.left = r.left + 'px';
            menu.style.width = r.width + 'px';
            menu.style.minWidth = r.width + 'px';
            menu.style.maxHeight = Math.max(96, Math.min(240, versHaut ? dessus : dessous)) + 'px';
            menu.style.top = (versHaut ? Math.max(8, r.top - 4 - menu.offsetHeight) : r.bottom + 4) + 'px';
        }
        function ouvrir() {
            if (menu.classList.contains('open')) return;
            menu.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
            placer();
            window.addEventListener('resize', placer);
            document.addEventListener('scroll', placer, true);
            activer(select.selectedIndex);
            menu.focus({ preventScroll: true });
        }
        function fermer(rendreLeFocus) {
            if (!menu.classList.contains('open')) return;
            menu.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
            if (rendreLeFocus) btn.focus({ preventScroll: true });
        }
        function choisir(i) {
            var option = select.options[i];
            if (!option) return;
            var change = select.selectedIndex !== i;
            select.selectedIndex = i;
            sync();
            fermer(true);
            if (change) select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        btn.addEventListener('click', function () { if (!menu.classList.contains('open')) ouvrir(); else fermer(true); });
        btn.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); ouvrir(); }
        });
        menu.addEventListener('click', function (event) {
            var li = event.target.closest ? event.target.closest('.drop-option') : null;
            if (li) choisir(items.indexOf(li));
        });
        menu.addEventListener('mousemove', function (event) {
            var li = event.target.closest ? event.target.closest('.drop-option') : null;
            if (li) activer(items.indexOf(li));
        });
        menu.addEventListener('keydown', function (event) {
            var k = event.key;
            if (k === 'ArrowDown') { event.preventDefault(); activer(actif + 1); }
            else if (k === 'ArrowUp') { event.preventDefault(); activer(actif - 1); }
            else if (k === 'Home') { event.preventDefault(); activer(0); }
            else if (k === 'End') { event.preventDefault(); activer(items.length - 1); }
            else if (k === 'Enter' || k === ' ') { event.preventDefault(); choisir(actif); }
            else if (k === 'Escape') { event.preventDefault(); event.stopPropagation(); fermer(true); }
            else if (k === 'Tab') { fermer(false); }
            else if (k.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                var lettre = k.toLowerCase();
                for (var n = 1; n <= items.length; n++) {
                    var i = (actif + n) % items.length;
                    if (items[i].textContent.trim().toLowerCase().indexOf(lettre) === 0) { activer(i); break; }
                }
            }
        });
        document.addEventListener('click', function (event) { if (!wrap.contains(event.target)) fermer(false); });
        select.addEventListener('change', sync);
        select.form.addEventListener('reset', function () { setTimeout(sync, 0); });
        sync();
    });

    // Payé ? (pièces) : cocher le bouton reprend le coût prévu comme coût réel si celui-ci est
    // resté vide — l'utilisateur a rarement payé "rien", il n'a juste pas encore pris le temps de
    // saisir le montant exact ; ne touche jamais à une valeur déjà renseignée.
    document.querySelectorAll('form').forEach(function (form) {
        var payeInput = form.querySelector('input[name="paye"]');
        var reelInput = form.querySelector('input[name="cout_unit_reel"]');
        var prevuInput = form.querySelector('input[name="cout_unit_prevu"]');
        if (!payeInput || !reelInput || !prevuInput) return;

        payeInput.addEventListener('change', function () {
            if (payeInput.checked && !reelInput.value.trim()) {
                reelInput.value = prevuInput.value;
            }
        });
    });

    // Décodage local du VIN (pays / constructeur) — fiche véhicule.
    var vinInput = document.getElementById('numero_chassis');
    var vinHint = document.getElementById('vin-hint');
    var marqueInput = document.getElementById('marque');
    if (vinInput && vinHint) {
        var vinTimer = null;
        var defaultHint = vinHint.textContent;
        vinInput.addEventListener('input', function () {
            vinInput.value = vinInput.value.toUpperCase();
            clearTimeout(vinTimer);
            var vin = vinInput.value.trim();
            if (vin.length < 3) {
                vinHint.textContent = defaultHint;
                return;
            }
            vinTimer = setTimeout(function () {
                fetch((window.APP_BASE || '') + '/vehicule/decoder-vin?vin=' + encodeURIComponent(vin))
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data || !data.pays) {
                            vinHint.textContent = __('Pays/constructeur non reconnus localement.');
                            return;
                        }
                        var texte = __('Détecté : %s (%s)', data.constructeur || __('constructeur inconnu'), data.pays);
                        vinHint.textContent = texte;
                        if (data.constructeur && marqueInput && !marqueInput.value) {
                            vinHint.textContent += ' — ';
                            var link = document.createElement('a');
                            link.href = '#';
                            link.textContent = __('utiliser');
                            link.addEventListener('click', function (e) {
                                e.preventDefault();
                                var marque = data.constructeur.replace(/\s*\(.+\)$/, '');
                                // marqueInput référence toujours le <select> réel, même une fois
                                // transformé en combobox par initAutocompleteField (id renommé,
                                // mais le nœud DOM ne change pas) : on met aussi à jour le champ
                                // texte visible (id="marque" après conversion) pour rester cohérent.
                                marqueInput.value = marque;
                                var visible = document.getElementById('marque');
                                if (visible && visible !== marqueInput) visible.value = marque;
                                marqueInput.dispatchEvent(new Event('change', { bubbles: true }));
                            });
                            vinHint.appendChild(link);
                        }
                    })
                    .catch(function () { vinHint.textContent = defaultHint; });
            }, 300);
        });
    }

    // Entoure un champ texte d'un chevron façon <select>, pour qu'un champ avec suggestions
    // se reconnaisse visuellement comme un menu déroulant même s'il accepte la saisie libre.
    // Retourne le conteneur du champ d'origine (le parent avant enrobage), pour y insérer
    // d'autres éléments (ex. le menu de suggestions) au même niveau que ce wrapper.
    function wrapWithChevron(input) {
        var container = input.parentNode;
        var wrap = document.createElement('div');
        wrap.className = 'drop-field';
        container.insertBefore(wrap, input);
        wrap.appendChild(input);
        var chevron = document.createElement('span');
        chevron.className = 'drop-chevron';
        chevron.innerHTML = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
        wrap.appendChild(chevron);
        return container;
    }

    // Rattache un menu flottant (suggestions, calendrier) à la <dialog> englobante (ou <body>
    // hors popover) plutôt qu'à son champ, et le positionne en fixed calé sur celui-ci : sinon,
    // dans une popover dont .popover-body a overflow-y:auto, le menu serait soit rogné, soit
    // rendu par-dessus avec des coins qui dépassent du cadre arrondi de la popover. Retourne la
    // fonction à rappeler à chaque ouverture/rendu pour recaler position et largeur.
    function floatMenu(anchor, menu, matchWidth) {
        (anchor.closest('dialog') || document.body).appendChild(menu);
        return function () {
            var rect = anchor.getBoundingClientRect();
            var width = matchWidth ? rect.width : (menu.offsetWidth || rect.width);
            if (matchWidth) menu.style.width = width + 'px';
            var left = Math.min(rect.left, window.innerWidth - width - 8);
            menu.style.left = Math.max(8, left) + 'px';

            // Bascule au-dessus du champ s'il n'y a pas assez de place en dessous (ex. champ en
            // bas d'une popover mobile en pleine hauteur) : sinon la liste continue de s'ouvrir
            // vers le bas et déborde sous le bas de l'écran, hors de portée — la popover elle-même
            // empêchant de faire défiler la page derrière elle pour l'atteindre.
            var menuHeight = menu.offsetHeight;
            var spaceBelow = window.innerHeight - rect.bottom - 4;
            var spaceAbove = rect.top - 4;
            menu.style.top = (menuHeight > spaceBelow && spaceAbove > spaceBelow)
                ? Math.max(8, rect.top - menuHeight - 4) + 'px'
                : (rect.bottom + 4) + 'px';
        };
    }

    // Cœur partagé des combobox de l'app (choix forcé façon <select>, texte libre avec
    // suggestions, ou hybride pièce/texte ci-dessous) : ouverture/fermeture, filtrage à la
    // frappe, positionnement flottant et navigation clavier (flèches/Entrée/Échap) sont
    // identiques d'un widget à l'autre — seules la source des options et la réaction à un choix
    // diffèrent, fournies via `config` par chaque appelant.
    //   getOptions(): () => [{value, label, ...}] — réévaluée à chaque ouverture/frappe
    //   onSelect(option): appelé quand une suggestion est choisie, avant la fermeture du menu
    //   onInput(): optionnel, appelé sur l'événement 'input' avant le nouveau rendu (ex. délier
    //              un <select> associé quand le texte tapé ne correspond plus à son option)
    //   onBlur(): optionnel, appelé au blur avant la fermeture (ex. réinitialiser le texte tapé
    //             sur la valeur sélectionnée) — absent : le texte tapé est conservé tel quel
    //   emptyText(hasAnyOptions): (bool) => string — message affiché quand rien ne correspond
    function initCombobox(input, config) {
        wrapWithChevron(input);
        var menu = document.createElement('div');
        menu.className = 'drop-menu drop-menu-wrap';
        var positionMenu = floatMenu(input, menu);

        var activeIndex = -1;
        var matches = [];

        function closeMenu() {
            menu.classList.remove('open');
            menu.innerHTML = '';
            activeIndex = -1;
            matches = [];
        }

        function selectOption(opt) {
            config.onSelect(opt);
            closeMenu();
        }

        function renderMenu(query) {
            var all = config.getOptions();
            var needle = query.trim().toLowerCase();
            matches = all.filter(function (o) { return o.label.toLowerCase().indexOf(needle) !== -1; }).slice(0, 30);
            menu.innerHTML = '';
            if (!matches.length) {
                var empty = document.createElement('div');
                empty.className = 'drop-empty';
                empty.textContent = config.emptyText(all.length > 0);
                menu.appendChild(empty);
            } else {
                matches.forEach(function (opt, index) {
                    var item = document.createElement('div');
                    item.className = 'drop-option';
                    var logo = config.getLogo ? config.getLogo(opt) : null;
                    if (logo) {
                        var pastille = document.createElement('span');
                        pastille.className = 'marque-logo';
                        pastille.style.setProperty('--logo', 'url(' + logo + ')');
                        item.classList.add('has-logo');
                        item.appendChild(pastille);
                    }
                    item.appendChild(document.createTextNode(opt.label));
                    item.addEventListener('mousedown', function (event) {
                        event.preventDefault();
                        selectOption(opt);
                    });
                    item.addEventListener('mouseenter', function () { setActive(index); });
                    menu.appendChild(item);
                });
            }
            activeIndex = -1;
            menu.classList.add('open');
            positionMenu();
        }

        function setActive(index) {
            var items = menu.querySelectorAll('.drop-option');
            items.forEach(function (el) { el.classList.remove('is-actif'); });
            if (index >= 0 && index < items.length) {
                items[index].classList.add('is-actif');
                items[index].scrollIntoView({ block: 'nearest' });
            }
            activeIndex = index;
        }

        input.addEventListener('input', function () {
            if (config.onInput) config.onInput();
            renderMenu(input.value);
        });
        // Ouvre la liste complète au clic/focus (comme un <select>), pas seulement ce qui
        // correspond au texte déjà affiché : on peut aussi bien taper pour filtrer que
        // choisir directement dedans.
        input.addEventListener('focus', function () { renderMenu(''); });
        input.addEventListener('keydown', function (event) {
            if (!menu.classList.contains('open')) return;
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive(Math.min(activeIndex + 1, matches.length - 1));
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(Math.max(activeIndex - 1, 0));
            } else if (event.key === 'Enter') {
                if (activeIndex >= 0 && matches[activeIndex]) {
                    event.preventDefault();
                    selectOption(matches[activeIndex]);
                }
            } else if (event.key === 'Escape') {
                closeMenu();
            }
        });
        input.addEventListener('blur', function () {
            setTimeout(function () {
                if (config.onBlur) config.onBlur();
                closeMenu();
            }, 150);
        });
    }

    // Champ texte libre avec suggestions façon liste déroulante : clic/focus ouvre la liste
    // complète (comme un <select>), taper filtre les suggestions, mais contrairement à
    // initAutocompleteField ci-dessous la valeur tapée n'est jamais perdue au blur — utilisé
    // pour Modèle/Motorisation, où le véhicule peut être absent du catalogue suggéré.
    function initFreeTextCombobox(input, getOptions) {
        if (!input) return;
        initCombobox(input, {
            getOptions: function () {
                return getOptions().map(function (v) { return { value: v, label: v }; });
            },
            onSelect: function (opt) {
                input.value = opt.value;
                input.dispatchEvent(new Event('input', { bubbles: true }));
            },
            emptyText: function (hasAny) { return hasAny ? __('Aucun résultat') : __('Aucune suggestion — saisie libre'); },
        });
    }

    // Sélecteur de période : remplace visuellement deux <input type="date"> (toujours présents
    // dans le DOM et soumis avec le formulaire) par un mini-calendrier ouvert au clic. Le premier
    // clic pose la date de début, le second la fin (avec échange automatique si elle est
    // antérieure), ce qui garantit fin >= début sans validation séparée à écrire.
    function initDateRangeField(wrapper) {
        var startInput = wrapper.querySelector('[data-range-start]');
        var endInput = wrapper.querySelector('[data-range-end]');
        if (!startInput || !endInput) return;

        var fieldsWrap = startInput.closest('.date-range-fields') || startInput.parentNode;
        fieldsWrap.style.display = 'none';

        var control = document.createElement('div');
        control.className = 'daterange-control';
        var display = document.createElement('button');
        display.type = 'button';
        display.className = 'daterange-display';
        display.innerHTML = '<span class="daterange-text"></span>' +
            '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
            '<rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>';
        control.appendChild(display);
        wrapper.appendChild(control);

        // Le calendrier est en position:fixed et rattaché au <dialog> englobant (ou à <body> hors
        // popover), jamais à `control` : sinon un ancêtre avec overflow (ex. .popover-body) le
        // rogne, même en position absolute — une position fixed échappe à ce rognage, mais
        // seulement si l'élément n'est pas lui-même descendant de la boîte qui le coupe.
        var menu = document.createElement('div');
        menu.className = 'daterange-menu';
        var menuHost = wrapper.closest('dialog') || document.body;
        menuHost.appendChild(menu);

        var MONTHS = [], WEEKDAYS = [];
        for (var mi = 1; mi <= 12; mi++) MONTHS.push(ucfirst(I18N.monthName(mi, false)));
        for (var wi = 1; wi <= 7; wi++) WEEKDAYS.push(ucfirst(I18N.weekdayName(wi, true)).replace(/\.$/, ''));

        function pad(n) { return n < 10 ? '0' + n : '' + n; }
        function parseIso(str) {
            if (!str) return null;
            var p = str.split('-');
            if (p.length !== 3) return null;
            return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
        }
        function toIso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
        function toDisplay(d) { return I18N.formatDate(d); }
        function sameDay(a, b) { return a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate(); }

        var rangeStart = parseIso(startInput.value);
        var rangeEnd = parseIso(endInput.value);
        var viewMonth = rangeStart || new Date();

        function renderText() {
            var text = display.querySelector('.daterange-text');
            if (rangeStart && rangeEnd) {
                text.textContent = toDisplay(rangeStart) + ' → ' + toDisplay(rangeEnd);
                display.classList.remove('is-placeholder');
            } else if (rangeStart) {
                text.textContent = toDisplay(rangeStart) + ' → …';
                display.classList.remove('is-placeholder');
            } else {
                text.textContent = wrapper.getAttribute('data-placeholder') || __('Choisir une période');
                display.classList.add('is-placeholder');
            }
        }

        function updateDisplay() {
            renderText();
            startInput.value = rangeStart ? toIso(rangeStart) : '';
            endInput.value = rangeEnd ? toIso(rangeEnd) : '';
            startInput.dispatchEvent(new Event('change', { bubbles: true }));
            endInput.dispatchEvent(new Event('change', { bubbles: true }));
        }

        // Permet à du code externe (glissé Gantt, voir persistDates() plus haut) de rafraîchir le
        // texte affiché après avoir modifié startInput.value/endInput.value directement plutôt que
        // via le calendrier : ce widget masque les inputs natifs et affiche son propre texte
        // construit une seule fois à l'initialisation depuis rangeStart/rangeEnd, donc une
        // modification externe des inputs seuls (sans repasser par ici) reste invisible à l'écran.
        // Relit les bornes depuis les inputs (source de vérité) sans les réécrire ni déclencher
        // 'change' (déjà à jour, ce n'est pas une sélection utilisateur).
        wrapper.refreshDateRangeDisplay = function () {
            rangeStart = parseIso(startInput.value);
            rangeEnd = parseIso(endInput.value);
            viewMonth = rangeStart || viewMonth;
            renderText();
        };

        function renderMenu() {
            var year = viewMonth.getFullYear();
            var month = viewMonth.getMonth();
            var first = new Date(year, month, 1);
            var startOffset = (first.getDay() + 6) % 7;
            var daysInMonth = new Date(year, month + 1, 0).getDate();
            var html = '<div class="daterange-nav">' +
                '<button type="button" data-nav="-1">‹</button>' +
                '<span>' + MONTHS[month] + ' ' + year + '</span>' +
                '<button type="button" data-nav="1">›</button></div>' +
                '<div class="daterange-weekdays">' + WEEKDAYS.map(function (w) { return '<span>' + w + '</span>'; }).join('') + '</div>' +
                '<div class="daterange-grid">';
            for (var i = 0; i < startOffset; i++) html += '<span></span>';
            for (var day = 1; day <= daysInMonth; day++) {
                var d = new Date(year, month, day);
                var cls = [];
                if (rangeStart && sameDay(d, rangeStart)) cls.push('is-start');
                if (rangeEnd && sameDay(d, rangeEnd)) cls.push('is-end');
                if (rangeStart && rangeEnd && d > rangeStart && d < rangeEnd) cls.push('is-in-range');
                html += '<button type="button" class="' + cls.join(' ') + '" data-day="' + day + '">' + day + '</button>';
            }
            html += '</div><div class="daterange-footer">' +
                '<button type="button" class="btn btn-sm" data-action="clear">' + __('Effacer') + '</button>' +
                '<button type="button" class="btn btn-sm" data-action="today">' + __('Aujourd\'hui') + '</button></div>';
            menu.innerHTML = html;
        }

        function positionMenu() {
            var rect = display.getBoundingClientRect();
            var menuWidth = menu.offsetWidth || 280;
            var left = Math.min(rect.left, window.innerWidth - menuWidth - 8);
            menu.style.left = Math.max(8, left) + 'px';
            menu.style.top = (rect.bottom + 4) + 'px';
        }

        function openMenu() {
            viewMonth = rangeStart || new Date();
            renderMenu();
            menu.classList.add('open');
            positionMenu();
        }
        function closeMenu() { menu.classList.remove('open'); }

        display.addEventListener('click', function (event) {
            event.stopPropagation();
            if (menu.classList.contains('open')) closeMenu(); else openMenu();
        });

        menu.addEventListener('click', function (event) {
            // Empêche la bulle d'atteindre le listener document (fermeture au clic extérieur) :
            // renderMenu() ci-dessous remplace le contenu du menu, donc event.target ne serait
            // plus rattaché au document une fois la bulle remontée jusque-là, et control.contains()
            // le prendrait à tort pour un clic extérieur, refermant le calendrier après le 1er clic.
            event.stopPropagation();
            var navBtn = event.target.closest('[data-nav]');
            if (navBtn) {
                viewMonth = new Date(viewMonth.getFullYear(), viewMonth.getMonth() + parseInt(navBtn.getAttribute('data-nav'), 10), 1);
                renderMenu();
                return;
            }
            var actionBtn = event.target.closest('[data-action]');
            if (actionBtn) {
                if (actionBtn.getAttribute('data-action') === 'clear') {
                    rangeStart = null;
                    rangeEnd = null;
                    updateDisplay();
                    renderMenu();
                    maybeAutoSubmit();
                } else {
                    // "Aujourd'hui" sélectionne directement la période du jour (début = fin =
                    // aujourd'hui) plutôt que de se contenter d'amener le calendrier sur le mois
                    // courant — cohérent avec le clic sur un jour, qui referme le menu et
                    // soumet dès que les deux bornes sont posées.
                    var todayDate = new Date();
                    todayDate.setHours(0, 0, 0, 0);
                    rangeStart = todayDate;
                    rangeEnd = todayDate;
                    viewMonth = todayDate;
                    updateDisplay();
                    renderMenu();
                    closeMenu();
                    maybeAutoSubmit();
                }
                return;
            }
            var dayBtn = event.target.closest('[data-day]');
            if (!dayBtn) return;
            var picked = new Date(viewMonth.getFullYear(), viewMonth.getMonth(), parseInt(dayBtn.getAttribute('data-day'), 10));
            if (rangeStart && !rangeEnd) {
                if (picked < rangeStart) { rangeEnd = rangeStart; rangeStart = picked; } else { rangeEnd = picked; }
            } else {
                rangeStart = picked;
                rangeEnd = null;
            }
            updateDisplay();
            renderMenu();
            if (rangeStart && rangeEnd) {
                closeMenu();
                maybeAutoSubmit();
            }
        });

        // Filtres de liste (voir data-date-range-filter) : soumet le formulaire une fois la
        // période complète (les deux bornes posées) ou effacée — jamais après la seule date de
        // début, qui laisserait l'utilisateur incapable de choisir une fin avant le rechargement.
        function maybeAutoSubmit() {
            if (!wrapper.hasAttribute('data-date-range-filter')) return;
            var form = wrapper.closest('form');
            if (form) form.submit();
        }

        document.addEventListener('click', function (event) {
            if (!control.contains(event.target) && !menu.contains(event.target)) closeMenu();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeMenu();
        });
        // Le calendrier est en position fixed calculée à l'ouverture : un scroll ou un
        // redimensionnement le désynchroniserait du champ, donc on le referme plutôt que de
        // le repositionner en continu.
        window.addEventListener('resize', closeMenu);
        document.addEventListener('scroll', function (event) {
            if (menu.classList.contains('open') && event.target !== menu) closeMenu();
        }, true);

        updateDisplay();
    }

    document.querySelectorAll('[data-date-range]').forEach(initDateRangeField);

    // Marque → Modèle → Motorisation/Gabarit : suggestions issues d'un catalogue embarqué
    // (window.VEHICULE_CATALOG), sans jamais empêcher la saisie libre pour un véhicule absent
    // du catalogue. Les trois champs sont des combobox texte libre (voir initFreeTextCombobox) :
    // les suggestions sont recalculées à chaque ouverture du menu, donc toujours à jour avec
    // la marque/le modèle courants sans logique de rafraîchissement séparée à maintenir.
    var vehiculeCatalog = window.VEHICULE_CATALOG;
    var modeleInput = document.getElementById('modele');
    var motorisationInput = document.getElementById('motorisation');
    var gabaritInput = document.getElementById('gabarit');
    var carburantSelect = document.getElementById('carburant');
    var gabaritsAll = window.GABARITS_ALL || [];

    if (vehiculeCatalog && marqueInput && modeleInput) {
        var currentModeleEntry = function () {
            var marqueModeles = vehiculeCatalog[marqueInput.value];
            return marqueModeles ? marqueModeles[modeleInput.value] : null;
        };

        initFreeTextCombobox(modeleInput, function () {
            var marqueModeles = vehiculeCatalog[marqueInput.value];
            return marqueModeles ? Object.keys(marqueModeles) : [];
        });
        initFreeTextCombobox(motorisationInput, function () {
            var entry = currentModeleEntry();
            return entry ? entry.motorisations : [];
        });
        initFreeTextCombobox(gabaritInput, function () {
            var entry = currentModeleEntry();
            return entry ? entry.gabarits : gabaritsAll;
        });

        // Changer de marque invalide les champs qui en dépendaient : on les réinitialise
        // plutôt que de laisser une motorisation/un gabarit/un carburant qui ne correspond
        // plus au nouveau constructeur. resetField met aussi à jour le champ visible quand
        // celui-ci a été remplacé par un combobox (id renommé, ex. carburant → carburant__select).
        var resetField = function (stableRef, id) {
            if (!stableRef) return;
            stableRef.value = '';
            var visible = document.getElementById(id);
            if (visible && visible !== stableRef) visible.value = '';
        };
        marqueInput.addEventListener('change', function () {
            resetField(modeleInput, 'modele');
            resetField(motorisationInput, 'motorisation');
            resetField(gabaritInput, 'gabarit');
            resetField(carburantSelect, 'carburant');
        });

        // Changer de modèle invalide la motorisation choisie (propre à l'ancien modèle) et,
        // par ricochet, le carburant qui en avait été déduit.
        modeleInput.addEventListener('input', function () {
            resetField(motorisationInput, 'motorisation');
            resetField(carburantSelect, 'carburant');
        });

        // Déduit le carburant à partir du libellé de motorisation (codes moteur usuels des
        // constructeurs) : ne modifie le champ que sur une correspondance confiante, sinon le
        // laisse tel quel plutôt que de risquer une déduction fausse.
        function inferCarburant(label) {
            if (!label) return null;
            // Renvoie la clé du carburant (fuel_*), pas son libellé : l'option du <select> est ensuite
            // retrouvée par clé, dans la langue des données.
            if (/kWh|Électrique|électrique|Electric|Z\.E\.|E-Tech/.test(label)) return 'fuel_electric';
            if (/Hybrid|hybride/i.test(label)) return 'fuel_hybrid';
            if (/TDI|HDi|dCi|CDI|CDTI|DTI|Multijet|MultiJet|D-4D|TDCi|EcoBlue|JTD|Turbo D|\bTD\b|\bD\b/.test(label)) return 'fuel_diesel';
            if (/TSI|TCe|EcoBoost|VR6|Essence|Gasoline|T-Jet|16V/.test(label)) return 'fuel_gasoline';
            return null;
        }

        if (carburantSelect) {
            motorisationInput.addEventListener('input', function () {
                var carburant = inferCarburant(motorisationInput.value);
                if (carburant) selectByKey(carburantSelect, carburant);
            });
        }

        // Longueur/largeur hors tout affichées sous le gabarit, dès que marque/modèle/gabarit
        // correspondent à une entrée connue de window.VEHICULE_DIMENSIONS (voir
        // VehiculeDimensions.php) — sinon la zone reste vide (véhicule ou segment pas encore
        // documenté), sans bloquer la saisie libre du gabarit.
        var vehiculeDimensions = window.VEHICULE_DIMENSIONS || {};
        var gabaritDimensionsEl = document.getElementById('gabarit-dimensions');
        var ficheTechniqueCard = document.getElementById('fiche-technique-card');
        var ficheTechniqueGrid = document.getElementById('fiche-technique-grid');
        var ficheInfo = document.getElementById('fiche-technique-info');
        var ficheInfoChiffres = document.getElementById('fiche-technique-info-chiffres');

        // Fiche technique constructeur (onglet « Fiche constructeur », voir vehicule/index.php) : un plan à l'échelle du van (vue de côté et vue
        // de dessus, mêmes cotes que les valeurs), puis des tuiles pour le volume, la zone de chargement (jauges en % de l'encombrement),
        // les portes (dessinées à leurs proportions) et l'entre-roues. Chaque tuile n'apparaît que si le constructeur publie la cote.
        var formatM = function (value, unite) {
            if (value === undefined || value === null) return null;
            if (unite === 'm³') {
                if (I18N.imperial()) return I18N.formatNumber(value * 35.3146667, 1) + ' ft³';
                return I18N.formatNumber(value, 1) + ' m³';
            }
            return I18N.unit.fmt('length_m', value, 2);
        };
        var ok = function (v) { return typeof v === 'number' && v > 0; };
        var r1 = function (v) { return Math.round(v * 10) / 10; };

        // Plan : le schéma du van (vue de côté, de face arrière et de dessus, assets/vehicule-plan.webp, 2000 × 1206) sert de fond ; les cotes
        // hors tout (A longueur, B largeur, C hauteur, D entre roues) et celles de la zone de chargement (E, F, G, en teinte) sont dessinées par-dessus,
        // à l'échelle des cotes du véhicule (repères en pixels de l'image : corps du van sur chaque vue).
        var planHorsTout = function (d, u) {
            var IW = 2000, IH = 1206, VH = 1180;
            var side = { x0: 125, x1: 1218, y0: 72, y1: 555 };
            var top = { x0: 130, x1: 1203, y0: 672, y1: 1090 };
            var rear = { x0: 1422, x1: 1848, y0: 75, y1: 555 };
            var L = d.longueur_m, W = d.largeur_m, H = ok(d.hauteur_m) ? d.hauteur_m : 0;
            var sxL = (top.x1 - top.x0) / L, syW = (top.y1 - top.y0) / W, syH = H ? (side.y1 - side.y0) / H : 0;
            var base = (window.APP_BASE || '');
            var s = '<svg viewBox="0 50 ' + IW + ' ' + (VH - 50) + '" role="img" aria-label="' + __('Hors tout') + '" class="fc-plan-svg">';
            s += '<image href="' + base + '/assets/vehicule-plan.webp" x="0" y="0" width="' + IW + '" height="' + IH + '" opacity=".7"/>';
            var cL = ok(u.longueur_m) ? u.longueur_m : 0, cW = ok(u.largeur_m) ? u.largeur_m : 0, cH = ok(u.hauteur_m) ? u.hauteur_m : 0;
            var cote = function (dim, x1, y1, x2, y2, cls) {
                var h = (y1 === y2), t = 16;
                var bout = function (x, y) { return h ? '<line x1="' + r1(x) + '" y1="' + (y - t) + '" x2="' + r1(x) + '" y2="' + (y + t) + '"/>' : '<line x1="' + (x - t) + '" y1="' + r1(y) + '" x2="' + (x + t) + '" y2="' + r1(y) + '"/>'; };
                return '<g class="fc-cote' + (cls ? ' ' + cls : '') + '" data-dim="' + dim + '"><line x1="' + r1(x1) + '" y1="' + r1(y1) + '" x2="' + r1(x2) + '" y2="' + r1(y2) + '"/>' + bout(x1, y1) + bout(x2, y2) + '</g>';
            };
            var pastille = function (lettre, dim, cx, cy, cls) {
                return '<g class="fc-badge-svg' + (cls ? ' ' + cls : '') + '" data-dim="' + dim + '"><circle cx="' + r1(cx) + '" cy="' + r1(cy) + '" r="28"/><text x="' + r1(cx) + '" y="' + r1(cy + 11) + '" text-anchor="middle" style="font-size:32px">' + lettre + '</text></g>';
            };
            // Zone de chargement : teinte sur les trois vues, calée à l'arrière du van.
            var cT = null, cS = null, cR = null;
            if (cL && cW) {
                var cxr = top.x1 - 0.03 * L * sxL, cw = Math.min(cW * syW, top.y1 - top.y0 - 14), cyT = (top.y0 + top.y1) / 2;
                cT = { x0: cxr - cL * sxL, x1: cxr, y0: cyT - cw / 2, y1: cyT + cw / 2 };
                s += '<rect class="fc-cargo" x="' + r1(cT.x0) + '" y="' + r1(cT.y0) + '" width="' + r1(cT.x1 - cT.x0) + '" height="' + r1(cT.y1 - cT.y0) + '" rx="10"/>';
            }
            if (cL && cH && H) {
                var sx2 = side.x1 - 0.03 * L * sxL, sh = Math.min(cH * syH, (side.y1 - side.y0) * 0.78), sy0 = side.y0 + 0.07 * (side.y1 - side.y0);
                cS = { x0: sx2 - cL * sxL, x1: sx2, y0: sy0, y1: sy0 + sh };
                s += '<rect class="fc-cargo" x="' + r1(cS.x0) + '" y="' + r1(cS.y0) + '" width="' + r1(cS.x1 - cS.x0) + '" height="' + r1(cS.y1 - cS.y0) + '" rx="10"/>';
            }
            if (cW && cH && H) {
                var rw = Math.min(cW * (rear.x1 - rear.x0) / W, (rear.x1 - rear.x0) - 20), rh = Math.min(cH * syH, (rear.y1 - rear.y0) * 0.78), rx0 = (rear.x0 + rear.x1) / 2 - rw / 2, ry0 = rear.y0 + 0.07 * (rear.y1 - rear.y0);
                cR = { x0: rx0, x1: rx0 + rw, y0: ry0, y1: ry0 + rh };
                s += '<rect class="fc-cargo" x="' + r1(cR.x0) + '" y="' + r1(cR.y0) + '" width="' + r1(rw) + '" height="' + r1(rh) + '" rx="10"/>';
            }
            // Cotes hors tout : longueur sous la vue de dessus, largeur sous la vue arrière, hauteur entre la vue de côté et la vue arrière.
            var yA = 597, yB = 598, xC = 1300, xCoteD = null;
            s += cote('L', top.x0, yA, top.x1, yA) + cote('W', rear.x0, yB, rear.x1, yB);
            if (H) s += cote('H', xC, side.y0, xC, side.y1);
            // Entre roues : passage libre entre les bossages de roues, à l'arrière de la zone de chargement.
            var coteD = '', roues = '';
            if (cT && ok(u.largeur_entre_roues_m)) {
                var xd = top.x0 + 0.8 * (top.x1 - top.x0), hd = Math.min(u.largeur_entre_roues_m * syW, cT.y1 - cT.y0);
                coteD = cote('D', xd, (top.y0 + top.y1) / 2 - hd / 2, xd, (top.y0 + top.y1) / 2 + hd / 2, 'fc-cote-zone') + pastille('G', 'D', xd, (top.y0 + top.y1) / 2, 'fc-badge-zone');
                // Passages de roues : bossages de part et d'autre de l'entre-roues, à l'aplomb de la cote (vue de dessus uniquement).
                var bossageT = (cT.y1 - cT.y0 - hd) / 2, longRoue = 0.75 * sxL;
                if (bossageT > 1) {
                    roues += '<rect class="fc-roue" x="' + r1(xd - longRoue / 2) + '" y="' + r1(cT.y0) + '" width="' + r1(longRoue) + '" height="' + r1(bossageT) + '" rx="8"/>' +
                        '<rect class="fc-roue" x="' + r1(xd - longRoue / 2) + '" y="' + r1(cT.y1 - bossageT) + '" width="' + r1(longRoue) + '" height="' + r1(bossageT) + '" rx="8"/>';
                }
            }
            // Cotes de la zone de chargement (teinte) : E longueur et F largeur sur la vue de dessus, G hauteur sur la vue de côté.
            var coteC = '';
            if (cT) {
                var yE = 1135, xF = top.x1 + 32;
                coteC += cote('cL', cT.x0, yE, cT.x1, yE, 'fc-cote-zone') + pastille('D', 'cL', (cT.x0 + cT.x1) / 2, yE, 'fc-badge-zone');
                coteC += cote('cW', xF, cT.y0, xF, cT.y1, 'fc-cote-zone') + pastille('E', 'cW', xF, (cT.y0 + cT.y1) / 2, 'fc-badge-zone');
            }
            if (cS) {
                var xG = side.x1 + 14;
                coteC += cote('cH', xG, cS.y0, xG, cS.y1, 'fc-cote-zone') + pastille('F', 'cH', xG, (cS.y0 + cS.y1) / 2, 'fc-badge-zone');
            }
            s += roues + coteD + coteC + pastille('A', 'L', (top.x0 + top.x1) / 2, yA, '') + pastille('B', 'W', (rear.x0 + rear.x1) / 2, yB, '') + (H ? pastille('C', 'H', xC, (side.y0 + side.y1) / 2, '') : '');
            // Légende de la zone de chargement : sous la vue arrière, dans l'espace libre à droite de la vue de dessus.
            if (cT || cS || cR) {
                var lx = (rear.x0 + rear.x1) / 2 - 150, ly = 800;
                s += '<g class="fc-legende-svg"><rect class="fc-cargo" x="' + lx + '" y="' + ly + '" width="64" height="38" rx="8"/><text x="' + (lx + 86) + '" y="' + (ly + 29) + '" style="font-size:32px">' + __('Zone de chargement') + '</text></g>';
                if (roues) {
                    s += '<g class="fc-legende-svg"><rect class="fc-roue" x="' + lx + '" y="' + (ly + 60) + '" width="64" height="38" rx="8"/><text x="' + (lx + 86) + '" y="' + (ly + 89) + '" style="font-size:32px">' + __('Passage de roue') + '</text></g>';
                }
            }
            return s + '</svg>';
        };

        var mesure = function (dim, nom, valeur, titre) {
            return '<div class="fc-mesure" tabindex="0" data-dim="' + dim + '"' + (titre ? ' title="' + titre + '"' : '') + '><i class="fc-badge">' + ({ L: 'A', W: 'B', H: 'C', D: 'G', cL: 'D', cW: 'E', cH: 'F' }[dim]) + '</i><span class="fc-mesure-nom">' + nom + '</span><strong>' + valeur + '</strong></div>';
        };
        // Jauge « part de l'encombrement » : le remplissage est plus épais que le fond (voir .bar dans style.css).
        var ligneJauge = function (nom, exterieur, vraie) {
            var pct = ok(exterieur) ? Math.min(100, Math.round(vraie / exterieur * 100)) : null;
            return '<div class="fc-col"><span class="fc-col-nom">' + nom + '</span><strong class="fc-col-valeur">' + formatM(vraie) + '</strong>' +
                (pct !== null ? '<div class="bar bar-md fc-jauge" role="img" aria-label="' + pct + ' %"><span class="bar-fill" style="width:' + pct + '%"></span></div><span class="fc-pct">' + pct + '<small>%</small></span>' : '') + '</div>';
        };
        // Cotes d'un schéma : trait fléché (petits traits aux extrémités), horizontal ou vertical.
        var coteH = function (x1, x2, y) {
            return '<g class="fc-dp-cote"><line x1="' + x1 + '" y1="' + y + '" x2="' + x2 + '" y2="' + y + '"/><line x1="' + x1 + '" y1="' + (y - 3) + '" x2="' + x1 + '" y2="' + (y + 3) + '"/><line x1="' + x2 + '" y1="' + (y - 3) + '" x2="' + x2 + '" y2="' + (y + 3) + '"/></g>';
        };
        var coteV = function (x, y1, y2) {
            return '<g class="fc-dp-cote"><line x1="' + x + '" y1="' + y1 + '" x2="' + x + '" y2="' + y2 + '"/><line x1="' + (x - 3) + '" y1="' + y1 + '" x2="' + (x + 3) + '" y2="' + y1 + '"/><line x1="' + (x - 3) + '" y1="' + y2 + '" x2="' + (x + 3) + '" y2="' + y2 + '"/></g>';
        };
        // Ouverture de porte dessinée à l'échelle de ses cotes (hauteur de 72 px), largeur en haut et hauteur à droite.
        //  - coulissante : le panneau (teinté) occupe les deux tiers de l'ouverture, une flèche indique le sens de coulissement vers l'arrière ;
        //  - arrière : deux vantaux séparés par un joint, charnières sur les côtés et poignées au centre.
        var dessinPorte = function (w, h, coulissante) {
            var echelle = 72 / Math.max(h, 0.5), pw = Math.max(30, Math.round(w * echelle)), ph = 72;
            var x0 = 8, y0 = 12;
            var s = '<svg viewBox="0 0 ' + (pw + 34) + ' ' + (ph + 26) + '" class="fc-dessin-porte" aria-hidden="true" width="' + (pw + 34) + '" height="' + (ph + 26) + '">';
            s += '<rect class="fc-dp-cadre" x="' + x0 + '" y="' + y0 + '" width="' + pw + '" height="' + ph + '" rx="5"/>';
            if (coulissante) {
                var pan = Math.round(pw * 0.62);
                s += '<rect class="fc-dp-panneau" x="' + (x0 + 3) + '" y="' + (y0 + 3) + '" width="' + pan + '" height="' + (ph - 6) + '" rx="3"/>';
                s += '<rect class="fc-dp-vitre" x="' + (x0 + 8) + '" y="' + (y0 + 9) + '" width="' + (pan - 14) + '" height="' + Math.round(ph * 0.3) + '" rx="2"/>';
                var ya = y0 + Math.round(ph * 0.68);
                s += '<g class="fc-dp-fleche"><line x1="' + (x0 + 10) + '" y1="' + ya + '" x2="' + (x0 + pan - 6) + '" y2="' + ya + '"/><path d="M' + (x0 + pan - 12) + ' ' + (ya - 5) + ' L' + (x0 + pan - 6) + ' ' + ya + ' L' + (x0 + pan - 12) + ' ' + (ya + 5) + '"/></g>';
            } else {
                var demi = Math.round(pw / 2);
                s += '<rect class="fc-dp-panneau" x="' + (x0 + 3) + '" y="' + (y0 + 3) + '" width="' + (demi - 5) + '" height="' + (ph - 6) + '" rx="3"/>';
                s += '<rect class="fc-dp-panneau" x="' + (x0 + demi + 2) + '" y="' + (y0 + 3) + '" width="' + (pw - demi - 5) + '" height="' + (ph - 6) + '" rx="3"/>';
                s += '<g class="fc-dp-detail"><line x1="' + (x0 + demi - 7) + '" y1="' + (y0 + Math.round(ph / 2) - 6) + '" x2="' + (x0 + demi - 7) + '" y2="' + (y0 + Math.round(ph / 2) + 6) + '"/><line x1="' + (x0 + demi + 7) + '" y1="' + (y0 + Math.round(ph / 2) - 6) + '" x2="' + (x0 + demi + 7) + '" y2="' + (y0 + Math.round(ph / 2) + 6) + '"/>' +
                    '<circle cx="' + (x0 + 1) + '" cy="' + (y0 + 14) + '" r="1.6"/><circle cx="' + (x0 + 1) + '" cy="' + (y0 + ph - 14) + '" r="1.6"/><circle cx="' + (x0 + pw - 1) + '" cy="' + (y0 + 14) + '" r="1.6"/><circle cx="' + (x0 + pw - 1) + '" cy="' + (y0 + ph - 14) + '" r="1.6"/></g>';
            }
            s += coteH(x0, x0 + pw, 5) + coteV(x0 + pw + 12, y0, y0 + ph);
            return s + '</svg>';
        };

        var tuilePorte = function (classe, titre, w, h, coulissante) {
            if (!ok(w) && !ok(h)) return '';
            var dessin = ok(w) && ok(h) ? dessinPorte(w, h, coulissante) : '';
            return '<section class="fc-tuile ' + classe + '"><h4>' + titre + '</h4><div class="fc-porte">' + dessin + '<div class="fc-porte-mesures">' +
                (ok(w) ? '<div><span>' + __('Largeur') + '</span><strong>' + formatM(w) + '</strong></div>' : '') +
                (ok(h) ? '<div><span>' + __('Hauteur') + '</span><strong>' + formatM(h) + '</strong></div>' : '') + '</div></div></section>';
        };

        var ficheHtml = function (d) {
            var u = d.utile || {};
            var out = '';
            if (ok(d.longueur_m) && ok(d.largeur_m)) {
                var zone = ok(u.longueur_m) || ok(u.largeur_m) || ok(u.hauteur_m);
                out += '<section class="fc-tuile fc-hero"><div class="fc-tete"><h4>' + __('Dimensions') + '</h4></div>' +
                    '<div class="fc-plan">' + planHorsTout(d, u) + '</div>' +
                    '<div class="fc-mesures-groupes"><div class="fc-mesures"><h5 class="fc-mesures-titre">' + __('Hors tout') + '</h5>' +
                    mesure('L', __('Longueur'), formatM(d.longueur_m)) + mesure('W', __('Largeur'), formatM(d.largeur_m)) +
                    (ok(d.hauteur_m) ? mesure('H', __('Hauteur'), formatM(d.hauteur_m)) : '') + '</div>' +
                    (zone || ok(u.largeur_entre_roues_m) ? '<div class="fc-mesures fc-mesures-zone"><h5 class="fc-mesures-titre">' + __('Zone de chargement') + '</h5>' +
                        (ok(u.longueur_m) ? mesure('cL', __('Longueur'), formatM(u.longueur_m), __('Zone de chargement')) : '') +
                        (ok(u.largeur_m) ? mesure('cW', __('Largeur'), formatM(u.largeur_m), __('Zone de chargement')) : '') +
                        (ok(u.hauteur_m) ? mesure('cH', __('Hauteur'), formatM(u.hauteur_m), __('Zone de chargement')) : '') +
                        (ok(u.largeur_entre_roues_m) ? mesure('D', __('Entre roues'), formatM(u.largeur_entre_roues_m), __('Entre les passages de roues')) : '') + '</div>' : '') + '</div></section>';
            }
            if (ok(u.volume_m3)) {
                out += '<section class="fc-tuile fc-volume"><h4>' + __('Volume utile') + '</h4><div class="stat stat-xl mt-3 fc-volume-chiffre">' + formatM(u.volume_m3, 'm³') + '</div>' +
                    (I18N.imperial() ? '' : '<p>≈ ' + I18N.formatNumber(Math.round(u.volume_m3 * 1000), 0) + ' ' + __('litres') + '</p>') +
                    (ok(u.longueur_m) || ok(u.largeur_m) || ok(u.hauteur_m) ? '<p class="fc-aide">' + __("Zone de chargement, part de l'encombrement hors tout") + '</p><div class="fc-colonnes">' +
                        (ok(u.longueur_m) ? ligneJauge(__('Longueur'), d.longueur_m, u.longueur_m) : '') +
                        (ok(u.largeur_m) ? ligneJauge(__('Largeur'), d.largeur_m, u.largeur_m) : '') +
                        (ok(u.hauteur_m) ? ligneJauge(__('Hauteur'), d.hauteur_m, u.hauteur_m) : '') + '</div>' : '') + '</section>';
            }
            out += tuilePorte('fc-porte-laterale', __('Porte latérale coulissante'), u.porte_laterale_largeur_m, u.porte_laterale_hauteur_m, true);
            out += tuilePorte('fc-porte-arriere', __('Porte arrière'), u.porte_arriere_largeur_m, u.porte_arriere_hauteur_m, false);
            return out.replace(/<section class="fc-tuile /g, function () { return '<section style="--i:' + (fcIndex++) + '" class="fc-tuile '; });
        };
        var fcIndex = 0;
        var derniereFiche = null;

        if (gabaritDimensionsEl || ficheInfo || (ficheTechniqueCard && ficheTechniqueGrid)) {
            var updateGabaritDimensions = function () {
                var parModele = vehiculeDimensions[marqueInput.value];
                var parGabarit = parModele ? parModele[modeleInput.value] : null;
                var dims = parGabarit ? parGabarit[gabaritInput.value] : null;

                if (gabaritDimensionsEl) {
                    gabaritDimensionsEl.textContent = dims
                        ? (dims.hauteur_m
                            ? __('Longueur hors tout %s · largeur hors tout %s · hauteur hors tout %s', formatM(dims.longueur_m), formatM(dims.largeur_m), formatM(dims.hauteur_m))
                            : __('Longueur hors tout %s · largeur hors tout %s', formatM(dims.longueur_m), formatM(dims.largeur_m)))
                        : '';
                }

                // Création d'un véhicule : un message (et les cotes clés) quand le modèle est connu, la fiche complète n'apparaissant qu'ensuite.
                if (ficheInfo) {
                    var uInfo = dims ? (dims.utile || {}) : {};
                    var chiffres = [];
                    if (dims && ok(dims.longueur_m) && ok(dims.largeur_m)) {
                        chiffres.push([__('Hors tout'), [dims.longueur_m, dims.largeur_m, dims.hauteur_m].filter(ok).map(function (m) { return formatM(m); }).join(' × ')]);
                    }
                    if (ok(uInfo.volume_m3)) chiffres.push([__('Volume utile'), formatM(uInfo.volume_m3, 'm³')]);
                    if (ficheInfoChiffres) {
                        ficheInfoChiffres.innerHTML = chiffres.map(function (c) { return '<li><span>' + c[0] + '</span><strong>' + c[1] + '</strong></li>'; }).join('');
                    }
                    ficheInfo.hidden = !dims;
                }

                if (ficheTechniqueCard && ficheTechniqueGrid) {
                    fcIndex = 0;
                    var html = dims ? ficheHtml(dims) : '';
                    // Le contenu n'est redessiné (et son animation d'entrée rejouée) que si les cotes ont changé.
                    if (html !== derniereFiche) {
                        ficheTechniqueGrid.innerHTML = html;
                        derniereFiche = html;
                    }
                    var identite = document.getElementById('fiche-technique-id');
                    if (identite) {
                        identite.textContent = [marqueInput.value, modeleInput.value].filter(Boolean).join(' ') + (gabaritInput.value ? ' · ' + gabaritInput.value : '');
                    }
                    var logoFiche = document.getElementById('fiche-technique-logo');
                    if (logoFiche) {
                        var logosMarques = {};
                        var selectMarque = document.querySelector('select[name="marque"]');
                        try { logosMarques = JSON.parse((selectMarque && selectMarque.getAttribute('data-logos')) || '{}'); } catch (e) { /* aucun logo */ }
                        var fichierLogo = logosMarques[marqueInput.value];
                        logoFiche.hidden = !fichierLogo;
                        if (fichierLogo) logoFiche.style.setProperty('--logo', 'url(' + fichierLogo + ')');
                    }
                    ficheTechniqueCard.hidden = !html;
                }
            };
            gabaritInput.addEventListener('input', updateGabaritDimensions);
            modeleInput.addEventListener('input', updateGabaritDimensions);
            marqueInput.addEventListener('change', updateGabaritDimensions);
            updateGabaritDimensions();
        }
    }

    // Bouton d'effacement sur un champ date : les <input type="date"> natifs n'offrent pas de
    // façon fiable de vider la valeur sur mobile (le petit "x" de Chrome desktop n'existe pas
    // sur les navigateurs tactiles).
    document.querySelectorAll('.clearable-date').forEach(function (wrap) {
        var input = wrap.querySelector('input');
        var clearBtn = wrap.querySelector('.clearable-date-clear');
        if (!input || !clearBtn) return;
        var sync = function () { wrap.classList.toggle('has-value', !!input.value); };
        input.addEventListener('input', sync);
        sync();
        clearBtn.addEventListener('click', function () {
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            sync();
        });
    });

    // Un champ texte devient facultatif quand un autre (ex. une pièce liée) est renseigné à sa
    // place — ex. l'article d'une livraison, inutile si une pièce liée fournit déjà un nom.
    document.querySelectorAll('[data-required-unless]').forEach(function (input) {
        var other = document.getElementById(input.getAttribute('data-required-unless'));
        if (!other) return;
        var sync = function () { input.required = !other.value; };
        other.addEventListener('change', sync);
        sync();
    });

    // Statut de livraison déduit des dates saisies : une date de réception marque la livraison
    // reçue, une date prévue déjà passée (et non reçue) la marque en retard — les autres statuts
    // (Commandé, En transit, En attente) restent au choix manuel, faute de signal univoque.
    // Un <input type="date"> déclenche 'input'/'change' dès qu'une date est valide, y compris en
    // cours de frappe de l'année au clavier ("2" → 0002, "20" → 0020, "202" → 0202, avant "2026") :
    // la déduction n'a donc lieu que sur une action explicite, comme pour les dates en ligne des
    // tableaux (voir submitDateInlineIfChanged() plus haut) : Entrée, perte de focus, ou date
    // choisie dans le calendrier natif (un 'change' sans frappe clavier préalable sur le champ).
    // Elle ne s'exécute que si la valeur a changé depuis la dernière validation, pour ne pas
    // écraser un statut choisi à la main en traversant simplement le champ.
    document.querySelectorAll('form').forEach(function (form) {
        var statutSelect = form.querySelector('select[name="statut"]');
        var prevueInput = form.querySelector('input[name="date_livraison_prevue"]');
        var reelleInput = form.querySelector('input[name="date_livraison_reelle"]');
        if (!statutSelect || !prevueInput || !reelleInput) return;

        var aujourdhui = function () {
            var d = new Date();
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        };
        var sync = function () {
            if (reelleInput.value) {
                selectByKey(statutSelect, 'delivered');
            } else if (prevueInput.value && prevueInput.value < aujourdhui()) {
                selectByKey(statutSelect, 'late');
            }
            // La valeur change sans événement : on prévient les pastilles de statut du formulaire (voir form[data-tache-form]).
            statutSelect.dispatchEvent(new Event('change', { bubbles: true }));
        };
        [prevueInput, reelleInput].forEach(function (input) {
            var derniereValeur = input.defaultValue;
            var valider = function () {
                if (input.value === derniereValeur) return;
                derniereValeur = input.value;
                sync();
            };
            input.addEventListener('mousedown', function () { delete input.dataset.clavier; });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') {
                    valider();
                } else if (event.key !== 'Tab' && event.key !== 'Escape' && !event.altKey && !event.ctrlKey && !event.metaKey) {
                    input.dataset.clavier = '1';
                }
            });
            input.addEventListener('blur', valider);
            input.addEventListener('change', function () {
                if (!input.dataset.clavier) valider();
            });
        });
    });

    // Cohérences entre deux champs — pas exprimables par un simple attribut HTML — calculées
    // ici via setCustomValidity(). Déclarées avant la règle générique ci-dessous pour que ses
    // champs "b" (ceux qui portent l'erreur) en soient exclus : reportValidity() les revérifie
    // de toute façon, contrainte native (max, minlength…) comprise, pas la peine de le refaire.
    var crossFieldChecks = [
        {
            fields: ['date_premiere_immatriculation', 'date_achat'],
            validate: function (immat, achat) {
                achat.setCustomValidity(
                    immat.value && achat.value && achat.value < immat.value
                        ? __("La date d'achat ne peut pas être antérieure à la première mise en circulation.")
                        : ''
                );
            },
        },
        {
            fields: ['nouveau_mot_de_passe', 'confirmation_mot_de_passe'],
            validate: function (nouveau, confirmation) {
                confirmation.setCustomValidity(
                    confirmation.value && nouveau.value !== confirmation.value
                        ? __('La confirmation ne correspond pas au nouveau mot de passe.')
                        : ''
                );
            },
        },
    ];
    var crossFieldTargets = [];
    crossFieldChecks.forEach(function (check) {
        var a = document.getElementById(check.fields[0]);
        var b = document.getElementById(check.fields[1]);
        if (!a || !b) return;
        var run = function () { check.validate(a, b); };
        a.addEventListener('blur', function () { run(); a.reportValidity(); });
        b.addEventListener('blur', function () { run(); b.reportValidity(); });
        crossFieldTargets.push(a, b);
    });

    // Validation à la perte de focus, plutôt qu'à la soumission du formulaire, pour tout
    // champ portant une contrainte native (required, pattern, min, max, minlength, maxlength,
    // type=email/url) : réutilise ces attributs déjà posés en HTML, sans dupliquer les règles.
    var fieldHasConstraint = function (field) {
        return field.required
            || field.hasAttribute('pattern')
            || field.hasAttribute('min')
            || field.hasAttribute('max')
            || field.hasAttribute('minlength')
            || field.hasAttribute('maxlength')
            || field.type === 'email'
            || field.type === 'url';
    };
    document.querySelectorAll('form input, form select, form textarea').forEach(function (field) {
        if (!fieldHasConstraint(field) || crossFieldTargets.indexOf(field) !== -1) return;
        field.addEventListener('blur', function (event) {
            // Ne pas signaler un champ invalide quand on quitte le formulaire via Annuler
            // (bouton du popover ou lien de la page) : reportValidity() y refocus le champ et
            // empêche de fait d'annuler la saisie.
            var next = event.relatedTarget;
            if (next && next.closest('.form-actions, [data-close-popover]') && next.type !== 'submit') return;
            // Champ requis ouvert en autofocus (fenêtres d'ajout) et resté vide : il a pris le focus tout seul, pas par un choix de
            // l'utilisateur — le signaler au premier clic ailleurs dans la fenêtre avalait ce clic ; la soumission le vérifie de toute façon.
            if (field.autofocus && !field.value.trim()) return;
            field.reportValidity();
        });
    });

    // Liste déroulante remplacée par un bouton (le <select> natif est masqué) : le navigateur ne peut pas afficher sa bulle d'erreur
    // sur un champ masqué et bloque l'envoi sans rien dire. On met le focus sur le bouton visible et on affiche le message.
    document.addEventListener('invalid', function (event) {
        var champ = event.target;
        if (champ.tagName !== 'SELECT' || !champ.hidden) return;
        var bouton = champ.parentNode.querySelector('.drop-btn');
        if (bouton) bouton.focus();
        var etiquette = champ.id ? document.querySelector('label[for="' + champ.id + '"]') : null;
        if (window.showToast) window.showToast('error', (etiquette ? etiquette.textContent.trim() + ' : ' : '') + champ.validationMessage);
    }, true);

    // Réorganisation par glisser-déposer des lignes (catégories, listes de valeurs).
    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // Conteneur réordonnable : un <tbody> (lignes <tr>) ou une liste (ex. le parcours des Phases,
    // éléments <li>) — dans les deux cas les éléments portent data-id.
    function reorderItems(container) {
        return Array.prototype.slice.call(container.children).filter(function (el) {
            return el.hasAttribute('data-id');
        });
    }

    function rowAfterPointer(tbody, y) {
        var rows = reorderItems(tbody).filter(function (el) { return !el.classList.contains('dragging'); });
        var closest = null;
        var closestOffset = -Infinity;
        rows.forEach(function (row) {
            var box = row.getBoundingClientRect();
            var offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closestOffset) {
                closestOffset = offset;
                closest = row;
            }
        });
        return closest;
    }

    // Pointer Events (pas l'API HTML5 Drag and Drop native) : cette dernière ne déclenche
    // jamais dragstart/dragover au toucher sur iOS/Android, ce qui rendait la réorganisation
    // impossible sur mobile. Les Pointer Events unifient souris/tactile/stylet ; le geste ne
    // démarre que sur la poignée (.drag-handle, déjà en touch-action:none en CSS pour empêcher
    // le navigateur d'interpréter le toucher comme un scroll de page).
    document.querySelectorAll('[data-reorder-url]').forEach(function (tbody) {
        var draggedRow = null;

        function onPointerMove(event) {
            if (!draggedRow) return;
            event.preventDefault();
            var after = rowAfterPointer(tbody, event.clientY);
            if (after == null) {
                tbody.appendChild(draggedRow);
            } else if (after !== draggedRow) {
                tbody.insertBefore(draggedRow, after);
            }
        }

        function onPointerUp() {
            if (!draggedRow) return;
            draggedRow.classList.remove('dragging');
            document.removeEventListener('pointermove', onPointerMove);
            document.removeEventListener('pointerup', onPointerUp);
            document.removeEventListener('pointercancel', onPointerUp);

            var rows = reorderItems(tbody);
            rows.forEach(function (row, index) {
                var ordreInput = row.querySelector('input[name="ordre"]');
                if (ordreInput) ordreInput.value = index;
            });

            var body = new URLSearchParams();
            body.set('_csrf', csrfToken);
            rows.forEach(function (row) { body.append('ids[]', row.getAttribute('data-id')); });

            // Pastilles numérotées des Phases (parcours et timeline, attribut data-numero) : le numéro suit la
            // nouvelle place, telle que renvoyée par le serveur (la timeline ne liste que les phases datées,
            // la position réelle dans l'ensemble des phases n'est connue que de lui).
            fetch(tbody.getAttribute('data-reorder-url'), { method: 'POST', body: body })
                .then(function (reponse) { return reponse.json(); })
                .then(function (donnees) {
                    if (!donnees || !donnees.positions) return;
                    rows.forEach(function (row) {
                        var pastille = row.querySelector('[data-numero]');
                        var position = donnees.positions[row.getAttribute('data-id')];
                        if (pastille && position) {
                            pastille.textContent = String(position);
                            pastille.setAttribute('data-numero', String(position));
                        }
                    });
                })
                .catch(function () {});

            draggedRow = null;
        }

        tbody.querySelectorAll('.drag-handle').forEach(function (handle) {
            // La poignée peut se trouver dans une zone cliquable (libellé de la timeline des Phases) : un
            // relâchement sur elle ne doit pas ouvrir la fenêtre d'édition.
            handle.addEventListener('click', function (event) { event.stopPropagation(); });
            handle.addEventListener('pointerdown', function (event) {
                var row = handle.closest('[data-id]');
                if (!row) return;
                event.preventDefault();
                draggedRow = row;
                draggedRow.classList.add('dragging');
                document.addEventListener('pointermove', onPointerMove);
                document.addEventListener('pointerup', onPointerUp);
                document.addEventListener('pointercancel', onPointerUp);
            });
        });
    });

    // Page Phases (vue liste) : listes de tâches repliables par phase — l'état ouvert/fermé est
    // mémorisé pour la session, car changer le statut d'une tâche depuis la liste recharge la page.
    (function () {
        var KEY = 'phases:taches-ouvertes';
        var ouvertes = [];
        try { ouvertes = JSON.parse(sessionStorage.getItem(KEY)) || []; } catch (e) { ouvertes = []; }
        document.querySelectorAll('[data-phase-taches-toggle]').forEach(function (bouton) {
            var id = bouton.getAttribute('data-phase-taches-toggle');
            var liste = document.getElementById(bouton.getAttribute('aria-controls'));
            if (!liste) return;
            function afficher(ouvert) {
                liste.hidden = !ouvert;
                bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
            }
            afficher(ouvertes.indexOf(id) !== -1);
            bouton.addEventListener('click', function () {
                var ouvert = liste.hidden;
                afficher(ouvert);
                var i = ouvertes.indexOf(id);
                if (ouvert && i === -1) ouvertes.push(id);
                if (!ouvert && i !== -1) ouvertes.splice(i, 1);
                try { sessionStorage.setItem(KEY, JSON.stringify(ouvertes)); } catch (e) {}
            });
        });
    })();

    // Menus d'actions « kebab » (⋮) des tableaux : ouverture/fermeture et
    // positionnement en position fixed (le menu est déplacé dans <body> pendant
    // qu'il est ouvert) pour ne pas être rogné par le scroll horizontal des tableaux.
    // Exposée pour les menus ajoutés après le chargement (éléments du Bloc-notes, assets/bloc-notes.js).
    function initKebab(wrap) {
        var btn = wrap.querySelector('.kebab-btn');
        var menu = wrap.querySelector('.kebab-menu');
        if (!btn || !menu) return;

        var placeholder = document.createComment('kebab-slot');
        wrap.insertBefore(placeholder, menu);

        function position() {
            var rect = btn.getBoundingClientRect();
            var top = rect.bottom + 4;
            var left = rect.right - menu.offsetWidth;
            if (top + menu.offsetHeight > window.innerHeight) {
                top = Math.max(4, rect.top - menu.offsetHeight - 4);
            }
            left = Math.min(left, window.innerWidth - menu.offsetWidth - 4);
            left = Math.max(left, 4);
            menu.style.top = top + 'px';
            menu.style.left = left + 'px';
        }

        menu.__restore = function () {
            placeholder.parentNode.insertBefore(menu, placeholder);
            menu.classList.remove('open');
            menu.style.position = '';
            menu.style.top = '';
            menu.style.left = '';
            btn.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
        };
        menu.__reposition = position;

        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            var willOpen = !menu.classList.contains('open');
            closeAllKebabMenus();
            if (!willOpen) return;

            menu.style.position = 'fixed';
            document.body.appendChild(menu);
            menu.classList.add('open');
            btn.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
            position();
        });
    }
    window.initKebab = initKebab;
    document.querySelectorAll('.kebab').forEach(initKebab);

    function closeAllKebabMenus() {
        document.querySelectorAll('.kebab-menu.open').forEach(function (menu) {
            if (menu.__restore) menu.__restore();
        });
    }

    document.addEventListener('click', closeAllKebabMenus);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeAllKebabMenus();
    });
    // Un scroll pendant qu'un menu est ouvert le recale plutôt que de le fermer : sur mobile,
    // un scroll involontaire (rebond tactile, ajustement de la barre d'adresse) fermait le menu
    // avant même qu'on puisse taper sur son bouton « Supprimer ».
    window.addEventListener('scroll', function () {
        document.querySelectorAll('.kebab-menu.open').forEach(function (menu) {
            if (menu.__reposition) menu.__reposition();
        });
    }, true);
    window.addEventListener('resize', closeAllKebabMenus);

    // Courbe de kilométrage (Charts::mileageLine()) : clic sur un point (cercle visible ou son
    // cercle invisible plus large, voir .chart-point) affiche une infobulle km + date, centrée
    // au-dessus du point cliqué (coordonnées écran du point, pas celles du clic : peu importe où
    // dans la zone de clic élargie l'utilisateur a tapé).
    var chartPointTooltip = null;
    function closeChartPointTooltip() {
        if (chartPointTooltip) chartPointTooltip.classList.remove('open');
    }
    document.addEventListener('click', function (event) {
        var point = event.target.closest('.chart-point');
        if (!point) {
            closeChartPointTooltip();
            return;
        }
        event.stopPropagation();

        if (!chartPointTooltip) {
            chartPointTooltip = document.createElement('div');
            chartPointTooltip.className = 'chart-point-tooltip';
            document.body.appendChild(chartPointTooltip);
        }
        var note = point.getAttribute('data-note');
        chartPointTooltip.innerHTML = '<strong>' + point.getAttribute('data-km') + '</strong>' +
            (note ? '<span>' + note + '</span>' : '') +
            '<span>' + point.getAttribute('data-date') + '</span>';
        chartPointTooltip.classList.add('open');

        var rect = point.getBoundingClientRect();
        var pointCenterX = rect.left + rect.width / 2;
        var pointCenterY = rect.top + rect.height / 2;
        var left = pointCenterX - chartPointTooltip.offsetWidth / 2;
        var top = pointCenterY - chartPointTooltip.offsetHeight - 10;
        if (top < 4) top = pointCenterY + 14;
        left = Math.min(left, window.innerWidth - chartPointTooltip.offsetWidth - 4);
        left = Math.max(left, 4);
        chartPointTooltip.style.left = left + 'px';
        chartPointTooltip.style.top = top + 'px';
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeChartPointTooltip();
    });
    window.addEventListener('scroll', closeChartPointTooltip, true);
    window.addEventListener('resize', closeChartPointTooltip);

    // Toasts (messages flash) : auto-disparition, fermeture manuelle.
    function wireToastDismiss(toast) {
        var dismiss = function () {
            if (toast.classList.contains('toast-hide')) return;
            toast.classList.add('toast-hide');
            toast.addEventListener('animationend', function () { toast.remove(); });
        };
        // Message court : 2,5 s ; suppression : 1,2 s. Un message long ou accompagné d'un lien reste le temps de le lire (50 ms par caractère, 10 s au plus).
        var texteToast = (toast.querySelector('.toast-message') || toast).textContent || '';
        var duree = Math.min(10000, Math.max(2500, 1500 + texteToast.length * 50 + (toast.querySelector('.toast-action') ? 1500 : 0)));
        var timer = setTimeout(dismiss, /supprim|delet|remov|retir/i.test(texteToast) ? 1200 : duree);
        var closeBtn = toast.querySelector('.toast-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                clearTimeout(timer);
                dismiss();
            });
        }
    }
    document.querySelectorAll('.toast').forEach(wireToastDismiss);

    // Toast créé à la volée (ex. ajout "Matériel" en AJAX depuis Outils, voir assets/outils.js) :
    // même DOM/CSS que les toasts posés par le serveur (Flash, ci-dessus), mais construit ici
    // plutôt qu'au chargement — donc câblé "à la main" plutôt que par la boucle document.querySelectorAll.
    window.showToast = function (type, message, action) {
        var container = document.getElementById('toast-container');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'toast toast-' + type;
        var msg = document.createElement('span');
        msg.className = 'toast-message';
        msg.textContent = message;
        toast.appendChild(msg);
        if (action) {
            var a = document.createElement('a');
            a.className = 'toast-action';
            a.href = action.url;
            a.textContent = action.label;
            toast.appendChild(a);
        }
        var closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'toast-close';
        closeBtn.setAttribute('aria-label', __('Fermer'));
        closeBtn.innerHTML = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d="m15 9-6 6" /><path d="m9 9 6 6" /></svg>';
        toast.appendChild(closeBtn);
        container.appendChild(toast);
        wireToastDismiss(toast);
    };

    // Photo du véhicule (onglet Profil) : aperçu immédiat de l'image choisie dans le cadre, avant l'enregistrement.
    (function () {
        var champPhoto = document.getElementById('photo');
        var cadre = document.getElementById('pf-photo-cadre');
        if (!champPhoto || !cadre) return;
        champPhoto.addEventListener('change', function () {
            var fichier = champPhoto.files && champPhoto.files[0];
            if (!fichier || !/^image\//.test(fichier.type)) return;
            var img = cadre.querySelector('img');
            if (!img) {
                img = document.createElement('img');
                img.alt = '';
                cadre.insertBefore(img, cadre.firstChild);
            }
            img.src = URL.createObjectURL(fichier);
            var vide = cadre.querySelector('.pf-photo-vide');
            if (vide) vide.hidden = true;
            var libelle = cadre.querySelector('.pf-photo-bouton span');
            if (libelle) libelle.textContent = __('Changer la photo');
        });
    })();

    // Charge utile disponible = PTAC - poids à vide (fiche véhicule).
    var chargeInputs = document.querySelectorAll('[data-charge-input]');
    var chargeOutput = document.getElementById('charge-utile-output');
    if (chargeInputs.length && chargeOutput) {
        var chargeChiffre = document.getElementById('charge-utile-chiffre');
        var chargeJauge = document.getElementById('charge-utile-gauge');
        var chargePct = document.getElementById('charge-utile-pct');
        var majJauge = function (pct) {
            if (chargeJauge) chargeJauge.style.setProperty('--pct', pct === null ? 0 : pct);
            if (chargePct) chargePct.textContent = pct === null ? '—' : Math.round(pct);
        };
        var updateCharge = function () {
            var ptac = parseFloat(document.getElementById('ptac_kg').value);
            var vide = parseFloat(document.getElementById('poids_vide_kg').value);
            if (isNaN(ptac) || isNaN(vide)) {
                chargeOutput.value = '—';
                if (chargeChiffre) chargeChiffre.textContent = '—';
                majJauge(null);
                return;
            }
            var charge = ptac - vide;
            if (I18N.imperial()) charge = Math.round(charge * 10) / 10;
            chargeOutput.value = charge + ' ' + I18N.unit.label('mass');
            // Chiffre en grand et part du PTAC qu'elle représente, mis à jour à chaque frappe.
            if (chargeChiffre) chargeChiffre.textContent = I18N.formatNumber(charge, 0) + ' ' + I18N.unit.label('mass');
            majJauge(ptac > 0 ? Math.max(0, Math.min(100, charge / ptac * 100)) : 0);
        };
        chargeInputs.forEach(function (input) { input.addEventListener('input', updateCharge); });
        updateCharge();
    }

    // Champ de recherche avec suggestions par-dessus un <select> classique (ex. choix
    // d'une tâche parmi beaucoup) : le select d'origine reste la source de vérité et le
    // champ soumis au formulaire (masqué en CSS), l'entrée texte n'est qu'une aide de saisie.
    // Fonction nommée (plutôt qu'inline) pour pouvoir l'appliquer aussi à des champs
    // ajoutés dynamiquement après coup (ex. un jeu de champs par photo à l'upload).
    function initAutocompleteField(field) {
        var select = field.querySelector('select');
        if (!select) return;

        var options = Array.prototype.slice.call(select.options)
            .filter(function (o) { return o.value !== ''; })
            .map(function (o) { return { value: o.value, label: o.textContent }; });

        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'drop-input';
        input.autocomplete = 'off';
        input.placeholder = select.getAttribute('data-placeholder') || __('Rechercher…');
        if (select.id) {
            input.id = select.id;
            select.id = select.id + '__select';
        }

        var current = select.options[select.selectedIndex];
        input.value = (current && current.value !== '') ? current.textContent : '';

        select.hidden = true;
        select.parentNode.insertBefore(input, select);

        // Logos (ex. marques de véhicules, voir marque_logos()) : table nom => fichier SVG sur le select ; le logo s'affiche dans chaque
        // suggestion et, à côté de la valeur choisie, dans le champ.
        var logos = {};
        try { logos = JSON.parse(select.getAttribute('data-logos') || '{}'); } catch (e) { /* aucun logo */ }
        var logoCourant = null;
        var majLogoCourant = function () {
            if (!logoCourant) return;
            var courant = select.options[select.selectedIndex];
            var fichier = courant && courant.value !== '' ? logos[courant.value] : null;
            logoCourant.hidden = !fichier;
            if (fichier) logoCourant.style.setProperty('--logo', 'url(' + fichier + ')');
            input.parentNode.classList.toggle('has-logo', !!fichier);
        };

        initCombobox(input, {
            getLogo: Object.keys(logos).length ? function (opt) { return logos[opt.value] || null; } : null,
            getOptions: function () { return options; },
            onSelect: function (opt) {
                select.value = opt.value;
                input.value = opt.label;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                majLogoCourant();
            },
            onInput: function () {
                if (select.value) {
                    select.value = '';
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                    majLogoCourant();
                }
            },
            onBlur: function () {
                var current = select.options[select.selectedIndex];
                input.value = (current && current.value !== '') ? current.textContent : '';
                majLogoCourant();
            },
            emptyText: function () { return __('Aucun résultat'); },
        });

        if (Object.keys(logos).length) {
            logoCourant = document.createElement('span');
            logoCourant.className = 'marque-logo marque-logo-courant';
            logoCourant.setAttribute('aria-hidden', 'true');
            logoCourant.hidden = true;
            input.parentNode.insertBefore(logoCourant, input);
            majLogoCourant();
        }
    }

    document.querySelectorAll('[data-autocomplete-field]').forEach(initAutocompleteField);

    // Filtres à cases à cocher (multi-sélection) des pages de liste (Tâches, Pièces & coûts,
    // Livraisons), et sélection de pièces d'une livraison : un déclencheur — bouton façon <select>
    // pour les filtres, champ de recherche façon combobox pour les pièces (voir
    // multi_select_filter($searchable)) — ouvre un panneau de cases à cocher. Contrairement aux
    // <select> voisins (qui s'appliquent à chaque changement), le formulaire n'est soumis qu'à la
    // fermeture du panneau (clic sur "Appliquer" ou en dehors) — sinon cocher plusieurs cases
    // rechargerait la page, et donc refermerait le panneau, après chacune d'elles.
    function initMultiSelectFilter(wrap) {
        var btn = wrap.querySelector('.drop-btn');
        var searchInput = wrap.querySelector('.drop-input');
        var trigger = btn || searchInput;
        var menu = wrap.querySelector('.drop-menu');
        var labelEl = wrap.querySelector('[data-multi-select-label]');
        var applyBtn = menu.querySelector('.drop-apply');
        var allLabel = wrap.getAttribute('data-all-label') || '';
        var checkboxes = Array.prototype.slice.call(menu.querySelectorAll('input[type="checkbox"]'));
        var options = Array.prototype.slice.call(menu.querySelectorAll('.drop-option'));
        var emptyEl = menu.querySelector('.drop-empty');
        var form = wrap.closest('form');
        // false pour un usage hors filtre de liste (voir multi_select_filter()) : la fermeture du
        // panneau ne doit alors pas soumettre le formulaire, seulement notifier le changement.
        var autoSubmit = wrap.getAttribute('data-auto-submit') !== '0';
        // Pas de floatMenu() ici (contrairement à initAutocompleteField) : ce panneau doit rester
        // un descendant du <form> de filtres pour que ses cases à cocher soient bien soumises —
        // le déplacer dans <body> les en détacherait. Positionné en CSS (position:relative sur
        // .drop), pas besoin d'un calcul de position en JS.
        var dirty = false;

        function updateLabel() {
            // Absent pour le déclencheur en champ de recherche (searchInput) : la sélection y est
            // reflétée par la liste de pièces sous le panneau (voir initLivraisonPiecesField()),
            // pas par le texte du champ, qui reste un simple filtre d'affichage.
            if (!labelEl) return;
            var checked = checkboxes.filter(function (cb) { return cb.checked; });
            if (!checked.length) {
                labelEl.textContent = allLabel;
            } else if (checked.length <= 2) {
                labelEl.textContent = checked.map(function (cb) { return cb.parentNode.textContent.trim(); }).join(', ');
            } else {
                labelEl.textContent = __('%d sélectionnés', checked.length);
            }
        }

        // Insensible aux accents (ex. "fenetre" doit retrouver "Fenêtre latérale") : diacritiques
        // décomposés puis retirés plutôt qu'une table de correspondance figée.
        function normalize(text) {
            return text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
        }

        function filterOptions() {
            if (!searchInput) return;
            var query = normalize(searchInput.value.trim());
            var visible = 0;
            options.forEach(function (opt) {
                var match = !query || normalize(opt.textContent + ' ' + (opt.getAttribute('data-groupe') || '')).indexOf(query) !== -1;
                opt.hidden = !match;
                if (match) visible++;
            });
            // Titres de catégorie (voir multi_select_filter($groupes)) : masqués quand aucune de leurs pièces ne correspond.
            var titreCourant = null;
            var titreVisible = false;
            menu.querySelectorAll('.drop-group, .drop-option').forEach(function (el) {
                if (el.classList.contains('drop-group')) {
                    if (titreCourant) titreCourant.hidden = !titreVisible;
                    titreCourant = el;
                    titreVisible = false;
                } else if (!el.hidden) {
                    titreVisible = true;
                }
            });
            if (titreCourant) titreCourant.hidden = !titreVisible;
            if (emptyEl) emptyEl.hidden = visible > 0;
        }

        function openMenu() {
            document.querySelectorAll('.drop-menu-anchored.open').forEach(function (m) { m.classList.remove('open'); });
            menu.classList.add('open');
            trigger.setAttribute('aria-expanded', 'true');
            if (searchInput) filterOptions();
        }

        function closeMenu(submitIfDirty) {
            if (!menu.classList.contains('open')) return;
            menu.classList.remove('open');
            trigger.setAttribute('aria-expanded', 'false');
            if (searchInput) searchInput.value = '';
            if (dirty) wrap.dispatchEvent(new CustomEvent('multiselect:apply', { bubbles: true }));
            if (submitIfDirty && dirty && autoSubmit && form) form.submit();
            dirty = false;
        }

        if (btn) {
            btn.addEventListener('click', function (event) {
                event.stopPropagation();
                if (menu.classList.contains('open')) closeMenu(true); else openMenu();
            });
        }

        if (searchInput) {
            // Ouvre la liste complète au clic/focus (comme initCombobox()), pas seulement ce qui
            // correspond au texte déjà affiché — la fermeture, elle, ne se fait que sur clic
            // extérieur/Échap/"Appliquer" (pas au blur, qui se déclenche aussi en cochant une case
            // du panneau, ce qui le refermerait avant que le clic n'atteigne la case).
            searchInput.addEventListener('focus', openMenu);
            searchInput.addEventListener('input', filterOptions);
            // Empêche la soumission native du formulaire (le champ de recherche est un simple
            // filtre d'affichage, pas une valeur soumise) — Escape reste propagé au document pour
            // fermer le panneau comme les autres touches.
            searchInput.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') event.preventDefault();
            });
        }

        checkboxes.forEach(function (cb) {
            cb.addEventListener('change', function () {
                dirty = true;
                updateLabel();
            });
        });

        if (applyBtn) {
            applyBtn.addEventListener('click', function () { closeMenu(true); });
        }

        document.addEventListener('click', function (event) {
            if (!wrap.contains(event.target)) closeMenu(true);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeMenu(true);
        });

        updateLabel();
    }

    document.querySelectorAll('[data-multi-select]').forEach(initMultiSelectFilter);

    // Pièces liées d'une livraison (formulaire d'ajout/modification) : le multi-select ci-dessus
    // (data-multi-select, data-auto-submit="0") coche les pièces, et cette fonction matérialise
    // chaque pièce cochée en une ligne (nom + coût réel + retrait) sous le menu, une fois le
    // panneau appliqué/fermé — voir multiselect:apply, déclenché par initMultiSelectFilter().
    function initLivraisonPiecesField(field) {
        var list = field.querySelector('[data-livraison-pieces-list]');
        if (!list) return;
        var couts = {};
        try { couts = JSON.parse(field.getAttribute('data-couts') || '{}'); } catch (e) { /* ignore */ }

        function checkboxes() {
            return Array.prototype.slice.call(field.querySelectorAll('input[name="piece_ids[]"]'));
        }

        function rowFor(id) {
            return list.querySelector('[data-piece-id="' + id + '"]');
        }

        function wireRemove(row) {
            var removeBtn = row.querySelector('[data-remove-piece]');
            removeBtn.addEventListener('click', function () { removePiece(removeBtn.getAttribute('data-remove-piece')); });
        }

        function addRow(id, nom) {
            if (rowFor(id)) return;
            var row = document.createElement('div');
            row.className = 'livraison-piece-row';
            row.setAttribute('data-livraison-piece-row', '');
            row.setAttribute('data-piece-id', id);
            row.innerHTML = '<a class="livraison-piece-nom truncate" href="/pieces#piece-' + id + '"></a>' +
                '<label class="livraison-piece-cout">' + __('Coût réel') +
                '<input type="number" step="0.01" min="0" name="cout_reel[' + id + ']" placeholder="—">€</label>' +
                '<button type="button" class="livraison-piece-remove" data-remove-piece="' + id + '" title="' + __('Retirer cette pièce de la livraison') + '" aria-label="' + __('Retirer cette pièce de la livraison') + '">' +
                    '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 11v6"/><path d="M14 11v6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg></button>';
            row.querySelector('.livraison-piece-nom').textContent = nom;
            var cout = couts[id];
            if (cout !== undefined && cout !== null) row.querySelector('input').value = cout;
            list.appendChild(row);
            wireRemove(row);
        }

        function removePiece(id) {
            var row = rowFor(id);
            if (row) row.remove();
            var cb = checkboxes().filter(function (c) { return c.value === String(id); })[0];
            if (cb && cb.checked) {
                cb.checked = false;
                cb.dispatchEvent(new Event('change'));
            }
        }

        function sync() {
            checkboxes().forEach(function (cb) {
                if (cb.checked) {
                    addRow(cb.value, cb.parentNode.textContent.trim());
                } else {
                    var row = rowFor(cb.value);
                    if (row) row.remove();
                }
            });
        }

        Array.prototype.slice.call(list.querySelectorAll('[data-livraison-piece-row]')).forEach(wireRemove);
        field.addEventListener('multiselect:apply', sync);
    }

    document.querySelectorAll('[data-livraison-pieces]').forEach(initLivraisonPiecesField);

    // Upload de la galerie photo : un jeu de champs (phase, tâche, date, légende) par
    // photo choisie, cloné depuis un <template> et réinitialisé pour l'autocomplete tâche.
    var galerieUploadForm = document.getElementById('galerie-upload-form');
    if (galerieUploadForm) {
        var galeriePhotosInput = document.getElementById('photos');
        var galerieItemsContainer = document.getElementById('galerie-upload-items');
        var galerieItemTemplate = document.getElementById('galerie-upload-item-template');
        var galerieApplyToutes = document.getElementById('galerie-apply-toutes');
        var galerieApplyBtn = document.getElementById('galerie-apply-btn');

        // Applique la valeur d'un <select> à toutes les photos du lot, y compris quand il est
        // déguisé en combobox texte (initAutocompleteField) : il faut alors aussi resynchroniser
        // le champ de saisie visible avec le libellé de l'option choisie.
        function setSelectValueEverywhere(container, selectorName, value) {
            if (value === '') return;
            container.querySelectorAll('select[name="' + selectorName + '"]').forEach(function (sel) {
                sel.value = value;
                var wrap = sel.closest('[data-autocomplete-field]');
                if (wrap) {
                    var proxy = wrap.querySelector('.drop-input');
                    var opt = sel.options[sel.selectedIndex];
                    if (proxy) proxy.value = (opt && opt.value !== '') ? opt.textContent : '';
                }
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        // Remplace le FileList du <input type="file"> par un sous-ensemble donné : un FileList
        // est en lecture seule, DataTransfer est le seul moyen d'en reconstruire un modifiable
        // (nécessaire pour qu'un fichier "retiré" du lot ne soit plus réellement envoyé).
        function syncPhotosInput(files) {
            var dt = new DataTransfer();
            files.forEach(function (file) { dt.items.add(file); });
            galeriePhotosInput.files = dt.files;
        }

        function renderUploadItems(files) {
            galerieItemsContainer.innerHTML = '';
            files.forEach(function (file, index) {
                var clone = galerieItemTemplate.content.cloneNode(true);
                var thumb = clone.querySelector('.galerie-upload-item-thumb');
                var name = clone.querySelector('.galerie-upload-item-name');
                var removeBtn = clone.querySelector('.galerie-upload-item-remove');
                name.textContent = file.name;
                if (file.type.indexOf('image/') === 0) {
                    thumb.src = URL.createObjectURL(file);
                }
                removeBtn.addEventListener('click', function () {
                    var next = files.slice();
                    next.splice(index, 1);
                    syncPhotosInput(next);
                    renderUploadItems(next);
                });
                galerieItemsContainer.appendChild(clone);
            });
            galerieItemsContainer.querySelectorAll('[data-autocomplete-field]').forEach(initAutocompleteField);
            if (galerieApplyToutes) {
                galerieApplyToutes.classList.toggle('is-active', files.length > 1);
            }
        }

        galeriePhotosInput.addEventListener('change', function () {
            renderUploadItems(Array.prototype.slice.call(galeriePhotosInput.files));
        });

        // Zone de dépôt : glisser-déposer des photos (JPEG, PNG, WebP) ou clic pour ouvrir le sélecteur de fichiers.
        var galerieDepot = document.getElementById('galerie-depot');
        if (galerieDepot) {
            ['dragenter', 'dragover'].forEach(function (nom) {
                galerieDepot.addEventListener(nom, function (event) { event.preventDefault(); galerieDepot.classList.add('is-over'); });
            });
            galerieDepot.addEventListener('dragleave', function (event) {
                if (!galerieDepot.contains(event.relatedTarget)) galerieDepot.classList.remove('is-over');
            });
            galerieDepot.addEventListener('drop', function (event) {
                event.preventDefault();
                galerieDepot.classList.remove('is-over');
                var images = Array.prototype.filter.call(event.dataTransfer.files, function (file) { return /^image\/(jpeg|png|webp)$/.test(file.type); });
                if (!images.length) return;
                syncPhotosInput(images);
                renderUploadItems(images);
            });
        }

        if (galerieApplyBtn) {
            galerieApplyBtn.addEventListener('click', function () {
                var phaseSelect = document.getElementById('galerie-apply-phase');
                var taskSelect = document.getElementById('galerie-apply-task__select') || document.getElementById('galerie-apply-task');
                setSelectValueEverywhere(galerieItemsContainer, 'phase_id[]', phaseSelect ? phaseSelect.value : '');
                setSelectValueEverywhere(galerieItemsContainer, 'task_id[]', taskSelect ? taskSelect.value : '');
            });
        }
    }

    // Sélection multiple dans la galerie photo : barre d'actions groupées (compteur,
    // suppression, annulation) qui apparaît dès qu'au moins une photo est cochée.
    var galerieCheckboxes = Array.prototype.slice.call(document.querySelectorAll('.galerie-select-checkbox'));
    if (galerieCheckboxes.length) {
        var galerieBulkBar = document.getElementById('galerie-bulk-bar');
        var galerieBulkCount = document.getElementById('galerie-bulk-count');
        var galerieBulkForm = document.getElementById('galerie-bulk-form');
        var galerieBulkClear = document.getElementById('galerie-bulk-clear');

        var updateGalerieBulkBar = function () {
            var checked = galerieCheckboxes.filter(function (cb) { return cb.checked; });
            var n = checked.length;
            galerieBulkBar.classList.toggle('is-active', n > 0);
            var compareBtn = document.getElementById('galerie-compare-open');
            if (compareBtn) compareBtn.hidden = n < 2;
            document.documentElement.classList.toggle('galerie-selecting', n > 0);
            galerieBulkCount.textContent = _n('%d photo sélectionnée', '%d photos sélectionnées', n);
            galerieBulkForm.setAttribute('data-confirm', n > 1 ? __('Supprimer ces %d photos ?', n) : __('Supprimer cette photo ?'));
        };

        galerieCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', updateGalerieBulkBar);
        });

        if (galerieBulkClear) {
            galerieBulkClear.addEventListener('click', function () {
                galerieCheckboxes.forEach(function (cb) { cb.checked = false; });
                updateGalerieBulkBar();
            });
        }

        // Modifier la sélection : rejoue les ids cochés dans le popover d'édition groupée
        // sous forme de champs cachés (les cases à cocher ne peuvent être liées qu'à un seul
        // <form> via l'attribut form="", déjà pris par le formulaire de suppression).
        var galerieBulkEditOpen = document.getElementById('galerie-bulk-edit-open');
        var galerieBulkEditDialog = document.getElementById('galerie-bulk-edit');
        var galerieBulkEditIds = document.getElementById('galerie-bulk-edit-ids');
        if (galerieBulkEditOpen && galerieBulkEditDialog && galerieBulkEditIds) {
            galerieBulkEditOpen.addEventListener('click', function () {
                var checked = galerieCheckboxes.filter(function (cb) { return cb.checked; });
                if (!checked.length) return;
                galerieBulkEditIds.innerHTML = '';
                checked.forEach(function (cb) {
                    var hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'photo_ids[]';
                    hidden.value = cb.value;
                    galerieBulkEditIds.appendChild(hidden);
                });
                galerieBulkEditDialog.showModal();
            });
        }
    }

    // Visionneuse de la galerie photo (lightbox) : ouverture au clic sur une vignette,
    // navigation précédente/suivante (boutons, flèches clavier) parmi toutes les photos.
    var lightbox = document.getElementById('galerie-lightbox');
    if (lightbox) {
        var allThumbs = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'));
        // Seules les photos visibles (filtre « Favoris » inclus) sont parcourues par la visionneuse.
        var thumbs = allThumbs;
        var lbStrip = lightbox.querySelector('.lightbox-strip');
        var lbIndex = 0;
        var showLightboxPhoto;
        // Recalcule la liste (ordre du DOM : phase ou date, filtres appliqués) et le bandeau de miniatures.
        var refreshThumbs = function () {
            thumbs = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox]'))
                .filter(function (a) { return a.offsetParent !== null; });
            if (!lbStrip) return;
            lbStrip.innerHTML = '';
            thumbs.forEach(function (a, i) {
                var mini = document.createElement('img');
                mini.src = a.querySelector('img').getAttribute('src');
                mini.alt = '';
                mini.addEventListener('click', function () { showLightboxPhoto(i); });
                lbStrip.appendChild(mini);
            });
        };
        var lbImage = lightbox.querySelector('.lightbox-image');
        var lbPrev = lightbox.querySelector('.lightbox-prev');
        var lbNext = lightbox.querySelector('.lightbox-next');

        var setLightboxField = function (className, value) {
            var el = lightbox.querySelector('.' + className);
            el.textContent = value || '';
            el.closest('.lightbox-field').classList.toggle('is-set', !!value);
        };

        showLightboxPhoto = function (index) {
            if (!thumbs.length) return;
            lbIndex = (index + thumbs.length) % thumbs.length;
            var t = thumbs[lbIndex];
            lbImage.src = t.getAttribute('href');
            lbImage.alt = t.getAttribute('data-legende') || '';
            lbImage.style.animation = 'none';
            void lbImage.offsetWidth;
            lbImage.style.animation = '';
            var lbCounter = lightbox.querySelector('.lightbox-counter');
            if (lbCounter) lbCounter.textContent = (lbIndex + 1) + ' / ' + thumbs.length;
            setLightboxField('lightbox-phase', t.getAttribute('data-phase'));
            setLightboxField('lightbox-tache', t.getAttribute('data-tache'));
            setLightboxField('lightbox-legende', t.getAttribute('data-legende'));
            setLightboxField('lightbox-date', t.getAttribute('data-date'));
            var multiple = thumbs.length > 1;
            lbPrev.style.display = multiple ? '' : 'none';
            lbNext.style.display = multiple ? '' : 'none';
            if (lbStrip) {
                Array.prototype.forEach.call(lbStrip.children, function (mini, i) {
                    mini.classList.toggle('is-current', i === lbIndex);
                    if (i === lbIndex) mini.scrollIntoView({ inline: 'center', block: 'nearest' });
                });
            }
        };

        // Balayage tactile : glisser vers la gauche/droite change de photo.
        var swipeX = null;
        var swipeZone = lightbox.querySelector('.lightbox-image-wrap');
        swipeZone.addEventListener('touchstart', function (e) { swipeX = e.changedTouches[0].clientX; }, { passive: true });
        swipeZone.addEventListener('touchend', function (e) {
            if (swipeX === null) return;
            var dx = e.changedTouches[0].clientX - swipeX;
            swipeX = null;
            if (Math.abs(dx) > 50) showLightboxPhoto(lbIndex + (dx < 0 ? 1 : -1));
        }, { passive: true });

        allThumbs.forEach(function (thumb) {
            thumb.addEventListener('click', function (event) {
                event.preventDefault();
                refreshThumbs();
                showLightboxPhoto(thumbs.indexOf(thumb));
                lightbox.showModal();
            });
        });

        lbPrev.addEventListener('click', function () { showLightboxPhoto(lbIndex - 1); });
        lbNext.addEventListener('click', function () { showLightboxPhoto(lbIndex + 1); });
        lightbox.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') showLightboxPhoto(lbIndex - 1);
            if (event.key === 'ArrowRight') showLightboxPhoto(lbIndex + 1);
        });

        // Photo au hasard et diaporama automatique (arrêté à la fermeture de la visionneuse).
        var slideshowTimer = null;
        var slideshowBtn = document.getElementById('galerie-slideshow');
        var stopSlideshow = function () {
            if (slideshowTimer) { clearInterval(slideshowTimer); slideshowTimer = null; }
            if (slideshowBtn) slideshowBtn.innerHTML = slideshowBtn.getAttribute('data-play-html');
        };
        lightbox.addEventListener('close', stopSlideshow);

        var randomBtn = document.getElementById('galerie-random');
        if (randomBtn) {
            randomBtn.addEventListener('click', function () {
                refreshThumbs();
                showLightboxPhoto(Math.floor(Math.random() * thumbs.length));
                lightbox.showModal();
            });
        }
        if (slideshowBtn) {
            slideshowBtn.setAttribute('data-play-html', slideshowBtn.innerHTML);
            slideshowBtn.addEventListener('click', function () {
                refreshThumbs();
                showLightboxPhoto(0);
                lightbox.showModal();
                slideshowTimer = setInterval(function () { showLightboxPhoto(lbIndex + 1); }, 3000);
            });
        }
    }

    // Filtres de la galerie : favoris, phase (pastilles), tri, mode « par phase » / « par date »,
    // repli des cartes de phase, cœur par photo (AJAX), parallaxe du bandeau « photo du jour ».
    var galerieItems = Array.prototype.slice.call(document.querySelectorAll('.galerie-item'));
    if (galerieItems.length) {
        var galerieState = { fav: false, phase: '', sort: 'asc', view: 'phase' };
        var cardsRoot = document.getElementById('galerie-cards');
        var timelineRoot = document.getElementById('galerie-timeline');
        var favFilterBtn = document.getElementById('galerie-fav-filter');
        var favCountEl = favFilterBtn ? favFilterBtn.querySelector('.galerie-fav-count') : null;
        var csrfInput = document.querySelector('#galerie-bulk-form input[name="_csrf"]');

        // Position d'origine (ordre serveur) et grille d'origine de chaque photo.
        var homeGrids = Array.prototype.slice.call(document.querySelectorAll('#galerie-cards .galerie-grid'));
        galerieItems.forEach(function (item, i) {
            item.setAttribute('data-pos', i);
            item.homeGrid = item.parentNode;
        });
        var isoOf = function (item) { return item.querySelector('[data-lightbox]').getAttribute('data-iso') || ''; };
        var sortItems = function (list) {
            return list.slice().sort(function (a, b) {
                var ia = isoOf(a), ib = isoOf(b);
                if (ia === ib) return (+a.getAttribute('data-pos')) - (+b.getAttribute('data-pos'));
                return galerieState.sort === 'desc' ? (ia < ib ? 1 : -1) : (ia < ib ? -1 : 1);
            });
        };
        var monthLabel = function (iso) {
            var d = new Date(iso + 'T12:00:00');
            return isNaN(d) ? __('Date inconnue') : I18N.formatDateLong(d, { month: 'long', year: 'numeric' });
        };

        // Remet les photos dans leur grille de phase (triées), ou les répartit par mois.
        var layoutItems = function () {
            if (galerieState.view === 'date') {
                timelineRoot.innerHTML = '';
                var months = {};
                var order = [];
                sortItems(galerieItems).forEach(function (item) {
                    var key = isoOf(item).slice(0, 7);
                    if (!months[key]) {
                        var sec = document.createElement('section');
                        sec.className = 'galerie-month';
                        sec.innerHTML = '<h3></h3><div class="galerie-grid"></div>';
                        sec.querySelector('h3').textContent = monthLabel(isoOf(item));
                        timelineRoot.appendChild(sec);
                        months[key] = sec;
                        order.push(key);
                    }
                    months[key].querySelector('.galerie-grid').appendChild(item);
                });
                order.forEach(function (key) {
                    var n = months[key].querySelectorAll('.galerie-item').length;
                    var badge = document.createElement('span');
                    badge.textContent = _n('%d photo', '%d photos', n);
                    months[key].querySelector('h3').appendChild(badge);
                });
            } else {
                homeGrids.forEach(function (grid) {
                    var mine = galerieItems.filter(function (it) { return it.homeGrid === grid; });
                    sortItems(mine).forEach(function (it) { grid.appendChild(it); });
                });
                timelineRoot.innerHTML = '';
            }
            cardsRoot.hidden = galerieState.view === 'date';
            timelineRoot.hidden = galerieState.view !== 'date';
        };

        // Masque les photos filtrées puis les grilles, cartes et mois devenus vides.
        var applyGalerieFilters = function () {
            galerieItems.forEach(function (item) {
                var hide = (galerieState.fav && !item.classList.contains('is-fav'))
                    || (galerieState.phase && item.getAttribute('data-phase') !== galerieState.phase);
                item.classList.toggle('is-hidden-item', !!hide);
            });
            var anyVisible = function (root) { return !!root.querySelector('.galerie-item:not(.is-hidden-item)'); };
            document.querySelectorAll('.galerie-card').forEach(function (card) {
                card.querySelectorAll('.galerie-grid').forEach(function (grid) {
                    var has = anyVisible(grid);
                    grid.classList.toggle('is-hidden-item', !has);
                    var heading = grid.previousElementSibling;
                    if (heading && heading.classList.contains('galerie-tache-heading')) heading.classList.toggle('is-hidden-item', !has);
                });
                card.classList.toggle('is-hidden-item', !anyVisible(card));
            });
            document.querySelectorAll('.galerie-month').forEach(function (m) { m.classList.toggle('is-hidden-item', !anyVisible(m)); });
        };

        var setPhaseFilter = function (phase) {
            galerieState.phase = phase;
            document.querySelectorAll('[data-phase-filter]').forEach(function (chip) {
                chip.classList.toggle('is-active', chip.getAttribute('data-phase-filter') === phase);
            });
            applyGalerieFilters();
        };

        document.querySelectorAll('[data-phase-filter]').forEach(function (chip) {
            chip.addEventListener('click', function () { setPhaseFilter(chip.getAttribute('data-phase-filter')); });
        });
        var sortSelect = document.getElementById('galerie-sort');
        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                galerieState.sort = sortSelect.value;
                layoutItems();
                applyGalerieFilters();
            });
        }
        document.querySelectorAll('[data-view]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                galerieState.view = btn.getAttribute('data-view');
                document.querySelectorAll('[data-view]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
                layoutItems();
                applyGalerieFilters();
            });
        });

        // Repli / dépli des cartes de phase (la frise de miniatures reste visible une fois repliée).
        document.querySelectorAll('.galerie-card-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var card = btn.closest('.galerie-card');
                var collapsed = card.classList.toggle('is-collapsed');
                btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            });
        });

        if (favFilterBtn) {
            favFilterBtn.addEventListener('click', function () {
                galerieState.fav = !galerieState.fav;
                favFilterBtn.setAttribute('aria-pressed', galerieState.fav ? 'true' : 'false');
                applyGalerieFilters();
            });
        }

        document.querySelectorAll('.galerie-fav').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var item = btn.closest('.galerie-item');
                var body = new FormData();
                body.append('_csrf', csrfInput ? csrfInput.value : '');
                fetch(btn.getAttribute('data-fav-url'), { method: 'POST', body: body, headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.ok) return;
                        item.classList.toggle('is-fav', data.favori);
                        btn.classList.remove('pop');
                        void btn.offsetWidth;
                        if (data.favori) btn.classList.add('pop');
                        if (favCountEl) favCountEl.textContent = document.querySelectorAll('.galerie-item.is-fav').length;
                        applyGalerieFilters();
                    });
            });
        });

    }

    // Comparateur avant/après : au moins deux photos cochées ; on choisit laquelle est « avant » et
    // laquelle est « après » (par défaut la plus ancienne et la plus récente). La barre centrale se
    // fait glisser à la souris, au doigt ou aux flèches du clavier.
    var compareOpen = document.getElementById('galerie-compare-open');
    var compareDialog = document.getElementById('galerie-compare');
    if (compareOpen && compareDialog) {
        var stage = compareDialog.querySelector('.compare-stage');
        var handle = compareDialog.querySelector('.compare-handle');
        var pickBefore = compareDialog.querySelector('.compare-pick-before');
        var pickAfter = compareDialog.querySelector('.compare-pick-after');
        var comparePhotos = [];

        var setComparePos = function (pct) {
            pct = Math.max(0, Math.min(100, pct));
            stage.style.setProperty('--pos', pct + '%');
            handle.setAttribute('aria-valuenow', Math.round(pct));
        };
        var renderCompare = function () {
            var b = comparePhotos[+pickBefore.value];
            var a = comparePhotos[+pickAfter.value];
            compareDialog.querySelector('.compare-before').src = b.src;
            compareDialog.querySelector('.compare-after').src = a.src;
            compareDialog.querySelector('.compare-tag-before').textContent = __('Avant · %s', b.date);
            compareDialog.querySelector('.compare-tag-after').textContent = __('Après · %s', a.date);
        };
        pickBefore.addEventListener('change', renderCompare);
        pickAfter.addEventListener('change', renderCompare);

        var dragging = false;
        var moveFromEvent = function (e) {
            var r = stage.getBoundingClientRect();
            setComparePos((e.clientX - r.left) / r.width * 100);
        };
        stage.addEventListener('pointerdown', function (e) {
            dragging = true;
            stage.setPointerCapture(e.pointerId);
            moveFromEvent(e);
            e.preventDefault();
        });
        stage.addEventListener('pointermove', function (e) { if (dragging) moveFromEvent(e); });
        var stopDrag = function () { dragging = false; };
        stage.addEventListener('pointerup', stopDrag);
        stage.addEventListener('pointercancel', stopDrag);
        handle.addEventListener('keydown', function (e) {
            var cur = +handle.getAttribute('aria-valuenow');
            if (e.key === 'ArrowLeft') { setComparePos(cur - 5); e.preventDefault(); }
            if (e.key === 'ArrowRight') { setComparePos(cur + 5); e.preventDefault(); }
        });

        compareOpen.addEventListener('click', function () {
            comparePhotos = Array.prototype.slice.call(document.querySelectorAll('.galerie-select-checkbox:checked')).map(function (cb) {
                var a = cb.closest('.galerie-item').querySelector('[data-lightbox]');
                return {
                    src: a.getAttribute('href'),
                    iso: a.getAttribute('data-iso') || '',
                    date: a.getAttribute('data-date') || '',
                    id: +a.getAttribute('data-id'),
                    label: (a.getAttribute('data-date') || '') + ' — ' + (a.getAttribute('data-legende') || a.getAttribute('data-tache') || a.getAttribute('data-phase') || '')
                };
            });
            if (comparePhotos.length < 2) return;
            comparePhotos.sort(function (a, b) { return a.iso === b.iso ? a.id - b.id : (a.iso < b.iso ? -1 : 1); });
            [pickBefore, pickAfter].forEach(function (sel) {
                sel.innerHTML = '';
                comparePhotos.forEach(function (p, i) {
                    var opt = document.createElement('option');
                    opt.value = i;
                    opt.textContent = p.label;
                    sel.appendChild(opt);
                });
            });
            pickBefore.value = 0;
            pickAfter.value = comparePhotos.length - 1;
            renderCompare();
            setComparePos(50);
            compareDialog.showModal();
        });
    }

    // Assistant d'onboarding (création du premier van) : découpe le formulaire en
    // "slides" navigables au clic. Les boutons Suivant/Précédent ne font qu'afficher
    // une section à la fois ; seuls Enregistrer et Passer soumettent réellement le
    // formulaire (boutons reliés via l'attribut form="vehicule-form", même s'ils ne
    // sont pas physiquement à l'intérieur de la balise <form>).
    var onboardingSlidesRoot = document.getElementById('onboarding-slides');
    if (onboardingSlidesRoot) {
        var obSlides = Array.prototype.slice.call(onboardingSlidesRoot.querySelectorAll('.onboarding-slide'));
        var obDots = Array.prototype.slice.call(document.querySelectorAll('.onboarding-dot'));
        var obBack = document.getElementById('onboarding-back');
        var obNext = document.getElementById('onboarding-next');
        var obSubmit = document.getElementById('onboarding-submit');
        var obForm = document.getElementById('vehicule-form');
        var obIndex = 0;

        // Le bouton "Suivant" ne soumet pas le formulaire (type="button"), donc il ne
        // déclenche jamais la validation native du navigateur : on la rejoue nous-mêmes.
        // Les slides masquées sont en display:none, donc déjà exclues de checkValidity()
        // par le navigateur — seuls les champs de l'étape affichée comptent ici.
        var updateOnboardingNextState = function () {
            if (obNext) { obNext.disabled = !!obForm && !obForm.checkValidity(); }
        };
        if (obForm) {
            obForm.addEventListener('input', updateOnboardingNextState);
            obForm.addEventListener('change', updateOnboardingNextState);
        }

        var hashMatch = /^#slide-(\d+)$/.exec(window.location.hash);
        if (hashMatch) {
            var wanted = parseInt(hashMatch[1], 10) - 1;
            if (wanted >= 0 && wanted < obSlides.length) { obIndex = wanted; }
        }

        var showOnboardingSlide = function (index) {
            obIndex = Math.max(0, Math.min(index, obSlides.length - 1));
            obSlides.forEach(function (slide, i) { slide.classList.toggle('is-active', i === obIndex); });
            obDots.forEach(function (dot, i) {
                dot.classList.toggle('is-active', i === obIndex);
                dot.classList.toggle('is-done', i < obIndex);
            });
            var isLast = obIndex === obSlides.length - 1;
            if (obBack) { obBack.style.visibility = obIndex === 0 ? 'hidden' : 'visible'; }
            if (obNext) { obNext.hidden = isLast; }
            if (obSubmit) { obSubmit.hidden = !isLast; }
            history.replaceState(null, '', '#slide-' + (obIndex + 1));
            onboardingSlidesRoot.scrollTop = 0;
            updateOnboardingNextState();
        };

        // Revérifiée ici en plus de l'état "disabled" du bouton : celui-ci ne se recalcule
        // qu'sur les évènements input/change, ce qui laisse une fenêtre (ex. clic très rapide
        // juste après la frappe) où il pourrait ne pas encore être à jour. Ce contrôle au clic
        // est donc la garantie réelle, l'attribut disabled n'étant qu'un signal visuel anticipé.
        var canLeaveCurrentSlide = function () {
            if (obForm && !obForm.checkValidity()) {
                obForm.reportValidity();
                return false;
            }
            return true;
        };

        if (obBack) { obBack.addEventListener('click', function () { showOnboardingSlide(obIndex - 1); }); }
        if (obNext) {
            obNext.addEventListener('click', function () {
                if (!canLeaveCurrentSlide()) return;
                showOnboardingSlide(obIndex + 1);
            });
        }
        obDots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                if (i > obIndex && !canLeaveCurrentSlide()) return;
                showOnboardingSlide(i);
            });
        });

        showOnboardingSlide(obIndex);
    }
})();

// Signets : fenêtre d'ajout (analyse automatique d'un lien collé ou déposé, extraction côté serveur
// du titre/description/prix/illustrations), fiche à confirmer, fenêtre d'édition partagée, copie du
// lien, reclassement par glisser-déposer et sections repliables. IIFE séparée (plutôt que rattachée
// à celle au-dessus) car elle ne concerne que la page /signets et relit elle-même le jeton CSRF,
// exactement comme le glisser-déposer de réordonnancement plus haut dans ce fichier.
(function () {
    'use strict';

    var preview = document.getElementById('signet-preview');
    if (!preview) return;

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var base = window.APP_BASE || '';

    var urlInput = document.getElementById('signet-url-input');
    var analyseBtn = document.getElementById('signet-url-analyser');
    var statusEl = document.getElementById('signet-status');
    var loadingEl = document.getElementById('signet-loading');
    var fiche = document.getElementById('signet-fiche');
    var ouvreur = document.querySelector('[data-open-popover="signet-preview"]');
    var urlHidden = document.getElementById('signet-url-hidden');
    var titreInput = document.getElementById('signet-titre');
    var prixInput = document.getElementById('signet-prix');
    var statutSelect = document.getElementById('signet-statut');
    var descriptionInput = document.getElementById('signet-description');
    var notesInput = document.getElementById('signet-notes');
    var imagesWrap = document.getElementById('signet-images');
    var heroEl = document.getElementById('signet-preview-hero');
    var heroImg = document.getElementById('signet-preview-img');
    var siteEl = document.getElementById('signet-site');
    var openLink = document.getElementById('signet-open-link');
    var cancelBtn = document.getElementById('signet-cancel');
    var categorieSelect = document.getElementById('signet-categorie');
    var moreDetails = preview.querySelector('.signet-more');
    var bookmarkletBox = document.querySelector('.signet-bookmarklet-box');

    // Id de la carte en cours de glissement (reclassement) : permet à la zone de dépôt d'un lien, qui
    // écoute toute la page, d'ignorer les cartes.
    var draggingCardId = null;

    // La fenêtre s'ouvre sur le seul champ d'adresse ; la fiche à confirmer n'apparaît qu'une fois le lien analysé.
    function reinitialiser() {
        urlInput.value = '';
        urlHidden.value = '';
        fiche.hidden = true;
        setStatus('');
        setLoading(false);
    }
    preview.addEventListener('close', reinitialiser);
    // Le bouton rond ouvre la fenêtre (gestionnaire générique plus haut) : le curseur va dans le champ d'adresse.
    if (ouvreur) ouvreur.addEventListener('click', function () { urlInput.focus(); });

    // Pose la valeur d'un <select> caché et prévient le formulaire (change) : les pastilles
    // statut/catégorie (voir form[data-tache-form] plus haut) se recalent dessus.
    function poserValeur(select, valeur) {
        select.value = valeur;
        if (select.value !== valeur) select.value = '';
        select.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function setStatus(text, isError) {
        statusEl.textContent = text || '';
        statusEl.classList.toggle('text-danger', !!isError);
    }

    function setLoading(on) {
        loadingEl.hidden = !on;
        analyseBtn.disabled = !!on;
    }

    // Site qui bloque la récupération automatique (échec de la requête, ou page récupérée mais
    // vide de tout contenu exploitable — voir le flag "pauvre" de signet_parse_html(), typique
    // d'un mur anti-robot) : plutôt que d'ouvrir un formulaire à remplir à la main avec des champs
    // vides, on renvoie directement vers le bookmarklet, seul moyen fiable de lire la vraie page.
    function suggererBookmarklet(raison) {
        setStatus(__('%s Utilisez plutôt le bookmarklet « + Ajouter à Signets » ci-dessous, depuis la page du produit.', raison), true);
        if (bookmarkletBox) {
            bookmarkletBox.classList.add('is-suggested');
            setTimeout(function () { bookmarkletBox.classList.remove('is-suggested'); }, 2600);
        }
    }

    // "12,50 €", "1 234.5", 12.5 ou chaîne du bookmarklet -> nombre (ou null).
    function prixDepuis(raw) {
        if (raw === null || raw === undefined || raw === '') return null;
        if (typeof raw === 'number') return raw > 0 ? raw : null;
        var s = String(raw).replace(/[^\d.,]/g, '');
        s = /,\d{1,2}$/.test(s) ? s.replace(/\./g, '').replace(',', '.') : s.replace(/,/g, '');
        var m = s.match(/\d+(\.\d+)?/);
        var v = m ? parseFloat(m[0]) : NaN;
        return isNaN(v) || v <= 0 ? null : Math.round(v * 100) / 100;
    }

    function afficherHero(src) {
        if (!src) {
            heroImg.hidden = true;
            heroImg.removeAttribute('src');
            heroEl.classList.add('is-empty');
            return;
        }
        heroEl.classList.remove('is-empty');
        heroImg.referrerPolicy = 'no-referrer';
        heroImg.onerror = function () { heroImg.hidden = true; heroEl.classList.add('is-empty'); };
        heroImg.onload = function () { heroImg.hidden = false; heroEl.classList.remove('is-empty'); };
        heroImg.src = src;
    }

    function renderImages(images) {
        imagesWrap.innerHTML = '';
        var noneLabel = document.createElement('label');
        noneLabel.className = 'signet-image-option signet-image-none';
        var noneInput = document.createElement('input');
        noneInput.type = 'radio';
        noneInput.name = 'image_url';
        noneInput.value = '';
        noneInput.addEventListener('change', function () { afficherHero(null); });
        noneLabel.appendChild(noneInput);
        noneLabel.appendChild(document.createTextNode(__('Aucune image')));
        imagesWrap.appendChild(noneLabel);

        (images || []).forEach(function (src, index) {
            var label = document.createElement('label');
            label.className = 'signet-image-option';
            var input = document.createElement('input');
            input.type = 'radio';
            input.name = 'image_url';
            input.value = src;
            if (index === 0) input.checked = true;
            input.addEventListener('change', function () { afficherHero(src); });
            var img = document.createElement('img');
            img.className = 'cover';
            img.src = src;
            img.alt = '';
            img.loading = 'lazy';
            img.referrerPolicy = 'no-referrer';
            label.appendChild(input);
            label.appendChild(img);
            imagesWrap.appendChild(label);
        });

        if (!images || !images.length) {
            noneInput.checked = true;
            afficherHero(null);
        } else {
            afficherHero(images[0]);
        }
    }

    function remplirApercu(data) {
        setStatus('');
        urlHidden.value = data.url || '';
        titreInput.value = data.titre || '';
        var prix = prixDepuis(data.prix);
        prixInput.value = prix !== null ? prix : '';
        poserValeur(statutSelect, 'a_voir');
        descriptionInput.value = data.description || '';
        notesInput.value = '';
        urlInput.value = data.url || '';
        poserValeur(categorieSelect, String(data.categorie_id || ''));
        if (moreDetails) moreDetails.open = false;
        siteEl.textContent = data.site_nom || '—';
        openLink.href = data.url || '#';
        renderImages(data.images);
        fiche.hidden = false;
        if (!preview.open) preview.showModal();
        titreInput.focus();
    }

    var analyseEnCours = null;
    function extraireUrl(url) {
        if (!url) return;
        if (analyseEnCours === url) return;
        analyseEnCours = url;
        urlInput.value = url;
        fiche.hidden = true;
        if (!preview.open) preview.showModal();
        setStatus(__('Analyse de la page en cours…'));
        setLoading(true);

        var body = new URLSearchParams();
        body.set('_csrf', csrfToken);
        body.set('url', url);

        fetch(base + '/signets/extraire', { method: 'POST', body: body })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (data) {
                if (!data || !data.ok) {
                    suggererBookmarklet((data && data.erreur) || __("Impossible d'analyser cette page."));
                    return;
                }
                if (data.pauvre) {
                    suggererBookmarklet(__('Ce site bloque la récupération automatique.'));
                    return;
                }
                remplirApercu(data);
            })
            .catch(function () { suggererBookmarklet(__("Impossible d'analyser cette page.")); })
            .then(function () { analyseEnCours = null; setLoading(false); });
    }

    analyseBtn.addEventListener('click', function () {
        var url = urlInput.value.trim();
        if (!url) { setStatus(__("Collez ou glissez un lien à analyser."), true); urlInput.focus(); return; }
        extraireUrl(url);
    });
    urlInput.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); analyseBtn.click(); }
    });
    // Collage dans le champ : l'analyse démarre seule, sans devoir cliquer sur « Analyser ».
    urlInput.addEventListener('paste', function () {
        setTimeout(function () {
            var v = urlInput.value.trim();
            if (/^https?:\/\/\S+$/i.test(v)) extraireUrl(v);
        }, 0);
    });

    // Collage (Ctrl+V) n'importe où sur la page, hors champ de saisie et fenêtre ouverte : un lien
    // complet ouvre la fenêtre d'ajout et lance l'analyse.
    document.addEventListener('paste', function (event) {
        var t = event.target;
        if (t && (/^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName) || t.isContentEditable)) return;
        if (document.querySelector('dialog[open]')) return;
        var data = event.clipboardData || window.clipboardData;
        var text = data ? String(data.getData('text') || '').trim() : '';
        if (!/^https?:\/\/\S+$/i.test(text)) return;
        event.preventDefault();
        extraireUrl(text);
    });

    // Dépôt d'un lien (barre d'adresse, autre onglet) n'importe où sur la page : ouvre la fenêtre d'ajout
    // et lance l'analyse. Les cartes qu'on reclasse et les fichiers (illustration) ne sont pas concernés.
    function lienGlisse(event) {
        if (draggingCardId !== null || !event.dataTransfer) return false;
        var types = Array.prototype.slice.call(event.dataTransfer.types || []);
        if (types.indexOf('Files') !== -1) return false;
        if (/^(INPUT|TEXTAREA)$/.test((event.target && event.target.tagName) || '')) return false;
        if (document.querySelector('dialog[open]:not(#signet-preview)')) return false;
        return types.indexOf('text/uri-list') !== -1 || types.indexOf('text/plain') !== -1;
    }
    document.addEventListener('dragover', function (event) {
        if (!lienGlisse(event)) return;
        event.preventDefault();
        if (ouvreur) ouvreur.classList.add('is-dragover');
    });
    document.addEventListener('dragleave', function (event) {
        if (!event.relatedTarget && ouvreur) ouvreur.classList.remove('is-dragover');
    });
    document.addEventListener('drop', function (event) {
        if (ouvreur) ouvreur.classList.remove('is-dragover');
        if (!lienGlisse(event)) return;
        event.preventDefault();
        var dt = event.dataTransfer;
        var raw = (dt.getData('text/uri-list') || dt.getData('text/plain') || '').trim();
        // text/uri-list peut contenir plusieurs lignes et des commentaires (préfixés "#") :
        // ne garder que la première URL exploitable.
        var url = raw.split(/\r?\n/).map(function (l) { return l.trim(); })
            .filter(function (l) { return l && l[0] !== '#'; })[0];
        if (!url) {
            if (!preview.open) preview.showModal();
            setStatus(__('Déposez un lien (URL), pas un fichier.'), true);
            return;
        }
        extraireUrl(url);
    });

    cancelBtn.addEventListener('click', function () { preview.close(); });

    // Retour du bookmarklet (voir signet_bookmarklet_href()) : les infos lues dans la vraie page
    // du site tiers arrivent via le fragment d'URL (jamais envoyé au serveur), dans la même
    // forme que la réponse de /signets/extraire — remplirApercu() ne fait donc aucune différence
    // entre les deux origines.
    (function () {
        var hash = window.location.hash || '';
        if (hash.indexOf('#signet=') !== 0) return;
        history.replaceState(null, '', window.location.pathname + window.location.search);
        var data;
        try {
            data = JSON.parse(decodeURIComponent(hash.slice('#signet='.length)));
        } catch (e) {
            return;
        }
        if (!data || !data.url) return;
        remplirApercu(data);
    })();

    // --- Fenêtre d'édition partagée : remplie depuis le data-signet de la carte cliquée ---------
    var editDialog = document.getElementById('edit-signet');
    var editForm = document.getElementById('signet-edit-form');

    function ouvrirEdition(id) {
        if (!editDialog || !editForm) return;
        var card = document.querySelector('.signet-card[data-signet-id="' + id + '"]');
        if (!card) return;
        var d;
        try { d = JSON.parse(card.getAttribute('data-signet')); } catch (e) { return; }

        var f = editForm.elements;
        editForm.action = base + '/signets/' + d.id;
        f['titre'].value = d.titre || '';
        f['url'].value = d.url || '';
        poserValeur(f['categorie_id'], d.categorie_id === null ? '' : String(d.categorie_id));
        poserValeur(f['statut'], d.statut || 'a_voir');
        f['prix'].value = d.prix === null ? '' : d.prix;
        poserValeur(f['task_id'], d.task_id === null ? '' : String(d.task_id));
        // Le champ de recherche de tâche (initAutocompleteField) ne relit pas le <select> : on recopie son libellé.
        var tacheSaisie = editForm.querySelector('[data-autocomplete-field] .drop-input');
        if (tacheSaisie) {
            var tacheOption = f['task_id'].options[f['task_id'].selectedIndex];
            tacheSaisie.value = tacheOption && tacheOption.value !== '' ? tacheOption.textContent : '';
        }
        var suppression = document.getElementById('signet-delete-form');
        if (suppression) suppression.action = base + '/signets/' + d.id + '/delete';
        f['epingle'].checked = !!d.epingle;
        f['description'].value = d.description || '';
        f['notes'].value = d.notes || '';
        f['image_fichier'].value = '';
        f['supprimer_image'].checked = false;

        var imageBox = document.getElementById('signet-edit-image');
        if (d.image) {
            imageBox.querySelector('img').src = d.image;
            imageBox.hidden = false;
        } else {
            imageBox.hidden = true;
        }
        editDialog.showModal();
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest && event.target.closest('[data-signet-edit]');
        if (!opener) return;
        ouvrirEdition(opener.getAttribute('data-signet-edit'));
    });

    // --- Copie du lien -------------------------------------------------------------------------
    var CHECK_SVG = '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

    function copierTexte(texte) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(texte);
        }
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = texte;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            document.body.removeChild(ta);
            ok ? resolve() : reject(new Error('copy'));
        });
    }

    document.addEventListener('click', function (event) {
        var btn = event.target.closest && event.target.closest('[data-copy]');
        if (!btn) return;
        var original = btn.innerHTML;
        var titreOriginal = btn.title;
        copierTexte(btn.getAttribute('data-copy')).then(function () {
            btn.innerHTML = CHECK_SVG;
            btn.title = __('Lien copié');
            btn.classList.add('signet-copied');
            setTimeout(function () {
                btn.innerHTML = original;
                btn.title = titreOriginal;
                btn.classList.remove('signet-copied');
            }, 1400);
        }).catch(function () {
            window.prompt(__('Copiez ce lien :'),btn.getAttribute('data-copy'));
        });
    });

    // --- Reclassement : glisser une carte sur une puce ou une section de catégorie -------------
    document.addEventListener('dragstart', function (event) {
        var card = event.target.closest && event.target.closest('.signet-card');
        if (!card) return;
        draggingCardId = card.getAttribute('data-signet-id');
        card.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('application/x-signet-id', draggingCardId);
    });
    document.addEventListener('dragend', function () {
        draggingCardId = null;
        document.querySelectorAll('.signet-card.is-dragging').forEach(function (c) { c.classList.remove('is-dragging'); });
        document.querySelectorAll('.is-drop').forEach(function (el) { el.classList.remove('is-drop'); });
    });
    document.addEventListener('dragover', function (event) {
        if (draggingCardId === null) return;
        var target = event.target.closest && event.target.closest('[data-drop-categorie]');
        if (!target) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        target.classList.add('is-drop');
    });
    document.addEventListener('dragleave', function (event) {
        var target = event.target.closest && event.target.closest('[data-drop-categorie]');
        if (target && !target.contains(event.relatedTarget)) target.classList.remove('is-drop');
    });
    document.addEventListener('drop', function (event) {
        if (draggingCardId === null) return;
        var target = event.target.closest && event.target.closest('[data-drop-categorie]');
        if (!target) return;
        event.preventDefault();
        target.classList.remove('is-drop');

        var id = draggingCardId;
        var categorieId = target.getAttribute('data-drop-categorie');
        var card = document.querySelector('.signet-card[data-signet-id="' + id + '"]');
        var courante = '0';
        try { courante = String(JSON.parse(card.getAttribute('data-signet')).categorie_id || 0); } catch (e) { /* ignore */ }
        if (courante === categorieId) return;

        var body = new URLSearchParams();
        body.set('_csrf', csrfToken);
        body.set('categorie_id', categorieId);
        fetch(base + '/signets/' + id + '/categorie', { method: 'POST', body: body })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (data) {
                if (data && data.ok) window.location.reload();
            });
    });

    // --- Sections repliables : état mémorisé dans ce navigateur --------------------------------
    var CLOSED_KEY = 'signets:closed';
    var fermees = [];
    try { fermees = JSON.parse(localStorage.getItem(CLOSED_KEY)) || []; } catch (e) { fermees = []; }
    document.querySelectorAll('details.signet-section[data-section]').forEach(function (section) {
        var key = section.getAttribute('data-section');
        if (fermees.indexOf(key) !== -1) section.open = false;
        section.addEventListener('toggle', function () {
            var i = fermees.indexOf(key);
            if (section.open && i !== -1) fermees.splice(i, 1);
            if (!section.open && i === -1) fermees.push(key);
            try { localStorage.setItem(CLOSED_KEY, JSON.stringify(fermees)); } catch (e) { /* ignore */ }
        });
    });
})();

// Signets : conversion des illustrations SVG en WebP avant envoi. Le champ "image_fichier" (voir
// signets/_form.php) accepte les SVG, mais aucun n'est jamais stocké tel quel côté serveur : le
// format autorise <script>, des gestionnaires d'événements et des entités XML externes, et cette
// appli n'embarque aucune dépendance (Imagick, rsvg...) capable de le nettoyer ou de le rastériser
// correctement côté PHP (voir signet_store_image_file()). Le navigateur, lui, sait déjà rendre un
// SVG sans exécuter son contenu dès qu'il est chargé comme <img> ("image context" : ni script, ni
// ressource externe) — on s'en sert pour le rastériser via <canvas> et obtenir un WebP, qui
// repart ensuite dans le pipeline normal comme n'importe quel autre fichier envoyé.
(function () {
    'use strict';

    var inputs = document.querySelectorAll('input[name="image_fichier"]');
    if (!inputs.length) return;

    function estSvg(file) {
        return file.type === 'image/svg+xml' || /\.svg$/i.test(file.name);
    }

    // Résolution plafonnée : le serveur régénère de toute façon sa propre vignette réduite à
    // partir de ce fichier (voir IMAGE_THUMB_MAX_DIM), pas besoin de conserver le SVG à une
    // résolution arbitrairement grande.
    var RASTER_MAX_DIM = 1600;

    function rasteriserEnWebp(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () {
                var largeur = img.naturalWidth || 512;
                var hauteur = img.naturalHeight || 512;
                var plusGrand = Math.max(largeur, hauteur);
                if (plusGrand > RASTER_MAX_DIM) {
                    var ratio = RASTER_MAX_DIM / plusGrand;
                    largeur = Math.max(1, Math.round(largeur * ratio));
                    hauteur = Math.max(1, Math.round(hauteur * ratio));
                }
                var canvas = document.createElement('canvas');
                canvas.width = largeur;
                canvas.height = hauteur;
                canvas.getContext('2d').drawImage(img, 0, 0, largeur, hauteur);
                URL.revokeObjectURL(url);
                canvas.toBlob(function (blob) {
                    if (!blob) { reject(new Error('conversion')); return; }
                    // Repli sur PNG si le navigateur ne sait pas encoder de WebP via canvas
                    // (Safari ancien) : le serveur le reconvertira lui-même en WebP à l'enregistrement.
                    var ext = blob.type === 'image/webp' ? 'webp' : 'png';
                    resolve(new File([blob], 'illustration.' + ext, { type: blob.type }));
                }, 'image/webp', 0.9);
            };
            img.onerror = function () {
                URL.revokeObjectURL(url);
                reject(new Error('svg'));
            };
            img.src = url;
        });
    }

    inputs.forEach(function (input) {
        var form = input.form;
        if (!form) return;
        var hint = form.querySelector('.field-hint');
        var hintTexteInitial = hint ? hint.textContent : '';

        form.addEventListener('submit', function (event) {
            var file = input.files[0];
            if (!file || !estSvg(file)) return;

            event.preventDefault();
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            rasteriserEnWebp(file).then(function (converti) {
                var dt = new DataTransfer();
                dt.items.add(converti);
                input.files = dt.files;
                // form.submit() (contrairement à requestSubmit()) ne redéclenche pas
                // l'évènement "submit" : pas de boucle avec ce même gestionnaire.
                form.submit();
            }).catch(function () {
                if (submitBtn) submitBtn.disabled = false;
                if (hint) {
                    hint.textContent = __("Ce SVG n'a pas pu être converti, réessayez avec un autre fichier.");
                    hint.classList.add('text-danger');
                    setTimeout(function () {
                        hint.textContent = hintTexteInitial;
                        hint.classList.remove('text-danger');
                    }, 4000);
                }
            });
        });
    });
})();


// Pièces & coûts : mini-zone d'analyse d'URL au-dessus du champ "Pièce / matériau" du formulaire "+
// Ajouter une pièce" (même principe que le glisser-déposer de Signets ci-dessus, en plus compact —
// pas de prévisualisation séparée à confirmer, elle préremplit directement les champs du vrai
// formulaire juste en dessous).
// IIFE séparée (même raison que celle des Signets) : relit elle-même le jeton CSRF et ne s'active
// que si la page contient la zone (rendue uniquement pour l'ajout, pas les popovers de
// modification — voir views/pieces/_form.php).
(function () {
    'use strict';

    var boxes = document.querySelectorAll('.piece-extraction-box');
    if (!boxes.length) return;

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    // Un seul champ vidé/rempli par l'utilisateur ne doit jamais être écrasé par une extraction :
    // on ne complète que ce qui est resté vide (ou, pour le coût prévu, resté à sa valeur par
    // défaut "0" — voir views/pieces/_form.php).
    function remplirPieceDepuisExtraction(form, resultat) {
        var nomInput = form.querySelector('input[name="nom"]');
        var categorieSelect = form.querySelector('select[name="categorie_id"]');
        var poidsInput = form.querySelector('input[name="poids_unitaire_kg"]');
        var prixInput = form.querySelector('input[name="cout_unit_prevu"]');
        var fournisseurInput = form.querySelector('input[name="fournisseur"]');

        if (nomInput && !nomInput.value.trim() && resultat.nom) {
            nomInput.value = resultat.nom;
        }
        if (categorieSelect && !categorieSelect.value && resultat.categorie_id) {
            categorieSelect.value = String(resultat.categorie_id);
            categorieSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (poidsInput && !poidsInput.value.trim() && resultat.poids_unitaire_kg != null) {
            // Le champ est saisi dans l'unité d'affichage (kg ou lb) : conversion depuis les kg extraits.
            poidsInput.value = I18N.imperial() ? Math.round(I18N.unit.val('mass', resultat.poids_unitaire_kg) * 1000) / 1000 : resultat.poids_unitaire_kg;
        }
        if (prixInput && resultat.cout_unit_prevu != null) {
            var prixActuel = parseFloat(prixInput.value);
            if (!prixInput.value.trim() || !prixActuel) {
                prixInput.value = resultat.cout_unit_prevu;
            }
        }
        if (fournisseurInput && !fournisseurInput.value.trim() && resultat.url) {
            fournisseurInput.value = resultat.url;
        }
    }

    boxes.forEach(function (box) {
        var form = box.closest('.piece-form');
        if (!form) return;

        var urlInput = box.querySelector('.piece-extraction-url');
        var analyserBtn = box.querySelector('.piece-extraction-analyser');
        var statusEl = box.querySelector('.piece-fournisseur-status');
        var bookmarkletBox = box.querySelector('.piece-bookmarklet-box');
        if (!urlInput || !analyserBtn) return;

        function setStatus(texte, isError) {
            if (!statusEl) return;
            statusEl.textContent = texte || '';
            statusEl.classList.toggle('text-danger', !!isError);
        }

        function suggererBookmarklet(raison) {
            setStatus(raison, true);
            if (bookmarkletBox) {
                bookmarkletBox.hidden = false;
                bookmarkletBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        function analyser() {
            var url = urlInput.value.trim();
            if (!url) { setStatus(__('Collez une URL de fiche produit.'), true); return; }
            setStatus(__('Analyse en cours…'));

            var body = new URLSearchParams();
            body.set('_csrf', csrfToken);
            body.set('url', url);

            fetch((window.APP_BASE || '') + '/pieces/extraire', { method: 'POST', body: body })
                .then(function (r) { return r.json().catch(function () { return null; }); })
                .then(function (data) {
                    if (!data || !data.ok) {
                        suggererBookmarklet((data && data.erreur) || __("Impossible d'analyser cette page."));
                        return;
                    }
                    if (data.pauvre) {
                        suggererBookmarklet(__('Ce site bloque la récupération automatique.'));
                        return;
                    }
                    remplirPieceDepuisExtraction(form, Object.assign({ url: data.url || url }, data));
                    setStatus(__("Informations récupérées — vérifiez-les avant d'enregistrer."));
                })
                .catch(function () { suggererBookmarklet(__("Impossible d'analyser cette page.")); });
        }

        analyserBtn.addEventListener('click', analyser);
        urlInput.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') { event.preventDefault(); analyser(); }
        });
    });

    // Retour du bookmarklet (voir piece_bookmarklet_href()) : mêmes principe et format de fragment
    // d'URL que #signet= plus haut, jamais envoyé au serveur. Ne cible que le formulaire "+
    // Ajouter une pièce" (voir #ajouter-piece dans views/pieces/index.php) : le bookmarklet ne
    // peut pas savoir quelle pièce existante l'utilisateur voudrait modifier.
    (function () {
        var hash = window.location.hash || '';
        if (hash.indexOf('#piece-fournisseur=') !== 0) return;
        history.replaceState(null, '', window.location.pathname + window.location.search);
        var data;
        try {
            data = JSON.parse(decodeURIComponent(hash.slice('#piece-fournisseur='.length)));
        } catch (e) {
            return;
        }
        if (!data || !data.url) return;

        var details = document.getElementById('ajouter-piece');
        var form = details ? details.querySelector('.piece-form') : null;
        var box = details ? details.querySelector('.piece-extraction-box') : null;
        if (!form) return;

        var categorieSelect = form.querySelector('select[name="categorie_id"]');
        var categorieId = null;
        if (categorieSelect && data.categorie) {
            var cible = String(data.categorie).trim().toLowerCase();
            var options = Array.prototype.slice.call(categorieSelect.options);
            var trouvee = options.find(function (o) {
                var texte = o.textContent.trim().toLowerCase();
                return texte && (texte === cible || cible.indexOf(texte) !== -1 || texte.indexOf(cible) !== -1);
            });
            if (trouvee) categorieId = trouvee.value;
        }

        function nombreDepuisTexte(raw) {
            if (raw == null) return null;
            var m = String(raw).replace(/ /g, ' ').match(/(\d[\d ]*)(?:[.,](\d{1,2}))?/);
            if (!m) return null;
            var valeur = parseFloat(m[1].replace(/\s+/g, '') + (m[2] ? '.' + m[2] : ''));
            return isNaN(valeur) || valeur <= 0 ? null : valeur;
        }
        function poidsKgDepuisTexte(raw) {
            var valeur = nombreDepuisTexte(raw);
            if (valeur === null) return null;
            if (/\b(lb|lbs)\b/i.test(String(raw))) return valeur / 2.20462262185;
            if (/\boz\b/i.test(String(raw))) return valeur / 35.2739619496;
            var estEnGrammes = /\bg\b/i.test(String(raw)) && !/\bkg\b/i.test(String(raw));
            return estEnGrammes ? valeur / 1000 : valeur;
        }

        remplirPieceDepuisExtraction(form, {
            url: data.url,
            nom: data.nom,
            categorie_id: categorieId,
            poids_unitaire_kg: poidsKgDepuisTexte(data.poids),
            cout_unit_prevu: nombreDepuisTexte(data.prix),
        });

        var dlgPiece = document.getElementById('ajouter-piece');
        if (dlgPiece && typeof dlgPiece.showModal === 'function' && !dlgPiece.open) dlgPiece.showModal();
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        var statusEl = box ? box.querySelector('.piece-fournisseur-status') : null;
        if (statusEl) statusEl.textContent = __("Informations récupérées depuis le bookmarklet — vérifiez-les avant d'enregistrer.");
    })();
})();

// Pièces & coûts : le toggle "poids_actif" (voir views/pieces/_form.php) active/désactive
// ensemble le champ poids et le schéma d'emplacement — désactivé, le champ est grisé et non
// modifiable, mais garde son nombre à l'écran (un champ disabled n'est de toute façon jamais
// soumis : le poids est exclu du suivi côté serveur sans que l'affichage ait besoin de le
// cacher, voir piece_save()), et le schéma grisé (visuellement non cliquable, mais ses zones
// déjà cochées restent soumises telles quelles : pas l'attribut HTML disabled, pour ne jamais
// en perdre au changement de catégorie).
// La catégorie ne fait que suggérer un état de départ au changement (consommable, outillage,
// documentation... voir categorie_sans_poids() dans helpers.php, qui marque chaque
// <option> via data-sans-poids) : le toggle reste ensuite librement modifiable dans tous les cas.
// Tous les formulaires pièce (page /pieces et popovers, y compris ceux de /repartition-masses)
// sont déjà présents dans le DOM au chargement — même dans une <dialog> fermée — donc un seul
// passage à l'initialisation suffit à couvrir la page entière.
(function () {
    'use strict';

    function appliquerEtatActif(form, actif) {
        var poidsInput = form.querySelector('input[name="poids_unitaire_kg"]');
        var schema = form.querySelector('.van-schema-picker');
        if (poidsInput) {
            poidsInput.disabled = !actif;
        }
        if (schema) schema.classList.toggle('van-schema-picker-disabled', !actif);
    }

    document.querySelectorAll('.piece-form').forEach(function (form) {
        var toggle = form.querySelector('input[name="poids_actif"]');
        var select = form.querySelector('select[name="categorie_id"]');
        if (!toggle) return;

        appliquerEtatActif(form, toggle.checked);

        toggle.addEventListener('change', function () {
            appliquerEtatActif(form, toggle.checked);
        });

        if (select) {
            select.addEventListener('change', function () {
                var option = select.options[select.selectedIndex];
                toggle.checked = !(option && option.dataset.sansPoids === '1');
                appliquerEtatActif(form, toggle.checked);
            });
        }
    });
})();

// Pièces & coûts : le champ "Consommation (W)" (voir views/pieces/_form.php) n'a de sens que pour
// certaines catégories (électriques/électroniques — voir categorie_conso_w() dans helpers.php,
// qui marque chaque <option> via data-conso-w). Même principe que le toggle poids_actif ci-dessus,
// en plus simple : pas de valeur "neutre" à restaurer au ré-affichage, donc on vide le champ à la
// fermeture plutôt que de le désactiver — une valeur orpheline resterait sinon soumise telle
// quelle pour une catégorie où elle n'a plus de sens.
// Resynchronisé aussi au chargement (pas seulement sur "change") : après un retour arrière ou un
// simple rechargement, certains navigateurs restaurent la valeur précédemment choisie dans un
// <select> sans rejouer l'événement "change" — l'attribut "hidden" rendu par le serveur (figé au
// moment du rendu initial) se retrouvait alors désynchronisé de la catégorie réellement affichée
// (constaté — voir capture utilisateur).
(function () {
    'use strict';

    function appliquerVisibilite(select, field, input) {
        var option = select.options[select.selectedIndex];
        var visible = !!(option && option.dataset.consoW === '1');
        field.hidden = !visible;
        if (!visible) input.value = '';
    }

    document.querySelectorAll('.piece-form').forEach(function (form) {
        var field = form.querySelector('[data-conso-w-field]');
        var select = form.querySelector('select[name="categorie_id"]');
        var input = field ? field.querySelector('input[name="conso_w"]') : null;
        if (!field || !select || !input) return;

        appliquerVisibilite(select, field, input);
        select.addEventListener('change', function () {
            appliquerVisibilite(select, field, input);
        });
    });
})();

// Page Aide (views/aide/index.php) : filtre les sections (et leurs entrées du sommaire) sur le
// texte saisi, sans tenir compte des accents ni de la casse ; message "aucune rubrique" si rien
// ne correspond. Purement local, aucune requête.
(function () {
    var input = document.querySelector('[data-aide-search]');
    if (!input) return;
    var sections = document.querySelectorAll('[data-aide-section]');
    var empty = document.querySelector('[data-aide-empty]');
    var normaliser = function (s) {
        return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    };
    var textes = Array.prototype.map.call(sections, function (s) { return normaliser(s.textContent); });

    input.addEventListener('input', function () {
        var q = normaliser(input.value.trim());
        var visibles = 0;
        sections.forEach(function (section, i) {
            var ok = q === '' || textes[i].indexOf(q) !== -1;
            section.hidden = !ok;
            var lien = document.querySelector('[data-aide-link="' + section.id + '"]');
            if (lien) lien.hidden = !ok;
            if (ok) visibles++;
        });
        if (empty) empty.hidden = visibles > 0;
    });
})();

    // Camembert (Charts::donut) : infobulle qui suit la souris au survol d'une tranche. Le <title>
    // natif d'un cercle SVG sans remplissage ne s'affiche pas de façon fiable sous Chrome.
    (function () {
        var tip = null;
        function place(e) {
            tip.style.left = Math.min(e.clientX + 14, window.innerWidth - tip.offsetWidth - 8) + 'px';
            tip.style.top = (e.clientY + 16) + 'px';
        }
        document.addEventListener('mousemove', function (e) {
            var slice = e.target.closest ? e.target.closest('.donut-slice') : null;
            if (!slice || !slice.getAttribute('data-tooltip')) {
                if (tip) tip.classList.remove('open');
                return;
            }
            if (!tip) {
                tip = document.createElement('div');
                tip.className = 'chart-point-tooltip chart-tooltip-dark';
                tip.style.pointerEvents = 'none';
                document.body.appendChild(tip);
            }
            // La tranche survolée s'élargit (voir .donut-slice:hover) : on la passe au premier plan
            // pour qu'elle ne soit pas rognée par la tranche suivante à la jonction.
            if (slice.parentNode.lastElementChild !== slice && !slice.nextElementSibling.classList.contains('chart-text')) {
                slice.parentNode.insertBefore(slice, slice.parentNode.querySelector('text'));
            }
            tip.textContent = slice.getAttribute('data-tooltip');
            tip.classList.add('open');
            place(e);
        });
    })();

// Tableaux en cartes sur téléphone (voir « table[data-cartes] » dans assets/style.css) : chaque cellule reçoit son libellé
// (texte de l'en-tête de sa colonne) et son rôle (liste de clés posée en data-cartes, dans l'ordre des colonnes), ce qui permet
// de recomposer chaque ligne en carte sans toucher au balisage des lignes. Sans effet à l'écran large.
(function () {
    'use strict';
    function texte(th) { return (th.textContent || '').replace(/[▲▼↕]/g, '').replace(/\s+/g, ' ').trim(); }
    document.querySelectorAll('table[data-cartes]').forEach(function (table) {
        var cles = table.getAttribute('data-cartes').split(',');
        var entetes = Array.prototype.slice.call(table.querySelectorAll('thead th'));
        var libelles = entetes.map(texte);
        var parClasse = {};
        entetes.forEach(function (th, i) {
            ['poids-col', 'cout-prevu-col', 'cout-reel-col', 'ecart-col', 'qte-col'].forEach(function (c) {
                if (th.classList.contains(c)) parClasse[c] = libelles[i];
            });
        });
        Array.prototype.forEach.call(table.querySelectorAll('tbody > tr'), function (tr) {
            if (tr.classList.contains('group-row')) return;
            var cellules = tr.children;
            if (cellules.length !== cles.length) return;
            Array.prototype.forEach.call(cellules, function (td, i) {
                td.setAttribute('data-champ', cles[i]);
                if (libelles[i]) td.setAttribute('data-label', libelles[i]);
            });
        });
        // Ligne de total (pièces) : chaque total garde le libellé de sa colonne.
        Array.prototype.forEach.call(table.querySelectorAll('tfoot th'), function (th) {
            Object.keys(parClasse).forEach(function (c) {
                if (th.classList.contains(c)) th.setAttribute('data-label', parClasse[c]);
            });
        });
    });
})();


// Liste déroulante à choix unique des filtres (voir single_select_filter() dans helpers.php, ex. « Trier : Nom » de la vue par
// fournisseur) : le panneau s'ouvre au clic, choisir une valeur la prend en compte aussitôt (le formulaire est soumis).
(function () {
    'use strict';

    document.querySelectorAll('[data-single-select]').forEach(function (wrap) {
        var btn = wrap.querySelector('.drop-btn');
        var menu = wrap.querySelector('.drop-menu');
        var label = wrap.querySelector('[data-single-select-label]');
        var prefix = wrap.getAttribute('data-prefix') || '';
        var radios = Array.prototype.slice.call(menu.querySelectorAll('input[type="radio"]'));
        var form = wrap.closest('form');

        function fermer() {
            menu.classList.remove('open');
            btn.setAttribute('aria-expanded', 'false');
        }

        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            if (menu.classList.contains('open')) { fermer(); return; }
            document.querySelectorAll('.drop-menu-anchored.open').forEach(function (m) { m.classList.remove('open'); });
            menu.classList.add('open');
            btn.setAttribute('aria-expanded', 'true');
        });
        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                label.textContent = prefix + radio.parentNode.textContent.trim();
                fermer();
                if (form) form.submit();
            });
        });
        document.addEventListener('click', function (event) { if (!wrap.contains(event.target)) fermer(); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape') fermer(); });
    });
})();


// Lignes cliquables (data-lien-ligne) : un clic n'importe où sur la ligne suit son premier lien (ex. un poste de « Coûts par poste » ouvre la
// vue par catégorie filtrée sur ce poste) ; les liens, boutons et champs de la ligne gardent leur propre comportement.
(function () {
    'use strict';
    document.querySelectorAll('tr[data-lien-ligne]').forEach(function (tr) {
        var lien = tr.querySelector('a[href]');
        if (!lien) return;
        tr.addEventListener('click', function (event) {
            if (event.target.closest('a, button, input, select, label, summary')) return;
            lien.click();
        });
    });
})();

// Paramètres > Mise à jour : la zone de dépôt affiche le nom de l'archive choisie et se met en avant au survol d'un fichier glissé.
(function () {
    'use strict';
    var nom = document.querySelector('[data-maj-fichier]');
    if (!nom) return;
    var depot = nom.closest('.maj-depot');
    var champ = depot.querySelector('input[type=file]');
    champ.addEventListener('change', function () {
        var f = champ.files && champ.files[0];
        nom.textContent = f ? f.name : nom.getAttribute('data-vide');
        depot.classList.toggle('a-fichier', !!f);
    });
    ['dragenter', 'dragover'].forEach(function (t) { depot.addEventListener(t, function () { depot.classList.add('is-dragover'); }); });
    ['dragleave', 'drop'].forEach(function (t) { depot.addEventListener(t, function () { depot.classList.remove('is-dragover'); }); });
})();

// Page Aide : les blocs apparaissent en douceur à mesure qu'on lit, et le sommaire met en avant la rubrique en cours.
(function () {
    'use strict';
    var sections = document.querySelectorAll('[data-aide-section]');
    if (!sections.length || !('IntersectionObserver' in window)) return;
    var reduit = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!reduit) {
        var apparition = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (e) {
                if (!e.isIntersecting) return;
                e.target.classList.add('is-vu');
                apparition.unobserve(e.target);
            });
        }, { rootMargin: '0px 0px -8% 0px' });
        document.querySelectorAll('.aide-bloc').forEach(function (bloc) {
            bloc.classList.add('aide-attend');
            apparition.observe(bloc);
        });
    }

    var sommaire = document.querySelector('.aide-sommaire');
    var liens = {};
    document.querySelectorAll('[data-aide-link]').forEach(function (a) { liens[a.getAttribute('data-aide-link')] = a; });
    var courant = null;
    function activer(id) {
        if (id === courant || !liens[id]) return;
        if (courant && liens[courant]) liens[courant].classList.remove('is-active');
        courant = id;
        var lien = liens[id];
        lien.classList.add('is-active');
        // Garde l'entrée visible dans le sommaire (qui défile seul quand il est plus haut que l'écran).
        if (sommaire && sommaire.scrollHeight > sommaire.clientHeight) {
            var haut = lien.offsetTop - sommaire.offsetTop;
            if (haut < sommaire.scrollTop + 60 || haut > sommaire.scrollTop + sommaire.clientHeight - 60) {
                sommaire.scrollTop = Math.max(0, haut - sommaire.clientHeight / 2);
            }
        }
    }
    // Rubrique en cours : la dernière dont le haut a passé le quart supérieur de l'écran.
    var enAttente = false;
    function majRubrique() {
        enAttente = false;
        var seuil = window.innerHeight * 0.25, choix = null;
        sections.forEach(function (s) {
            if (!s.hidden && s.getBoundingClientRect().top <= seuil) choix = s.id;
        });
        if (!choix) {
            for (var i = 0; i < sections.length; i++) { if (!sections[i].hidden) { choix = sections[i].id; break; } }
        }
        if (choix) activer(choix);
    }
    window.addEventListener('scroll', function () {
        if (!enAttente) { enAttente = true; requestAnimationFrame(majRubrique); }
    }, { passive: true });
    majRubrique();
})();

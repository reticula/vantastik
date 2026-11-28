// Appli installable (PWA) : enregistre le service worker (voir assets/sw.js) et protège les saisies hors
// connexion. Les pages Bloc-notes, Tâches et Outils restent consultables sans réseau ; toute modification
// est refusée avec un message, jamais perdue en silence.
(function () {
    var base = window.APP_BASE || '';
    var notifier = function (type, message) { if (window.showToast) window.showToast(type, message); };

    // Hors connexion : un envoi de formulaire ou un enregistrement par fetch échouerait ; on l'arrête avant,
    // la saisie reste à l'écran et l'utilisateur est prévenu.
    document.addEventListener('submit', function (e) {
        if (navigator.onLine === false) {
            e.preventDefault();
            e.stopImmediatePropagation();
            notifier('error', __('Hors connexion : modification impossible.'));
        }
    }, true);
    var fetchNatif = window.fetch;
    if (fetchNatif) {
        window.fetch = function (resource, options) {
            var methode = String((options && options.method) || (resource && resource.method) || 'GET').toUpperCase();
            if (methode !== 'GET' && navigator.onLine === false) {
                notifier('error', __('Hors connexion : modification impossible.'));
                return Promise.reject(new TypeError('offline'));
            }
            return fetchNatif.apply(this, arguments);
        };
    }
    window.addEventListener('offline', function () {
        notifier('info', __('Hors connexion : consultation seulement.'));
    });
    window.addEventListener('online', function () {
        notifier('success', __('Connexion rétablie.'));
    });

    if (!('serviceWorker' in navigator)) return;
    window.addEventListener('load', function () {
        navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' }).then(function (reg) {
            // Préchargement des pages hors connexion, une fois toutes les 6 h au plus, seulement connecté.
            if (!document.getElementById('main-nav')) return;
            var cle = 'pwa:warm', maintenant = Date.now(), dernier = 0;
            try { dernier = parseInt(localStorage.getItem(cle), 10) || 0; } catch (e) {}
            if (maintenant - dernier < 6 * 3600 * 1000) return;
            navigator.serviceWorker.ready.then(function (r) {
                var sw = r.active || reg.active;
                if (sw) {
                    sw.postMessage('warm');
                    try { localStorage.setItem(cle, String(maintenant)); } catch (e) {}
                }
            });
        }).catch(function () {});
    });
})();

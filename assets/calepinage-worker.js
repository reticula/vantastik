/*
 * Web Worker du calepinage : exécute CalepinageCore.solve() hors du fil principal pour que la page
 * reste réactive pendant la recherche. Message reçu : {panneaux, decoupes, params}. Messages
 * envoyés : {type:'progress', pct} puis {type:'done', resultat}. L'annulation se fait côté page
 * (terminate()), le calcul étant synchrone ici.
 */
self.importScripts('calepinage-core.js' + self.location.search);

self.onmessage = function (e) {
    var d = e.data || {};
    try {
        var resultat = self.CalepinageCore.solve(d.panneaux, d.decoupes, d.params, {
            onProgress: function (pct) { self.postMessage({ type: 'progress', pct: pct }); }
        });
        self.postMessage({ type: 'done', resultat: resultat });
    } catch (err) {
        self.postMessage({ type: 'error', message: String(err && err.message || err) });
    }
};

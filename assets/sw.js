// Service worker de l'appli (servi par index.php sur /sw.js, avec __VERSION__, __BASE__ et les textes
// remplacés côté serveur ; il doit être à la racine de l'appli pour couvrir toutes les pages).
//
// Hors connexion, seules les pages Bloc-notes, Tâches et Outils (et leurs fichiers) sont consultables :
//  - fichiers de l'appli (/assets, favicon, catalogue de traduction) : copie locale, rafraîchie en arrière-plan ;
//  - pages : le réseau d'abord (toujours à jour), la dernière copie vue si le réseau manque ;
//  - images du Bloc-notes : copie locale après le premier affichage.
// Les copies de pages et d'images sont effacées à la déconnexion (POST /logout). Rien d'autre n'est mis en
// cache : les enregistrements restent des appels réseau normaux (voir assets/pwa.js pour l'avertissement).
'use strict';

var VERSION = '__VERSION__';
var BASE = '__BASE__';
var STATIC_CACHE = 'van-static-' + VERSION;
var PAGES_CACHE = 'van-pages';
var MEDIA_CACHE = 'van-media';
var MEDIA_MAX = 200;
var OFFLINE_TITLE = '__OFFLINE_TITLE__';
var OFFLINE_TEXT = '__OFFLINE_TEXT__';
var OFFLINE_LINK = '__OFFLINE_LINK__';

var PAGE_RE = /^\/(bloc-notes|taches|outils)(\/[^\/]+)?\/?$/;
var WARM_PAGES = ['/bloc-notes', '/taches', '/outils'];
var WARM_FILES = ['/assets/fonts/RethinkSans-Variable.ttf', '/assets/fonts/RethinkSans-Italic.ttf'];

function relPath(url) {
    var p = url.pathname;
    return BASE && p.indexOf(BASE) === 0 ? p.slice(BASE.length) || '/' : p;
}

function isStatic(rel) {
    return rel.indexOf('/assets/') === 0 || rel === '/favicon.svg' || rel === '/i18n-data.js' || rel === '/manifest.webmanifest';
}

self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys().then(function (names) {
            return Promise.all(names.filter(function (n) {
                return n.indexOf('van-static-') === 0 && n !== STATIC_CACHE;
            }).map(function (n) { return caches.delete(n); }));
        }).then(function () { return self.clients.claim(); })
    );
});

function offlinePage() {
    var html = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        + '<title>' + OFFLINE_TITLE + '</title>'
        + '<style>body{font:16px/1.5 system-ui,sans-serif;margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;text-align:center}'
        + 'a{display:inline-block;margin-top:16px}</style></head><body><main><h1>' + OFFLINE_TITLE + '</h1><p>' + OFFLINE_TEXT + '</p>'
        + '<a href="' + BASE + '/bloc-notes">' + OFFLINE_LINK + '</a></main></body></html>';
    return new Response(html, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
}

function trim(cacheName, max) {
    return caches.open(cacheName).then(function (cache) {
        return cache.keys().then(function (keys) {
            return Promise.all(keys.slice(0, Math.max(0, keys.length - max)).map(function (k) { return cache.delete(k); }));
        });
    });
}

// Une page n'est mise de côté que si c'est bien la page demandée (pas une redirection vers /login).
function cacheablePage(response) {
    return response && response.ok && !response.redirected && relPath(new URL(response.url)) !== '/login';
}

function handlePage(event) {
    var request = event.request;
    event.respondWith(
        fetch(request).then(function (response) {
            if (cacheablePage(response)) {
                var copy = response.clone();
                event.waitUntil(caches.open(PAGES_CACHE).then(function (c) { return c.put(request.url, copy); }));
            }
            return response;
        }).catch(function () {
            return caches.open(PAGES_CACHE).then(function (c) {
                return c.match(request.url).then(function (hit) {
                    return hit || c.match(request, { ignoreSearch: true });
                });
            }).then(function (hit) { return hit || offlinePage(); });
        })
    );
}

function handleStatic(event) {
    var request = event.request;
    event.respondWith(
        caches.open(STATIC_CACHE).then(function (cache) {
            return cache.match(request).then(function (hit) {
                var network = fetch(request).then(function (response) {
                    if (response && response.ok) cache.put(request, response.clone());
                    return response;
                });
                if (hit) {
                    network.catch(function () {});
                    return hit;
                }
                return network;
            });
        })
    );
}

function handleMedia(event) {
    var request = event.request;
    event.respondWith(
        caches.open(MEDIA_CACHE).then(function (cache) {
            return cache.match(request).then(function (hit) {
                if (hit) return hit;
                return fetch(request).then(function (response) {
                    if (response && response.ok) {
                        cache.put(request, response.clone()).then(function () { return trim(MEDIA_CACHE, MEDIA_MAX); });
                    }
                    return response;
                });
            });
        })
    );
}

self.addEventListener('fetch', function (event) {
    var request = event.request;
    var url = new URL(request.url);
    if (url.origin !== self.location.origin) return;
    var rel = relPath(url);

    if (request.method === 'POST' && rel === '/logout') {
        event.waitUntil(Promise.all([caches.delete(PAGES_CACHE), caches.delete(MEDIA_CACHE)]));
        return;
    }
    if (request.method !== 'GET') return;

    if (request.mode === 'navigate') {
        if (PAGE_RE.test(rel)) {
            handlePage(event);
        } else {
            event.respondWith(fetch(request).catch(function () { return offlinePage(); }));
        }
        return;
    }
    if (isStatic(rel)) return handleStatic(event);
    if (rel.indexOf('/uploads/listes/') === 0) return handleMedia(event);
});

// Préchargement (demandé par assets/pwa.js après une connexion réussie) : met de côté les pages hors connexion,
// la page de chaque outil et leurs fichiers, pour que tout soit consultable sans avoir tout ouvert au préalable.
function warm() {
    var pages = caches.open(PAGES_CACHE);
    var statics = caches.open(STATIC_CACHE);
    return Promise.all([pages, statics]).then(function (c) {
        var pagesCache = c[0], staticCache = c[1];
        var seen = {};
        function addStatic(href) {
            var u = new URL(href, self.location.origin);
            if (u.origin !== self.location.origin || seen[u.href]) return Promise.resolve();
            seen[u.href] = true;
            return fetch(u.href).then(function (r) { if (r.ok) return staticCache.put(u.href, r); }).catch(function () {});
        }
        function addPage(href) {
            var u = new URL(href, self.location.origin);
            return fetch(u.href).then(function (r) {
                if (!cacheablePage(r)) return null;
                var copy = r.clone();
                return pagesCache.put(u.href, copy).then(function () { return r.text(); });
            }).catch(function () { return null; });
        }
        function filesOf(html) {
            var jobs = [], re = /(?:src|href)="([^"]+\.(?:js|css|svg)(?:\?[^"]*)?)"/g, m;
            while ((m = re.exec(html))) {
                if (isStatic(relPath(new URL(m[1], self.location.origin)))) jobs.push(addStatic(m[1]));
            }
            return jobs;
        }
        return Promise.all(WARM_PAGES.map(function (p) {
            return addPage(BASE + p).then(function (html) {
                if (!html) return;
                var jobs = filesOf(html);
                if (p === '/outils') {
                    var re = /href="([^"]*\/outils\/[^"\/?#]+)"/g, m, tools = {};
                    while ((m = re.exec(html))) tools[m[1]] = true;
                    Object.keys(tools).forEach(function (href) {
                        jobs.push(addPage(href).then(function (h) { return h ? Promise.all(filesOf(h)) : null; }));
                    });
                }
                return Promise.all(jobs);
            });
        }).concat(WARM_FILES.map(function (f) { return addStatic(BASE + f); })));
    });
}

self.addEventListener('message', function (event) {
    if (event.data === 'warm') event.waitUntil(warm());
});

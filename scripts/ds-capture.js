// Outil de développement (exclu du repack) : captures d'écran de toutes les pages, pour comparer le rendu
// avant/après un changement transversal du design system (voir scripts/ds-diff.php).
//
// À lancer avec l'outil Playwright « browser_run_code_unsafe » (paramètre filename), déjà connecté au site
// de test (http://localhost:8020, base van_ds, voir scripts/make-test-db.php). Les réglages sont dans
// la ligne « const cfg » ci-dessous (modifiable par sed avant chaque lancement).
// Sortie : H:/Stratis/van-snapshots/ds/<label>/<largeur>-<thème>/<page>.png
async (page) => {
    const cfg = { label: 'w3', widths: [375, 768, 1280], themes: ['light', 'dark'], only: null };
    const base = 'http://localhost:8020';
    const heights = { 375: 812, 768: 1024, 1280: 800 };
    const pages = [
        '/', '/phases?vue=liste', '/phases?vue=gantt', '/phases/1/edit',
        '/taches?vue=planning', '/taches?vue=gantt', '/taches?vue=liste', '/taches/1/edit',
        '/pieces?vue=categorie', '/pieces?vue=fournisseur', '/pieces?vue=liste', '/pieces/1/edit',
        '/livraisons', '/livraisons/1/edit',
        '/repartition-masses', '/repartition-masses?onglet=a-completer', '/repartition-masses?onglet=exclues',
        '/homologation', '/outils', '/menuiserie?onglet=panneaux', '/menuiserie?onglet=decoupes', '/menuiserie?onglet=calepinage',
        '/galerie', '/signets', '/couts-par-poste', '/roi', '/aide', '/parametres', '/vehicule/1/edit', '/vehicule/nouveau',
    ];
    for (const o of ['wva', 'cable', 'bilan', 'batterie', 'solaire', 'recharge', 'onduleur', 'eclairage', 'fusible',
        'differentiel', 'aeration', 'diametre', 'ventilation', 'chauffage', 'gaz', 'eau', 'isolant', 'feutrine', 'charge']) {
        pages.push('/outils/' + o);
    }
    const list = cfg.only ? pages.filter((p) => cfg.only.includes(p)) : pages;
    await page.emulateMedia({ reducedMotion: 'reduce' });
    let n = 0;
    const errors = [];
    for (const w of cfg.widths) {
        await page.setViewportSize({ width: w, height: heights[w] || 800 });
        for (const theme of cfg.themes) {
            // Chaque chargement repart d'un navigateur vierge (l'appli mémorise onglets et réglages dans localStorage) : seul le thème est posé.
            await page.addInitScript((t) => { try { localStorage.clear(); localStorage.setItem('theme', t); } catch (e) { /* ignoré */ } }, theme);
            const dir = `H:/Stratis/van-snapshots/ds/${cfg.label}/${w}-${theme}`;
            for (const p of list) {
                try {
                    await page.goto(base + p, { waitUntil: 'load' });
                    if (page.url().includes('/login')) { return { shots: n, errors: ['session perdue sur ' + p + ' : se reconnecter puis relancer'] }; }
                    await page.waitForTimeout(250);
                    const name = p.replace(/[\/?=&]/g, '_') + '.png';
                    await page.screenshot({ path: `${dir}/${name}`, fullPage: true });
                    n++;
                } catch (e) { errors.push(p + ' ' + e.message.split('\n')[0]); }
            }
        }
    }
    return { shots: n, errors };
}

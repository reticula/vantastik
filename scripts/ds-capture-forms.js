// Outil de développement (exclu du repack) : captures des formulaires (pages d'édition et fenêtres « dialog.popover » qui contiennent
// un formulaire), pour comparer avant/après une refonte des formulaires (voir scripts/ds-diff.php).
// À lancer avec l'outil Playwright « browser_run_code_unsafe » (paramètre filename), déjà connecté à http://localhost:8020 (base van_ds).
// Sortie : H:/Stratis/van-snapshots/ds/<label>/<largeur>-<thème>/<page>__<dialogue>.png
async (page) => {
    const cfg = { label: 'LABEL', widths: [375, 1280], themes: ['light', 'dark'] };
    const base = 'http://localhost:8020';
    const heights = { 375: 812, 768: 1024, 1280: 900 };
    const pages = ['/phases/1/edit', '/taches/1/edit', '/pieces/1/edit', '/livraisons/1/edit', '/vehicule/1/edit', '/vehicule/nouveau', '/parametres',
        '/taches', '/taches?vue=liste', '/pieces?vue=liste', '/pieces?vue=categorie', '/livraisons', '/livraisons?vue=liste', '/phases', '/signets', '/galerie',
        '/repartition-masses', '/menuiserie?onglet=panneaux', '/menuiserie?onglet=calepinage', '/roi', '/outils/wva', '/outils/cable', '/outils/aeration', '/aide'];
    await page.emulateMedia({ reducedMotion: 'reduce' });
    let n = 0;
    const errors = [];
    for (const w of cfg.widths) {
        await page.setViewportSize({ width: w, height: heights[w] || 900 });
        for (const theme of cfg.themes) {
            await page.addInitScript((t) => { try { localStorage.clear(); localStorage.setItem('theme', t); } catch (e) { /* ignoré */ } }, theme);
            const dir = `H:/Stratis/van-snapshots/ds/${cfg.label}/${w}-${theme}`;
            for (const p of pages) {
                try {
                    await page.goto(base + p, { waitUntil: 'load' });
                    if (page.url().includes('/login')) { return { shots: n, errors: ['session perdue sur ' + p] }; }
                    await page.waitForTimeout(250);
                    const name = p.replace(/[\/?=&]/g, '_');
                    await page.screenshot({ path: `${dir}/${name}.png`, fullPage: true });
                    n++;
                    const ids = await page.evaluate(() => [...document.querySelectorAll('dialog.popover')].filter((d) => d.querySelector('form, input, select, textarea') && d.id).map((d) => d.id).slice(0, 8));
                    for (const id of ids) {
                        await page.evaluate((i) => { const d = document.getElementById(i); if (d && !d.open) d.showModal(); }, id);
                        await page.waitForTimeout(250);
                        await page.screenshot({ path: `${dir}/${name}__${id.replace(/[^\w-]/g, '_')}.png` });
                        n++;
                        await page.evaluate((i) => { const d = document.getElementById(i); if (d && d.open) d.close(); }, id);
                    }
                } catch (e) { errors.push(p + ' ' + e.message.split('\n')[0]); }
            }
        }
    }
    return { shots: n, errors };
}

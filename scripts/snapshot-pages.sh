#!/usr/bin/env bash
# Instantané HTML de toutes les pages (GET) via scripts/render-page.php, pour comparer avant/après
# un changement transversal (ex. traduction : le rendu en français doit rester identique).
#
#   bash scripts/snapshot-pages.sh <dossier-de-sortie> [--lang=fr] [--units=metric] [--time=24h] [--date=dmy]
#
# Les jetons CSRF (aléatoires) sont neutralisés pour que deux instantanés soient comparables.
set -u
export MSYS_NO_PATHCONV=1
OUT="${1:?dossier de sortie}"; shift
EXTRA=("$@")
mkdir -p "$OUT"
cd "$(dirname "$0")/.."

IDS=$(php -r 'require "config/database.php"; $q=fn($t)=>db()->query("SELECT id FROM $t ORDER BY id LIMIT 1")->fetch()["id"]??0; echo implode(" ", [$q("vehicules"),$q("phases"),$q("tasks"),$q("pieces"),$q("livraisons"),$q("roi_scenarios")]);')
read -r VEH PHA TAS PIE LIV ROI <<<"$IDS"

PAGES=(
  "/" "/phases?vue=liste" "/phases?vue=gantt" "/phases/$PHA/edit"
  "/taches?vue=planning" "/taches?vue=gantt" "/taches?vue=liste" "/taches/$TAS/edit"
  "/pieces?vue=categorie" "/pieces?vue=fournisseur" "/pieces?vue=liste" "/pieces/$PIE/edit"
  "/livraisons" "/livraisons/$LIV/edit"
  "/repartition-masses" "/repartition-masses?onglet=a-completer" "/repartition-masses?onglet=exclues"
  "/homologation" "/outils" "/menuiserie?onglet=panneaux" "/menuiserie?onglet=decoupes" "/menuiserie?onglet=calepinage"
  "/galerie" "/signets" "/couts-par-poste" "/roi" "/roi/scenarios/$ROI/edit" "/aide" "/parametres"
  "/vehicule/$VEH/edit" "/vehicule/nouveau"
)
for o in wva cable bilan batterie solaire recharge onduleur eclairage fusible differentiel aeration diametre ventilation chauffage gaz eau isolant feutrine charge; do
  PAGES+=("/outils/$o")
done

for p in "${PAGES[@]}"; do
  name=$(echo "$p" | sed 's#[/?=&]#_#g')
  php scripts/render-page.php "$p" "${EXTRA[@]}" 2>/dev/null \
    | sed -E 's/name="_csrf" value="[^"]*"/name="_csrf" value="X"/g; s/(name="csrf-token" content=")[^"]*/\1X/; s/\?v=[0-9]+/?v=X/g' \
    > "$OUT/$name.html"
done
echo "$(ls "$OUT" | wc -l) pages -> $OUT"

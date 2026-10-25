#!/usr/bin/env bash
# Compare le rendu FRANÇAIS actuel de pages avec un instantané de référence (voir snapshot-pages.sh) :
# la traduction ne doit rien changer au français. Affiche le diff (vide = identique).
#
# Neutralisés des deux côtés : jetons CSRF, versions de fichiers, échappements HTML équivalents
# (&#039; &amp; &quot;) et tous les espaces / retours à la ligne autour des balises (le rendu HTML
# les ignore). Une balise par ligne pour des diffs lisibles.
#
#   bash scripts/fr-regression.sh <dossier-instantane> "/pieces?vue=liste" "/taches?vue=gantt" ...
set -u
export MSYS_NO_PATHCONV=1
BASE="${1:?dossier-instantane-de-reference}"; shift
cd "$(dirname "$0")/.."

SED_SCRIPT='
s/name="_csrf" value="[^"]*"/name="_csrf" value="X"/g
s/(name="csrf-token" content=")[^"]*/\1X/
s/[?]v=[0-9a-zA-Z]+/?v=X/g
s/&#0?39;/'"'"'/g
s/&apos;/'"'"'/g
s/&quot;/"/g
s/&amp;/\&/g
s/ +/ /g
s/> </></g
s/ </</g
s/> />/g
s/>/>\n/g
s/\n +/\n/g
s/ +\n/\n/g
'

norm() {
  tr -d '\r' | tr '\n\t' '  ' | sed -E "$SED_SCRIPT"
}

status=0
for p in "$@"; do
  name=$(echo "$p" | sed 's#[/?=&]#_#g')
  ref="$BASE/$name.html"
  if [ ! -f "$ref" ]; then echo "?? pas d'instantane pour $p ($ref)"; continue; fi
  cur=$(php scripts/render-page.php "$p" --lang=fr 2>/dev/null | norm)
  if [ -z "$cur" ]; then echo "ERR  $p (rendu vide)"; status=1; continue; fi
  out=$(diff <(norm < "$ref") <(printf '%s\n' "$cur"))
  if [ -z "$out" ]; then echo "OK   $p"; else echo "DIFF $p"; echo "$out" | head -${DIFF_LINES:-30}; status=1; fi
done
exit $status

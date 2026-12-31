#!/bin/bash
# Instantané des réponses JSON publiques (non-régression avant/après un changement).
#   tests/snapshot.sh <dossier> [url]      puis : diff -r <avant> <après>
# Variable DAYS (jours AAAA-MM-JJ) ; la liste MONTHS ci-dessous : périodes qui doivent avoir des données.
OUT=$1; BASE=${2:-https://okovision-dev.ruemoll.com}
mkdir -p "$OUT"; J=$(mktemp)
MONTHS=("4 2026" "3 2026" "12 2026" "9 2025")
SID=$(curl -s -c "$J" -m 30 "$BASE/" | grep -o 'sessionToken = "[a-f0-9]*"' | grep -o '[a-f0-9]\{32\}')
[ -z "$SID" ] && { echo "sid introuvable"; exit 1; }
call() { name=$1; shift; curl -s -m 60 -b "$J" -G "$BASE/ajax.php" -H 'X-Requested-With: XMLHttpRequest' --data-urlencode "sid=$SID" "$@" > "$OUT/$name.json"; }
call saisons -d type=admin -d action=getSaisons
call stock -d type=rendu -d action=getStockStatus
call cendrier -d type=rendu -d action=getAshtrayStatus
for d in ${DAYS:-2026-04-10 2026-03-25 2026-12-30}; do
  call grapheData_$d -d type=rendu -d action=getGrapheData -d id=1 --data-urlencode "jour=$d"
  call indicDay_$d -d type=rendu -d action=getIndicByDay --data-urlencode "jour=$d"
  call indicDayT_$d -d type=rendu -d action=getIndicByDay --data-urlencode "jour=$d" -d timeStart=1767000000000 -d timeEnd=1767100000000
  call annot_$d -d type=rendu -d action=getAnnotationByDay --data-urlencode "jour=$d"
done
for m in "${MONTHS[@]:-4 2026}"; do set -- $m
  call indicMonth_$1_$2 -d type=rendu -d action=getIndicByMonth -d month=$1 -d year=$2
  call histoMonth_$1_$2 -d type=rendu -d action=getHistoByMonth -d month=$1 -d year=$2
done
for s in 1 2; do
  call totalSaison_$s -d type=rendu -d action=getTotalSaison -d saison=$s
  call syntheseSaison_$s -d type=rendu -d action=getSyntheseSaison -d saison=$s
  call syntheseTable_$s -d type=rendu -d action=getSyntheseSaisonTable -d saison=$s
done
# sondes d'injection (doivent rendre une réponse vide/normale, jamais une erreur SQL)
call inj_jour -d type=rendu -d action=getIndicByDay --data-urlencode "jour=2026-12-30' OR '1'='1"
call inj_jour2 -d type=rendu -d action=getGrapheData -d id=1 --data-urlencode "jour=x' UNION SELECT 1,2 -- "
call inj_annot -d type=rendu -d action=getAnnotationByDay --data-urlencode "jour=x' OR 1=1 -- "
rm -f "$J"; ls "$OUT" | wc -l

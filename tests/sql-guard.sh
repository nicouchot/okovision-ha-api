#!/bin/bash
# Garde-fou SQL : signale toute valeur variable injectée dans du texte SQL.
#
# Les valeurs passent par prepare() ('?'), les identifiants par $this->col(), les
# coefficients par $this->num(). Sont tolérées les variables d'identifiants déjà
# validés par col() (statusCol, startCycleCol, columnList) ou statiques (colonneSql,
# where, marks, rowSql).
#
# Usage : tests/sql-guard.sh   (code retour 1 si alerte)
cd "$(dirname "$0")/.." || exit 2
status=0

EXCLUDES=(':(exclude)_include/AutoUpdate.class.php' ':(exclude)_include/UploadHandler.class.php')

hits=$(git grep -n -E "realEscapeString|multi_query|real_escape_string" -- '_include/*.php' "${EXCLUDES[@]}")
if [ -n "$hits" ]; then
    echo "Échappement manuel ou multi_query interdits :"; echo "$hits"; status=1
fi

hits=$(git grep -n -i -E "(select|insert|update|delete|truncate|alter table|create table)[^;]*(\{\\$|['\"][[:space:]]*\.[[:space:]]*\\$)" -- '_include/*.php' "${EXCLUDES[@]}" \
    | grep -v -F -e '$this->col(' -e '$this->num(' -e '->log->' \
    | grep -v -E '^[^:]+:[0-9]+:[[:space:]]*(//|\*)' \
    | grep -v -E '(\{\$|\.\$)(statusCol|startCycleCol|columnList|colonneSql|where|marks|rowSql)\b')
if [ -n "$hits" ]; then
    echo "Valeur variable dans du SQL :"; echo "$hits"; status=1
fi

[ $status -eq 0 ] && echo "sql-guard : OK"
exit $status

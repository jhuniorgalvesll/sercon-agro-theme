#!/usr/bin/env bash
# Construye los paquetes de producción y sus metadatos de verificación.
#
#   bin/build-release.sh            # usa la versión de style.css
#   TAG=v1.2.0 bin/build-release.sh # además exige que la etiqueta coincida
#   MINIFY=0 bin/build-release.sh   # sin minificación (si no hay Node.js)
#
# Salida en dist/:
#   sercon-agro-X.Y.Z.zip          (carpeta raíz única sercon-agro/)
#   sercon-agro-X.Y.Z.zip.sha256
#   sercon-agro-X.Y.Z.json         (manifiesto leído por SERCON Update Manager)
#   sercon-update-manager-A.B.C.zip (+ .sha256)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"
SLUG="sercon-agro"
DIST="$ROOT/dist"
BUILD="$ROOT/build"

header() { grep -m1 -E "^[[:space:]]*\*?[[:space:]]*$1:" "$2" | sed -E "s/^[[:space:]]*\*?[[:space:]]*$1:[[:space:]]*//" | tr -d '\r'; }

VERSION="$(header 'Version' style.css)"
REQ_WP="$(header 'Requires at least' style.css)"
REQ_PHP="$(header 'Requires PHP' style.css)"
CONST_VERSION="$(grep -oE "SERCON_AGRO_VERSION', '[^']+'" functions.php | sed -E "s/.*', '//; s/'//")"

fail() { echo "ERROR: $*" >&2; exit 1; }

[[ "$VERSION" =~ ^[0-9]+\.[0-9]+\.[0-9]+(-[0-9A-Za-z.]+)?$ ]] || fail "Versión no SemVer en style.css: '$VERSION'"
[[ "$VERSION" == "$CONST_VERSION" ]] || fail "style.css ($VERSION) y SERCON_AGRO_VERSION ($CONST_VERSION) no coinciden"
grep -qE "^## \[$VERSION\]" CHANGELOG.md || fail "CHANGELOG.md no tiene la sección ## [$VERSION]"
grep -qE "^Stable tag: $VERSION\s*$" readme.txt || fail "readme.txt (Stable tag) no coincide con $VERSION"
if [[ -n "${TAG:-}" ]]; then
	[[ "${TAG#v}" == "$VERSION" ]] || fail "La etiqueta $TAG no coincide con la versión $VERSION"
fi

rm -rf "$BUILD" && mkdir -p "$BUILD/$SLUG" "$DIST"

# Copia respetando .distignore.
EXCLUDES=()
while IFS= read -r line; do
	[[ -z "$line" || "$line" == \#* ]] && continue
	EXCLUDES+=( "--exclude=$line" )
done < .distignore
tar "${EXCLUDES[@]}" -cf - . | tar -xf - -C "$BUILD/$SLUG"

# Minificación (solo en el paquete; el repositorio conserva el código fuente legible).
if [[ "${MINIFY:-1}" == "1" ]]; then
	command -v npx >/dev/null || fail "Se necesita Node.js para minificar (o usa MINIFY=0)"
	for css in "$BUILD/$SLUG"/assets/css/*.css; do
		[[ "$css" == *.min.css ]] && continue
		npx --no-install lightningcss --minify "$css" -o "${css%.css}.min.css"
	done
	for js in "$BUILD/$SLUG"/assets/js/*.js; do
		[[ "$js" == *.min.js ]] && continue
		npx --no-install terser "$js" --compress --mangle --comments false -o "${js%.js}.min.js"
	done
fi

# Comprobaciones de seguridad del contenido.
if find "$BUILD/$SLUG" \( -name '.env*' -o -name '*.sql' -o -name '*.log' -o -name 'node_modules' -o -name '.git' \) | grep -q .; then
	fail "El paquete contiene archivos prohibidos"
fi
if grep -rIlE "(ghp_|github_pat_)[A-Za-z0-9_]{20,}" "$BUILD/$SLUG" >/dev/null 2>&1; then
	fail "Posible token de GitHub dentro del paquete"
fi

ZIP="$DIST/$SLUG-$VERSION.zip"
rm -f "$ZIP"
( cd "$BUILD" && zip -rqX "$ZIP" "$SLUG" )

# Estructura: una única carpeta raíz sercon-agro/ con style.css.
ROOTS="$(unzip -Z1 "$ZIP" | cut -d/ -f1 | sort -u)"
[[ "$ROOTS" == "$SLUG" ]] || fail "El ZIP debe tener una única carpeta raíz $SLUG/ (encontrado: $ROOTS)"
unzip -Z1 "$ZIP" | grep -qx "$SLUG/style.css" || fail "Falta $SLUG/style.css en el ZIP"

SHA="$(sha256sum "$ZIP" | cut -d' ' -f1)"
echo "$SHA  $(basename "$ZIP")" > "$ZIP.sha256"

# Manifiesto.
python3 - "$VERSION" "$SHA" "$REQ_WP" "$REQ_PHP" "$DIST/$SLUG-$VERSION.json" <<'PY'
import json, re, sys, datetime
version, sha, req_wp, req_php, out = sys.argv[1:6]
changelog = open("CHANGELOG.md", encoding="utf-8").read()
m = re.search(r"^## \[" + re.escape(version) + r"\][^\n]*\n(.*?)(?=^## \[|\Z)", changelog, re.S | re.M)
notes = m.group(1).strip() if m else ""
notes = re.sub(r"^\[[^\]]+\]:\s*\S+\s*$", "", notes, flags=re.M).strip()
compat = json.load(open("compatibility.json", encoding="utf-8"))
manifest = {
    "slug": "sercon-agro",
    "name": "SERCON Agro Theme",
    "version": version,
    "package": f"sercon-agro-{version}.zip",
    "sha256": sha,
    "requires_wp": req_wp,
    "requires_php": req_php,
    "tested_wp": compat.get("tested_wp", ""),
    "tested_php": compat.get("tested_php", ""),
    "tested_woocommerce": compat.get("tested_woocommerce", ""),
    "tested_elementor": compat.get("tested_elementor", ""),
    "security": bool(re.search(r"^### Seguridad", notes, re.M)),
    "breaking": bool(re.search(r"^### (Incompatible|Cambios incompatibles)", notes, re.M)),
    "changelog": notes,
    "docs_url": compat.get("docs_url", ""),
    "built_at": datetime.datetime.now(datetime.timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ"),
}
json.dump(manifest, open(out, "w", encoding="utf-8"), ensure_ascii=False, indent=2)
PY

# Plugin auxiliar SERCON Update Manager.
UM_DIR="update-manager/sercon-update-manager"
UM_VERSION="$(header 'Version' "$UM_DIR/sercon-update-manager.php")"
UM_ZIP="$DIST/sercon-update-manager-$UM_VERSION.zip"
rm -f "$UM_ZIP"
( cd update-manager && zip -rqX "$UM_ZIP" sercon-update-manager -x '*.DS_Store' )
echo "$(sha256sum "$UM_ZIP" | cut -d' ' -f1)  $(basename "$UM_ZIP")" > "$UM_ZIP.sha256"

rm -rf "$BUILD"
echo "Paquetes generados en dist/:"
ls -1 "$DIST"

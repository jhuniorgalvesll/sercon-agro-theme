#!/usr/bin/env python3
"""Genera assets/data/ubigeo-pe.json (catálogo UBIGEO INEI 2025 del Perú).

Fuentes (licencia MIT), descargadas manualmente; el tema no las consulta en línea:
  A: github.com/MichaelSuarez0/ubigeos_peru  databases/ubigeo_inei_2025.csv
  B: github.com/AlejandroPerezPortocarrero/historic_ubigeo_peru  inst/extdata/districts.csv

Se usa A (nombres con tildes) y se contrasta con B: los códigos que solo
estén en B (distritos creados después de A) se agregan, y las diferencias de
nombre o de provincia se resuelven a favor de B (que cita la norma de creación).

Uso: python3 tools/build-ubigeo.py RUTA_A RUTA_B
"""
import csv
import json
import sys
import unicodedata

STATES = {
    "01": "AMA", "02": "ANC", "03": "APU", "04": "ARE", "05": "AYA", "06": "CAJ",
    "07": "CAL", "08": "CUS", "09": "HUV", "10": "HUC", "11": "ICA", "12": "JUN",
    "13": "LAL", "14": "LAM", "15": "LIM", "16": "LOR", "17": "MDD", "18": "MOQ",
    "19": "PAS", "20": "PIU", "21": "PUN", "22": "SAM", "23": "TAC", "24": "TUM",
    "25": "UCA",
}
SMALL = {"de", "del", "la", "las", "los", "y", "el"}


def plain(text):
    return unicodedata.normalize("NFD", text).encode("ascii", "ignore").decode().upper().strip()


def title(text):
    words = text.lower().split()
    return " ".join(w if (i and w in SMALL) else w[:1].upper() + w[1:] for i, w in enumerate(words)).replace("(k", "(K")


def main(path_a, path_b):
    a, b = {}, {}
    with open(path_a, encoding="utf-8-sig") as fh:
        for row in csv.DictReader(fh, delimiter=";"):
            a[row["ubigeo"]] = [row["departamento"], row["provincia"], row["distrito"]]
    with open(path_b, encoding="utf-8") as fh:
        for row in csv.DictReader(fh):
            if row.get("census_2025", "1") in ("1", "TRUE"):
                b[row["inei"]] = [row["department"], row["province"], row["district"]]

    districts = {}
    for code, (dep, prov, dist) in a.items():
        if code in b:
            bdep, bprov, bdist = b[code]
            if plain(prov) != plain(bprov):
                prov = title(bprov)
            if plain(dist) != plain(bdist):
                dist = title(bdist)
        districts[code] = (dep, prov, dist)
    for code, (dep, prov, dist) in b.items():
        if code not in districts:
            districts[code] = (title(dep), title(prov), title(dist))

    # Nombre de provincia: el más frecuente entre sus distritos (con tildes).
    prov_names = {}
    for code, (_, prov, _) in districts.items():
        prov_names.setdefault(code[:4], {}).setdefault(prov, 0)
        prov_names[code[:4]][prov] += 1

    out = {}
    for code in sorted(districts):
        state = STATES[code[:2]]
        if code[:4] == "1501":
            state = "LMA"  # WooCommerce separa Lima Metropolitana (provincia de Lima).
        pcode = code[:4]
        pname = max(prov_names[pcode].items(), key=lambda kv: kv[1])[0]
        provs = out.setdefault(state, [])
        if not provs or provs[-1][0] != pcode:
            provs.append([pcode, pname, []])
        provs[-1][2].append([code, districts[code][2]])

    data = {
        "source": "UBIGEO INEI, Censos Nacionales 2025. Ver docs/checkout-multipaso.md.",
        "counts": {
            "departments": len({c[:2] for c in districts}),
            "provinces": len({c[:4] for c in districts}),
            "districts": len(districts),
        },
        "states": out,
    }
    json.dump(data, sys.stdout, ensure_ascii=False, separators=(",", ":"))


if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2])

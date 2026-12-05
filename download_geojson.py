#!/usr/bin/env python3
"""Télécharge une seule fois le GeoJSON ADM1 officiel de la Côte d'Ivoire.

Source : geoBoundaries, jeu de données ouvert World Bank / OCHA Côte d'Ivoire
(limites administratives de 2016, licence CC BY 4.0).

Le fichier est enregistré dans le dossier statique public de l'application
Laravel : public/static/data/civ_districts.geojson.
"""

from __future__ import annotations

import argparse
import json
import sys
from pathlib import Path
from urllib.request import Request, urlopen

API_URL = "https://www.geoboundaries.org/api/current/gbOpen/CIV/ADM1/"
DEFAULT_OUTPUT = Path(__file__).resolve().parent / "public" / "static" / "data" / "civ_districts.geojson"
EXPECTED_DISTRICTS = 14


def fetch_json(url: str) -> dict:
    request = Request(url, headers={"User-Agent": "Sentinelle-Sante/1.0"})
    with urlopen(request, timeout=60) as response:
        if response.status != 200:
            raise RuntimeError(f"Réponse HTTP {response.status} pour {url}")
        return json.loads(response.read().decode("utf-8"))


def main() -> int:
    parser = argparse.ArgumentParser(description="Télécharge les 14 districts de Côte d'Ivoire.")
    parser.add_argument(
        "--output",
        type=Path,
        default=DEFAULT_OUTPUT,
        help=f"Fichier de sortie (défaut : {DEFAULT_OUTPUT})",
    )
    args = parser.parse_args()

    print(f"Lecture des métadonnées : {API_URL}")
    metadata = fetch_json(API_URL)

    if metadata.get("admUnitCount") != str(EXPECTED_DISTRICTS):
        raise RuntimeError(
            f"Nombre de districts inattendu : {metadata.get('admUnitCount')} "
            f"(attendu : {EXPECTED_DISTRICTS})"
        )

    source_url = metadata.get("simplifiedGeometryGeoJSON") or metadata["gjDownloadURL"]
    print(f"Téléchargement du GeoJSON : {source_url}")
    geojson = fetch_json(source_url)

    features = geojson.get("features", [])
    if geojson.get("type") != "FeatureCollection" or len(features) != EXPECTED_DISTRICTS:
        raise RuntimeError(
            f"GeoJSON invalide : {len(features)} entités trouvées "
            f"(attendu : {EXPECTED_DISTRICTS})"
        )

    args.output.parent.mkdir(parents=True, exist_ok=True)
    args.output.write_text(
        json.dumps(geojson, ensure_ascii=False, separators=(",", ":")),
        encoding="utf-8",
    )

    names = [feature.get("properties", {}).get("shapeName", "?") for feature in features]
    print(f"Enregistré : {args.output}")
    print(f"{len(features)} districts : {', '.join(sorted(names))}")
    print(f"Source : {metadata.get('boundarySource', 'geoBoundaries')}")
    print(f"Licence : {metadata.get('boundaryLicense', 'CC BY 4.0')}")

    return 0


if __name__ == "__main__":
    try:
        raise SystemExit(main())
    except Exception as exc:  # noqa: BLE001 - script autonome, message lisible
        print(f"Erreur : {exc}", file=sys.stderr)
        raise SystemExit(1)

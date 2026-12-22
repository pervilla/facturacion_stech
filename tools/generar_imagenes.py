#!/usr/bin/env python3
"""
Genera imágenes de productos con Pollinations.ai (API gratuita, sin API key).

Uso:
    python tools/generar_imagenes.py
    python tools/generar_imagenes.py --only chocoberry,fresa
    python tools/generar_imagenes.py --size 1024 --model turbo
    python tools/generar_imagenes.py --transparent   # necesita: python -m pip install pillow "rembg[cpu]"

Nota: Pollinations gratis permite ~1 imagen cada 45 segundos por red
(si se supera responde 402 y el script espera y reintenta). Con API key
de https://enter.pollinations.ai/ el límite es mayor.

Las imágenes se guardan en tools/generated/ por defecto. Revísalas antes de
copiarlas a public/cake/bruma/img/.
"""

import argparse
import io
import re
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent

# Prompt por archivo (sin extensión). Edita/agrega los que necesites.
# "aislado sobre fondo blanco liso" ayuda a que luego se pueda quitar el fondo.
ITEMS = {
    "torta-chocoberry": "pastel de chocolate artesanal decorado con fresas y berries, aislado sobre fondo blanco liso, fotografia de producto, luz de estudio suave, alta calidad",
    "torta-chocomenta": "pastel de chocolate y menta artesanal, aislado sobre fondo blanco liso, fotografia de producto, luz de estudio suave, alta calidad",
    "torta-oreo": "torta artesanal de galletas oreo y crema, aislada sobre fondo blanco liso, fotografia de producto, luz de estudio suave, alta calidad",
    "torta-tres-leches-lucuma": "torta tres leches de lucuma artesanal, aislada sobre fondo blanco liso, fotografia de producto, luz de estudio suave, alta calidad",
    "fresa": "fresa fresca entera, aislada sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "berrys": "frutos rojos variados frescos (berries), aislados sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "canela": "ramas de canela, aisladas sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "menta": "hojas de menta fresca, aisladas sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "durazno": "durazno fresco, aislado sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "chocolate": "trozo de chocolate artesanal, aislado sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "galletas-oreo": "galletas de chocolate tipo oreo, aisladas sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "medialuna": "medialuna de manteca artesanal, aislada sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
    "alfajor": "alfajor artesanal, aislado sobre fondo blanco liso, fotografia de producto, luz de estudio suave",
}


def descargar(url: str, intentos: int = 2, timeout: int = 120) -> bytes:
    """Descarga la imagen; si Pollinations responde 402/429 espera lo indicado y reintenta."""
    for intento in range(intentos + 1):
        req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
        try:
            with urllib.request.urlopen(req, timeout=timeout) as resp:
                return resp.read()
        except urllib.error.HTTPError as e:
            body = e.read().decode("utf-8", "ignore")
            if e.code in (402, 429) and intento < intentos:
                m = re.search(r"Retry after (\d+)s", body, re.IGNORECASE)
                espera = (int(m.group(1)) + 3) if m else 48
                print(f"  límite gratuito alcanzado; esperando {espera}s para reintentar...")
                time.sleep(espera)
                continue
            raise RuntimeError(f"HTTP {e.code}: {body[:200]}")
    raise RuntimeError("No se pudo descargar la imagen")


def generar_imagen(nombre: str, prompt: str, out_dir: Path, args) -> bool:
    params = {
        "width": args.size,
        "height": args.size,
        "model": args.model,
        "nologo": "true",
        "seed": args.seed,
    }
    url = "https://image.pollinations.ai/prompt/" + urllib.parse.quote(prompt) + "?" + urllib.parse.urlencode(params)

    print(f"[{nombre}] generando {args.size}x{args.size} con {args.model}...")
    try:
        data = descargar(url)
    except Exception as e:
        print(f"[{nombre}] ERROR: {e}")
        return False

    if not data:
        print(f"[{nombre}] ERROR: respuesta vacía")
        return False

    if args.transparent:
        try:
            from PIL import Image
            from rembg import remove

            img = Image.open(io.BytesIO(data))
            result = remove(img)
            path = out_dir / f"{nombre}.png"
            result.save(path)
            print(f"[{nombre}] OK -> {path} (transparente)")
            return True
        except ImportError:
            print(f"[{nombre}] aviso: falta pillow/rembg; se guarda con fondo blanco")
            print("         instala con: python -m pip install pillow \"rembg[cpu]\"")

    path = out_dir / f"{nombre}.jpg"
    path.write_bytes(data)
    print(f"[{nombre}] OK -> {path}")
    return True


def main() -> int:
    parser = argparse.ArgumentParser(description="Genera imágenes de productos con Pollinations.ai")
    parser.add_argument("--out", default=str(ROOT / "tools" / "generated"), help="carpeta de salida")
    parser.add_argument("--size", type=int, default=1024, help="ancho/alto en px (cuadrado)")
    parser.add_argument("--model", default="turbo", help="modelo: turbo (gratis), flux (puede requerir créditos/token)")
    parser.add_argument("--seed", type=int, default=42, help="semilla base")
    parser.add_argument("--only", default="", help="lista separada por comas de claves de ITEMS")
    parser.add_argument("--transparent", action="store_true", help="quitar fondo con rembg y guardar PNG")
    parser.add_argument("--delay", type=float, default=50.0, help="pausa entre imágenes (gratis: 1 cada ~45s)")
    args = parser.parse_args()

    out_dir = Path(args.out)
    out_dir.mkdir(parents=True, exist_ok=True)

    claves = list(ITEMS.keys())
    if args.only.strip():
        seleccion = [c.strip() for c in args.only.split(",") if c.strip()]
        faltan = [c for c in seleccion if c not in ITEMS]
        if faltan:
            print("Claves no encontradas:", ", ".join(faltan))
            print("Disponibles:", ", ".join(ITEMS.keys()))
            return 2
        claves = seleccion

    ok = 0
    for i, clave in enumerate(claves):
        if generar_imagen(clave, ITEMS[clave], out_dir, args):
            ok += 1
        if i < len(claves) - 1 and args.delay > 0:
            time.sleep(args.delay)

    print(f"\nListo: {ok}/{len(claves)} imágenes en {out_dir}")
    return 0 if ok == len(claves) else 1


if __name__ == "__main__":
    sys.exit(main())

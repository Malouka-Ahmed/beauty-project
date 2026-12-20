"""Add many products to the database at once from products.csv.

1. Open products.csv in Excel, add one row per product, save as CSV.
2. Run:  python import_products.py
Products whose barcode already exists are updated, new ones are added.
"""
import csv
import os
import re
import sys

from db import connect

here = os.path.dirname(os.path.abspath(__file__))
path = os.path.join(here, "products.csv")
if not os.path.exists(path):
    sys.exit("products.csv not found next to this script.")

TYPES, FINISHES = ("lipstick", "blush"), ("matte", "gloss")
conn = connect()
added = updated = 0
errors = []

with open(path, newline="", encoding="utf-8-sig") as f:
    for n, row in enumerate(csv.DictReader(f), start=2):      # row 1 is the header
        row = {k.strip().lower(): (v or "").strip() for k, v in row.items() if k}
        if not any(row.values()):
            continue                                            # skip blank lines
        barcode = re.sub(r"\D", "", row.get("barcode", ""))     # keep digits only
        hexc = row.get("hex_color", "").upper()
        if not hexc.startswith("#"):
            hexc = "#" + hexc
        t, fin = row.get("type", "").lower(), row.get("finish", "").lower()

        problem = None
        if len(barcode) not in (8, 12, 13):
            problem = f"barcode '{row.get('barcode')}' must be 8, 12 or 13 digits"
        elif not re.fullmatch(r"#[0-9A-F]{6}", hexc):
            problem = f"hex_color '{row.get('hex_color')}' must look like #C21E33"
        elif t not in TYPES:
            problem = f"type '{t}' must be one of {TYPES}"
        elif fin not in FINISHES:
            problem = f"finish '{fin}' must be one of {FINISHES}"
        elif not all(row.get(c) for c in ("brand", "name", "shade")):
            problem = "brand, name and shade can't be empty"
        if problem:
            errors.append(f"  row {n}: {problem}")
            continue

        exists = conn.execute("SELECT 1 FROM products WHERE barcode=?", (barcode,)).fetchone()
        conn.execute(
            "INSERT INTO products (barcode, brand, name, shade, type, hex_color, finish) "
            "VALUES (?,?,?,?,?,?,?) ON CONFLICT(barcode) DO UPDATE SET "
            "brand=excluded.brand, name=excluded.name, shade=excluded.shade, "
            "type=excluded.type, hex_color=excluded.hex_color, finish=excluded.finish",
            (barcode, row["brand"], row["name"], row["shade"], t, hexc, fin))
        updated += bool(exists)
        added += not exists

conn.commit()
total = conn.execute("SELECT COUNT(*) FROM products").fetchone()[0]
print(f"Added {added}, updated {updated}. Products in database now: {total}")
if errors:
    print("\nThese rows were SKIPPED, fix them in products.csv and run again:")
    print("\n".join(errors))

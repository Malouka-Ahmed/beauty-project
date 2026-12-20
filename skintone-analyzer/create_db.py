"""Run once: creates beauty.db, builds the 4 tables, and loads every product."""
import os
import sqlite3

from db import DB_PATH
from products import DB as PRODUCTS      # old hard-coded dict, used only to fill the database

here = os.path.dirname(os.path.abspath(__file__))
conn = sqlite3.connect(DB_PATH)
with open(os.path.join(here, "schema.sql")) as f:
    conn.executescript(f.read())

for barcode, p in PRODUCTS.items():
    conn.execute(
        "INSERT OR IGNORE INTO products (barcode, brand, name, shade, type, hex_color, finish) "
        "VALUES (?, ?, ?, ?, ?, ?, ?)",
        (barcode, p["brand"], p["name"], p["shade"], p["type"], p["hex"], p["finish"]))

conn.execute("INSERT OR IGNORE INTO users (username, email) VALUES ('demo', 'demo@example.com')")
conn.commit()

print("Database created:", DB_PATH)
for t in ("users", "products", "sessions", "session_details"):
    print(f"  {t:<16} {conn.execute(f'SELECT COUNT(*) FROM {t}').fetchone()[0]} rows")
conn.close()

"""Makes printable/showable barcode PNGs for the 6 demo products into ./barcodes"""
import os

import barcode
from barcode.writer import ImageWriter

from products import DB

os.makedirs("barcodes", exist_ok=True)
for code, p in DB.items():
    name = f"{p['type']}_{p['shade'].replace(' ', '_')}"
    b = barcode.get("ean13", code[:12], writer=ImageWriter())   # 13th digit is added automatically
    path = b.save(f"barcodes/{name}", options={"module_height": 22, "font_size": 10, "quiet_zone": 8, "write_text": True})
    print(f"{p['shade']:<12} {p['type']:<9} {code}  ->  {path}")
print("\nDone. Open the 'barcodes' folder and show an image on your phone or print it.")

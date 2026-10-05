"""Shared product data. Demo barcodes are valid EAN-13 (check digit computed automatically).

Shades are picked to look like real, popular colours (a true red, a
universally-flattering nude-pink gloss, a deep berry, and three natural
blush tones) rather than muddy demo placeholders.
"""


def ean13(prefix12: str) -> str:
    s = sum(int(d) * (3 if i % 2 else 1) for i, d in enumerate(prefix12))
    return prefix12 + str((10 - s % 10) % 10)


_BASE = [
    ("100000000001", {"brand": "Demo Beauty", "name": "Velvet Lip",  "shade": "Classic Red",  "type": "lipstick", "hex": "#C21E33", "finish": "matte"}),
    ("100000000002", {"brand": "Demo Beauty", "name": "Gloss Kiss",  "shade": "Nude Pink",     "type": "lipstick", "hex": "#D08A82", "finish": "gloss"}),
    ("100000000003", {"brand": "Demo Beauty", "name": "Velvet Lip",  "shade": "Berry Wine",    "type": "lipstick", "hex": "#7C2A44", "finish": "matte"}),
    ("200000000001", {"brand": "Demo Beauty", "name": "Cheek Glow",  "shade": "Peach Glow",    "type": "blush",    "hex": "#F2A679", "finish": "matte"}),
    ("200000000002", {"brand": "Demo Beauty", "name": "Cheek Glow",  "shade": "Pink Flush",    "type": "blush",    "hex": "#E8768F", "finish": "matte"}),
    ("200000000003", {"brand": "Demo Beauty", "name": "Cheek Glow",  "shade": "Soft Coral",    "type": "blush",    "hex": "#E9876F", "finish": "matte"}),
]

DB = {ean13(prefix): prod for prefix, prod in _BASE}
DEMO_CODES = list(DB.keys())   # order: 3 lipsticks, then 3 blushes

# Real products (UPC-A codes, exactly as printed on the actual packaging) so
# a live scan of the real thing applies instantly, with no extra steps.
REAL_PRODUCTS = {
    "816657022513": {"brand": "Fenty Beauty", "name": "Gloss Bomb Universal Lip Luminizer",
                      "shade": "Fenty Glow", "type": "lipstick", "hex": "#DFA79A", "finish": "gloss"},
    "840122900037": {"brand": "Rare Beauty", "name": "Soft Pinch Liquid Blush",
                      "shade": "Grateful", "type": "blush", "hex": "#E0768A", "finish": "matte"},
    "607845040309": {"brand": "NARS", "name": "Blush",
                      "shade": "Orgasm", "type": "blush", "hex": "#E2937D", "finish": "matte"},
    "773602040605": {"brand": "MAC", "name": "Retro Matte Lipstick",
                      "shade": "Ruby Woo", "type": "lipstick", "hex": "#AD0A28", "finish": "matte"},
}
DB.update(REAL_PRODUCTS)

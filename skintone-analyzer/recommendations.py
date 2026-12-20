import re

import cv2
import numpy as np

from db import (
    connect_neo4j,
    get_product_by_barcode_neo4j,
    get_products_by_type_neo4j
)


# ==================================================
# 1. Helper functions
# ==================================================

def normalize_text(value):
    """Normalize text for consistent comparisons."""

    return " ".join(
        str(value or "").lower().strip().split()
    )


def color_similarity(hex1, hex2):
    """Calculate RGB color similarity between two HEX colors."""

    try:

        hex1 = str(hex1 or "").strip().lstrip("#")
        hex2 = str(hex2 or "").strip().lstrip("#")

        if not re.fullmatch(r"[0-9a-fA-F]{6}", hex1):
            return 0.0

        if not re.fullmatch(r"[0-9a-fA-F]{6}", hex2):
            return 0.0

        rgb1 = [
            int(hex1[i:i + 2], 16)
            for i in (0, 2, 4)
        ]

        rgb2 = [
            int(hex2[i:i + 2], 16)
            for i in (0, 2, 4)
        ]

        distance = sum(
            (a - b) ** 2
            for a, b in zip(rgb1, rgb2)
        ) ** 0.5

        max_distance = (3 * 255 ** 2) ** 0.5

        return max(
            0.0,
            1 - distance / max_distance
        )

    except (ValueError, TypeError):

        return 0.0


def valid_hex(value):
    """Check whether a HEX color is valid."""

    value = str(value or "").strip().lstrip("#")

    return bool(
        re.fullmatch(r"[0-9a-fA-F]{6}", value)
    )


def text_similarity(text1, text2):
    """Calculate Jaccard similarity between two texts."""

    words1 = set(
        re.findall(r"\w+", normalize_text(text1))
    )

    words2 = set(
        re.findall(r"\w+", normalize_text(text2))
    )

    if not words1 or not words2:
        return 0.0

    return len(words1 & words2) / len(words1 | words2)


def is_duplicate(target, product):
    """Exclude products with identical brand, name, shade and type."""

    return (
        normalize_text(target.get("brand"))
        == normalize_text(product.get("brand"))

        and normalize_text(target.get("name"))
        == normalize_text(product.get("name"))

        and normalize_text(target.get("shade"))
        == normalize_text(product.get("shade"))

        and normalize_text(target.get("type"))
        == normalize_text(product.get("type"))
    )


# ==================================================
# 2. Calculate product similarity
# ==================================================

def calculate_similarity(target, product):

    scores = []
    weights = []

    # Color similarity: 40%

    if (
        valid_hex(target.get("hex"))
        and valid_hex(product.get("hex"))
    ):

        scores.append(
            color_similarity(
                target["hex"],
                product["hex"]
            )
        )

        weights.append(0.40)

    # Finish similarity: 20%

    target_finish = normalize_text(
        target.get("finish")
    )

    product_finish = normalize_text(
        product.get("finish")
    )

    if target_finish and product_finish:

        scores.append(
            1.0 if target_finish == product_finish else 0.0
        )

        weights.append(0.20)

    # Shade similarity: 20%

    if target.get("shade") and product.get("shade"):

        scores.append(
            text_similarity(
                target["shade"],
                product["shade"]
            )
        )

        weights.append(0.20)

    # Product name similarity: 10%

    if target.get("name") and product.get("name"):

        scores.append(
            text_similarity(
                target["name"],
                product["name"]
            )
        )

        weights.append(0.10)

    # Brand similarity: 10%

    target_brand = normalize_text(
        target.get("brand")
    )

    product_brand = normalize_text(
        product.get("brand")
    )

    if target_brand and product_brand:

        scores.append(
            1.0 if target_brand == product_brand else 0.0
        )

        weights.append(0.10)

    if not weights:
        return 0.0

    # Normalize weights if some information is missing

    total_weight = sum(weights)

    final_score = sum(
        score * weight
        for score, weight in zip(scores, weights)
    ) / total_weight

    return round(final_score, 4)


# ==================================================
# 3. Main recommendation function using Neo4j
# ==================================================

def get_recommendations(
    scanned_barcode,
    limit=5,
    min_similarity=0.35
):

    driver = None

    try:

        # --------------------------------------------------
        # A. Connect to Neo4j
        # --------------------------------------------------

        driver = connect_neo4j()

        # --------------------------------------------------
        # B. Find scanned product using barcode
        # --------------------------------------------------

        target = get_product_by_barcode_neo4j(
            driver,
            str(scanned_barcode).strip()
        )

        if target is None:

            print("Product not found in Neo4j.")

            return []

        # --------------------------------------------------
        # C. Retrieve products of the same makeup type
        # --------------------------------------------------

        product_type = target.get("type")

        if not normalize_text(product_type):

            print("Product type is missing.")

            return []

        products = get_products_by_type_neo4j(
            driver,
            product_type
        )

        # --------------------------------------------------
        # D. Filter candidates
        # --------------------------------------------------

        candidates = [

            product for product in products

            if str(product.get("barcode") or "")
            != str(target.get("barcode") or "")

            and not is_duplicate(target, product)

        ]

        # --------------------------------------------------
        # E. Calculate similarity
        # --------------------------------------------------

        ranked = []

        for product in candidates:

            score = calculate_similarity(
                target,
                product
            )

            if score >= min_similarity:

                result = product.copy()

                result["similarity"] = score

                ranked.append(result)

        # --------------------------------------------------
        # F. Sort by similarity
        # --------------------------------------------------

        ranked.sort(
            key=lambda p: p["similarity"],
            reverse=True
        )

        recommendations = ranked[:max(0, limit)]

        # --------------------------------------------------
        # G. Display recommendations
        # --------------------------------------------------

        print(
            f"\nRecommendations for "
            f"{target.get('brand', '')} "
            f"{target.get('name', '')}:"
        )

        if not recommendations:

            print(
                "No sufficiently similar products found."
            )

        for product in recommendations:

            print(
                f"- {product.get('brand', '')} "
                f"{product.get('name', '')}"
                f" | Shade: {product.get('shade', '')}"
                f" | Type: {product.get('type', '')}"
                f" | Finish: {product.get('finish', '')}"
                f" | Color: {product.get('hex', '')}"
                f" | Similarity: "
                f"{product['similarity']:.1%}"
            )

        return recommendations

    except Exception as e:

        print(f"Recommendation error: {e}")

        return []

    finally:

        if driver is not None:

            driver.close()


# ==================================================
# 4. Glowora: personalized skincare + makeup from the user's profile
#    (works from SQLite, no Neo4j needed)
# ==================================================

SKINCARE = {
    "oily": {
        "morning": [("Gel cleanser", "Removes oil without stripping"),
                    ("Niacinamide serum", "Balances shine"),
                    ("Oil-free gel moisturizer", "Hydrates without grease"),
                    ("SPF 50 sunscreen", "Matte or gel finish")],
        "evening": [("Gel cleanser", "Clears the day's oil and SPF"),
                    ("Light moisturizer", "Keeps skin balanced")],
    },
    "dry": {
        "morning": [("Creamy cleanser", "Cleans without tightness"),
                    ("Hyaluronic acid serum", "Draws in water"),
                    ("Rich moisturizer", "Locks in hydration"),
                    ("SPF 50 sunscreen", "Moisturizing formula")],
        "evening": [("Creamy cleanser", "Gentle on the barrier"),
                    ("Barrier cream", "Repairs overnight")],
    },
    "combination": {
        "morning": [("Gentle gel cleanser", "Clears the T-zone, spares the cheeks"),
                    ("Niacinamide serum", "Balances the T-zone"),
                    ("Light gel moisturizer", "Hydrates without shine"),
                    ("SPF 50 sunscreen", "Every day, even indoors")],
        "evening": [("Gentle gel cleanser", "Removes sunscreen and oil"),
                    ("Hydrating serum", "Add on dry-cheek days")],
    },
    "normal": {
        "morning": [("Gentle cleanser", "Keeps your balance"),
                    ("Vitamin C serum", "Brightens and protects"),
                    ("Light moisturizer", "Everyday hydration"),
                    ("SPF 50 sunscreen", "Every day")],
        "evening": [("Gentle cleanser", "Removes the day"),
                    ("Moisturizer", "Keeps skin comfortable")],
    },
}

CONCERN_STEPS = {
    "Redness": ("evening", ("Centella or azelaic soothing serum", "Calms redness")),
    "Dark spots": ("evening", ("Azelaic acid or tranexamic serum", "Fades dark spots")),
    "Dryness": ("evening", ("Ceramide moisturizer", "Repairs dry patches")),
    "Excess oil": ("morning", ("Oil-control primer or BHA toner", "Controls shine")),
}


def skincare_routine(skin_type, concerns=None):
    """Morning/evening routine for a skin type, plus extra steps for any concerns."""

    base = SKINCARE.get(skin_type, SKINCARE["normal"])
    routine = {k: [{"step": s, "why": w} for s, w in v] for k, v in base.items()}

    for c in concerns or []:
        if c in CONCERN_STEPS:
            when, (s, w) = CONCERN_STEPS[c]
            routine[when].insert(max(0, len(routine[when]) - 1), {"step": s, "why": w, "for": c})

    return routine


def _hex_to_lab(hex_color):
    h = hex_color.lstrip("#")
    bgr = np.uint8([[[int(h[4:6], 16), int(h[2:4], 16), int(h[0:2], 16)]]])
    L, a, b = cv2.cvtColor(bgr, cv2.COLOR_BGR2LAB)[0, 0].astype(float)
    return L * 100 / 255, a - 128, b - 128


def _makeup_score(product, tone, undertone):
    L, a, b = _hex_to_lab(product["hex_color"])
    chroma = (a * a + b * b) ** 0.5
    s = 0.0

    if undertone == "warm":
        s += b / 40
    elif undertone == "cool":
        s -= b / 40

    if tone in ("Fair", "Light"):
        s += (L - 50) / 60 - chroma / 120      # softer, lighter shades
    elif tone in ("Tan", "Deep"):
        s += chroma / 60                       # richer, more saturated shades

    return s


def makeup_picks(conn, profile, per_type=2):
    """Best lipsticks and blushes for the user's skin tone and undertone (SQLite, no Neo4j)."""

    rows = [dict(r) for r in conn.execute("SELECT * FROM products")]
    out = []

    for t in ("lipstick", "blush"):
        ranked = sorted(
            (r for r in rows if r["type"] == t),
            key=lambda r: _makeup_score(r, profile["skin_tone"], profile["undertone"]),
            reverse=True
        )

        for r in ranked[:per_type]:
            out.append({
                "product_id": r["product_id"], "type": t, "brand": r["brand"],
                "name": r["name"], "shade": r["shade"], "hex": r["hex_color"],
                "finish": r["finish"],
                "why": f"Suits {profile['skin_tone'].lower()} skin with a {profile['undertone']} undertone",
            })

    return out


# ==================================================
# 5. Run program
# ==================================================

if __name__ == "__main__":

    barcode = input(
        "Enter product barcode: "
    ).strip()

    get_recommendations(barcode)
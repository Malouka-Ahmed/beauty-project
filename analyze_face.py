import cv2
import mediapipe as mp
import numpy as np
import json
import sys
import os

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
if BASE_DIR not in sys.path:
    sys.path.insert(0, BASE_DIR)

import skin_analysis  # new Glowora skin analyzer (skin type, tone, undertone)

MODEL_PATH = os.path.join(BASE_DIR, "face_landmarker.task")
if not os.path.exists(MODEL_PATH):
    parent_path = os.path.join(os.path.dirname(BASE_DIR), "face_landmarker.task")
    if os.path.exists(parent_path):
        MODEL_PATH = parent_path

from mediapipe.tasks import python
from mediapipe.tasks.python import vision

def analyze_image(image_path, output_image_path=None):
    if not os.path.exists(image_path):
        return {"success": False, "error": f"Image file not found: {image_path}"}
    if not os.path.exists(MODEL_PATH):
        return {"success": False, "error": "face_landmarker.task not found."}

    base_options = python.BaseOptions(model_asset_path=MODEL_PATH)
    options = vision.FaceLandmarkerOptions(
        base_options=base_options,
        num_faces=1,
        output_face_blendshapes=False,
        output_facial_transformation_matrixes=False
    )

    try:
        detector = vision.FaceLandmarker.create_from_options(options)
    except Exception as e:
        return {"success": False, "error": f"Failed to initialize MediaPipe: {str(e)}"}

    def read_image_robustly(path):
        # First try OpenCV directly
        img = cv2.imread(path)
        if img is not None:
            return img

        # Try reading raw bytes via numpy decode
        try:
            with open(path, "rb") as f:
                bytes_data = bytearray(f.read())
            nparr = np.asarray(bytes_data, dtype=np.uint8)
            img = cv2.imdecode(nparr, cv2.IMREAD_COLOR)
            if img is not None:
                return img
        except Exception:
            pass

        # Try Pillow (PIL) which supports HEIF/AVIF/TIFF if plugins present
        try:
            from PIL import Image
            with Image.open(path) as pil_img:
                rgb_pil = pil_img.convert("RGB")
                img = cv2.cvtColor(np.array(rgb_pil), cv2.COLOR_RGB2BGR)
                return img
        except Exception:
            pass

        return None

    img = read_image_robustly(image_path)
    if img is None:
        detector.close()
        return {"success": False, "error": "Could not decode image with OpenCV or PIL."}

    height, width, _ = img.shape
    rgb_img = cv2.cvtColor(img, cv2.COLOR_BGR2RGB)
    mp_image = mp.Image(image_format=mp.ImageFormat.SRGB, data=rgb_img)

    detection_result = detector.detect(mp_image)
    detector.close()

    if not detection_result.face_landmarks:
        return {
            "success": False,
            "face_detected": False,
            "error": "No face detected in the photo. Please use a clear, well-lit portrait."
        }

    landmarks = detection_result.face_landmarks[0]
    total_landmarks = len(landmarks)

    def pt(idx):
        lm = landmarks[idx]
        return (int(lm.x * width), int(lm.y * height))

    p_chin = pt(152)
    p_forehead = pt(10)
    p_left_cheek = pt(234)
    p_right_cheek = pt(454)

    face_h = abs(p_chin[1] - p_forehead[1])
    face_w = abs(p_right_cheek[0] - p_left_cheek[0])
    ratio = face_h / max(face_w, 1)

    if ratio > 1.45:
        face_shape = "Oval / Oblong"
    elif ratio < 1.15:
        face_shape = "Round"
    elif 1.15 <= ratio <= 1.35:
        face_shape = "Heart / Square"
    else:
        face_shape = "Oval"

    # ------------------------------------------------------------------
    # Skin analysis: NEW Glowora analyzer (replaces the old RGB-average
    # skin tone / undertone logic). Gives skin type, tone and undertone.
    # ------------------------------------------------------------------
    try:
        profile = skin_analysis.analyze_profile(skin_analysis.shrink(img))
    except ValueError as e:
        # friendly messages such as "No face found" / "Lighting is too dark"
        return {"success": False, "face_detected": True, "error": str(e)}
    except Exception as e:
        return {"success": False, "error": f"Skin analysis failed: {str(e)}"}

    skin_tone = profile["skin_tone"]                    # Fair / Light / Medium / Tan / Deep
    undertone = profile["undertone"].capitalize()       # Warm / Cool / Neutral (matches products table)
    skin_type = profile["skin_type"].capitalize()       # Oily / Dry / Combination / Normal
    hex_color = profile["tone_hex"]

    mean_r = int(hex_color[1:3], 16)
    mean_g = int(hex_color[3:5], 16)
    mean_b = int(hex_color[5:7], 16)
    luminance = 0.299 * mean_r + 0.587 * mean_g + 0.114 * mean_b

    annotated = img.copy()
    for i, lm in enumerate(landmarks):
        lx, ly = int(lm.x * width), int(lm.y * height)
        if 0 <= lx < width and 0 <= ly < height:
            if i in [10, 152, 234, 454, 1, 33, 263, 61, 291]:
                cv2.circle(annotated, (lx, ly), 3, (72, 29, 225), -1)
            else:
                cv2.circle(annotated, (lx, ly), 1, (100, 220, 180), -1)

    output_path = output_image_path or image_path.replace('.', '_annotated.')
    cv2.imwrite(output_path, annotated)

    return {
        "success": True,
        "face_detected": True,
        "landmarks_count": total_landmarks,
        "face_shape": face_shape,
        "skin_tone": skin_tone,
        "undertone": undertone,
        "skin_type": skin_type,
        "rgb": [mean_r, mean_g, mean_b],
        "hex_color": hex_color,
        "luminance": round(luminance, 1),
        "annotated_image": output_path
    }

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({"success": False, "error": "Missing input image"}))
        sys.exit(1)
    out = sys.argv[2] if len(sys.argv) > 2 else None
    print(json.dumps(analyze_image(sys.argv[1], out)))

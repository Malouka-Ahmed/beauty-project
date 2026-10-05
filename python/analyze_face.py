import cv2
import mediapipe as mp
import numpy as np
import json
import sys
import os

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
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

    # Skin sampling
    def sample_patch(landmark_idx, radius=12):
        x, y = pt(landmark_idx)
        x1, x2 = max(0, x - radius), min(width, x + radius)
        y1, y2 = max(0, y - radius), min(height, y + radius)
        patch = rgb_img[y1:y2, x1:x2]
        return patch if patch.size > 0 else None

    left_patch = sample_patch(50, radius=14)
    right_patch = sample_patch(280, radius=14)
    forehead_patch = sample_patch(10, radius=12)

    patches = [p for p in [left_patch, right_patch, forehead_patch] if p is not None]
    if patches:
        combined = np.concatenate([p.reshape(-1, 3) for p in patches], axis=0)
        mean_r = float(np.mean(combined[:, 0]))
        mean_g = float(np.mean(combined[:, 1]))
        mean_b = float(np.mean(combined[:, 2]))
    else:
        mean_r, mean_g, mean_b = 210.0, 175.0, 150.0

    luminance = 0.299 * mean_r + 0.587 * mean_g + 0.114 * mean_b
    if luminance >= 185:
        skin_tone = "Fair"
    elif luminance >= 155:
        skin_tone = "Light"
    elif luminance >= 125:
        skin_tone = "Medium"
    elif luminance >= 95:
        skin_tone = "Tan"
    else:
        skin_tone = "Deep"

    r_to_b = mean_r - mean_b
    r_to_g = mean_r - mean_g
    if r_to_b > 45 and r_to_g > 15:
        undertone = "Warm"
    elif r_to_b < 26 or (mean_b > 120 and (mean_r - mean_b) < 30):
        undertone = "Cool"
    else:
        undertone = "Neutral"

    hex_color = f"#{int(mean_r):02x}{int(mean_g):02x}{int(mean_b):02x}"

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
        "rgb": [int(mean_r), int(mean_g), int(mean_b)],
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

"""
AI Beauty - ORIGINAL real-time webcam face landmark analyzer.

This keeps the original real-time webcam script intact
(MediaPipe 468/478-point FaceLandmarker + OpenCV preview window) and adds a
thin integration layer so the Laravel "AI Beauty Bar" page can follow the
analysis live.

Usage:
    python face_landmarks.py [result_json_path] [frame_image_path]

Original controls (unchanged):
    Q = Quit
    S = Save screenshot

Added on top of the original:
    * Skin tone / undertone / face shape classification per frame
    * Latest metrics + latest annotated frame exported for the web UI
"""

import cv2
import mediapipe as mp
import numpy as np
import json
import os
import sys
import time


def log(message):
    """Safe print (works even when launched with pythonw.exe / no console)."""
    try:
        print(message)
        sys.stdout.flush()
    except Exception:
        pass


# ============================================================
# 0. OUTPUT TARGETS (web integration)
# ============================================================

BASE_DIR = os.path.dirname(os.path.abspath(__file__))


def resolve_output(relative_path):
    """Resolve a project-relative output path (root or python/ subfolder)."""
    local = os.path.join(BASE_DIR, relative_path)
    if os.path.isdir(os.path.dirname(local)):
        return local
    return os.path.join(os.path.dirname(BASE_DIR), relative_path)


RESULT_PATH = sys.argv[1] if len(sys.argv) > 1 else resolve_output(
    os.path.join("storage", "app", "face_live.json")
)
FRAME_PATH = sys.argv[2] if len(sys.argv) > 2 else resolve_output(
    os.path.join("public", "uploads", "analysis", "live_frame.jpg")
)

for target in (RESULT_PATH, FRAME_PATH):
    directory = os.path.dirname(target)
    if directory and not os.path.isdir(directory):
        os.makedirs(directory, exist_ok=True)


def write_result(**fields):
    """Atomically publish the latest analysis state for the web UI."""
    payload = {
        "pid": os.getpid(),
        "running": True,
        "finished": False,
        "error": None,
        "face_detected": False,
        "landmarks_count": 0,
        "skin_tone": None,
        "undertone": None,
        "face_shape": None,
        "hex_color": None,
        "rgb": None,
        "luminance": None,
        "fps": 0.0,
        "frames": 0,
        "face_frames": 0,
        "updated_at": time.time(),
        "frame_file": None,
    }
    payload.update(fields)
    tmp_path = RESULT_PATH + ".tmp"
    try:
        with open(tmp_path, "w", encoding="utf-8") as handle:
            json.dump(payload, handle, indent=2)
        os.replace(tmp_path, RESULT_PATH)
    except Exception as exc:
        log(f"Could not write live result: {exc}")


def publish_frame(frame):
    """Write the latest annotated frame as JPEG for the browser preview."""
    tmp_path = FRAME_PATH + ".tmp.jpg"
    try:
        cv2.imwrite(tmp_path, frame, [int(cv2.IMWRITE_JPEG_QUALITY), 85])
        os.replace(tmp_path, FRAME_PATH)
        return True
    except Exception as exc:
        log(f"Could not write live frame: {exc}")
        return False


# ============================================================
# 1. MODEL SETUP
# ============================================================

# Location of the MediaPipe model
MODEL_PATH = os.path.join(BASE_DIR, "face_landmarker.task")

# Fall back to the project root copy (Laravel app root)
if not os.path.exists(MODEL_PATH):
    MODEL_PATH = os.path.join(os.path.dirname(BASE_DIR), "face_landmarker.task")

# Check if the model exists
if not os.path.exists(MODEL_PATH):
    log("ERROR: face_landmarker.task was not found!")
    log("Make sure face_landmarker.task is in the same folder as face_landmarks.py")
    write_result(running=False, finished=True, error="face_landmarker.task was not found.")
    sys.exit(1)


# ============================================================
# 2. MEDIAPIPE FACE LANDMARKER
# ============================================================

from mediapipe.tasks import python
from mediapipe.tasks.python import vision

base_options = python.BaseOptions(
    model_asset_path=MODEL_PATH
)

options = vision.FaceLandmarkerOptions(
    base_options=base_options,
    num_faces=1,
    output_face_blendshapes=False,
    output_facial_transformation_matrixes=False
)

try:
    detector = vision.FaceLandmarker.create_from_options(options)
except Exception as exc:
    log(f"ERROR: could not initialise MediaPipe: {exc}")
    write_result(running=False, finished=True, error=f"MediaPipe init failed: {exc}")
    sys.exit(1)

log("MediaPipe Face Landmarker loaded successfully!")


# ============================================================
# 2b. SKIN / CONTOUR CLASSIFICATION (same maths as analyze_face.py)
# ============================================================

def classify_skin(rgb_img, landmarks, width, height):
    """Sample cheek + forehead patches and classify tone / undertone."""

    def sample_patch(index, radius):
        lm = landmarks[index]
        x, y = int(lm.x * width), int(lm.y * height)
        x1, x2 = max(0, x - radius), min(width, x + radius)
        y1, y2 = max(0, y - radius), min(height, y + radius)
        patch = rgb_img[y1:y2, x1:x2]
        return patch if patch.size > 0 else None

    patches = [
        p for p in (
            sample_patch(50, 14),
            sample_patch(280, 14),
            sample_patch(10, 12),
        ) if p is not None
    ]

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

    return {
        "skin_tone": skin_tone,
        "undertone": undertone,
        "rgb": [int(mean_r), int(mean_g), int(mean_b)],
        "hex_color": f"#{int(mean_r):02x}{int(mean_g):02x}{int(mean_b):02x}",
        "luminance": round(luminance, 1),
    }


def classify_face_shape(landmarks, width, height):
    """Face height / width ratio -> shape label (same thresholds as analyze_face.py)."""

    def point(index):
        lm = landmarks[index]
        return int(lm.x * width), int(lm.y * height)

    p_chin = point(152)
    p_forehead = point(10)
    p_left_cheek = point(234)
    p_right_cheek = point(454)

    face_h = abs(p_chin[1] - p_forehead[1])
    face_w = abs(p_right_cheek[0] - p_left_cheek[0])
    ratio = face_h / max(face_w, 1)

    if ratio > 1.45:
        return "Oval / Oblong"
    if ratio < 1.15:
        return "Round"
    if 1.15 <= ratio <= 1.35:
        return "Heart / Square"
    return "Oval"


# ============================================================
# 3. OPEN WEBCAM
# ============================================================

cap = cv2.VideoCapture(0)

if not cap.isOpened():
    log("ERROR: Could not open webcam.")
    log("Try changing cv2.VideoCapture(0) to cv2.VideoCapture(1)")
    write_result(
        running=False,
        finished=True,
        error="Could not open webcam. Make sure no other app is using the camera.",
    )
    detector.close()
    sys.exit(1)


# Set webcam resolution
cap.set(cv2.CAP_PROP_FRAME_WIDTH, 1280)
cap.set(cv2.CAP_PROP_FRAME_HEIGHT, 720)

log("Webcam started successfully!")
log("Controls: Q = Quit, S = Save screenshot")

write_result(running=True, face_detected=False)


# The native preview window is up — let the web UI know we are live
log("Waiting for frames...")


# ============================================================
# 4. FPS / SESSION VARIABLES
# ============================================================

previous_time = 0

frame_count = 0
face_frame_count = 0
last_metrics = {}
last_face_detected = False


# ============================================================
# 5. REAL-TIME LOOP
# ============================================================

while True:

    # Capture webcam frame
    success, frame = cap.read()

    if not success:
        log("Could not read frame from webcam.")
        break

    # Mirror the webcam
    frame = cv2.flip(frame, 1)

    # Convert BGR to RGB
    rgb_frame = cv2.cvtColor(
        frame,
        cv2.COLOR_BGR2RGB
    )

    # Convert to MediaPipe image
    mp_image = mp.Image(
        image_format=mp.ImageFormat.SRGB,
        data=rgb_frame
    )

    # Detect face landmarks
    detection_result = detector.detect(
        mp_image
    )

    frame_count += 1
    face_detected = bool(detection_result.face_landmarks)
    height, width, _ = frame.shape

    # ========================================================
    # 6. DRAW LANDMARKS (original style) + live metrics
    # ========================================================

    if face_detected:

        face_frame_count += 1

        # Get the first face
        landmarks = detection_result.face_landmarks[0]

        # Draw every landmark
        for landmark in landmarks:

            x = int(landmark.x * width)
            y = int(landmark.y * height)

            # Make sure point is inside image
            if 0 <= x < width and 0 <= y < height:

                cv2.circle(
                    frame,
                    (x, y),
                    1,
                    (0, 255, 0),
                    -1
                )

        # Highlight the geometry anchors used by the analysis
        for index in (10, 152, 234, 454, 1, 33, 263, 61, 291):

            anchor = landmarks[index]
            ax, ay = int(anchor.x * width), int(anchor.y * height)

            if 0 <= ax < width and 0 <= ay < height:
                cv2.circle(frame, (ax, ay), 4, (72, 29, 225), -1)

        # Live classification
        metrics = classify_skin(rgb_frame, landmarks, width, height)
        metrics["face_shape"] = classify_face_shape(landmarks, width, height)
        metrics["landmarks_count"] = len(landmarks)

        last_metrics = metrics
        last_face_detected = True

        # Display landmark count
        cv2.putText(
            frame,
            f"Landmarks: {len(landmarks)}",
            (20, 40),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (0, 255, 0),
            2
        )

        # Display face detected
        cv2.putText(
            frame,
            "Face Detected",
            (20, 75),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (0, 255, 0),
            2
        )

        # Display live skin diagnostics
        cv2.putText(
            frame,
            f"Tone: {metrics['skin_tone']} | Undertone: {metrics['undertone']}",
            (20, 145),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.7,
            (255, 255, 255),
            2
        )

        cv2.putText(
            frame,
            f"Face shape: {metrics['face_shape']}",
            (20, 175),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.7,
            (255, 255, 255),
            2
        )

    else:

        last_face_detected = False

        cv2.putText(
            frame,
            "No Face Detected",
            (20, 40),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (0, 255, 0),
            2
        )


    # ========================================================
    # 7. CALCULATE FPS
    # ========================================================

    current_time = time.time()
    fps = 0.0

    if previous_time != 0:

        fps = 1 / (
            current_time - previous_time
        )

        cv2.putText(
            frame,
            f"FPS: {int(fps)}",
            (20, 110),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.8,
            (255, 255, 255),
            2
        )

    previous_time = current_time

    # ========================================================
    # 7b. PUBLISH LIVE STATE FOR THE WEB APP
    # ========================================================

    if frame_count % 5 == 0:
        publish_frame(frame)

    if frame_count % 10 == 0:
        write_result(
            running=True,
            face_detected=last_face_detected,
            landmarks_count=last_metrics.get("landmarks_count", 0),
            skin_tone=last_metrics.get("skin_tone"),
            undertone=last_metrics.get("undertone"),
            face_shape=last_metrics.get("face_shape"),
            hex_color=last_metrics.get("hex_color"),
            rgb=last_metrics.get("rgb"),
            luminance=last_metrics.get("luminance"),
            fps=round(fps, 1),
            frames=frame_count,
            face_frames=face_frame_count,
            frame_file=FRAME_PATH,
        )

    # ========================================================
    # 8. SHOW WEBCAM
    # ========================================================

    cv2.imshow(
        "Real-Time Face Landmark Detection",
        frame
    )

    # ========================================================
    # 9. KEYBOARD CONTROLS
    # ========================================================

    key = cv2.waitKey(1) & 0xFF

    # Press Q to quit
    if key == ord("q"):

        break

    # Press S to save screenshot
    elif key == ord("s"):

        filename = "face_landmark_screenshot.jpg"

        cv2.imwrite(
            filename,
            frame
        )

        log(
            f"Screenshot saved: {filename}"
        )


# ============================================================
# 10. CLEAN UP
# ============================================================

cap.release()

cv2.destroyAllWindows()

detector.close()

log("Program ended.")

# ------------------------------------------------------------
# Hand the last good analysis to the web app
# ------------------------------------------------------------

has_result = bool(last_face_detected and last_metrics.get("skin_tone"))

write_result(
    running=False,
    finished=True,
    face_detected=last_face_detected,
    landmarks_count=last_metrics.get("landmarks_count", 0),
    skin_tone=last_metrics.get("skin_tone"),
    undertone=last_metrics.get("undertone"),
    face_shape=last_metrics.get("face_shape"),
    hex_color=last_metrics.get("hex_color"),
    rgb=last_metrics.get("rgb"),
    luminance=last_metrics.get("luminance"),
    fps=0.0,
    frames=frame_count,
    face_frames=face_frame_count,
    frame_file=FRAME_PATH if has_result else None,
    error=None if has_result else (
        "No face was detected during the live session. "
        "Please keep your face centred and well-lit."
    ),
)


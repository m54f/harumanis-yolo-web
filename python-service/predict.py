
from pathlib import Path
from ultralytics import YOLO
from PIL import Image
import io

BASE_DIR = Path(__file__).resolve().parent
WEIGHTS = BASE_DIR / "weights" / "best.pt"

_model = None


def get_model():
    global _model

    if _model is None:
        if not WEIGHTS.exists():
            raise FileNotFoundError(
                f"Weights tidak ditemukan: {WEIGHTS}"
            )

        _model = YOLO(str(WEIGHTS))

    return _model


def predict_image(image_input):
    model = get_model()

    # Mendukung file upload Flask maupun alamat file lokal
    if hasattr(image_input, "read"):
        image_bytes = image_input.read()
        image = Image.open(
            io.BytesIO(image_bytes)
        ).convert("RGB")
        source = image

    else:
        source = str(image_input)

    # Jalankan klasifikasi YOLO
    result = model.predict(
        source=source,
        verbose=False
    )[0]

    probs = result.probs
    index = int(probs.top1)

    # Ambil nama kelas langsung dari model
    names = model.names
    label = names[index]

    confidence = float(probs.top1conf.item())

    probabilities = {
        names[i]: float(value)
        for i, value in enumerate(probs.data.tolist())
    }

    return {
        "model_type": "yolo",
        "predicted_label": label,
        "label_name": {
            "unripe": "Mentah",
            "semi_ripe": "Setengah Matang",
            "ripe": "Matang",
            "rotten": "Busuk"
        }.get(label, label),
        "confidence": confidence,
        "probabilities": probabilities
    }

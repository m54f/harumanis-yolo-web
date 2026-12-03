from flask import Flask, request, jsonify
from predict import predict_image

app = Flask(__name__)

@app.route("/", methods=["GET"])
def home():
    return jsonify({
        "success": True,
        "message": "Mango YOLO Service is running",
        "endpoint": "/predict",
        "method": "POST"
    })


@app.route("/predict", methods=["POST"])
def predict():
    if "image" not in request.files:
        return jsonify({
            "success": False,
            "message": "File foto tidak ditemukan."
        }), 400

    image = request.files["image"]

    if image.filename == "":
        return jsonify({
            "success": False,
            "message": "Nama file kosong."
        }), 400

    try:
        result = predict_image(image)

        return jsonify({
            "success": True,
            "predicted_label": result["predicted_label"],
            "label_name": result["label_name"],
            "confidence": result["confidence"],
            "probabilities": result["probabilities"]
        })

    except Exception as e:
        return jsonify({
            "success": False,
            "message": str(e)
        }), 500


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=True)
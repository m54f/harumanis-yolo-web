"""
Kerangka model fusion.
Latih model menggunakan data berpasangan: probabilitas kelas YOLO dan
fitur sensor dari buah yang sama. Jangan memasangkan foto dan sensor
dari sample_code yang berbeda.
"""
def build_fusion_features(yolo_probabilities, mq2, mq135):
    required = {"unripe", "semi_ripe", "ripe", "rotten"}
    if not required.issubset(yolo_probabilities):
        raise ValueError("Probabilitas YOLO harus memuat empat kelas.")
    return [
        yolo_probabilities["unripe"],
        yolo_probabilities["semi_ripe"],
        yolo_probabilities["ripe"],
        yolo_probabilities["rotten"],
        mq2,
        mq135,
    ]

# Model fusion belum dilatih. Jangan mengeluarkan prediksi fusion sebelum
# dataset sinkron dan model terlatih tersedia.

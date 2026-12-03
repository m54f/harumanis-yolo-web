
<?php

/*
|--------------------------------------------------------------------------
| KONFIGURASI FUSION SEMENTARA
|--------------------------------------------------------------------------
|
| YOLO menjadi sumber prediksi utama.
| Sensor menjadi informasi pendukung berdasarkan rentang hasil kalibrasi.
|
*/

const YOLO_WEIGHT = 0.70;
const SENSOR_WEIGHT = 0.30;

// Batas usia data sensor dalam detik.
const SENSOR_MAX_AGE = 120;

// Rentang sensor per kelas.
// Isi setelah melakukan pengukuran dan kalibrasi.
//
// Format:
// 'kelas' => [
//     'mq2' => ['min' => angka, 'max' => angka],
//     'mq135' => ['min' => angka, 'max' => angka]
// ]
//
// NULL berarti belum dikalibrasi.

function getSensorCalibration(): array
{
    return [
        'unripe' => [
            'mq2' => null,
            'mq135' => null
        ],
        'semi_ripe' => [
            'mq2' => null,
            'mq135' => null
        ],
        'ripe' => [
            'mq2' => null,
            'mq135' => null
        ],
        'rotten' => [
            'mq2' => null,
            'mq135' => null
        ]
    ];
}

function isCalibrationReady(): bool
{
    $ranges = getSensorCalibration();

    foreach ($ranges as $class => $sensors) {
        foreach (['mq2', 'mq135'] as $sensor) {
            $range = $sensors[$sensor];

            if (
                !is_array($range) ||
                !isset($range['min'], $range['max']) ||
                $range['min'] >= $range['max']
            ) {
                return false;
            }
        }
    }

    return true;
}

// Mengukur kecocokan nilai sensor terhadap rentang kelas.
// Nilai 1 = berada di dalam rentang.
// Nilai 0 = berada di luar rentang.
function sensorRangeScore(float $value, array $range): float
{
    if ($value >= $range['min'] && $value <= $range['max']) {
        return 1.0;
    }

    return 0.0;
}

function calculateFusion(
    array $probabilities,
    float $mq2,
    float $mq135
): array {

    $classes = [
        'unripe',
        'semi_ripe',
        'ripe',
        'rotten'
    ];

    // Jika belum dikalibrasi, jangan mengarang kontribusi sensor.
    if (!isCalibrationReady()) {
        $scores = [];

        foreach ($classes as $class) {
            $scores[$class] = (float)($probabilities[$class] ?? 0);
        }

        $bestClass = array_keys($scores, max($scores))[0];

        return [
            'label' => $bestClass,
            'confidence' => $scores[$bestClass],
            'scores' => $scores,
            'calibrated' => false,
            'message' => 'Rentang sensor belum dikalibrasi. Keputusan sementara mengikuti YOLO.'
        ];
    }

    $ranges = getSensorCalibration();
    $scores = [];

    foreach ($classes as $class) {
        $yoloScore = (float)($probabilities[$class] ?? 0);

        $mq2Score = sensorRangeScore(
            $mq2,
            $ranges[$class]['mq2']
        );

        $mq135Score = sensorRangeScore(
            $mq135,
            $ranges[$class]['mq135']
        );

        $sensorScore = ($mq2Score + $mq135Score) / 2;

        $scores[$class] =
            (YOLO_WEIGHT * $yoloScore) +
            (SENSOR_WEIGHT * $sensorScore);
    }

    $total = array_sum($scores);

    if ($total > 0) {
        foreach ($scores as $class => $score) {
            $scores[$class] = $score / $total;
        }
    }

    $bestClass = array_keys($scores, max($scores))[0];

    return [
        'label' => $bestClass,
        'confidence' => $scores[$bestClass],
        'scores' => $scores,
        'calibrated' => true,
        'message' => 'Keputusan menggunakan kombinasi probabilitas YOLO dan kecocokan rentang sensor.'
    ];
}

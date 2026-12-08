<?php

return [
    // Batas selisih realisasi vs target pemakaian pakan (persen). Melebihi ini, keterangan wajib diisi.
    'feed_variance_tolerance' => (float) env('FARM_FEED_VARIANCE_TOLERANCE', 5),

    // Satuan telur (untuk modul produksi berikutnya).
    'eggs_per_tray' => (int) env('FARM_EGGS_PER_TRAY', 30),
];

<?php

return [
    'notify_from_months' => 10, // mulai diingatkan
    'urgent_months' => 6,       // ditandai segera
    'default_age' => 58,
    'pppk_contract_years' => 5,
    // Dicocokkan berurutan dengan "nama jabatan + jenjang".
    'rules' => [
        '/profesor|guru besar/i' => 70,
        '/asisten ahli|lektor|^dosen\b/i' => 65,
        '/ahli utama/i' => 65,
        '/madya|pimpinan tinggi/i' => 60,
        '/ahli pertama|ahli muda|pemula|terampil|mahir|penyelia/i' => 58,
    ],
];

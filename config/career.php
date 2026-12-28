<?php

return [
    // Nilai awal siklus KGB (tahun). Bisa diubah lewat application_settings (kgb.cycle_years).
    // Wajib diverifikasi terhadap ketentuan yang berlaku.
    'kgb_cycle_years' => 2,

    // Cara mencari nominal bila masa kerja tidak ada barisnya: 'exact' (default) atau 'nearest_lower'.
    // Bisa diubah lewat application_settings (salary.lookup_mode). Wajib diverifikasi terhadap ketentuan yang berlaku.
    'salary_lookup_mode' => 'exact',
];

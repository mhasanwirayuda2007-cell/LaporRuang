<?php

return [
    'demo_mode' => filter_var(env('LAPORRUANG_DEMO_MODE', false), FILTER_VALIDATE_BOOL),

    'region' => [
        'name' => 'Desa Suak',
        'district' => 'Kec. Sidomulyo',
        'regency' => 'Kab. Lampung Selatan',
        'province' => 'Lampung',
        'postal_code' => '35353',
        'full_name' => 'Desa Suak, Kec. Sidomulyo, Kab. Lampung Selatan, Lampung 35353',
        // Koordinat pusat Desa Suak (5°37′44″LS, 105°27′22″BT)
        'center_lat' => -5.628889,
        'center_lng' => 105.456111,
        // Radius cakupan wilayah Desa Suak dalam kilometer
        'radius_km' => 3.5,
    ],
];

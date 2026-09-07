<?php

$list = fn (string $key) => array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env($key, ''))
)));

return [
    'name' => env('BUSINESS_NAME', 'LPG Distributorship'),
    'brand' => env('BUSINESS_BRAND', 'LPG'),
    'distributor_line' => env('BUSINESS_DISTRIBUTOR_LINE', 'Commercial LPG distributor'),
    'tagline' => env('BUSINESS_TAGLINE', 'Commercial LPG delivery you can count on'),

    'branch_head' => env('BUSINESS_BRANCH_HEAD', ''),
    'branch_head_title' => env('BUSINESS_BRANCH_HEAD_TITLE', 'Branch Head'),

    // First number is the primary (header button, tel: links, WhatsApp label).
    'phones' => $list('BUSINESS_PHONES'),
    'office_phone' => env('BUSINESS_OFFICE_PHONE', ''),
    'whatsapp' => env('BUSINESS_WHATSAPP', ''),

    'emails' => $list('BUSINESS_EMAILS'),

    'address_lines' => array_values(array_filter([
        env('BUSINESS_ADDRESS_1', ''),
        env('BUSINESS_ADDRESS_2', ''),
        env('BUSINESS_ADDRESS_3', ''),
    ], fn ($l) => trim((string) $l) !== '')),
    'map_url' => env('BUSINESS_MAP_URL', ''),

    'city' => env('BUSINESS_CITY', 'your town'),
    'hours' => env('BUSINESS_HOURS', 'Monday to Saturday, 8:00 AM to 8:00 PM'),
    'delivery_area' => env('BUSINESS_DELIVERY_AREA', 'the local area'),
    'gst' => env('BUSINESS_GST', ''),

    // Customer types you serve, shown in the hero line.
    'segments' => $list('BUSINESS_SEGMENTS') ?: ['hotels', 'canteens', 'bakeries', 'sweet shops', 'function halls'],

    // Cylinder sizes stocked — app data, edit here. Staff confirm availability on the call.
    'cylinder_sizes' => [
        ['size' => '5 kg', 'use' => 'Tea stalls, tiffin counters, single burner'],
        ['size' => '17 kg', 'use' => 'Small restaurants, bakeries, sweet shops'],
        ['size' => '21 kg', 'use' => 'Busy kitchens, canteens, mess halls'],
        ['size' => '33 kg', 'use' => 'Hotels, function halls, catering'],
        ['size' => '47.5 kg', 'use' => 'Bulk banks, industrial burners, boilers'],
    ],
];

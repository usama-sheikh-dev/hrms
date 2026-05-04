<?php

return [

    /*
    |--------------------------------------------------------------------------
    | District / division map GeoJSON file
    |--------------------------------------------------------------------------
    | Filename (under public/assets/data/) for the district-level map when a
    | province is selected. Default uses major divisions; set to the all-
    | divisions file to show every division.
    |
    | Options:
    |   - pakistan-districts-major-divisions.json 
    |   - pakistan-districts-all-divisions.json (default)
    */
    'district_geo_file' => env('NVQF_DISTRICT_GEO_FILE', 'pakistan-districts-all-divisions.json'),

];

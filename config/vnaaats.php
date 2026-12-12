<?php

/*
| vNAAATS V2 (https://vnaaats.com). Controllers install it with "FDD for Windows" from the download page; the app signs them in
| with VATSIM and sets up the plugin, so there are no keys to hand out from this website.
*/
return [
    'url' => rtrim(env('VNAAATS_URL', 'https://vnaaats.com'), '/'),
];

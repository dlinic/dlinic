<?php

return [

    /*
    | The clinic store is on hold (decided 2026-12-08): no patient, doctor or staff
    | sees it, whatever a clinic's features say. Set DLINIC_STORE_ENABLED=true to
    | bring it back.
    */
    'store_enabled' => (bool) env('DLINIC_STORE_ENABLED', false),

];

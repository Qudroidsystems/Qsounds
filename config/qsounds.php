<?php

return [

    /*
    | Stem separation on this server: "auto" checks for Demucs, ffmpeg and a running
    | queue worker; "on" always accepts songs; "off" sends players to on-device separation.
    */
    'server_separation' => env('QSOUNDS_SERVER_SEPARATION', 'auto'),

    /* Songs a player can keep in the cloud (stems split on their own computer and uploaded). */
    'max_cloud_songs' => (int) env('QSOUNDS_MAX_CLOUD_SONGS', 50),

];

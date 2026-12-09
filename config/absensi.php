<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Login Akun Bidang
    |--------------------------------------------------------------------------
    |
    | Jika false, hanya akun admin utama (bpad) yang bisa login. Akun bidang tetap
    | tersimpan di database dan bisa diaktifkan lagi dengan BIDANG_LOGIN_ENABLED=true.
    |
    */

    'bidang_login_enabled' => (bool) env('BIDANG_LOGIN_ENABLED', false),

];

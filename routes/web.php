<?php

use App\Models\Merchant;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $merchantId = request('merchant_id');
    if ($merchantId === null && Schema::hasTable('merchants')) {
        $merchantId = Merchant::query()->oldest('id')->value('id');
    }

    return view('dashboard', ['merchantId' => $merchantId ?? 1]);
});

Route::get('/dashboard/{merchant}', function (int $merchant) {
    return view('dashboard', ['merchantId' => $merchant]);
});

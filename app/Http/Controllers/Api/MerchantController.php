<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    public function index()
    {
        return Merchant::query()->latest()->paginate(20);
    }

    public function store(Request $request)
    {
        $merchant = Merchant::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]));

        return response()->json($merchant, 201);
    }

    public function show(Merchant $merchant)
    {
        return response()->json($merchant);
    }

    public function update(Request $request, Merchant $merchant)
    {
        $merchant->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]));

        return response()->json($merchant->fresh());
    }

    public function destroy(Merchant $merchant)
    {
        $merchant->delete();

        return response()->noContent();
    }
}

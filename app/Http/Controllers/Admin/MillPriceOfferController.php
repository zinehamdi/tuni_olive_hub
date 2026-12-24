<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MillPriceOffer;
use Illuminate\Http\Request;

class MillPriceOfferController extends Controller
{
    public function index()
    {
        $offers = MillPriceOffer::latest()->paginate(30);
        return view('admin.mill-price-offers.index', compact('offers'));
    }

    public function update(Request $request, MillPriceOffer $millPriceOffer)
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $millPriceOffer->status = $data['status'];
        if ($data['status'] === 'approved') {
            $millPriceOffer->verified_at = now();
            $millPriceOffer->expires_at = now()->addDays(7);
        } else {
            $millPriceOffer->verified_at = null;
            $millPriceOffer->expires_at = null;
        }
        $millPriceOffer->save();

        return back()->with('status', __('mill_prices.admin.updated'));
    }
}

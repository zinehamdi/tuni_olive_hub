<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProMembershipRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProMembershipController extends Controller
{
    public function index()
    {
        $requests = ProMembershipRequest::with('user')->latest()->paginate(30);
        return view('admin.pro-memberships.index', compact('requests'));
    }

    public function receipt(ProMembershipRequest $proMembershipRequest)
    {
        abort_unless(Storage::disk('local')->exists($proMembershipRequest->receipt_path), 404);
        return Storage::disk('local')->response($proMembershipRequest->receipt_path);
    }

    public function update(Request $request, ProMembershipRequest $proMembershipRequest)
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        if ($data['status'] === 'approved' && $proMembershipRequest->status !== 'approved') {
            $activatedAt = now();
            $expiresAt = $proMembershipRequest->plan === 'annual'
                ? $activatedAt->copy()->addYear()
                : $activatedAt->copy()->addMonth();
            $proMembershipRequest->activated_at = $activatedAt;
            $proMembershipRequest->expires_at = $expiresAt;
            $listing = $proMembershipRequest->user->listings()->where('status', 'active')->latest()->first();
            if ($listing) {
                $listing->forceFill(['is_featured' => true, 'featured_until' => $expiresAt])->save();
                \Illuminate\Support\Facades\Cache::forget('home_featured_listings');
                $variety = $listing->product?->variety ?? 'Olive product';
                $message = "ZinToop Pro listing: {$variety} — " . number_format((float) $listing->price, 2) . " {$listing->currency}";
                app(\App\Services\Bot\MetaGraphApiService::class)->publishPagePost($message, route('listings.show', $listing));
            }
        }
        $proMembershipRequest->status = $data['status'];
        $proMembershipRequest->save();

        return back()->with('status', __('pro.updated'));
    }
}

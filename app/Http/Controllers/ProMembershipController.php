<?php

namespace App\Http\Controllers;

use App\Models\ProMembershipRequest;
use Illuminate\Http\Request;

class ProMembershipController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'plan' => ['required', 'in:monthly,annual'],
            'bank_reference' => ['nullable', 'string', 'max:120'],
            'contact_phone' => ['required', 'string', 'max:30'],
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $pending = ProMembershipRequest::where('user_id', $request->user()->id)->where('status', 'pending')->exists();
        if ($pending) {
            return back()->withErrors(['receipt' => __('pro.pending_exists')]);
        }

        $request->user()->proMembershipRequests()->create([
            'plan' => $data['plan'],
            'amount_tnd' => $data['plan'] === 'annual' ? 390 : 39,
            'contact_phone' => $data['contact_phone'],
            'bank_reference' => $data['bank_reference'] ?? null,
            'receipt_path' => $request->file('receipt')->store('pro-receipts', 'local'),
        ]);

        return back()->with('status', __('pro.submitted'));
    }
}

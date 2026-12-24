<?php

namespace App\Http\Controllers;

use App\Mail\ProMembershipSubmittedMail;
use App\Models\ProMembershipRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use Throwable;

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

        $membershipRequest = $request->user()->proMembershipRequests()->create([
            'plan' => $data['plan'],
            'amount_tnd' => $data['plan'] === 'annual' ? 390 : 39,
            'contact_phone' => $data['contact_phone'],
            'bank_reference' => $data['bank_reference'] ?? null,
            'receipt_path' => $request->file('receipt')->store('pro-receipts', 'local'),
        ]);

        try {
            Mail::to(['contact@zintoop.com', 'zinehamdi8@gmail.com'])
                ->send(new ProMembershipSubmittedMail($membershipRequest->load('user')));
        } catch (Throwable $exception) {
            Log::error('Failed to send Pro membership submission alert', [
                'membership_request_id' => $membershipRequest->id,
                'user_id' => $membershipRequest->user_id,
                'error' => $exception->getMessage(),
            ]);
        }

        return back()->with('status', __('pro.submitted'));
    }
}

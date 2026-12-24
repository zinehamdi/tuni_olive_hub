@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto p-6">
    <h1 class="text-2xl font-bold mb-6">{{ __('pro.admin_title') }}</h1>
    @if(session('status'))<div class="mb-4 rounded bg-green-100 p-3">{{ session('status') }}</div>@endif
    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">{{ __('pro.user') }}</th><th class="p-3">{{ __('pro.contact') }}</th><th class="p-3">{{ __('pro.plan') }}</th><th class="p-3">{{ __('pro.amount') }}</th><th class="p-3">{{ __('pro.bank_reference') }}</th><th class="p-3">{{ __('pro.proof') }}</th><th class="p-3">{{ __('pro.status') }}</th><th class="p-3">{{ __('pro.review') }}</th></tr></thead><tbody>
        @foreach($requests as $item)
            <tr class="border-b"><td class="p-3">{{ $item->user->name }}<br>{{ $item->user->email }}</td><td class="p-3"><a href="tel:{{ $item->contact_phone }}">{{ $item->contact_phone }}</a><br><a class="text-green-700 underline" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D+/', '', $item->contact_phone) }}">{{ __('pro.whatsapp') }}</a></td><td class="p-3">{{ __('pro.' . $item->plan) }}</td><td class="p-3">{{ $item->amount_tnd }} TND</td><td class="p-3">{{ $item->bank_reference ?: '—' }}</td><td class="p-3"><a class="text-blue-600 underline" href="{{ route('admin.pro-memberships.receipt', $item) }}">{{ __('pro.view_proof') }}</a></td><td class="p-3">{{ __('pro.' . $item->status) }}</td><td class="p-3"><form method="POST" action="{{ route('admin.pro-memberships.update', $item) }}" class="flex gap-2">@csrf @method('PATCH')<button name="status" value="approved" class="rounded bg-green-600 px-3 py-2 text-white">{{ __('pro.approve') }}</button><button name="status" value="rejected" class="rounded bg-red-600 px-3 py-2 text-white">{{ __('pro.reject') }}</button></form></td></tr>
        @endforeach
        </tbody></table>
    </div>
    <div class="mt-4">{{ $requests->links() }}</div>
</div>
@endsection

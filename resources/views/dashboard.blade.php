@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-gray-50 via-white to-gray-100 flex flex-col md:flex-row" dir="{{ __('ltr') }}"
    x-data="{
        sidebarOpen: false,
        editModal: null,
        saving: false,
        successMessage: '',
        errorMessage: '',
        formData: {
            name: @js(Auth::user()->name),
            email: @js(Auth::user()->email),
            phone: @js(Auth::user()->phone ?? ''),
            farm_name: @js(Auth::user()->farm_name ?? ''),
            farm_location: @js(Auth::user()->farm_location ?? ''),
            farm_name_ar: @js(Auth::user()->farm_name_ar ?? ''),
            company_name: @js(Auth::user()->company_name ?? ''),
            mill_name: @js(Auth::user()->mill_name ?? ''),
            packer_name: @js(Auth::user()->packer_name ?? ''),
            tree_number: @js(Auth::user()->tree_number ?? ''),
            olive_type: @js(Auth::user()->olive_type ?? ''),
            capacity: @js(Auth::user()->capacity ?? ''),
            fleet_size: @js(Auth::user()->fleet_size ?? ''),
            camion_capacity: @js(Auth::user()->camion_capacity ?? ''),
            packaging_types: @js(Auth::user()->packaging_types ?? '')
        },
        openEdit(field) {
            this.editModal = field;
            this.errorMessage = '';
        },
        closeEdit() {
            this.editModal = null;
        },
        async saveField(field) {
            this.saving = true;
            this.errorMessage = '';
            
            const formDataObj = new FormData();
            formDataObj.append('_token', '{{ csrf_token() }}');
            formDataObj.append('_method', 'PATCH');
            formDataObj.append('field', field);
            formDataObj.append('value', this.formData[field]);
            
            try {
                const response = await fetch('{{ route('profile.update.field') }}', {
                    method: 'POST',
                    body: formDataObj,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    this.successMessage = result.message || @js(__('Updated successfully!'));
                    this.closeEdit();
                    setTimeout(() => this.successMessage = '', 3000);
                    // Update the displayed value
                    if (document.getElementById('display-' + field)) {
                        document.getElementById('display-' + field).textContent = this.formData[field];
                    }
                } else {
                    this.errorMessage = result.message || @js(__('Update failed. Please try again.'));
                }
            } catch (error) {
                this.errorMessage = @js(__('An error occurred. Please try again.'));
            }
            
            this.saving = false;
        },
        async uploadPhoto(type, event) {
            const file = event.target.files[0];
            if (!file) return;
            
            this.saving = true;
            const formDataObj = new FormData();
            formDataObj.append('_token', '{{ csrf_token() }}');
            formDataObj.append('type', type);
            formDataObj.append('photo', file);
            
            try {
                const response = await fetch('{{ route('profile.upload.photo') }}', {
                    method: 'POST',
                    body: formDataObj,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                
                const result = await response.json();
                
                if (result.success) {
                    this.successMessage = result.message || @js(__('Photo uploaded!'));
                    setTimeout(() => location.reload(), 1000);
                } else {
                    this.errorMessage = result.message || @js(__('Upload failed.'));
                }
            } catch (error) {
                this.errorMessage = @js(__('An error occurred.'));
            }
            
            this.saving = false;
        },
        async acceptLoad(id) {
            if (!confirm(@js(__('Accept this transport task?')))) return;
            this.saving = true;
            try {
                const response = await fetch(`/api/v1/mobile/loads/${id}/accept`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                if (response.ok) {
                    location.reload();
                } else {
                    alert(@js(__('Failed to accept load.')));
                }
            } catch (error) {
                alert(@js(__('Network error.')));
            }
            this.saving = false;
        },
        async rejectLoad(id) {
            if (!confirm(@js(__('Reject this transport task?')))) return;
            this.saving = true;
            try {
                const response = await fetch(`/api/v1/mobile/loads/${id}/reject`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                if (response.ok) {
                    location.reload();
                } else {
                    alert(@js(__('Failed to reject load.')));
                }
            } catch (error) {
                alert(@js(__('Network error.')));
            }
            this.saving = false;
        },
        async acceptTransporterRequest(id) {
            if (!confirm(@js(__('Accept this direct transport mission?')))) return;
            this.saving = true;
            try {
                const response = await fetch(`/transporter-requests/${id}/accept`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await response.json();
                if (data.success && data.chat_url) {
                    window.location.href = data.chat_url;
                } else if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || @js(__('Failed to accept request.')));
                    location.reload();
                }
            } catch (error) {
                alert(@js(__('Network error.')));
            }
            this.saving = false;
        },
        async declineTransporterRequest(id) {
            if (!confirm(@js(__('Decline this transport request?')))) return;
            this.saving = true;
            try {
                const response = await fetch(`/transporter-requests/${id}/decline`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                const data = await response.json();
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || @js(__('Failed to decline request.')));
                }
            } catch (error) {
                alert(@js(__('Network error.')));
            }
            this.saving = false;
        },
        async finalizeTrip(tripId, pin) {
            if (!pin) return;
            this.saving = true;
            try {
                // 1. Verify PIN via POD endpoint
                const podRes = await fetch(`/api/v1/trips/${tripId}/pod`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ signed_pin: pin })
                });
                
                if (!podRes.ok) {
                    const result = await podRes.json();
                    throw new Error(result.message || @js(__('Invalid PIN')));
                }

                // 2. Complete Trip
                const response = await fetch(`/api/v1/trips/${tripId}/complete`, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                });
                
                if (response.ok) {
                    this.successMessage = @js(__('Trip completed successfully!'));
                    setTimeout(() => location.reload(), 2000);
                } else {
                    const result = await response.json();
                    throw new Error(result.message || @js(__('Failed to complete trip.')));
                }
            } catch (error) {
                alert(error.message);
            }
            this.saving = false;
        },

    }"
    @keydown.escape.window="closeEdit()">
    <!-- Mobile Sidebar Overlay -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false" class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-40 md:hidden" x-transition></div>

    <!-- STORE LAYOUT: Left Sidebar | Center Feed | Right Sidebar -->
    <div class="flex w-full min-h-screen">

    <!-- LEFT SIDEBAR -->
    <aside x-cloak
           x-effect="$el.style.transform = window.innerWidth >= 768 ? '' : (sidebarOpen ? 'translateX(0)' : '{{ __('translateX(-100%)') }}')"
           class="fixed md:sticky top-0 md:top-[72px] h-screen md:h-[calc(100vh-72px)] w-72 bg-white border-r border-gray-100 shadow-xl md:shadow-none z-50 md:z-10 flex flex-col overflow-y-auto transition-transform duration-300 ltr:left-0 rtl:right-0 flex-shrink-0">

        <!-- Close btn (mobile) -->
        <div class="md:hidden flex items-center justify-between px-4 py-3 border-b border-gray-100">
            <span class="font-bold text-gray-900">{{ __('My Store') }}</span>
            <button @click="sidebarOpen = false" class="p-2 rounded-xl hover:bg-gray-100 text-gray-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Profile block -->
        <div class="p-5 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="relative group cursor-pointer flex-shrink-0" @click="$refs.sideProfileInput.click()">
                    <div class="w-14 h-14 rounded-2xl p-0.5 bg-gradient-to-br from-[#6A8F3B] via-[#C8A356] to-[#6A8F3B] shadow-lg">
                        <div class="w-full h-full rounded-xl overflow-hidden bg-white">
                            @if(Auth::user()->profile_picture && \Illuminate\Support\Facades\Storage::disk('public')->exists(Auth::user()->profile_picture))
                                <img src="{{ asset('storage/' . Auth::user()->profile_picture) }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-[#6A8F3B] to-[#C8A356] flex items-center justify-center">
                                    <span class="text-white font-bold text-xl">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="absolute -bottom-1 -right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></div>
                    <input type="file" x-ref="sideProfileInput" @change="uploadPhoto('profile', $event)" accept="image/*" class="hidden">
                </div>
                <div class="min-w-0">
                    <button @click="openEdit('name')" class="group flex items-center gap-1">
                        <span id="display-name" class="font-bold text-gray-900 text-sm truncate max-w-[140px]">{{ Auth::user()->name }}</span>
                        <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    </button>
                    @php
                        $roleNames = [
                            'admin' => ['ar' => 'مدير المنصة', 'fr' => 'Administrateur', 'en' => 'Platform Admin', 'icon' => '🛡️', 'color' => 'bg-gradient-to-r from-amber-100 to-yellow-100 text-amber-900 border border-amber-300 shadow-sm'],
                            'farmer' => ['ar' => 'مزارع زيتون', 'fr' => 'Producteur d\'Olives', 'en' => 'Farmer', 'icon' => '🌿', 'color' => 'bg-green-100 text-green-700'],
                            'carrier' => ['ar' => 'ناقل بري وبحري', 'fr' => 'Transporteur', 'en' => 'Carrier', 'icon' => '🚚', 'color' => 'bg-blue-100 text-blue-700'],
                            'mill' => ['ar' => 'معصرة زيتون', 'fr' => 'Huilerie / Moulin', 'en' => 'Mill', 'icon' => '⚙️', 'color' => 'bg-amber-100 text-amber-700'],
                            'packer' => ['ar' => 'تعبئة وتغليف', 'fr' => 'Unité d\'Embouteillage', 'en' => 'Packer', 'icon' => '📦', 'color' => 'bg-purple-100 text-purple-700'],
                            'transiteur' => ['ar' => 'مخلص جمركي', 'fr' => 'Transitaire', 'en' => 'Customs Broker', 'icon' => '🛃', 'color' => 'bg-indigo-100 text-indigo-700'],
                            'comptable' => ['ar' => 'محاسب', 'fr' => 'Expert-Comptable', 'en' => 'Accountant', 'icon' => '📊', 'color' => 'bg-rose-100 text-rose-700'],
                            'service_bureau' => ['ar' => 'مكتب خدمات إدارية', 'fr' => 'Bureau de Services', 'en' => 'Service Bureau', 'icon' => '📝', 'color' => 'bg-cyan-100 text-cyan-700'],
                            'agri_equipment' => ['ar' => 'معدات وآليات فلاحية', 'fr' => 'Équipements Agricoles', 'en' => 'Agri-Equipment', 'icon' => '🚜', 'color' => 'bg-orange-100 text-orange-700'],
                            'agri_materials' => ['ar' => 'مواد فلاحية وأسمدة', 'fr' => 'Intrants & Engrais', 'en' => 'Agri-Materials', 'icon' => '🌱', 'color' => 'bg-emerald-100 text-emerald-700'],
                            'agri_study_office' => ['ar' => 'مكتب دراسات فلاحية', 'fr' => 'Bureau d\'Études', 'en' => 'Agri-Study Office', 'icon' => '📐', 'color' => 'bg-teal-100 text-teal-700'],
                            'olive_harvesting' => ['ar' => 'خدمات جني الزيتون', 'fr' => 'Récolte des Olives', 'en' => 'Olive Harvesting', 'icon' => '🫒', 'color' => 'bg-lime-100 text-lime-800'],
                        ];
                        $userRole = Auth::user()->role;
                        $roleData = $roleNames[$userRole] ?? ['ar' => 'مستخدم', 'fr' => 'Utilisateur', 'en' => 'User', 'icon' => '👤', 'color' => 'bg-gray-100 text-gray-700'];
                        $locale = app()->getLocale();
                        $roleName = $roleData[$locale] ?? $roleData['ar'];
                    @endphp
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold mt-0.5 {{ $roleData['color'] }}">
                        {{ $roleData['icon'] }} {{ $roleName }}
                    </span>
                </div>
            </div>

            <div class="mt-4 space-y-1.5">
                @if(Auth::user()->role === 'admin')
                <a href="{{ route('admin.dashboard') }}" class="w-full flex items-center justify-between px-3 py-2 bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white rounded-xl text-sm font-bold transition shadow-sm group">
                    <div class="flex items-center gap-2">
                        <span>🛡️</span>
                        <span>{{ __('Admin Panel') }} ({{ __('لوحة الإدارة') }})</span>
                    </div>
                    <span class="text-xs bg-white/20 px-2 py-0.5 rounded-md group-hover:translate-x-1 transition-transform">←</span>
                </a>
                @endif
                @if(Auth::user()->role === 'farmer')
                <button @click="openEdit('farm_name')" class="w-full flex items-center gap-2 px-3 py-2 bg-green-50 hover:bg-green-100 rounded-xl text-sm transition group">
                    <span>🌿</span><span id="display-farm_name" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->farm_name ?: __('Add Farm Name') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                <button @click="openEdit('farm_location')" class="w-full flex items-center gap-2 px-3 py-2 bg-green-50 hover:bg-green-100 rounded-xl text-sm transition group">
                    <span>📍</span><span id="display-farm_location" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->farm_location ?: __('Add Farm Location') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                <button @click="openEdit('olive_type')" class="w-full flex items-center gap-2 px-3 py-2 bg-green-50 hover:bg-green-100 rounded-xl text-sm transition group">
                    <span>🫒</span><span id="display-olive_type" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->olive_type ?: __('Add Olive Type') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                <button @click="openEdit('tree_number')" class="w-full flex items-center gap-2 px-3 py-2 bg-green-50 hover:bg-green-100 rounded-xl text-sm transition group">
                    <span>🌳</span><span id="display-tree_number" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->tree_number ?: __('Add Tree Count') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                @elseif(Auth::user()->role === 'carrier')
                <button @click="openEdit('company_name')" class="w-full flex items-center gap-2 px-3 py-2 bg-blue-50 hover:bg-blue-100 rounded-xl text-sm transition group">
                    <span>🏢</span><span id="display-company_name" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->company_name ?: __('Add Company') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                <button @click="openEdit('camion_capacity')" class="w-full flex items-center gap-2 px-3 py-2 bg-blue-50 hover:bg-blue-100 rounded-xl text-sm transition group">
                    <span>⚖️</span><span id="display-camion_capacity" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->camion_capacity ? Auth::user()->camion_capacity . ' Kg' : __('Add Capacity') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                @elseif(Auth::user()->role === 'mill')
                <button @click="openEdit('mill_name')" class="w-full flex items-center gap-2 px-3 py-2 bg-amber-50 hover:bg-amber-100 rounded-xl text-sm transition group">
                    <span>🏭</span><span id="display-mill_name" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->mill_name ?: __('Add Mill Name') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                @elseif(Auth::user()->role === 'packer')
                <button @click="openEdit('packer_name')" class="w-full flex items-center gap-2 px-3 py-2 bg-purple-50 hover:bg-purple-100 rounded-xl text-sm transition group">
                    <span>📦</span><span id="display-packer_name" class="flex-1 truncate text-gray-700 font-medium text-right">{{ Auth::user()->packer_name ?: __('Add Packer Name') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                @endif
                <button @click="openEdit('phone')" class="w-full flex items-center gap-2 px-3 py-2 bg-gray-50 hover:bg-gray-100 rounded-xl text-sm transition group">
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                    <span id="display-phone" class="flex-1 truncate text-gray-600">{{ Auth::user()->phone ?: __('Add Phone') }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
                <button @click="openEdit('email')" class="w-full flex items-center gap-2 px-3 py-2 bg-gray-50 hover:bg-gray-100 rounded-xl text-sm transition group">
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span id="display-email" class="flex-1 truncate text-gray-600">{{ Auth::user()->email }}</span>
                    <svg class="w-3 h-3 text-gray-400 opacity-0 group-hover:opacity-100" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                </button>
            </div>
        </div>

        <!-- Profile completion bar -->
        <div class="px-5 py-4 border-b border-gray-100">
            <div class="flex justify-between mb-1.5">
                <span class="text-xs font-bold text-gray-400 uppercase">{{ __('Profile') }}</span>
                <span class="text-xs font-bold text-[#6A8F3B]">{{ $profileCompletion }}%</span>
            </div>
            <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-r from-[#6A8F3B] to-[#C8A356] rounded-full transition-all duration-700" style="width:{{ $profileCompletion }}%"></div>
            </div>
        </div>

        <!-- Navigation -->
        <nav class="p-3 space-y-0.5 flex-1">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-2.5 bg-[#6A8F3B]/10 text-[#6A8F3B] rounded-xl font-bold text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                {{ __('nav.dashboard') }}
            </a>
            @if(in_array(Auth::user()->role, ['carrier', 'transiteur', 'comptable', 'service_bureau', 'agri_equipment', 'agri_materials', 'agri_study_office', 'olive_harvesting']))
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-[#6A8F3B] rounded-xl font-bold text-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                {{ __('Manage Services') }}
            </a>
            @else
            <a href="{{ route('listings.create') }}" class="flex items-center gap-3 px-4 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-[#6A8F3B] rounded-xl font-bold text-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('Add Product') }}
            </a>
            @endif
            @if(in_array(Auth::user()->role, ['farmer','mill']))
            <a href="#inventory-section" @click="sidebarOpen=false" class="flex items-center gap-3 px-4 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-[#6A8F3B] rounded-xl font-bold text-sm transition">
                <span>{{ Auth::user()->role === 'mill' ? '🛢️' : '🌿' }}</span>
                {{ Auth::user()->role === 'mill' ? __('Tanks & Stock') : __('My Batches') }}
            </a>
            @endif
            @if(Auth::user()->role === 'carrier')
            <a href="#assigned-tasks" @click="sidebarOpen=false" class="flex items-center gap-3 px-4 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-[#6A8F3B] rounded-xl font-bold text-sm transition">
                <span>🚚</span>{{ __('Transport Tasks') }}
            </a>
            @endif
            <a href="{{ route('messages.inbox') }}" class="flex items-center gap-3 px-4 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-[#6A8F3B] rounded-xl font-bold text-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                {{ __('Messages') }}
            </a>
            <a href="{{ route('home') }}" class="flex items-center gap-3 px-4 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-[#6A8F3B] rounded-xl font-bold text-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                {{ __('Marketplace') }}
            </a>
            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 px-4 py-2.5 text-gray-600 hover:bg-gray-50 hover:text-[#6A8F3B] rounded-xl font-bold text-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                {{ __('nav.settings') }}
            </a>
        </nav>

        {{-- ── Recent Activity (under Navigation) ─────────────────────────────── --}}
        <div class="mx-3 mb-3 bg-gray-50 border border-gray-100 rounded-2xl overflow-hidden">
            <div class="flex items-center gap-2 px-4 py-2.5 bg-gray-800">
                <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                <h3 class="text-xs font-bold text-white">{{ __('Activity') }}</h3>
            </div>
            <div class="p-3">
                @if(Auth::user()->notifications->count() > 0)
                <div class="space-y-2">
                    @foreach(Auth::user()->notifications()->latest()->limit(4)->get() as $notif)
                    <a href="{{ $notif->data['url'] ?? (Auth::user()->role === 'admin' ? route('admin.marketing.index') : route('dashboard')) }}"
                       class="flex gap-2.5 pb-2 border-b border-gray-100 last:border-0 last:pb-0 hover:bg-white rounded-xl px-1 py-1 transition group cursor-pointer block">
                        <div class="w-7 h-7 rounded-full bg-[#6A8F3B]/10 flex items-center justify-center flex-shrink-0 text-xs group-hover:bg-[#6A8F3B]/20 transition">
                            {{ $notif->data['type'] === 'appointment' ? '📅' : ($notif->data['type'] === 'message' ? '💬' : '🔔') }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] text-gray-800 leading-relaxed line-clamp-2">{{ $notif->data['body'] ?? '' }}</p>
                            <p class="text-[10px] text-gray-400 mt-0.5">{{ $notif->created_at->diffForHumans() }}</p>
                        </div>
                    </a>
                    @endforeach
                </div>
                @else
                <p class="text-center text-gray-400 text-[11px] py-3">{{ __('No recent activity') }}</p>
                @endif
            </div>
        </div>

        <div class="p-4 border-t border-gray-100">
            <button @click="openEdit('more')" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] text-white font-bold rounded-xl hover:shadow-lg transition text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                {{ app()->getLocale() === 'ar' ? 'إعدادات إضافية' : __('More Settings') }}
            </button>
        </div>
    </aside>

    <!-- CENTER FEED -->
    <main class="flex-1 min-w-0 overflow-y-auto">
        <!-- Mobile topbar -->
        <div class="md:hidden sticky top-0 z-30 flex items-center justify-between px-4 py-3 bg-white border-b border-gray-100 shadow-sm">
            <button @click="sidebarOpen = true" class="px-3 py-2 bg-gray-50 rounded-xl text-gray-700 border border-gray-200 flex items-center gap-2 font-bold text-sm hover:bg-gray-100 transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                {{ __('My Store') }}
            </button>
            <span class="font-bold text-gray-900 text-sm">
                @if(Auth::user()->role === 'farmer' && Auth::user()->farm_name)
                    {{ Auth::user()->farm_name }}
                @elseif(Auth::user()->role === 'mill' && Auth::user()->mill_name)
                    {{ Auth::user()->mill_name }}
                @elseif(Auth::user()->role === 'packer' && Auth::user()->packer_name)
                    {{ Auth::user()->packer_name }}
                @elseif(Auth::user()->role === 'carrier' && Auth::user()->company_name)
                    {{ Auth::user()->company_name }}
                @else
                    {{ Auth::user()->name }}
                @endif
            </span>
            @if(in_array(Auth::user()->role, ['carrier', 'transiteur', 'comptable', 'service_bureau', 'agri_equipment', 'agri_materials', 'agri_study_office', 'olive_harvesting']))
            <a href="{{ route('profile.edit') }}" class="px-3 py-2 bg-[#6A8F3B] text-white rounded-xl flex items-center gap-1 font-bold text-sm hover:bg-[#5a7a2f] transition-colors">
                {{ __('Services') }}
            </a>
            @else
            <a href="{{ route('listings.create') }}" class="px-3 py-2 bg-[#6A8F3B] text-white rounded-xl flex items-center gap-1 font-bold text-sm hover:bg-[#5a7a2f] transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                {{ __('Add') }}
            </a>
            @endif
        </div>

        <!-- Success Toast -->
        <div x-show="successMessage" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-y-4" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-200" class="fixed top-4 left-1/2 -translate-x-1/2 z-[200]">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 text-white px-6 py-3 rounded-xl shadow-2xl flex items-center gap-3">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span class="font-medium" x-text="successMessage"></span>
            </div>
        </div>
        @if(session('success'))
        <div class="fixed top-4 left-1/2 -translate-x-1/2 z-50">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 text-white px-8 py-4 rounded-2xl shadow-2xl flex items-center gap-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-bold">{{ session('success') }}</span>
            </div>
        </div>
        @endif

        <!-- Share New Listing Modal -->
        @if(session('new_listing_id'))
            @php
                $newListing = \App\Models\Listing::find(session('new_listing_id'));
            @endphp
            @if($newListing)
                @php
                    $shareText = "عرضي لزيت الزيتون متوفر الآن على منصة الزين! 🫒 شوف السعر والتفاصيل من هنا:\n" . route('listings.show', $newListing);
                    $waUrl = "https://wa.me/?text=" . urlencode($shareText);
                    $fbUrl = "https://www.facebook.com/sharer/sharer.php?u=" . urlencode(route('listings.show', $newListing));
                @endphp
                <div x-data="{ showShareModal: true }" x-show="showShareModal" class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true" style="display: none;">
                    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                        <div x-show="showShareModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="showShareModal = false" aria-hidden="true"></div>
                        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                        <div x-show="showShareModal" class="inline-block align-bottom bg-white rounded-2xl text-right overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full">
                            <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4 text-center">
                                <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-green-100 mb-4">
                                    <svg class="h-10 w-10 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <h3 class="text-2xl leading-6 font-bold text-gray-900 mb-2" id="modal-title">
                                    {{ __('Listing Published Successfully! 🎉') }}
                                </h3>
                                <div class="mt-2">
                                    <p class="text-gray-500 font-medium">
                                        {{ __('Now, share it with your network to get buyers immediately.') }}
                                    </p>
                                </div>
                                
                                <div class="mt-6 flex flex-col gap-3">
                                    <a href="{{ $waUrl }}" target="_blank" class="w-full inline-flex justify-center items-center gap-2 rounded-xl border border-transparent shadow-sm px-4 py-3 bg-[#25D366] text-base font-bold text-white hover:bg-[#20bd5a] sm:text-lg transition">
                                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        {{ __('Share on WhatsApp') }}
                                    </a>
                                    
                                    <a href="{{ $fbUrl }}" onclick="if (navigator.share) { event.preventDefault(); navigator.share({ title: 'منصة الزين - ZinToop', text: 'عرضي لزيت الزيتون متوفر الآن على منصة الزين! 🫒 شوف السعر والتفاصيل من هنا:', url: '{{ route('listings.show', $newListing) }}' }).catch(err => { window.open(this.href, '_blank'); }); }" target="_blank" class="w-full inline-flex justify-center items-center gap-2 rounded-xl border border-transparent shadow-sm px-4 py-3 bg-[#1877F2] text-base font-bold text-white hover:bg-[#166fe5] sm:text-lg transition">
                                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                        {{ __('Share on Facebook') }}
                                    </a>
                                </div>
                                <div class="mt-4 text-center text-sm text-gray-500 font-bold">
                                    أضف رقم هاتفك باش يتواصلوا بيك مباشرة
                                </div>
                            </div>
                            <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                                <button type="button" class="w-full inline-flex justify-center rounded-xl border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-bold text-gray-700 hover:bg-gray-50 sm:w-auto sm:text-sm" @click="showShareModal = false">
                                    {{ __('Close') }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @endif
        @if(session('error'))
        <div class="fixed top-4 left-1/2 -translate-x-1/2 z-50">
            <div class="bg-red-500 text-white px-8 py-4 rounded-2xl shadow-2xl flex items-center gap-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span class="font-bold">{{ session('error') }}</span>
            </div>
        </div>
        @endif

        <div class="p-4 md:p-6 space-y-5 max-w-3xl mx-auto pb-12">

            <!-- Profile Hero Card -->
            <div class="bg-white rounded-3xl shadow-xl overflow-hidden">
                @php
                    $validPhotos = array_values(array_filter(Auth::user()->cover_photos ?? [], fn($p) => is_string($p)));
                    $photoCount = count($validPhotos);
                @endphp
                @if($photoCount > 0)
                <div class="h-44 relative overflow-hidden" x-data="{ currentSlide: 0, slides: {{ $photoCount }} }" x-init="setInterval(() => { currentSlide = (currentSlide + 1) % slides }, 4000)">
                    @foreach($validPhotos as $index => $photo)
                    <div x-show="currentSlide === {{ $index }}" x-transition:enter="transition ease-out duration-1000" x-transition:enter-start="opacity-0 scale-105" x-transition:enter-end="opacity-100 scale-100" x-transition:leave="transition ease-in duration-1000" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="absolute inset-0">
                        <img src="{{ Storage::url($photo) }}" class="w-full h-full object-cover" loading="lazy">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/10 to-transparent"></div>
                    </div>
                    @endforeach
                    @if($photoCount > 1)
                    <div class="absolute bottom-2 left-1/2 -translate-x-1/2 flex gap-1.5 z-10">
                        @foreach($validPhotos as $index => $photo)
                        <button @click="currentSlide = {{ $index }}" :class="currentSlide === {{ $index }} ? 'bg-white w-5' : 'bg-white/50 w-2'" class="h-1.5 rounded-full transition-all duration-300"></button>
                        @endforeach
                    </div>
                    @endif
                    <label class="absolute top-3 right-3 z-10 bg-white/20 hover:bg-white/40 backdrop-blur-sm text-white text-xs font-bold px-3 py-1.5 rounded-full flex items-center gap-1.5 cursor-pointer transition">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>{{ __('Add') }}
                        <input type="file" @change="uploadPhoto('cover', $event)" accept="image/*" class="hidden">
                    </label>
                </div>
                @else
                <div class="h-44 bg-gradient-to-br from-[#6A8F3B] via-[#7a9f4b] to-[#C8A356] relative flex items-center justify-center">
                    <label class="flex flex-col items-center gap-2 text-white/80 hover:text-white cursor-pointer">
                        <div class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg></div>
                        <span class="text-sm font-medium">{{ __('Add Cover Photo') }}</span>
                        <input type="file" @change="uploadPhoto('cover', $event)" accept="image/*" class="hidden">
                    </label>
                </div>
                @endif

                <div class="px-5 pb-5 -mt-10 relative z-10">
                    <div class="flex items-end gap-4">
                        <div class="relative group cursor-pointer flex-shrink-0" @click="$refs.heroProfileInput.click()">
                            <div class="w-20 h-20 rounded-2xl p-0.5 bg-gradient-to-br from-[#6A8F3B] via-[#C8A356] to-[#6A8F3B] shadow-2xl">
                                <div class="w-full h-full rounded-xl overflow-hidden bg-white">
                                    @if(Auth::user()->profile_picture && \Illuminate\Support\Facades\Storage::disk('public')->exists(Auth::user()->profile_picture))
                                    <img src="{{ asset('storage/' . Auth::user()->profile_picture) }}" class="w-full h-full object-cover">
                                    @else
                                    <div class="w-full h-full bg-gradient-to-br from-[#6A8F3B] to-[#C8A356] flex items-center justify-center">
                                        <span class="text-white font-bold text-3xl">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div class="absolute inset-0 rounded-2xl bg-black/50 opacity-0 group-hover:opacity-100 transition flex items-center justify-center">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/></svg>
                            </div>
                            <div class="absolute -bottom-1 -right-1 w-5 h-5 bg-green-500 border-2 border-white rounded-full flex items-center justify-center"><div class="w-2 h-2 bg-white rounded-full animate-pulse"></div></div>
                            <input type="file" x-ref="heroProfileInput" @change="uploadPhoto('profile', $event)" accept="image/*" class="hidden">
                        </div>
                        <div class="flex-1 pb-1 min-w-0 translate-y-4">
                            <div class="flex items-center gap-2 flex-wrap">
                                <button @click="openEdit('name')" class="group flex items-center gap-1.5">
                                    <h1 class="text-xl font-bold text-gray-900">{{ Auth::user()->name }}</h1>
                                    <svg class="w-4 h-4 text-gray-400 opacity-0 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </button>
                                @if(Auth::user()->is_verified)<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-500 text-white rounded-full text-xs font-bold"><svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>{{ __('Verified') }}</span>@endif
                            </div>
                            <p class="text-gray-500 text-sm mt-0.5">{{ Auth::user()->phone ?: Auth::user()->email }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stories -->
            <div id="stories-section" x-data="{
                stories:[],current:null,currentIndex:0,loading:true,error:false,userId:{{ Auth::id() }},progress:0,timer:null,deleting:false,showDeleteConfirm:false,
                fetchStories(){fetch(`/user/${this.userId}/stories`).then(r=>r.json()).then(d=>{this.stories=d;}).catch(()=>{this.error=true;}).finally(()=>{this.loading=false;});},
                openStory(s,i){this.current=s;this.currentIndex=i;this.showDeleteConfirm=false;this.startProgress();},
                closeStory(){this.current=null;this.showDeleteConfirm=false;this.stopProgress();},
                nextStory(){if(this.currentIndex<this.stories.length-1){this.currentIndex++;this.current=this.stories[this.currentIndex];this.showDeleteConfirm=false;this.startProgress();}else{this.closeStory();}},
                prevStory(){if(this.currentIndex>0){this.currentIndex--;this.current=this.stories[this.currentIndex];this.showDeleteConfirm=false;this.startProgress();}},
                startProgress(){this.progress=0;this.stopProgress();if(!this.showDeleteConfirm && this.current?.media_type==='image'){this.timer=setInterval(()=>{this.progress+=2;if(this.progress>=100)this.nextStory();},100);}},
                stopProgress(){if(this.timer)clearInterval(this.timer);},
                promptDelete(){this.stopProgress();this.showDeleteConfirm=true;},
                cancelDelete(){this.showDeleteConfirm=false;this.startProgress();},
                async confirmDelete(){
                    if(!this.current || this.deleting) return;
                    this.deleting=true;
                    try {
                        const res = await fetch(`/stories/${this.current.id}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await res.json();
                        if(res.ok && data.success){
                            const deletedIdx = this.currentIndex;
                            this.stories = this.stories.filter(s => s.id !== this.current.id);
                            this.showDeleteConfirm = false;
                            if(this.stories.length === 0){
                                this.closeStory();
                            } else {
                                this.currentIndex = Math.min(deletedIdx, this.stories.length - 1);
                                this.current = this.stories[this.currentIndex];
                                this.startProgress();
                            }
                        } else {
                            alert(data.message || '{{ __('Error deleting story') }}');
                            this.cancelDelete();
                        }
                    } catch(err) {
                        alert('{{ __('Network error while deleting story') }}');
                        this.cancelDelete();
                    } finally {
                        this.deleting = false;
                    }
                }
            }" x-init="fetchStories()" @keydown.escape.window="closeStory()" class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-50">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-[#6A8F3B] to-[#C8A356] flex items-center justify-center shadow">
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-gray-900 text-sm">{{ __('My Stories') }}</h2>
                            <p class="text-[11px] text-gray-400">{{ __('Stay until deleted') }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('stories.store') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] text-white rounded-xl text-xs font-bold cursor-pointer hover:shadow-md transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            {{ __('Add') }}
                            <input type="file" name="media" accept="image/*,video/*" class="hidden" required onchange="this.form.submit()">
                        </label>
                    </form>
                </div>
                <div class="px-5 py-4">
                    <template x-if="loading && !error"><div class="flex gap-3"><template x-for="i in 5" :key="i"><div class="w-14 h-14 rounded-2xl bg-gray-100 animate-pulse flex-shrink-0"></div></template></div></template>
                    <template x-if="!loading && !error && stories.length === 0"><div class="text-center py-4 text-gray-400 text-sm">{{ __('No stories yet') }} — <span class="text-[#6A8F3B] font-bold">{{ __('add your first!') }}</span></div></template>
                    <div x-show="!loading && !error && stories.length > 0" x-cloak class="flex gap-3 overflow-x-auto pb-1" style="scrollbar-width:none;">
                        <template x-for="(story, index) in stories" :key="story.id">
                            <div class="relative group flex-shrink-0">
                                <button type="button" class="focus:outline-none" @click="openStory(story, index)">
                                    <div class="w-14 h-14 rounded-2xl p-[2px] bg-gradient-to-br from-[#6A8F3B] via-[#C8A356] to-[#6A8F3B] group-hover:scale-105 group-hover:shadow-xl transition-all duration-300">
                                        <div class="w-full h-full rounded-xl overflow-hidden bg-white">
                                            <template x-if="story.media_type === 'image'"><img :src="story.url" class="w-full h-full object-cover"></template>
                                            <template x-if="story.media_type === 'video'"><div class="w-full h-full bg-gray-900 flex items-center justify-center"><svg class="w-5 h-5 text-white/90" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></div></template>
                                        </div>
                                    </div>
                                </button>
                                <button type="button" @click.stop="openStory(story, index); promptDelete();" class="absolute -top-1 -right-1 w-5 h-5 bg-red-600 text-white rounded-full flex items-center justify-center opacity-0 group-hover:opacity-100 transition shadow-md hover:bg-red-700 z-10" title="{{ __('Delete') }}">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
                <!-- Fullscreen viewer -->
                <div x-show="current" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 backdrop-blur-md" style="display:none;">
                    <div class="absolute top-4 left-4 right-4 flex gap-1">
                        <template x-for="(s,i) in stories" :key="s.id"><div class="flex-1 h-1 bg-white/30 rounded-full overflow-hidden"><div class="h-full bg-white rounded-full transition-all duration-100" :style="{width: i<currentIndex?'100%':(i===currentIndex?progress+'%':'0%')}"></div></div></template>
                    </div>
                    <button @click="prevStory()" class="absolute left-0 top-0 bottom-0 w-1/3 z-10" x-show="currentIndex > 0"></button>
                    <button @click="nextStory()" class="absolute right-0 top-0 bottom-0 w-1/3 z-10"></button>
                    <div class="relative max-w-lg w-full mx-4">
                        <!-- Top Action Bar -->
                        <div class="absolute -top-12 left-0 right-0 flex items-center justify-between z-20">
                            <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-red-600/90 hover:bg-red-600 text-white rounded-full text-xs font-bold transition shadow-lg backdrop-blur-sm" @click="promptDelete()" title="{{ __('Delete Story') }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>{{ __('Delete') }}</span>
                            </button>
                            <button type="button" class="text-white/80 hover:text-white p-2 rounded-full hover:bg-white/10 transition" @click="closeStory()">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                        <template x-if="current && current.media_type === 'image'"><img :src="current.url" class="w-full max-h-[75vh] object-contain rounded-3xl shadow-2xl"></template>
                        <template x-if="current && current.media_type === 'video'"><video :src="current.url" controls autoplay playsinline class="w-full max-h-[75vh] rounded-3xl shadow-2xl bg-black"></video></template>
                        <div x-show="current?.caption" class="absolute bottom-0 left-0 right-0 p-6 bg-gradient-to-t from-black/80 to-transparent rounded-b-3xl"><p class="text-white text-lg font-medium" x-text="current?.caption"></p></div>

                        <!-- Confirmation Modal inside Viewer -->
                        <div x-show="showDeleteConfirm" class="absolute inset-0 z-30 flex items-center justify-center p-4 bg-black/75 rounded-3xl backdrop-blur-md" style="display:none;" @click.self="cancelDelete()">
                            <div class="bg-white rounded-2xl p-6 max-w-xs w-full text-center shadow-2xl text-gray-800">
                                <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 mx-auto flex items-center justify-center mb-3">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </div>
                                <h3 class="font-bold text-gray-900 text-base mb-1">{{ __('Delete this story?') }}</h3>
                                <p class="text-xs text-gray-500 mb-4 leading-relaxed">{{ __('This photo/video will be permanently deleted.') }}</p>
                                <div class="flex gap-2">
                                    <button type="button" @click="cancelDelete()" class="flex-1 py-2 px-3 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-xl transition">{{ __('Cancel') }}</button>
                                    <button type="button" @click="confirmDelete()" :disabled="deleting" class="flex-1 py-2 px-3 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold rounded-xl transition flex items-center justify-center gap-1 shadow-md">
                                        <span x-show="!deleting">{{ __('Delete') }}</span>
                                        <span x-show="deleting" class="inline-block animate-spin">⏳</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button x-show="currentIndex > 0" @click="prevStory()" class="absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center text-white z-20"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg></button>
                    <button x-show="currentIndex < stories.length-1" @click="nextStory()" class="absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center text-white z-20"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></button>
                </div>
            </div>

            <!-- Certified PDF Laboratory Analyses Management Card -->
            <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100 p-6 space-y-5" x-data="{ showUploadModal: false, activePdfModal: null }">
                <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-gradient-to-br from-red-500 to-amber-600 flex items-center justify-center shadow-lg text-white font-bold text-lg">
                            📜
                        </div>
                        <div>
                            <h2 class="font-extrabold text-gray-900 text-base flex items-center gap-2">
                                <span>{{ __('Certified Lab Analyses PDF') }}</span>
                                <span class="text-xs bg-red-50 text-red-700 border border-red-200 px-2 py-0.5 rounded-full font-bold">PDF</span>
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ __('Upload official PDF lab analysis certificates to boost buyer trust on your profile') }}
                            </p>
                        </div>
                    </div>
                    <button @click="showUploadModal = true" class="px-4 py-2.5 bg-gradient-to-r from-red-600 to-amber-600 hover:from-red-700 hover:to-amber-700 text-white font-bold text-xs rounded-xl shadow-md hover:shadow-lg transition flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>{{ __('Add PDF Analysis') }}</span>
                    </button>
                </div>

                <!-- Uploaded PDF List -->
                @php
                    $myLabAnalyses = collect(Auth::user()->lab_analyses ?? [])->filter()->values();
                @endphp

                @if($myLabAnalyses->count() > 0)
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($myLabAnalyses as $lab)
                            @php
                                $pdfUrl = !empty($lab['file_path']) ? Storage::disk('public')->url($lab['file_path']) : null;
                                
                                $rawTitle = $lab['title'] ?? '';
                                $titleTranslations = [
                                    'award_gold_medal' => [
                                        'ar' => '🏆 جائزة وميدالية ذهبية دولية للجودة',
                                        'en' => '🏆 International Gold Medal Award for Quality',
                                        'fr' => '🏆 Médaille d\'Or Internationale de Qualité',
                                    ],
                                    'iso_cert' => [
                                        'ar' => '📜 شهادة مطابقة وجودة إيزو (ISO / Bio)',
                                        'en' => '📜 Official ISO & Organic Bio Certificate',
                                        'fr' => '📜 Certificat Officiel ISO & Bio Biologique',
                                    ],
                                    'acidity_peroxide' => [
                                        'ar' => '🧪 تحليل نسبة الحموضة والتأكسد',
                                        'en' => '🧪 Acidity & Peroxide Value Analysis',
                                        'fr' => '🧪 Analyse d\'Acidité & Indice de Peroxydes',
                                    ],
                                    'comprehensive_quality' => [
                                        'ar' => '🏅 تحليل الجودة الشاملة والتصنيف الرسمية',
                                        'en' => '🏅 Comprehensive Quality & Grade Certificate',
                                        'fr' => '🏅 Certificat de Qualité Globale & Grade',
                                    ],
                                    'fatty_acids' => [
                                        'ar' => '🔬 تحليل التركيب الكيميائي والأحماض الدهنية',
                                        'en' => '🔬 Fatty Acid Profile & Composition',
                                        'fr' => '🔬 Profil des Acides Gras & Composition',
                                    ],
                                    'pesticides_screen' => [
                                        'ar' => '🌱 تحليل بقايا المبيدات والملوثات',
                                        'en' => '🌱 Pesticide Residues & Contaminants Screen',
                                        'fr' => '🌱 Analyse des Résidus de Pesticides',
                                    ],
                                    'sensory_panel' => [
                                        'ar' => '👅 تحليل التذوق الحسي والتقييم الأورجانوستيك',
                                        'en' => '👅 Organoleptic & Sensory Panel Evaluation',
                                        'fr' => '👅 Profil Sensoriel & Dégustation Organoleptique',
                                    ],
                                    'other_lab_report' => [
                                        'ar' => '📋 شهادة أو تقرير تحليل مخبري رسمي',
                                        'en' => '📋 Official Laboratory Certificate or Report',
                                        'fr' => '📋 Certificat ou Rapport d\'Analyse Officiel',
                                    ],
                                ];

                                $locale = app()->getLocale();
                                $displayTitle = $titleTranslations[$rawTitle][$locale] 
                                    ?? $titleTranslations[$rawTitle]['ar'] 
                                    ?? null;

                                if (!$displayTitle) {
                                    if (str_contains($rawTitle, 'حموضة') || str_contains(strtolower($rawTitle), 'acidity')) {
                                        $displayTitle = $titleTranslations['acidity_peroxide'][$locale] ?? $rawTitle;
                                    } elseif (str_contains($rawTitle, 'جودة') || str_contains(strtolower($rawTitle), 'quality')) {
                                        $displayTitle = $titleTranslations['comprehensive_quality'][$locale] ?? $rawTitle;
                                    } else {
                                        $displayTitle = $rawTitle;
                                    }
                                }
                            @endphp
                            @if($pdfUrl)
                            <div class="bg-gradient-to-b from-gray-50 to-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm hover:shadow-md transition group">
                                <div class="p-4 border-b border-gray-100 bg-white">
                                    <div class="flex items-start justify-between gap-2 mb-2">
                                        <h4 class="text-xs font-black text-gray-900 leading-snug group-hover:text-emerald-700 transition">
                                            📄 {{ $displayTitle }}
                                        </h4>
                                        <span class="text-[10px] font-bold text-gray-400 shrink-0 bg-gray-100 px-2 py-0.5 rounded-md">
                                            {{ $lab['file_size'] ?? 'PDF' }}
                                        </span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-gray-600 font-medium">
                                        @if(!empty($lab['lab_name']))
                                            <span class="bg-amber-50 text-amber-800 border border-amber-100 px-2 py-0.5 rounded-md font-bold">
                                                🔬 {{ $lab['lab_name'] }}
                                            </span>
                                        @endif
                                        @if(!empty($lab['analysis_date']))
                                            <span class="bg-gray-100 text-gray-700 px-2 py-0.5 rounded-md">
                                                📅 {{ $lab['analysis_date'] }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Live PDF Embedded Preview Box -->
                                <div class="relative h-44 bg-slate-900 overflow-hidden group/pdf cursor-pointer" @click="activePdfModal = '{{ $pdfUrl }}'">
                                    <iframe src="{{ $pdfUrl }}#toolbar=0&navpanes=0&scrollbar=0" class="w-full h-full border-0 pointer-events-none opacity-85 group-hover/pdf:opacity-100 group-hover/pdf:scale-105 transition-all duration-500"></iframe>
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-transparent flex flex-col items-center justify-end p-3 text-center">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-red-600 to-amber-600 text-white font-extrabold text-xs shadow-lg">
                                            👁️ {{ __('Open PDF Preview') }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="p-3 bg-gray-50 flex items-center justify-between gap-2 text-xs">
                                    <button @click="activePdfModal = '{{ $pdfUrl }}'" class="flex-1 py-1.5 px-2 bg-white border border-gray-200 hover:bg-emerald-50 hover:text-emerald-700 text-gray-700 font-bold rounded-xl shadow-sm transition flex items-center justify-center gap-1">
                                        👁️ {{ __('Preview Document') }}
                                    </button>
                                    <form method="POST" action="{{ route('profile.lab_analysis.delete', $lab['id'] ?? '') }}" onsubmit="return confirm('{{ __('هل أنت تأكد من إزالة هذا الملف؟') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition" title="{{ __('حذف') }}">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endif
                        @endforeach
                    </div>
                @else
                    <div class="p-6 bg-gray-50/80 rounded-2xl text-center text-xs text-gray-500 border border-dashed border-gray-200">
                        <span class="text-2xl block mb-2">📜</span>
                        <span>{{ __('No PDF lab analysis reports added yet.') }}</span>
                    </div>
                @endif

                <!-- Fullscreen Interactive PDF Viewer Modal -->
                <div x-show="activePdfModal" class="fixed inset-0 z-[200] overflow-y-auto" x-cloak style="display: none;">
                    <div class="flex items-center justify-center min-h-screen p-2 sm:p-4 text-center">
                        <div class="fixed inset-0 bg-black/80 backdrop-blur-md transition-opacity" @click="activePdfModal = null"></div>
                        <div class="inline-block bg-white rounded-3xl text-right overflow-hidden shadow-2xl transform transition-all max-w-5xl w-full h-[90vh] flex flex-col z-10 relative border border-gray-100">
                            <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between shrink-0">
                                <div class="flex items-center gap-3">
                                    <span class="px-2.5 py-1 bg-red-600 text-white rounded-lg font-black text-xs">PDF</span>
                                    <h3 class="font-bold text-sm sm:text-base text-white">
                                        {{ __('Official PDF Laboratory Certificate') }}
                                    </h3>
                                </div>
                                <button @click="activePdfModal = null" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                                    ✕
                                </button>
                            </div>
                            <div class="flex-1 bg-slate-100 relative">
                                <template x-if="activePdfModal">
                                    <iframe :src="activePdfModal" class="w-full h-full border-0"></iframe>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upload Modal -->
                <div x-show="showUploadModal" class="fixed inset-0 z-50 overflow-y-auto" x-cloak style="display: none;">
                    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                        <div class="fixed inset-0 transition-opacity bg-black/60 backdrop-blur-sm" @click="showUploadModal = false"></div>
                        <div class="inline-block align-bottom bg-white rounded-3xl text-right overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg w-full p-6 border border-gray-100">
                            <div class="flex items-center justify-between border-b border-gray-100 pb-4 mb-4">
                                <h3 class="text-base font-extrabold text-gray-900 flex items-center gap-2">
                                    <span>📜</span>
                                    <span>{{ __('Add Lab Analysis PDF') }}</span>
                                </h3>
                                <button @click="showUploadModal = false" class="p-1 rounded-full text-gray-400 hover:text-gray-600">
                                    ✕
                                </button>
                            </div>

                            <form method="POST" action="{{ route('profile.lab_analysis.upload') }}" enctype="multipart/form-data" class="space-y-4 text-right">
                                @csrf
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">
                                        {{ __('Analysis Type & Title') }} <span class="text-red-500">*</span>
                                    </label>
                                    <select name="title" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent font-bold bg-white text-gray-800">
                                        <option value="award_gold_medal">{{ __('🏆 International Gold Medal Award for Quality') }}</option>
                                        <option value="iso_cert">{{ __('📜 Official ISO & Bio Organic Certificate') }}</option>
                                        <option value="acidity_peroxide">{{ __('🧪 Acidity & Peroxide Value Analysis') }}</option>
                                        <option value="comprehensive_quality">{{ __('🏅 Comprehensive Quality & Grade Certificate') }}</option>
                                        <option value="fatty_acids">{{ __('🔬 Fatty Acid Profile & Composition') }}</option>
                                        <option value="pesticides_screen">{{ __('🌱 Pesticide Residues & Contaminants Screen') }}</option>
                                        <option value="sensory_panel">{{ __('👅 Organoleptic & Sensory Evaluation') }}</option>
                                        <option value="other_lab_report">{{ __('📋 Official Certificate or Report') }}</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">
                                        {{ __('Laboratory Name') }}
                                    </label>
                                    <input type="text" name="lab_name" placeholder="{{ __('e.g. National Olive Oil Laboratory') }}" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent font-medium">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">
                                        {{ __('Analysis Date') }}
                                    </label>
                                    <input type="date" name="analysis_date" class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-gray-200 focus:ring-2 focus:ring-red-500 focus:border-transparent font-medium">
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-gray-700 mb-1">
                                        {{ __('PDF File') }} <span class="text-red-500">* (Max 20MB)</span>
                                    </label>
                                    <input type="file" name="pdf_file" accept=".pdf,application/pdf" required class="w-full px-3 py-2 text-xs rounded-xl border border-gray-200 bg-gray-50 file:mr-4 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-red-600 file:text-white hover:file:bg-red-700">
                                </div>

                                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-2">
                                    <button type="button" @click="showUploadModal = false" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl text-xs font-bold hover:bg-gray-200 transition">
                                        {{ __('إلغاء') }}
                                    </button>
                                    <button type="submit" class="px-5 py-2 bg-gradient-to-r from-red-600 to-amber-600 text-white rounded-xl text-xs font-bold hover:shadow-lg transition">
                                        {{ __('Upload PDF') }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Offered Services & Products / Photo Gallery -->
            @if(in_array(Auth::user()->role, ['carrier', 'mill', 'packer', 'transiteur', 'comptable', 'service_bureau', 'agri_equipment', 'agri_materials', 'agri_study_office', 'olive_harvesting']))
            <!-- B2B Service Cards (In place of Photo Gallery) -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100" x-data="{ showAddCardModal: false, showEditCardModal: false, editService: {}, editIndex: -1 }">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-50 bg-gradient-to-r from-indigo-50 to-white">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">🛠️</span>
                        <div>
                            <h2 class="font-bold text-gray-900 text-sm">
                                {{ app()->getLocale() === 'ar' ? 'العروض والخدمات المقدمة' : __('Offered Services & Products') }}
                            </h2>
                            <p class="text-[11px] text-gray-400">
                                {{ app()->getLocale() === 'ar' ? 'الخدمات النشطة التي تظهر للزبائن في الدليل' : __('Active services displayed to clients in directory') }}
                            </p>
                        </div>
                    </div>
                    <button @click="showAddCardModal = true" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3.5 py-1.5 rounded-xl text-xs font-bold hover:shadow-md transition flex items-center gap-1 cursor-pointer">
                        ➕ {{ __('Add Card') }}
                    </button>
                </div>
                
                <div class="p-5">
                    @php
                        $servicesList = Auth::user()->meta_data['services'] ?? [];
                    @endphp
                    @if(!empty($servicesList))
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                        @foreach($servicesList as $index => $srv)
                        <div class="bg-gradient-to-br from-indigo-50/20 to-white border border-indigo-100/60 rounded-2xl p-5 hover:border-indigo-400 hover:shadow-md transition-all flex flex-col justify-between relative group text-right">
                            
                            <div class="mb-4">
                                @if(!empty($srv['image']))
                                <div class="w-full h-32 rounded-xl overflow-hidden mb-3 relative bg-gray-50 border border-gray-100">
                                    <img src="{{ asset($srv['image']) }}" class="w-full h-full object-cover">
                                </div>
                                @endif

                                <h3 class="font-bold text-gray-900 text-sm mb-1.5">{{ $srv['title'] }}</h3>
                                @if(!empty($srv['description']))
                                <p class="text-xs text-gray-500 leading-relaxed line-clamp-2 mb-3">{{ $srv['description'] }}</p>
                                @endif
                                
                                <span class="text-[10px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-100/50 px-2 py-0.5 rounded-lg inline-block">
                                    @if(($srv['price_type'] ?? 'fixed') === 'fixed')
                                        {{ number_format($srv['price'] ?? 0, 0) }} TND
                                    @else
                                        {{ __('Upon Request') }}
                                    @endif
                                </span>
                            </div>

                            <!-- Buttons at the Bottom -->
                            <div class="flex gap-2 pt-3 border-t border-gray-50">
                                <!-- Edit Button -->
                                <button type="button" @click="editService = @js($srv); editIndex = {{ $index }}; showEditCardModal = true"
                                    class="flex-1 py-1.5 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-700 font-bold text-xs flex items-center justify-center gap-1 transition cursor-pointer">
                                    ✏️ {{ __('Edit') }}
                                </button>
                                
                                <!-- Delete Button -->
                                <form action="{{ route('profile.update') }}" method="POST" class="flex-1">
                                    @csrf
                                    @method('PATCH')
                                    @php
                                        $newServices = $servicesList;
                                        unset($newServices[$index]);
                                        $newServices = array_values($newServices);
                                    @endphp
                                    <input type="hidden" name="services" value="{{ json_encode($newServices) }}">
                                    <button type="submit" onclick="return confirm('{{ __('Are you sure you want to delete this service?') }}')"
                                        class="w-full py-1.5 rounded-xl bg-red-50 hover:bg-red-100 text-red-600 font-bold text-xs flex items-center justify-center gap-1 transition cursor-pointer">
                                        🗑️ {{ __('Delete') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @else
                    <div class="bg-amber-50/50 border border-dashed border-amber-200 rounded-2xl p-8 text-center text-xs text-amber-800">
                        <span class="text-2xl block mb-2">📋</span>
                        <p class="font-medium mb-2">{{ __('No service or product cards added yet.') }}</p>
                        <button @click="showAddCardModal = true" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-xl transition cursor-pointer">
                            ➕ {{ __('Add Your First Card') }}
                        </button>
                    </div>
                    @endif
                </div>

                <!-- Modal Inside This Block -->
                <div x-show="showAddCardModal" x-cloak class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-transition>
                    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl relative border border-gray-100 text-right" @click.away="showAddCardModal = false">
                        <div class="flex justify-between items-center pb-4 border-b border-gray-100 mb-4">
                            <button @click="showAddCardModal = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-full hover:bg-gray-100 transition">✕</button>
                            <h3 class="font-bold text-gray-900 text-lg flex items-center gap-2"><span>➕</span>{{ __('Add New Service/Product') }}</h3>
                        </div>
                        <form action="{{ route('profile.add.service-card') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Service/Product Name') }} <span class="text-red-500">*</span></label>
                                <input type="text" name="title" required placeholder="{{ __('e.g. Export Contract') }}" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                            </div>
                            <div x-data="{ priceType: 'fixed' }">
                                <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Pricing Model') }}</label>
                                <select name="price_type" x-model="priceType" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                    <option value="fixed">{{ __('Fixed Price') }}</option>
                                    <option value="quote">{{ __('Price Upon Request') }}</option>
                                </select>
                                <div x-show="priceType === 'fixed'" class="mt-3" x-transition>
                                    <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Price (TND)') }}</label>
                                    <input type="number" name="price" min="0" placeholder="0" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                </div>
                            </div>
                            <!-- Service/Product Image -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">
                                    {{ __('Service / Product Image') }}
                                </label>
                                <input type="file" name="image" accept="image/*"
                                    class="w-full px-4 py-2 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                <p class="text-[10px] text-gray-400 mt-1">📸 PNG, JPG, GIF, WebP • Max 5MB</p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Description') }}</label>
                                <textarea name="description" rows="3" placeholder="{{ __('e.g. description') }}" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900"></textarea>
                            </div>
                            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                                <button type="button" @click="showAddCardModal = false" class="px-5 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-700 font-bold text-xs transition">{{ __('Cancel') }}</button>
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition">{{ __('Add Card') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Edit Service/Product Modal -->
                <div x-show="showEditCardModal" x-cloak class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-transition>
                    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl relative border border-gray-100 text-right" @click.away="showEditCardModal = false">
                        <div class="flex justify-between items-center pb-4 border-b border-gray-100 mb-4">
                            <button @click="showEditCardModal = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-full hover:bg-gray-100 transition">✕</button>
                            <h3 class="font-bold text-gray-900 text-lg flex items-center gap-2"><span>✏️</span>{{ __('Edit Service/Product') }}</h3>
                        </div>
                        <form action="{{ route('profile.update.service-card') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <input type="hidden" name="index" :value="editIndex">
                            
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Service/Product Name') }} <span class="text-red-500">*</span></label>
                                <input type="text" name="title" required x-model="editService.title" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                            </div>
                            
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Pricing Model') }}</label>
                                <select name="price_type" x-model="editService.price_type" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                    <option value="fixed">{{ __('Fixed Price') }}</option>
                                    <option value="quote">{{ __('Price Upon Request') }}</option>
                                </select>
                                <div x-show="editService.price_type === 'fixed'" class="mt-3" x-transition>
                                    <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Price (TND)') }}</label>
                                    <input type="number" name="price" min="0" x-model="editService.price" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                </div>
                            </div>

                            <!-- Image -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">
                                    {{ __('Service / Product Image') }}
                                </label>
                                <template x-if="editService.image">
                                    <div class="mb-2">
                                        <img :src="'/' + editService.image" class="w-24 h-16 object-cover rounded-lg border border-gray-200">
                                    </div>
                                </template>
                                <input type="file" name="image" accept="image/*"
                                    class="w-full px-4 py-2 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                <p class="text-[10px] text-gray-400 mt-1">📸 PNG, JPG, GIF, WebP • Max 5MB ({{ __('Leave empty to keep current image') }})</p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">{{ __('Description') }}</label>
                                <textarea name="description" rows="3" x-model="editService.description" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900"></textarea>
                            </div>
                            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                                <button type="button" @click="showEditCardModal = false" class="px-5 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-700 font-bold text-xs transition">{{ __('Cancel') }}</button>
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition">{{ __('Save Changes') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @else
            <!-- Photo Gallery (Only for non-B2B normal users/farmers/mills/packers) -->
            @php $galleryPhotos = array_values(array_filter(Auth::user()->cover_photos ?? [], fn($p) => is_string($p) && !empty($p))); @endphp
            @if(count($galleryPhotos) > 0)
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden" x-data="{
                lightbox:false,currentPhoto:0,
                photos:{{ json_encode(array_map(fn($p) => Storage::url($p), $galleryPhotos)) }},
                openLightbox(i){this.currentPhoto=i;this.lightbox=true;},closeLightbox(){this.lightbox=false;},
                next(){this.currentPhoto=(this.currentPhoto+1)%this.photos.length;},prev(){this.currentPhoto=(this.currentPhoto-1+this.photos.length)%this.photos.length;}
            }" @keydown.escape.window="closeLightbox()" @keydown.right.window="lightbox&&next()" @keydown.left.window="lightbox&&prev()">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-50">
                    <div class="flex items-center gap-2"><span class="text-lg">🖼️</span><h2 class="font-bold text-gray-900 text-sm">{{ __('Gallery') }} <span class="text-gray-400 font-normal text-xs">({{ count($galleryPhotos) }}/5)</span></h2></div>
                    <a href="{{ route('profile.edit') }}#photos" class="text-xs text-[#6A8F3B] font-bold hover:underline">{{ __('Manage') }}</a>
                </div>
                <div class="p-3 grid grid-cols-3 sm:grid-cols-5 gap-2">
                    @foreach($galleryPhotos as $index => $photo)
                    <button @click="openLightbox({{ $index }})" class="group relative aspect-square rounded-xl overflow-hidden hover:scale-105 hover:shadow-lg transition-all focus:outline-none focus:ring-2 focus:ring-[#6A8F3B]">
                        <img src="{{ Storage::url($photo) }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" loading="lazy">
                        <div class="absolute inset-0 bg-black/0 group-hover:bg-black/30 transition flex items-center justify-center">
                            <svg class="w-5 h-5 text-white opacity-0 group-hover:opacity-100 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                    </button>
                    @endforeach
                </div>
                <div x-show="lightbox" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" class="fixed inset-0 z-[100] flex items-center justify-center bg-black/95 backdrop-blur-md">
                    <button @click="closeLightbox()" class="absolute top-4 right-4 text-white/80 hover:text-white p-2 rounded-full hover:bg-white/10 transition z-20"><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    <div class="absolute top-4 left-4 text-white/80 text-sm bg-black/30 px-3 py-1.5 rounded-full"><span x-text="currentPhoto+1"></span>/<span x-text="photos.length"></span></div>
                    <img :src="photos[currentPhoto]" class="max-w-[90vw] max-h-[85vh] object-contain rounded-2xl shadow-2xl">
                    <button x-show="photos.length>1" @click="prev()" class="absolute left-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center text-white z-20"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg></button>
                    <button x-show="photos.length>1" @click="next()" class="absolute right-4 top-1/2 -translate-y-1/2 w-12 h-12 rounded-full bg-white/20 hover:bg-white/30 flex items-center justify-center text-white z-20"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></button>
                </div>
            </div>
            @endif
            @endif

            <!-- Inventory (farmer/mill) -->
            @if(in_array(Auth::user()->role, ['farmer','mill']))
            <div id="inventory-section" class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-50">
                    <div class="flex items-center gap-2"><span class="text-xl">{{ Auth::user()->role === 'mill' ? '🛢️' : '🌿' }}</span><div><h2 class="font-bold text-gray-900 text-sm">{{ Auth::user()->role === 'mill' ? __('Tanks & Stock') : __('My Batches') }}</h2><p class="text-[11px] text-gray-400">{{ __('Available quantities') }}</p></div></div>
                    <button @click="alert('{{ __('Coming soon!') }}')" class="text-xs font-bold px-3 py-1.5 bg-[#C8A356]/10 text-[#C8A356] rounded-xl hover:bg-[#C8A356]/20 transition flex items-center gap-1"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>{{ Auth::user()->role === 'mill' ? __('Add Tank') : __('Add Batch') }}</button>
                </div>
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @forelse($tanks as $tank)
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 hover:border-[#C8A356]/40 transition">
                        <div class="flex justify-between items-center mb-3"><h3 class="font-bold text-gray-900 text-sm">{{ $tank->name }}</h3><span class="text-xs font-bold px-2 py-0.5 bg-[#6A8F3B]/10 text-[#6A8F3B] rounded-lg">{{ $tank->type === 'olive' ? __('Olive') : __('Oil') }}</span></div>
                        @php $pct = $tank->capacity > 0 ? ($tank->current_volume/$tank->capacity)*100 : 0; @endphp
                        <div class="mb-2"><div class="flex justify-between text-xs text-gray-500 mb-1"><span>{{ __('Available') }}</span><span>{{ number_format($tank->current_volume) }}/{{ number_format($tank->capacity) }} {{ $tank->type==='olive'?'Kg':'L' }}</span></div><div class="w-full h-2 bg-gray-200 rounded-full overflow-hidden"><div class="h-full {{ $pct>50?'bg-green-500':($pct>20?'bg-amber-500':'bg-red-500') }} rounded-full" style="width:{{ $pct }}%"></div></div></div>
                        @if($tank->variety)<p class="text-[11px] text-gray-400">{{ __('Variety') }}: {{ $tank->variety }}</p>@endif
                    </div>
                    @empty
                    <div class="col-span-full text-center py-8 text-gray-400"><span class="text-3xl block mb-2">{{ Auth::user()->role==='mill'?'🛢️':'🌿' }}</span><p class="text-sm">{{ __('No data yet') }}</p></div>
                    @endforelse
                </div>
            </div>
            @endif

            <!-- Carrier Verification Banner & Upload -->
            @if(Auth::user()->role === 'carrier')
            @php
                $carrierVerif = Auth::user()->meta_data['carrier_verification'] ?? [];
                $verifStatus = $carrierVerif['status'] ?? (Auth::user()->is_verified ? 'approved' : null);
            @endphp

            @if(Auth::user()->is_verified || $verifStatus === 'approved')
                {{-- Verified Transporter Badge Card --}}
                <div class="bg-gradient-to-r from-emerald-500 via-teal-600 to-emerald-600 rounded-3xl p-6 shadow-xl text-white flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-3xl shadow-inner flex-shrink-0">
                            🛡️
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg sm:text-xl font-black">{{ __('Verified Transporter Account') }}</h3>
                                <span class="px-2 py-0.5 bg-white text-emerald-800 rounded-full text-xs font-black">✓ {{ __('Certified') }}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-emerald-100 mt-1">{{ __('Your identity and vehicle documents have been officially authenticated. You have top priority in transport missions.') }}</p>
                        </div>
                    </div>
                </div>
            @elseif($verifStatus === 'pending')
                {{-- Pending Verification Card --}}
                <div class="bg-gradient-to-r from-amber-500 to-orange-500 rounded-3xl p-6 shadow-xl text-white flex flex-col sm:flex-row items-center justify-between gap-4 mb-6">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center text-3xl shadow-inner flex-shrink-0 animate-pulse">
                            ⏳
                        </div>
                        <div>
                            <h3 class="text-lg sm:text-xl font-black">{{ __('Verification Documents Under Review') }}</h3>
                            <p class="text-xs sm:text-sm text-amber-100 mt-1">{{ __('We have received your Carte Grise, Driving License, and CIN. Our administrative team is reviewing them. You will be notified once the badge is active.') }}</p>
                        </div>
                    </div>
                </div>
            @else
                {{-- Document Upload Card --}}
                <div class="bg-gradient-to-br from-blue-900 via-indigo-900 to-slate-900 rounded-3xl p-6 sm:p-8 shadow-2xl text-white relative overflow-hidden mb-6" x-data="{ uploading: false }">
                    <div class="absolute -top-12 -right-12 w-48 h-48 bg-blue-500/20 rounded-full blur-3xl pointer-events-none"></div>

                    @if($verifStatus === 'rejected')
                        <div class="mb-5 p-4 bg-red-500/20 border border-red-400/40 rounded-2xl text-red-200 text-xs sm:text-sm">
                            <strong>⚠️ {{ __('Previous verification request needed correction:') }}</strong>
                            <p class="mt-1">{{ $carrierVerif['rejection_reason'] ?? __('Please upload clear, legible photos of your official documents.') }}</p>
                        </div>
                    @endif

                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 border-b border-white/10">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-2xl bg-blue-500/30 border border-blue-400/30 flex items-center justify-center text-3xl flex-shrink-0 shadow-lg">
                                🛡️
                            </div>
                            <div>
                                <h3 class="text-lg sm:text-2xl font-black text-white flex items-center gap-2">
                                    <span>{{ __('Verify Your Carrier Account') }}</span>
                                    <span class="text-xs px-2.5 py-0.5 bg-blue-500/40 border border-blue-400/40 rounded-full text-blue-200">{{ __('Recommended') }}</span>
                                </h3>
                                <p class="text-xs sm:text-sm text-blue-200/90 mt-1">{{ __('Get the Verified Transporter badge 🛡️, higher priority on all olive oil transport orders, and increased trust from farmers and mills.') }}</p>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('carrier.verification.upload') }}" enctype="multipart/form-data" class="mt-6 space-y-5" @submit="uploading = true">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            {{-- Carte Grise --}}
                            <div class="bg-white/5 border border-white/10 rounded-2xl p-4 hover:border-blue-400/50 transition">
                                <label class="block text-xs font-bold text-blue-200 mb-2 flex items-center gap-2">
                                    <span>📄</span>
                                    <span>{{ __('Carte Grise (البطاقة الرمادية)') }} <span class="text-red-400">*</span></span>
                                </label>
                                <input type="file" name="carte_grise" accept="image/*,application/pdf" required class="block w-full text-xs text-slate-300 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                                <p class="text-[10px] text-slate-400 mt-1.5">{{ __('Vehicle registration document (Photo or PDF)') }}</p>
                            </div>

                            {{-- Permis de Conduire --}}
                            <div class="bg-white/5 border border-white/10 rounded-2xl p-4 hover:border-blue-400/50 transition">
                                <label class="block text-xs font-bold text-blue-200 mb-2 flex items-center gap-2">
                                    <span>🪪</span>
                                    <span>{{ __('Driving License (رخصة السياقة)') }} <span class="text-red-400">*</span></span>
                                </label>
                                <input type="file" name="permis" accept="image/*,application/pdf" required class="block w-full text-xs text-slate-300 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                                <p class="text-[10px] text-slate-400 mt-1.5">{{ __('Valid driving license (Front photo or PDF)') }}</p>
                            </div>

                            {{-- Carte d'Identite CIN --}}
                            <div class="bg-white/5 border border-white/10 rounded-2xl p-4 hover:border-blue-400/50 transition">
                                <label class="block text-xs font-bold text-blue-200 mb-2 flex items-center gap-2">
                                    <span>🆔</span>
                                    <span>{{ __('National ID CIN (بطاقة التعريف)') }} <span class="text-red-400">*</span></span>
                                </label>
                                <input type="file" name="cin" accept="image/*,application/pdf" required class="block w-full text-xs text-slate-300 file:mr-2 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                                <p class="text-[10px] text-slate-400 mt-1.5">{{ __('National Identity Card (Front photo or PDF)') }}</p>
                            </div>
                        </div>

                        {{-- Optional Plate & Notes --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-blue-200 mb-1.5">{{ __('Vehicle License Plate (رقم لوحة المنجمية - اختياري)') }}</label>
                                <input type="text" name="vehicle_plate" placeholder="123 تونس 4567" class="w-full px-4 py-2.5 bg-white/10 border border-white/20 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-blue-400">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-blue-200 mb-1.5">{{ __('Additional Notes (ملاحظات إضافية)') }}</label>
                                <input type="text" name="notes" placeholder="{{ __('Type of truck, refrigeration, availability, etc.') }}" class="w-full px-4 py-2.5 bg-white/10 border border-white/20 rounded-xl text-xs text-white placeholder-slate-400 focus:outline-none focus:border-blue-400">
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" :disabled="uploading" class="px-6 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white rounded-2xl font-black text-xs sm:text-sm shadow-xl flex items-center gap-2 transition disabled:opacity-50">
                                <span x-show="!uploading">🛡️ {{ __('Submit Documents for Verification') }}</span>
                                <span x-show="uploading" class="flex items-center gap-2">
                                    <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    <span>{{ __('Uploading...') }}</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            @endif
            @endif

            @if(Auth::user()->role === 'carrier')
            @if(isset($incomingTransporterRequests) && $incomingTransporterRequests->count() > 0)
            <!-- Urgent Direct Incoming Transporter Requests -->
            <div class="bg-gradient-to-br from-amber-500 via-orange-500 to-amber-600 rounded-2xl shadow-xl overflow-hidden text-white p-1 mb-6">
                <div class="bg-white rounded-[14px] p-4 sm:p-5 text-gray-900">
                    <div class="flex items-center justify-between pb-3 border-b border-amber-100">
                        <div class="flex items-center gap-2.5">
                            <span class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl font-bold flex-shrink-0">🚨</span>
                            <div>
                                <h3 class="font-black text-gray-900 text-base sm:text-lg flex items-center gap-2">
                                    {{ __('Direct Transport Requests') }}
                                    <span class="px-2.5 py-0.5 bg-red-500 text-white rounded-full text-xs font-bold animate-pulse">{{ $incomingTransporterRequests->count() }} {{ __('New') }}</span>
                                </h3>
                                <p class="text-xs text-gray-500 font-medium">{{ __('Urgent requests sent directly to you from clients on the marketplace.') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        @foreach($incomingTransporterRequests as $req)
                        <div class="border-2 border-amber-200 bg-amber-50/50 rounded-2xl p-4 hover:border-amber-400 transition shadow-sm">
                            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                                <div class="flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-1 bg-amber-200 text-amber-900 rounded-lg text-xs font-bold font-mono">#REQ-{{ $req->id }}</span>
                                        <span class="text-sm font-black text-gray-900">👤 {{ $req->user?->name ?? __('Client') }}</span>
                                        @if($req->user?->phone)
                                            <span class="text-xs font-mono text-gray-600 bg-white px-2 py-0.5 rounded border border-gray-200" dir="ltr">📞 {{ $req->user->phone }}</span>
                                        @endif
                                        <span class="text-[11px] text-amber-800 font-medium bg-amber-100 px-2 py-0.5 rounded-full">⏳ {{ $req->created_at->diffForHumans() }}</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        <div class="bg-white p-2.5 rounded-xl border border-amber-100">
                                            <span class="text-[10px] font-bold text-gray-400 block mb-0.5 uppercase">📍 {{ __('Route') }}</span>
                                            <div class="font-bold text-gray-800">🟢 {{ $req->pickup_governorate }} {{ $req->pickup_delegation ? "({$req->pickup_delegation})" : '' }}</div>
                                            <div class="font-bold text-gray-800 mt-0.5">🚩 {{ $req->dropoff_governorate }} {{ $req->dropoff_delegation ? "({$req->dropoff_delegation})" : '' }}</div>
                                            <div class="text-[11px] font-bold text-blue-600 mt-1">~{{ $req->distance_km }} كم</div>
                                        </div>
                                        <div class="bg-white p-2.5 rounded-xl border border-amber-100 flex flex-col justify-between">
                                            <div>
                                                <span class="text-[10px] font-bold text-gray-400 block mb-0.5 uppercase">📦 {{ __('Cargo & Estimated Fair Price') }}</span>
                                                <div class="font-black text-gray-900 text-sm">{{ $req->weight }} {{ $req->unit === 'kg' ? 'كغ' : 'طن' }}</div>
                                            </div>
                                            <div class="font-black text-emerald-700 text-base mt-1">
                                                ~{{ round((float)$req->estimated_cost) }} <span class="text-xs font-normal">د.ت</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-row md:flex-col gap-2 w-full md:w-auto">
                                    <button @click="acceptTransporterRequest({{ $req->id }})" :disabled="saving" class="flex-1 md:flex-none px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50">
                                        <span>✅</span>
                                        <span>{{ __('Accept Mission') }}</span>
                                    </button>
                                    <button @click="declineTransporterRequest({{ $req->id }})" :disabled="saving" class="px-4 py-2 bg-white hover:bg-red-50 text-red-600 border border-red-200 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1 cursor-pointer disabled:opacity-50">
                                        <span>❌</span>
                                        <span>{{ __('Decline') }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            <!-- Carrier Tasks -->
            <div id="assigned-tasks" class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 bg-gradient-to-r from-blue-600 to-indigo-600">
                    <h2 class="font-bold text-white flex items-center gap-2"><span>🚚</span>{{ __('Transport Tasks') }}</h2>
                    <span class="bg-white/20 text-white px-3 py-0.5 rounded-full text-xs font-bold">{{ $assignedLoads->total() }} {{ __('total') }}</span>
                </div>
                <div class="p-4 space-y-3">
                    @forelse($assignedLoads as $load)
                    <div class="border border-gray-100 rounded-xl p-4 hover:border-blue-200 hover:shadow-sm transition">
                        <div class="flex flex-col sm:flex-row justify-between items-start gap-3">
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-1.5"><span class="text-xs font-bold px-2 py-0.5 bg-blue-100 text-blue-700 rounded-lg">#{{ $load->id }}</span><span class="text-sm font-bold text-gray-900">{{ $load->qty }} {{ __($load->unit) }} — {{ __($load->kind) }}</span></div>
                                <div class="grid grid-cols-2 gap-1 text-xs text-gray-500"><div><span class="text-green-500">📍</span> {{ $load->pickup?->governorate }}, {{ $load->pickup?->delegation }}</div><div><span class="text-red-500">🚩</span> {{ $load->dropoffAddress?->governorate }}, {{ $load->dropoffAddress?->delegation }}</div></div>
                            </div>
                            <div class="flex flex-row sm:flex-col gap-2">
                                @if($load->status === \App\Models\Load::ST_MATCHED)
                                <button @click="acceptLoad({{ $load->id }})" class="px-4 py-1.5 bg-blue-600 text-white rounded-xl text-xs font-bold hover:bg-blue-700 transition">✅ {{ __('Accept') }}</button>
                                <button @click="rejectLoad({{ $load->id }})" class="px-4 py-1.5 bg-red-50 text-red-600 border border-red-200 rounded-xl text-xs font-bold hover:bg-red-100 transition">❌ {{ __('Reject') }}</button>
                                @else
                                @php $sc=['new'=>'bg-gray-100 text-gray-700','matched'=>'bg-blue-100 text-blue-700','in_transit'=>'bg-amber-100 text-amber-700','delivered'=>'bg-green-100 text-green-700','settled'=>'bg-emerald-100 text-emerald-700']; @endphp
                                <span class="px-3 py-1.5 rounded-xl text-xs font-bold text-center {{ $sc[$load->status]??'bg-gray-100' }}">{{ __(ucfirst($load->status)) }}</span>
                                <a href="{{ route('messages.show', $load->owner_id) }}" class="px-3 py-1.5 bg-gray-900 text-white rounded-xl text-xs font-bold hover:bg-gray-800 transition text-center">💬</a>
                                @if($load->status==='in_transit')@php $at=$load->activeTrip();@endphp@if($at)
                                <div x-data="{quickPin:''}" class="mt-1 p-2.5 bg-amber-50 rounded-xl border border-amber-200 flex gap-2">
                                    <input type="text" x-model="quickPin" placeholder="PIN" class="flex-1 px-2 py-1 border border-amber-200 rounded-lg text-center font-mono text-xs focus:outline-none focus:border-amber-400 min-w-0">
                                    <button @click="finalizeTrip({{ $at->id }},quickPin)" :disabled="!quickPin||saving" class="px-2.5 py-1 bg-green-600 text-white rounded-lg text-xs font-bold disabled:opacity-50">🏁</button>
                                </div>
                                @endif
                                @endif
                                @endif
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-8 text-gray-400"><span class="text-4xl block mb-2">🚚</span><p class="text-sm font-medium text-gray-600">{{ __('No assigned tasks yet') }}</p></div>
                    @endforelse
                    @if($assignedLoads->count() > 0)<div class="pt-2">{{ $assignedLoads->links() }}</div>@endif
                </div>
            </div>
            @endif

             @if(in_array(Auth::user()->role, ['carrier', 'transiteur', 'comptable', 'service_bureau', 'agri_equipment', 'agri_materials', 'agri_study_office', 'olive_harvesting']))
            <!-- My B2B Services Profile Card -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden mb-6 border border-gray-100" x-data="{ showAddModal: false }">
                <div class="flex items-center justify-between px-5 py-4 bg-gradient-to-r from-indigo-600 to-indigo-800">
                    <h2 class="font-bold text-white flex items-center gap-2">
                        <span class="text-xl">💼</span>
                        {{ __('My Services Profile') }}
                    </h2>
                    <div class="flex items-center gap-2">
                        <button @click="showAddModal = true" class="bg-amber-500 hover:bg-amber-600 text-white px-3 py-1.5 rounded-xl text-xs font-bold hover:shadow-md transition flex items-center gap-1.5 cursor-pointer">
                            ➕ {{ __('Add Service/Product') }}
                        </button>
                        <a href="{{ route('profile.edit') }}" class="bg-white text-indigo-700 px-4 py-1.5 rounded-xl text-xs font-bold hover:shadow-md transition flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            {{ __('Edit Services') }}
                        </a>
                    </div>
                </div>

                <!-- Add Service/Product Modal -->
                <div x-show="showAddModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm" x-transition>
                    <div class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl relative border border-gray-100 text-right" @click.away="showAddModal = false">
                        
                        <div class="flex justify-between items-center pb-4 border-b border-gray-100 mb-4">
                            <button @click="showAddModal = false" class="text-gray-400 hover:text-gray-600 p-1.5 rounded-full hover:bg-gray-100 transition">✕</button>
                            <h3 class="font-bold text-gray-900 text-lg flex items-center gap-2">
                                <span>➕</span>
                                {{ __('Add New Service or Product') }}
                            </h3>
                        </div>

                        <form action="{{ route('profile.add.service-card') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            
                            <!-- Title -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">
                                    {{ __('Service / Product Name') }} <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="title" required placeholder="{{ __('e.g. Olive Oil Export Contract') }}"
                                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                            </div>

                            <!-- Pricing Model -->
                            <div x-data="{ priceType: 'fixed' }">
                                <label class="block text-xs font-bold text-gray-700 mb-2">
                                    {{ __('Pricing Model') }}
                                </label>
                                <select name="price_type" x-model="priceType" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                    <option value="fixed">{{ __('Fixed Price') }}</option>
                                    <option value="quote">{{ __('Price Upon Request') }}</option>
                                </select>

                                <!-- Price input -->
                                <div x-show="priceType === 'fixed'" class="mt-3" x-transition>
                                    <label class="block text-xs font-bold text-gray-700 mb-2">
                                        {{ __('Price (TND)') }}
                                    </label>
                                    <input type="number" name="price" min="0" placeholder="0"
                                        class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                </div>
                            </div>

                            <!-- Service/Product Image -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">
                                    {{ __('Service / Product Image') }}
                                </label>
                                <input type="file" name="image" accept="image/*"
                                    class="w-full px-4 py-2 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900">
                                <p class="text-[10px] text-gray-400 mt-1">📸 PNG, JPG, GIF, WebP • Max 5MB</p>
                            </div>

                            <!-- Description -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2">
                                    {{ __('Description / What is included') }}
                                </label>
                                <textarea name="description" rows="3" placeholder="{{ __('Briefly describe what this service/product includes...') }}"
                                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-xl focus:ring-4 focus:ring-indigo-500/20 focus:border-indigo-500 transition bg-white text-gray-900"></textarea>
                            </div>

                            <!-- Actions -->
                            <div class="flex justify-end gap-2 pt-4 border-t border-gray-100">
                                <button type="button" @click="showAddModal = false" class="px-5 py-2.5 rounded-xl border border-gray-200 hover:bg-gray-50 text-gray-700 font-bold text-xs transition">
                                    {{ __('Cancel') }}
                                </button>
                                <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs transition">
                                    {{ __('Add Card') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    @php
                        $user = Auth::user();
                        $desc = $user->meta_data['service_description'] ?? '';
                        $priceType = $user->meta_data['price_type'] ?? 'quote';
                        $price = $user->meta_data['service_price'] ?? null;
                        $providerType = $user->meta_data['provider_type'] ?? '';
                        
                        $providerTypeLabels = [
                            'freelancer' => ['ar' => 'مستقل / Freelancer', 'color' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                            'bureau' => ['ar' => 'مكتب / Bureau', 'color' => 'bg-sky-50 text-sky-700 border-sky-200'],
                            'societe' => ['ar' => 'شركة / Société', 'color' => 'bg-purple-50 text-purple-700 border-purple-200'],
                        ];
                        $typeData = $providerTypeLabels[$providerType] ?? null;
                    @endphp

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 flex items-center justify-between">
                            <span class="text-xs text-gray-500 font-bold">{{ __('Structure Type:') }}</span>
                            <span class="text-sm font-bold text-gray-800">
                                {{ $typeData ? $typeData['ar'] : __('Not Specified') }}
                            </span>
                        </div>
                        <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 flex items-center justify-between">
                            <span class="text-xs text-gray-500 font-bold">{{ __('Service Pricing:') }}</span>
                            <span class="text-sm font-bold text-gray-800">
                                {{ $priceType === 'fixed' && !empty($price) ? number_format($price, 0) . ' TND' : __('Upon Request') }}
                            </span>
                        </div>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-5 border border-gray-100 space-y-2">
                        <h4 class="text-xs text-gray-500 font-bold uppercase">{{ app()->getLocale() === 'ar' ? 'نبذة عن الخدمات' : __('Service Description') }}</h4>
                        <p class="text-sm text-gray-700 leading-relaxed font-medium whitespace-pre-line">
                            {{ $desc ?: (app()->getLocale() === 'ar' ? 'لم تقم بإضافة وصف لخدماتك بعد. اضغط على تعديل لتحديد تفاصيل نشاطك.' : __('No service description added yet. Click edit above to describe your business.')) }}
                        </p>
                    </div>

                    <!-- Detailed Service Cards in Dashboard -->
                    <div class="space-y-3 pt-2">
                        <h4 class="text-xs text-gray-500 font-bold uppercase">{{ app()->getLocale() === 'ar' ? 'بطاقات الخدمات التفصيلية والأسعار' : __('Detailed Service Cards & Prices') }}</h4>
                        @php
                            $servicesList = $user->meta_data['services'] ?? [];
                        @endphp
                        @if(!empty($servicesList))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($servicesList as $srv)
                            <div class="bg-indigo-50/30 border border-indigo-100 rounded-2xl p-4 flex flex-col justify-between text-right">
                                @if(!empty($srv['image']))
                                <div class="w-full h-24 rounded-lg overflow-hidden mb-2 relative bg-gray-50 border border-gray-100">
                                    <img src="{{ asset($srv['image']) }}" class="w-full h-full object-cover">
                                </div>
                                @endif
                                <h5 class="font-bold text-gray-900 text-xs">{{ $srv['title'] }}</h5>
                                <div class="mt-2 flex items-center justify-between">
                                    <span class="text-[10px] font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-100">
                                        @if(($srv['price_type'] ?? 'fixed') === 'fixed')
                                            {{ number_format($srv['price'] ?? 0, 0) }} TND
                                        @else
                                            {{ __('Price Upon Request') }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                        @else
                        <div class="bg-amber-50/50 border border-dashed border-amber-200 rounded-xl p-5 text-center text-xs text-amber-800">
                            {{ __('No detailed service cards added yet (e.g. Export Contract 150 DT). Add them via the Edit button above.') }}
                        </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-4 pt-4 border-t border-gray-100">
                        <a href="{{ route('user.profile', $user->id) }}" class="px-6 py-3 rounded-xl border border-gray-300 hover:bg-gray-50 text-gray-700 font-bold text-sm flex items-center gap-2 transition">
                            👁 {{ app()->getLocale() === 'ar' ? 'معاينة الملف الشخصي العام' : __('View Public Profile') }}
                        </a>
                        <a href="{{ route('profile.edit') }}" class="px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm flex items-center gap-2 transition">
                            ➕ {{ app()->getLocale() === 'ar' ? 'أضف خدمة جديدة' : __('Add Service') }}
                        </a>
                    </div>
                </div>
            </div>
            @else
            <!-- My Products Grid -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f]">
                    <h2 class="font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        {{ __('My Products') }}
                    </h2>
                    @if(Auth::user()->role !== 'carrier')
                    <a href="{{ route('listings.create') }}" class="bg-white text-[#6A8F3B] px-4 py-1.5 rounded-xl text-xs font-bold hover:shadow-md transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>{{ __('Add New') }}
                    </a>
                    @endif
                </div>
                <div class="p-4">
                    @if($listings->count() > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach($listings as $listing)
                        @php
                            $productImage = null;
                            if($listing->product && $listing->product->media && is_array($listing->product->media) && count($listing->product->media) > 0) { $productImage = $listing->product->media[0]; }
                            elseif($listing->media && is_array($listing->media) && count($listing->media) > 0) { $productImage = $listing->media[0]; }
                        @endphp
                        <div class="group border border-gray-100 rounded-2xl overflow-hidden hover:border-[#6A8F3B]/50 hover:shadow-xl transition-all duration-300 flex flex-col">
                            <div class="relative h-40 bg-gradient-to-br from-[#6A8F3B] to-[#C8A356] overflow-hidden flex-shrink-0">
                                @if($productImage)
                                <img src="{{ Storage::url($productImage) }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy">
                                @else
                                @php
                                    $type = $listing->product?->type ?? $listing->category ?? 'oil';
                                    $variety = $listing->product?->variety ?? $listing->seller?->name ?? 'Zintoop';
                                    $words = preg_split('/\s+/', trim($variety));
                                    $initials = count($words) >= 2 ? mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1) : mb_substr($variety, 0, 2);
                                    $initials = mb_strtoupper($initials);
                                    $bgStyle = ($type === 'olive') 
                                        ? 'background: linear-gradient(135deg, #143618 0%, #2A5C2E 50%, #47824B 100%);' 
                                        : 'background: linear-gradient(135deg, #7A5A1B 0%, #C8A356 50%, #4F6C28 100%);';
                                @endphp
                                <div class="w-full h-full flex flex-col items-center justify-center p-3 relative overflow-hidden" style="{{ $bgStyle }}">
                                    <div class="w-12 h-12 rounded-full bg-white/20 backdrop-blur-md border border-white/40 flex items-center justify-center shadow-lg mb-1">
                                        <span class="text-white text-sm font-black uppercase">{{ $initials }}</span>
                                    </div>
                                    <span class="text-white/90 text-[10px] font-bold px-2 py-0.5 rounded-full bg-black/20 backdrop-blur-sm border border-white/10">
                                        {{ $type === 'olive' ? '🫒 ' . (app()->getLocale() === 'ar' ? 'زيتون' : __('Olives')) : '🫗 ' . (app()->getLocale() === 'ar' ? 'زيت زيتون' : __('Olive Oil')) }}
                                    </span>
                                </div>
                                @endif
                                <div class="absolute top-2 right-2">
                                    @if($listing->status==='active')<span class="bg-green-500 text-white px-2 py-0.5 rounded-full text-xs font-bold shadow">✓ {{ __('Active') }}</span>
                                    @elseif($listing->status==='pending')<span class="bg-amber-500 text-white px-2 py-0.5 rounded-full text-xs font-bold shadow animate-pulse" title="{{ __('This listing is currently under review') }}">⏳ {{ __('Under Review') }} (10 min)</span>
                                    @elseif($listing->status==='sold')<span class="bg-gray-600 text-white px-2 py-0.5 rounded-full text-xs font-bold shadow">✓ {{ __('Sold') }}</span>
                                    @else<span class="bg-red-500 text-white px-2 py-0.5 rounded-full text-xs font-bold shadow">✕ {{ __('Inactive') }}</span>@endif
                                </div>
                                @if($listing->product)<div class="absolute bottom-2 left-2"><span class="bg-white/90 backdrop-blur text-[#6A8F3B] px-2 py-0.5 rounded-lg text-xs font-bold">{{ $listing->product->type==='oil' ? '🫗 '.__('Oil') : '🫒 '.__('Olives') }}</span></div>@endif
                            </div>
                            <div class="p-4 flex flex-col flex-1">
                                <h3 class="font-bold text-gray-900 group-hover:text-[#6A8F3B] transition text-sm mb-1 truncate">{{ $listing->product?->variety ?? __('Product') }}@if($listing->product?->quality)<span class="text-xs text-gray-400 font-normal"> — {{ $listing->product->quality }}</span>@endif</h3>
                                <div class="text-xs text-gray-500 flex items-center gap-1.5 mb-3 flex-wrap">
                                    <span>📍 {{ $listing->governorate ?? 'تونس' }}</span>
                                    @if($listing->is_saniya)
                                        <span>•</span>
                                        <span class="text-emerald-700 font-bold">🌿 {{ app()->getLocale() === 'ar' ? 'سانية للتخضير' : 'Standing Crop' }}</span>
                                        @if($listing->tree_count)
                                            <span class="text-emerald-800 font-semibold">({{ $listing->tree_count }} {{ app()->getLocale() === 'ar' ? 'شجرة' : 'trees' }})</span>
                                        @endif
                                    @endif
                                    @if($listing->quantity)
                                        <span>•</span>
                                        <span>{{ $listing->is_saniya ? (app()->getLocale() === 'ar' ? 'الصابة التقديرية:' : 'Est:') : '' }} {{ $listing->formatted_quantity ?? $listing->quantity }} {{ $listing->quantity_unit_label }}</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between pt-3 border-t border-gray-50 mt-auto">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase">{{ __('Price') }}</span>
                                    <span class="text-sm font-black text-[#C8A356]">{{ $listing->price > 0 ? (number_format($listing->price, 0) . ' ' . ($listing->currency ?? 'TND') . ' / ' . $listing->price_unit_label) : __('Upon Request') }}</span>
                                </div>
                                <div class="flex gap-2 mt-auto">
                                    <a href="{{ route('listings.show', $listing) }}" class="flex-1 text-center bg-[#6A8F3B] text-white px-3 py-2 rounded-xl hover:bg-[#5a7a2f] transition font-bold text-xs">👁 {{ __('View') }}</a>
                                    <a href="{{ route('listings.edit', $listing) }}" class="flex-1 text-center bg-blue-50 text-blue-600 border border-blue-100 px-3 py-2 rounded-xl hover:bg-blue-100 transition font-bold text-xs">✏️ {{ __('Edit') }}</a>
                                    <form action="{{ route('listings.destroy', $listing) }}" method="POST" onsubmit="return confirm('{{ __('Delete this listing?') }}')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-3 py-2 bg-red-50 text-red-600 border border-red-100 rounded-xl hover:bg-red-100 transition font-bold text-xs" title="{{ __('Delete') }}">🗑</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <div class="mt-4">{{ $listings->links() }}</div>
                    @else
                    <div class="text-center py-12">
                        <svg class="w-16 h-16 mx-auto text-gray-200 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                        <h3 class="text-lg font-bold text-gray-500 mb-2">{{ __('No listings yet') }}</h3>
                        <p class="text-gray-400 text-sm mb-5">{{ __('Start by adding your first product!') }}</p>
                        @if(Auth::user()->role !== 'carrier')
                        <a href="{{ route('listings.create') }}" class="inline-flex items-center gap-2 bg-[#6A8F3B] text-white px-6 py-3 rounded-xl font-bold hover:shadow-lg transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>{{ __('Add New Product') }}
                        </a>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
            @endif

        </div>{{-- /max-w container --}}
    </main>

    <!-- RIGHT SIDEBAR -->
    <aside class="hidden xl:flex w-72 flex-shrink-0 flex-col gap-4 p-4 sticky top-[72px] h-[calc(100vh-72px)] overflow-y-auto">

        <!-- Stats -->
        <div class="bg-white rounded-2xl shadow-lg p-4">
            <h3 class="text-xs font-bold text-gray-400 uppercase mb-3">{{ __('Stats') }}</h3>
            <div class="space-y-2">
                @if(Auth::user()->role === 'carrier')
                <div class="flex items-center justify-between bg-blue-50 rounded-xl px-3 py-2.5"><span class="text-xs font-bold text-blue-700">🚚 {{ __('Tasks') }}</span><span class="text-xl font-black text-blue-700">{{ $assignedLoads->total() }}</span></div>
                <div class="flex items-center justify-between bg-amber-50 rounded-xl px-3 py-2.5"><span class="text-xs font-bold text-amber-700">⚡ {{ __('In Transit') }}</span><span class="text-xl font-black text-amber-700">{{ Auth::user()->assignedLoads()->where('status','in_transit')->count() }}</span></div>
                <div class="flex items-center justify-between bg-green-50 rounded-xl px-3 py-2.5"><span class="text-xs font-bold text-green-700">✓ {{ __('Delivered') }}</span><span class="text-xl font-black text-green-700">{{ Auth::user()->assignedLoads()->whereIn('status',['delivered','settled'])->count() }}</span></div>
                @else
                <div class="flex items-center justify-between bg-blue-50 rounded-xl px-3 py-2.5"><span class="text-xs font-bold text-blue-700">📋 {{ __('Total') }}</span><span class="text-xl font-black text-blue-700">{{ $listings->total() }}</span></div>
                <div class="flex items-center justify-between bg-green-50 rounded-xl px-3 py-2.5"><span class="text-xs font-bold text-green-700">✓ {{ __('Active') }}</span><span class="text-xl font-black text-green-700">{{ $activeListings }}</span></div>
                <div class="flex items-center justify-between bg-amber-50 rounded-xl px-3 py-2.5"><span class="text-xs font-bold text-amber-700">⏳ {{ __('Pending') }}</span><span class="text-xl font-black text-amber-700">{{ $pendingListings }}</span></div>
                @endif
                <div class="flex items-center justify-between bg-purple-50 rounded-xl px-3 py-2.5"><span class="text-xs font-bold text-purple-700">👤 {{ __('Profile') }}</span><span class="text-xl font-black text-purple-700">{{ $profileCompletion }}%</span></div>
            </div>
        </div>

        <!-- Messages -->
        <div class="bg-white rounded-2xl shadow-lg p-4" x-data="{unreadCount:0,init(){this.fetchUnread();setInterval(()=>this.fetchUnread(),30000);},async fetchUnread(){try{const r=await fetch('{{ route('messages.unread') }}');const d=await r.json();this.unreadCount=d.count;}catch(e){}}}">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-bold text-gray-400 uppercase">{{ __('Messages') }}</h3>
                <template x-if="unreadCount > 0"><span class="px-2 py-0.5 bg-red-500 text-white text-xs font-bold rounded-full animate-pulse" x-text="unreadCount > 99 ? '99+' : unreadCount"></span></template>
            </div>
            <a href="{{ route('messages.inbox') }}" class="relative w-full flex items-center justify-center gap-2 px-4 py-2.5 bg-gradient-to-r from-emerald-500 to-teal-500 text-white rounded-xl text-sm font-bold hover:shadow-lg transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                {{ __('Open Inbox') }}
                <template x-if="unreadCount > 0"><span class="absolute -top-1.5 -left-1.5 w-5 h-5 bg-red-500 text-white text-xs font-bold rounded-full flex items-center justify-center" x-text="unreadCount > 9 ? '9+' : unreadCount"></span></template>
            </a>
        </div>




        <!-- Tip -->
        <div class="bg-gradient-to-br from-amber-50 to-orange-50 border border-amber-200 rounded-2xl p-4">
            <div class="flex items-start gap-3">
                <div class="bg-amber-500 rounded-full p-1.5 flex-shrink-0"><svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg></div>
                <div><h4 class="font-bold text-gray-900 text-xs mb-1">💡 {{ __('Tip') }}</h4><p class="text-xs text-gray-600 leading-relaxed">{{ __('Add clear photos and detailed descriptions to increase sales!') }}</p></div>
            </div>
        </div>

    </aside>

    </div>{{-- /flex layout --}}


    <!-- ==================== FLOATING EDIT MODALS ==================== -->
    
    <!-- Name Edit Modal -->
    <div x-show="editModal === 'name'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-200"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden transform transition-all"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100">
            <div class="bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        {{ __('Edit Name') }}
                    </h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Your Name') }}</label>
                <input type="text" x-model="formData.name" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-[#6A8F3B] focus:ring-2 focus:ring-[#6A8F3B]/20 outline-none transition" placeholder="{{ __('Enter your name') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('name')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-[#6A8F3B] to-[#5a7a2f] text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Email Edit Modal -->
    <div x-show="editModal === 'email'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        {{ __('Edit Email') }}
                    </h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Email Address') }}</label>
                <input type="email" x-model="formData.email" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition" placeholder="{{ __('Enter your email') }}">
                <p class="text-xs text-gray-500 mt-2">{{ __('You may need to verify your new email address.') }}</p>
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('email')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Phone Edit Modal -->
    <div x-show="editModal === 'phone'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-500 to-teal-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                        </svg>
                        {{ __('Edit Phone') }}
                    </h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Phone Number') }}</label>
                <input type="tel" x-model="formData.phone" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition" placeholder="{{ __('Enter your phone number') }}" dir="ltr">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('phone')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-emerald-500 to-teal-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Farm Name Edit Modal -->
    <div x-show="editModal === 'farm_name'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">🌿 {{ __('Edit Farm Name') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Farm Name') }}</label>
                <input type="text" x-model="formData.farm_name" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none transition" placeholder="{{ __('Enter your farm name') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('farm_name')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Company Name Edit Modal (Carrier) -->
    <div x-show="editModal === 'company_name'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">🏢 {{ __('Edit Company Name') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Company Name') }}</label>
                <input type="text" x-model="formData.company_name" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition" placeholder="{{ __('Enter your company name') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('company_name')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mill Name Edit Modal -->
    <div x-show="editModal === 'mill_name'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-amber-500 to-orange-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">🏭 {{ __('Edit Mill Name') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Mill Name') }}</label>
                <input type="text" x-model="formData.mill_name" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none transition" placeholder="{{ __('Enter your mill name') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('mill_name')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-amber-500 to-orange-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Packer Name Edit Modal -->
    <div x-show="editModal === 'packer_name'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-purple-500 to-violet-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">📦 {{ __('Edit Packer Name') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Packer Name') }}</label>
                <input type="text" x-model="formData.packer_name" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-purple-500 focus:ring-2 focus:ring-purple-500/20 outline-none transition" placeholder="{{ __('Enter your packer name') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('packer_name')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-purple-500 to-violet-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- More Settings Modal (Full Profile Edit) -->
    <div x-show="editModal === 'more'" x-cloak
        x-transition:enter="transition ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm overflow-y-auto">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden my-8">
            <div class="bg-gradient-to-r from-[#6A8F3B] to-[#C8A356] px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        {{ __('Profile Settings') }}
                    </h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>
            <div class="p-6 max-h-[70vh] overflow-y-auto">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                
                <!-- Quick Links Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    <button @click="openEdit('name')" class="flex flex-col items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl transition group">
                        <div class="w-12 h-12 rounded-full bg-[#6A8F3B]/10 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-[#6A8F3B]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-700">{{ __('Name') }}</span>
                    </button>
                    
                    <button @click="openEdit('email')" class="flex flex-col items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl transition group">
                        <div class="w-12 h-12 rounded-full bg-blue-500/10 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-700">{{ __('Email') }}</span>
                    </button>
                    
                    <button @click="openEdit('phone')" class="flex flex-col items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl transition group">
                        <div class="w-12 h-12 rounded-full bg-emerald-500/10 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-700">{{ __('Phone') }}</span>
                    </button>
                    
                    <a href="{{ route('profile.edit') }}#photos" class="flex flex-col items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl transition group">
                        <div class="w-12 h-12 rounded-full bg-amber-500/10 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-700">{{ __('Photos') }}</span>
                    </a>
                    
                    <a href="{{ route('profile.edit') }}" class="flex flex-col items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl transition group">
                        <div class="w-12 h-12 rounded-full bg-purple-500/10 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-700">{{ __('Location') }}</span>
                    </a>
                    
                    <a href="{{ route('password.request') }}" class="flex flex-col items-center gap-3 p-4 bg-gray-50 hover:bg-gray-100 rounded-xl transition group">
                        <div class="w-12 h-12 rounded-full bg-red-500/10 flex items-center justify-center group-hover:scale-110 transition">
                            <svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <span class="text-sm font-medium text-gray-700">{{ __('Password') }}</span>
                    </a>
                </div>
                
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <a href="{{ route('profile.edit') }}" class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        {{ __('Open Full Profile Settings') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Farm Location Edit Modal -->
    <div x-show="editModal === 'farm_location'" x-cloak
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">📍 {{ __('Edit Farm Location') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Farm Location') }}</label>
                <input type="text" x-model="formData.farm_location" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none transition" placeholder="{{ __('e.g., Sfax, Tunisia') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('farm_location')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Olive Type Edit Modal -->
    <div x-show="editModal === 'olive_type'" x-cloak
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">🫒 {{ __('Edit Olive Type') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Olive Type') }}</label>
                <input type="text" x-model="formData.olive_type" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none transition" placeholder="{{ __('e.g., Chemlali') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('olive_type')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tree Number Edit Modal -->
    <div x-show="editModal === 'tree_number'" x-cloak
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-green-500 to-emerald-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">🌳 {{ __('Edit Tree Count') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Number of Trees') }}</label>
                <input type="number" x-model="formData.tree_number" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none transition" placeholder="{{ __('e.g., 500') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('tree_number')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-green-500 to-emerald-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Truck Capacity Edit Modal -->
    <div x-show="editModal === 'camion_capacity'" x-cloak
        x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        class="fixed inset-0 z-[150] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.away="closeEdit()" class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">⚖️ {{ __('Edit Truck Capacity') }}</h3>
                    <button @click="closeEdit()" class="text-white/80 hover:text-white"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg></button>
                </div>
            </div>
            <div class="p-6">
                <div x-show="errorMessage" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" x-text="errorMessage"></div>
                <label class="block text-sm font-medium text-gray-700 mb-2">{{ __('Capacity (Kg)') }}</label>
                <input type="number" x-model="formData.camion_capacity" class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none transition" placeholder="{{ __('e.g., 3000') }}">
                <div class="flex gap-3 mt-6">
                    <button @click="closeEdit()" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 font-semibold rounded-xl hover:bg-gray-200 transition">{{ __('Cancel') }}</button>
                    <button @click="saveField('camion_capacity')" :disabled="saving" class="flex-1 px-4 py-3 bg-gradient-to-r from-blue-500 to-indigo-600 text-white font-semibold rounded-xl hover:shadow-lg transition flex items-center justify-center gap-2">
                        <svg x-show="saving" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        <span x-text="saving ? '{{ __('Saving...') }}' : '{{ __('Save') }}'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    </main>
</div>
@endsection

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Listing;
use App\Models\Product;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Mail\NewListingNotificationMail;
use App\Services\ImageOptimizationService;

/**
 * Listing Controller - متحكم العروض
 * 
 * Manages product listings in the marketplace
 * يدير عروض المنتجات في السوق
 * 
 * @package App\Http\Controllers
 */
class ListingController extends Controller
{
    /**
     * Show the listing creation wizard form
     * عرض نموذج معالج إنشاء العرض
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Use the wizard form (no products needed - using dropdown)
        // استخدام نموذج المعالج (لا حاجة للمنتجات - نستخدم القائمة المنسدلة)
        return view('listings.wizard');
    }

    /**
     * Store a new listing in the database
     * حفظ عرض جديد في قاعدة البيانات
     * 
     * Validates and creates a new product listing with images,
     * location data, and seller information
     * يتحقق من صحة البيانات وينشئ عرض منتج جديد مع الصور
     * والموقع الجغرافي ومعلومات البائع
     * 
     * @param  \Illuminate\Http\Request  $request  البيانات المرسلة من النموذج
     * @return \Illuminate\Http\RedirectResponse  إعادة توجيه إلى لوحة التحكم
     * @throws \Illuminate\Validation\ValidationException  عند وجود خطأ في التحقق
     */
    public function store(Request $request)
    {
        // Log incoming request for debugging
        Log::info('Listing Store Request:', [
            'user_id' => Auth::id(),
            'category' => $request->category,
            'variety' => $request->variety,
            'quality' => $request->quality,
            'has_price' => $request->has('price'),
            'timestamp' => now()->toDateTimeString()
        ]);
        
        try {
            Log::info('🧩 Debug Upload:', [
                'hasFile_images' => $request->hasFile('images'),
                'input_images_type' => gettype($request->input('images')),
                'allFiles' => array_keys($request->allFiles()),
                'image_count' => $request->hasFile('images') ? count($request->file('images')) : 0,
            ]);
            // Validate the request
            $validated = $request->validate([
                'category' => 'required|in:olive,oil',
                'variety' => 'required|string|max:64',
                'quality' => 'nullable|string|max:64',
                'packaging' => 'nullable|string|max:64',
                'seller_id' => 'nullable|exists:users,id',
                'price' => 'nullable|numeric|min:0',
                'currency' => 'nullable|string|max:8',
                'quantity' => 'required|numeric|min:0.001',
                'unit' => 'nullable|string|max:16',
                'min_order' => 'nullable|numeric|min:0|lte:quantity',
                'status' => 'nullable|string',
                'payment_methods' => 'nullable', // Can be array or JSON string
                'delivery_options' => 'nullable', // Can be array or JSON string
                'location_text' => 'nullable|string',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'governorate' => 'required|string|max:64',
                'delegation' => 'nullable|string',
                'estimated_oil_yield' => 'nullable|numeric|min:0|max:100',
                'tree_count' => 'nullable|integer|min:1',
                'sale_mode' => 'nullable|string|max:32',
                'price_mode' => 'nullable|string|in:whole,per_unit',
                'images' => 'required|array|min:1',
                'images.*' => 'required|mimetypes:image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif|mimes:jpeg,jpg,png,webp,avif,heic,heif|max:51200', // Accept any image format/size, will be optimized
            ], [
                'category.required' => match(app()->getLocale()) {
                    'ar' => 'الرجاء اختيار نوع المنتج (زيت أو زيتون).',
                    'fr' => 'Veuillez sélectionner le type de produit (Huile ou Olives).',
                    default => 'Please select product type (Oil or Olives).'
                },
                'variety.required' => match(app()->getLocale()) {
                    'ar' => 'الرجاء اختيار صنف الزيت أو الزيتون (شملالي، شتوي...).',
                    'fr' => 'Veuillez choisir la variété du produit (Chemlali, Chétoui...).',
                    default => 'Please select the product variety (Chemlali, Chetoui...).'
                },
                'quantity.required' => match(app()->getLocale()) {
                    'ar' => 'الرجاء إدخال الكمية المتاحة بشكل صحيح.',
                    'fr' => 'Veuillez entrer la quantité disponible.',
                    default => 'Please enter the available quantity.'
                },
                'quantity.min' => match(app()->getLocale()) {
                    'ar' => 'الكمية يجب أن تكون أكبر من الصفر.',
                    'fr' => 'La quantité doit être supérieure à zéro.',
                    default => 'Quantity must be greater than zero.'
                },
                'governorate.required' => match(app()->getLocale()) {
                    'ar' => 'يرجى تحديد ولاية المحصول أو المعصرة في تونس (منصة الزين مخصصة لمنتجات الزيتون التونسي).',
                    'fr' => 'Veuillez sélectionner le gouvernorat de votre récolte ou huilerie en Tunisie (ZinToop est dédiée à l\'huile d\'olive tunisienne).',
                    default => 'Please specify the governorate of your harvest or mill in Tunisia (ZinToop is dedicated to Tunisian olive products).'
                },
                'price.numeric' => match(app()->getLocale()) {
                    'ar' => 'الرجاء إدخال سعر صالح أو اختيار "السعر عند الطلب".',
                    'fr' => 'Veuillez entrer un prix valide.',
                    default => 'Please enter a valid price.'
                },
                'min_order.lte' => match(app()->getLocale()) {
                    'ar' => 'أدنى كمية للطلب لا يمكن أن تكون أكبر من الكمية الإجمالية للمنتج.',
                    'fr' => 'La commande minimum ne peut pas être supérieure à la quantité totale.',
                    default => 'Minimum order cannot be greater than the total product quantity.'
                },
                'images.required' => match(app()->getLocale()) {
                    'ar' => 'يرجى إرفاق صورة واحدة على الأقل لمنتجك عند إضافة العرض.',
                    'fr' => 'Veuillez joindre au moins une photo pour votre produit.',
                    default => 'Please attach at least one photo for your product.'
                },
                'images.min' => match(app()->getLocale()) {
                    'ar' => 'يرجى إرفاق صورة واحدة على الأقل لمنتجك عند إضافة العرض.',
                    'fr' => 'Veuillez joindre au moins une photo pour votre produit.',
                    default => 'Please attach at least one photo for your product.'
                },
                'images.*.mimetypes' => match(app()->getLocale()) {
                    'ar' => 'الملف المرفق غير صالح، يرجى إرفاق صور بصيغة JPG أو PNG أو WEBP.',
                    'fr' => 'Format d\'image non valide (JPG, PNG ou WEBP acceptés).',
                    default => 'Invalid image format (JPG, PNG, or WEBP accepted).'
                },
                'images.*.mimes' => match(app()->getLocale()) {
                    'ar' => 'الملف المرفق غير صالح، يرجى إرفاق صور بصيغة JPG أو PNG أو WEBP.',
                    'fr' => 'Format d\'image non valide (JPG, PNG ou WEBP acceptés).',
                    default => 'Invalid image format (JPG, PNG, or WEBP accepted).'
                },
            ]);

            // Set seller_id to authenticated user if not provided
            $validated['seller_id'] = $validated['seller_id'] ?? Auth::id();
            
            // Handle price if null (means upon request)
            $validated['price'] = $validated['price'] ?? 0;

            // Handle saniya defaults
            if (($validated['sale_mode'] ?? null) === 'saniya') {
                if (empty($validated['price_mode'])) {
                    $validated['price_mode'] = 'whole';
                }
                if (($validated['unit'] ?? '') === 'سانية' || ($validated['unit'] ?? '') === 'saniya' || empty($validated['unit'])) {
                    $validated['unit'] = 'ton';
                }
            }
            
            // Find or create product based on variety, category, and quality
            $product = Product::firstOrCreate(
                [
                    'variety' => $validated['variety'],
                    'type' => $validated['category'],
                    'seller_id' => $validated['seller_id'],
                    'quality' => $validated['quality'] ?? null
                ],
                [
                    'price' => $validated['price'],
                    'stock' => $validated['quantity'],
                    'description' => $validated['variety'] . ' - ' . ($validated['category'] === 'olive' ? __('Olives') : __('Olive Oil'))
                ]
            );
            
            Log::info('Product Found/Created:', [
                'product_id' => $product->id,
                'variety' => $product->variety,
                'type' => $product->type
            ]);
            
            // Set status to pending (under 10-minute review) for non-admins; admins can create immediately active listings
            if (Auth::user()?->role === 'admin') {
                $validated['status'] = $validated['status'] ?? 'active';
            } else {
                $validated['status'] = 'pending';
            }
            
            // Add product_id to validated data
            $validated['product_id'] = $product->id;
            
            // Remove variety, quality, and category from listing data (stored in product)
            unset($validated['variety'], $validated['quality'], $validated['category']);
            
            // Handle JSON strings for arrays
            if (isset($validated['payment_methods']) && is_string($validated['payment_methods'])) {
                $validated['payment_methods'] = json_decode($validated['payment_methods'], true);
            }
            if (isset($validated['delivery_options']) && is_string($validated['delivery_options'])) {
                $validated['delivery_options'] = json_decode($validated['delivery_options'], true);
            }

            // Update user phone number if provided
            if ($request->filled('contact_phone')) {
                $user = Auth::user();
                if ($user->phone !== $request->input('contact_phone')) {
                    $user->phone = $request->input('contact_phone');
                    $user->save();
                }
            }

            // Create a dedicated address record for this specific listing/orchard
            $user = Auth::user();
            $safeGov = $validated['governorate'] ?? ($request->governorate ?: 'صفاقس');
            $addressLabel = $request->location_text 
                ?: (($validated['sale_mode'] ?? null) === 'saniya' 
                    ? ('سانية ' . ($validated['variety'] ?? 'زيتون')) 
                    : ('موقع ' . ($validated['variety'] ?? 'المنتج')));

            $address = $user->addresses()->create([
                'governorate' => $safeGov,
                'delegation' => $request->delegation,
                'lat' => $request->latitude,
                'lng' => $request->longitude,
                'label' => $addressLabel,
            ]);
            Log::info('Listing Dedicated Address Created:', ['address_id' => $address->id, 'governorate' => $safeGov]);

            // If user has no farm_location or personal location set on profile, set it as default
            if (empty($user->farm_location)) {
                $user->farm_location = $safeGov;
                $user->save();
            }

            $validated['address_id'] = $address->id;

            // Remove location fields from listing data (they're stored in addresses table)
            unset($validated['location_text'], $validated['latitude'], $validated['longitude'], 
                  $validated['governorate'], $validated['delegation']);

            // Create the listing
            $listing = Listing::create($validated);
            
            // Handle image uploads: store raw immediately for fast response,
            // then optimize to WebP in background after redirect
            if ($request->hasFile('images')) {
                $rawPaths = [];
                foreach ($request->file('images') as $image) {
                    // Store raw (fast: just moves temp file to disk)
                    $rawPath = $image->store('listings/' . $listing->id . '/raw', 'public');
                    $rawPaths[] = $rawPath;
                }
                // Save raw paths immediately so listing is viewable right away
                $listing->update(['media' => $rawPaths]);

                // Optimize to WebP after response is sent (non-blocking)
                $listingId = $listing->id;
                dispatch(function () use ($rawPaths, $listingId) {
                    try {
                        $imageOptimizer = new \App\Services\ImageOptimizationService();
                        $optimizedPaths = [];
                        foreach ($rawPaths as $rawPath) {
                            $fullRaw = storage_path('app/public/' . $rawPath);
                            if (!file_exists($fullRaw)) continue;
                            // Create a fake UploadedFile from the stored raw file
                            $file = new \Illuminate\Http\UploadedFile(
                                $fullRaw,
                                basename($rawPath),
                                mime_content_type($fullRaw),
                                null,
                                true // test mode
                            );
                            $optimized = $imageOptimizer->optimizeListingImage($file, (string)$listingId);
                            $optimizedPaths[] = $optimized;
                            // Delete raw file after optimization
                            @unlink($fullRaw);
                        }
                        // Update listing with optimized WebP paths
                        \App\Models\Listing::find($listingId)?->update(['media' => $optimizedPaths]);
                        \Illuminate\Support\Facades\Log::info('✅ Images optimized afterResponse', [
                            'listing_id' => $listingId,
                            'count' => count($optimizedPaths)
                        ]);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Image optimization failed', [
                            'listing_id' => $listingId,
                            'error' => $e->getMessage()
                        ]);
                    }
                })->afterResponse();

                Log::info('Images stored raw, optimization queued afterResponse', [
                    'listing_id' => $listing->id,
                    'count' => count($rawPaths)
                ]);
            }
            
            Log::info('✅ Listing Created Successfully:', [
                'id' => $listing->id,
                'product_id' => $listing->product_id,
                'seller_id' => $listing->seller_id,
                'price' => $listing->price,
                'quantity' => $listing->quantity,
                'unit' => $listing->unit,
                'status' => $listing->status
            ]);

            // Dispatch notifications & background jobs asynchronously after response
            dispatch(function () use ($listing) {
                try {
                    $isPending = ($listing->status === 'pending');
                    $seller = $listing->seller;

                    // 1. Email notifications
                    if ($seller && $seller->email) {
                        if ($isPending) {
                            \Illuminate\Support\Facades\Mail::to($seller->email)->send(new \App\Mail\ListingUnderReviewMail($listing));
                        } else {
                            \Illuminate\Support\Facades\Mail::to($seller->email)->send(new \App\Mail\ListingCreatedMail($listing));
                        }
                    }

                    // Admin notification
                    \Illuminate\Support\Facades\Mail::to('zinehamdi8@gmail.com')->send(new \App\Mail\NewListingNotificationMail($listing));

                    // Pro members receive an email alert when a new marketplace listing is posted.
                    \App\Models\User::whereHas('proMembershipRequests', function ($query) {
                        $query->where('status', 'approved')->where('expires_at', '>', now());
                    })->whereNotNull('email')->each(function ($member) use ($listing) {
                        \Illuminate\Support\Facades\Mail::raw(
                            'A new listing is available on ZinToop: ' . ($listing->product?->variety ?? 'Olive product') . "\n" . route('listings.show', $listing),
                            fn ($message) => $message->to($member->email)->subject('New ZinToop listing')
                        );
                    });

                    // 2. In-platform system chat message & delayed auto-approval job if pending
                    if ($isPending && $seller) {
                        $admin = \App\Models\User::where('role', 'admin')->first() ?? \App\Models\User::find(1);
                        if ($admin) {
                            $thread = \App\Services\Chat::ensureThread('direct_message', 0, [$admin->id, $seller->id]);
                            $locale = $seller->locale ?? app()->getLocale();
                            $variety = $listing->product?->variety ?? ($locale === 'fr' ? 'Huile d\'olive' : 'زيت زيتون');
                            $reviewText = match ($locale) {
                                'fr' => "⏳ **Annonce en cours de révision** : Votre annonce pour **{$variety}** a bien été reçue. Notre équipe effectue une vérification rapide (10 minutes). Dès validation, elle sera publiée automatiquement et vous recevrez un message de confirmation.",
                                'en' => "⏳ **Listing Under Review**: Your listing for **{$variety}** has been received. Our team performs a quick 10-minute review. Once approved, it will be published and you will be notified.",
                                default => "⏳ **عرضك قيد المراجعة** : تم استلام عرضك لـ **{$variety}** بنجاح. يخضع العرض لمراجعة سريعة (10 دقائق) لضمان جودة المحتوى، وسيتم نشره للعموم تلقائياً وسنوافيك بإشعار القبول فور اكتمال المراجعة.",
                            };

                            \App\Models\Message::create([
                                'thread_id' => $thread->id,
                                'sender_id' => $admin->id,
                                'body' => $reviewText,
                                'attachments' => [
                                    'is_system' => true,
                                    'type' => 'listing_under_review',
                                    'listing_id' => $listing->id,
                                ],
                                'is_flagged' => false,
                                'is_deleted' => false,
                            ]);
                        }

                        // Schedule auto-approval after 10 minutes
                        \App\Jobs\AutoApproveListingJob::dispatch($listing->id)->delay(now()->addMinutes(10));
                    }
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error('Failed to dispatch listing notifications: ' . $e->getMessage());
                }
            })->afterResponse();

            $successMsg = ($listing->status === 'pending')
                ? __('Your listing has been submitted and is currently under review. It will be published automatically within 10 minutes! ⏳')
                : __('Listing published successfully! 🎉');

            // Response for AJAX/XHR requests (Wizard)
            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'redirect' => route('dashboard', ['locale' => app()->getLocale()]),
                    'message' => $successMsg,
                    'listing_id' => $listing->id,
                ], 200);
            }

            // Redirect to dashboard with success message
            return Redirect::route('dashboard')->with('success', $successMsg)->with('new_listing_id', $listing->id);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('❌ Validation Error:', [
                'errors' => $e->errors(),
                'user_id' => Auth::id()
            ]);

            $firstError = collect($e->errors())->flatten()->first() ?? __('Please ensure all required fields are filled.');

            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $firstError,
                    'errors' => $e->errors(),
                ], 422);
            }

            return Redirect::back()->withErrors($e->errors())->withInput()->with('error', $firstError);
            
        } catch (\Exception $e) {
            Log::error('❌ Listing Creation Error:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => Auth::id()
            ]);

            $errorMsg = __('An error occurred while publishing the listing. Please try again.');

            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMsg,
                    'error' => config('app.debug') ? $e->getMessage() : null,
                ], 500);
            }

            return Redirect::back()->withInput()->with('error', $errorMsg);
        }
    }

    /**
     * Display the specified listing
     * عرض تفاصيل العرض المحدد
     * 
     * @param  \App\Models\Listing  $listing  العرض المطلوب عرضه
     * @return \Illuminate\View\View
     */
    public function show(Listing $listing)
    {
        // If listing is not active, only seller and admin can view it
        if ($listing->status !== 'active') {
            $user = Auth::user();
            $canView = $user && ($user->id === $listing->seller_id || $user->role === 'admin');
            if (!$canView) {
                abort(404);
            }
        }

        // Load relationships
        // تحميل العلاقات
        $listing->load(['product', 'address', 'seller.addresses']);
        
        return view('listings.show', compact('listing'));
    }

    /**
     * Show the form for editing the specified listing
     * عرض نموذج تعديل العرض المحدد
     * 
     * @param  \App\Models\Listing  $listing  العرض المراد تعديله
     * @return \Illuminate\View\View
     * @throws \Illuminate\Auth\Access\AuthorizationException  إذا لم يكن المستخدم مالك العرض
     */
    public function edit(Listing $listing)
    {
        // Check if user owns this listing
        // التحقق من أن المستخدم يملك هذا العرض
        if ($listing->seller_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $listing->load(['product', 'address', 'seller.addresses']);
        $products = Product::latest()->get(['id', 'variety', 'quality', 'price']);
        
        return view('listings.edit', compact('listing', 'products'));
    }

    /**
     * Update the specified listing in storage
     * تحديث العرض المحدد في قاعدة البيانات
     * 
     * @param  \Illuminate\Http\Request  $request  البيانات المحدثة
     * @param  \App\Models\Listing  $listing  العرض المراد تحديثه
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException  إذا لم يكن المستخدم مالك العرض
     */
    public function update(Request $request, Listing $listing)
    {
        // Check if user owns this listing
        if ($listing->seller_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

            // Validate the request
            $validated = $request->validate([
                'category' => 'required|string|in:oil,olive',
                'variety' => 'required|string|max:255',
                'quality' => 'nullable|string|max:255',
                'quantity' => 'required|numeric|min:0',
                'unit' => 'required|string|in:kg,ton,tonne,liter,bottle,can,barrel,piece,سانية,saniya',
                'price' => 'required|numeric|min:0',
                'min_order' => 'nullable|numeric|min:0|lte:quantity',
                'status' => 'nullable|string',
                'packaging' => 'nullable|string|max:255',
                'sale_mode' => 'nullable|string|max:32',
                'tree_count' => 'nullable|integer|min:0',
                'price_mode' => 'nullable|string|in:whole,per_unit',
                'payment_methods' => 'nullable|array',
                'delivery_options' => 'nullable|array',
                'location_text' => 'nullable|string|max:255',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'governorate' => 'nullable|string|max:255',
                'delegation' => 'nullable|string|max:255',
                'images.*' => 'nullable|image|max:10240', // 10MB max per image
            ], [
                'min_order.lte' => app()->getLocale() === 'ar' 
                    ? 'أدنى كمية للطلب لا يمكن أن تكون أكبر من الكمية الإجمالية للمنتج.' 
                    : (app()->getLocale() === 'fr' ? 'La commande minimum ne peut pas être supérieure à la quantité totale.' : 'Minimum order cannot be greater than the total product quantity.'),
            ]);

            // Normalize saniya units
            $saleMode = $validated['sale_mode'] ?? $listing->sale_mode;
            $unit = $validated['unit'];
            if ($saleMode === 'saniya' && ($unit === 'سانية' || $unit === 'saniya' || empty($unit))) {
                $unit = 'ton';
            }

            // Find or create the product associated with this listing/seller
            $product = Product::updateOrCreate(
                [
                    'variety' => $validated['variety'],
                    'type' => $validated['category'],
                    'seller_id' => $listing->seller_id,
                    'quality' => $validated['quality'] ?? null
                ],
                [
                    'price' => $validated['price'],
                    'stock' => $validated['quantity'],
                    'description' => $validated['variety'] . ' - ' . ($validated['category'] === 'olive' ? __('Olives') : __('Olive Oil'))
                ]
            );

            // Update basic listing fields
            $listingData = [
                'product_id' => $product->id,
                'price' => $validated['price'],
                'quantity' => $validated['quantity'],
                'unit' => $unit,
                'packaging' => $validated['packaging'] ?? $listing->packaging,
                'sale_mode' => $saleMode,
                'tree_count' => $validated['tree_count'] ?? $listing->tree_count,
                'price_mode' => $validated['price_mode'] ?? $listing->price_mode,
                'min_order' => $validated['min_order'] ?? 0,
                'status' => $validated['status'] ?? 'active',
                'payment_methods' => $validated['payment_methods'] ?? [],
                'delivery_options' => $validated['delivery_options'] ?? [],
            ];
            
            $listing->update($listingData);

        // Create or update the specific address for this listing
        if ($request->filled('governorate') || ($request->has('latitude') && $request->has('longitude') && $request->latitude && $request->longitude)) {
            $user = Auth::user();
            $safeGov = $request->governorate ?: ($listing->address?->governorate ?? 'صفاقس');
            $addressLabel = $request->location_text ?? ('موقع ' . ($validated['variety'] ?? 'المنتج'));

            if ($listing->address_id && $listing->address) {
                // Update this listing's dedicated address without touching seller's other addresses
                $listing->address->update([
                    'lat' => $request->latitude,
                    'lng' => $request->longitude,
                    'governorate' => $safeGov,
                    'delegation' => $request->delegation,
                    'label' => $addressLabel,
                ]);
            } else {
                // Listing didn't have an address yet, create one
                $address = $user->addresses()->create([
                    'lat' => $request->latitude,
                    'lng' => $request->longitude,
                    'governorate' => $safeGov,
                    'delegation' => $request->delegation,
                    'label' => $addressLabel,
                ]);
                $listing->update(['address_id' => $address->id]);
            }
        }

        // Handle media management (retaining existing & adding new)
        $existingMedia = is_array($listing->media) ? $listing->media : [];
        $keepMedia = $request->input('keep_media', null);
        
        $finalMedia = [];
        if (is_array($keepMedia)) {
            $finalMedia = array_values(array_intersect($existingMedia, $keepMedia));
        } elseif ($request->has('keep_media_specified')) {
            $finalMedia = [];
        } else {
            $finalMedia = $request->hasFile('images') ? [] : $existingMedia;
        }

        if ($request->hasFile('images')) {
            $imageOptimizer = new ImageOptimizationService();
            foreach ($request->file('images') as $image) {
                $path = $imageOptimizer->optimizeListingImage($image, (string)$listing->id);
                $finalMedia[] = $path;
            }
        }

        $listing->update(['media' => array_values($finalMedia)]);

        // Bust homepage cache
        \Illuminate\Support\Facades\Cache::forget('home_featured_listings');

        // Redirect to dashboard with success message
        return Redirect::route('dashboard')->with('success', __('Listing updated successfully!'));
    }

    /**
     * Quick Upload Media directly from listing card
     */
    public function quickUploadMedia(Request $request, Listing $listing)
    {
        if ($listing->seller_id !== Auth::id() && (!Auth::user() || Auth::user()->role !== 'admin')) {
            return response()->json(['error' => 'Unauthorized action.'], 403);
        }

        $request->validate([
            'image' => 'required|image|max:10240',
        ]);

        $imageOptimizer = new ImageOptimizationService();
        $path = $imageOptimizer->optimizeListingImage($request->file('image'), (string)$listing->id);

        $currentMedia = is_array($listing->media) ? $listing->media : [];
        $currentMedia[] = $path;

        $listing->update(['media' => array_values($currentMedia)]);
        \Illuminate\Support\Facades\Cache::forget('home_featured_listings');

        return response()->json([
            'success' => true,
            'message' => __('Image uploaded successfully!'),
            'media' => $listing->media,
            'image_url' => \Illuminate\Support\Facades\Storage::disk('public')->url($path),
        ]);
    }

    /**
     * Remove the specified listing from storage
     * حذف العرض المحدد من قاعدة البيانات
     * 
     * @param  \App\Models\Listing  $listing  العرض المراد حذفه
     * @return \Illuminate\Http\RedirectResponse
     * @throws \Illuminate\Auth\Access\AuthorizationException  إذا لم يكن المستخدم مالك العرض
     */
    public function destroy(Listing $listing)
    {
        // Check if user owns this listing
        // التحقق من أن المستخدم يملك هذا العرض
        if ($listing->seller_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $listing->delete();

        return Redirect::route('dashboard')->with('success', __('Listing deleted successfully!'));
    }
}

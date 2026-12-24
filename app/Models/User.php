<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;
use App\Helpers\Obfuscator;


class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasPushSubscriptions;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'facebook_id',
        'meta_data',
        'name',
        'email',
        'password',
        'phone',
        'role',
        'cover_photos',
        'profile_picture',
        'show_contact_info',
        'show_address',
        'interest',
        'lab_analyses',
        'is_verified',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_verified' => 'boolean',
        'cover_photos' => 'array',
        'show_contact_info' => 'boolean',
        'show_address' => 'boolean',
        'meta_data' => 'array',
        'lab_analyses' => 'array',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'display_name',
    ];

    /**
     * Get the preferred display/business name for this user (mill name, packer unit name, company name, farm name, or personal name).
     */
    public function getDisplayNameAttribute(): string
    {
        // Role-specific business name priority
        if ($this->role === 'mill' && !empty(trim((string)$this->mill_name))) {
            return trim((string)$this->mill_name);
        }
        if ($this->role === 'packer' && !empty(trim((string)$this->packer_name))) {
            return trim((string)$this->packer_name);
        }
        if ($this->role === 'farmer' && !empty(trim((string)$this->farm_name))) {
            return trim((string)$this->farm_name);
        }

        // Secondary fallback for any filled business/unit/mill/farm name
        if (!empty(trim((string)$this->mill_name))) {
            return trim((string)$this->mill_name);
        }
        if (!empty(trim((string)$this->packer_name))) {
            return trim((string)$this->packer_name);
        }
        if (!empty(trim((string)$this->company_name))) {
            return trim((string)$this->company_name);
        }
        if (!empty(trim((string)$this->farm_name))) {
            return trim((string)$this->farm_name);
        }

        return (string)($this->name ?? '');
    }

    /**
     * Get the user's addresses.
     */
    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    /**
     * Get the user's products (as seller).
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'seller_id');
    }

    /**
     * Get the user's listings (as seller).
     */
    public function listings()
    {
        return $this->hasMany(Listing::class, 'seller_id');
    }

    public function proMembershipRequests()
    {
        return $this->hasMany(ProMembershipRequest::class);
    }

    public function hasActiveProMembership(): bool
    {
        return $this->proMembershipRequests()->where('status', 'approved')->where('expires_at', '>', now())->exists();
    }

    /**
     * Get the loads assigned to this user (as carrier).
     */
    public function assignedLoads()
    {
        return $this->hasMany(Load::class, 'carrier_id');
    }

    /**
     * Get users that this user follows
     * الحصول على المستخدمين الذين يتابعهم هذا المستخدم
     */
    public function following()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'following_id')
                    ->withTimestamps();
    }

    /**
     * Get users that follow this user
     * الحصول على المتابعين لهذا المستخدم
     */
    public function followers()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'following_id', 'follower_id')
                    ->withTimestamps();
    }

    /**
     * Get users that this user likes
     * الحصول على المستخدمين الذين أعجب بهم هذا المستخدم
     */
    public function likedUsers()
    {
        return $this->belongsToMany(User::class, 'user_likes', 'liker_id', 'liked_id')
                    ->withTimestamps();
    }

    /**
     * Get users that like this user
     * الحصول على المستخدمين الذين أعجبوا بهذا المستخدم
     */
    public function likers()
    {
        return $this->belongsToMany(User::class, 'user_likes', 'liked_id', 'liker_id')
                    ->withTimestamps();
    }

    /**
     * Check if this user is following another user
     */
    public function isFollowing(User $user): bool
    {
        return $this->following()->where('following_id', $user->id)->exists();
    }

    /**
     * Check if this user likes another user
     */
    public function hasLiked(User $user): bool
    {
        return $this->likedUsers()->where('liked_id', $user->id)->exists();
    }

    /**
     * Get followers count
     */
    public function getFollowersCountAttribute(): int
    {
        return $this->followers()->count();
    }

    /**
     * Get likes count
     */
    public function getLikesCountAttribute(): int
    {
        return $this->likers()->count();
    }

    /**
     * Get the user's tanks (inventories).
     */
    public function tanks()
    {
        return $this->hasMany(Tank::class);
    }

    /**
     * Override toArray to transliterate Arabic content to Latin for EN/FR locales
     * when the model is converted to array/JSON (for APIs and Vue/Alpine frontends).
     */
    public function toArray()
    {
        $array = parent::toArray();
        
        if (app()->getLocale() !== 'ar' && class_exists(\App\Helpers\TextHelper::class)) {
            if (!empty($array['name'])) {
                $array['name'] = \App\Helpers\TextHelper::localizeArabicString($array['name']);
            }
            if (!empty($array['display_name'])) {
                $array['display_name'] = \App\Helpers\TextHelper::localizeArabicString($array['display_name']);
            }
            if (!empty($array['mill_name'])) {
                $array['mill_name'] = \App\Helpers\TextHelper::localizeArabicString($array['mill_name']);
            }
            if (!empty($array['packer_name'])) {
                $array['packer_name'] = \App\Helpers\TextHelper::localizeArabicString($array['packer_name']);
            }
            if (!empty($array['farm_name'])) {
                $array['farm_name'] = \App\Helpers\TextHelper::localizeArabicString($array['farm_name']);
            }
            if (!empty($array['company_name'])) {
                $array['company_name'] = \App\Helpers\TextHelper::localizeArabicString($array['company_name']);
            }
            if (!empty($array['farm_location'])) {
                $array['farm_location'] = \App\Helpers\TextHelper::localizeArabicString($array['farm_location']);
            }
            if (!empty($array['location'])) {
                $array['location'] = \App\Helpers\TextHelper::localizeArabicString($array['location']);
            }
            if (!empty($array['bio'])) {
                $array['bio'] = \App\Helpers\TextHelper::localizeArabicString($array['bio']);
            }
            if (isset($array['meta_data']['service_description']) && !empty($array['meta_data']['service_description'])) {
                $array['meta_data']['service_description'] = \App\Helpers\TextHelper::localizeArabicString($array['meta_data']['service_description']);
            }
        }
        
        return $array;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // URL Obfuscation (Hashids)
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Return the obfuscated Hashid as the route key instead of the raw numeric ID.
     * This means route('user.profile', $user) generates /ar/user/k9XqL instead of /ar/user/42.
     */
    public function getRouteKey(): mixed
    {
        return Obfuscator::encode($this->id, 'user');
    }

    /**
     * Resolve the model from the route binding value.
     * Supports both:
     *   - New Hashid URLs: /ar/user/k9XqL
     *   - Legacy numeric URLs: /ar/user/42  (backward compat — returns HTTP 200)
     */
    public function resolveRouteBinding($value, $field = null): ?static
    {
        if (is_numeric($value)) {
            // Legacy numeric ID — backward compatible
            return $this->where('id', (int) $value)->firstOrFail();
        }

        $id = Obfuscator::decode((string) $value, 'user');
        if ($id === null) {
            abort(404);
        }

        return $this->where('id', $id)->firstOrFail();
    }

    /**
     * Convenience accessor: $user->hashid returns the encoded URL segment.
     */
    public function getHashidAttribute(): string
    {
        return Obfuscator::encode($this->id, 'user');
    }
}

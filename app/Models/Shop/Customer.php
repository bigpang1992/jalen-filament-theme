<?php

namespace App\Models\Shop;

use App\Models\Address;
use App\Models\Comment;
use App\Models\Forum\ForumProfile;
use App\Support\Shop\CustomerEmailVerification;
use Database\Factories\Shop\CustomerFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;
use Laravel\Sanctum\HasApiTokens;

class Customer extends Model implements AuthenticatableContract, MustVerifyEmail
{
    /** @use HasFactory<CustomerFactory> */
    use Authenticatable;

    use Billable;
    use HasApiTokens;
    use HasFactory;
    use MustVerifyEmailTrait;
    use SoftDeletes;

    protected $table = 'customers';

    protected $fillable = [
        'name',
        'email',
        'password',
        'photo',
        'phone',
        'birthday',
        'points',
        'growth_points',
        'total_spent',
        'invite_code',
        'parent_id',
        'is_distributor',
        'dist_agent_level_id',
        'balance',
        'customer_group_id',
        'level_expires_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'birthday' => 'date',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'points' => 'integer',
        'growth_points' => 'integer',
        'total_spent' => 'float',
        'balance' => 'float',
        'is_distributor' => 'boolean',
        'dist_agent_level_id' => 'integer',
        'level_expires_at' => 'datetime',
        'trial_ends_at' => 'datetime',
    ];

    public function sendEmailVerificationNotification(): void
    {
        CustomerEmailVerification::send($this);
    }

    /** @return HasOne<ForumProfile, $this> */
    public function forumProfile(): HasOne
    {
        return $this->hasOne(ForumProfile::class, 'customer_id');
    }

    /** @return HasOne<ShopWalletAccount, $this> */
    public function walletAccount(): HasOne
    {
        return $this->hasOne(ShopWalletAccount::class, 'customer_id');
    }

    public function walletDebt(): float
    {
        if ($this->relationLoaded('walletAccount')) {
            return round((float) ($this->walletAccount->wallet_debt ?? 0), 2);
        }

        return round((float) ($this->walletAccount()->value('wallet_debt') ?? 0), 2);
    }

    /** @return HasMany<ShopWalletLog, $this> */
    public function walletLogs(): HasMany
    {
        return $this->hasMany(ShopWalletLog::class, 'customer_id');
    }

    /** @return HasMany<CustomerSocialAccount, $this> */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(CustomerSocialAccount::class, 'customer_id');
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            if (filled($customer->password) && blank($customer->invite_code)) {
                $customer->invite_code = self::freshInviteCode();
            }
        });
    }

    public static function freshInviteCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (self::query()->where('invite_code', $code)->exists());

        return $code;
    }

    public function isMember(): bool
    {
        return filled($this->password);
    }

    /** @return MorphToMany<Address, $this> */
    public function addresses(): MorphToMany
    {
        return $this->morphToMany(Address::class, 'addressable');
    }

    /** @return HasMany<ShopAddress, $this> */
    public function shopAddresses(): HasMany
    {
        return $this->hasMany(ShopAddress::class, 'customer_id');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /** @return HasManyThrough<Payment, Order, $this> */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, Order::class, 'customer_id');
    }

    /** @return HasMany<ShopFavorite, $this> */
    public function favorites(): HasMany
    {
        return $this->hasMany(ShopFavorite::class, 'customer_id');
    }

    /** @return HasMany<ShopPointLog, $this> */
    public function pointLogs(): HasMany
    {
        return $this->hasMany(ShopPointLog::class, 'customer_id');
    }

    /** @return BelongsTo<ShopCustomerGroup, $this> */
    public function customerGroup(): BelongsTo
    {
        return $this->belongsTo(ShopCustomerGroup::class, 'customer_group_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Customer, $this> */
    public function invitees(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return BelongsTo<\App\Models\Distribution\DistAgentLevel, $this> */
    public function agentLevel(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Distribution\DistAgentLevel::class, 'dist_agent_level_id');
    }

    /** @return HasOne<\App\Models\Distribution\DistAccount, $this> */
    public function distAccount(): HasOne
    {
        return $this->hasOne(\App\Models\Distribution\DistAccount::class, 'customer_id');
    }

    /** @return HasOne<\App\Models\Distribution\DistMemberStat, $this> */
    public function distStat(): HasOne
    {
        return $this->hasOne(\App\Models\Distribution\DistMemberStat::class, 'customer_id');
    }
}

<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\RoleEnum;
use App\Exceptions\LastAdminException;
use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, CrudTrait;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'user_image_url',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === RoleEnum::ADMIN->value;
    }

    public function isEditor(): bool
    {
        return $this->role === RoleEnum::EDITOR->value;
    }

    /**
     * True when this user is the only administrator left.
     */
    public function isLastAdmin(): bool
    {
        return $this->getOriginal('role') === RoleEnum::ADMIN->value
            && static::where('role', RoleEnum::ADMIN->value)->count() <= 1;
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->isAdmin() || $this->isEditor();
    }

    /**
     * Public URL of the profile image, or null when the user has none.
     */
    public function getUserImageAttribute(): ?string
    {
        return $this->user_image_url
            ? Storage::disk('public')->url($this->user_image_url)
            : null;
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    protected static function booted(): void
    {
        // The site must always keep at least one administrator, whatever
        // screen or code path tries to delete or demote them.
        static::deleting(function (User $user) {
            if ($user->isLastAdmin()) {
                throw new LastAdminException();
            }
        });

        static::updating(function (User $user) {
            if ($user->isDirty('role') && $user->role !== RoleEnum::ADMIN->value && $user->isLastAdmin()) {
                throw new LastAdminException();
            }
        });

        // Clean up what the database does not remove by itself.
        static::deleted(function (User $user) {
            $user->tokens()->delete();

            if ($user->user_image_url) {
                Storage::disk('public')->delete($user->user_image_url);
            }
        });
    }
}

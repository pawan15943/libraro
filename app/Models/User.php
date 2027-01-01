<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    use HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = []; 

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'two_factor_secret' => 'encrypted',
        'two_factor_recovery_codes' => 'array',
        'two_factor_confirmed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        // a new password also ends every "Keep me signed in"
        static::updating(function (self $user) {
            if ($user->isDirty('password')) {
                $user->setRememberToken(\Illuminate\Support\Str::random(60));
            }
        });
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && ! empty($this->two_factor_secret);
    }

    public function clearTwoFactor(): void
    {
        $this->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null]);
        $this->setRememberToken(\Illuminate\Support\Str::random(60));
        $this->save();
    }

    /** Changes with the password and the 2-step setting; sessions holding an older one are signed out. */
    public function loginStamp(): string
    {
        return hash_hmac('sha256', $this->id . '|' . $this->password . '|' . optional($this->two_factor_confirmed_at)->timestamp, (string) config('app.key'));
    }

    public function isAdmin()
    {
        // Example logic to check if the user has a specific role or permission
        return $this->hasRole('Super Admin') ;
    }
}

<?php

namespace App\Models;

use App\Services\Phone;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

class User extends Authenticatable implements PasskeyUser
{
    use HasApiTokens, HasFactory, PasskeyAuthenticatable;

    public const WORKER = 'worker';

    public const EMPLOYER = 'employer';

    public const STAFF = 'staff';

    protected $fillable = ['username', 'phone', 'password', 'role', 'staff_role', 'status', 'contact_name', 'contact_phone', 'consented_at', 'last_login_at'];

    protected $hidden = ['password', 'recovery_code', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'recovery_code' => 'hashed',
            'consented_at' => 'datetime',
            'last_login_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password_must_change' => 'boolean',
        ];
    }

    /** Find an account by username or mobile number, as typed on the login form. */
    public static function findByLogin(string $login): ?self
    {
        $login = trim($login);
        if ($login === '') {
            return null;
        }
        $phone = Phone::normalize($login);
        if ($phone && preg_match('/^[\d\s+()-]+$/', $login)) {
            return static::where('phone', $phone)->first();
        }

        return static::where('username', mb_strtolower($login))->first();
    }

    /** The name a phone shows when it asks which account to log in to. */
    public function getPasskeyUsername(): string
    {
        return $this->username ?? $this->phone ?? 'Obreros';
    }

    public function getPasskeyDisplayName(): string
    {
        return $this->getPasskeyUsername();
    }

    public function hasPhone(): bool
    {
        return $this->phone !== null;
    }

    public function workerProfile(): HasOne
    {
        return $this->hasOne(WorkerProfile::class);
    }

    public function employerProfile(): HasOne
    {
        return $this->hasOne(EmployerProfile::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function jobPosts(): HasMany
    {
        return $this->hasMany(JobPost::class, 'employer_id');
    }

    public function isWorker(): bool
    {
        return $this->role === self::WORKER;
    }

    public function isEmployer(): bool
    {
        return $this->role === self::EMPLOYER;
    }

    /** True when the number was confirmed with an SMS code (false while sign-up runs without SMS, or with no number). */
    public function phoneConfirmed(): bool
    {
        return $this->phone !== null && $this->phone_verified_at !== null;
    }

    /** The number staff can call: the person's own, or else a relative's. */
    public function reachNumber(): ?string
    {
        return $this->phone ?? $this->contact_phone;
    }

    public function isStaff(): bool
    {
        return $this->role === self::STAFF;
    }

    /** Verifiers and safety staff may open ID photos; super admins may do everything. */
    public function canOpenPapers(): bool
    {
        return $this->isStaff() && in_array($this->staff_role, ['super_admin', 'verifier', 'safety'], true);
    }

    public function profile(): WorkerProfile|EmployerProfile|null
    {
        return $this->isWorker() ? $this->workerProfile : ($this->isEmployer() ? $this->employerProfile : null);
    }

    public function isVerified(): bool
    {
        return $this->profile()?->status === 'verified';
    }

    /** First name and last initial: what the other side sees. */
    public function publicName(): string
    {
        $p = $this->profile();

        return $p ? $p->first_name.' '.mb_substr($p->last_name, 0, 1).'.' : 'Obreros staff';
    }

    /** 09171234567 -> 0917 123 4567. Pass another number (like contact_phone) to format that one. */
    public function prettyPhone(?string $number = null): string
    {
        $number ??= $this->phone;
        if ($number === null) {
            return 'no mobile number';
        }

        return substr($number, 0, 4).' '.substr($number, 4, 3).' '.substr($number, 7);
    }
}

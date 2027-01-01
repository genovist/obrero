<?php

namespace App\Models;

use App\Services\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements PasskeyUser
{
    use HasApiTokens, HasFactory, PasskeyAuthenticatable;

    public const WORKER = 'worker';

    public const EMPLOYER = 'employer';

    public const STAFF = 'staff';

    /** staff_role of a city's own staff. Obreros staff are super_admin, verifier or safety. */
    public const CITY_ADMIN = 'city_admin'; // checks papers for the whole city and invites its staff

    public const LGU = 'lgu'; // checks papers for the whole city

    public const BARANGAY = 'barangay'; // checks papers for one barangay

    public const LGU_ROLES = [
        self::CITY_ADMIN => 'City admin',
        self::LGU => 'City staff (all barangays)',
        self::BARANGAY => 'Barangay staff (one barangay)',
    ];

    protected $fillable = ['username', 'phone', 'password', 'role', 'staff_role', 'status', 'contact_name', 'contact_phone', 'consented_at', 'last_login_at', 'agreed_version'];

    protected $hidden = ['password', 'recovery_code', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'recovery_code' => 'hashed',
            'consented_at' => 'datetime',
            'last_login_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'password_must_change' => 'boolean',
        ];
    }

    /** Find an account by username, mobile number or (LGU staff) email, as typed on the login form. */
    public static function findByLogin(string $login): ?self
    {
        $login = trim($login);
        if ($login === '') {
            return null;
        }
        if (str_contains($login, '@')) {
            return static::where('email', mb_strtolower($login))->first();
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

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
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

    /** Works for a city or barangay, not for Obreros. */
    public function isLguStaff(): bool
    {
        return $this->isStaff() && array_key_exists((string) $this->staff_role, self::LGU_ROLES);
    }

    /** May check papers at all. For one person's papers, use canReview(). */
    public function canOpenPapers(): bool
    {
        return $this->isStaff() && $this->status === 'active'
            && ($this->isLguStaff() || in_array($this->staff_role, ['super_admin', 'verifier', 'safety'], true));
    }

    /** May open this person's papers and approve them: Obreros staff for everyone, LGU staff for their own city or barangay. */
    public function canReview(self $subject): bool
    {
        return $this->canOpenPapers() && static::whereKey($subject->id)->reviewableBy($this)->exists();
    }

    /**
     * The one rule for whose papers a staff member may see. LGU staff only see people from their own
     * place who accepted the privacy notice that names LGU staff (agreed_version is null before that).
     */
    public function scopeReviewableBy(Builder $q, self $staff): Builder
    {
        if (! $staff->canOpenPapers()) {
            return $q->whereRaw('1 = 0');
        }
        if (! $staff->isLguStaff()) {
            return $q;
        }

        $inArea = $staff->staff_role === self::BARANGAY
            ? fn ($p) => $p->whereNotNull('barangay_id')->where('barangay_id', $staff->barangay_id)
            : fn ($p) => $p->whereHas('barangay', fn ($b) => $b->whereNotNull('city_id')->where('city_id', $staff->city_id));

        return $q->whereNotNull('agreed_version')->where(fn ($x) => $x
            ->where(fn ($w) => $w->where('role', self::WORKER)->whereHas('workerProfile', $inArea))
            ->orWhere(fn ($e) => $e->where('role', self::EMPLOYER)->whereHas('employerProfile', $inArea)));
    }

    /** The LGU roles this person may give to others in a city. */
    public function invitableRoles(int $cityId): array
    {
        if (! $this->isStaff() || $this->status !== 'active') {
            return [];
        }

        return match (true) {
            $this->staff_role === 'super_admin' => array_keys(self::LGU_ROLES),
            $this->staff_role === self::CITY_ADMIN && $this->city_id === $cityId => [self::LGU, self::BARANGAY],
            default => [],
        };
    }

    /** May switch this LGU staff account off or on, and send it a new password link. */
    public function manages(self $other): bool
    {
        return $other->isLguStaff() && $other->id !== $this->id
            && in_array($other->staff_role, $this->invitableRoles((int) $other->city_id), true);
    }

    /** Shown next to an approval: "Maria Santos, Barangay Secretary, Barangay XI (Gawahon)". */
    public function approverName(): string
    {
        return $this->isLguStaff()
            ? collect([$this->name, $this->position, $this->barangay?->label() ?? $this->city?->name])->filter()->join(', ')
            : 'Obreros staff';
    }

    /** Log this person out everywhere. */
    public function endSessions(): void
    {
        $this->tokens()->delete(); // the app
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)->delete();
        }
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

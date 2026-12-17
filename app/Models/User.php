<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const WORKER = 'worker';
    public const EMPLOYER = 'employer';
    public const STAFF = 'staff';

    protected $fillable = ['phone', 'pin', 'role', 'staff_role', 'status', 'consented_at', 'last_login_at'];

    protected $hidden = ['pin', 'remember_token'];

    protected function casts(): array
    {
        return [
            'pin' => 'hashed',
            'consented_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** Laravel's auth expects a password column; ours is the PIN. */
    public function getAuthPasswordName(): string
    {
        return 'pin';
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

        return $p ? $p->first_name.' '.mb_substr($p->last_name, 0, 1).'.' : 'Obrero staff';
    }

    /** 09171234567 -> 0917 123 4567 */
    public function prettyPhone(): string
    {
        return substr($this->phone, 0, 4).' '.substr($this->phone, 4, 3).' '.substr($this->phone, 7);
    }
}

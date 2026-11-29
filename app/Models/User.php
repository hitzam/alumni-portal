<?php

namespace App\Models;

use App\Enums\ApprovalStatus;
use App\Enums\Role;
use App\Models\Concerns\FullTextSearch;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * @property Role $role
 * @property ApprovalStatus $status
 * @property array<string, bool> $privacy
 */
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use FullTextSearch, HasFactory, Notifiable;

    /**
     * Profile fields a member can show or hide in the directory, with defaults.
     * Name, graduation year and major are always visible to signed-in members.
     */
    public const PRIVACY_DEFAULTS = [
        'email' => false,
        'phone' => false,
        'linkedin_url' => true,
        'company' => true,
        'position' => true,
        'city' => true,
        'bio' => true,
    ];

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role',
        'student_id', 'graduation_year', 'major', 'company', 'position', 'city',
        'bio', 'phone', 'linkedin_url', 'open_to_mentoring', 'privacy',
        // Only set from trusted code (admin panel); registration/profile forms never pass them.
        'status', 'rejection_reason',
    ];

    protected $hidden = ['password', 'remember_token', 'search_text'];

    protected $attributes = ['role' => 'student', 'status' => 'pending'];

    /** @var array<int, string> */
    protected array $searchable = ['search_text'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'status' => ApprovalStatus::class,
            'privacy' => 'array',
            'open_to_mentoring' => 'boolean',
            'graduation_year' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            $user->privacy = array_merge(self::PRIVACY_DEFAULTS, array_intersect_key($user->privacy ?? [], self::PRIVACY_DEFAULTS));
            $user->username = strtolower($user->username ?: self::uniqueUsernameFrom($user->name));
            $user->search_text = $user->buildSearchText();
        });
    }

    // ---------------------------------------------------------------- roles

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isAlumni(): bool
    {
        return $this->role === Role::Alumni;
    }

    public function isStudent(): bool
    {
        return $this->role === Role::Student;
    }

    public function isApproved(): bool
    {
        return $this->status === ApprovalStatus::Approved;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin() && $this->isApproved();
    }

    public function approve(): void
    {
        $this->forceFill([
            'status' => ApprovalStatus::Approved,
            'approved_at' => now(),
            'rejection_reason' => null,
        ])->save();
    }

    public function reject(?string $reason = null): void
    {
        $this->forceFill([
            'status' => ApprovalStatus::Rejected,
            'rejection_reason' => $reason,
        ])->save();
    }

    // -------------------------------------------------------------- privacy

    public function isVisible(string $field, ?User $viewer = null): bool
    {
        if ($viewer && ($viewer->is($this) || $viewer->isAdmin())) {
            return true;
        }

        if (! array_key_exists($field, self::PRIVACY_DEFAULTS)) {
            return true;
        }

        return (bool) ($this->privacy[$field] ?? self::PRIVACY_DEFAULTS[$field]);
    }

    /** The field's value if the viewer may see it, otherwise null. */
    public function visible(string $field, ?User $viewer = null): mixed
    {
        return $this->isVisible($field, $viewer) ? $this->{$field} : null;
    }

    /** Restrict a filter to members who made that field public. */
    public function scopeWherePublic(Builder $query, string $field, mixed $value): Builder
    {
        return $query->where($field, $value)->where("privacy->{$field}", true);
    }

    public function buildSearchText(): string
    {
        $parts = [$this->name, $this->username, $this->major, (string) $this->graduation_year];

        foreach (['company', 'position', 'city', 'bio'] as $field) {
            if ($this->privacy[$field] ?? self::PRIVACY_DEFAULTS[$field]) {
                $parts[] = $this->{$field};
            }
        }

        return trim(implode(' ', array_filter($parts)));
    }

    // -------------------------------------------------------------- helpers

    public static function uniqueUsernameFrom(string $name): string
    {
        $base = Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]+/', '.')->trim('.')->limit(24, '')->value() ?: 'member';
        $base = str_pad($base, 3, '0');
        $candidate = $base;
        $i = 1;

        while (static::query()->where('username', $candidate)->exists()) {
            $candidate = $base.$i++;
        }

        return $candidate;
    }

    public function initials(): string
    {
        return Str::of($this->name)->explode(' ')->filter()->take(2)
            ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))->implode('');
    }

    public function roleLine(): string
    {
        return match ($this->role) {
            Role::Alumni => 'Alumni'.($this->graduation_year ? ' · Class of '.$this->graduation_year : ''),
            Role::Student => 'Student'.($this->graduation_year ? ' · Class of '.$this->graduation_year : ''),
            Role::Admin => 'Admin',
        };
    }

    public function getRouteKeyName(): string
    {
        return 'username';
    }

    // ---------------------------------------------------------- relations

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function jobPostings(): HasMany
    {
        return $this->hasMany(JobPosting::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function rsvps(): BelongsToMany
    {
        return $this->belongsToMany(Event::class, 'event_rsvps')->withTimestamps();
    }
}

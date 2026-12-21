<?php

namespace App\Models;

use App\Enums\RsvpStatus;
use App\Observers\InviteObserver;
use Database\Factories\InviteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Invite extends Model
{
    /** @use HasFactory<InviteFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'max_guests',
        'token',
        'code',
        'rsvp_status',
        'rsvp_submitted_at',
    ];

    protected $casts = [
        'rsvp_status' => RsvpStatus::class,
        'rsvp_submitted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::observe(InviteObserver::class);

        static::creating(function (Invite $invite): void {
            $invite->token = (string) Str::uuid();
            $invite->code ??= static::generateCode();
        });
    }

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * Characters used for RSVP codes, leaving out look-alikes (0/o, 1/l/i) so printed links are easy to type.
     */
    private const CODE_ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    private const CODE_LENGTH = 8;

    /**
     * Generate a random, unused RSVP code.
     */
    public static function generateCode(): string
    {
        do {
            $code = '';

            for ($i = 0; $i < self::CODE_LENGTH; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Find an invite from the value in an RSVP link.
     *
     * Accepts the readable "name-code" form (only the code after the last hyphen is checked,
     * so links keep working if the name changes) and the original UUID token links.
     */
    public static function findByRsvpKey(string $key): ?self
    {
        if (Str::isUuid($key)) {
            return static::query()->where('token', $key)->first();
        }

        return static::query()->where('code', Str::afterLast($key, '-'))->first();
    }

    /**
     * The readable value used in this invite's RSVP links, e.g. "jamie-rivera-k7m2q9xa".
     */
    public function rsvpKey(): string
    {
        return collect([Str::slug($this->name), $this->code])->filter()->implode('-');
    }

    public function rsvpUrl(): string
    {
        return route('rsvp.show', $this->rsvpKey());
    }
}

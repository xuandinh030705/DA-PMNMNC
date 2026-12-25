<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Venue extends Model
{
    use HasFactory;

    protected $attributes = ['is_approved' => true];

    protected $fillable = [
        'name',
        'address',
        'city',
        'capacity',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_approved' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Venue $venue): void {
            $venue->approved_key = $venue->is_approved ? $venue->identityKey() : null;
        });
    }

    private static function normalize(string $text): string
    {
        return Str::of($text)->lower()->replaceMatches('/[^\pL\pN\/]+/u', ' ')->squish()->toString();
    }

    public function normalizedAddress(): string
    {
        $city = preg_replace('/^(thành phố|tp|tỉnh) /u', '', self::normalize($this->city));
        $address = preg_replace('/^(?:số )?0*(?=\d)/u', '', self::normalize($this->address));

        return $city.'|'.$address;
    }

    public function identityKey(): string
    {
        return hash('sha256', self::normalize($this->name).'|'.$this->normalizedAddress());
    }

    public function matchesApprovedVenue(): bool
    {
        return self::where('approved_key', $this->identityKey())->exists();
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}

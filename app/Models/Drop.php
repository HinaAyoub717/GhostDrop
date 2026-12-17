<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Drop extends Model
{
    protected $fillable = [
        'token',
        'original_name',
        'stored_path',
        'mime_type',
        'size',
        'max_downloads',
        'download_count',
        'password_hash',
        'expires_at',
    ];

    protected $hidden = [
        'password_hash',
        'stored_path',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'max_downloads' => 'integer',
            'download_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public static function generateToken(): string
    {
        return Str::random(40);
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(Download::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isExhausted(): bool
    {
        return $this->max_downloads !== null && $this->download_count >= $this->max_downloads;
    }

    public function isActive(): bool
    {
        return ! $this->isExpired() && ! $this->isExhausted();
    }

    /**
     * One of: active, expired, exhausted.
     */
    public function status(): string
    {
        if ($this->isExpired()) {
            return 'expired';
        }

        if ($this->isExhausted()) {
            return 'exhausted';
        }

        return 'active';
    }

    public function downloadsLeft(): ?int
    {
        if ($this->max_downloads === null) {
            return null;
        }

        return max(0, $this->max_downloads - $this->download_count);
    }

    public function isPasswordProtected(): bool
    {
        return $this->password_hash !== null;
    }

    public function humanSize(): string
    {
        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $unit = 0;

        while ($bytes >= 1024 && $unit < count($units) - 1) {
            $bytes /= 1024;
            $unit++;
        }

        return number_format($bytes, $unit === 0 ? 0 : 1).' '.$units[$unit];
    }

    public function remainingTimeLabel(): string
    {
        if ($this->expires_at === null) {
            return 'Never';
        }

        return now()->diffForHumans($this->expires_at, [
            'syntax' => CarbonInterface::DIFF_ABSOLUTE,
            'parts' => 2,
            'short' => true,
        ]);
    }

    public function extensionLabel(): string
    {
        $extension = pathinfo($this->original_name, PATHINFO_EXTENSION);

        return strtoupper($extension !== '' ? $extension : 'FILE');
    }
}

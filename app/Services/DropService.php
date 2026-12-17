<?php

namespace App\Services;

use App\Models\Download;
use App\Models\Drop;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DropService
{
    public const DISK = 'local';

    public const DIRECTORY = 'drops';

    /**
     * Store the uploaded file on the private disk and persist its metadata.
     *
     * @param  array{max_downloads: ?int, expires_at: ?\Illuminate\Support\Carbon, password: ?string}  $options
     */
    public function create(UploadedFile $file, array $options): Drop
    {
        $storedPath = $file->store(self::DIRECTORY, self::DISK);

        return Drop::create([
            'token' => $this->uniqueToken(),
            'original_name' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'max_downloads' => $options['max_downloads'] ?? null,
            'download_count' => 0,
            'password_hash' => ! empty($options['password']) ? Hash::make($options['password']) : null,
            'expires_at' => $options['expires_at'] ?? null,
        ]);
    }

    /**
     * Atomically claim one download for a drop.
     *
     * The row is locked for the duration of the transaction so two visitors
     * downloading at the same moment can never exceed the download limit.
     *
     * @return array{status: string, drop: ?Drop}
     *   status is one of: ok, ok_final, expired, exhausted, wrong_password
     */
    public function claimDownload(Drop $drop, ?string $password, ?string $ip, ?string $userAgent): array
    {
        return DB::transaction(function () use ($drop, $password, $ip, $userAgent) {
            $locked = Drop::query()->lockForUpdate()->findOrFail($drop->id);

            if ($locked->isExpired()) {
                return ['status' => 'expired', 'drop' => $locked];
            }

            if ($locked->isExhausted()) {
                return ['status' => 'exhausted', 'drop' => $locked];
            }

            if ($locked->isPasswordProtected() && ! Hash::check((string) $password, $locked->password_hash)) {
                return ['status' => 'wrong_password', 'drop' => $locked];
            }

            $locked->download_count++;
            $locked->save();

            Download::create([
                'drop_id' => $locked->id,
                'ip_address' => $ip,
                'user_agent' => Str::limit((string) $userAgent, 255, ''),
            ]);

            return [
                'status' => $locked->isExhausted() ? 'ok_final' : 'ok',
                'drop' => $locked,
            ];
        });
    }

    /**
     * Remove the physical file of a drop (the database row is kept so the
     * dashboard can still show its history and status).
     */
    public function deleteFile(Drop $drop): void
    {
        if (Storage::disk(self::DISK)->exists($drop->stored_path)) {
            Storage::disk(self::DISK)->delete($drop->stored_path);
        }
    }

    /**
     * Delete stored files for every expired or fully downloaded drop.
     */
    public function purgeInactive(): int
    {
        $inactive = Drop::query()
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereNotNull('expires_at')->where('expires_at', '<=', now());
                })->orWhere(function ($q) {
                    $q->whereNotNull('max_downloads')->whereColumn('download_count', '>=', 'max_downloads');
                });
            })
            ->get();

        $purged = 0;

        foreach ($inactive as $drop) {
            if (Storage::disk(self::DISK)->exists($drop->stored_path)) {
                Storage::disk(self::DISK)->delete($drop->stored_path);
                $purged++;
            }
        }

        return $purged;
    }

    private function uniqueToken(): string
    {
        do {
            $token = Drop::generateToken();
        } while (Drop::where('token', $token)->exists());

        return $token;
    }
}

<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class UserDataEraser
{
    private ?string $sessionPath;

    private ?string $logPath;

    public function __construct(?string $sessionPath = null, ?string $logPath = null)
    {
        $this->sessionPath = $sessionPath;
        $this->logPath = $logPath;
    }

    /**
     * Delete a user's account and the personal data linked to it.
     */
    public function erase(object $user): void
    {
        $userId = $user->id;
        $username = (string) $user->username;
        $email = (string) $user->email;

        DB::transaction(function () use ($userId, $email) {
            foreach (['expenditure', 'expenditure_category', 'expenditure_type'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where('user_id', $userId)->delete();
                }
            }

            foreach (['password_resets', 'password_reset_tokens'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where('email', $email)->delete();
                }
            }

            DB::table('users')->where('id', $userId)->delete();
        });

        // File and log cleanup is best effort. The account is already gone
        // at this point and a permission problem must not break the flow.
        foreach ([
            fn () => $this->deleteUploadedFiles($userId),
            fn () => $this->deleteSessions($username),
            fn () => $this->redactLogs([$email, $username]),
        ] as $cleanup) {
            try {
                $cleanup();
            } catch (\Throwable $e) {
                // Ignore cleanup errors; the database records are deleted.
            }
        }
    }

    /**
     * This app has no uploads or profile images, but remove the usual
     * per-user locations defensively if they are added later.
     */
    private function deleteUploadedFiles(int $userId): void
    {
        $directories = [
            storage_path('app/uploads/'.$userId),
            storage_path('app/public/uploads/'.$userId),
            storage_path('app/avatars/'.$userId),
            public_path('uploads/'.$userId),
            public_path('uploads/avatars/'.$userId),
        ];

        foreach ($directories as $directory) {
            if (File::isDirectory($directory)) {
                File::deleteDirectory($directory);
            }
        }
    }

    /**
     * Delete file-based sessions that belong to the user. The current
     * session is invalidated separately by the controller.
     */
    private function deleteSessions(string $username): void
    {
        $path = $this->sessionPath;

        if ($path === null) {
            if (config('session.driver') !== 'file') {
                return;
            }
            $path = (string) config('session.files');
        }

        if ($username === '' || ! File::isDirectory($path)) {
            return;
        }

        $needle = 's:8:"username";s:'.strlen($username).':"'.$username.'";';

        foreach (File::files($path) as $file) {
            $contents = @file_get_contents($file->getPathname());
            if ($contents !== false && str_contains($contents, $needle)) {
                File::delete($file->getPathname());
            }
        }
    }

    /**
     * Best-effort removal of known identifiers from application logs.
     * Web server access logs live outside the app and expire according
     * to their own retention settings.
     */
    private function redactLogs(array $values): void
    {
        $path = $this->logPath ?? storage_path('logs');

        if (! File::isDirectory($path)) {
            return;
        }

        $values = array_values(array_filter(array_unique($values), fn ($value) => $value !== ''));

        foreach (File::glob($path.'/*.log') as $file) {
            $contents = @file_get_contents($file);
            if ($contents === false) {
                continue;
            }

            $redacted = $contents;
            foreach ($values as $value) {
                if (str_contains($value, '@')) {
                    $redacted = str_replace($value, '[deleted]', $redacted);
                } else {
                    $redacted = preg_replace(
                        '/\b'.preg_quote($value, '/').'\b/u',
                        '[deleted]',
                        $redacted
                    ) ?? $redacted;
                }
            }

            if ($redacted !== $contents) {
                @file_put_contents($file, $redacted);
            }
        }
    }
}

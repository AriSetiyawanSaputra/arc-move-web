<?php

namespace App\Console\Commands;

use App\Services\Ed25519LicenseSigner;
use Illuminate\Console\Command;
use RuntimeException;

class GenerateArcMoveKeysCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'arcmove:generate-keys
                            {--write : Tulis pasangan kunci baru ke file .env secara eksplisit}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hasilkan pasangan kunci Ed25519 (raw 64-byte private & 32-byte public Base64) untuk penandatanganan lisensi ArcMove';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        try {
            $keys = Ed25519LicenseSigner::generateKeyPair();
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info('Pasangan kunci Ed25519 berhasil dihasilkan.');
        $this->newLine();
        $this->line('Salin kedua variabel berikut ke file .env server (jangan pernah commit private key ke Git):');
        $this->newLine();
        $this->line("ARCMOVE_ED25519_PRIVATE_KEY={$keys['private_key']}");
        $this->line("ARCMOVE_ED25519_PUBLIC_KEY={$keys['public_key']}");
        $this->newLine();
        $this->comment('Catatan: Hanya ARCMOVE_ED25519_PUBLIC_KEY (32-byte Base64) yang dibagikan ke build Android.');

        if ($this->option('write')) {
            if (! $this->writeKeysToEnvironmentFile($keys['private_key'], $keys['public_key'])) {
                $this->components->error('File .env tidak ditemukan. Kunci tidak ditulis.');

                return self::FAILURE;
            }

            $this->components->info('Kunci berhasil ditulis ke file .env.');
        }

        return self::SUCCESS;
    }

    private function writeKeysToEnvironmentFile(string $privateKey, string $publicKey): bool
    {
        $envPath = $this->laravel->environmentFilePath();

        if (! file_exists($envPath)) {
            return false;
        }

        $content = (string) file_get_contents($envPath);

        $content = $this->setEnvValue($content, 'ARCMOVE_ED25519_PRIVATE_KEY', $privateKey);
        $content = $this->setEnvValue($content, 'ARCMOVE_ED25519_PUBLIC_KEY', $publicKey);

        file_put_contents($envPath, $content);

        return true;
    }

    private function setEnvValue(string $content, string $key, string $value): string
    {
        $pattern = "/^{$key}=.*$/m";
        $replacement = "{$key}={$value}";

        if (preg_match($pattern, $content) === 1) {
            return (string) preg_replace($pattern, $replacement, $content, 1);
        }

        return rtrim($content, "\r\n").PHP_EOL.$replacement.PHP_EOL;
    }
}

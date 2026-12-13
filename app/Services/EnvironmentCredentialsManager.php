<?php

namespace App\Services;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class EnvironmentCredentialsManager
{
    public function all(): array
    {
        $values = $this->readValues(base_path('.env'));
        ksort($values);

        return array_map(
            fn ($key, $value) => $this->formatSetting($key, $value),
            array_keys($values),
            array_values($values)
        );
    }

    public function groups(): array
    {
        $path = base_path('.env');
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('The environment file is missing or cannot be read.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('The environment file could not be read.');
        }

        $values = Dotenv::parse($contents);
        $groups = [];
        $settings = [];
        $seen = [];

        foreach (preg_split('/\r\n|\n|\r/', $contents) as $line) {
            $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);

            if (trim($line) === '') {
                if ($settings !== []) {
                    $groups[] = $this->formatGroup($settings);
                    $settings = [];
                }

                continue;
            }

            if (preg_match('/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=/', $line, $matches) !== 1) {
                continue;
            }

            $key = $matches[1];
            if (isset($seen[$key]) || ! array_key_exists($key, $values)) {
                continue;
            }

            $settings[] = $this->formatSetting($key, $values[$key]);
            $seen[$key] = true;
        }

        if ($settings !== []) {
            $groups[] = $this->formatGroup($settings);
        }

        return $groups;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->readValues(base_path('.env')));
    }

    public function isSensitive(string $key): bool
    {
        return preg_match('/(?:^APP_KEY$|(?:^|_)(?:PASSWORD|SECRET|TOKEN|API_KEY|CLIENT_ID|USERNAME|PRIVATE_KEY)(?:_|$))/i', $key) === 1;
    }

    public function canDelete(string $key): bool
    {
        return $key !== 'APP_KEY';
    }

    public function create(string $key, string $value): void
    {
        if (! preg_match('/\A[A-Z][A-Z0-9_]{0,63}\z/', $key)) {
            throw new RuntimeException('Invalid environment setting name.');
        }

        if ($this->has($key)) {
            throw new RuntimeException('This environment setting already exists.');
        }

        $this->writeValue($key, $value, false);
    }

    public function update(string $key, ?string $value): bool
    {
        if (! $this->has($key)) {
            throw new RuntimeException('Environment setting was not found.');
        }

        if ($this->isSensitive($key) && ($value === null || $value === '')) {
            return false;
        }

        if ($value === null) {
            throw new RuntimeException('A value is required for this setting.');
        }

        $this->writeValue($key, $value, false);

        return true;
    }

    public function delete(string $key): void
    {
        if (! $this->canDelete($key)) {
            throw new RuntimeException('APP_KEY cannot be removed because the application requires it.');
        }

        if (! $this->has($key)) {
            throw new RuntimeException('Environment setting was not found.');
        }

        $this->writeValue($key, null, true);
    }

    private function readValues(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('The environment file is missing or cannot be read.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('The environment file could not be read.');
        }

        return Dotenv::parse($contents);
    }

    private function formatSetting(string $key, mixed $value): array
    {
        $secret = $this->isSensitive($key);

        return [
            'key' => $key,
            'value' => $secret ? '' : (string) ($value ?? ''),
            'configured' => $value !== null && $value !== '',
            'secret' => $secret,
            'deletable' => $key !== 'APP_KEY',
        ];
    }

    private function formatGroup(array $settings): array
    {
        $titles = [
            'APP' => 'Application',
            'DB' => 'Database',
            'MAIL' => 'Mail',
            'SUPPORT' => 'Store & contact',
            'WHATSAPP' => 'Store & contact',
            'STORE' => 'Store & contact',
            'PAYPAL' => 'PayPal',
            'FIREBASE' => 'Firebase',
            'SESSION' => 'Runtime',
            'CACHE' => 'Runtime',
        ];
        $prefixes = array_unique(array_map(
            static fn (array $setting): string => explode('_', $setting['key'], 2)[0],
            $settings
        ));
        $labels = array_unique(array_map(
            static fn (string $prefix): string => $titles[$prefix] ?? ucfirst(strtolower($prefix)).' settings',
            $prefixes
        ));

        return [
            'title' => implode(' & ', $labels),
            'settings' => $settings,
        ];
    }

    private function writeValue(string $key, ?string $value, bool $delete): void
    {
        $path = base_path('.env');
        if (! is_file($path) || ! is_readable($path) || ! is_writable($path)) {
            throw new RuntimeException('The environment file cannot be updated. Check its file permissions.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('The environment file could not be read.');
        }

        $lines = preg_split('/(?<=\n)/', $contents);
        $found = 0;
        $updated = [];

        foreach ($lines as $line) {
            $lineText = rtrim($line, "\r\n");
            $lineEnding = substr($line, strlen($lineText));
            if (preg_match('/^(?:export\s+)?'.preg_quote($key, '/').'\s*=/', $lineText) === 1) {
                $found++;
                if ($delete) {
                    continue;
                }

                $line = $key.'='.$this->serializeValue($value).$lineEnding;
            }

            $updated[] = $line;
        }

        if ($found > 1) {
            throw new RuntimeException('The environment file has duplicate entries for this setting.');
        }
        if ($delete && $found !== 1) {
            throw new RuntimeException('Environment setting was not found.');
        }
        if (! $delete && $found === 0) {
            $lineEnding = str_contains($contents, "\r\n") ? "\r\n" : "\n";
            if ($contents !== '' && ! str_ends_with($contents, "\n")) {
                $updated[] = $lineEnding;
            }
            $updated[] = $key.'='.$this->serializeValue($value).$lineEnding;
        }

        if (file_put_contents($path, implode('', $updated)) === false) {
            throw new RuntimeException('The environment file could not be updated.');
        }

        if (Artisan::call('config:clear') !== 0) {
            throw new RuntimeException('The environment value was saved, but Laravel could not clear its cached configuration.');
        }
    }

    private function serializeValue(?string $value): string
    {
        if ($value === null || str_contains($value, "\r") || str_contains($value, "\n") || str_contains($value, "\0")) {
            throw new RuntimeException('Environment values must be a single line.');
        }

        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $value).'"';
    }
}

<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StratumUrl implements ValidationRule
{
    public const ALLOWED_SCHEMES = ['stratum+tcp', 'stratum+ssl'];

    public const MAX_LENGTH = 255;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || strlen($value) > self::MAX_LENGTH) {
            $fail('The :attribute must be a valid pool URL of at most '.self::MAX_LENGTH.' characters.');

            return;
        }

        if (preg_match('/[\s\x00-\x1F\x7F]/', $value)) {
            $fail('The :attribute must not contain whitespace or control characters.');

            return;
        }

        if (! preg_match('#^stratum\+(tcp|ssl)://#', $value)) {
            $fail('The :attribute must start with stratum+tcp:// or stratum+ssl://.');

            return;
        }

        $parts = parse_url($value);

        if ($parts === false
            || ! in_array($parts['scheme'] ?? null, self::ALLOWED_SCHEMES, true)
            || empty($parts['host'])
            || empty($parts['port'])) {
            $fail('The :attribute must be in the form stratum+tcp://host:port or stratum+ssl://host:port.');

            return;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            $fail('The :attribute must not contain credentials, query strings or fragments.');

            return;
        }

        if (isset($parts['path']) && $parts['path'] !== '/') {
            $fail('The :attribute must not contain a path.');

            return;
        }

        if ($parts['port'] < 1 || $parts['port'] > 65535) {
            $fail('The :attribute port must be between 1 and 65535.');

            return;
        }

        if (! $this->isValidHost($parts['host'])) {
            $fail('The :attribute host is not a valid hostname or IP address.');
        }
    }

    private function isValidHost(string $host): bool
    {
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            return filter_var(substr($host, 1, -1), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return true;
        }

        if (preg_match('/^[0-9.]+$/', $host)) {
            return false;
        }

        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}

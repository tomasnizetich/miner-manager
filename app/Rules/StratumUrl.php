<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts only stratum+tcp:// or stratum+ssl:// URLs with a host and a port,
 * e.g. stratum+tcp://eu1.pool.example.com:3333
 */
class StratumUrl implements ValidationRule
{
    private const ALLOWED_SCHEMES = ['stratum+tcp', 'stratum+ssl'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '' || strlen($value) > 255 || preg_match('/[\s\x00-\x1F\x7F]/', $value)) {
            $fail('The :attribute must be a valid stratum URL.');

            return;
        }

        $parts = parse_url($value);

        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), self::ALLOWED_SCHEMES, true)) {
            $fail('The :attribute must start with stratum+tcp:// or stratum+ssl://.');

            return;
        }

        $host = $parts['host'] ?? '';
        $port = $parts['port'] ?? null;

        $validHost = filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false;

        if (! $validHost || $port === null || $port < 1 || $port > 65535) {
            $fail('The :attribute must include a valid host and port (e.g. stratum+tcp://pool.example.com:3333).');

            return;
        }

        // Credentials, paths, queries or fragments have no place in a pool URL.
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || (isset($parts['path']) && $parts['path'] !== '' && $parts['path'] !== '/')) {
            $fail('The :attribute must only contain a scheme, host and port.');
        }
    }
}

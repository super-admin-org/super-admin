<?php

namespace SuperAdmin\Admin\Auth;

use Illuminate\Support\Str;

/**
 * Keeps passwords, two-factor secrets, tokens and keys out of everything the
 * panel stores: the operation log, the change history and the session.
 */
class SensitiveData
{
    public const MASK = '*****-filtered-out-*****';

    /**
     * Names that hold a secret, matched on the snake_case name.
     */
    protected const PATTERN = '/password|passwd|passphrase|(^|_)pwd(_|$)|(^|_)secrets?(_|$)|recovery_codes?(_|$)|(^|_)(remember|access|refresh|auth|bearer|api)_token(_|$)|(^|_)(api|private|access|encryption)_key(_|$)|^_?token$/';

    /**
     * Whether a field, column or setting of this name holds a secret.
     */
    public static function isSensitive(string $name): bool
    {
        $name = trim((string) preg_replace('/[^a-z0-9]+/', '_', Str::snake($name)), '_');

        if (in_array($name, array_map('strtolower', (array) config('admin.sensitive_fields', [])), true)) {
            return true;
        }

        return (bool) preg_match(self::PATTERN, $name);
    }

    /**
     * Replace every secret in the data with the mask, at any depth.
     */
    public static function redact(array $data): array
    {
        $named = static::holdsNamedSecret($data);

        foreach ($data as $key => $value) {
            if ((is_string($key) && static::isSensitive($key)) || ($named && $key === 'value')) {
                $data[$key] = static::mask($value);
            } elseif (is_array($value)) {
                $data[$key] = static::redact($value);
            } elseif (is_string($value)) {
                $data[$key] = static::redactJson($value);
            }
        }

        return $data;
    }

    /**
     * Remove every secret from the data, at any depth, such as before form
     * input is kept in the session.
     */
    public static function strip(array $data): array
    {
        $named = static::holdsNamedSecret($data);

        foreach ($data as $key => $value) {
            if ((is_string($key) && static::isSensitive($key)) || ($named && $key === 'value')) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = static::strip($value);
            }
        }

        return $data;
    }

    /**
     * The input of a request, safe to store. The one-time codes of the
     * two-factor pages are masked as well.
     */
    public static function redactRequest(string $path, array $input): array
    {
        $input = static::redact($input);

        if (isset($input['code']) && Str::contains($path, 'auth/two-factor')) {
            $input['code'] = self::MASK;
        }

        return $input;
    }

    /**
     * Whether a stored value was masked, so the real value is gone.
     *
     * @param  mixed  $value
     */
    public static function isMasked($value): bool
    {
        return is_string($value) && Str::contains($value, self::MASK);
    }

    /**
     * @param  mixed  $value
     * @return mixed
     */
    protected static function mask($value)
    {
        return $value === null || $value === '' || $value === [] ? $value : self::MASK;
    }

    /**
     * An inline edit or a setting carries its name and value in separate
     * keys: name=password, value=...
     */
    protected static function holdsNamedSecret(array $data): bool
    {
        if (! array_key_exists('value', $data)) {
            return false;
        }

        foreach (['name', 'key', 'slug'] as $key) {
            if (isset($data[$key]) && is_string($data[$key]) && static::isSensitive($data[$key])) {
                return true;
            }
        }

        return false;
    }

    protected static function redactJson(string $value): string
    {
        if (! Str::startsWith($value, ['{', '['])) {
            return $value;
        }

        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            return $value;
        }

        $redacted = static::redact($decoded);

        return $redacted === $decoded ? $value : (string) json_encode($redacted);
    }
}

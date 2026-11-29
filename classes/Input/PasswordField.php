<?php

declare(strict_types=1);

namespace Input;

/**
 * Reads a posted password that may have crossed the host's firewall as hex.
 *
 * DreamHost's ModSecurity refuses some passwords by what they hold (a dollar
 * sign, letters and a parenthesis look like PHP calling a function). The
 * browser therefore sends each password field as the hex of its UTF-8 bytes
 * under `<name>_hex` and leaves `<name>` out (wwwroot/js/send-as-hex.js).
 *
 * The field's NAME says which shape arrived, never a marker inside the value:
 * a marker would make some real password decode into another one. This is not
 * encryption; TLS and the password hash are unchanged.
 */
final class PasswordField
{
    /**
     * @param mixed $from the posted fields ($_POST, or a request's post array)
     * @param string $name the field's name without the _hex suffix
     */
    public static function read(#[\SensitiveParameter] mixed $from, string $name): string
    {
        if (!is_array($from)) {
            return '';
        }

        // When the hex field is present it is the only one read: a bad value
        // gives '' and never falls back to the plain field.
        if (array_key_exists($name . '_hex', $from)) {
            $hex = $from[$name . '_hex'];
            if (!is_string($hex) || $hex === '' || strlen($hex) % 2 !== 0 || !ctype_xdigit($hex)) {
                return '';
            }
            // Checked above, so hex2bin cannot fail; false is only for the type.
            $decoded = hex2bin($hex);
            return $decoded === false ? '' : $decoded;
        }

        $plain = $from[$name] ?? '';
        return is_string($plain) ? $plain : '';
    }
}

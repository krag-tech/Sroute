<?php

declare(strict_types=1);

namespace Krag\Sroute;

class Validator
{
    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, string>  $rules  such as ['name' => 'required|max:80']
     * @return array<string, mixed> only the fields that have rules
     */
    public static function check(array $input, array $rules): array
    {
        $clean = $errors = [];
        foreach ($rules as $field => $list) {
            $value = $input[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $label = ucfirst(str_replace('_', ' ', $field));
            $parts = array_map(fn ($r) => explode(':', $r, 2), explode('|', $list));
            $names = array_column($parts, 0);
            if ($value === null || $value === '') {
                if (in_array('required', $names, true)) {
                    $errors[$field] = "$label is needed.";
                }
                $clean[$field] = null;

                continue;
            }
            if (! is_scalar($value)) {
                $errors[$field] = "$label is not valid.";

                continue;
            }
            foreach ($parts as $part) {
                [$rule, $limit] = $part + [1 => ""];

                $isNumber = in_array('int', $names, true) || in_array('number', $names, true);
                $size = $isNumber ? (float) $value : mb_strlen((string) $value);
                $unit = $isNumber ? '' : ' letters';
                $error = match ($rule) {
                    'required' => null,
                    'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? "$label is not a valid email address." : null,
                    'int' => filter_var($value, FILTER_VALIDATE_INT) === false ? "$label must be a whole number." : null,
                    'number' => ! is_numeric($value) ? "$label must be a number." : null,
                    'max' => $size > (float) $limit ? "$label can be at most $limit$unit." : null,
                    'min' => $size < (float) $limit ? "$label must be at least $limit$unit." : null,
                    'in' => ! in_array((string) $value, explode(',', $limit), true) ? "$label is not one of the choices." : null,
                    default => throw new SrouteException("There is no rule called \"$rule\"."),
                };
                if ($error !== null) {
                    $errors[$field] = $error;
                    break;
                }
            }
            $clean[$field] = match (true) {
                isset($errors[$field]) => null,
                in_array('int', $names, true) => (int) $value,
                in_array('number', $names, true) => (float) $value,
                default => $value,
            };
        }
        if ($errors) {
            throw new InvalidInput($errors);
        }

        return $clean;
    }
}

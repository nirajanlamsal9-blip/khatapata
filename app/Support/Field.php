<?php

namespace App\Support;

use App\Exceptions\Bad;
use Closure;

/**
 * One value a request may carry, and the words shown when it is wrong. A field must be there unless it is
 * optional() or has a default(). Used with Input::check().
 */
final class Field
{
    private bool $required = true;

    private mixed $default = null;

    /** @param Closure(mixed): ?string $problem says what is wrong with a value; '' means "Check <name>" */
    private function __construct(private readonly Closure $problem, private readonly string $missing = '', private readonly ?Closure $clean = null) {}

    public function optional(): self
    {
        $this->required = false;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this->optional();
    }

    public function read(string $name, mixed $value): mixed
    {
        $value ??= $this->default;
        $wrong = $value === null ? ($this->required ? $this->missing : null) : ($this->problem)($value);
        if ($wrong !== null) {
            throw new Bad($wrong === '' ? 'Check '.(self::LABELS[$name] ?? str_replace('_', ' ', $name)) : $wrong);
        }

        return $value !== null && $this->clean ? ($this->clean)($value) : $value;
    }

    private const LABELS = ['contact_id' => 'Party', 'account_id' => 'Account', 'product_id' => 'Item', 'warehouse_id' => 'Warehouse'];

    // ---------- the kinds

    public static function need(string $label, int $max = 200, ?string $pattern = null, string $hint = ''): self
    {
        return new self(fn ($v) => match (true) {
            ! is_string($v) => '',
            mb_strlen($v) > $max => "$label is too long",
            $pattern && ! preg_match($pattern, $v) => $hint,
            default => null,
        }, "$label is required");
    }

    /** Free text that may be left out. */
    public static function text(int $max = 200, ?string $pattern = null, string $hint = ''): self
    {
        return (new self(fn ($v) => match (true) {
            ! is_string($v) => '',
            mb_strlen($v) > $max => "Keep this under $max characters",
            $pattern && ! preg_match($pattern, $v) => $hint,
            default => null,
        }))->optional();
    }

    public static function pan(): self
    {
        return self::text(9, '/^\d{9}$/D', 'A PAN has 9 digits');
    }

    public static function email(): self
    {
        return new self(fn ($v) => is_string($v) && strlen($v) <= 200 && filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email', 'Email is required', strtolower(...));
    }

    public static function whole(int $min, int $max, string $hint = ''): self
    {
        return new self(fn ($v) => is_int($v) && $v >= $min && $v <= $max ? null : $hint);
    }

    public static function id(): self
    {
        return self::whole(1, PHP_INT_MAX);
    }

    /** Paisa. */
    public static function money(int $min = 0, int $max = 10_000_000_000_000): self
    {
        return new self(fn ($v) => match (true) {
            ! is_int($v) => 'Enter an amount',
            $v < 0 => 'Amounts cannot be negative',
            $v < $min => 'Enter an amount above zero',
            $v > $max => 'That amount is too large',
            default => null,
        }, 'Enter an amount');
    }

    /** Thousandths. */
    public static function qty(): self
    {
        return new self(fn ($v) => match (true) {
            ! is_int($v) => 'Enter a quantity',
            $v < 1 => 'Quantity must be more than zero',
            $v > 10_000_000_000 => 'That quantity is too large',
            default => null,
        }, 'Enter a quantity');
    }

    public static function date(): self
    {
        return new self(fn ($v) => NepaliDate::isValidAd($v) ? null : 'Pick a valid date', 'Pick a date');
    }

    public static function flag(): self
    {
        return new self(fn ($v) => is_bool($v) ? null : '');
    }

    public static function oneOf(array $choices, string $hint = ''): self
    {
        return new self(fn ($v) => in_array($v, $choices, true) ? null : $hint, $hint);
    }

    public static function vat(): self
    {
        return self::oneOf(array_keys(Data::get('tax')['codes']));
    }

    public static function role(): self
    {
        return self::oneOf(Permissions::roles());
    }

    /** A list of rows, each checked against $fields. Problems name the line. */
    public static function rows(array $fields, int $min = 0, int $max = 300, string $empty = ''): self
    {
        return new self(fn ($v) => match (true) {
            ! is_array($v) || ! array_is_list($v) => '',
            count($v) < $min => $empty,
            count($v) > $max => 'That is too many lines',
            default => null,
        }, $empty, function ($rows) use ($fields) {
            foreach ($rows as $i => $row) {
                try {
                    $rows[$i] = Input::check(is_array($row) ? $row : [], $fields);
                } catch (Bad $e) {
                    throw new Bad('Line '.($i + 1).': '.$e->getMessage());
                }
            }

            return $rows;
        });
    }

    /** A list of plain values, all from $choices when given. */
    public static function many(?array $choices = null, int $min = 0, int $max = 20): self
    {
        return new self(fn ($v) => is_array($v) && array_is_list($v) && count($v) >= $min && count($v) <= $max && (! $choices || ! array_diff($v, $choices)) ? null : '');
    }

    /** A group of fields. */
    public static function group(array $fields): self
    {
        return new self(fn ($v) => is_array($v) ? null : '', '', fn ($v) => Input::check($v, $fields));
    }
}

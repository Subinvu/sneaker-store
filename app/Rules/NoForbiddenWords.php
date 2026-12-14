<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoForbiddenWords implements ValidationRule
{
    /**
     * Danh sách từ khóa cấm trên hệ thống bán Sneaker chính hãng.
     *
     * @var array<int, string>
     */
    private array $forbiddenWords;

    /**
     * @param  array<int, string>  $extraWords
     */
    public function __construct(array $extraWords = [])
    {
        $defaults = [
            'fake',
            'super fake',
            'superfake',
            'rep 1:1',
            'rep1:1',
            'replica',
            'hàng nhái',
            'hang nhai',
            'hàng giả',
            'hang gia',
            'hàng lậu',
            'hang lau',
            'siêu cấp',
            'sieu cap',
            'lừa đảo',
            'lua dao',
            'scam',
        ];

        $this->forbiddenWords = array_values(array_unique(array_merge($defaults, $extraWords)));
    }

    /**
     * Chạy quy tắc kiểm tra không phân biệt hoa/thường.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $normalized = mb_strtolower($value, 'UTF-8');

        foreach ($this->forbiddenWords as $word) {
            $needle = mb_strtolower($word, 'UTF-8');

            if (str_contains($normalized, $needle)) {
                $fail("Trường :attribute không được chứa từ khóa cấm \"{$word}\".");

                return;
            }
        }
    }
}

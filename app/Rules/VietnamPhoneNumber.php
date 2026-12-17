<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class VietnamPhoneNumber implements ValidationRule
{
    /**
     * Regex chuẩn quy hoạch đầu số di động Việt Nam (Bộ TT&TT, gồm cả các mạng ảo MVNO):
     * - Viettel: 032–039, 086, 096–098
     * - VinaPhone: 081–085, 088, 091, 094
     * - MobiFone: 070, 076–079, 089, 090, 093
     * - Vietnamobile: 052, 056, 058, 092
     * - Gmobile: 059, 099
     * - MVNO: 055 (Wintel/FPT), 087 (iTel)...
     */
    public const PATTERN = '/^0(3[2-9]|5[25689]|7[06-9]|8[1-9]|9[0-9])[0-9]{7}$/';

    /**
     * Chuẩn hóa số điện thoại nhập vào (bỏ khoảng trắng, dấu chấm, gạch ngang, ngoặc đơn; đổi +84 -> 0).
     * Nếu chuỗi chỉ toàn ký tự phân tách (VD: "........") thì giữ nguyên để quy tắc kiểm tra báo lỗi.
     */
    public static function normalize(?string $value): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        $cleaned = preg_replace('/[\s.\-()]+/', '', $trimmed) ?? $trimmed;
        if ($cleaned === '') {
            return $trimmed;
        }

        if (str_starts_with($cleaned, '+84')) {
            $cleaned = '0' . substr($cleaned, 3);
        }

        return $cleaned;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $normalized = self::normalize($value) ?? '';

        if (! preg_match(self::PATTERN, $normalized)) {
            $fail('Số điện thoại không hợp lệ.');
        }
    }
}

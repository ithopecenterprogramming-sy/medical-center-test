<?php

namespace App\Support;

/** توحيد النصوص المدخلة قبل الحفظ والمقارنة */
class Text
{
    public static function digits(string $value): string
    {
        return strtr($value, array_combine(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            [...range(0, 9), ...range(0, 9)],
        ));
    }

    public static function phone(string $value): string
    {
        return preg_replace('/[\s\-().]+/u', '', self::digits($value));
    }

    public static function squish(string $value): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $value));
    }

    /** مفتاح مقارنة الأسماء: يتجاهل الهمزات والتشكيل والتطويل وحالة الأحرف والمسافات الزائدة */
    public static function key(string $name): string
    {
        $name = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $name);
        $name = strtr($name, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']);

        return mb_strtolower(self::squish($name));
    }
}

<?php
namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

abstract class BaseFactory extends Factory
{
    // Returns a millisecond timestamp, $daysAgo ± $variance seconds
    protected function ms(int $daysAgo = 0, int $variance = 3600): int
    {
        return (int)((time() - $daysAgo * 86400 + rand(-$variance, 0)) * 1000);
    }

    // Returns a YYYY-MM-DD string, $daysAgo ± $variance days
    protected function day(int $daysAgo = 0, int $variance = 0): string
    {
        return date('Y-m-d', time() - ($daysAgo + rand(0, max(0, $variance))) * 86400);
    }

    protected static function arabicName(): string
    {
        static $first = [
            'أحمد', 'محمد', 'عمر', 'علي', 'خالد', 'يوسف', 'إبراهيم', 'سالم',
            'ناصر', 'جمال', 'وليد', 'سامي', 'باسم', 'نضال', 'رامي', 'طارق',
            'فاطمة', 'سارة', 'ريم', 'هند', 'نور', 'مريم', 'لينا', 'رنا',
            'سمر', 'دينا', 'رولا', 'منى', 'آية', 'إيمان', 'هبة', 'رهف',
        ];
        static $last = [
            'العلي', 'الأحمد', 'الخالد', 'النمر', 'الشمري', 'الحربي',
            'السلمي', 'العمري', 'الزهراني', 'الغامدي', 'الحسن', 'السعد',
            'الراشد', 'المصري', 'النجار', 'قاسم', 'عيسى', 'صالح', 'حمدان',
            'أبو عمر', 'أبو خالد', 'أبو سالم', 'الجابر', 'المحمد',
        ];
        return $first[array_rand($first)] . ' ' . $last[array_rand($last)];
    }

    protected static function arabicPhone(): string
    {
        $prefixes = ['050', '052', '053', '054', '055', '056', '057', '058', '059'];
        return $prefixes[array_rand($prefixes)] . rand(1000000, 9999999);
    }

    protected static function arabicAddress(): string
    {
        static $streets = [
            'شارع الوحدة', 'حي الزهور', 'شارع النجوم', 'المنطقة الصناعية',
            'حي الرياض', 'شارع البحر', 'شارع القدس', 'حي الأمل',
            'شارع النخيل', 'حي السلام', 'شارع الجمهورية', 'المدينة القديمة',
        ];
        return $streets[array_rand($streets)] . ', بناية ' . rand(1, 50);
    }
}

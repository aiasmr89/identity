<?php

namespace App\Services;

readonly final class CleanInputService
{
    protected array $availableFilters;
    protected array $defaultFilters;

    public function __construct()
    {
        $this->availableFilters = [
            'stripslashes' => fn($v) => is_string($v) ? stripslashes($v) : $v,
            'strip_tags' => fn($v) => is_string($v) ? strip_tags($v) : $v,
            'trim' => fn($v) => is_string($v) ? trim($v) : $v,
            'htmlspecialchars' => fn($v) => is_string($v) ? htmlspecialchars($v, ENT_QUOTES, 'UTF-8') : $v,
            'editor' => function ($v) {
                if (!is_string($v)) {
                    return $v;
                }
                $allowedTags = '<p><a><b><i><u><strong><em><ul><ol><li><br><hr>';
                return strip_tags($v, $allowedTags);
            },
        ];

        $this->defaultFilters = ['stripslashes', 'strip_tags', 'trim', 'htmlspecialchars'];
    }

    /**
     * پاکسازی مقدار یا آرایه ورودی با قوانین مشخص
     *
     * @param mixed $input مقدار یا آرایه ورودی
     * @param array $rules قوانین پاکسازی به صورت ['field' => ['filter1', 'filter2']]
     * @param array|null $defaultFilters فیلترهای پیش‌فرض (اگر ندادید از تنظیمات داخلی استفاده می‌شود)
     * @return mixed مقدار یا آرایه پاکسازی شده
     */
    public function clean(mixed $input, array $rules = [], ?array $defaultFilters = null): mixed
    {
        $defaultFilters = $defaultFilters ?? $this->defaultFilters;

        if (is_array($input)) {
            $cleaned = [];

            foreach ($input as $key => $value) {
                $filters = $rules[$key] ?? $defaultFilters;

                if (is_array($value)) {
                    $cleaned[$key] = $this->clean($value, [], $filters);
                } else {
                    $cleaned[$key] = $this->applyFilters($value, $filters);
                }
            }

            return $cleaned;
        }

        return $this->applyFilters($input, $defaultFilters);
    }

    /**
     * اعمال فیلترها روی مقدار داده شده
     */
    protected function applyFilters(mixed $value, array $filters): mixed
    {
        foreach ($filters as $filter) {
            if (isset($this->availableFilters[$filter])) {
                $value = ($this->availableFilters[$filter])($value);
            }
        }
        return $value;
    }
}


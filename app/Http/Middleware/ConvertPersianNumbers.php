<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ConvertPersianNumbers
{
    private array $persianNumbers = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    private array $arabicNumbers = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    private array $englishNumbers = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    public function handle(Request $request, Closure $next)
    {
        $this->convertNumbers($request);
        return $next($request);
    }

    private function convertNumbers(Request $request)
    {
        $input = $request->all();
        $convertedInput = $this->convertArrayNumbers($input);

        // جایگزینی داده‌های request
        $request->replace($convertedInput);
    }

    private function convertArrayNumbers($data)
    {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->convertArrayNumbers($value);
            }
        } elseif (is_string($data)) {
            $data = str_replace(array(...$this->persianNumbers, ...$this->arabicNumbers), array(...$this->englishNumbers, ...$this->englishNumbers), $data);
        }

        return $data;
    }
}

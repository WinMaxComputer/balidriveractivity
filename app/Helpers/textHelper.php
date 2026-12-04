<?php
use Illuminate\Support\Facades\Session;

function mediaPhotoUrl(string $directory, string $name): string
{
    return \App\Support\MediaPhotos::url($directory, $name);
}

function mediaContentUrls(?string $content): string
{
    return \App\Support\MediaPhotos::contentUrls($content);
}

if( !function_exists('cutText') )
{
    function cutText($text, $length, $mode = 2)
    {
        if ($mode != 1)
        {
            $char = $text[$length - 1];
            switch($mode)
            {
                case 2: 
                    while($char != ' ') {
                        $char = $text[--$length];
                    }
                case 3:
                    while($char != ' ') {
                        $char = $text[++$length];
                    }
            }
        }
        return substr($text, 0, $length);
    }
}
if( !function_exists('convertPrice') )
{
    function convertPrice($price, $toCurrency)
    {
        $rate = Session::get('currency_rate', 1);
        // if ($fromCurrency === $toCurrency) {
        //     return $price;
        // }
        if ($toCurrency === 'USD') {
            return round($price, 2);
        }
        return round($price * $rate, -3);
    }
}

if( !function_exists('discountedPrice') )
{
    function discountedPrice($price, $percent)
    {
        $percent = max(0, min(100, (int) $percent));
        return round((float) $price * (100 - $percent) / 100, 2);
    }
}

if (!function_exists('travelerDiscountPercent')) {
    function travelerDiscountPercent($service, int $travelers = 1): int
    {
        if ($travelers >= 4) {
            return max(0, min(100, (int) ($service->discount_percent_4_plus ?? 0)));
        }

        if ($travelers >= 2) {
            return max(0, min(100, (int) ($service->discount_percent_2_3 ?? 0)));
        }

        return max(0, min(100, (int) ($service->discount_percent ?? 0)));
    }
}

function group_by($key, $data) {
    $result = array();

    foreach($data as $val) {
        if(array_key_exists($key, $val)){
            $result[$val[$key]][] = $val;
        }else{
            $result[""][] = $val;
        }
    }

    return $result;
}
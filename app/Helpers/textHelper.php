<?php
use Illuminate\Support\Facades\Session;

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
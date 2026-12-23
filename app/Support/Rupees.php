<?php

namespace App\Support;

/** Money is stored as integer paise and shown in rupees with Indian digit grouping. */
class Rupees
{
    public static function format(int $paise): string
    {
        $rupees = (string) intdiv($paise, 100);
        $grouped = preg_replace('/\B(?=(\d{2})+(?=\d{3}$))/', ',', substr($rupees, 0, -3).substr($rupees, -3));
        $grouped = strlen($rupees) > 3 ? substr($grouped, 0, -3).','.substr($grouped, -3) : $rupees;
        $rest = $paise % 100;

        return '₹'.$grouped.($rest ? '.'.str_pad((string) $rest, 2, '0', STR_PAD_LEFT) : '');
    }
}

<?php

function validatePhone(string $number): array
{
    if (!preg_match('/^[0-9]{6}$/', $number)) {
        return ["error" => "Telefon numarası 6 basamaklı ve sadece rakamlardan oluşmalıdır."];
    }

    $digits = array_map('intval', str_split($number));

    // Kural 1: En az bir tane 0'dan farklı rakam bulunmalı
    $hasNonZeroDigit = array_sum($digits) > 0;

    // Kural 2: İlk üç basamağın toplamı = son üç basamağın toplamı
    $sumFirst = $digits[0] + $digits[1] + $digits[2];
    $sumLast  = $digits[3] + $digits[4] + $digits[5];
    $sumFirstEqualsLast = ($sumFirst === $sumLast);

    // Kural 3: Tek sıradaki basamakların toplamı = çift sıradaki basamakların toplamı
    $sumOdd  = $digits[0] + $digits[2] + $digits[4]; // a1 + a3 + a5
    $sumEven = $digits[1] + $digits[3] + $digits[5]; // a2 + a4 + a6
    $sumOddEqualsEven = ($sumOdd === $sumEven);

    $isValid = $hasNonZeroDigit && $sumFirstEqualsLast && $sumOddEqualsEven;

    return [
        "number" => $number,
        "rules" => [
            "hasNonZeroDigit"   => $hasNonZeroDigit,
            "sumFirstEqualsLast"=> $sumFirstEqualsLast,
            "sumOddEqualsEven"  => $sumOddEqualsEven
        ],
        "isValid" => $isValid
    ];
}

/**
 * Kasaba kurallarına uyan toplam farklı telefon numarası sayısını hesaplar.
 * 000000'dan 999999'a kadar tüm numaraları dener.
 */
function countValidPhones(): int
{
    $count = 0;
    for ($i = 0; $i <= 999999; $i++) {
        $num = str_pad((string)$i, 6, '0', STR_PAD_LEFT);
        $result = validatePhone($num);
        if (!isset($result["error"]) && $result["isValid"] === true) {
            $count++;
        }
    }
    return $count;
}

<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The developer's credit printed at the bottom of every receipt, invoice, slip, quotation and statement.
 * It is fixed in the program on purpose: it is not a setting, so nobody in the shop (Administrator included) can change or remove it.
 */
final class DeveloperCredit
{
    public const BY = 'Software Designed and Developed by';

    public const NAME = 'Engr. Syed Intissar Mehdi';

    public const PHONE = '0319-0855540';

    public static function line(): string
    {
        return self::BY.' '.self::NAME.' · Contact No '.self::PHONE;
    }
}

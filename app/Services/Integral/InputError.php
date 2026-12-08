<?php

declare(strict_types=1);

namespace App\Services\Integral;

/** Format input salah (bukan angka, kosong, dst). */
class InputError extends \InvalidArgumentException
{
}

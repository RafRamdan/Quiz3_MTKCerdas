<?php

declare(strict_types=1);

namespace App\Services\Integral;

/** Angka valid, tetapi tidak didukung oleh templat integral. */
class UnsupportedInput extends InputError
{
}

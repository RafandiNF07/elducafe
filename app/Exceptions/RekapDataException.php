<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Dilempar saat data transaksi untuk rekapitulasi gagal diambil (UC-06 E1).
 */
class RekapDataException extends RuntimeException {}

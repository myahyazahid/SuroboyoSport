<?php

namespace App\Exceptions;

use RuntimeException;

/** Slot yang dipilih sudah tidak tersedia (diambil orang lain, lewat jam, atau di luar jam buka). */
class SlotUnavailableException extends RuntimeException {}

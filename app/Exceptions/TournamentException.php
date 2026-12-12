<?php

namespace App\Exceptions;

use InvalidArgumentException;

/** Aksi turnamen tidak bisa dilakukan; pesannya aman ditampilkan ke pengguna. */
class TournamentException extends InvalidArgumentException {}

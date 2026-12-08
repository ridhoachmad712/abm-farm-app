<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan bisnis; pesannya ditampilkan langsung ke pengguna. */
class BusinessRuleException extends RuntimeException {}

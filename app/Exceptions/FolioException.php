<?php

namespace App\Exceptions;

use DomainException;

/** Pelanggaran aturan folio/pembayaran/check-in/out; pesannya ramah untuk ditampilkan ke pengguna. */
class FolioException extends DomainException {}

<?php

namespace Modules\OrderModule\app\Support;

use RuntimeException;

// the PDF is password protected / encrypted: the upload is refused
class PdfEncryptedException extends RuntimeException {}

<?php

namespace App\Domain\Communications;

use LogicException;

// Only application-authored, non-secret messages may use this exception.
class MicrosoftMailException extends LogicException {}

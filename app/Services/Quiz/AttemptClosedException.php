<?php

namespace App\Services\Quiz;

use RuntimeException;

/** The attempt is no longer accepting answers (submitted, or past its deadline plus grace). */
class AttemptClosedException extends RuntimeException {}

<?php

namespace App\Services\Media;

use RuntimeException;

/**
 * Thrown when an upload fails validation. The message is safe to show to admins.
 */
class ImageValidationException extends RuntimeException {}

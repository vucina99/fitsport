<?php

namespace App\Services\Translation;

use RuntimeException;

/**
 * Translation failed or provider unavailable. Messages must never contain
 * the content being translated (they end up in logs).
 */
class TranslationException extends RuntimeException {}

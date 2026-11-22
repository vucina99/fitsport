<?php

namespace App\Contracts;

/**
 * Models whose listed (translatable) attributes contain rich HTML. The
 * RichTextObserver sanitizes these fields for every locale before saving.
 */
interface HasRichText
{
    /**
     * @return list<string>
     */
    public function richTextFields(): array;
}

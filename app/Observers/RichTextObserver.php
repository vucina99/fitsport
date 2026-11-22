<?php

namespace App\Observers;

use App\Contracts\HasRichText;
use App\Support\Html\RichTextSanitizer;
use Illuminate\Database\Eloquent\Model;

/**
 * Defense in depth: rich HTML fields are sanitized for every locale right
 * before saving, regardless of which controller or job wrote them.
 */
class RichTextObserver
{
    public function __construct(private readonly RichTextSanitizer $sanitizer) {}

    public function saving(Model $model): void
    {
        if (! $model instanceof HasRichText) {
            return;
        }

        foreach ($model->richTextFields() as $field) {
            if (! $model->isDirty($field)) {
                continue;
            }

            if (method_exists($model, 'isTranslatableAttribute') && $model->isTranslatableAttribute($field)) {
                foreach ($model->getTranslations($field) as $locale => $html) {
                    if (is_string($html)) {
                        $model->setTranslation($field, $locale, $this->sanitizer->sanitize($html));
                    }
                }

                continue;
            }

            $value = $model->getAttribute($field);

            if (is_string($value)) {
                $model->setAttribute($field, $this->sanitizer->sanitize($value));
            }
        }
    }
}

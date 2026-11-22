<?php

namespace App\Http\Resources\Admin;

use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin JSON shape of a media item, used by the MediaPicker endpoint and the
 * JSON upload response. Contains no uploader details.
 *
 * @mixin Media
 */
class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'thumb' => $this->variantUrl('sm'),
            'alt' => [
                'sr' => $this->getTranslation('alt', 'sr', false) ?: null,
                'en' => $this->getTranslation('alt', 'en', false) ?: null,
            ],
            'width' => $this->width,
            'height' => $this->height,
            'collection' => $this->collection->value,
            'collection_label' => $this->collection->label(),
            'location_id' => $this->location_id,
            'is_demo' => $this->is_demo,
        ];
    }
}

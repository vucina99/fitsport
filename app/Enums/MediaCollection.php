<?php

namespace App\Enums;

/**
 * What an uploaded image is for. Club photos are files in public/img
 * (resources/content/gallery.php), so the only uploads are news covers.
 */
enum MediaCollection: string
{
    /** A news cover, centre-cropped to 16:9 on upload. */
    case News = 'news';
    case General = 'general';
}

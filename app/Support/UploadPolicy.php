<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Upload constraints driven by System Settings (uploads.*).
 */
class UploadPolicy
{
    /**
     * Allowed media payload types based on admin toggles.
     *
     * @return array<int, string>
     */
    public static function types(): array
    {
        $types = [];

        if (Setting::get('uploads.allow_photos', true)) {
            $types[] = 'photo';
        }
        if (Setting::get('uploads.allow_videos', true)) {
            $types[] = 'video';
        }
        if (Setting::get('uploads.allow_pdfs', true)) {
            $types[] = 'pdf';
        }

        return $types !== [] ? $types : ['photo', 'video', 'pdf'];
    }

    /**
     * Maximum number of files accepted per upload batch.
     */
    public static function maxFiles(): int
    {
        return max(1, (int) Setting::get('uploads.max_files', 10));
    }

    /**
     * Largest configured per-file size cap, in bytes (pre-base64).
     */
    public static function maxFileBytes(): int
    {
        $mb = max(
            (int) Setting::get('uploads.max_image_mb', 5),
            (int) Setting::get('uploads.max_video_mb', 25),
            (int) Setting::get('uploads.max_doc_mb', 10),
        );

        return $mb * 1048576;
    }

    /**
     * Validation cap for a base64 `data` string (base64 inflates ~4/3).
     */
    public static function maxBase64Length(): int
    {
        return (int) ceil(static::maxFileBytes() * 4 / 3) + 4096;
    }

    /**
     * data-* attributes for the media uploader component.
     *
     * @return array<string, string>
     */
    public static function dataAttributes(): array
    {
        $types = static::types();

        return [
            'data-allow-photos' => in_array('photo', $types, true) ? 'true' : 'false',
            'data-allow-videos' => in_array('video', $types, true) ? 'true' : 'false',
            'data-allow-pdf' => in_array('pdf', $types, true) ? 'true' : 'false',
            'data-max-image-mb' => (string) Setting::get('uploads.max_image_mb', 5),
            'data-max-video-mb' => (string) Setting::get('uploads.max_video_mb', 25),
            'data-max-doc-mb' => (string) Setting::get('uploads.max_doc_mb', 10),
            'data-max-files' => (string) static::maxFiles(),
        ];
    }
}

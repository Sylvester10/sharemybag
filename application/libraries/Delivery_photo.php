<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** Store only a resized, re-encoded image. Discard upload metadata and filenames. */
class Delivery_photo
{
    public function encode($path)
    {
        if (!is_file($path) || filesize($path) > 5 * 1024 * 1024) { return null; }
        $info = @getimagesize($path);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)
            || $info[0] * $info[1] > 16000000 || max($info[0], $info[1]) > 10000) {
            return null;
        }
        $source = @imagecreatefromstring(file_get_contents($path));
        if (!$source) { return null; }
        $scale = min(1, 1600 / max($info[0], $info[1]));
        $width = max(1, (int) round($info[0] * $scale));
        $height = max(1, (int) round($info[1] * $scale));
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
        unset($source);
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($path)['Orientation'] ?? 1;
            $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
            if ($angle) { $image = imagerotate($image, $angle, 0); }
        }
        // Allow for base64 overhead on hosts with a 1 MiB database packet limit.
        foreach ([85, 70, 50, 35] as $quality) {
            ob_start();
            imagejpeg($image, null, $quality);
            $jpeg = ob_get_clean();
            if ($jpeg && strlen($jpeg) <= 700000) { return base64_encode($jpeg); }
        }
        return null;
    }
}

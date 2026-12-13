<?php
/*
 * AI declaration
 * check() (real file type): helping by AI, AI explained it to me.
 * saveAll(): AI helped me understand, I tested it.
 */
// Photo upload
class PhotoHelper
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public static function dir(string $folder): string
    {
        return dirname(__DIR__) . '/images/' . $folder . '/';
    }

    // Check photos
    public static function check(?array $upload, int $alreadyThere, int $min, int $max): array
    {
        $files = [];
        if (is_array($upload) && isset($upload['error']) && !is_array($upload['error'])) {
            $upload = ['error' => [$upload['error']], 'tmp_name' => [$upload['tmp_name']]];
        }
        $codes = (is_array($upload) && isset($upload['error']) && is_array($upload['error'])) ? $upload['error'] : [];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($codes as $i => $code) {
            if ($code === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
                return [[], msg('photo.err_size', ['mb' => UPLOAD_MAX_BYTES / 1048576])];
            }
            if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name'][$i])) {
                return [[], msg('photo.err_upload')];
            }
            $tmp = $upload['tmp_name'][$i];
            if (filesize($tmp) > UPLOAD_MAX_BYTES) {
                return [[], msg('photo.err_size', ['mb' => UPLOAD_MAX_BYTES / 1048576])];
            }
            // Real type
            $mime = $finfo->file($tmp);
            $info = isset(self::TYPES[$mime]) ? @getimagesize($tmp) : false;
            if ($info === false || $info[0] < 200 || $info[1] < 200 || $info[0] > 8000 || $info[1] > 8000) {
                return [[], msg('photo.err_type')];
            }
            $files[] = ['tmp' => $tmp, 'ext' => self::TYPES[$mime]];
        }
        if ($alreadyThere + count($files) > $max) {
            return [[], msg('photo.err_count', ['max' => $max])];
        }
        if ($alreadyThere + count($files) < $min) {
            return [[], msg('photo.err_needed', ['min' => $min])];
        }
        return [$files, null];
    }

    // Random name
    public static function save(array $file, string $folder): string
    {
        $name = bin2hex(random_bytes(16)) . '.' . $file['ext'];
        if (!move_uploaded_file($file['tmp'], self::dir($folder) . $name)) {
            throw new RuntimeException('Could not save the photo.');
        }
        return $name;
    }

    // Save files
    public static function saveAll(array $files, string $folder): ?array
    {
        $names = [];
        try {
            foreach ($files as $f) {
                $names[] = self::save($f, $folder);
            }
        } catch (RuntimeException $e) {
            error_log('Upload failed in images/' . $folder . ' (is the folder writable?)');
            foreach ($names as $n) {
                self::delete($n, $folder);
            }
            return null;
        }
        return $names;
    }

    // Delete photo
    public static function delete(string $name, string $folder): void
    {
        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|mp4|webm)$/', $name) && is_file(self::dir($folder) . $name)) {
            unlink(self::dir($folder) . $name);
        }
    }
}

<?php
require_once dirname(__DIR__) . '/classes/SettingsClass.php';
require_once __DIR__ . '/PhotoHelper.php';

class SettingsController
{
    private const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];

    private SettingsClass $settings;

    public function __construct()
    {
        $this->settings = new SettingsClass();
    }

    public function all(): array
    {
        return $this->settings->all();
    }

    // Settings form
    public static function validate(array $post): array
    {
        $txt = fn (string $k, int $max): string => mb_substr(preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($post[$k] ?? '')))), 0, $max);
        $num = fn (string $k): string => preg_replace('/[\s.,]/u', '', trim((string) ($post[$k] ?? '')));
        $d = [
            'business_name' => $txt('business_name', 40), 'tagline_fr' => $txt('tagline_fr', 80), 'tagline_en' => $txt('tagline_en', 80),
            'phone' => preg_replace('/[\s.\-()]/u', '', $txt('phone', 20)), 'whatsapp' => preg_replace('/\D/u', '', $txt('whatsapp', 20)),
            'email' => strtolower($txt('email', 190)), 'address' => $txt('address', 160),
            'deposit_percent' => $num('deposit_percent'), 'delivery_fee' => $num('delivery_fee'),
            'import_fee' => $num('import_fee'), 'paperwork_fee' => $num('paperwork_fee'),
            'note_fr' => $txt('note_fr', 200), 'note_en' => $txt('note_en', 200),
            'facebook' => $txt('facebook', 200), 'instagram' => $txt('instagram', 200), 'tiktok' => $txt('tiktok', 200),
        ];
        $e = [];
        if (mb_strlen($d['business_name']) < 2) {
            $e['business_name'] = msg('set.err_name');
        }
        foreach (['tagline_fr', 'tagline_en'] as $k) {
            if (mb_strlen($d[$k]) < 3) {
                $e[$k] = msg('veh.err_tagline');
            }
        }
        if ($d['phone'] !== '' && !preg_match('/^\+?\d{8,15}$/', $d['phone'])) {
            $e['phone'] = msg('reg.err_phone');
        }
        if ($d['whatsapp'] !== '' && !preg_match('/^\d{8,15}$/', $d['whatsapp'])) {
            $e['whatsapp'] = msg('reg.err_phone');
        }
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $e['email'] = msg('reg.err_email');
        }
        if (!preg_match('/^\d{1,3}$/', $d['deposit_percent']) || (int) $d['deposit_percent'] < 1 || (int) $d['deposit_percent'] > 100) {
            $e['deposit_percent'] = msg('set.err_percent');
        }
        foreach (['delivery_fee', 'import_fee', 'paperwork_fee'] as $k) {
            if (!preg_match('/^\d{1,9}$/', $d[$k])) {
                $e[$k] = msg('set.err_fee');
            }
        }
        // Social links
        $hosts = ['facebook' => 'facebook.com', 'instagram' => 'instagram.com', 'tiktok' => 'tiktok.com'];
        foreach ($hosts as $k => $host) {
            $h = strtolower((string) parse_url($d[$k], PHP_URL_HOST));
            if ($d[$k] !== '' && (!str_starts_with($d[$k], 'https://') || ($h !== $host && !str_ends_with($h, '.' . $host)))) {
                $e[$k] = msg('set.err_link', ['site' => $host]);
            }
        }
        return [$d, $e];
    }

    public function save(array $d): void
    {
        foreach ($d as $k => $v) {
            $this->settings->set($k, (string) $v);
        }
    }

    // Home picture
    public function saveHero(?array $upload): ?string
    {
        if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        [$files, $err] = PhotoHelper::check($upload, 0, 1, 1);
        if ($err !== null) {
            return $err;
        }
        $names = PhotoHelper::saveAll($files, 'site');
        if ($names === null) {
            return msg('photo.err_save');
        }
        $old = $this->settings->all()['hero_image'] ?? '';
        $this->settings->set('hero_image', $names[0]);
        if ($old !== '') {
            PhotoHelper::delete($old, 'site');
        }
        return null;
    }

    public function removeHero(): void
    {
        $old = $this->settings->all()['hero_image'] ?? '';
        $this->settings->set('hero_image', '');
        if ($old !== '') {
            PhotoHelper::delete($old, 'site');
        }
    }

    // Home video
    public static function checkVideo(?array $up): array
    {
        if (!is_array($up) || ($up['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if (in_array($up['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($up['error'] === UPLOAD_ERR_OK && filesize($up['tmp_name']) > VIDEO_MAX_BYTES)) {
            return [null, msg('set.err_video_size', ['mb' => VIDEO_MAX_BYTES / 1048576])];
        }
        if ($up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
            return [null, msg('photo.err_upload')];
        }
        // Real type
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($up['tmp_name']);
        if (!isset(self::VIDEO_TYPES[$mime])) {
            return [null, msg('set.err_video_type')];
        }
        return [['tmp' => $up['tmp_name'], 'ext' => self::VIDEO_TYPES[$mime]], null];
    }

    // Save video
    public function saveVideo(array $file, string $key = 'hero_video'): bool
    {
        $names = PhotoHelper::saveAll([$file], 'media');
        if ($names === null) {
            return false;
        }
        $old = $this->settings->all()[$key] ?? '';
        $this->settings->set($key, $names[0]);
        if ($old !== '') {
            PhotoHelper::delete($old, 'media');
        }
        return true;
    }

    public function removeVideo(string $key = 'hero_video'): void
    {
        $old = $this->settings->all()[$key] ?? '';
        $this->settings->set($key, '');
        if ($old !== '') {
            PhotoHelper::delete($old, 'media');
        }
    }
}

<?php
require_once dirname(__DIR__) . '/classes/VehicleClass.php';
require_once __DIR__ . '/PhotoHelper.php';

class VehicleController
{
    public const DRIVES = ['2wd', '4wd', 'awd'];
    public const FUELS = ['petrol', 'diesel', 'hybrid', 'electric'];
    public const GEARS = ['automatic', 'manual'];
    public const SORTS = ['featured', 'price_up', 'price_down', 'seats'];

    private VehicleClass $vehicles;

    public function __construct()
    {
        $this->vehicles = new VehicleClass();
    }

    // Read filters
    public function shop(array $get): array
    {
        $f = [
            'q'     => mb_substr(trim(strip_tags((string) ($get['q'] ?? ''))), 0, 60),
            'seats' => in_array((int) ($get['seats'] ?? 0), [5, 7], true) ? (int) $get['seats'] : 0,
            'drive' => in_array($get['drive'] ?? '', self::DRIVES, true) ? $get['drive'] : '',
            'fuel'  => in_array($get['fuel'] ?? '', self::FUELS, true) ? $get['fuel'] : '',
            'max'   => max(0, min(999999999, (int) preg_replace('/\D/u', '', (string) ($get['max'] ?? '')))),
            'sort'  => in_array($get['sort'] ?? '', self::SORTS, true) ? $get['sort'] : 'featured',
        ];
        return [$f, $this->vehicles->getShop($f['q'], $f['seats'], $f['drive'], $f['fuel'], $f['max'], $f['sort'])];
    }

    public function featured(): array
    {
        return $this->vehicles->getFeatured();
    }

    public function get(int $id): ?array
    {
        return $this->vehicles->get($id);
    }

    public function getOnline(int $id): ?array
    {
        return $this->vehicles->getOnline($id);
    }

    public function all(): array
    {
        return $this->vehicles->getAll();
    }

    public function forSelect(): array
    {
        return $this->vehicles->getForSelect();
    }

    public function photos(int $id): array
    {
        return $this->vehicles->getPhotos($id);
    }

    // View count
    public function countView(int $id): void
    {
        $_SESSION['viewed'] ??= [];
        if (!is_admin() && !in_array($id, $_SESSION['viewed'], true)) {
            $_SESSION['viewed'][] = $id;
            $this->vehicles->addView($id);
        }
    }

    // Clean lines
    private static function lines(string $text, int $max): string
    {
        $rows = array_filter(array_map(fn ($r) => mb_substr(preg_replace('/\s+/u', ' ', trim($r)), 0, 80), preg_split('/\R/u', strip_tags($text))), fn ($r) => $r !== '');
        return implode("\n", array_slice(array_values($rows), 0, $max));
    }

    public static function slugify(string $name): string
    {
        $s = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name);
        return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    }

    // Vehicle form
    // JETOUR models
    public const MODELS = ['Dashing', 'X50', 'X70', 'X70 Plus', 'X90 Plus', 'T1', 'T2', 'G700'];

    // Split name
    public static function splitName(string $name): array
    {
        $models = self::MODELS;
        usort($models, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));   // longest first
        foreach ($models as $m) {
            $prefix = 'Jetour ' . $m;
            if (strcasecmp(mb_substr($name, 0, mb_strlen($prefix)), $prefix) === 0) {
                $rest = trim(mb_substr($name, mb_strlen($prefix)));
                if ($rest === '' || preg_match('/^[\p{L}\p{N}]/u', $rest)) {
                    return [$m, $rest];
                }
            }
        }
        return [$name === '' ? '' : 'other', ''];
    }

    public function validate(array $post, int $id): array
    {
        $txt = fn (string $k, int $max): string => mb_substr(preg_replace('/\s+/u', ' ', trim(strip_tags((string) ($post[$k] ?? '')))), 0, $max);
        $int = fn (string $k): string => preg_replace('/[\s.,]/u', '', trim((string) ($post[$k] ?? '')));
        $d = [
            'name' => $txt('name', 80), 'tagline_fr' => $txt('tagline_fr', 120), 'tagline_en' => $txt('tagline_en', 120),
            'description_fr' => mb_substr(trim(strip_tags((string) ($post['description_fr'] ?? ''))), 0, 3000),
            'description_en' => mb_substr(trim(strip_tags((string) ($post['description_en'] ?? ''))), 0, 3000),
            'price' => $int('price'), 'cost_price' => $int('cost_price'), 'seats' => $int('seats'), 'stock' => $int('stock'), 'lead_days' => $int('lead_days'),
            'drive' => (string) ($post['drive'] ?? ''), 'fuel' => (string) ($post['fuel'] ?? ''), 'transmission' => (string) ($post['transmission'] ?? ''),
            'engine' => $txt('engine', 60), 'power' => $txt('power', 40),
            'features_fr' => self::lines((string) ($post['features_fr'] ?? ''), 12), 'features_en' => self::lines((string) ($post['features_en'] ?? ''), 12),
            'colours' => implode(', ', array_slice(array_filter(array_map(fn ($c) => mb_substr(trim(strip_tags($c)), 0, 30), explode(',', (string) ($post['colours'] ?? ''))), fn ($c) => $c !== ''), 0, 8)),
            'is_featured' => empty($post['is_featured']) ? 0 : 1,
            'status' => ($post['status'] ?? '') === 'hidden' ? 'hidden' : 'online',
        ];
        // Build name
        $d['model'] = (string) ($post['model'] ?? '');
        $d['version'] = $txt('version', 40);
        $e = [];
        if (in_array($d['model'], self::MODELS, true)) {
            if ($d['version'] !== '' && !preg_match('/^[\p{L}\p{N}][\p{L}\p{N} .+\/-]{0,39}$/u', $d['version'])) {
                $e['version'] = msg('veh.err_version');
            }
            $d['name'] = trim('Jetour ' . $d['model'] . ' ' . $d['version']);
        } elseif ($d['model'] !== 'other') {
            $e['model'] = msg('veh.err_model');
        }
        $d['slug'] = self::slugify($d['name']);
        if (isset($e['model'])) {
            $d['slug'] = '';
        } elseif (mb_strlen($d['name']) < 2) {
            $e['name'] = msg('veh.err_name');
        } elseif ($d['slug'] === '' || $this->vehicles->slugExists($d['slug'], $id)) {
            $e['name'] = msg('veh.err_name_taken');
        }
        foreach (['tagline_fr', 'tagline_en'] as $k) {
            if (mb_strlen($d[$k]) < 3) {
                $e[$k] = msg('veh.err_tagline');
            }
        }
        foreach (['description_fr', 'description_en'] as $k) {
            if (mb_strlen($d[$k]) < 20) {
                $e[$k] = msg('veh.err_description');
            }
        }
        // Price check
        if (!preg_match('/^[1-9]\d{0,9}$/', $d['price'])) {
            $e['price'] = msg('veh.err_price');
        }
        if ($d['cost_price'] !== '' && (!preg_match('/^\d{1,10}$/', $d['cost_price']) || (int) $d['cost_price'] >= (int) $d['price'])) {
            $e['cost_price'] = msg('veh.err_cost');
        }
        if (!preg_match('/^\d$/', $d['seats']) || (int) $d['seats'] < 2) {
            $e['seats'] = msg('veh.err_seats');
        }
        if (!preg_match('/^\d{1,3}$/', $d['stock'])) {
            $e['stock'] = msg('veh.err_stock');
        }
        if (!preg_match('/^\d{1,3}$/', $d['lead_days']) || (int) $d['lead_days'] < 1) {
            $e['lead_days'] = msg('veh.err_days');
        }
        if (!in_array($d['drive'], self::DRIVES, true)) {
            $e['drive'] = msg('veh.err_choose');
        }
        if (!in_array($d['fuel'], self::FUELS, true)) {
            $e['fuel'] = msg('veh.err_choose');
        }
        if (!in_array($d['transmission'], self::GEARS, true)) {
            $e['transmission'] = msg('veh.err_choose');
        }
        if (mb_strlen($d['engine']) < 2) {
            $e['engine'] = msg('veh.err_engine');
        }
        if (mb_strlen($d['power']) < 2) {
            $e['power'] = msg('veh.err_power');
        }
        if (!$e) {
            foreach (['price', 'seats', 'stock', 'lead_days'] as $k) {
                $d[$k] = (int) $d[$k];
            }
            $d['cost_price'] = $d['cost_price'] === '' ? null : (int) $d['cost_price'];
        }
        return [$d, $e];
    }

    // Save vehicle
    public function save(int $id, array $d, ?array $upload): array
    {
        $already = $id > 0 ? count($this->vehicles->getPhotos($id)) : 0;
        [$files, $err] = PhotoHelper::check($upload, $already, 1, UPLOAD_MAX_PER_VEHICLE);
        if ($err !== null) {
            return ['success' => false, 'error' => $err];
        }
        // Photos first
        $names = PhotoHelper::saveAll($files, 'vehicles');
        if ($names === null) {
            return ['success' => false, 'error' => msg('photo.err_save')];
        }
        if ($id > 0) {
            $this->vehicles->update($id, $d);
        } else {
            $id = $this->vehicles->add($d);
        }
        foreach ($names as $i => $name) {
            $this->vehicles->addPhoto($id, $name, $already + $i + 1);
        }
        return ['success' => true, 'id' => $id];
    }

    // Delete vehicle
    public function delete(int $id): array
    {
        $v = $this->vehicles->get($id);
        if ($v === null) {
            return ['success' => false, 'error' => 'msg.not_found'];
        }
        if ($this->vehicles->countOpenOrders($id) > 0) {
            return ['success' => false, 'error' => 'veh.err_in_use'];
        }
        $photos = $this->vehicles->getPhotos($id);
        $this->vehicles->delete($id);
        foreach ($photos as $p) {
            PhotoHelper::delete($p['file_name'], 'vehicles');
        }
        return ['success' => true, 'name' => $v['name']];
    }

    // Keep one photo
    public function deletePhoto(int $vehicleId, int $photoId): bool
    {
        $p = $this->vehicles->getPhoto($photoId, $vehicleId);
        if ($p === null || count($this->vehicles->getPhotos($vehicleId)) <= 1) {
            return false;
        }
        $this->vehicles->deletePhoto($photoId);
        PhotoHelper::delete($p['file_name'], 'vehicles');
        return true;
    }

    public function makeCover(int $vehicleId, int $photoId): bool
    {
        if ($this->vehicles->getPhoto($photoId, $vehicleId) === null) {
            return false;
        }
        $this->vehicles->makeCover($photoId, $vehicleId);
        return true;
    }
}

<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class VehicleClass extends Database
{
    private const COVER = '(SELECT file_name FROM jt_vehicle_photos ph WHERE ph.vehicle_id = v.id ORDER BY ph.sort_order, ph.id LIMIT 1) AS cover';

    // Vehicle list
    public function getShop(string $search, int $seats, string $drive, string $fuel, int $maxPrice, string $sort): array
    {
        $sql = 'SELECT v.*, ' . self::COVER . " FROM jt_vehicles v WHERE v.status = 'online'";
        $types = '';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (v.name LIKE ? OR v.tagline_fr LIKE ? OR v.tagline_en LIKE ?)';
            $like = '%' . $search . '%';
            $types .= 'sss';
            array_push($params, $like, $like, $like);
        }
        if ($seats > 0) {
            $sql .= ' AND v.seats >= ?';
            $types .= 'i';
            $params[] = $seats;
        }
        if ($drive !== '') {
            $sql .= ' AND v.drive = ?';
            $types .= 's';
            $params[] = $drive;
        }
        if ($fuel !== '') {
            $sql .= ' AND v.fuel = ?';
            $types .= 's';
            $params[] = $fuel;
        }
        if ($maxPrice > 0) {
            $sql .= ' AND v.price <= ?';
            $types .= 'i';
            $params[] = $maxPrice;
        }
        $sql .= match ($sort) {
            'price_up'   => ' ORDER BY v.price ASC',
            'price_down' => ' ORDER BY v.price DESC',
            'seats'      => ' ORDER BY v.seats DESC, v.price ASC',
            default      => ' ORDER BY v.is_featured DESC, v.id DESC',
        };
        return $this->fetchAll($sql, $types, ...$params);
    }

    public function getFeatured(int $limit = 4): array
    {
        return $this->fetchAll('SELECT v.*, ' . self::COVER . " FROM jt_vehicles v WHERE v.status = 'online' ORDER BY v.is_featured DESC, v.id DESC LIMIT ?", 'i', $limit);
    }

    public function get(int $id): ?array
    {
        return $this->fetchOne('SELECT v.*, ' . self::COVER . ' FROM jt_vehicles v WHERE v.id = ?', 'i', $id);
    }

    public function getOnline(int $id): ?array
    {
        return $this->fetchOne('SELECT v.*, ' . self::COVER . " FROM jt_vehicles v WHERE v.id = ? AND v.status = 'online'", 'i', $id);
    }

    public function getAll(): array
    {
        return $this->fetchAll('SELECT v.*, ' . self::COVER . ',
                    (SELECT COUNT(*) FROM jt_orders o WHERE o.vehicle_id = v.id AND o.status NOT IN (\'pending_payment\',\'cancelled\')) AS sold
               FROM jt_vehicles v ORDER BY v.id DESC');
    }

    public function getForSelect(): array
    {
        return $this->fetchAll("SELECT id, name FROM jt_vehicles WHERE status = 'online' ORDER BY name");
    }

    public function slugExists(string $slug, int $exceptId): bool
    {
        return $this->fetchOne('SELECT id FROM jt_vehicles WHERE slug = ? AND id <> ?', 'si', $slug, $exceptId) !== null;
    }

    public function add(array $d): int
    {
        $this->run('INSERT INTO jt_vehicles (name, slug, tagline_fr, tagline_en, description_fr, description_en, price, cost_price, seats, drive, fuel, transmission,
                    engine, power, features_fr, features_en, colours, stock, lead_days, is_featured, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                   'ssssssiiissssssssiiis', $d['name'], $d['slug'], $d['tagline_fr'], $d['tagline_en'], $d['description_fr'], $d['description_en'],
                   $d['price'], $d['cost_price'], $d['seats'], $d['drive'], $d['fuel'], $d['transmission'], $d['engine'], $d['power'],
                   $d['features_fr'], $d['features_en'], $d['colours'], $d['stock'], $d['lead_days'], $d['is_featured'], $d['status'])->close();
        return $this->lastId();
    }

    public function update(int $id, array $d): void
    {
        $this->run('UPDATE jt_vehicles SET name = ?, slug = ?, tagline_fr = ?, tagline_en = ?, description_fr = ?, description_en = ?, price = ?, cost_price = ?,
                    seats = ?, drive = ?, fuel = ?, transmission = ?, engine = ?, power = ?, features_fr = ?, features_en = ?, colours = ?, stock = ?,
                    lead_days = ?, is_featured = ?, status = ? WHERE id = ?',
                   'ssssssiiissssssssiiisi', $d['name'], $d['slug'], $d['tagline_fr'], $d['tagline_en'], $d['description_fr'], $d['description_en'],
                   $d['price'], $d['cost_price'], $d['seats'], $d['drive'], $d['fuel'], $d['transmission'], $d['engine'], $d['power'],
                   $d['features_fr'], $d['features_en'], $d['colours'], $d['stock'], $d['lead_days'], $d['is_featured'], $d['status'], $id)->close();
    }

    // Running orders
    public function countOpenOrders(int $id): int
    {
        return (int) $this->fetchOne("SELECT COUNT(*) AS n FROM jt_orders WHERE vehicle_id = ? AND status NOT IN ('completed','cancelled')", 'i', $id)['n'];
    }

    public function delete(int $id): void
    {
        $this->run('DELETE FROM jt_vehicles WHERE id = ?', 'i', $id)->close();
    }

    public function getPhotos(int $vehicleId): array
    {
        return $this->fetchAll('SELECT * FROM jt_vehicle_photos WHERE vehicle_id = ? ORDER BY sort_order, id', 'i', $vehicleId);
    }

    public function addPhoto(int $vehicleId, string $file, int $sort): void
    {
        $this->run('INSERT INTO jt_vehicle_photos (vehicle_id, file_name, sort_order) VALUES (?, ?, ?)', 'isi', $vehicleId, $file, $sort)->close();
    }

    public function getPhoto(int $photoId, int $vehicleId): ?array
    {
        return $this->fetchOne('SELECT * FROM jt_vehicle_photos WHERE id = ? AND vehicle_id = ?', 'ii', $photoId, $vehicleId);
    }

    public function deletePhoto(int $photoId): void
    {
        $this->run('DELETE FROM jt_vehicle_photos WHERE id = ?', 'i', $photoId)->close();
    }

    // Cover photo
    public function makeCover(int $photoId, int $vehicleId): void
    {
        $this->run('UPDATE jt_vehicle_photos SET sort_order = sort_order + 1 WHERE vehicle_id = ?', 'i', $vehicleId)->close();
        $this->run('UPDATE jt_vehicle_photos SET sort_order = 0 WHERE id = ? AND vehicle_id = ?', 'ii', $photoId, $vehicleId)->close();
    }

    // View count
    public function addView(int $id): void
    {
        $this->run('UPDATE jt_vehicles SET view_count = view_count + 1 WHERE id = ?', 'i', $id)->close();
    }
}

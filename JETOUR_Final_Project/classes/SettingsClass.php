<?php
require_once dirname(__DIR__) . '/core/db_class.php';

class SettingsClass extends Database
{
    public function all(): array
    {
        return array_column($this->fetchAll('SELECT skey, svalue FROM jt_settings'), 'svalue', 'skey');
    }

    public function set(string $key, string $value): void
    {
        $this->run('INSERT INTO jt_settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', 'ss', $key, $value)->close();
    }
}

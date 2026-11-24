<?php
require_once __DIR__ . '/../../includes/db.php';
class SystemConfigRepository {
    public function get($keys){if(!$keys)return array();$ph=implode(',',array_fill(0,count($keys),'?'));$st=db()->prepare("SELECT setting_key,setting_value FROM settings WHERE setting_key IN ($ph)");$st->execute(array_values($keys));$out=array();foreach($st->fetchAll() as $r)$out[$r['setting_key']]=$r['setting_value'];return $out;}
    public function save($values){$st=db()->prepare("INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)");foreach($values as $k=>$v)$st->execute(array($k,(string)$v));}
}

<?php
/** One local hierarchy for browser options, validation and formatted addresses. */
class StudentAddress {
    public static function data() {
        static $data;
        if ($data===null) {
            $path = __DIR__.'/../assets/geography/philippines.json';
            if (!is_file($path) || !is_readable($path)) throw new RuntimeException('The local geography data is missing or unreadable.');
            $json = file_get_contents($path);
            if ($json === false) throw new RuntimeException('Unable to read the local geography data.');
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            foreach (array('provinces', 'municipalities', 'barangays') as $group) {
                if (!isset($decoded[$group]) || !is_array($decoded[$group])) throw new RuntimeException('Invalid geography data: '.$group);
                foreach ($decoded[$group] as $row) {
                    if (!is_array($row) || !isset($row['id'], $row['name']) || !is_string($row['id']) || !is_string($row['name'])
                        || ($group === 'municipalities' && !isset($row['province']))
                        || ($group === 'barangays' && !isset($row['municipality']))) throw new RuntimeException('Invalid geography record: '.$group);
                }
            }
            $data = $decoded;
        }
        return $data;
    }
    public static function fields() {
        $fields=[];
        foreach (['present','permanent'] as $prefix) foreach (['province','municipality','barangay'] as $part) $fields[]=$prefix.'_'.$part.'_code';
        return $fields;
    }
    public static function validate(array $post) {
        $data=self::data();$provinces=array_column($data['provinces'],null,'id');
        $cities=array_column($data['municipalities'],null,'id');$barangays=array_column($data['barangays'],null,'id');
        $out=[];
        foreach (['present','permanent'] as $prefix) {
            $source=$prefix==='permanent' && ($post['same_as_present'] ?? '')==='1' ? 'present' : $prefix;
            $codes=[];
            foreach (['province','municipality','barangay'] as $part) {
                $code=$post[$source.'_'.$part.'_code'] ?? '';
                if (!is_string($code) || !preg_match('/\A[0-9]{10}\z/',$code)) throw new InvalidArgumentException(ucfirst($prefix).' Address requires Province, Municipality / City and Barangay.');
                $codes[$part]=$code;$out[$prefix.'_'.$part.'_code']=$code;
            }
            $p=$provinces[$codes['province']] ?? null;$c=$cities[$codes['municipality']] ?? null;$b=$barangays[$codes['barangay']] ?? null;
            if (!$p || !$c || !$b || $c['province']!==$p['id'] || $b['municipality']!==$c['id']) throw new InvalidArgumentException(ucfirst($prefix).' Address contains an invalid geographic combination.');
            $out[$prefix.'_address']=$b['name'].', '.$c['name'].', '.$p['name'];
        }
        return $out;
    }
    public static function prefill(array $student) {
        $out=[];
        foreach (self::fields() as $field) $out[$field]=$student[$field] ?? '';
        // Resolve only exact, unambiguous legacy "Barangay, City, Province"
        // values. Other historical addresses remain visible without guessing.
        $data=self::data();
        foreach (['present','permanent'] as $prefix) {
            if ($out[$prefix.'_barangay_code']) continue;
            $parts=array_map('trim',explode(',',(string)($student[$prefix.'_address'] ?? '')));
            if (count($parts)!==3) continue;
            $p=array_values(array_filter($data['provinces'],fn($r)=>strcasecmp($r['name'],$parts[2])===0));
            if (count($p)!==1) continue;
            $c=array_values(array_filter($data['municipalities'],fn($r)=>$r['province']===$p[0]['id'] && strcasecmp($r['name'],$parts[1])===0));
            if (count($c)!==1) continue;
            $b=array_values(array_filter($data['barangays'],fn($r)=>$r['municipality']===$c[0]['id'] && strcasecmp($r['name'],$parts[0])===0));
            if (count($b)!==1) continue;
            foreach (['province'=>$p[0]['id'],'municipality'=>$c[0]['id'],'barangay'=>$b[0]['id']] as $part=>$code) $out[$prefix.'_'.$part.'_code']=$code;
        }
        return $out;
    }
}

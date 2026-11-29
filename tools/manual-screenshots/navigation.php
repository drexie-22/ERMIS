<?php
// Offline navigation rendering: deliberately does NOT load config.php or connect
// to MySQL. Data-dependent branches use visibly marked unresolved placeholders.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('base_url', 'http://localhost/rmis/');
function validate_image($unused) { return ''; }
class ManualSettings {
    public $role;
    function userdata($key) { return $key === 'type' ? $this->role : ''; }
    function info($key) { return 'ERMIS'; }
}
class ManualRows {
    private $rows;
    function __construct($rows) { $this->rows = $rows; }
    function fetch_assoc() { return array_shift($this->rows); }
}
class ManualNavigationData {
    function query($sql) {
        if (!preg_match('/^\s*SELECT\b/i', $sql)) throw new RuntimeException('Unexpected navigation operation');
        if (stripos($sql, 'course_list') !== false) return new ManualRows([
            ['name'=>'{course from database}', 'id'=>'{course_id}', 'key_id'=>'{course_id}']
        ]);
        if (stripos($sql, 'year_level') !== false) return new ManualRows([
            ['year'=>'{year level}', 'key_name'=>'{year level}']
        ]);
        return new ManualRows([]);
    }
}
$conn = new ManualNavigationData();
$_settings = new ManualSettings();
$result = [];
for ($role = 1; $role <= 4; $role++) {
    $_settings->role = $role;
    ob_start();
    include __DIR__.'/../../admin/inc/navigation.php';
    $html = ob_get_clean();
    $doc = new DOMDocument();
    @$doc->loadHTML($html);
    $xpath = new DOMXPath($doc);
    $links = [];
    foreach ($xpath->query('//nav//a') as $a) {
        $label = trim(preg_replace('/\s+/', ' ', $a->textContent));
        $parents = [];
        for ($p = $a->parentNode; $p; $p = $p->parentNode) {
            if ($p->nodeName !== 'li' || $p === $a->parentNode) continue;
            foreach ($p->childNodes as $child) {
                if ($child->nodeName === 'a') {
                    array_unshift($parents, trim(preg_replace('/\s+/', ' ', $child->textContent)));
                    break;
                }
            }
        }
        $links[] = ['label'=>$label, 'parents'=>$parents, 'url'=>$a->getAttribute('href')];
    }
    $result[$role] = $links;
}
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

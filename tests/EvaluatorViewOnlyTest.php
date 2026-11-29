<?php
class EvaluationEditUnauthorizedSettingsStub
{
    public function userdata($key)
    {
        return $key === 'type' ? 4 : null;
    }
}

$_settings = new EvaluationEditUnauthorizedSettingsStub();
http_response_code(200);

ob_start();
include __DIR__ . '/../admin/evaluate/manage_eval.php';
$output = ob_get_clean();

if (http_response_code() !== 403 || strpos($output, 'not authorized to edit evaluation records') === false) {
    fwrite(STDERR, 'Unauthorized direct-edit access was not denied.' . PHP_EOL);
    exit(1);
}

echo 'PASS unauthorized direct-edit access denied' . PHP_EOL;

<?php
header('Content-Type: application/json; charset=utf-8');
echo json_encode(array(
    'success' => true,
    'service' => 'umitai',
    'runtime' => 'beget_php_direct'
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

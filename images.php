<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// === CONFIG ===
$IMAGE_FOLDER   = 'cameras-data/picamera1/720';
$IMG_DIR        = dirname(__DIR__) . '/' . $IMAGE_FOLDER;
$IMG_URL_PREFIX = '/' . $IMAGE_FOLDER . '/';

$exts = ['jpg','jpeg','png','JPG','JPEG','PNG'];

// Optional time filters (?start=YYYY-MM-DDTHH:MM:SS&end=YYYY-MM-DDTHH:MM:SS)
$startParam = $_GET['start'] ?? null;
$endParam   = $_GET['end']   ?? null;
$toUnix = function($s) {
  if (!$s) return null;
  $s = str_replace('T',' ',$s);
  $t = strtotime($s);
  return $t ?: null;
};
$startTs = $toUnix($startParam);
$endTs   = $toUnix($endParam);

// Parse img_YYYYMMDD_HHMMSS.* ; fallback to filemtime
$re = '/(\d{8})_(\d{6})/';

$dir = @scandir($IMG_DIR);
if ($dir === false) {
  error_log('Camera viewer cannot read image directory: ' . $IMG_DIR);
  http_response_code(500);
  echo json_encode(['error' => 'Camera images are unavailable.']);
  exit;
}

$items = [];
$globalFirstUnix = null; $globalLastUnix = null;

foreach ($dir as $name) {
  if ($name === '.' || $name === '..') continue;
  $path = $IMG_DIR . DIRECTORY_SEPARATOR . $name;
  if (!is_file($path)) continue;

  $ext = pathinfo($name, PATHINFO_EXTENSION);
  if (!in_array($ext, $exts, true)) continue;

  // Determine timestamp for this file
  $tsUnix = null; $tsStr = '';
  if (preg_match($re, $name, $m)) {
    $iso = substr($m[1],0,4).'-'.substr($m[1],4,2).'-'.substr($m[1],6,2)
         .' '.substr($m[2],0,2).':'.substr($m[2],2,2).':'.substr($m[2],4,2);
    $tsUnix = strtotime($iso);
    $tsStr  = $iso;
  } else {
    $tsUnix = @filemtime($path) ?: null;
    $tsStr  = $tsUnix ? date('Y-m-d H:i:s', $tsUnix) : '';
  }

  // Update global folder range (independent of filters)
  if ($tsUnix) {
    if ($globalFirstUnix === null || $tsUnix < $globalFirstUnix) $globalFirstUnix = $tsUnix;
    if ($globalLastUnix  === null || $tsUnix > $globalLastUnix)  $globalLastUnix  = $tsUnix;
  }

  // Apply optional time filter for returned list
  if ($startTs && $tsUnix && $tsUnix < $startTs) continue;
  if ($endTs   && $tsUnix && $tsUnix > $endTs)   continue;

  $items[] = [
    'name' => $name,
    'ts'   => $tsStr,
    'url'  => $IMG_URL_PREFIX . rawurlencode($name), // absolute URL
  ];
}

// Sort returned items by timestamp then name
usort($items, function($a,$b){
  if ($a['ts'] === $b['ts']) return strcmp($a['name'],$b['name']);
  return strcmp($a['ts'],$b['ts']);
});

// Build global range strings (UNFILTERED)
$globalFirst = $globalFirstUnix ? date('Y-m-d H:i:s', $globalFirstUnix) : null;
$globalLast  = $globalLastUnix  ? date('Y-m-d H:i:s', $globalLastUnix)  : null;

header('Cache-Control: no-store');
echo json_encode([
  'items'            => $items,
  // Use the true folder-wide min/max, NOT the filtered list
  'global_first_ts'  => $globalFirst,
  'global_last_ts'   => $globalLast,
  'folder_name'      => $IMG_URL_PREFIX
], JSON_UNESCAPED_SLASHES);


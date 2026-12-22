<?php
// Handle preflight OPTIONS request for CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header("Access-Control-Allow-Origin: *"); // Allow all origins
    header("Access-Control-Allow-Methods: POST, OPTIONS"); // Allow POST and OPTIONS methods
    header("Access-Control-Allow-Headers: Content-Type"); // Allow Content-Type header
    header("Access-Control-Max-Age: 86400"); // Cache preflight response for 24 hours
    exit(0);
}

// Set CORS header for all responses
header("Access-Control-Allow-Origin: *");
// Set content type to JSON
header('Content-Type: application/json; charset=utf-8');

// Include utility functions
require_once "./utilitaires.php";

// Load artists data from JSON file
$artists = json_decode(file_get_contents("levels.json"), true);
$artists = is_array($artists) ? $artists : [];
$fileIndex = getArtistFileIndex(null, false, true);

$levels = [];
for ($level = 0; $level <= MAX_LEVEL; $level++) {
	$levels[(string)$level] = [
		"artists" => ["count" => 0, "details" => []],
		"commissions" => ["count" => 0, "details" => []],
		"thumbnails" => ["count" => 0, "details" => []],
		"content_types" => ["details" => []],
	];
}

foreach($artists as $artist => $level){
	$commsCount = $fileIndex[$artist]['commissions']['file_count'] ?? 0;
	$thumbsCount = $fileIndex[$artist]['thumbnails']['file_count'] ?? 0;
	$level = (int)$level;

	if ($level < 0 || $level > MAX_LEVEL) {
		continue;
	}

	$levelKey = (string)$level;
	$levels[$levelKey]["artists"]["count"]++;
	$levels[$levelKey]["artists"]["details"][] = $artist;

	$levels[$levelKey]["commissions"]["count"] += $commsCount;
	$levels[$levelKey]["commissions"]["details"][$artist] = $commsCount;

	$levels[$levelKey]["thumbnails"]["count"] += $thumbsCount;
	$levels[$levelKey]["thumbnails"]["details"][$artist] = $thumbsCount;

	$typeCounts = [
		'pictures' => 0,
		'videos' => 0,
		'documents' => 0,
		'sound' => 0,
		'other' => 0,
	];
	$typeCounts = array_replace(
		$typeCounts,
		$fileIndex[$artist]['commissions']['content_types'] ?? []
	);

	$total = array_sum($typeCounts);
	$percentages = [];
	foreach ($typeCounts as $type => $count) {
		$percentages[$type] = $total > 0
			? round(($count * 100) / $total, 2)
			: 0;
	}
	$levels[$levelKey]['content_types']['details'][$artist] = $percentages;
}

sendJsonResponse($levels);
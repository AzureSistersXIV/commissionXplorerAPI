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
$fileIndex = getArtistFileIndex();

$levels = [];
for ($level = 0; $level <= MAX_LEVEL; $level++) {
	$levels[(string)$level] = [
		"artists" => ["count" => 0, "details" => []],
		"commissions" => ["count" => 0, "details" => []],
		"thumbnails" => ["count" => 0, "details" => []],
		"content_types" => ["details" => []],
	];
}

function getContentType(string $file): string
{
	$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

	$pictures = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'tif', 'tiff', 'svg', 'heic', 'heif'];
	$videos = ['mp4', 'webm', 'mov', 'avi', 'mkv', 'm4v', 'mpeg', 'mpg'];
	$documents = ['pdf', 'doc', 'docx', 'odt', 'rtf', 'txt', 'md', 'xls', 'xlsx', 'ods', 'csv', 'ppt', 'pptx', 'epub'];
	$sound = ['mp3', 'wav', 'ogg', 'flac', 'aac', 'm4a', 'opus', 'wma'];

	if (in_array($extension, $pictures, true)) {
		return 'pictures';
	}
	if (in_array($extension, $videos, true)) {
		return 'videos';
	}
	if (in_array($extension, $documents, true)) {
		return 'documents';
	}
	if (in_array($extension, $sound, true)) {
		return 'sound';
	}

	$finfo = finfo_open(FILEINFO_MIME_TYPE);
	$mime = $finfo !== false ? finfo_file($finfo, $file) : false;
	if ($finfo !== false) {
		finfo_close($finfo);
	}

	if (is_string($mime)) {
		if (str_starts_with($mime, 'image/')) return 'pictures';
		if (str_starts_with($mime, 'video/')) return 'videos';
		if (str_starts_with($mime, 'audio/')) return 'sound';
		if (in_array($mime, ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'text/plain'], true)) {
			return 'documents';
		}
	}

	return 'other';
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

	$repositories = getRepositories();
	$commissionPath = $repositories['commissions'] . $artist;
	$typeCounts = [
		'pictures' => 0,
		'videos' => 0,
		'documents' => 0,
		'sound' => 0,
		'other' => 0,
	];

	if (is_dir($commissionPath)) {
		foreach (collectFilesSorted($commissionPath) as $file) {
			$type = getContentType($file);
			$typeCounts[$type]++;
		}
	}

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
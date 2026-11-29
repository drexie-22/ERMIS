<?php

$currentUrl = isset($_POST['currentUrl']) ? $_POST['currentUrl'] : '';

if (empty($currentUrl)) {
    die("No URL provided.");
}

require_once __DIR__ . '/../../vendor/autoload.php'; // Adjust the path if necessary

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;

// Use the provided URL or dynamically fetch the current page URL
$url = $currentUrl;

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$html = curl_exec($ch);

if ($html === false) {
    die("Curl error: " . curl_error($ch));
}

curl_close($ch);

// Check if the content was fetched properly
if (!$html) {
    die("Error fetching HTML content.");
}

// Extract content from <fieldset class="printable">
$dom = new DOMDocument();
libxml_use_internal_errors(true);
if (!$dom->loadHTML($html)) {
    $errors = libxml_get_errors();
    foreach ($errors as $error) {
        echo "Error: " . $error->message . "<br>";
    }
    die("Error loading HTML.");
}
libxml_clear_errors();

// Use XPath to find the <div class="card-body">
$xpath = new DOMXPath($dom);
$fieldset = $xpath->query("//div[@class='card-body']")->item(0);

// Check if the <div> element was found
if (!$fieldset) {
    die("Error: No div with class 'card-body' found.");
}

$content = $dom->saveHTML($fieldset);

// Debugging: Check if content is valid HTML
if (empty($content)) {
    die("Error: No content extracted from the webpage.");
}

// Optionally, print out the content for inspection
// echo htmlspecialchars($content);
// exit;

// Create a new Word document
$phpWord = new PhpWord();
$section = $phpWord->addSection();

try {
    \PhpOffice\PhpWord\Shared\Html::addHtml($section, $content);
} catch (Exception $e) {
    die("Error adding HTML to Word document: " . $e->getMessage());
}

// Save as docx
$file = 'printable-fieldset-export.docx';
header("Content-Description: File Transfer");
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');

// Save to the output
$objWriter = IOFactory::createWriter($phpWord, 'Word2007');
$objWriter->save("php://output");

exit;
?>

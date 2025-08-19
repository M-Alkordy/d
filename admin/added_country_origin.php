<?php
require '../vendor/autoload.php';

use MongoDB\Client;
$mongoUri = 'mongodb://localhost:27017'; 
$databaseName = 'tikmool';
$collectionName = 'countries_origin';

// Initialize MongoDB client
$client = new Client($mongoUri);
$collection = $client->selectCollection($databaseName, $collectionName);

// API URL
$url = "https://restcountries.com/v3.1/all";

// Initialize cURL
$ch = curl_init();

// Set cURL options
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

// Execute cURL request and get the response
$response = curl_exec($ch);

// Check for cURL errors
if (curl_errno($ch)) {
    echo 'cURL error: ' . curl_error($ch);
    exit();
}

// Close cURL resource
curl_close($ch);

// Decode JSON response
$data = json_decode($response, true);

// Check if decoding was successful
if (json_last_error() !== JSON_ERROR_NONE) {
    echo 'JSON decoding error: ' . json_last_error_msg();
    exit();
}

// Prepare data for insertion
$documents = [];
foreach ($data as $country) {
    $document = [
        'name' => $country['name']['common'] ?? 'N/A',
        'name_ar' => $country['name']['nativeName']['ara']['common'] ?? 'N/A',
        'code' => $country['cca2'] ?? 'N/A',
    ];
    $documents[] = $document;
}

// Insert data into MongoDB
$result = $collection->insertMany($documents);
// Output result
echo "Inserted " . $result->getInsertedCount() . " documents into MongoDB.";
?>

<?php

require_once realpath(__DIR__ . '/../../../../models/Page.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

$mongoDBConnection = new MongoDBConnection();

$pageId = $_POST['pageId'];
$rowId = $_POST['rowId'];
$direction = $_POST['direction'];

// Validate inputs
if (!in_array($direction, ['up', 'down'])) {
    die('Invalid direction');
}

// Fetch page data
$pages = Page::getPageArrayByCondition($mongoDBConnection, ['_id' => new MongoDB\BSON\ObjectId($pageId)]);
$homePage = $pages[0];

$rows = (array) $homePage['rows'];

// Find the current row
$currentRowIndex = array_search($rowId, array_map(function ($row) {
    return (string) $row['_id'];
}, $rows));

if ($currentRowIndex === false) {
    die('Row not found');
}

// Check if the row is the first row
if ($currentRowIndex === 0 && $direction === 'up') {
    die('Cannot move the first row up');
}

// Determine the new index based on direction
$newIndex = $direction === 'up' ? $currentRowIndex - 1 : $currentRowIndex + 1;

// Ensure new index is within bounds
if ($newIndex >= 0 && $newIndex < count($rows)) {
    // Swap indexes
    $temp = $rows[$newIndex]['index'];
    $rows[$newIndex]['index'] = $rows[$currentRowIndex]['index'];
    $rows[$currentRowIndex]['index'] = $temp;

    // Swap rows
    $tempRow = $rows[$newIndex];
    $rows[$newIndex] = $rows[$currentRowIndex];
    $rows[$currentRowIndex] = $tempRow;

    // Update page document
    $homePage['rows'] = $rows;
    $result = Page::updateData($mongoDBConnection, ['_id' => $homePage['_id']], $homePage);

    if ($result) {
        echo 'Success';
    } else {
        die('Failed to update the page');
    }
} else {
    die('New index out of bounds');
}

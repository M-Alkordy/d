<?php
// Suppress warnings to prevent header issues
error_reporting(E_ERROR | E_PARSE);

require_once realpath(__DIR__ . '/../../../../vendor/autoload.php');
require_once realpath(__DIR__ . '/../../../../models/Product.php');
require_once realpath(__DIR__ . '/../../../../models/Category.php');
require_once realpath(__DIR__ . '/../../../../models/Brand.php');
require_once realpath(__DIR__ . '/../../../../models/Admin.php');
require_once realpath(__DIR__ . '/../../../../includes/MongoDBConnection.php');

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

// Clear any output that might interfere with Excel file
if (ob_get_level()) {
    ob_end_clean();
}

// Start output buffering to prevent header issues
ob_start();

// Start session and get admin data
session_start();
$mongoDBConnection = new MongoDBConnection();

if (!isset($_SESSION['token'])) {
    // Clean buffer before exit
    if (ob_get_level()) {
        ob_end_clean();
    }
    die('غير مصرح بالوصول');
}

$token = $_SESSION['token'];
$adminData = $mongoDBConnection->getAdminDataFromToken($token);

if (!$adminData) {
    // Clean buffer before exit
    if (ob_get_level()) {
        ob_end_clean();
    }
    die('غير مصرح بالوصول');
}

// Build search query
$searchQuery = [];

// Add seller filter (required)
if (!empty($_POST['seller'])) {
    $sellerId = new MongoDB\BSON\ObjectId($_POST['seller']);
    $searchQuery['owner'] = $sellerId;
    
    // Get seller information
    $seller = Admin::getAdminByCondition($mongoDBConnection, ['_id' => $sellerId]);
    $sellerName = isset($seller->name) ? $seller->name : $seller->email;
} else {
    // Clean buffer before exit
    if (ob_get_level()) {
        ob_end_clean();
    }
    die('يجب اختيار البائع');
}

// Add category filter if specified
if (!empty($_POST['category'])) {
    $categoryId = new MongoDB\BSON\ObjectId($_POST['category']);
    $searchQuery['category'] = $categoryId;
}

// Add brand filter if specified
if (!empty($_POST['brand'])) {
    $brandId = new MongoDB\BSON\ObjectId($_POST['brand']);
    $searchQuery['brand'] = $brandId;
}

// Get products
$products = Product::getProductByCondition($mongoDBConnection, $searchQuery);

if (empty($products)) {
    // Clean buffer before exit
    if (ob_get_level()) {
        ob_end_clean();
    }
    die('لا توجد منتجات للتصدير');
}

// Option to include actual images or just URLs (set to false for faster export)
$includeActualImages = isset($_POST['include_images']) ? (bool)$_POST['include_images'] : false;

// Create new spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set document properties
$exportType = $includeActualImages ? 'مع الصور الفعلية' : 'مع روابط الصور فقط';
$spreadsheet->getProperties()
    ->setCreator('Tikmool Admin')
    ->setTitle('تقرير المنتجات - ' . $sellerName . ' (' . $exportType . ')')
    ->setSubject('Products Export')
    ->setDescription('قائمة المنتجات الخاصة بالبائع: ' . $sellerName . ' - نوع التصدير: ' . $exportType);

// Set RTL direction for Arabic
$sheet->setRightToLeft(true);

// Add info row about export type (will be updated after processing)
$sheet->setCellValue('A1', 'نوع التصدير: ' . $exportType);
$sheet->mergeCells('A1:M1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
$sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E3F2FD');

// Add helpful note row if images are being loaded
if ($includeActualImages) {
    $sheet->setCellValue('A2', 'ملاحظة: إذا فشل تحميل صورة ستجد معلومات التشخيص بجانب الرابط لمعرفة السبب');
    $sheet->mergeCells('A2:M2');
    $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);
    $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFF3E0');
    $headerRow = 3;
} else {
    $headerRow = 2;
}

// Set headers
$headers = [
    "A{$headerRow}" => 'رقم المنتج',
    "B{$headerRow}" => 'الصورة الرئيسية',
    "C{$headerRow}" => 'الاسم العربي',
    "D{$headerRow}" => 'الاسم الإنجليزي',
    "E{$headerRow}" => 'السعر الأصلي',
    "F{$headerRow}" => 'السعر النهائي',
    "G{$headerRow}" => 'الفئة',
    "H{$headerRow}" => 'الماركة',
    "I{$headerRow}" => 'إجمالي الكمية',
    "J{$headerRow}" => 'عدد المتغيرات',
    "K{$headerRow}" => 'الحالة',
    "L{$headerRow}" => 'تاريخ الإنشاء',
    "M{$headerRow}" => 'البائع'
];

// Apply headers
foreach ($headers as $cell => $value) {
    $sheet->setCellValue($cell, $value);
}

// Style headers
$headerStyle = [
    'font' => [
        'bold' => true,
        'size' => 12,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '4CAF50']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
];

$sheet->getStyle("A{$headerRow}:M{$headerRow}")->applyFromArray($headerStyle);

// Set optimized column widths for better appearance
$sheet->getColumnDimension('A')->setWidth(18);  // Product number - wider for better visibility
$sheet->getColumnDimension('B')->setWidth(15);  // Main image - optimal for image display
$sheet->getColumnDimension('C')->setWidth(30);  // Arabic name - wider for Arabic text
$sheet->getColumnDimension('D')->setWidth(30);  // English name - wider for English text
$sheet->getColumnDimension('E')->setWidth(15);  // Original price - wider for currency
$sheet->getColumnDimension('F')->setWidth(15);  // Final price - wider for currency
$sheet->getColumnDimension('G')->setWidth(20);  // Category - good for Arabic text
$sheet->getColumnDimension('H')->setWidth(18);  // Brand - adequate for brand names
$sheet->getColumnDimension('I')->setWidth(12);  // Total quantity - centered numbers
$sheet->getColumnDimension('J')->setWidth(12);  // Variant count - centered numbers
$sheet->getColumnDimension('K')->setWidth(14);  // Status - wider for Arabic status
$sheet->getColumnDimension('L')->setWidth(18);  // Date - wider for full date format
$sheet->getColumnDimension('M')->setWidth(20);  // Seller - adequate for seller names

// Set default row height based on whether images are included
$defaultRowHeight = $includeActualImages ? 60 : 20;
$sheet->getDefaultRowDimension()->setRowHeight($defaultRowHeight);

// Initialize temp files array for cleanup
$tempFiles = [];
$imagesLoadedCount = 0; // Counter for successfully loaded images

// Helper function to transliterate Arabic text
if (!function_exists('transliterate_arabic')) {
    function transliterate_arabic($text) {
        $arabic = ['ا', 'ب', 'ت', 'ث', 'ج', 'ح', 'خ', 'د', 'ذ', 'ر', 'ز', 'س', 'ش', 'ص', 'ض', 'ط', 'ظ', 'ع', 'غ', 'ف', 'ق', 'ك', 'ل', 'م', 'ن', 'ه', 'و', 'ي', 'أ', 'إ', 'آ', 'ة', 'ى', 'ئ', 'ء'];
        $english = ['a', 'b', 't', 'th', 'j', 'h', 'kh', 'd', 'th', 'r', 'z', 's', 'sh', 's', 'd', 't', 'th', 'a', 'gh', 'f', 'q', 'k', 'l', 'm', 'n', 'h', 'w', 'y', 'a', 'i', 'a', 'h', 'a', 'y', 'a'];
        return str_replace($arabic, $english, $text);
    }
}

// Fill data (starting after header row)
$row = $headerRow + 1;
foreach ($products as $product) {
    // Calculate prices and quantities from all variants
    $originalPrice = 0;
    $finalPrice = 0;
    $totalQuantity = 0;
    $variantCount = 0;
    
    if (isset($product['variants']) && !empty($product['variants'])) {
        foreach ($product['variants'] as $variant) {
            $variantPrice = isset($variant['price']) ? $variant['price'] : 0;
            $originalPrice += $variantPrice;
            
            // Calculate final price for this variant
            $variantFinalPrice = $variantPrice;
            if (isset($variant['offerPrice'])) {
                $variantFinalPrice = $variant['offerPrice'];
            } elseif (isset($product['discount'])) {
                $discount = $product['discount'];
                if ($discount['type'] === 'percent') {
                    $variantFinalPrice = $variantPrice - ($variantPrice * ($discount['value'] / 100));
                } elseif ($discount['type'] === 'value') {
                    $variantFinalPrice = $variantPrice - $discount['value'];
                }
            }
            $finalPrice += $variantFinalPrice;
            
            // Add stock for this variant
            $totalQuantity += isset($variant['stock']) ? $variant['stock'] : 0;
            $variantCount++;
        }
        
        // Calculate averages for display
        if ($variantCount > 0) {
            $originalPrice = $originalPrice / $variantCount;
            $finalPrice = $finalPrice / $variantCount;
        }
    }
    
    // Get category name
    $categoryName = '';
    if (isset($product['category'])) {
        if (is_array($product['category']) && isset($product['category']['name']['AR'])) {
            $categoryName = $product['category']['name']['AR'];
        } else {
            $categoryId = $product['category'];
            $category = Category::getCategoryByCondition($mongoDBConnection, ['_id' => $categoryId]);
            if (!empty($category)) {
                $categoryName = $category[0]['name']['AR'];
            }
        }
    }
    
    // Get brand name
    $brandName = '';
    if (isset($product['brand'])) {
        $brand = Brand::getBrandByCondition($mongoDBConnection, ['_id' => $product['brand']]);
        if (!empty($brand)) {
            $brandName = $brand[0]['name']['AR'];
        }
    }
    
    // Status
    $status = ($product['status'] == 1) ? 'نشط' : 'غير نشط';
    
    // Created date
    $createdAt = isset($product['createdAt']) ? $product['createdAt'] : (isset($product['created_at']) ? $product['created_at'] : '');
    if ($createdAt instanceof MongoDB\BSON\UTCDateTime) {
        $createdAt = $createdAt->toDateTime()->format('Y-m-d H:i:s');
    }
    
    // Get main image URL - with server-friendly fallbacks
    $mainImageUrl = '';
    $possibleUrls = [];
    
    if (isset($product['main_image']) && !empty($product['main_image'])) {
        $imagePath = $product['main_image'];
        
        // If it's already a complete URL, use it
        if (filter_var($imagePath, FILTER_VALIDATE_URL)) {
            $mainImageUrl = $imagePath;
            $possibleUrls[] = $imagePath;
        } else {
            // Clean the path
            $cleanPath = ltrim($imagePath, '/');
            
            // Try different approaches for server-side image access
            $possibleUrls = [
                // 1. Direct server file path (fastest - no HTTP request)
                realpath(__DIR__ . '/../../../../images/' . $cleanPath),
                
                // 2. HTTP via localhost (avoids DNS issues)
                'http://localhost/images/' . $cleanPath,
                'http://127.0.0.1/images/' . $cleanPath,
                
                // 3. HTTPS via localhost
                'https://localhost/images/' . $cleanPath,
                'https://127.0.0.1/images/' . $cleanPath,
                
                // 4. Original domain (may not work from server)
                'https://tikmool.com/images/' . $cleanPath,
                'http://tikmool.com/images/' . $cleanPath,
                
                // 5. Development fallbacks
                'http://localhost/tikmool/tikmool/images/' . $cleanPath,
                'http://127.0.0.1/tikmool/tikmool/images/' . $cleanPath,
            ];
            
            // Use the first URL as default for text display
            $mainImageUrl = 'https://tikmool.com/images/' . $cleanPath;
        }
    }

    // Set cell values
    $sheet->setCellValue("A{$row}", isset($product['product_number']) ? $product['product_number'] : '');
    
    // Handle image insertion
    if (!empty($mainImageUrl)) {
        if ($includeActualImages) {
            $imageLoaded = false;
            $debugInfo = '';
            
            // Try all possible URLs until one works
            $urlsToTry = !empty($possibleUrls) ? $possibleUrls : [$mainImageUrl];
            
            foreach ($urlsToTry as $tryUrl) {
                if ($imageLoaded) break; // Stop if we already loaded an image
                
                try {
                    $debugInfo .= "Trying: $tryUrl | ";
                    
                    // Try multiple approaches for image loading
                    $imageData = false;
                    
                    // Method 1: Direct file access (fastest, no HTTP)
                    if (file_exists($tryUrl) && is_file($tryUrl)) {
                        $imageData = @file_get_contents($tryUrl);
                        $debugInfo .= "Direct file: " . (strlen($imageData ?: '') > 0 ? "Success" : "Failed") . " | ";
                    }
                    // Method 2: HTTP/HTTPS requests
                    elseif (filter_var($tryUrl, FILTER_VALIDATE_URL)) {
                        // Try cURL first
                        if (function_exists('curl_init')) {
                            $ch = curl_init();
                            curl_setopt($ch, CURLOPT_URL, $tryUrl);
                            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                            curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
                            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
                            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                            
                            $imageData = curl_exec($ch);
                            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                            $curlError = curl_error($ch);
                            curl_close($ch);
                            
                            $debugInfo .= "cURL: HTTP $httpCode | ";
                            if (!empty($curlError)) {
                                $debugInfo .= "Error: $curlError | ";
                            }
                            
                            // If HTTP code is not 200, try next URL
                            if ($httpCode !== 200) {
                                $imageData = false;
                                continue;
                            }
                        }
                        
                        // Fallback to file_get_contents if cURL fails
                        if ($imageData === false) {
                            $context = stream_context_create([
                                'http' => [
                                    'timeout' => 10,
                                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                                    'follow_location' => true,
                                    'max_redirects' => 3,
                                ],
                                'ssl' => [
                                    'verify_peer' => false,
                                    'verify_peer_name' => false,
                                ]
                            ]);
                            
                            $imageData = @file_get_contents($tryUrl, false, $context, 0, 5242880); // 5MB limit
                            $debugInfo .= "file_get_contents | ";
                        }
                    } else {
                        $debugInfo .= "Invalid path/URL | ";
                        continue;
                    }
                    
                    if ($imageData !== false && strlen($imageData) > 100) {
                        $debugInfo .= "Size: " . strlen($imageData) . " bytes | ";
                        
                        // Create temporary file
                        $tempFile = tempnam(sys_get_temp_dir(), 'product_image_');
                        file_put_contents($tempFile, $imageData);
                        
                        // Get image info to determine file extension
                        $imageInfo = @getimagesize($tempFile);
                        if ($imageInfo !== false && $imageInfo[0] > 0 && $imageInfo[1] > 0) {
                            $debugInfo .= "Dimensions: {$imageInfo[0]}x{$imageInfo[1]} | ";
                            
                            $extension = '';
                            switch ($imageInfo[2]) {
                                case IMAGETYPE_JPEG:
                                    $extension = '.jpg';
                                    break;
                                case IMAGETYPE_PNG:
                                    $extension = '.png';
                                    break;
                                case IMAGETYPE_GIF:
                                    $extension = '.gif';
                                    break;
                                case IMAGETYPE_WEBP:
                                    $extension = '.webp';
                                    break;
                                case IMAGETYPE_BMP:
                                    $extension = '.bmp';
                                    break;
                            }
                            
                            if (!empty($extension)) {
                                $tempFileWithExt = $tempFile . $extension;
                                rename($tempFile, $tempFileWithExt);
                                
                                // Create drawing object
                                $drawing = new Drawing();
                                $drawing->setName('Product Image');
                                $drawing->setDescription('Product Main Image');
                                $drawing->setPath($tempFileWithExt);
                                $drawing->setHeight(50); // Set image height
                                $drawing->setCoordinates("B{$row}");
                                $drawing->setWorksheet($sheet);
                                
                                // Store temp file path for cleanup
                                $tempFiles[] = $tempFileWithExt;
                                $imagesLoadedCount++;
                                $imageLoaded = true;
                                $debugInfo .= "SUCCESS with $tryUrl";
                                break; // Exit the foreach loop
                            } else {
                                $debugInfo .= "Unsupported format: " . ($imageInfo['mime'] ?? 'unknown') . " | ";
                                @unlink($tempFile);
                            }
                        } else {
                            $debugInfo .= "Invalid image data | ";
                            @unlink($tempFile);
                        }
                    } else {
                        $debugInfo .= "No/small data: " . (strlen($imageData ?: '')) . " bytes | ";
                    }
                } catch (Exception $e) {
                    $debugInfo .= "Exception: " . $e->getMessage() . " | ";
                }
            }
            
            // If image loading failed, show URL with debug info
            if (!$imageLoaded) {
                $sheet->setCellValue("B{$row}", $mainImageUrl . "\n[Debug: $debugInfo]");
                $sheet->getStyle("B{$row}")->getAlignment()->setWrapText(true);
            }
        } else {
            // Just insert the URL as text for faster export
            $sheet->setCellValue("B{$row}", $mainImageUrl);
        }
    } else {
        // Empty cell if no image
        $sheet->setCellValue("B{$row}", '');
    }
    
    $sheet->setCellValue("C{$row}", $product['name']['AR']);
    $sheet->setCellValue("D{$row}", $product['name']['EN']);
    $sheet->setCellValue("E{$row}", number_format($originalPrice, 2));
    $sheet->setCellValue("F{$row}", number_format($finalPrice, 2));
    $sheet->setCellValue("G{$row}", $categoryName);
    $sheet->setCellValue("H{$row}", $brandName);
    $sheet->setCellValue("I{$row}", $totalQuantity);
    $sheet->setCellValue("J{$row}", $variantCount);
    $sheet->setCellValue("K{$row}", $status);
    $sheet->setCellValue("L{$row}", $createdAt);
    $sheet->setCellValue("M{$row}", $sellerName);
    
    $row++;
}

// Update info row with detailed statistics
$totalProducts = $row - ($headerRow + 1); // Calculate based on actual data rows
$infoText = 'نوع التصدير: ' . $exportType;

if ($includeActualImages) {
    if ($imagesLoadedCount > 0) {
        $successRate = round(($imagesLoadedCount / $totalProducts) * 100, 1);
        $infoText .= " | نجح تحميل {$imagesLoadedCount} صورة من أصل {$totalProducts} منتج ({$successRate}%)";
        if ($imagesLoadedCount < $totalProducts) {
            $failedCount = $totalProducts - $imagesLoadedCount;
            $infoText .= " | فشل تحميل {$failedCount} صورة - تم عرض روابطها";
        }
    } else {
        $infoText .= " | فشل تحميل جميع الصور ({$totalProducts} منتج) - تم عرض الروابط مع معلومات التشخيص";
    }
} else {
    $infoText .= " | {$totalProducts} منتج";
}

$sheet->setCellValue('A1', $infoText);

// ===== ENHANCED EXCEL STYLING =====

// 1. Freeze top rows (info + headers)
$sheet->freezePane("A" . ($headerRow + 1));

// 2. Add AutoFilter to headers
$sheet->setAutoFilter("A{$headerRow}:M" . ($row - 1));

// 3. Apply beautiful styling to data area
$dataRange = "A{$headerRow}:M" . ($row - 1);

// Main data styling
$dataStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'CCCCCC']
        ]
    ],
    'alignment' => [
        'vertical' => Alignment::VERTICAL_CENTER,
        'wrapText' => true
    ]
];
$sheet->getStyle($dataRange)->applyFromArray($dataStyle);

// 4. Style specific columns with proper alignment
// Product number (A) - Center
$sheet->getStyle("A{$headerRow}:A" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Image column (B) - Center
$sheet->getStyle("B{$headerRow}:B" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Arabic & English names (C, D) - Right aligned for Arabic, Left for English
$sheet->getStyle("C{$headerRow}:C" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
$sheet->getStyle("D{$headerRow}:D" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

// Prices (E, F) - Right aligned with currency formatting
$priceStyle = [
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
    'numberFormat' => ['formatCode' => '#,##0.00" ر.س"']
];
$sheet->getStyle("E{$headerRow}:F" . ($row - 1))->applyFromArray($priceStyle);

// Category & Brand (G, H) - Right aligned for Arabic
$sheet->getStyle("G{$headerRow}:H" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

// Quantities & Count (I, J) - Center
$sheet->getStyle("I{$headerRow}:J" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Status (K) - Center with conditional formatting
$sheet->getStyle("K{$headerRow}:K" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Date (L) - Center
$sheet->getStyle("L{$headerRow}:L" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// Seller (M) - Right aligned
$sheet->getStyle("M{$headerRow}:M" . ($row - 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

// 5. Enhanced row styling with alternating colors and row heights
for ($i = $headerRow + 1; $i < $row; $i++) {
    // Set row height for each data row
    $rowHeight = $includeActualImages ? 70 : 25;
    $sheet->getRowDimension($i)->setRowHeight($rowHeight);
    
    // Beautiful alternating row colors
    $isEvenRow = (($i - $headerRow) % 2 == 0);
    if ($isEvenRow) {
        $sheet->getStyle("A{$i}:M{$i}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('F8F9FA'); // Light gray
    } else {
        $sheet->getStyle("A{$i}:M{$i}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFFFFF'); // White
    }
    
    // Highlight status column based on value
    $statusCell = $sheet->getCell("K{$i}");
    if ($statusCell->getValue() === 'نشط') {
        $sheet->getStyle("K{$i}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('D4F6D4'); // Light green
        $sheet->getStyle("K{$i}")->getFont()->getColor()->setRGB('2E7D32'); // Dark green
    } else {
        $sheet->getStyle("K{$i}")->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFEBEE'); // Light red
        $sheet->getStyle("K{$i}")->getFont()->getColor()->setRGB('C62828'); // Dark red
    }
}

// 6. Enhanced header styling
$enhancedHeaderStyle = [
    'font' => [
        'bold' => true,
        'size' => 11,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_GRADIENT_LINEAR,
        'rotation' => 90,
        'startColor' => ['rgb' => '1976D2'], // Material Blue
        'endColor' => ['rgb' => '1565C0']    // Darker Blue
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_MEDIUM,
            'color' => ['rgb' => '0D47A1'] // Dark blue border
        ]
    ]
];
$sheet->getStyle("A{$headerRow}:M{$headerRow}")->applyFromArray($enhancedHeaderStyle);

// 7. Enhanced info row styling
$infoRowStyle = [
    'font' => [
        'bold' => true,
        'size' => 12,
        'color' => ['rgb' => '1565C0']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'E3F2FD']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_MEDIUM,
            'color' => ['rgb' => '1976D2']
        ]
    ]
];
$sheet->getStyle('A1:M1')->applyFromArray($infoRowStyle);

// 8. Style the helpful note row if it exists
if ($includeActualImages && $headerRow == 3) {
    $noteRowStyle = [
        'font' => [
            'italic' => true,
            'size' => 9,
            'color' => ['rgb' => 'FF8F00']
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'FFF8E1']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => 'FFB300']
            ]
        ]
    ];
    $sheet->getStyle('A2:M2')->applyFromArray($noteRowStyle);
}

// ===== ADD BEAUTIFUL SUMMARY STATISTICS SECTION =====
$summaryStartRow = $row + 2; // Leave one empty row

// Calculate statistics from the data
$totalProducts = $row - ($headerRow + 1);
$activeProducts = 0;
$inactiveProducts = 0;
$totalOriginalPrice = 0;
$totalFinalPrice = 0;
$totalQuantity = 0;
$totalVariants = 0;

// Loop through data to calculate statistics
for ($i = $headerRow + 1; $i < $row; $i++) {
    $status = $sheet->getCell("K{$i}")->getValue();
    if ($status === 'نشط') {
        $activeProducts++;
    } else {
        $inactiveProducts++;
    }
    
    // Sum up prices and quantities (remove currency and parse)
    $originalPriceValue = str_replace([' ر.س', ','], '', $sheet->getCell("E{$i}")->getCalculatedValue());
    $finalPriceValue = str_replace([' ر.س', ','], '', $sheet->getCell("F{$i}")->getCalculatedValue());
    
    $totalOriginalPrice += floatval($originalPriceValue);
    $totalFinalPrice += floatval($finalPriceValue);
    $totalQuantity += intval($sheet->getCell("I{$i}")->getValue());
    $totalVariants += intval($sheet->getCell("J{$i}")->getValue());
}

// Summary section header
$sheet->setCellValue("A{$summaryStartRow}", 'ملخص إحصائي للتقرير');
$sheet->mergeCells("A{$summaryStartRow}:M{$summaryStartRow}");

// Summary header styling
$summaryHeaderStyle = [
    'font' => [
        'bold' => true,
        'size' => 14,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_GRADIENT_LINEAR,
        'rotation' => 90,
        'startColor' => ['rgb' => '2E7D32'], // Dark Green
        'endColor' => ['rgb' => '388E3C']    // Green
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_MEDIUM,
            'color' => ['rgb' => '1B5E20']
        ]
    ]
];
$sheet->getStyle("A{$summaryStartRow}:M{$summaryStartRow}")->applyFromArray($summaryHeaderStyle);
$sheet->getRowDimension($summaryStartRow)->setRowHeight(35);

// Summary data rows
$summaryData = [
    ['المؤشر', 'القيمة', 'التفاصيل'],
    ['إجمالي المنتجات', $totalProducts, 'عدد المنتجات في التقرير'],
    ['المنتجات النشطة', $activeProducts, $activeProducts > 0 ? round(($activeProducts/$totalProducts)*100, 1) . '% من إجمالي المنتجات' : 'لا توجد منتجات نشطة'],
    ['المنتجات غير النشطة', $inactiveProducts, $inactiveProducts > 0 ? round(($inactiveProducts/$totalProducts)*100, 1) . '% من إجمالي المنتجات' : 'جميع المنتجات نشطة'],
    ['إجمالي القيمة الأصلية', number_format($totalOriginalPrice, 2) . ' ر.س', 'مجموع أسعار جميع المنتجات'],
    ['إجمالي القيمة النهائية', number_format($totalFinalPrice, 2) . ' ر.س', 'مجموع الأسعار بعد الخصومات'],
    ['إجمالي الكمية المتاحة', number_format($totalQuantity), 'مجموع المخزون لجميع المنتجات'],
    ['إجمالي المتغيرات', number_format($totalVariants), 'مجموع متغيرات جميع المنتجات'],
    ['متوسط السعر الأصلي', $totalProducts > 0 ? number_format($totalOriginalPrice/$totalProducts, 2) . ' ر.س' : '0 ر.س', 'متوسط سعر المنتج الواحد'],
    ['متوسط السعر النهائي', $totalProducts > 0 ? number_format($totalFinalPrice/$totalProducts, 2) . ' ر.س' : '0 ر.س', 'متوسط السعر بعد الخصم'],
    ['متوسط الكمية', $totalProducts > 0 ? number_format($totalQuantity/$totalProducts, 1) : '0', 'متوسط الكمية لكل منتج'],
    ['البائع', $sellerName, 'اسم البائع المختار للتقرير']
];

// Add summary data with styling
$summaryRow = $summaryStartRow + 1;
foreach ($summaryData as $index => $rowData) {
    if ($index == 0) { // Header row for summary table
        $sheet->setCellValue("C{$summaryRow}", $rowData[0]);
        $sheet->setCellValue("F{$summaryRow}", $rowData[1]);
        $sheet->setCellValue("I{$summaryRow}", $rowData[2]);
        
        $summarySubHeaderStyle = [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '455A64']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '263238']]]
        ];
        $sheet->getStyle("C{$summaryRow}:I{$summaryRow}")->applyFromArray($summarySubHeaderStyle);
    } else {
        $sheet->setCellValue("C{$summaryRow}", $rowData[0]);
        $sheet->setCellValue("F{$summaryRow}", $rowData[1]);
        $sheet->setCellValue("I{$summaryRow}", $rowData[2]);
        
        // Alternating colors for summary rows
        $bgColor = ($index % 2 == 0) ? 'F1F8E9' : 'FFFFFF';
        $summaryDataStyle = [
            'font' => ['size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bgColor]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]
        ];
        $sheet->getStyle("C{$summaryRow}:I{$summaryRow}")->applyFromArray($summaryDataStyle);
        
        // Special styling for values column
        $sheet->getStyle("F{$summaryRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("F{$summaryRow}")->getFont()->setBold(true);
        
        // Color coding for status rows
        if (strpos($rowData[0], 'النشطة') !== false) {
            $sheet->getStyle("F{$summaryRow}")->getFont()->getColor()->setRGB('2E7D32'); // Green
        } elseif (strpos($rowData[0], 'غير النشطة') !== false) {
            $sheet->getStyle("F{$summaryRow}")->getFont()->getColor()->setRGB('D32F2F'); // Red
        } elseif (strpos($rowData[0], 'إجمالي') !== false) {
            $sheet->getStyle("F{$summaryRow}")->getFont()->getColor()->setRGB('1976D2'); // Blue
        }
    }
    
    $sheet->getRowDimension($summaryRow)->setRowHeight(22);
    $summaryRow++;
}

// Add a beautiful footer note
$footerRow = $summaryRow + 1;
$footerText = 'تم إنشاء هذا التقرير في ' . date('Y-m-d H:i:s') . ' | نظام إدارة تكمول';
$sheet->setCellValue("A{$footerRow}", $footerText);
$sheet->mergeCells("A{$footerRow}:M{$footerRow}");

$footerStyle = [
    'font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => '757575']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FAFAFA']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E0E0E0']]]
];
$sheet->getStyle("A{$footerRow}:M{$footerRow}")->applyFromArray($footerStyle);
$sheet->getRowDimension($footerRow)->setRowHeight(25);

// ===== END OF SUMMARY SECTION =====

// Generate filename (using English to avoid encoding issues)
$totalProducts = $row - 3; // Subtract 3 because we start from row 3
if ($includeActualImages) {
    if ($imagesLoadedCount > 0) {
        $imagesSuffix = "_IMAGES_LOADED_{$imagesLoadedCount}of{$totalProducts}";
    } else {
        $imagesSuffix = "_NO_IMAGES_LOADED";
    }
} else {
    $imagesSuffix = '_IMAGE_LINKS_ONLY';
}

$sellerNameSafe = preg_replace('/[^a-zA-Z0-9]/', '', transliterate_arabic($sellerName));
if (empty($sellerNameSafe)) {
    $sellerNameSafe = 'seller';
}
$filename = 'products_' . substr($sellerNameSafe, 0, 15) . $imagesSuffix . '_' . date('Y-m-d_H-i-s') . '.xlsx';

// Clean output buffer before sending headers
if (ob_get_level()) {
    ob_end_clean();
}

// Check if headers were already sent
if (headers_sent($file, $line)) {
    // Clean buffer before exit
    if (ob_get_level()) {
        ob_end_clean();
    }
    die("Headers already sent in $file on line $line");
}

// Set headers for download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Pragma: public');

try {
    // Create writer and output
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    
    // Flush output
    if (ob_get_level()) {
        ob_end_flush();
    }
    flush();
    
} catch (Exception $e) {
    // Clean output buffer first
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // If Excel generation fails, provide a simple error response
    header('Content-Type: text/plain; charset=utf-8');
    echo 'خطأ في إنشاء ملف Excel: ' . $e->getMessage();
} finally {
    // Clean up temporary image files
    if (isset($tempFiles) && !empty($tempFiles)) {
        foreach ($tempFiles as $tempFile) {
            if (file_exists($tempFile)) {
                @unlink($tempFile);
            }
        }
    }
    
    // Clean up
    if (isset($spreadsheet)) {
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);
    }
}

exit;
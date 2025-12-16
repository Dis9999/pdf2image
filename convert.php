<?php

declare(strict_types=1);

/**
 * PDF → image-PDF (stable for tables & complex layouts)
 * PHP 8.2 + Imagick (Windows / Laragon)
 */

$baseDir   = __DIR__;
$inputDir  = $baseDir . '/input/';
$outputDir = $baseDir . '/output/';
$fontFile  = $baseDir . '/fonts/DejaVuSans.ttf';

$options = getopt('', [
    'watermark::',
    'dpi::',
    'quality::',
]);

$watermark = $options['watermark'] ?? null;
$dpi       = isset($options['dpi']) ? (int)$options['dpi'] : 150;
$quality   = isset($options['quality']) ? (int)$options['quality'] : 75;

if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$pdfFiles = glob($inputDir . '*.pdf');
if (!$pdfFiles) {
    die("[Error] PDF file was not found \n");
}

foreach ($pdfFiles as $pdfFile) {

    $name = pathinfo($pdfFile, PATHINFO_FILENAME);
    echo "[Processing] $name.pdf\n";

    // HOW MANY PAGES
    $probe = new Imagick();
    $probe->pingImage($pdfFile);
    $pageCount = $probe->getNumberImages();
    $probe->clear();

    echo "  Pages: $pageCount\n";

    $images = [];

    for ($i = 0; $i < $pageCount; $i++) {

        echo "  → page " . ($i + 1) . "\n";

        $page = new Imagick();
        $page->setResolution($dpi, $dpi);
        $page->readImage($pdfFile . "[$i]");

        // WHITE BACKGROUND (critical)
        $page->setImageBackgroundColor('white');
        $page = $page->flattenImages();

        //  OPTIMIZE
        $page->setImageColorspace(Imagick::COLORSPACE_SRGB);
        $page->setImageFormat('jpeg');
        $page->setImageCompression(Imagick::COMPRESSION_JPEG);
        $page->setImageCompressionQuality($quality);
        $page->stripImage();

        //  WATERMARK
        if ($watermark) {
            $draw = new ImagickDraw();
            $draw->setFont($fontFile);
            $draw->setFontSize(72);
            $draw->setFillColor('rgba(0,0,0,0.15)');
            $draw->setTextAntialias(true);

            $page->annotateImage(
                $draw,
                $page->getImageWidth() / 4,
                $page->getImageHeight() / 2,
                -30,
                $watermark
            );
        }

        $jpg = "$outputDir/{$name}_page_" . ($i + 1) . '.jpg';
        $page->writeImage($jpg);
        $images[] = $jpg;

        $page->clear();
    }

    // BUILD PDF
    $pdf = new Imagick();
    foreach ($images as $img) {
        $pdf->readImage($img);
    }

    $pdf->setImageFormat('pdf');
    $pdf->setImageCompression(Imagick::COMPRESSION_JPEG);
    $pdf->setImageCompressionQuality($quality);
    $pdf->stripImage();

    $out = "$outputDir/{$name}_protected.pdf";
    $pdf->writeImages($out, true);

    foreach ($images as $img) {
        unlink($img);
    }

    $pdf->clear();

    echo "[Success] DONE: {$name}_protected.pdf\n\n";
}

echo "[Success] Finished\n";

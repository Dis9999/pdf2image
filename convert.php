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
    'fontsize::',
]);

$watermark = $options['watermark'] ?? null;
$dpi       = isset($options['dpi']) ? (int)$options['dpi'] : 150;
$quality   = isset($options['quality']) ? (int)$options['quality'] : 75;
$fontsize  = isset($options['fontsize']) ? (int)$options['fontsize'] : 72;
$fontsize  = max(12, min(300, $fontsize));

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

        // WATERMARK (TRUE CENTER, ROTATION SAFE)
        if ($watermark) {
            // ---- detect page brightness ----
            $sample = clone $page;
            $sample->resizeImage(50, 50, Imagick::FILTER_GAUSSIAN, 1);
            $stats = $sample->getImageChannelStatistics();
            $sample->clear();

            $mean = $stats[Imagick::CHANNEL_RED]['mean'] +
                $stats[Imagick::CHANNEL_GREEN]['mean'] +
                $stats[Imagick::CHANNEL_BLUE]['mean'];

            $isDark = $mean < (3 * 32768 / 2);

            echo "isDark: $isDark\n";

            // ---- watermark ----
            $draw = new ImagickDraw();
            $draw->setFont($fontFile);
            $draw->setFontSize($fontsize);
            $draw->setTextAntialias(true);
            $draw->setGravity(Imagick::GRAVITY_CENTER);

            if ($isDark) {
                $draw->setFillColor('rgba(255,255,255,0.5)');
                // $draw->setStrokeColor('rgba(0,0,0,0.3)');
            } else {
                $draw->setFillColor('rgba(0,0,0,0.15)');
            }

            $page->annotateImage($draw, 0, 0, -30, $watermark);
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
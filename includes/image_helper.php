<?php
class ImageProcessor
{
    private $watermarkPath = 'assets/image/watermark.png';

    private $sizes = [
        'banner' => ['width' => 1200, 'height' => 400, 'quality' => 85],
        'logo' => ['width' => 300, 'height' => 300, 'quality' => 90],
        'product' => ['width' => 800, 'height' => 800, 'quality' => 85],
        'thumbnail' => ['width' => 300, 'height' => 300, 'quality' => 80]
    ];

    public function processImage($sourcePath, $destPath, $type = 'product', $addWatermark = true)
    {
        if (!file_exists($sourcePath)) {
            return false;
        }

        $imageInfo = getimagesize($sourcePath);
        if (!$imageInfo) {
            return false;
        }

        $mimeType = $imageInfo['mime'];
        $originalWidth = $imageInfo[0];
        $originalHeight = $imageInfo[1];

        $sourceImage = $this->createImageFromFile($sourcePath, $mimeType);
        if (!$sourceImage) {
            return false;
        }

        $config = $this->sizes[$type] ?? $this->sizes['product'];
        $targetWidth = $config['width'];
        $targetHeight = $config['height'];
        $quality = $config['quality'];

        $dimensions = $this->calculateDimensions($originalWidth, $originalHeight, $targetWidth, $targetHeight, $type);

        $processedImage = imagecreatetruecolor($dimensions['finalWidth'], $dimensions['finalHeight']);

        if ($mimeType === 'image/png') {
            imagealphablending($processedImage, false);
            imagesavealpha($processedImage, true);
            $transparent = imagecolorallocatealpha($processedImage, 255, 255, 255, 127);
            imagefilledrectangle($processedImage, 0, 0, $dimensions['finalWidth'], $dimensions['finalHeight'], $transparent);
            imagealphablending($processedImage, true);
        } else {
            $white = imagecolorallocate($processedImage, 255, 255, 255);
            imagefilledrectangle($processedImage, 0, 0, $dimensions['finalWidth'], $dimensions['finalHeight'], $white);
        }
        imagecopyresampled(
            $processedImage,
            $sourceImage,
            $dimensions['destX'],
            $dimensions['destY'],
            $dimensions['srcX'],
            $dimensions['srcY'],
            $dimensions['destWidth'],
            $dimensions['destHeight'],
            $dimensions['srcWidth'],
            $dimensions['srcHeight']
        );

        if ($addWatermark && $type !== 'logo' && file_exists($this->watermarkPath)) {
            $processedImage = $this->addWatermark($processedImage, $dimensions['finalWidth'], $dimensions['finalHeight']);
        }

        $destDir = dirname($destPath);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0777, true);
        }

        $saved = $this->saveImage($processedImage, $destPath, $mimeType, $quality);

        imagedestroy($sourceImage);
        imagedestroy($processedImage);

        return $saved ? $destPath : false;
    }

    private function calculateDimensions($srcWidth, $srcHeight, $targetWidth, $targetHeight, $type)
    {
        if ($type === 'logo') {
            $ratio = min($targetWidth / $srcWidth, $targetHeight / $srcHeight);
            $newWidth = (int)($srcWidth * $ratio);
            $newHeight = (int)($srcHeight * $ratio);

            return [
                'srcX' => 0,
                'srcY' => 0,
                'srcWidth' => $srcWidth,
                'srcHeight' => $srcHeight,
                'destX' => (int)(($targetWidth - $newWidth) / 2),
                'destY' => (int)(($targetHeight - $newHeight) / 2),
                'destWidth' => $newWidth,
                'destHeight' => $newHeight,
                'finalWidth' => $targetWidth,
                'finalHeight' => $targetHeight
            ];
        }

        $srcRatio = $srcWidth / $srcHeight;
        $targetRatio = $targetWidth / $targetHeight;

        if ($srcRatio > $targetRatio) {
            $cropWidth = (int)($srcHeight * $targetRatio);
            $cropHeight = $srcHeight;
            $srcX = (int)(($srcWidth - $cropWidth) / 2);
            $srcY = 0;
        } else {
            $cropWidth = $srcWidth;
            $cropHeight = (int)($srcWidth / $targetRatio);
            $srcX = 0;
            $srcY = (int)(($srcHeight - $cropHeight) / 2);
        }

        return [
            'srcX' => $srcX,
            'srcY' => $srcY,
            'srcWidth' => $cropWidth,
            'srcHeight' => $cropHeight,
            'destX' => 0,
            'destY' => 0,
            'destWidth' => $targetWidth,
            'destHeight' => $targetHeight,
            'finalWidth' => $targetWidth,
            'finalHeight' => $targetHeight
        ];
    }

    private function addWatermark($image, $imageWidth, $imageHeight)
    {
        $watermark = imagecreatefrompng($this->watermarkPath);
        if (!$watermark) {
            return $image;
        }

        $watermarkWidth = imagesx($watermark);
        $watermarkHeight = imagesy($watermark);
        $maxWatermarkWidth = (int)($imageWidth * 0.2);
        if ($watermarkWidth > $maxWatermarkWidth) {
            $scale = $maxWatermarkWidth / $watermarkWidth;
            $newWatermarkWidth = (int)($watermarkWidth * $scale);
            $newWatermarkHeight = (int)($watermarkHeight * $scale);

            $scaledWatermark = imagecreatetruecolor($newWatermarkWidth, $newWatermarkHeight);
            imagealphablending($scaledWatermark, false);
            imagesavealpha($scaledWatermark, true);
            $transparent = imagecolorallocatealpha($scaledWatermark, 255, 255, 255, 127);
            imagefilledrectangle($scaledWatermark, 0, 0, $newWatermarkWidth, $newWatermarkHeight, $transparent);

            imagecopyresampled(
                $scaledWatermark,
                $watermark,
                0,
                0,
                0,
                0,
                $newWatermarkWidth,
                $newWatermarkHeight,
                $watermarkWidth,
                $watermarkHeight
            );

            imagedestroy($watermark);
            $watermark = $scaledWatermark;
            $watermarkWidth = $newWatermarkWidth;
            $watermarkHeight = $newWatermarkHeight;
        }

        $padding = 10;
        $destX = $imageWidth - $watermarkWidth - $padding;
        $destY = $imageHeight - $watermarkHeight - $padding;

        imagealphablending($image, true);
        imagecopy($image, $watermark, $destX, $destY, 0, 0, $watermarkWidth, $watermarkHeight);

        imagedestroy($watermark);

        return $image;
    }

    private function createImageFromFile($path, $mimeType)
    {
        switch ($mimeType) {
            case 'image/jpeg':
            case 'image/jpg':
                return imagecreatefromjpeg($path);
            case 'image/png':
                return imagecreatefrompng($path);
            case 'image/gif':
                return imagecreatefromgif($path);
            case 'image/webp':
                return imagecreatefromwebp($path);
            default:
                return false;
        }
    }

    private function saveImage($image, $path, $mimeType, $quality = 85)
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        switch ($extension) {
            case 'jpg':
            case 'jpeg':
                return imagejpeg($image, $path, $quality);
            case 'png':
                $pngQuality = (int)((100 - $quality) / 10);
                return imagepng($image, $path, $pngQuality);
            case 'gif':
                return imagegif($image, $path);
            case 'webp':
                return imagewebp($image, $path, $quality);
            default:
                return imagejpeg($image, $path, $quality);
        }
    }

    public function createThumbnail($sourcePath, $destPath)
    {
        return $this->processImage($sourcePath, $destPath, 'thumbnail', false);
    }
}

function processUploadedImage($tmpPath, $destPath, $type = 'product', $addWatermark = true)
{
    $processor = new ImageProcessor();
    return $processor->processImage($tmpPath, $destPath, $type, $addWatermark);
}

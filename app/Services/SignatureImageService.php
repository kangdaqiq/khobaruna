<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class SignatureImageService
{
    public const SIGNATURE_WIDTH = 400;
    public const SIGNATURE_HEIGHT = 150;
    public const STAMP_WIDTH = 240;
    public const STAMP_HEIGHT = 240;

    /**
     * Standarkan gambar tanda tangan (Kepala Sekolah / Wali Kelas) ke kanvas PNG transparan 400x150 px.
     */
    public function storeSignature(UploadedFile $file, string $directory, string $filenamePrefix): string
    {
        return $this->storeStandardized(
            $file,
            $directory,
            $filenamePrefix,
            self::SIGNATURE_WIDTH,
            self::SIGNATURE_HEIGHT,
            padding: 8
        );
    }

    /**
     * Standarkan gambar stempel sekolah ke kanvas PNG transparan 240x240 px.
     */
    public function storeStamp(UploadedFile $file, string $directory, string $filenamePrefix): string
    {
        return $this->storeStandardized(
            $file,
            $directory,
            $filenamePrefix,
            self::STAMP_WIDTH,
            self::STAMP_HEIGHT,
            padding: 6
        );
    }

    /**
     * Trim margin kosong di tepi luar, sesuaikan rasio aspek, dan simpan sebagai PNG berdimensi standar.
     */
    private function storeStandardized(
        UploadedFile $file,
        string $directory,
        string $filenamePrefix,
        int $targetWidth,
        int $targetHeight,
        int $padding
    ): string {
        $directory = trim($directory, '/');

        if (!extension_loaded('gd')) {
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $path = $file->storeAs($directory, "{$filenamePrefix}.{$ext}", 'public');

            return '/storage/' . $path;
        }

        $rawBytes = @file_get_contents($file->getRealPath());
        $src = $rawBytes !== false ? @imagecreatefromstring($rawBytes) : false;

        if (!$src) {
            $ext = $file->getClientOriginalExtension() ?: 'png';
            $path = $file->storeAs($directory, "{$filenamePrefix}.{$ext}", 'public');

            return '/storage/' . $path;
        }

        if (function_exists('imagepalettetotruecolor') && !imageistruecolor($src)) {
            imagepalettetotruecolor($src);
        }
        imagealphablending($src, false);
        imagesavealpha($src, true);

        $src = $this->downscaleIfOversized($src, 1200);
        $bounds = $this->detectContentBounds($src);

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        $cropX = $bounds['x'];
        $cropY = $bounds['y'];
        $cropW = max(1, $bounds['width']);
        $cropH = max(1, $bounds['height']);

        $availW = max(1, $targetWidth - ($padding * 2));
        $availH = max(1, $targetHeight - ($padding * 2));
        $scale = min($availW / $cropW, $availH / $cropH);

        $destW = max(1, (int) round($cropW * $scale));
        $destH = max(1, (int) round($cropH * $scale));
        $destX = (int) floor(($targetWidth - $destW) / 2);
        $destY = (int) floor(($targetHeight - $destH) / 2);

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

        imagecopyresampled(
            $canvas,
            $src,
            $destX,
            $destY,
            $cropX,
            $cropY,
            $destW,
            $destH,
            min($cropW, $srcW - $cropX),
            min($cropH, $srcH - $cropY)
        );

        ob_start();
        imagepng($canvas, null, 6);
        $pngBytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($canvas);

        $relativePath = "{$directory}/{$filenamePrefix}.png";
        Storage::disk('public')->put($relativePath, $pngBytes);

        return '/storage/' . $relativePath;
    }

    /**
     * Perkecil sementara gambar yang sangat besar agar proses deteksi tepi tetap ringan.
     */
    private function downscaleIfOversized(\GdImage $img, int $maxDimension): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);

        if ($w <= $maxDimension && $h <= $maxDimension) {
            return $img;
        }

        $ratio = min($maxDimension / $w, $maxDimension / $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));

        $resized = imagecreatetruecolor($nw, $nh);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefilledrectangle($resized, 0, 0, $nw, $nh, $transparent);
        imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);

        return $resized;
    }

    /**
     * Deteksi batas area isi (mengabaikan margin transparan atau putih polos di tepi luar).
     *
     * @return array{x: int, y: int, width: int, height: int}
     */
    private function detectContentBounds(\GdImage $img): array
    {
        $w = imagesx($img);
        $h = imagesy($img);

        $minX = $w;
        $minY = $h;
        $maxX = -1;
        $maxY = -1;

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if ($this->isBackgroundPixel($img, $x, $y)) {
                    continue;
                }

                // Abaikan titik debu/noise tunggal di tepi luar jika tidak bertetangga dengan goresan
                if (!$this->hasNearbyContent($img, $x, $y, $w, $h)) {
                    continue;
                }

                if ($x < $minX) {
                    $minX = $x;
                }
                if ($x > $maxX) {
                    $maxX = $x;
                }
                if ($y < $minY) {
                    $minY = $y;
                }
                if ($y > $maxY) {
                    $maxY = $y;
                }
            }
        }

        if ($maxX < $minX || $maxY < $minY) {
            return ['x' => 0, 'y' => 0, 'width' => $w, 'height' => $h];
        }

        return [
            'x' => $minX,
            'y' => $minY,
            'width' => ($maxX - $minX) + 1,
            'height' => ($maxY - $minY) + 1,
        ];
    }

    private function isBackgroundPixel(\GdImage $img, int $x, int $y): bool
    {
        $rgba = imagecolorat($img, $x, $y);
        $alpha = ($rgba >> 24) & 0x7F;
        if ($alpha >= 118) {
            return true;
        }

        $r = ($rgba >> 16) & 0xFF;
        $g = ($rgba >> 8) & 0xFF;
        $b = $rgba & 0xFF;

        return $alpha <= 10 && $r >= 245 && $g >= 245 && $b >= 245;
    }

    private function hasNearbyContent(\GdImage $img, int $cx, int $cy, int $w, int $h): bool
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                if ($dx === 0 && $dy === 0) {
                    continue;
                }
                $nx = $cx + $dx;
                $ny = $cy + $dy;
                if ($nx >= 0 && $nx < $w && $ny >= 0 && $ny < $h && !$this->isBackgroundPixel($img, $nx, $ny)) {
                    return true;
                }
            }
        }

        return false;
    }
}

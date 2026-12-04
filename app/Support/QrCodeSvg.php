<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Bộ sinh mã QR SVG thuần PHP theo chuẩn ISO/IEC 18004 (Level L, Byte Mode, Version 1–4).
 * Không phụ thuộc thư viện ngoài hay API mạng, đảm bảo quét được bằng camera điện thoại và in sắc nét.
 */
class QrCodeSvg
{
    /**
     * Cấu hình Version 1–4 ở mức sửa lỗi L (tất cả đều dùng 1 khối Reed-Solomon duy nhất).
     *
     * @var array<int, array{size: int, data_codewords: int, ec_codewords: int, max_bytes: int}>
     */
    private const VERSIONS = [
        1 => ['size' => 21, 'data_codewords' => 19, 'ec_codewords' => 7, 'max_bytes' => 17],
        2 => ['size' => 25, 'data_codewords' => 34, 'ec_codewords' => 10, 'max_bytes' => 32],
        3 => ['size' => 29, 'data_codewords' => 55, 'ec_codewords' => 15, 'max_bytes' => 53],
        4 => ['size' => 33, 'data_codewords' => 80, 'ec_codewords' => 20, 'max_bytes' => 78],
    ];

    public static function generate(string $text, int $pixelSize = 148): string
    {
        ['matrix' => $bestMatrix, 'size' => $size, 'payload' => $payload] = self::buildMatrix($text);

        $quietZone = 4;
        $viewSize = $size + ($quietZone * 2);
        $pathParts = [];

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($bestMatrix[$r][$c]) {
                    $x = $c + $quietZone;
                    $y = $r + $quietZone;
                    $pathParts[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        $escapedLabel = htmlspecialchars($payload, ENT_QUOTES, 'UTF-8');
        $pathData = implode('', $pathParts);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" shape-rendering="crispEdges" role="img" aria-label="Mã QR phiếu hẹn %3$s" data-qr-value="%3$s"><title>Mã QR: %3$s</title><rect width="100%%" height="100%%" fill="#ffffff"/><path d="%4$s" fill="#111827"/></svg>',
            $viewSize,
            $pixelSize,
            $escapedLabel,
            $pathData
        );
    }

    /**
     * Xuất mã QR dưới dạng nhị phân PNG chuẩn RFC 2083 (không phụ thuộc extension GD/Imagick).
     */
    public static function generatePngBinary(string $text, int $scale = 8, int $quietZone = 4): string
    {
        ['matrix' => $matrix, 'size' => $size] = self::buildMatrix($text);

        $scale = max(2, min(20, $scale));
        $quietZone = max(2, $quietZone);
        $totalModules = $size + ($quietZone * 2);
        $imgSize = $totalModules * $scale;

        $whiteRun = str_repeat("\xFF", $scale);
        $darkRun = str_repeat("\x11", $scale);
        $whiteRow = "\x00".str_repeat("\xFF", $imgSize);

        $scanlines = '';
        $quietPad = str_repeat($whiteRun, $quietZone);

        for ($i = 0; $i < $quietZone * $scale; $i++) {
            $scanlines .= $whiteRow;
        }

        for ($r = 0; $r < $size; $r++) {
            $rowPixels = "\x00".$quietPad;
            for ($c = 0; $c < $size; $c++) {
                $rowPixels .= $matrix[$r][$c] ? $darkRun : $whiteRun;
            }
            $rowPixels .= $quietPad;

            for ($sy = 0; $sy < $scale; $sy++) {
                $scanlines .= $rowPixels;
            }
        }

        for ($i = 0; $i < $quietZone * $scale; $i++) {
            $scanlines .= $whiteRow;
        }

        $ihdr = pack('NNCCCCC', $imgSize, $imgSize, 8, 0, 0, 0, 0);
        $idat = gzcompress($scanlines, 9);

        return "\x89PNG\r\n\x1A\n"
            .self::pngChunk('IHDR', $ihdr)
            .self::pngChunk('IDAT', $idat !== false ? $idat : '')
            .self::pngChunk('IEND', '');
    }

    /**
     * Xuất mã QR dạng Data URI PNG (`data:image/png;base64,...`) để nhúng trực tiếp thẻ `<img>` và tải file `.png`.
     */
    public static function generatePngDataUri(string $text, int $scale = 8, int $quietZone = 4): string
    {
        return 'data:image/png;base64,'.base64_encode(self::generatePngBinary($text, $scale, $quietZone));
    }

    private static function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));
    }

    /**
     * @return array{matrix: array<int, array<int, bool>>, size: int, payload: string}
     */
    private static function buildMatrix(string $text): array
    {
        $payload = trim($text);
        if ($payload === '') {
            throw new InvalidArgumentException('Nội dung mã QR không được để trống.');
        }

        $bytes = array_values(unpack('C*', $payload) ?: []);
        $byteLength = count($bytes);

        $versionConfig = null;
        foreach (self::VERSIONS as $config) {
            if ($byteLength <= $config['max_bytes']) {
                $versionConfig = $config;
                break;
            }
        }

        if ($versionConfig === null) {
            $bytes = array_slice($bytes, 0, self::VERSIONS[4]['max_bytes']);
            $byteLength = count($bytes);
            $versionConfig = self::VERSIONS[4];
        }

        $size = $versionConfig['size'];
        $dataCodewords = self::encodeDataBytes($bytes, $byteLength, $versionConfig['data_codewords']);
        $ecCodewords = self::computeReedSolomon($dataCodewords, $versionConfig['ec_codewords']);
        $allCodewords = array_merge($dataCodewords, $ecCodewords);

        [$baseMatrix, $isFunction] = self::buildFunctionPatterns($size, $size > 21);
        self::placeCodewords($baseMatrix, $isFunction, $size, $allCodewords);

        $bestMatrix = $baseMatrix;
        $bestPenalty = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMaskAndFormat($baseMatrix, $isFunction, $size, $mask);
            $penalty = self::calculatePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMatrix = $candidate;
            }
        }

        return [
            'matrix' => $bestMatrix,
            'size' => $size,
            'payload' => $payload,
        ];
    }

    /**
     * @param  array<int, int>  $bytes
     * @return array<int, int>
     */
    private static function encodeDataBytes(array $bytes, int $length, int $capacityCodewords): array
    {
        $bits = [];
        // Byte Mode indicator: 0100
        self::appendBits($bits, 0b0100, 4);
        self::appendBits($bits, $length, 8);

        foreach ($bytes as $byte) {
            self::appendBits($bits, $byte, 8);
        }

        $capacityBits = $capacityCodewords * 8;
        $terminator = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminator);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $codewords = [];
        for ($i = 0, $total = count($bits); $i < $total; $i += 8) {
            $val = 0;
            for ($b = 0; $b < 8; $b++) {
                $val = ($val << 1) | $bits[$i + $b];
            }
            $codewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $capacityCodewords) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        return $codewords;
    }

    /**
     * @param  array<int, int>  $bits
     */
    private static function appendBits(array &$bits, int $value, int $numBits): void
    {
        for ($i = $numBits - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private static function computeReedSolomon(array $data, int $ecCount): array
    {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $exp[$i + 255] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }

        // Đa thức sinh g(x) = (x - α^0)(x - α^1)...(x - α^(ecCount-1))
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $root = $exp[$i];
            foreach ($gen as $idx => $coef) {
                $next[$idx] ^= $coef;
                $next[$idx + 1] ^= ($coef === 0) ? 0 : $exp[$log[$coef] + $log[$root]];
            }
            $gen = $next;
        }

        $remainder = array_fill(0, $ecCount, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;
            if ($factor !== 0) {
                $logFactor = $log[$factor];
                for ($j = 0; $j < $ecCount; $j++) {
                    $g = $gen[$j + 1];
                    if ($g !== 0) {
                        $remainder[$j] ^= $exp[$log[$g] + $logFactor];
                    }
                }
            }
        }

        return $remainder;
    }

    /**
     * @return array{0: array<int, array<int, bool>>, 1: array<int, array<int, bool>>}
     */
    private static function buildFunctionPatterns(int $size, bool $hasAlignment): array
    {
        $matrix = array_fill(0, $size, array_fill(0, $size, false));
        $isFunc = array_fill(0, $size, array_fill(0, $size, false));

        // 3 Finder patterns + khoảng trắng phân cách
        self::drawFinder($matrix, $isFunc, $size, 0, 0);
        self::drawFinder($matrix, $isFunc, $size, 0, $size - 7);
        self::drawFinder($matrix, $isFunc, $size, $size - 7, 0);

        // Alignment pattern cho Version 2–4 tại (size - 7, size - 7)
        if ($hasAlignment) {
            $center = $size - 7;
            for ($dy = -2; $dy <= 2; $dy++) {
                for ($dx = -2; $dx <= 2; $dx++) {
                    $r = $center + $dy;
                    $c = $center + $dx;
                    $matrix[$r][$c] = max(abs($dx), abs($dy)) !== 1;
                    $isFunc[$r][$c] = true;
                }
            }
        }

        // Timing patterns tại hàng 6 và cột 6
        for ($i = 0; $i < $size; $i++) {
            if (! $isFunc[6][$i]) {
                $matrix[6][$i] = ($i % 2 === 0);
                $isFunc[6][$i] = true;
            }
            if (! $isFunc[$i][6]) {
                $matrix[$i][6] = ($i % 2 === 0);
                $isFunc[$i][6] = true;
            }
        }

        // Dark module cố định và vùng dự trữ Format Information (15 bit x 2 bản)
        $matrix[$size - 8][8] = true;
        $isFunc[$size - 8][8] = true;

        for ($i = 0; $i <= 8; $i++) {
            $isFunc[8][$i] = true;
            $isFunc[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $isFunc[8][$size - 1 - $i] = true;
        }
        for ($i = 0; $i < 7; $i++) {
            $isFunc[$size - 1 - $i][8] = true;
        }

        return [$matrix, $isFunc];
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, array<int, bool>>  $isFunc
     */
    private static function drawFinder(array &$matrix, array &$isFunc, int $size, int $top, int $left): void
    {
        for ($dy = -1; $dy <= 7; $dy++) {
            for ($dx = -1; $dx <= 7; $dx++) {
                $r = $top + $dy;
                $c = $left + $dx;
                if ($r < 0 || $r >= $size || $c < 0 || $c >= $size) {
                    continue;
                }
                $inFinder = ($dx >= 0 && $dx <= 6 && $dy >= 0 && $dy <= 6);
                $isDark = $inFinder && (
                    $dx === 0 || $dx === 6 || $dy === 0 || $dy === 6 ||
                    ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4)
                );
                $matrix[$r][$c] = $isDark;
                $isFunc[$r][$c] = true;
            }
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, array<int, bool>>  $isFunc
     * @param  array<int, int>  $codewords
     */
    private static function placeCodewords(array &$matrix, array $isFunc, int $size, array $codewords): void
    {
        $bitIdx = 0;
        $totalBits = count($codewords) * 8;
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                $r = $upward ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $c = $right - $j;
                    if (! $isFunc[$r][$c] && $bitIdx < $totalBits) {
                        $byte = $codewords[intdiv($bitIdx, 8)];
                        $matrix[$r][$c] = (($byte >> (7 - ($bitIdx % 8))) & 1) === 1;
                        $bitIdx++;
                    }
                }
            }
            $upward = ! $upward;
        }
    }

    /**
     * @param  array<int, array<int, bool>>  $baseMatrix
     * @param  array<int, array<int, bool>>  $isFunc
     * @return array<int, array<int, bool>>
     */
    private static function applyMaskAndFormat(array $baseMatrix, array $isFunc, int $size, int $mask): array
    {
        $matrix = $baseMatrix;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if (! $isFunc[$r][$c] && self::maskBit($mask, $r, $c)) {
                    $matrix[$r][$c] = ! $matrix[$r][$c];
                }
            }
        }

        // Level L = 01, đa thức BCH (15,5) = 0x537, XOR mask = 0x5412
        $data = (0b01 << 3) | $mask;
        $rem = $data << 10;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x537 << ($i - 10));
            }
        }
        $formatBits = (($data << 10) | $rem) ^ 0x5412;

        $topLeftRowCols = [0, 1, 2, 3, 4, 5, 7, 8];
        foreach ($topLeftRowCols as $idx => $c) {
            $bit = (($formatBits >> (14 - $idx)) & 1) === 1;
            $matrix[8][$c] = $bit;
        }

        $topLeftColRows = [7, 5, 4, 3, 2, 1, 0];
        foreach ($topLeftColRows as $idx => $r) {
            $bit = (($formatBits >> (6 - $idx)) & 1) === 1;
            $matrix[$r][8] = $bit;
        }

        for ($i = 0; $i < 7; $i++) {
            $matrix[$size - 1 - $i][8] = (($formatBits >> (14 - $i)) & 1) === 1;
        }
        for ($i = 0; $i < 8; $i++) {
            $matrix[8][$size - 8 + $i] = (($formatBits >> (7 - $i)) & 1) === 1;
        }

        return $matrix;
    }

    private static function maskBit(int $mask, int $r, int $c): bool
    {
        return match ($mask) {
            0 => ($r + $c) % 2 === 0,
            1 => $r % 2 === 0,
            2 => $c % 3 === 0,
            3 => ($r + $c) % 3 === 0,
            4 => (intdiv($r, 2) + intdiv($c, 3)) % 2 === 0,
            5 => (($r * $c) % 2 + ($r * $c) % 3) === 0,
            6 => ((($r * $c) % 2 + ($r * $c) % 3) % 2) === 0,
            default => ((($r + $c) % 2 + ($r * $c) % 3) % 2) === 0,
        };
    }

    /**
     * @param  array<int, array<int, bool>>  $matrix
     */
    private static function calculatePenalty(array $matrix, int $size): int
    {
        $penalty = 0;
        $darkCount = 0;

        for ($i = 0; $i < $size; $i++) {
            $rowRun = 1;
            $colRun = 1;
            for ($j = 0; $j < $size; $j++) {
                if ($matrix[$i][$j]) {
                    $darkCount++;
                }
                if ($j > 0) {
                    if ($matrix[$i][$j] === $matrix[$i][$j - 1]) {
                        $rowRun++;
                        if ($rowRun === 5) {
                            $penalty += 3;
                        } elseif ($rowRun > 5) {
                            $penalty++;
                        }
                    } else {
                        $rowRun = 1;
                    }

                    if ($matrix[$j][$i] === $matrix[$j - 1][$i]) {
                        $colRun++;
                        if ($colRun === 5) {
                            $penalty += 3;
                        } elseif ($colRun > 5) {
                            $penalty++;
                        }
                    } else {
                        $colRun = 1;
                    }
                }
            }
        }

        $total = $size * $size;
        $percent = ($darkCount * 100) / $total;
        $penalty += (int) (abs($percent - 50) / 5) * 10;

        return $penalty;
    }
}

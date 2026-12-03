<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Penulis arsip PKZIP 2.0 murni menggunakan ekstensi zlib tanpa bergantung pada ext-zip.
 */
class SimpleZipWriter
{
    /**
     * @var list<array{path: string, content: string}>
     */
    private array $files = [];

    public function addFile(string $path, string $content): self
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $this->files[] = [
            'path' => $normalized,
            'content' => $content,
        ];

        return $this;
    }

    public function toBinary(): string
    {
        $localData = '';
        $centralDirectory = '';
        $offset = 0;

        $now = getdate();
        $dosTime = (($now['hours'] & 0x1F) << 11)
            | (($now['minutes'] & 0x3F) << 5)
            | (($now['seconds'] >> 1) & 0x1F);
        $dosDate = ((max(0, $now['year'] - 1980) & 0x7F) << 9)
            | (($now['mon'] & 0x0F) << 5)
            | ($now['mday'] & 0x1F);

        foreach ($this->files as $entry) {
            $name = $entry['path'];
            $content = $entry['content'];
            $uncompressedLen = strlen($content);
            $crc = crc32($content) & 0xFFFFFFFF;
            $compressed = gzdeflate($content, 6);

            if ($compressed === false) {
                $compressed = $content;
                $method = 0;
            } else {
                $method = 8;
            }

            $compressedLen = strlen($compressed);
            $nameLen = strlen($name);

            // Local file header (PKZIP 2.0 + flag UTF-8 bit 11 = 0x0800)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0x0800,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,
            ).$name.$compressed;

            // Central directory header
            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0x0800,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedLen,
                $uncompressedLen,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset,
            ).$name;

            $localData .= $localHeader;
            $centralDirectory .= $centralHeader;
            $offset += strlen($localHeader);
        }

        $fileCount = count($this->files);
        $cdSize = strlen($centralDirectory);

        $endOfCentralDirectory = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $fileCount,
            $fileCount,
            $cdSize,
            $offset,
            0,
        );

        return $localData.$centralDirectory.$endOfCentralDirectory;
    }
}

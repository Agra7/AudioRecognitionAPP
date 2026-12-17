<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Reads the lyrics files that publishers send: .docx, .txt and .lrc
 */
class LyricsFile
{
    public const EXTENSIONS = ['docx', 'txt', 'lrc'];

    private const MAX_XML_BYTES = 10 * 1024 * 1024;
    private const COMPOSER = '/^(?:ciptaan|cipt\.?|cipta|pencipta|composer|composed by|written by)\b[\s.:]*(\S.*)$/iu';
    private const TIMESTAMP = '/\[\d{1,3}:\d{2}(?:[.:]\d{1,3})?\]/';

    /**
     * @return array{lyrics: string, synced_lyrics: ?string, title: ?string, composer: ?string}
     */
    public function read(string $path, string $extension): array
    {
        $text = strtolower($extension) === 'docx'
            ? $this->docxText($path)
            : $this->decode((string) file_get_contents($path));

        if (str_contains($text, "\0")) {
            throw new RuntimeException('This is not a text file');
        }

        $text = $this->tidy($text);
        $synced = preg_match(self::TIMESTAMP, $text) ? $text : null;
        [$title, $composer, $lyrics] = $this->splitHeader($synced === null ? $text : $this->withoutTimestamps($text));

        if ($lyrics === '') {
            throw new RuntimeException('No text found in this file. If the lyrics are a picture or a scan, type or paste them instead.');
        }

        return ['lyrics' => $lyrics, 'synced_lyrics' => $synced, 'title' => $title, 'composer' => $composer];
    }

    /**
     * Publisher files start with the title, then "Ciptaan <composer>", then an empty line.
     * These lines are not sung, so they are kept out of the lyrics.
     */
    private function splitHeader(string $text): array
    {
        [$header, $lyrics] = explode("\n\n", $text, 2) + [1 => ''];
        $lines = explode("\n", $header);

        if (count($lines) > 3 || !preg_match(self::COMPOSER, trim($lines[1] ?? ''), $match)) {
            return [null, null, $text];
        }

        return [trim($lines[0]), trim($match[1]), trim($lyrics)];
    }

    private function docxText(string $path): string
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('This Word file cannot be opened. It may be damaged or protected with a password.');
        }
        $size = $zip->statName('word/document.xml')['size'] ?? 0;
        $xml = $size > 0 && $size <= self::MAX_XML_BYTES ? $zip->getFromName('word/document.xml') : false;
        $zip->close();

        $document = new DOMDocument();
        if (!$xml || !@$document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('This Word file cannot be read');
        }

        $xpath = new DOMXPath($document);
        $lines = [];
        foreach ($xpath->query('//*[local-name()="p"][not(ancestor::*[local-name()="Fallback"])]') as $paragraph) {
            $line = '';
            // Only runs of this paragraph: a text box holds paragraphs of its own.
            // "Fallback" repeats a text box for old Word versions, "moveFrom" is text moved elsewhere.
            $parts = $xpath->query(
                './/*[local-name()="r"]/*[local-name()="t" or local-name()="br" or local-name()="cr" or local-name()="tab"]'
                . '[not(ancestor::*[local-name()="Fallback" or local-name()="moveFrom"])]',
                $paragraph
            );
            foreach ($parts as $part) {
                if (!$xpath->query('ancestor::*[local-name()="p"][1]', $part)->item(0)->isSameNode($paragraph)) {
                    continue;
                }
                $line .= match ($part->localName) {
                    't' => $part->textContent,
                    'tab' => ' ',
                    default => "\n",
                };
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    private function decode(string $bytes): string
    {
        foreach (["\xEF\xBB\xBF" => 'UTF-8', "\xFF\xFE" => 'UTF-16LE', "\xFE\xFF" => 'UTF-16BE'] as $bom => $encoding) {
            if (str_starts_with($bytes, $bom)) {
                return mb_convert_encoding(substr($bytes, strlen($bom)), 'UTF-8', $encoding);
            }
        }
        if (mb_check_encoding($bytes, 'UTF-8')) {
            return $bytes;
        }
        // Old Japanese files. Other text can look valid too, but never turns into this much kana.
        if (mb_check_encoding($bytes, 'SJIS-win')) {
            $japanese = mb_convert_encoding($bytes, 'UTF-8', 'SJIS-win');
            if (preg_match_all('/[\x{3041}-\x{30FF}]/u', $japanese) >= 10) {
                return $japanese;
            }
        }

        return mb_convert_encoding($bytes, 'UTF-8', 'Windows-1252');
    }

    private function tidy(string $text): string
    {
        $text = preg_replace('/\r\n?|[\x0B\x0C\x{0085}\x{2028}\x{2029}]/u', "\n", $text);
        $text = preg_replace('/[\x00-\x08\x0E-\x1F\x7F\x{FEFF}\x{200B}]/u', '', $text);
        $text = preg_replace('/[\t\x{00A0}]/u', ' ', $text);
        $text = preg_replace('/ +$/m', '', $text);

        return trim(preg_replace('/\n{3,}/', "\n\n", $text));
    }

    private function withoutTimestamps(string $text): string
    {
        $text = preg_replace('/^\[[a-z#]+:[^\]\n]*\]\n?/im', '', $text);             // [ar:Artist], [ti:Title], ...
        $text = preg_replace([self::TIMESTAMP, '/<\d{1,3}:\d{2}(?:[.:]\d{1,3})?>/'], '', $text);
        $text = preg_replace('/^ +/m', '', $text);

        return $this->tidy($text);
    }
}

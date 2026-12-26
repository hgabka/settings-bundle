<?php

namespace Hgabka\SettingsBundle\Import;

use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

use function count;
use function is_bool;

/**
 * The rows of a CSV or XLSX file as texts, the header included.
 */
final class RedirectFileReader
{
    public const int MAX_ROWS = 10000;

    private const array DELIMITERS = [',', ';', "\t"];

    public static function isXlsxSupported(): bool
    {
        return class_exists(Xlsx::class);
    }

    /**
     * @throws InvalidArgumentException when the file can not be read or has too many rows; the message is a translation key
     *
     * @return list<list<string>>
     */
    public function read(string $path, string $extension): array
    {
        $rows = match (strtolower($extension)) {
            'csv', 'txt' => $this->readCsv($path),
            'xlsx' => $this->readXlsx($path),
            default => throw new InvalidArgumentException('hg_settings.redirect_import.error.format'),
        };

        // the header is not a redirect
        if (count($rows) > self::MAX_ROWS + 1) {
            throw new InvalidArgumentException('hg_settings.redirect_import.error.too_many_rows');
        }

        return $rows;
    }

    /**
     * @throws InvalidArgumentException
     *
     * @return list<list<string>>
     */
    private function readCsv(string $path): array
    {
        $content = is_file($path) ? file_get_contents($path) : false;
        if (false === $content) {
            throw new InvalidArgumentException('hg_settings.redirect_import.error.unreadable');
        }
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        }
        // the plain "CSV" of a Hungarian Excel is not UTF-8
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = (string) iconv('Windows-1250', 'UTF-8//IGNORE', $content);
        }

        $header = (string) strtok($content, "\r\n");
        $delimiter = self::DELIMITERS[0];
        foreach (self::DELIMITERS as $candidate) {
            if (substr_count($header, $candidate) > substr_count($header, $delimiter)) {
                $delimiter = $candidate;
            }
        }

        $stream = fopen('php://temp', 'w+');
        if (false === $stream) {
            throw new InvalidArgumentException('hg_settings.redirect_import.error.unreadable');
        }
        fwrite($stream, $content);
        rewind($stream);
        $rows = [];
        while (false !== ($row = fgetcsv($stream, null, $delimiter, '"', '')) && count($rows) <= self::MAX_ROWS + 1) {
            $rows[] = array_map(static fn (?string $cell): string => (string) $cell, $row);
        }
        fclose($stream);

        return $rows;
    }

    /**
     * @throws InvalidArgumentException
     *
     * @return list<list<string>>
     */
    private function readXlsx(string $path): array
    {
        if (!self::isXlsxSupported()) {
            throw new InvalidArgumentException('hg_settings.redirect_import.error.format');
        }

        $reader = new Xlsx();
        $reader->setReadDataOnly(true);

        try {
            if (!$reader->canRead($path)) {
                throw new InvalidArgumentException('hg_settings.redirect_import.error.unreadable');
            }
            $spreadsheet = $reader->load($path);
        } catch (ReaderException $exception) {
            throw new InvalidArgumentException('hg_settings.redirect_import.error.unreadable', previous: $exception);
        }

        // no formula calculation and no number formatting: the cells are texts
        $rows = $spreadsheet->getSheet(0)->toArray(null, false, false);
        $spreadsheet->disconnectWorksheets();

        return array_values(array_map(static fn (array $row): array => array_values(array_map(
            static fn (mixed $cell): string => is_bool($cell) ? ($cell ? 'yes' : 'no') : (string) $cell,
            $row,
        )), $rows));
    }
}

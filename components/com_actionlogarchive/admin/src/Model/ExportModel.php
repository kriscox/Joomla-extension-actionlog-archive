<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_actionlogarchive
 *
 * @copyright   Copyright (C) 2026 CoCoCo. All rights reserved.
 * @license     GNU General Public License version 3.
 */

namespace CoCoCo\Component\Actionlogarchive\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use RuntimeException;
use ZipArchive;

/**
 * Export and purge model for User Action Logs.
 */
class ExportModel extends BaseDatabaseModel
{
    /**
     * Columns exported from #__action_logs.
     *
     * @var string[]
     */
    private const COLUMNS = [
        'id',
        'message_language_key',
        'message',
        'log_date',
        'extension',
        'user_id',
        'ip_address',
    ];

    /**
     * Run an incremental export and retention purge.
     *
     * @return  array{
     *     zipBinary: string,
     *     filename: string,
     *     fromId: int,
     *     toId: int,
     *     exportCount: int,
     *     purgedCount: int
     * }
     */
    public function exportAndPurge(): array
    {
        if (!\class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP zip extension (ZipArchive) is required for action log export.');
        }

        $this->ensureSchema();

        $params = ComponentHelper::getParams('com_actionlogarchive');
        $retentionDays = max(1, (int) $params->get('retention_days', 90));
        $delimiter = (string) $params->get('csv_delimiter', ';');

        if ($delimiter !== ',' && $delimiter !== ';') {
            $delimiter = ';';
        }

        $state = $this->getStateRow();
        $lastExportedId = (int) $state->last_exported_id;
        $rows = $this->fetchRowsSince($lastExportedId);

        $fromId = $rows === [] ? 0 : (int) $rows[0]->id;
        $toId = $rows === [] ? 0 : (int) $rows[array_key_last($rows)]->id;
        $exportCount = \count($rows);

        $generatedAt = (new \DateTimeImmutable('now'))->format(DATE_ATOM);
        $siteName = $this->sanitizeFilenamePart(
            (string) Factory::getApplication()->get('sitename', 'joomla')
        );
        $stamp = (new \DateTimeImmutable('now'))->format('Y-m-d_His');
        $baseName = 'actionlogs-' . $siteName . '-' . $stamp;

        $manifest = [
            'site' => (string) Factory::getApplication()->get('sitename', 'joomla'),
            'site_url' => Uri::root(),
            'from_id' => $fromId,
            'to_id' => $toId,
            'previous_last_exported_id' => $lastExportedId,
            'count' => $exportCount,
            'retention_days' => $retentionDays,
            'generated_at' => $generatedAt,
            'csv_delimiter' => $delimiter,
        ];

        $zipBinary = $this->buildZipBinary(
            $baseName . '.csv',
            $this->buildCsv($rows, $delimiter),
            $manifest
        );

        $newLastExportedId = $exportCount > 0 ? $toId : $lastExportedId;
        $purgedCount = $this->purgeExpired($retentionDays);

        $this->saveState($newLastExportedId, $exportCount, $purgedCount);

        return [
            'zipBinary' => $zipBinary,
            'filename' => $baseName . '.zip',
            'fromId' => $fromId,
            'toId' => $toId,
            'exportCount' => $exportCount,
            'purgedCount' => $purgedCount,
        ];
    }

    /**
     * Fetch action log rows newer than the export cursor.
     *
     * @param   int  $lastExportedId  Last exported id.
     *
     * @return  object[]
     */
    private function fetchRowsSince(int $lastExportedId): array
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(self::COLUMNS))
            ->from($db->quoteName('#__action_logs'))
            ->where($db->quoteName('id') . ' > ' . $lastExportedId)
            ->order($db->quoteName('id') . ' ASC');
        $db->setQuery($query);

        return $db->loadObjectList() ?: [];
    }

    /**
     * Delete action logs older than the retention window.
     *
     * @param   int  $retentionDays  Minimum days to keep.
     *
     * @return  int  Number of deleted rows.
     */
    private function purgeExpired(int $retentionDays): int
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $cutoff = (new \DateTimeImmutable('now'))
            ->modify('-' . $retentionDays . ' days')
            ->format('Y-m-d H:i:s');

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__action_logs'))
            ->where($db->quoteName('log_date') . ' < ' . $db->quote($cutoff));
        $db->setQuery($query);
        $db->execute();

        return (int) $db->getAffectedRows();
    }

    /**
     * Build CSV contents for exported rows.
     *
     * @param   object[]  $rows       Rows to export.
     * @param   string    $delimiter  CSV delimiter.
     *
     * @return  string
     */
    private function buildCsv(array $rows, string $delimiter): string
    {
        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            throw new RuntimeException('Unable to open temporary CSV stream.');
        }

        // Do not pass a non-empty $escape argument: PHP 8.4 deprecates it and Joomla
        // can promote that deprecation to a 500 ErrorException.
        fputcsv($handle, self::COLUMNS, $delimiter, '"');

        foreach ($rows as $row) {
            $line = [];

            foreach (self::COLUMNS as $column) {
                $line[] = (string) ($row->$column ?? '');
            }

            fputcsv($handle, $line, $delimiter, '"');
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }

    /**
     * Build an in-memory zip archive containing CSV and manifest.
     *
     * @param   string  $csvFilename  CSV filename inside the zip.
     * @param   string  $csvContent   CSV content.
     * @param   array   $manifest    Manifest payload.
     *
     * @return  string
     */
    private function buildZipBinary(string $csvFilename, string $csvContent, array $manifest): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'ala');

        if ($tmpFile === false) {
            throw new RuntimeException('Unable to create temporary zip file.');
        }

        $zipPath = $tmpFile . '.zip';
        @unlink($tmpFile);

        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create zip archive.');
        }

        $zip->addFromString($csvFilename, $csvContent);
        $zip->addFromString(
            'manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"
        );
        $zip->close();

        $binary = file_get_contents($zipPath);
        @unlink($zipPath);

        if ($binary === false) {
            throw new RuntimeException('Unable to read generated zip archive.');
        }

        return $binary;
    }

    /**
     * Load the singleton state row.
     *
     * @return  object
     */
    private function getStateRow(): object
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__actionlogarchive_state'))
            ->where($db->quoteName('id') . ' = 1');
        $db->setQuery($query);
        $state = $db->loadObject();

        if ($state) {
            return $state;
        }

        $this->ensureStateRow();

        return (object) [
            'id' => 1,
            'last_exported_id' => 0,
            'last_export_at' => null,
            'last_export_count' => 0,
            'last_purged_count' => 0,
        ];
    }

    /**
     * Persist the export cursor and last run counters.
     *
     * @param   int  $lastExportedId  New cursor.
     * @param   int  $exportCount     Rows exported in this run.
     * @param   int  $purgedCount     Rows purged in this run.
     *
     * @return  void
     */
    private function saveState(int $lastExportedId, int $exportCount, int $purgedCount): void
    {
        $this->ensureStateRow();

        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $now = (new \DateTimeImmutable('now'))->format('Y-m-d H:i:s');

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__actionlogarchive_state'))
            ->set($db->quoteName('last_exported_id') . ' = ' . $lastExportedId)
            ->set($db->quoteName('last_export_at') . ' = ' . $db->quote($now))
            ->set($db->quoteName('last_export_count') . ' = ' . $exportCount)
            ->set($db->quoteName('last_purged_count') . ' = ' . $purgedCount)
            ->where($db->quoteName('id') . ' = 1');
        $db->setQuery($query);
        $db->execute();
    }

    /**
     * Ensure the state table exists.
     *
     * @return  void
     */
    private function ensureSchema(): void
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $table = $db->replacePrefix('#__actionlogarchive_state');
        $tables = $db->getTableList();

        if (\in_array($table, $tables, true)) {
            return;
        }

        $db->setQuery(
            'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__actionlogarchive_state') . ' ('
            . $db->quoteName('id') . ' INT UNSIGNED NOT NULL DEFAULT 1,'
            . $db->quoteName('last_exported_id') . ' BIGINT UNSIGNED NOT NULL DEFAULT 0,'
            . $db->quoteName('last_export_at') . ' DATETIME NULL DEFAULT NULL,'
            . $db->quoteName('last_export_count') . ' INT UNSIGNED NOT NULL DEFAULT 0,'
            . $db->quoteName('last_purged_count') . ' INT UNSIGNED NOT NULL DEFAULT 0,'
            . 'PRIMARY KEY (' . $db->quoteName('id') . ')'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci'
        );
        $db->execute();

        $this->ensureStateRow();
    }

    /**
     * Ensure the state row exists.
     *
     * @return  void
     */
    private function ensureStateRow(): void
    {
        /** @var DatabaseInterface $db */
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__actionlogarchive_state'))
            ->columns($db->quoteName([
                'id',
                'last_exported_id',
                'last_export_at',
                'last_export_count',
                'last_purged_count',
            ]))
            ->values('1, 0, NULL, 0, 0');

        try {
            $db->setQuery($query);
            $db->execute();
        } catch (\Throwable $e) {
            // Row already exists.
        }
    }

    /**
     * Keep filename parts filesystem-safe.
     *
     * @param   string  $value  Raw value.
     *
     * @return  string
     */
    private function sanitizeFilenamePart(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? 'joomla';
        $value = trim($value, '-');

        return $value !== '' ? $value : 'joomla';
    }
}

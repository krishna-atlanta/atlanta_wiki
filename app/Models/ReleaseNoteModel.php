<?php

namespace App\Models;

use CodeIgniter\Model;

class ReleaseNoteModel extends Model
{
    protected $table = 'release_notes';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $allowedFields = [
        'version',
        'title',
        'release_date',
        'summary',
        'features',
        'improvements',
        'bug_fixes',
        'security_updates',
        'status',
        'sort_order',
        'created_at',
        'updated_at',
    ];

    /**
     * Finds all published release notes ordered from newest to oldest.
     *
     * @return list<array<string, mixed>>
     */
    public function findPublished(): array
    {
        $rows = $this->where('status', 1)
            ->orderBy('release_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();

        foreach ($rows as &$row) {
            $row['features_list']         = $this->parseList($row['features'] ?? null);
            $row['improvements_list']     = $this->parseList($row['improvements'] ?? null);
            $row['bug_fixes_list']        = $this->parseList($row['bug_fixes'] ?? null);
            $row['security_updates_list'] = $this->parseList($row['security_updates'] ?? null);
        }
        unset($row);

        return $rows;
    }

    /**
     * Finds all release notes (both draft and published) for administration.
     *
     * @return list<array<string, mixed>>
     */
    public function findAllForAdmin(): array
    {
        $rows = $this->orderBy('release_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll();

        foreach ($rows as &$row) {
            $row['features_list']         = $this->parseList($row['features'] ?? null);
            $row['improvements_list']     = $this->parseList($row['improvements'] ?? null);
            $row['bug_fixes_list']        = $this->parseList($row['bug_fixes'] ?? null);
            $row['security_updates_list'] = $this->parseList($row['security_updates'] ?? null);
        }
        unset($row);

        return $rows;
    }

    /**
     * Finds a single release note with parsed change lists.
     *
     * @return array<string, mixed>|null
     */
    public function findNote(int $id): ?array
    {
        $row = $this->find($id);
        if ($row === null) {
            return null;
        }

        $row['features_list']         = $this->parseList($row['features'] ?? null);
        $row['improvements_list']     = $this->parseList($row['improvements'] ?? null);
        $row['bug_fixes_list']        = $this->parseList($row['bug_fixes'] ?? null);
        $row['security_updates_list'] = $this->parseList($row['security_updates'] ?? null);

        return $row;
    }

    /**
     * Parses a string or JSON into an array of list items.
     *
     * @param mixed $data
     * @return list<string>
     */
    public function parseList(mixed $data): array
    {
        if (is_array($data)) {
            return array_values(array_filter(array_map('trim', $data)));
        }

        if (! is_string($data) || trim($data) === '') {
            return [];
        }

        $trimmed = trim($data);
        if (str_starts_with($trimmed, '[') && str_ends_with($trimmed, ']')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('trim', $decoded)));
            }
        }

        // Newline-separated list
        $lines = preg_split('/\r\n|\r|\n/', $trimmed);
        $clean = [];
        foreach ($lines as $line) {
            $item = trim(ltrim(trim($line), "-* \t"));
            if ($item !== '') {
                $clean[] = $item;
            }
        }

        return $clean;
    }

    /**
     * Encodes string or array into sanitized JSON array string.
     *
     * @param mixed $input
     * @return string
     */
    public function encodeList(mixed $input): string
    {
        $list = $this->parseList($input);
        return json_encode($list, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}

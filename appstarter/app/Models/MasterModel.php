<?php

namespace App\Models;

use App\Libraries\MasterSections;
use CodeIgniter\Database\BaseConnection;

/** One user's master data. Every query is limited to that user. */
class MasterModel
{
    private BaseConnection $db;

    public function __construct(private readonly int $userId)
    {
        $this->db = db_connect();
    }

    public function personal(): array
    {
        return $this->db->table('master_personal')->where('user_id', $this->userId)->get()->getRowArray() ?? [];
    }

    public function savePersonal(array $data): void
    {
        $this->save('master_personal', $data, $this->personal()['id'] ?? null);
    }

    /** Dated sections come newest first, with current entries (no end date) on top. */
    public function entries(string $section): array
    {
        $def = MasterSections::SECTIONS[$section];
        $q = $this->db->table($def['table'])->where('user_id', $this->userId);
        if (isset($def['fields']['start_date'])) {
            if ($section !== 'certifications') {
                $q->orderBy("CASE WHEN end_date IS NULL THEN 0 ELSE 1 END", '', false)->orderBy('end_date', 'DESC');
            }
            $q->orderBy('start_date', 'DESC');
        }

        return $q->orderBy('id', 'ASC')->get()->getResultArray();
    }

    /** @return array<string, list<array>> */
    public function all(): array
    {
        $out = [];
        foreach (array_keys(MasterSections::SECTIONS) as $section) {
            $out[$section] = $this->entries($section);
        }

        return $out;
    }

    public function find(string $section, int $id): ?array
    {
        return $this->db->table(MasterSections::SECTIONS[$section]['table'])
            ->where(['id' => $id, 'user_id' => $this->userId])->get()->getRowArray();
    }

    public function saveEntry(string $section, array $data, ?int $id = null): void
    {
        $this->save(MasterSections::SECTIONS[$section]['table'], $data, $id);
    }

    public function delete(string $section, int $id): void
    {
        $this->db->table(MasterSections::SECTIONS[$section]['table'])->where(['id' => $id, 'user_id' => $this->userId])->delete();
    }

    private function save(string $table, array $data, ?int $id): void
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        if ($id) {
            $this->db->table($table)->where(['id' => $id, 'user_id' => $this->userId])->update($data);
        } else {
            $this->db->table($table)->insert($data + ['user_id' => $this->userId, 'created_at' => $data['updated_at']]);
        }
    }
}

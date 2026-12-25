<?php

namespace App\Database\Migrations;

use App\Libraries\MasterSections;
use CodeIgniter\Database\Migration;

class CreateSchema extends Migration
{
    public function up()
    {
        $this->table('users', [
            'username'      => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'display_name'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'password_hash' => ['type' => 'VARCHAR', 'constraint' => 255],
            'avatar'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
        ], false);

        // Personal details: one row per user.
        $this->table('master_personal', $this->columns(MasterSections::PERSONAL));

        $this->table('master_experience', $this->columns(MasterSections::SECTIONS['experience']['fields']));
        $this->table('master_education', $this->columns(MasterSections::SECTIONS['education']['fields']));
        $this->table('master_skill', $this->columns(MasterSections::SECTIONS['skills']['fields']));
        $this->table('master_language', $this->columns(MasterSections::SECTIONS['languages']['fields']));
        $this->table('master_project', $this->columns(MasterSections::SECTIONS['projects']['fields']));
        $this->table('master_certification', $this->columns(MasterSections::SECTIONS['certifications']['fields']));

        $this->table('jobs', [
            'title'       => ['type' => 'VARCHAR', 'constraint' => 200],
            'company'     => ['type' => 'VARCHAR', 'constraint' => 200],
            'job_ref'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'url'         => ['type' => 'VARCHAR', 'constraint' => 2000, 'null' => true],
            'description' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'notes'       => ['type' => 'TEXT', 'null' => true],
        ]);

        // Each tailoring is kept. `content` is a full JSON copy, so later edits
        // to the master data never change a resume that was already sent.
        $this->table('resumes', [
            'job_id'  => ['type' => 'INT', 'unsigned' => true],
            'content' => ['type' => 'MEDIUMTEXT'],
            'model'   => ['type' => 'VARCHAR', 'constraint' => 60],
        ], true, ['job_id' => 'jobs']);
    }

    public function down()
    {
        foreach (['resumes', 'jobs', 'master_certification', 'master_project', 'master_language', 'master_skill', 'master_education', 'master_experience', 'master_personal', 'users'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }

    private function table(string $name, array $columns, bool $owned = true, array $foreign = []): void
    {
        $this->forge->addField(['id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true]]);
        if ($owned) {
            $this->forge->addField(['user_id' => ['type' => 'INT', 'unsigned' => true]]);
            $foreign['user_id'] = 'users';
        }
        $this->forge->addField($columns + [
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        if ($name === 'master_personal') {
            $this->forge->addUniqueKey('user_id');
        }
        foreach ($foreign as $column => $parent) {
            $this->forge->addForeignKey($column, $parent, 'id', 'CASCADE', 'CASCADE');
        }
        $this->forge->createTable($name);
    }

    /** Turns form field definitions into column definitions. */
    private function columns(array $fields): array
    {
        return array_map(static fn (array $f) => match ($f['type']) {
            'textarea' => ['type' => 'TEXT', 'null' => true],
            'number'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            default    => ['type' => 'VARCHAR', 'constraint' => $f['max'] ?? 200, 'null' => true],
        }, $fields);
    }
}

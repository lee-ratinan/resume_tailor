<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Remembers which model the user picked. `model` is the one that answered, which can be a fallback. */
class AddRequestedModel extends Migration
{
    public function up()
    {
        $this->forge->addColumn('resumes', ['requested_model' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('resumes', 'requested_model');
    }
}

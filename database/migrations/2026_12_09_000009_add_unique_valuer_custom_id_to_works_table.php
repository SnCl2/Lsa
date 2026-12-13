<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('works', function (Blueprint $table) {
            // custom_id is unique per valuer (the app already validates it that way);
            // the composite UNIQUE index also closes the concurrent-creation race in
            // Work::generateNextCustomId (check-then-insert would otherwise allow
            // two works to receive the same next number).
            $table->unique(['valuer', 'custom_id'], 'works_valuer_custom_id_unique');
        });
    }

    public function down()
    {
        Schema::table('works', function (Blueprint $table) {
            $table->dropIndex('works_valuer_custom_id_unique');
        });
    }
};

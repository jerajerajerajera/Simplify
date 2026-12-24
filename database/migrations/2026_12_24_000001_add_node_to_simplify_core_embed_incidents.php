<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// An incident of a whole node: one row for all its servers on the website instead of one per server. node_id names the
// node, servers holds the ids of the servers it took along (JSON), and server_id is empty. An older version of Simplify
// leaves such a row out of its list. No foreign key: Incidents closes the row of a node that is gone.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('simplify_core_embed_incidents') || Schema::hasColumn('simplify_core_embed_incidents', 'servers')) {
            return;
        }
        Schema::table('simplify_core_embed_incidents', function (Blueprint $table) {
            $table->unsignedInteger('server_id')->nullable()->change();
        });
        if (! Schema::hasColumn('simplify_core_embed_incidents', 'node_id')) {
            Schema::table('simplify_core_embed_incidents', function (Blueprint $table) {
                $table->unsignedInteger('node_id')->nullable()->index();
            });
        }
        Schema::table('simplify_core_embed_incidents', function (Blueprint $table) {
            $table->text('servers')->nullable();
        });
    }

    // Uninstalling Simplify keeps its data: Pelican rolls back a plugin's migrations on uninstall, and installing it
    // again finds every table and setting as it was.
    public function down(): void {}
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Server cards (Themes, Jeroen 29-11): where a server's banner sits in its card (banner_x and banner_y 0-100 as an
// object-position, banner_zoom 100-300 per cent) and an optional logo picture of its own. A server without them looks
// as before. Like every Simplify migration, it can run again.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('simplify_server_looks')) {
            return;
        }
        foreach (['banner_x', 'banner_y', 'banner_zoom', 'logo'] as $column) {
            if (Schema::hasColumn('simplify_server_looks', $column)) {
                continue;
            }
            Schema::table('simplify_server_looks', function (Blueprint $table) use ($column) {
                match ($column) {
                    'banner_x', 'banner_y' => $table->unsignedTinyInteger($column)->nullable(),
                    'banner_zoom' => $table->unsignedSmallInteger('banner_zoom')->nullable(),
                    'logo' => $table->string('logo', 160)->nullable(),
                };
            });
        }
    }

    // Uninstalling Simplify keeps its data: Pelican rolls back a plugin's migrations on uninstall, and installing it
    // again finds every table and setting as it was.
    public function down(): void {}
};

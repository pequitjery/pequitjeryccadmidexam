<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('driver')->change();
            $table->foreignId('driver_id')
                ->nullable()
                ->unique()
                ->constrained()
                ->nullOnDelete();
        });

        DB::table('users')
            ->where('role', 'dispatcher')
            ->update(['role' => 'admin']);

        foreach (DB::table('drivers')->orderBy('id')->get(['id', 'driver_name']) as $driver) {
            $matchingUsers = DB::table('users')
                ->where('role', 'driver')
                ->where('name', $driver->driver_name)
                ->get(['id']);

            if ($matchingUsers->count() === 1) {
                DB::table('users')
                    ->where('id', $matchingUsers->first()->id)
                    ->whereNull('driver_id')
                    ->update(['driver_id' => $driver->id]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_driver_id_unique');
            $table->dropConstrainedForeignId('driver_id');
            $table->string('role')->default('driver')->change();
        });
    }
};

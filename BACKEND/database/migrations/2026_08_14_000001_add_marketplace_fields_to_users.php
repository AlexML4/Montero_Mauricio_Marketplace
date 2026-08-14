<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('usuarios', 'api_token')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->string('api_token', 64)->nullable()->unique();
            });
        }

        DB::table('usuarios')->orderBy('id')->each(function (object $user): void {
            if (password_get_info((string) $user->password)['algo'] === null) {
                DB::table('usuarios')->where('id', $user->id)->update(['password' => Hash::make($user->password)]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuarios', 'api_token')) {
            Schema::table('usuarios', fn (Blueprint $table) => $table->dropColumn('api_token'));
        }
    }
};

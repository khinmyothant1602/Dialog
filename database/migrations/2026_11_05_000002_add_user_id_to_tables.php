<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 「誰のデータか」を入れる user_id を 4 つの table に足す
        foreach (['diaries', 'media', 'videos', 'characters'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('user_id')->nullable()->index();
            });
        }

        // 「今どのキャラを選んでいるか」を users に足す
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('character_id')->nullable();
        });

        // 今までのデータ（日記・写真・動画）は、最初に登録した人のものにする
        $firstUser = DB::table('users')->orderBy('id')->first();
        if ($firstUser) {
            foreach (['diaries', 'media', 'videos'] as $name) {
                DB::table($name)->whereNull('user_id')->update(['user_id' => $firstUser->id]);
            }
        }
    }

    public function down(): void
    {
        foreach (['diaries', 'media', 'videos', 'characters'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['user_id']);
                $table->dropColumn('user_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('character_id');
        });
    }
};

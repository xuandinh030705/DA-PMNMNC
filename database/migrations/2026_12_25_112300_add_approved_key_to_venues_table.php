<?php

use App\Models\Venue;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $keys = Venue::where('is_approved', true)->get()->mapWithKeys(
            fn (Venue $venue): array => [$venue->id => $venue->identityKey()]
        );
        if ($keys->duplicates()->isNotEmpty()) {
            throw new RuntimeException('Có địa điểm đã duyệt bị trùng. Kiểm tra dữ liệu trước khi chạy migration.');
        }

        Schema::table('venues', function (Blueprint $table) {
            $table->string('approved_key', 64)->nullable()->unique();
        });

        foreach ($keys as $id => $key) {
            DB::table('venues')->where('id', $id)->update(['approved_key' => $key]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->dropUnique(['approved_key']);
            $table->dropColumn('approved_key');
        });
    }
};

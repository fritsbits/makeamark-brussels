<?php

use App\Support\BrusselsResidence;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->string('lives_in_brussels', 16)->nullable()->index()->after('answers');
        });

        // Existing Maker applications get the derived value too. Older ones without a postal code become "unknown".
        DB::table('applications')->where('audience', 'makers')->orderBy('id')->each(function (object $row): void {
            $answers = json_decode($row->answers, true) ?: [];

            DB::table('applications')->where('id', $row->id)->update([
                'lives_in_brussels' => BrusselsResidence::derive($answers['postal_code'] ?? null, $answers['municipality'] ?? null),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropIndex(['lives_in_brussels']);
            $table->dropColumn('lives_in_brussels');
        });
    }
};

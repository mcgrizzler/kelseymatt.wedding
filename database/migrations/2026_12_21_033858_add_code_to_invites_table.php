<?php

use App\Models\Invite;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the short code used in readable RSVP links, and give every existing invite one.
     */
    public function up(): void
    {
        Schema::table('invites', function (Blueprint $table) {
            $table->string('code', 16)->nullable()->unique()->after('token');
        });

        DB::table('invites')->whereNull('code')->orderBy('id')->each(function (object $invite): void {
            DB::table('invites')->where('id', $invite->id)->update(['code' => Invite::generateCode()]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invites', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};

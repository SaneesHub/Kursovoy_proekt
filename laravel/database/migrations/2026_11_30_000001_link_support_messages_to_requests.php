<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_request', function (Blueprint $table) {
            $table->unique('id_request', 'support_request_id_unique');
        });

        if (! Schema::hasColumn('message', 'id_request')) {
            Schema::table('message', function (Blueprint $table) {
                $table->integer('id_request')->nullable();
            });
        }

        Schema::table('message', function (Blueprint $table) {
            $table->index(['id_request', 'id_message'], 'support_message_request_order_index');
            $table->foreign('id_request', 'support_message_request_fk')
                ->references('id_request')->on('user_request')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('message', function (Blueprint $table) {
            $table->dropForeign('support_message_request_fk');
            $table->dropIndex('support_message_request_order_index');
        });

        Schema::table('user_request', function (Blueprint $table) {
            $table->dropUnique('support_request_id_unique');
        });

        // Keep the column so a rollback preserves message history and pre-existing schemas.
    }
};

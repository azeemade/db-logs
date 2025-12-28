<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        $tableName = config('db-logs.table_name', 'db_logs');

        Schema::create($tableName, function (Blueprint $table) {
            $table->id();
            $table->string('type')->index(); // inbound, outbound
            $table->string('method'); // GET, POST
            $table->text('url');
            $table->integer('status_code');

            $table->json('request_headers')->nullable();
            $table->longText('request_body')->nullable();

            $table->json('response_headers')->nullable();
            $table->longText('response_body')->nullable();

            $table->string('ip_address')->nullable();
            $table->string('user_id')->nullable()->index();
            $table->string('session_id')->nullable()->index();

            // Error details
            $table->text('error_message')->nullable();
            $table->longText('error_trace')->nullable();
            $table->integer('error_line')->nullable();

            // Context
            $table->longText('triggering_payload')->nullable(); // For outbound logs: what input caused this?

            $table->integer('duration_ms')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down()
    {
        $tableName = config('db-logs.table_name', 'db_logs');
        Schema::dropIfExists($tableName);
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One app of one member. What it may do stands here and is read at every call, so a change counts at once.
        if (! Schema::hasTable('forumwright_ai_connect_connections')) {
            Schema::create('forumwright_ai_connect_connections', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('user_id')->index();
                $t->string('app', 60);
                $t->string('name', 80);
                $t->string('host', 190);
                $t->string('may', 10)->default('read');
                $t->string('seal', 64); // the member's password, as a print: another password ends it
                $t->dateTime('made_at')->useCurrent();
                $t->dateTime('ready_at')->nullable();
                $t->dateTime('asked_at')->nullable();
                $t->dateTime('paused_at')->nullable();
                $t->dateTime('ended_at')->nullable();
            });
        }
        // Codes and keys: only their prints.
        if (! Schema::hasTable('forumwright_ai_connect_keys')) {
            Schema::create('forumwright_ai_connect_keys', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('connection_id')->index();
                $t->string('kind', 10);
                $t->string('hash', 64)->unique();
                $t->text('details')->nullable();
                $t->dateTime('expires_at')->useCurrent()->index();
                $t->dateTime('used_at')->nullable();
                // Which key this one came after, and in the how-manieth answer to it.
                $t->unsignedBigInteger('after_id')->nullable();
                $t->unsignedSmallInteger('turn')->default(0);
                // What became of this one, when it's for renewing: the last answer to it, the only one that counts, and since
                // when we know that it arrived.
                $t->unsignedSmallInteger('last_turn')->default(0);
                $t->dateTime('got_at')->nullable();
            });
        }
        // Apps that name themselves by a web address: what stood there when a job last read it. Nothing about members.
        if (! Schema::hasTable('forumwright_ai_connect_apps')) {
            Schema::create('forumwright_ai_connect_apps', function (Blueprint $t): void {
                $t->id();
                $t->string('hash', 64)->unique(); // of the address, which is too long for an index on some databases
                $t->string('address', 500);
                $t->string('name', 80)->nullable();
                $t->text('returns')->nullable();
                $t->dateTime('asked_at')->nullable(); // somebody waits
                $t->dateTime('looked_at')->nullable()->index(); // the last look, whatever came of it
                $t->dateTime('good_at')->nullable(); // the last one that worked
            });
        }
        // What a course's owner said about students' apps, and whether it cost something when they did. No row: nobody said anything.
        if (! Schema::hasTable('forumwright_ai_connect_courses')) {
            Schema::create('forumwright_ai_connect_courses', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('course_id')->unique()->constrained('courses')->cascadeOnDelete();
                $t->boolean('reads');
                $t->boolean('cost');
                $t->dateTime('said_at')->useCurrent();
            });
        }
        // What an app did, for its member alone.
        if (! Schema::hasTable('forumwright_ai_connect_steps')) {
            Schema::create('forumwright_ai_connect_steps', function (Blueprint $t): void {
                $t->id();
                $t->foreignId('connection_id');
                $t->foreignId('user_id');
                $t->string('tool', 60);
                $t->text('what')->nullable();
                $t->string('refused', 20)->nullable();
                $t->unsignedInteger('ms')->default(0);
                $t->unsignedInteger('letters')->default(0);
                $t->dateTime('asked_at')->useCurrent()->index();
                $t->index(['user_id', 'id']);
                $t->index(['connection_id', 'id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('forumwright_ai_connect_courses');
        Schema::dropIfExists('forumwright_ai_connect_apps');
        Schema::dropIfExists('forumwright_ai_connect_steps');
        Schema::dropIfExists('forumwright_ai_connect_keys');
        Schema::dropIfExists('forumwright_ai_connect_connections');
    }
};

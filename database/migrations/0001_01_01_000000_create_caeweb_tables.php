<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The CAEWeb tables, matching the original MySQL database. Table and column
 * names are kept as they were (including the capitalized schedule columns),
 * because the JavaScript apps read them by name.
 */
return new class extends Migration
{
    /** Tables of calendar events, one per room type. */
    public const ROOM_SCHEDULES = ['classrooms', 'computerclassrooms', 'breakoutrooms', 'specialrooms'];

    /** Tables of staff schedules, one per position. */
    public const STAFF_SCHEDULES = ['adminschedule', 'attendantschedule', 'programmerschedule'];

    public function up(): void
    {
        Schema::create('positions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('position_name', 30);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username', 16)->collation('nocase')->unique();
            $table->string('password', 60);
            $table->string('fullname', 40);
            $table->unsignedInteger('position_id');
            $table->string('email', 40);
            $table->string('phone', 10);
            $table->string('schedule_color', 7);
            // What the user may use. See App\Models\User::PERMISSIONS.
            foreach (['acc_room', 'acc_avlog', 'acc_inv', 'acc_emp', 'acc_useradm',
                'acc_crud_timesheet', 'acc_view_timesheet', 'acc_gen_timesheet', 'acc_crud_schedule'] as $flag) {
                $table->boolean($flag)->default(false);
            }
            $table->rememberToken();
            $table->timestamps();

            $table->foreign('position_id')->references('id')->on('positions');
        });

        // Rooms that can be scheduled. type: 1 classroom, 2 computer classroom,
        // 3 breakout room, 4 special room (see ceas_room_types).
        Schema::create('ceas_room_types', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('ceas_rooms', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('capacity');
            $table->unsignedInteger('type');
            $table->timestamps();

            $table->foreign('type')->references('id')->on('ceas_room_types');
        });

        // Calendar events. Start and End are Eastern wall-clock times.
        // Repeating events use iCalendar RRULE text (e.g. FREQ=WEEKLY;BYDAY=MO,WE)
        // in RecurrenceRule, and skipped dates in RecurrenceException.
        foreach (self::ROOM_SCHEDULES as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('RoomId');
                $table->string('Title');
                $table->dateTime('Start');
                $table->dateTime('End');
                $table->integer('Attendee')->default(0);
                $table->string('Host')->default('');
                $table->string('RecurrenceId')->default('');
                $table->string('RecurrenceRule')->default('');
                $table->string('RecurrenceException')->default('');
                $table->timestamps();

                $table->foreign('RoomId')->references('id')->on('ceas_rooms');
            });
        }

        foreach (self::STAFF_SCHEDULES as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->increments('id');
                $table->string('Title');
                $table->integer('Availability')->default(0);
                $table->dateTime('Start');
                $table->dateTime('End');
                $table->unsignedInteger('Employee');
                $table->string('RecurrenceId')->default('');
                $table->string('RecurrenceRule')->default('');
                $table->string('RecurrenceException')->default('');
                $table->timestamps();

                $table->foreign('Employee')->references('id')->on('users');
            });
        }

        // Each semester's dates, used to end repeating staff schedules.
        Schema::create('semester_start', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
        });

        // Clock-in and clock-out times. clockOut is null while clocked in
        // (the original stored 0000-00-00 00:00:00).
        Schema::create('shifts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('eid');
            $table->dateTime('clockIn');
            $table->dateTime('clockOut')->nullable();
            $table->timestamps();

            $table->foreign('eid')->references('id')->on('users');
        });

        Schema::create('av_log', function (Blueprint $table) {
            $table->increments('id');
            $table->string('room_name');
            $table->text('message');
            $table->string('username');
            $table->timestamps();
        });

        Schema::create('vendor', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 20);
            $table->string('url', 150);
            $table->timestamps();
        });

        Schema::create('item', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 25);
            $table->string('description', 100);
            $table->integer('quantity');
            $table->unsignedInteger('vendor_id');
            $table->integer('email_threshold');
            $table->string('item_url', 150);
            $table->integer('on_order_quantity')->default(0);
            // Deleting an item only hides it, so old orders still show it.
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->foreign('vendor_id')->references('id')->on('vendor');
        });

        // status: 1 open, 0 closed.
        Schema::create('orders', function (Blueprint $table) {
            $table->increments('id');
            $table->smallInteger('status');
            $table->timestamps();
        });

        Schema::create('order_item', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('order_id');
            $table->unsignedInteger('item_id');
            $table->integer('order_qty');
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders');
            $table->foreign('item_id')->references('id')->on('item');
        });

        Schema::create('trans_log', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username', 30);
            $table->string('itemname', 25);
            $table->string('action');
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });
    }

    public function down(): void
    {
        foreach (['cache_locks', 'cache', 'sessions', 'trans_log', 'order_item', 'orders', 'item', 'vendor', 'av_log',
            'shifts', 'semester_start', ...self::STAFF_SCHEDULES, ...self::ROOM_SCHEDULES,
            'ceas_rooms', 'ceas_room_types', 'users', 'positions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

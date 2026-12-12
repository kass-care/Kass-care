<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Advanced eMAR:
 *  - "as needed" (PRN) doses: why it was given, and a follow-up on whether it worked
 *  - medicine stock on hand (refill reminders) and controlled-medicine counts
 *  - a log of every stock change (received, given, counted, wasted)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emar_administrations', function (Blueprint $t) {
            foreach ([
                'prn_reason' => fn () => $t->string('prn_reason', 300)->nullable(),
                'prn_followup_due_at' => fn () => $t->timestamp('prn_followup_due_at')->nullable(),
                'prn_effect' => fn () => $t->string('prn_effect', 20)->nullable(), // effective, partly, not_effective
                'prn_effect_note' => fn () => $t->string('prn_effect_note', 500)->nullable(),
                'prn_effect_at' => fn () => $t->timestamp('prn_effect_at')->nullable(),
                'prn_effect_by' => fn () => $t->unsignedBigInteger('prn_effect_by')->nullable(),
            ] as $col => $add) {
                if (! Schema::hasColumn('emar_administrations', $col)) {
                    $add();
                }
            }
        });

        Schema::table('medications', function (Blueprint $t) {
            if (! Schema::hasColumn('medications', 'is_controlled')) {
                $t->boolean('is_controlled')->default(false);
            }
            if (! Schema::hasColumn('medications', 'stock_on_hand')) {
                $t->integer('stock_on_hand')->nullable(); // null = not tracked
            }
            if (! Schema::hasColumn('medications', 'units_per_dose')) {
                $t->unsignedSmallInteger('units_per_dose')->default(1);
            }
            if (! Schema::hasColumn('medications', 'refill_days')) {
                $t->unsignedSmallInteger('refill_days')->default(7); // remind when fewer days left
            }
        });

        if (! Schema::hasTable('medication_stock_events')) {
            Schema::create('medication_stock_events', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('facility_id')->index();
                $t->unsignedBigInteger('client_id')->index();
                $t->unsignedBigInteger('medication_id')->index();
                $t->string('type', 20); // received, given, count, wasted, adjust
                $t->integer('change')->default(0);
                $t->integer('balance_after')->nullable();
                $t->integer('expected')->nullable(); // for counts: what the record said
                $t->integer('counted')->nullable();  // for counts: what was in the drawer
                $t->unsignedBigInteger('user_id')->nullable();
                $t->string('witness_name', 120)->nullable();
                $t->unsignedBigInteger('emar_administration_id')->nullable();
                $t->string('note', 500)->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medication_stock_events');
        foreach (['is_controlled', 'stock_on_hand', 'units_per_dose', 'refill_days'] as $c) {
            if (Schema::hasColumn('medications', $c)) {
                Schema::table('medications', fn (Blueprint $t) => $t->dropColumn($c));
            }
        }
        foreach (['prn_reason', 'prn_followup_due_at', 'prn_effect', 'prn_effect_note', 'prn_effect_at', 'prn_effect_by'] as $c) {
            if (Schema::hasColumn('emar_administrations', $c)) {
                Schema::table('emar_administrations', fn (Blueprint $t) => $t->dropColumn($c));
            }
        }
    }
};

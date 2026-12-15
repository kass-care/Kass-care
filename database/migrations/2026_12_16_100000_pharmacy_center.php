<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pharmacy center: one order travels between the home, the provider and the
 * pharmacy, and every step is written on its timeline.
 */
return new class extends Migration
{
    public function up(): void
    {
        $add = function (string $table, string $col, callable $def) {
            if (! Schema::hasColumn($table, $col)) {
                Schema::table($table, function (Blueprint $t) use ($def) {
                    $def($t);
                });
            }
        };

        $o = 'pharmacy_orders';
        $add($o, 'facility_id', fn ($t) => $t->unsignedBigInteger('facility_id')->nullable()->index());
        $add($o, 'medication_id', fn ($t) => $t->unsignedBigInteger('medication_id')->nullable()->index());
        $add($o, 'pharmacy_id', fn ($t) => $t->unsignedBigInteger('pharmacy_id')->nullable());
        $add($o, 'order_type', fn ($t) => $t->string('order_type', 20)->default('new'));
        $add($o, 'route_to', fn ($t) => $t->string('route_to', 20)->default('pharmacy'));
        $add($o, 'requested_by', fn ($t) => $t->unsignedBigInteger('requested_by')->nullable());
        $add($o, 'request_note', fn ($t) => $t->text('request_note')->nullable());
        $add($o, 'indication', fn ($t) => $t->string('indication')->nullable());
        $add($o, 'days_supply', fn ($t) => $t->integer('days_supply')->nullable());
        $add($o, 'dispense_as_written', fn ($t) => $t->boolean('dispense_as_written')->default(false));
        $add($o, 'is_controlled', fn ($t) => $t->boolean('is_controlled')->default(false));
        $add($o, 'is_prn', fn ($t) => $t->boolean('is_prn')->default(false));
        $add($o, 'allergies', fn ($t) => $t->text('allergies')->nullable());
        $add($o, 'signed_at', fn ($t) => $t->timestamp('signed_at')->nullable());
        $add($o, 'signed_name', fn ($t) => $t->string('signed_name')->nullable());
        $add($o, 'sent_at', fn ($t) => $t->timestamp('sent_at')->nullable());
        $add($o, 'sent_via', fn ($t) => $t->string('sent_via', 20)->nullable());
        $add($o, 'pharmacy_seen_at', fn ($t) => $t->timestamp('pharmacy_seen_at')->nullable());
        $add($o, 'filled_at', fn ($t) => $t->timestamp('filled_at')->nullable());
        $add($o, 'delivered_at', fn ($t) => $t->timestamp('delivered_at')->nullable());
        $add($o, 'completed_at', fn ($t) => $t->timestamp('completed_at')->nullable());
        $add($o, 'quantity_received', fn ($t) => $t->integer('quantity_received')->nullable());
        $add($o, 'received_by', fn ($t) => $t->unsignedBigInteger('received_by')->nullable());
        $add($o, 'problem', fn ($t) => $t->string('problem', 40)->nullable());
        $add($o, 'closed_reason', fn ($t) => $t->string('closed_reason', 500)->nullable());
        $add($o, 'public_token', fn ($t) => $t->string('public_token', 64)->nullable()->unique());
        $add($o, 'token_expires_at', fn ($t) => $t->timestamp('token_expires_at')->nullable());

        // Older orders: fill in the home from the resident.
        DB::statement('UPDATE pharmacy_orders SET facility_id = c.facility_id FROM clients c WHERE c.id = pharmacy_orders.client_id AND pharmacy_orders.facility_id IS NULL');

        $add('pharmacies', 'facility_id', fn ($t) => $t->unsignedBigInteger('facility_id')->nullable()->index());
        $add('pharmacies', 'is_default', fn ($t) => $t->boolean('is_default')->default(false));

        if (! Schema::hasTable('pharmacy_order_events')) {
            Schema::create('pharmacy_order_events', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('pharmacy_order_id')->index();
                $t->unsignedBigInteger('facility_id')->nullable()->index();
                $t->string('actor', 20); // home, provider, pharmacy, system
                $t->unsignedBigInteger('user_id')->nullable();
                $t->string('actor_name')->nullable();
                $t->string('event', 40);
                $t->text('note')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacy_order_events');
        foreach (['facility_id', 'is_default'] as $c) {
            if (Schema::hasColumn('pharmacies', $c)) {
                Schema::table('pharmacies', fn (Blueprint $t) => $t->dropColumn($c));
            }
        }
        foreach (['facility_id', 'medication_id', 'pharmacy_id', 'order_type', 'route_to', 'requested_by', 'request_note', 'indication', 'days_supply',
            'dispense_as_written', 'is_controlled', 'is_prn', 'signed_at', 'signed_name', 'sent_at', 'sent_via', 'pharmacy_seen_at', 'filled_at',
            'delivered_at', 'completed_at', 'quantity_received', 'received_by', 'problem', 'closed_reason', 'public_token', 'token_expires_at'] as $c) {
            if (Schema::hasColumn('pharmacy_orders', $c)) {
                Schema::table('pharmacy_orders', fn (Blueprint $t) => $t->dropColumn($c));
            }
        }
    }
};

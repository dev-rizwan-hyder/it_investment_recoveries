<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consignment_items', function (Blueprint $table) {
            $table->id();
            $table->string('intake_type')->nullable();
            $table->string('barcode')->nullable()->index();
            $table->text('name')->nullable();
            $table->text('brand')->nullable();
            $table->text('model')->nullable();
            $table->string('description')->nullable();
            $table->text('serial_number')->nullable();
            $table->string('previous_asset_tag')->nullable();
            $table->string('manufacture_serial')->nullable();
            $table->string('itir_serial')->nullable();
            $table->string('category')->nullable();
            $table->string('sub_category')->nullable();
            $table->string('sub_sub_category')->nullable();
            $table->integer('category_id')->nullable();
            $table->integer('sub_category_id')->nullable();
            $table->integer('sub_sub_category_id')->nullable();
            $table->string('condition')->nullable();
            $table->decimal('estimated_value', 10, 2)->nullable();
            $table->decimal('weight', 8, 2)->nullable();
            $table->decimal('reuse_weight', 8, 2)->default(0);
            $table->decimal('scrap_weight', 8, 2)->default(0);
            $table->integer('quantity')->default(1);
            $table->integer('reuse_quantity')->default(0);
            $table->integer('scrap_quantity')->default(0);
            $table->integer('transferred_quantity')->default(0);
            $table->string('pallet_number')->nullable()->index();
            $table->unsignedBigInteger('pallet_id')->nullable()->index();
            $table->string('item_placement')->nullable();
            $table->text('notes')->nullable();
            $table->string('receiving_employee')->nullable();
            $table->string('processing_employee')->nullable();
            $table->string('intake_employee')->nullable();
            $table->string('consignment_employee')->nullable();
            $table->longText('photos_paths')->nullable();
            $table->string('status')->default('Recieved');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consignment_items');
    }
};

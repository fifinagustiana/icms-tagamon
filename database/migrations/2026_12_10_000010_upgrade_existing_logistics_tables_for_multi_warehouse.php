<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->decimal('stok', 15, 3)->default(0)->change();
            $table->decimal('stok_minimum', 15, 3)->default(0)->change();
            $table->boolean('is_stockable')->default(true)->after('harga');
            $table->text('spesifikasi')->nullable()->after('deskripsi');
        });

        Schema::table('material_masuks', function (Blueprint $table) {
            $table->decimal('jumlah', 15, 3)->change();
            $table->foreignId('warehouse_id')->nullable()->after('proyek_id')->constrained('warehouses')->nullOnDelete();
            $table->decimal('unit_price', 15, 2)->default(0)->after('jumlah');
            $table->decimal('total_price', 18, 2)->default(0)->after('unit_price');
            $table->enum('status', ['posted', 'reversed'])->default('posted')->after('keterangan');
            $table->foreignId('reversed_from_id')->nullable()->after('status')->constrained('material_masuks')->nullOnDelete();
        });

        Schema::table('material_keluars', function (Blueprint $table) {
            $table->decimal('jumlah', 15, 3)->change();
            $table->foreignId('warehouse_id')->nullable()->after('proyek_id')->constrained('warehouses')->nullOnDelete();
            $table->decimal('unit_price', 15, 2)->default(0)->after('jumlah');
            $table->decimal('total_price', 18, 2)->default(0)->after('unit_price');
            $table->enum('status', ['posted', 'reversed'])->default('posted')->after('keterangan');
            $table->foreignId('reversed_from_id')->nullable()->after('status')->constrained('material_keluars')->nullOnDelete();
        });

        // Backfill default central warehouse & existing balances
        $warehouseId = DB::table('warehouses')->where('kode', 'WH-BDG-01')->value('id');
        if (! $warehouseId) {
            $warehouseId = DB::table('warehouses')->insertGetId([
                'kode'       => 'WH-BDG-01',
                'nama'       => 'Gudang Pusat Bandung',
                'tipe'       => 'central',
                'lokasi'     => 'Bandung, Jawa Barat',
                'pic_name'   => 'Admin Logistik',
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $materials = DB::table('materials')->get();
        foreach ($materials as $m) {
            $exists = DB::table('warehouse_stocks')
                ->where('warehouse_id', $warehouseId)
                ->where('material_id', $m->id)
                ->exists();

            if (! $exists) {
                DB::table('warehouse_stocks')->insert([
                    'warehouse_id'   => $warehouseId,
                    'material_id'    => $m->id,
                    'qty_on_hand'    => $m->stok,
                    'qty_reserved'   => 0,
                    'qty_quarantine' => 0,
                    'stok_minimum'   => $m->stok_minimum,
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                if ((float) $m->stok > 0) {
                    DB::table('inventory_ledgers')->insert([
                        'warehouse_id'   => $warehouseId,
                        'material_id'    => $m->id,
                        'trx_type'       => 'initial_balance',
                        'qty_in'         => $m->stok,
                        'qty_out'        => 0,
                        'balance_after'  => $m->stok,
                        'unit_cost'      => $m->harga,
                        'total_cost'     => round((float) $m->stok * (float) $m->harga, 2),
                        'reference_type' => 'materials',
                        'reference_id'   => $m->id,
                        'no_referensi'   => 'INIT-' . $m->kode_material,
                        'notes'          => 'Migrasi saldo awal ke Gudang Pusat Bandung',
                        'created_at'     => now(),
                    ]);
                }
            }
        }

        $materialPrices = DB::table('materials')->pluck('harga', 'id');

        foreach (DB::table('material_masuks')->whereNull('warehouse_id')->get() as $row) {
            $price = (float) ($materialPrices[$row->material_id] ?? 0);
            DB::table('material_masuks')->where('id', $row->id)->update([
                'warehouse_id' => $warehouseId,
                'unit_price'   => $price,
                'total_price'  => round((float) $row->jumlah * $price, 2),
            ]);
        }

        foreach (DB::table('material_keluars')->whereNull('warehouse_id')->get() as $row) {
            $price = (float) ($materialPrices[$row->material_id] ?? 0);
            DB::table('material_keluars')->where('id', $row->id)->update([
                'warehouse_id' => $warehouseId,
                'unit_price'   => $price,
                'total_price'  => round((float) $row->jumlah * $price, 2),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('material_keluars', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reversed_from_id');
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropColumn(['unit_price', 'total_price', 'status']);
            $table->unsignedInteger('jumlah')->change();
        });

        Schema::table('material_masuks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reversed_from_id');
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropColumn(['unit_price', 'total_price', 'status']);
            $table->unsignedInteger('jumlah')->change();
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn(['is_stockable', 'spesifikasi']);
            $table->unsignedInteger('stok')->default(0)->change();
            $table->unsignedInteger('stok_minimum')->default(0)->change();
        });
    }
};

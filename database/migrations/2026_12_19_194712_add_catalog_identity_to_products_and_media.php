<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'uuid')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->uuid('uuid')->nullable()->unique();
            });
        }
        if (! Schema::hasColumn('media', 'product_uuid')) {
            Schema::table('media', function (Blueprint $table): void {
                $table->uuid('product_uuid')->nullable()->index();
            });
        }
        if (! Schema::hasColumn('media', 'original_checksum')) {
            Schema::table('media', function (Blueprint $table): void {
                $table->char('original_checksum', 64)->nullable();
            });
        }

        DB::table('products')->whereNull('uuid')->orderBy('id')->chunkById(500, function (Collection $rows): void {
            foreach ($rows as $row) {
                DB::table('products')->where('id', $row->id)->whereNull('uuid')->update(['uuid' => (string) Str::uuid()]);
            }
        });
        DB::table('media')->orderBy('id')->chunkById(500, function (Collection $rows): void {
            foreach ($rows as $row) {
                $values = [];
                if (! $row->uuid) {
                    $values['uuid'] = (string) Str::uuid();
                }
                if ($row->product_uuid === null && $row->model_type === (new Product)->getMorphClass()) {
                    $values['product_uuid'] = DB::table('products')->where('id', $row->model_id)->value('uuid');
                }
                if ($values !== []) {
                    DB::table('media')->where('id', $row->id)->update($values);
                }
            }
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable(false)->change();
        });
        Schema::table('media', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->uuid('uuid')->nullable()->change();
            $table->dropColumn(['product_uuid', 'original_checksum']);
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['uuid']);
            $table->dropColumn('uuid');
        });
    }
};

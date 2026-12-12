
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_pengukurans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('detail_pesanan_id')
                ->constrained('detail_pesanans')
                ->cascadeOnDelete();

            // Identitas pemakai
            $table->string('nama_pemakai', 150);
            $table->enum('jenis_kelamin', ['laki_laki', 'perempuan']);

            // Data ukuran tubuh dalam satuan cm
            $table->decimal('lingkar_dada', 5, 2);
            $table->decimal('lingkar_pinggang', 5, 2);
            $table->decimal('lingkar_pinggul', 5, 2);
            $table->decimal('panjang_lengan', 5, 2);
            $table->decimal('panjang_baju', 5, 2);

            // Catatan tambahan
            $table->text('catatan')->nullable();

            $table->timestamps();

            $table->index(['detail_pesanan_id', 'nama_pemakai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_pengukurans');
    }
};

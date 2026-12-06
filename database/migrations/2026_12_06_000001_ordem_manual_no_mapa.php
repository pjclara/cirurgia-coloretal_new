<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Ordem escolhida à mão dentro de cada dia (arrastando as linhas do mapa). Sem valor, vale sala, hora e registo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendamentos', function (Blueprint $tabela) {
            $tabela->unsignedSmallInteger('ordem')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agendamentos', function (Blueprint $tabela) {
            $tabela->dropColumn('ordem');
        });
    }
};

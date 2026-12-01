<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * "AI prompt" per record: the plain-English fact sheet the Henex chatbot reads for that
 * record (see App\Models\Concerns\HasAiPrompt). Filled here from the existing data.
 */
return new class extends Migration
{
    private array $tables = ['products', 'categories', 'industries', 'resellers', 'articles', 'knowledge_articles'];

    public function up(): void
    {
        foreach ($this->tables as $name) {
            if (Schema::hasTable($name) && ! Schema::hasColumn($name, 'ai_prompt')) {
                Schema::table($name, fn (Blueprint $table) => $table->text('ai_prompt')->nullable());
            }
        }

        Artisan::call('ai:fill-prompts');
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            if (Schema::hasTable($name) && Schema::hasColumn($name, 'ai_prompt')) {
                Schema::table($name, fn (Blueprint $table) => $table->dropColumn('ai_prompt'));
            }
        }
    }
};

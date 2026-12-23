<?php

use App\Models\SmartLink\SmartPageTemplate;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The proposal design replaces the four older ones; existing pages move over to it. */
return new class extends Migration
{
    private const OLD_SLUGS = ['grooming-business', 'business-consulting', 'social-media-growth', 'modern-business'];

    public function up(): void
    {
        Schema::table('smart_pages', function (Blueprint $table) {
            $table->json('proposal_answers')->nullable()->after('personalized_message');
            // Integer paise.
            $table->unsignedBigInteger('essentials_price')->default(1499900)->after('proposal_answers');
            $table->unsignedBigInteger('plus_price')->default(2499900)->after('essentials_price');
        });

        Schema::create('smart_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prospect_id')->constrained()->cascadeOnDelete();
            $table->foreignId('smart_page_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->string('whatsapp', 20);
            $table->dateTime('starts_at')->index();
            $table->timestamps();
        });

        $template = SmartPageTemplate::updateOrCreate(
            ['slug' => SmartPageTemplate::DEFAULTS[0]['slug']],
            SmartPageTemplate::DEFAULTS[0]
        );

        DB::table('smart_pages')->update(['template_id' => $template->id]);
        DB::table('smart_page_templates')->whereIn('slug', self::OLD_SLUGS)->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('smart_bookings');
        Schema::table('smart_pages', function (Blueprint $table) {
            $table->dropColumn(['proposal_answers', 'essentials_price', 'plus_price']);
        });
    }
};

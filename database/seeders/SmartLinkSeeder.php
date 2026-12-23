<?php

namespace Database\Seeders;

use App\Models\SmartLink\IntentScoreRule;
use App\Models\SmartLink\Prospect;
use App\Models\SmartLink\SmartPageTemplate;
use App\Models\User;
use App\Services\SmartLink\IntentScoreService;
use App\Services\SmartLink\SmartLinkService;
use Illuminate\Database\Seeder;

class SmartLinkSeeder extends Seeder
{
    public function run(): void
    {
        foreach (IntentScoreRule::DEFAULTS as $rule) {
            IntentScoreRule::updateOrCreate(['event_key' => $rule['event_key']], $rule);
        }

        foreach (SmartPageTemplate::DEFAULTS as $template) {
            SmartPageTemplate::updateOrCreate(['slug' => $template['slug']], $template);
        }

        $admin = User::where('email', 'admin@example.com')->first();
        $template = SmartPageTemplate::where('slug', SmartPageTemplate::DEFAULTS[0]['slug'])->first();

        if (! $admin || ! $template || Prospect::exists()) {
            return;
        }

        $prospect = Prospect::create([
            'business_name' => 'ABC Grooming',
            'contact_name' => 'Sample Contact',
            'website' => 'https://abcgrooming.example.com',
            'email' => 'hello@abcgrooming.example.com',
            'phone' => '919999999999',
            'industry' => 'Pet Grooming',
            'city' => 'Pune',
            'district' => 'Pune',
            'state' => 'Maharashtra',
            'offer' => 'Website + Google Business growth package',
            'salesperson_id' => $admin->id,
            'status' => 'new',
        ]);

        app(SmartLinkService::class)->createForProspect($prospect, $template, [
            'personalized_message' => 'Hi, we looked at how ABC Grooming shows up online and put together a few specific ideas that should be quick wins.',
        ]);

        app(IntentScoreService::class)->recalculate($prospect);
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EligibilityStatus;
use App\Enums\SidewallCondition;
use App\Models\SidewallRule;
use Illuminate\Database\Seeder;

class SidewallRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'condition_code' => SidewallCondition::NORMAL,
                'label' => SidewallCondition::NORMAL->label(),
                'resulting_status' => EligibilityStatus::LAYAK,
                'description' => 'Dinding samping ban utuh tanpa retakan, benjolan, maupun sobekan.',
            ],
            [
                'condition_code' => SidewallCondition::RETAK,
                'label' => SidewallCondition::RETAK->label(),
                'resulting_status' => EligibilityStatus::PERLU_PERHATIAN,
                'description' => 'Terdapat retak rambut pada permukaan karet akibat penuaan/ozon tanpa menembus lapisan kawat.',
            ],
            [
                'condition_code' => SidewallCondition::AUS_TIDAK_MERATA,
                'label' => SidewallCondition::AUS_TIDAK_MERATA->label(),
                'resulting_status' => EligibilityStatus::PERLU_PERHATIAN,
                'description' => 'Keausan tapak/bahu ban tidak simetris yang mengindikasikan masalah spooring atau tekanan angin.',
            ],
            [
                'condition_code' => SidewallCondition::BENJOL,
                'label' => SidewallCondition::BENJOL->label(),
                'resulting_status' => EligibilityStatus::TIDAK_LAYAK,
                'description' => 'Struktur benang penguat dinding ban putus menyebabkan tonjolan berisiko pecah ban.',
            ],
            [
                'condition_code' => SidewallCondition::SOBEK,
                'label' => SidewallCondition::SOBEK->label(),
                'resulting_status' => EligibilityStatus::TIDAK_LAYAK,
                'description' => 'Luka sobek dalam hingga terlihat lapisan kawat/benang penguat.',
            ],
        ];

        foreach ($rules as $payload) {
            SidewallRule::query()->updateOrCreate(
                ['condition_code' => $payload['condition_code']],
                $payload
            );
        }
    }
}

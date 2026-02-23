<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Sdg;
use App\Models\Event;
use App\Models\ReferralCode;

class CloseTheGapTestingSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $sdgDefinitions = [
                [
                    'code' => 'SDG-04',
                    'name' => 'Quality Education',
                    'description' => 'Pastikan pendidikan inklusif, adil, dan berkualitas bagi semua.'
                ],
                [
                    'code' => 'SDG-08',
                    'name' => 'Decent Work & Economic Growth',
                    'description' => 'Mendorong pertumbuhan ekonomi inklusif dan kesempatan kerja layak.'
                ],
                [
                    'code' => 'SDG-10',
                    'name' => 'Reduced Inequalities',
                    'description' => 'Mengurangi kesenjangan sosial di dalam dan antar negara.'
                ],
                [
                    'code' => 'SDG-17',
                    'name' => 'Partnerships for the Goals',
                    'description' => 'Bangun kemitraan untuk mencapai tujuan pembangunan berkelanjutan.'
                ],
            ];

            $sdgIds = [];
            foreach ($sdgDefinitions as $index => $sdgData) {
                $sdg = Sdg::updateOrCreate(
                    ['code' => $sdgData['code']],
                    [
                        'name' => $sdgData['name'],
                        'description' => $sdgData['description'],
                        'sort_order' => $index + 1,
                    ]
                );
                $sdgIds[] = $sdg->id;
            }

            $event = Event::updateOrCreate(
                ['title' => 'Close the Gap IFL Chapter Malang 2025'],
                [
                    'status' => 'open',
                    'category' => 'program',
                    'price' => 75000,
                    'start_date' => now()->addWeeks(2)->startOfDay(),
                    'end_date' => now()->addWeeks(6)->endOfDay(),
                    'description' => 'Program flagship IFL Chapter Malang untuk membuka akses kesempatan bagi pemuda melalui rangkaian kegiatan mentoring dan community project.',
                    'event_activity' => 'Bootcamp intensif, mentoring, dan project implementation bersama fasilitator IFL Chapter Malang.',
                    'event_photo' => 'https://placehold.co/1200x800?text=Close+the+Gap+2025',
                    'participant' => 200,
                    'committee' => 60,
                ]
            );

            if (!empty($sdgIds)) {
                $event->sdgs()->sync($sdgIds);
            }

            $referralCodeDefinitions = [
                [
                    'code' => 'GAP50',
                    'description' => 'Diskon 50% untuk pendaftar early bird',
                    'discount_type' => ReferralCode::DISCOUNT_TYPE_PERCENTAGE,
                    'discount_value' => 50,
                    'max_uses' => 100,
                ],
                [
                    'code' => 'GAPTEAM20',
                    'description' => 'Diskon Rp20.000 untuk pendaftar komunitas partner',
                    'discount_type' => ReferralCode::DISCOUNT_TYPE_FIXED,
                    'discount_value' => 20000,
                    'max_uses' => 50,
                ],
                [
                    'code' => 'MENTOR10',
                    'description' => 'Diskon 10% khusus rekomendasi mentor',
                    'discount_type' => ReferralCode::DISCOUNT_TYPE_PERCENTAGE,
                    'discount_value' => 10,
                    'max_uses' => 200,
                ],
            ];

            foreach ($referralCodeDefinitions as $definition) {
                ReferralCode::updateOrCreate(
                    ['code' => $definition['code']],
                    [
                        'description' => $definition['description'],
                        'discount_type' => $definition['discount_type'],
                        'discount_value' => $definition['discount_value'],
                        'max_uses' => $definition['max_uses'],
                        'used_count' => 0,
                        'valid_from' => now()->subDay(),
                        'valid_until' => now()->addMonth(),
                        'is_active' => true,
                        'event_name' => $event->title,
                        'event_id' => $event->id,
                    ]
                );
            }
        });
    }
}


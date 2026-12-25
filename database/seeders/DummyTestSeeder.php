<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\InvitationGuest;
use App\Models\Participant;
use Illuminate\Database\Seeder;

class DummyTestSeeder extends Seeder
{
    /**
     * Seeder data dummy [DUMMY] untuk uji coba alur undangan, approval, dan scanner QR.
     */
    public function run(): void
    {
        $event = Event::where('is_active', true)->first() ?? Event::first();

        if (!$event) {
            return;
        }

        $participants = [
            [
                'qr_token' => 'DUMMY-SCAN-01',
                'name' => '[DUMMY] Budi Santoso',
                'company' => 'PT Nusantara Digital',
                'position' => 'Chief Technology Officer',
                'industry' => 'Technology',
                'sub_industry' => 'Enterprise AI',
                'phone' => '6281111110001',
                'email' => 'dummy.budi@example.test',
                'status' => 'registered',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'rsvp_status' => 'confirmed_yes',
                'rsvp_at' => now(),
                'attended_at' => null,
                'rejection_reason' => null,
            ],
            [
                'qr_token' => 'DUMMY-SCAN-02',
                'name' => '[DUMMY] Siti Rahmawati',
                'company' => 'Bank Mandiri Sejahtera',
                'position' => 'VP Digital Strategy',
                'industry' => 'Finance',
                'sub_industry' => 'Commercial Banking',
                'phone' => '6281111110002',
                'email' => 'dummy.siti@example.test',
                'status' => 'registered',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'rsvp_status' => 'pending',
                'rsvp_at' => null,
                'attended_at' => null,
                'rejection_reason' => null,
            ],
            [
                'qr_token' => 'DUMMY-SCAN-03',
                'name' => '[DUMMY] Hendro Wijaya',
                'company' => 'Energi Hijau Tbk',
                'position' => 'Managing Director',
                'industry' => 'Energy',
                'sub_industry' => 'Renewable Energy',
                'phone' => '6281111110003',
                'email' => 'dummy.hendro@example.test',
                'status' => 'attended',
                'approval_status' => 'approved',
                'approved_at' => now()->subHour(),
                'rsvp_status' => 'confirmed_yes',
                'rsvp_at' => now()->subDay(),
                'attended_at' => now()->subMinutes(15),
                'rejection_reason' => null,
            ],
            [
                'qr_token' => 'DUMMY-SCAN-04',
                'name' => '[DUMMY] Dewi Lestari',
                'company' => 'Karya Logistik Indonesia',
                'position' => 'Head of Operations',
                'industry' => 'Logistics',
                'sub_industry' => 'Supply Chain',
                'phone' => '6281111110004',
                'email' => 'dummy.dewi@example.test',
                'status' => 'registered',
                'approval_status' => 'pending',
                'approved_at' => null,
                'rsvp_status' => 'pending',
                'rsvp_at' => null,
                'attended_at' => null,
                'rejection_reason' => null,
            ],
            [
                'qr_token' => 'DUMMY-SCAN-05',
                'name' => '[DUMMY] Andi Pratama',
                'company' => 'Media Kreatif Nusantara',
                'position' => 'Director',
                'industry' => 'Media',
                'sub_industry' => 'Digital Publishing',
                'phone' => '6281111110005',
                'email' => 'dummy.andi@example.test',
                'status' => 'registered',
                'approval_status' => 'rejected',
                'approved_at' => null,
                'rsvp_status' => 'confirmed_no',
                'rsvp_at' => now()->subHours(2),
                'attended_at' => null,
                'rejection_reason' => '[DUMMY] Kuota sektor penuh',
            ],
        ];

        foreach ($participants as $p) {
            Participant::updateOrCreate(
                ['qr_token' => $p['qr_token']],
                array_merge($p, ['event_id' => $event->id])
            );
        }

        $guests = [
            [
                'name' => '[DUMMY] Guest Alpha',
                'phone' => '6281222220001',
                'email' => 'dummy.alpha@example.test',
                'company' => 'Alpha Ventures',
                'position' => 'Managing Partner',
                'industry' => 'Finance',
                'sub_industry' => 'Venture Capital',
                'status' => 'pending',
            ],
            [
                'name' => '[DUMMY] Guest Beta',
                'phone' => '6281222220002',
                'email' => 'dummy.beta@example.test',
                'company' => 'Beta Cloud Systems',
                'position' => 'CEO',
                'industry' => 'Technology',
                'sub_industry' => 'Cloud Infrastructure',
                'status' => 'sent',
                'sent_at' => now()->subHour(),
            ],
            [
                'name' => '[DUMMY] Guest Gamma',
                'phone' => '6281222220003',
                'email' => 'dummy.gamma@example.test',
                'company' => 'Gamma Healthcare',
                'position' => 'COO',
                'industry' => 'Healthcare',
                'sub_industry' => 'Hospital Network',
                'status' => 'pending',
            ],
        ];

        foreach ($guests as $g) {
            InvitationGuest::updateOrCreate(
                ['event_id' => $event->id, 'phone' => $g['phone']],
                array_merge($g, ['event_id' => $event->id])
            );
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\Lead;
use App\Models\LeadHistory;
use App\Models\Payment;
use App\Models\Project;
use App\Models\ProjectCrew;
use App\Models\ProjectRevision;
use App\Models\Review;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pengguna (Owner, Crew, Customer)
        $owner = User::create([
            'name' => 'Raka Pratama (Owner)',
            'email' => 'owner@atriavisual.id',
            'password' => Hash::make('password'),
            'role' => 'owner',
            'phone' => '081234567890',
            'specialty' => 'Creative Director',
            'address' => 'Surakarta, Jawa Tengah',
        ]);

        $crew1 = User::create([
            'name' => 'Dimas Saputra',
            'email' => 'dimas@atriavisual.id',
            'password' => Hash::make('password'),
            'role' => 'crew',
            'phone' => '081298765432',
            'specialty' => 'Lead Photographer',
            'address' => 'Kartasura, Sukoharjo',
        ]);

        $crew2 = User::create([
            'name' => 'Nadia Putri',
            'email' => 'nadia@atriavisual.id',
            'password' => Hash::make('password'),
            'role' => 'crew',
            'phone' => '085712349876',
            'specialty' => 'Videographer & Editor',
            'address' => 'Laweyan, Surakarta',
        ]);

        $customer1 = User::create([
            'name' => 'Budi Santoso & Ayu',
            'email' => 'budi.ayu@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'phone' => '082134561122',
            'address' => 'Colomadu, Karanganyar',
        ]);

        $customer2 = User::create([
            'name' => 'PT Nusantara Tour',
            'email' => 'event@nusantaratour.co.id',
            'password' => Hash::make('password'),
            'role' => 'customer',
            'phone' => '081399887766',
            'address' => 'Banjarsari, Surakarta',
        ]);

        // 2. Data CRM (Leads & Riwayat Komunikasi)
        $lead1 = Lead::create([
            'name' => 'Budi Santoso & Ayu',
            'whatsapp' => '082134561122',
            'address' => 'Gedung Graha Saba Buana, Solo',
            'gmaps_url' => 'https://maps.google.com/?q=-7.5432,110.8065',
            'source' => 'Instagram',
            'status' => 'booking',
            'notes' => 'Paket Wedding Full Day (Foto + Cinematic Video + Drone)',
            'converted_user_id' => $customer1->id,
            'handled_by' => $owner->id,
        ]);

        LeadHistory::create([
            'lead_id' => $lead1->id,
            'user_id' => $owner->id,
            'contact_method' => 'WhatsApp',
            'summary' => 'Klien menanyakan pricelist paket wedding dan ketersediaan tanggal.',
            'contacted_at' => now()->subDays(10),
        ]);

        $lead2 = Lead::create([
            'name' => 'Rina & Farhan',
            'whatsapp' => '087811223344',
            'address' => 'The Sunan Hotel Solo',
            'gmaps_url' => 'https://maps.google.com/?q=-7.5611,110.7932',
            'source' => 'TikTok',
            'status' => 'negosiasi',
            'notes' => 'Request tambahan album cetak kolase.',
            'handled_by' => $owner->id,
        ]);

        Lead::create([
            'name' => 'Himpunan Mahasiswa UMS',
            'whatsapp' => '089655443322',
            'address' => 'Edutorium UMS',
            'gmaps_url' => 'https://maps.google.com/?q=-7.5567,110.7705',
            'source' => 'Referral',
            'status' => 'follow_up',
            'notes' => 'Dokumentasi konser & seminar nasional.',
            'handled_by' => $owner->id,
        ]);

        // 3. Proyek Dokumentasi
        $project1 = Project::create([
            'project_code' => 'AVMS-2026-001',
            'title' => 'The Wedding of Budi & Ayu',
            'service_type' => 'wedding',
            'customer_id' => $customer1->id,
            'lead_id' => $lead1->id,
            'event_date' => now()->addDays(7)->toDateString(),
            'location' => 'Gedung Graha Saba Buana, Surakarta',
            'gmaps_url' => 'https://maps.google.com/?q=-7.5432,110.8065',
            'total_price' => 8500000,
            'status' => 'proses_editing',
            'preview_gdrive_url' => 'https://drive.google.com/drive/folders/preview-budi-ayu',
            'notes' => 'Teaser 1 menit wajib dikirim H+3 acara.',
        ]);

        $project2 = Project::create([
            'project_code' => 'AVMS-2026-002',
            'title' => 'Overland Trip Bromo - Nusantara Tour',
            'service_type' => 'tour',
            'customer_id' => $customer2->id,
            'event_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(3)->toDateString(),
            'location' => 'Taman Nasional Bromo Tengger Semeru',
            'gmaps_url' => 'https://maps.google.com/?q=-7.9425,112.9530',
            'total_price' => 6000000,
            'status' => 'selesai',
            'preview_gdrive_url' => 'https://drive.google.com/drive/folders/preview-bromo',
            'final_gdrive_url' => 'https://drive.google.com/drive/folders/final-bromo-hd',
        ]);

        // 4. Penugasan Crew & Fee
        ProjectCrew::create([
            'project_id' => $project1->id,
            'user_id' => $crew1->id,
            'job_desk' => 'Lead Photographer',
            'fee' => 1200000,
            'is_paid' => false,
        ]);

        ProjectCrew::create([
            'project_id' => $project1->id,
            'user_id' => $crew2->id,
            'job_desk' => 'Videographer & Main Editor',
            'fee' => 1500000,
            'is_paid' => false,
        ]);

        ProjectCrew::create([
            'project_id' => $project2->id,
            'user_id' => $crew2->id,
            'job_desk' => 'Travel Videographer & Drone',
            'fee' => 1800000,
            'is_paid' => true,
            'paid_at' => now()->subDay(),
        ]);

        // 5. Catatan Revisi Pelanggan
        ProjectRevision::create([
            'project_id' => $project1->id,
            'customer_id' => $customer1->id,
            'revision_note' => 'Tolong tone warna foto sesi akad dibuat sedikit lebih hangat.',
            'status' => 'in_progress',
        ]);

        // 6. To-Do List & Follow Up
        Task::create([
            'title' => 'Follow up penawaran paket Rina & Farhan',
            'description' => 'Kirimkan simulasi harga tambahan album kolase via WhatsApp.',
            'assigned_to' => $owner->id,
            'created_by' => $owner->id,
            'lead_id' => $lead2->id,
            'priority' => 'tinggi',
            'status' => 'belum_dikerjakan',
            'due_date' => now()->addDay(),
        ]);

        Task::create([
            'title' => 'Color grading teaser video Budi & Ayu',
            'description' => 'Sesuaikan revisi tone hangat pada video teaser.',
            'assigned_to' => $crew2->id,
            'created_by' => $owner->id,
            'project_id' => $project1->id,
            'priority' => 'tinggi',
            'status' => 'sedang_dikerjakan',
            'due_date' => now()->addDays(2),
        ]);

        // 7. Keuangan (Pembayaran Klien & Pengeluaran Operasional)
        Payment::create([
            'project_id' => $project1->id,
            'payment_type' => 'dp',
            'amount' => 4000000,
            'payment_date' => now()->subDays(8)->toDateString(),
            'payment_method' => 'Transfer BCA',
            'notes' => 'DP Booking 50%',
            'recorded_by' => $owner->id,
        ]);

        Payment::create([
            'project_id' => $project2->id,
            'payment_type' => 'pelunasan',
            'amount' => 6000000,
            'payment_date' => now()->subDays(2)->toDateString(),
            'payment_method' => 'Transfer Mandiri',
            'notes' => 'Lunas penuh setelah serah terima file',
            'recorded_by' => $owner->id,
        ]);

        Expense::create([
            'project_id' => $project2->id,
            'category' => 'Transport & Akomodasi',
            'description' => 'BBM & Tiket masuk kawasan Bromo untuk crew',
            'amount' => 850000,
            'expense_date' => now()->subDays(5)->toDateString(),
            'recorded_by' => $owner->id,
        ]);

        // 8. Review & Rating Pelanggan
        Review::create([
            'project_id' => $project2->id,
            'customer_id' => $customer2->id,
            'rating' => 5,
            'comment' => 'Hasil video dokumentasi Bromo sangat sinematik dan tepat waktu!',
            'is_published' => true,
        ]);
    }
}

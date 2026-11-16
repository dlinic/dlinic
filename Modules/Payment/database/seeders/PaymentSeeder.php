<?php

namespace Modules\Payment\Database\Seeders;

use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use Modules\Payment\Models\Payment;
use Modules\Clinic\Models\Role;
use Modules\Clinic\Models\Permission;
use Modules\Appointment\Models\Service;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PaymentSeeder extends Seeder
{
    public function run(): void
    {
        $clinic = Clinic::find(1);
        if (!$clinic) {
            return;
        }

        // 1. Ensure 'view_payments' is assigned to secretary role in Clinic 1
        $secRole = Role::where('clinic_id', 1)->where('name', 'like', '%سكرتار%')->first();
        $viewPaymentsPerm = Permission::where('key', 'view_payments')->first();
        if ($secRole && $viewPaymentsPerm && !$secRole->permissions()->where('key', 'view_payments')->exists()) {
            $secRole->permissions()->attach($viewPaymentsPerm->id);
        }

        // 2. Ensure services exist for clinic 1
        $servicesData = [
            ['title' => 'كشف استشاري قلب وقسطرة تداخلية', 'price' => 450.00, 'is_active' => true],
            ['title' => 'موجات صوتية على القلب (إيكو - Echo)', 'price' => 600.00, 'is_active' => true],
            ['title' => 'رسم قلب مجهد (Stress ECG)', 'price' => 350.00, 'is_active' => true],
            ['title' => 'استشارة وزيارة منزلية خاصة', 'price' => 1200.00, 'is_active' => true],
        ];

        $serviceIds = [];
        foreach ($servicesData as $srv) {
            $s = Service::firstOrCreate(
                ['clinic_id' => 1, 'title' => $srv['title']],
                ['price' => $srv['price'], 'is_active' => $srv['is_active']]
            );
            $serviceIds[] = $s->id;
        }

        $branches = Branch::where('clinic_id', 1)->get();
        $patients = Patient::where('clinic_id', 1)->get();
        $doctor = $clinic->staff()->where('staff_type', 'doctor')->first();

        if ($branches->isEmpty() || $patients->isEmpty() || !$doctor) {
            return;
        }

        $branch1 = $branches->first();
        $branch2 = $branches->count() > 1 ? $branches->skip(1)->first() : $branch1;

        $patient1 = $patients->first();
        $patient2 = $patients->count() > 1 ? $patients->skip(1)->first() : $patient1;
        $patient3 = $patients->count() > 2 ? $patients->skip(2)->first() : $patient1;

        // Clean any existing demo payments
        Payment::whereHas('appointment', fn($q) => $q->where('clinic_id', 1))->delete();

        // 3. Create realistic realistic Appointments + Payments
        $paymentSamples = [
            [
                'patient'     => $patient1,
                'branch'      => $branch1,
                'service_id'  => $serviceIds[0],
                'amount'      => 450.00,
                'status'      => 'paid',
                'order_id'    => 'PM-ORD-902144',
                'trans_id'    => 'TXN-88219412',
                'paid_at'     => Carbon::now()->subHours(2),
                'date'        => Carbon::today()->toDateString(),
                'time'        => '15:30:00',
            ],
            [
                'patient'     => $patient2,
                'branch'      => $branch2,
                'service_id'  => $serviceIds[1],
                'amount'      => 600.00,
                'status'      => 'pending',
                'order_id'    => 'PM-ORD-902145',
                'trans_id'    => null,
                'paid_at'     => null,
                'date'        => Carbon::today()->toDateString(),
                'time'        => '16:15:00',
            ],
            [
                'patient'     => $patient3,
                'branch'      => $branch1,
                'service_id'  => $serviceIds[2],
                'amount'      => 350.00,
                'status'      => 'paid',
                'order_id'    => 'PM-ORD-901990',
                'trans_id'    => 'TXN-88190331',
                'paid_at'     => Carbon::yesterday()->setHour(14)->setMinute(20),
                'date'        => Carbon::yesterday()->toDateString(),
                'time'        => '14:00:00',
            ],
            [
                'patient'     => $patient1,
                'branch'      => $branch1,
                'service_id'  => $serviceIds[3],
                'amount'      => 1200.00,
                'status'      => 'refunded',
                'order_id'    => 'PM-ORD-901720',
                'trans_id'    => 'TXN-88155021',
                'paid_at'     => Carbon::now()->subDays(3)->setHour(11)->setMinute(0),
                'date'        => Carbon::now()->subDays(3)->toDateString(),
                'time'        => '11:00:00',
            ],
            [
                'patient'     => $patient2,
                'branch'      => $branch2,
                'service_id'  => $serviceIds[0],
                'amount'      => 450.00,
                'status'      => 'failed',
                'order_id'    => 'PM-ORD-901610',
                'trans_id'    => 'TXN-FAILED-4412',
                'paid_at'     => null,
                'date'        => Carbon::now()->subDays(4)->toDateString(),
                'time'        => '10:30:00',
            ],
            [
                'patient'     => $patient3,
                'branch'      => $branch2,
                'service_id'  => $serviceIds[1],
                'amount'      => 600.00,
                'status'      => 'paid',
                'order_id'    => 'PM-ORD-901500',
                'trans_id'    => 'TXN-88092211',
                'paid_at'     => Carbon::now()->subDays(5)->setHour(17)->setMinute(40),
                'date'        => Carbon::now()->subDays(5)->toDateString(),
                'time'        => '17:30:00',
            ],
        ];

        foreach ($paymentSamples as $sample) {
            $appointment = Appointment::create([
                'clinic_id'          => 1,
                'branch_id'          => $sample['branch']->id,
                'patient_id'         => $sample['patient']->id,
                'clinic_staff_id'    => $doctor->id,
                'service_id'         => $sample['service_id'],
                'consultation_type'  => 'in_clinic',
                'appointment_date'   => $sample['date'],
                'start_time'         => $sample['time'],
                'end_time'           => Carbon::parse($sample['time'])->addMinutes(30)->toTimeString(),
                'status'             => $sample['status'] === 'paid' ? 'confirmed' : 'pending',
                'queue_status'       => $sample['status'] === 'paid' ? 'waiting' : 'waiting',
                'payment_method'     => 'card',
                'payment_status'     => $sample['status'],
                'paid_amount'        => $sample['status'] === 'paid' ? $sample['amount'] : 0.00,
                'notes'              => 'حجز كشف وموعد مع بوابة الدفع الإلكتروني Paymob',
            ]);

            Payment::create([
                'clinic_id'        => 1,
                'appointment_id'   => $appointment->id,
                'patient_id'       => $sample['patient']->id,
                'amount'           => $sample['amount'],
                'currency'         => 'EGP',
                'payment_method'   => 'card',
                'gateway_name'     => 'paymob',
                'paymob_order_id'  => $sample['order_id'],
                'transaction_id'   => $sample['trans_id'],
                'status'           => $sample['status'],
                'paid_at'          => $sample['paid_at'],
            ]);
        }
    }
}

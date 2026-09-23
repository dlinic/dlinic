<?php

declare(strict_types=1);

namespace App\Services\Mobile;

class PatientProfileService
{
    /**
     * Get patient complete profile summary and medical details.
     *
     * @return array<string, mixed>
     */
    public function getPatientProfile(): array
    {
        return [
            'id' => 1,
            'name' => 'محمد عبد الله',
            'phone' => '01012345678',
            'email' => 'mohamed.abdallah@example.com',
            'file_number' => '#8472',
            'avatar_url' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=200&auto=format&fit=crop&q=80',
            'blood_type' => 'O+',
            'age' => '45 سنة',
            'gender' => 'ذكر',
            'height' => '178 سم',
            'weight' => '82 كجم',
            'city' => 'الإسكندرية',
            'emergency_contact' => '01298765432 (الزوجة)',
            'chronic_diseases' => ['ضغط الدم المرتفع (مستقر)'],
            'allergies' => ['حساسية البنسلين'],
            'active_doctor' => [
                'name' => 'د. أحمد خليل',
                'specialty' => 'استشاري أمراض القلب والأوعية الدموية',
                'workspace_count' => 3
            ],
            'quick_stats' => [
                [
                    'label' => 'الكشوفات',
                    'value' => '4',
                    'unit' => 'زيارات',
                    'status' => 'زيارات مكتملة',
                    'color' => 'blue'
                ],
                [
                    'label' => 'الروشتات',
                    'value' => '3',
                    'unit' => 'روشتات',
                    'status' => 'أدوية نشطة',
                    'color' => 'emerald'
                ],
                [
                    'label' => 'التقارير',
                    'value' => '5',
                    'unit' => 'ملفات',
                    'status' => 'ملفات وأشعة',
                    'color' => 'purple'
                ]
            ],
            'stats' => [
                'active_prescriptions' => 3,
                'lab_reports' => 5,
                'family_members' => 2,
                'loyalty_points' => 350,
                'insurance_provider' => 'بوبا مصر (Bupa Gold)'
            ]
        ];
    }
}

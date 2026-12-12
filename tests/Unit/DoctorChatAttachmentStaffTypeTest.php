<?php

namespace Tests\Unit;

use App\Http\Controllers\Mobile\DoctorAdminHubController;
use PHPUnit\Framework\TestCase;

/**
 * The doctor's session resolves the base staff model (Modules\Clinic\Models\ClinicStaff), so a
 * check typed to App\Models\ClinicStaff crashed with a 500 and the doctor could never open a
 * file or voice note the patient sent in chat.
 */
class DoctorChatAttachmentStaffTypeTest extends TestCase
{
    public function test_attachment_check_accepts_the_base_staff_and_conversation_models(): void
    {
        $method = new \ReflectionMethod(DoctorAdminHubController::class, 'canStaffAccessChatAttachmentConversation');
        [$staff, $conversation] = $method->getParameters();

        $this->assertTrue(is_a(\Modules\Clinic\Models\ClinicStaff::class, $staff->getType()->getName(), true));
        $this->assertTrue(is_a(\Modules\Chat\Models\ChatConversation::class, $conversation->getType()->getName(), true));
    }
}

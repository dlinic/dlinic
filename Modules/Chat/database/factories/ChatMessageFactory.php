<?php

namespace Modules\Chat\Database\Factories;

use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Patient\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatMessageFactory extends Factory
{
    protected $model = \Modules\Chat\Models\ChatMessage::class;

    public function definition(): array
    {
        $patientMessages = [
            'السلام عليكم دكتور، هل الموعد المحجوز اليوم قائم في موعده؟',
            'مساء الخير، لو سمحت عاوزه استفسر عن الميعاد المتاح للعادة الكشف.',
            'حضرتك التحاليل المطلوبة جاهزة، هل أبعتها هنا ولا أجيبها معايا الكشف؟',
            'شكراً جزيلاً دكتور، العلاج جاب نتيجة ممتازة جداً.',
        ];

        return [
            'chat_conversation_id' => ChatConversation::factory(),
            'sender_type' => 'patient',
            'sender_id' => Patient::factory(),
            'message' => fake()->randomElement($patientMessages),
            'is_read' => true,
            'read_at' => now(),
        ];
    }
}

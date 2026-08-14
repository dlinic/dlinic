<?php

namespace Database\Factories;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChatMessageFactory extends Factory
{
    protected $model = ChatMessage::class;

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

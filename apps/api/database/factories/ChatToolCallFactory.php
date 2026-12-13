<?php

namespace Database\Factories;

use App\Models\ChatMessage;
use App\Models\ChatToolCall;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChatToolCall>
 */
class ChatToolCallFactory extends Factory
{
    protected $model = ChatToolCall::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'message_id' => ChatMessage::factory(),
            'tool_name' => 'get_department_summary',
            'arguments' => ['department_id' => 1],
            'result_summary' => ['score' => '0.00'],
            'status' => ChatToolCall::STATUS_OK,
        ];
    }
}
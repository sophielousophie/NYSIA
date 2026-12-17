<?php

namespace Database\Factories;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(3),
            'description' => null,
            'original_name' => 'procedure.txt',
            'path' => 'documents/'.fake()->uuid().'.txt',
            'mime_type' => 'text/plain',
            'size_bytes' => 12,
            'status' => 'pending',
        ];
    }
}

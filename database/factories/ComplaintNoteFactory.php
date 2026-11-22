<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\ComplaintNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplaintNote>
 */
class ComplaintNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'complaint_id' => Complaint::factory(),
            'user_id' => null,
            'body' => 'Interna beleška.',
            'kind' => ComplaintNote::KIND_NOTE,
        ];
    }
}

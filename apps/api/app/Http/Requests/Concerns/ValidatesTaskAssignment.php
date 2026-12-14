<?php

namespace App\Http\Requests\Concerns;

use App\Models\TaskBucket;
use App\Models\User;
use Illuminate\Validation\Validator;

trait ValidatesTaskAssignment
{
    private function validateAssignment(Validator $validator): void
    {
        $actor = $this->user();
        $manager = $actor->hasAnyRole(['admin', 'hod']);
        $admin = $actor->hasRole('admin');

        if ($this->filled('assignee_id')) {
            $target = User::query()->find($this->integer('assignee_id'));
            if (! $target || $target->isDeactivated()
                || (! $manager && $target->id !== $actor->id)
                || (! $admin && $manager && ($actor->department_id === null || $target->department_id !== $actor->department_id))) {
                $validator->errors()->add('assignee_id', 'Choose an active assignee within your scope.');
            }
        }

        if ($this->filled('bucket_id')) {
            $bucket = TaskBucket::query()->find($this->integer('bucket_id'));
            if (! $bucket || ! $manager || $actor->cannot('view', $bucket)) {
                $validator->errors()->add('bucket_id', 'Choose a bucket you manage.');
            }
        }
    }
}

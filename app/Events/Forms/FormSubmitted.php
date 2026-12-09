<?php

namespace App\Events\Forms;

use App\Models\Form;
use App\Models\FormSubmission;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A visitor's submission was stored. Newsletter sign-ups and any future
 * integrations listen for this instead of being wired into the form code.
 */
class FormSubmitted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly Form $form,
        public readonly FormSubmission $submission,
    ) {}
}

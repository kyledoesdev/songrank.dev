<?php

namespace App\Livewire\Comments;

use Illuminate\Support\Facades\Auth;
use Spatie\LivewireComments\Livewire\CommentComponent;

class CommentItem extends CommentComponent
{
    /** The package only hides the button from guests, so a crafted request could still react. */
    public function toggleReaction(string $reaction): void
    {
        abort_if(Auth::guest(), 403);

        parent::toggleReaction($reaction);
    }
}

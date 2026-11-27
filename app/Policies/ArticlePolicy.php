<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

/**
 * Admins manage every article; editors only the ones they wrote.
 */
class ArticlePolicy
{
    public function manage(User $user, Article $article): bool
    {
        return $user->isAdmin()
            || ($user->isEditor() && $article->user_id === $user->id);
    }
}

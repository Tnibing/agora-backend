<?php

namespace App\Repositories\Implementations;

use App\Models\Comment;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Repositories\Contracts\CommentRepositoryInterface;

class CommentRepository implements CommentRepositoryInterface
{
    public function create(array $data): Comment
    {
        return Comment::create($data);
    }

    public function updateContent(int $commentId, int $userId, string $content): Comment
    {
        $comment = $this->findOwn($commentId, $userId);

        $comment->content = $content;
        $comment->save();

        return $comment;
    }

    public function deleteOwn(int $commentId, int $userId): void
    {
        // Replies are removed by the database (ON DELETE CASCADE on parent_id).
        $this->findOwn($commentId, $userId)->delete();
    }

    /**
     * A comment that belongs to the given user. Someone else's comment is
     * reported as "not found" (404) so ids of other users are not revealed.
     */
    private function findOwn(int $commentId, int $userId): Comment
    {
        $comment = Comment::where('id', $commentId)
            ->where('user_id', $userId)
            ->first();

        if (! $comment) {
            throw (new ModelNotFoundException())->setModel(Comment::class, [$commentId]);
        }

        return $comment;
    }
}

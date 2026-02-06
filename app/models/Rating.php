<?php

require_once BASE_PATH . '/core/Model.php';

/**
 * Rating Model
 * Handles post rating data operations
 */
class Rating extends Model
{
    protected string $table = 'post_ratings';

    /**
     * Get average rating and count for a post
     */
    public function getSummaryByPost(int $postId): array
    {
        $stmt = $this->db->prepare(
            "SELECT AVG(rating) as avg_rating, COUNT(*) as rating_count FROM post_ratings WHERE post_id = :post_id"
        );
        $stmt->execute(['post_id' => $postId]);
        $row = $stmt->fetch();

        return [
            'average' => $row && $row['avg_rating'] !== null ? (float) $row['avg_rating'] : 0.0,
            'count' => $row ? (int) $row['rating_count'] : 0,
        ];
    }

    /**
     * Get the current user's rating for a post
     */
    public function getUserRating(int $postId, int $userId): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT rating FROM post_ratings WHERE post_id = :post_id AND user_id = :user_id LIMIT 1"
        );
        $stmt->execute(['post_id' => $postId, 'user_id' => $userId]);
        $row = $stmt->fetch();

        return $row ? (int) $row['rating'] : null;
    }

    /**
     * Create or update a rating for a post
     */
    public function ratePost(int $postId, int $userId, int $rating): bool
    {
        $stmt = $this->db->prepare(
            "INSERT INTO post_ratings (post_id, user_id, rating, created_at, updated_at)
             VALUES (:post_id, :user_id, :rating, :created_at, :updated_at)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), updated_at = VALUES(updated_at)"
        );

        $now = date('Y-m-d H:i:s');

        return $stmt->execute([
            'post_id' => $postId,
            'user_id' => $userId,
            'rating' => $rating,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

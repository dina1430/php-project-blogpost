<?php

require_once BASE_PATH . '/core/Controller.php';
require_once BASE_PATH . '/core/Session.php';
require_once BASE_PATH . '/app/models/Post.php';
require_once BASE_PATH . '/app/models/Comment.php';
require_once BASE_PATH . '/app/models/Rating.php';

/**
 * Post Controller (Website)
 * Handles post viewing for public users
 */
class PostController extends Controller
{
    private Post $postModel;
    private Comment $commentModel;
    private Rating $ratingModel;

    public function __construct()
    {
        $this->postModel = new Post();
        $this->commentModel = new Comment();
        $this->ratingModel = new Rating();
    }

    /**
     * Display all posts with pagination
     */
    public function index(): void
    {
        $page = (int) ($this->getQuery('page') ?? 1);
        $search = $this->getQuery('search') ?? '';

        if ($search) {
            $posts = $this->postModel->search($search, $page);
        } else {
            $posts = $this->postModel->getPublished($page);
        }

        $totalPosts = $this->postModel->countPublished();
        $totalPages = ceil($totalPosts / 10);

        $this->view('website/posts/index', [
            'pageTitle' => 'All Posts',
            'posts' => $posts,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'search' => $search,
        ]);
    }

    /**
     * Display a single post by slug
     */
    public function show(string $slug): void
    {
        $post = $this->postModel->findBySlug($slug);

        if (!$post || !$post['is_published']) {
            http_response_code(404);
            $this->view('errors/404', ['pageTitle' => 'Post Not Found']);
            return;
        }

        // Increment view count
        $this->postModel->incrementViews($post['id']);

        // Get comments for the post
        $comments = $this->commentModel->getByPost($post['id']);
        $commentCount = $this->commentModel->countByPost($post['id']);
        $ratingSummary = $this->ratingModel->getSummaryByPost($post['id']);
        $userRating = null;

        if (Session::isLoggedIn()) {
            $userRating = $this->ratingModel->getUserRating($post['id'], Session::userId());
        }

        $this->view('website/posts/show', [
            'pageTitle' => $post['title'],
            'post' => $post,
            'comments' => $comments,
            'commentCount' => $commentCount,
            'ratingSummary' => $ratingSummary,
            'userRating' => $userRating,
        ]);
    }

    /**
     * Handle rating submission
     */
    public function rate(string $postId): void
    {
        $postId = (int) $postId;
        $rating = (int) $this->getPost('rating');
        $post = $this->postModel->find($postId);

        if (!$post || !$post['is_published']) {
            http_response_code(404);
            $this->view('errors/404', ['pageTitle' => 'Post Not Found']);
            return;
        }

        if ($rating < 1 || $rating > 5) {
            Session::flash('rating_error', 'Please choose a rating between 1 and 5.');
            $this->redirect('/posts/' . $post['slug']);
            return;
        }

        $this->ratingModel->ratePost($postId, Session::userId(), $rating);
        Session::flash('rating_success', 'Thanks for rating this post!');
        $this->redirect('/posts/' . $post['slug']);
    }

    /**
     * Display posts by category
     */
    public function category(string $category): void
    {
        $page = (int) ($this->getQuery('page') ?? 1);
        $posts = $this->postModel->getByCategory($category, $page);

        $this->view('website/posts/category', [
            'pageTitle' => ucfirst($category) . ' Posts',
            'posts' => $posts,
            'category' => $category,
            'currentPage' => $page,
        ]);
    }
}

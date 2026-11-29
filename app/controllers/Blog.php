<?php
/*
 * Blog / insights
 *   /blog                       list of published posts (9 per page, ?page=)
 *   /blog/post/{id}/{slug}      one post (the slug is for readable links; the id finds it)
 */
class Blog extends Controller
{
    private const PER_PAGE = 9;

    public function index()
    {
        $posts = published_posts();
        $pages = max(1, (int) ceil(count($posts) / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));

        $this->view('blog', [
            'title' => 'Insights',
            'description' => 'Articles and insights on AI, cloud and software from ' . SITENAME . '.',
            'canonical' => 'blog' . ($page > 1 ? '?page=' . $page : ''),
            'schema' => [schema_breadcrumbs([['Home', ''], ['Insights', 'blog']])],
            'posts' => array_slice($posts, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    public function post($id = 0, $slug = '')
    {
        $posts = published_posts();
        $index = array_search((int) $id, array_column($posts, 'id'), true);
        if ($index === false) {
            throw new Exception('Post not found');
        }
        $post = $posts[$index];

        // One canonical address even if the title (and so the slug) changed
        if ($slug !== slugify($post['title'] ?? 'post')) {
            header('Location: ' . post_url($post), true, 301);
            exit;
        }

        $more = array_values(array_filter($posts, fn($p) => $p['id'] !== $post['id']));

        $this->view('blog_post', [
            'title' => $post['title'] ?? 'Post',
            'description' => $post['excerpt'] ?? setting('seo_description'),
            'share_image' => $post['cover'] ?? '',
            'og_type' => 'article',
            'published' => ($post['date'] ?? '') . 'T09:00:00' . date('P'),
            'schema' => [schema_post($post), schema_breadcrumbs([['Home', ''], ['Insights', 'blog'], [$post['title'] ?? 'Post', substr(post_url($post), strlen(URLROOT) + 1)]])],
            'post' => $post,
            'more' => array_slice($more, 0, 3),
        ]);
    }
}

<?php
/*
 * Portfolio case study pages: /work/project/{id}/{slug}
 * The slug is only for readable links; the id finds the project.
 */
class Work extends Controller
{
    // /work goes to the portfolio section on the home page
    public function index()
    {
        redirect('#portfolio');
    }

    public function project($id = 0, $slug = '')
    {
        $projects = content_items('portfolio');
        $index = array_search((int) $id, array_column($projects, 'id'), true);
        if ($index === false) {
            throw new Exception('Project not found');
        }
        $project = $projects[$index];

        // Keep one canonical address if the name (and so the slug) changed
        if ($slug !== slugify($project['name'] ?? '')) {
            header('Location: ' . project_url($project), true, 301);
            exit;
        }

        $next = $projects[($index + 1) % count($projects)];

        $this->view('work_project', [
            'title' => ($project['name'] ?? 'Project') . ' case study',
            'description' => $project['summary'] ?? setting('seo_description'),
            'share_image' => $project['image'] ?? '',
            'og_type' => 'article',
            'schema' => [schema_breadcrumbs([['Home', ''], [$project['name'] ?? 'Project', substr(project_url($project), strlen(URLROOT) + 1)]])],
            'project' => $project,
            'next' => count($projects) > 1 ? $next : null,
        ]);
    }
}

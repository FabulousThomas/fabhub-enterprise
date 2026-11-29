<?php 

class About extends Controller {
    private $data = [];

    public function __construct() {
        // You can initialize any models or libraries here if needed
    }

    public function index() {
        $this->data = [
            'title' => setting('seo_about_title'),
            'description' => setting('about_hero_text') !== '' ? setting('about_hero_text') : setting('seo_description'),
            'schema' => [schema_organization(), schema_breadcrumbs([['Home', ''], [setting('seo_about_title'), 'about']])],
        ];

        $this->view('about', $this->data);
    }
}
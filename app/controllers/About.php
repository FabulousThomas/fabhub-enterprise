<?php 

class About extends Controller {
    private $data = [];

    public function __construct() {
        // You can initialize any models or libraries here if needed
    }

    public function index() {
        $this->data = [
            'title' => setting('seo_about_title'),
            'description' => setting('seo_description'),
        ];

        $this->view('about', $this->data);
    }
}
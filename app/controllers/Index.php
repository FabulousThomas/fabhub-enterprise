<?php

class Index extends Controller
{
    private $data = [];
    private $userModel;
    private $commonModel;

    public function __construct()
    {
        // You can initialize any models or libraries here if needed
        $this->userModel = $this->model('User');
        $this->commonModel = $this->model('common');
        $this->function('Functions');
    }

    public function index()
    {

        $this->data = [
            'title' => setting('seo_home_title'),
            'description' => setting('seo_description'),
        ];

        $this->view('index', $this->data);
    }
}

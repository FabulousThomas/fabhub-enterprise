<?php
class Admin extends Controller
{
    private $data = [];
    private $commonModel;
    private $formData;
    public function __construct()
    {
        // Check if user is admin
        ifNot(isAdmin(), 'users/login');

        $this->commonModel = $this->model("Common");
    }

    public function index()
    {
        $this->data = [
            'title' => "Dashboard",
            'getInquiry' => $this->commonModel->select("SELECT * FROM `inquiry` ORDER BY `id` DESC"),
        ];

        $this->view("admin/index", $this->data);
    }

    public function login()
    {
        $this->view("admin/login", [
            "title" => "Admin Login",
            "description" => "Please, login to access the admin panel"
        ]);
    }

    public function settings()
    {
        // Handle hero form submission before reading, so the form shows the saved values
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn-update-hero'])) {
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                alert('Error', 'Your session expired, please try again', 'danger');
            } else {
                $this->formData = filteration($_POST);
                $heroTitle = $this->formData['heroTitle'] ?? '';
                $heroSubtitle = $this->formData['heroSubtitle'] ?? '';

                if ($heroTitle === '' || $heroSubtitle === '') {
                    alert('Error', 'Hero title and subtitle are required', 'danger');
                } else {
                    $this->commonModel->saveSetting('hero_title', $heroTitle, 'hero');
                    $this->commonModel->saveSetting('hero_subtitle', $heroSubtitle, 'hero');
                    alert('Success', 'Hero section updated', 'success');
                }
            }
        }

        $settings = $this->commonModel->getSettings(HERO_DEFAULTS);

        $this->data = [
            'title' => 'Site Settings',
            'getTitle' => $settings['hero_title'],
            'getSubTitle' => $settings['hero_subtitle'],
        ];

        $this->view("admin/settings", $this->data);
    }
}

<?php
class Users extends Controller
{
   private $data = [];
   private $userModel;
   private $formData;
   public function __construct()
   {
      $this->userModel = $this->model('User');
   }

   // REGISTER USERS
   public function register()
   {
      if ($_SERVER['REQUEST_METHOD'] == 'POST') {
         if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flashMsg('users_msg', 'Your session expired, please try again', 'alert alert-danger');
            redirect('users/register');
         }
         // Sanitize text input (the password is kept as typed and only ever hashed)
         $clean = filteration([
            'name' => $_POST['name'] ?? '',
            'username' => $_POST['username'] ?? '',
            'email' => $_POST['email'] ?? '',
         ]);
         // Initialize this->data array
         $this->data = [
            'title' => 'Create an account',
            'description' => 'It only takes a minute.',
            'name' => $clean['name'],
            'username' => $clean['username'],
            'email' => $clean['email'],
            'password' => (string) ($_POST['password'] ?? ''),
            'name_err' => '',
            'username_err' => '',
            'email_err' => '',
            'password_err' => '',
         ];

         // Validate Inputs
         if (empty($this->data['name'])) {
            $this->data['name_err'] = 'Please, enter your full name';
         }
         if (empty($this->data['username'])) {
            $this->data['username_err'] = 'Please, enter username';
         } elseif ($this->userModel->checkUsername($this->data['username'])) {
            $this->data['username_err'] = 'This username already exist';
         }
         if (empty($this->data['email'])) {
            $this->data['email_err'] = 'Please, enter email';
         } elseif (!filter_var($this->data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->data['email_err'] = 'Please, enter a valid email';
         } elseif ($this->userModel->checkEmail($this->data['email'])) {
            $this->data['email_err'] = 'This email already exist';
         }
         if (empty($this->data['password'])) {
            $this->data['password_err'] = 'Please, enter password';
         } elseif (strlen($this->data['password']) < 8) {
            $this->data['password_err'] = 'Password must be at least 8 characters';
         }

         // Make sure errors are empty
         if (empty($this->data['name_err']) && empty($this->data['username_err']) && empty($this->data['email_err']) && empty($this->data['password_err'])) {

            // Hash password
            $this->data['password'] = password_hash($this->data['password'], PASSWORD_DEFAULT);

            if ($this->userModel->register($this->data)) {
               flashMsg('users_msg', '<strong>Success!</strong> You can login');
               redirect('users/login');
            } else {
               die('Something went wrong');
            }
         } else {
            // Load views with error (never echo the password back into the form)
            $this->data['password'] = '';
            $this->view('users/register', $this->data);
         }
      } else {
         $this->data = [
            'title' => 'Create an account',
            'description' => 'It only takes a minute.',
            'name' => '',
            'username' => '',
            'email' => '',
            'password' => '',
            'name_err' => '',
            'username_err' => '',
            'email_err' => '',
            'password_err' => '',
         ];
         $this->view('users/register', $this->data);
      }
   }

   // LOGIN USERS
   public function login()
   {
      // Already signed in
      if (isAdmin()) {
         redirect('admin');
      } elseif (isLoggedInUser()) {
         redirect('');
      }

      $this->data = [
         'title' => 'Sign in',
         'description' => 'Sign in to your account to continue.',
         'email' => '',
      ];

      if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnLogin'])) {
         $email = trim(filteration(['email' => $_POST['email'] ?? ''])['email']);
         // Passwords are checked exactly as typed
         $password = (string) ($_POST['password'] ?? '');
         $this->data['email'] = $email;

         if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            alert('Error', 'Your session expired, please try again', 'danger');
         } elseif ($email === '' || $password === '') {
            alert('Error', 'Please, enter your email and password', 'danger');
         } else {
            $authUser = $this->userModel->login($email, $password);

            if ($authUser) {
               $this->createLoggedinSession($authUser);
            }
            // Same message whether the email or the password was wrong
            alert('Error', 'Invalid email or password', 'danger');
         }
      }

      $this->view('users/login', $this->data);
   }

   // CHECK LOGGED IN USER
   public function createLoggedinSession($user)
   {
      // New session id on login prevents session fixation
      session_regenerate_id(true);

      $_SESSION['userid'] = $user->id;
      $_SESSION['email'] = $user->email;
      $_SESSION['role'] = $user->role;

      redirect($user->role === 'admin' ? 'admin' : '');
   }

   // USER LOGOUT SESSION
   public function logout()
   {
      unset($_SESSION['email']);
      unset($_SESSION['role']);
      unset($_SESSION['password']);
      session_destroy();
      redirect('users/login');
   }
}

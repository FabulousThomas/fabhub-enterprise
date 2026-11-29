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
      // Sign-up is disabled unless ALLOW_REGISTRATION is turned on: behave as if the page doesn't exist
      if (!ALLOW_REGISTRATION) {
         throw new Exception('Registration is disabled');
      }

      if ($_SERVER['REQUEST_METHOD'] == 'POST') {
         if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            flashMsg('users_msg', 'Your session expired, please try again', 'alert alert-danger');
            redirect('users/register');
         }
         // At most 5 sign-up attempts per hour from one IP
         if (rateLimitCount('register-ip:' . clientIp()) >= 5) {
            flashMsg('users_msg', 'Too many sign-up attempts. Please try again later.', 'alert alert-danger');
            redirect('users/register');
         }
         rateLimitHit('register-ip:' . clientIp(), 3600);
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
      if (isStaff()) {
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
            // Lockout: 5 failures per account or 20 per IP within 15 minutes
            $window = 15 * 60;
            $emailKey = 'login-email:' . strtolower($email);
            $ipKey = 'login-ip:' . clientIp();

            if (rateLimitCount($emailKey) >= 5 || rateLimitCount($ipKey) >= 20) {
               $wait = max(rateLimitRetryAfter($emailKey), rateLimitRetryAfter($ipKey));
               alert('Error', 'Too many failed attempts. Please try again in ' . minutesText($wait) . '.', 'danger');
            } else {
               $authUser = $this->userModel->login($email, $password);

               if ($authUser) {
                  rateLimitClear($emailKey);
                  $this->createLoggedinSession($authUser);
               }

               rateLimitHit($emailKey, $window);
               rateLimitHit($ipKey, $window);
               // Same message whether the email or the password was wrong
               alert('Error', 'Invalid email or password', 'danger');
            }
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

      redirect(in_array($user->role, ['admin', 'editor'], true) ? 'admin' : '');
   }

   // USER LOGOUT SESSION
   // POST only, with a CSRF token, so another site can't log people out with a link or image
   public function logout()
   {
      if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
         redirect(isStaff() ? 'admin' : '');
      }

      $_SESSION = [];
      if (ini_get('session.use_cookies')) {
         $p = session_get_cookie_params();
         setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
      }
      session_destroy();
      redirect('users/login');
   }
}

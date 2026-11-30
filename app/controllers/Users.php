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

      // Opening the sign-in form again abandons a half-finished two-step login
      if ($_SERVER['REQUEST_METHOD'] === 'GET') {
         unset($_SESSION['twostep_user'], $_SESSION['twostep_started']);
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
                  // Two-step login on: the password was right, now ask for the authenticator code
                  if (!empty($authUser->totp_secret)) {
                     session_regenerate_id(true);
                     $_SESSION['twostep_user'] = (int) $authUser->id;
                     $_SESSION['twostep_started'] = time();
                     redirect('users/twostep');
                  }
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

   // TWO-STEP LOGIN: second step, after a correct password, for accounts with an authenticator app
   public function twostep()
   {
      $userId = (int) ($_SESSION['twostep_user'] ?? 0);
      if (!$userId || time() - (int) ($_SESSION['twostep_started'] ?? 0) > 600) {
         unset($_SESSION['twostep_user'], $_SESSION['twostep_started']);
         flashMsg('users_msg', 'Please sign in again.', 'alert alert-warning');
         redirect('users/login');
      }
      $db = $this->model('Common');
      $user = $db->selectSingle('SELECT * FROM `users` WHERE `id` = :id', [':id' => $userId]);
      if (!$user || empty($user->totp_secret)) {
         unset($_SESSION['twostep_user'], $_SESSION['twostep_started']);
         redirect('users/login');
      }

      $this->data = [
         'title' => 'Two-step login',
         'description' => 'Enter the 6-digit code from your authenticator app.',
      ];

      if ($_SERVER['REQUEST_METHOD'] === 'POST') {
         $code = trim((string) ($_POST['code'] ?? ''));
         $userKey = 'twostep:' . $userId;
         $ipKey = 'twostep-ip:' . clientIp();

         if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            alert('Error', 'Your session expired, please try again', 'danger');
         } elseif (rateLimitCount($userKey) >= 5 || rateLimitCount($ipKey) >= 20) {
            $wait = max(rateLimitRetryAfter($userKey), rateLimitRetryAfter($ipKey));
            alert('Error', 'Too many wrong codes. Please try again in ' . minutesText($wait) . '.', 'danger');
         } elseif ($code === '') {
            alert('Error', 'Please, enter the code', 'danger');
         } else {
            $ok = false;
            $digits = preg_replace('/\s+/', '', $code);
            if (preg_match('/^\d{6}$/', $digits)) {
               $step = Totp::verify(secret_decrypt($user->totp_secret), $digits, (int) $user->totp_last);
               if ($step) {
                  $db->update('UPDATE `users` SET `totp_last` = :s WHERE `id` = :id', [':s' => $step, ':id' => $userId]);
                  $ok = true;
               }
            } else {
               // A recovery code: each one works once
               $hashes = json_decode((string) $user->totp_recovery, true) ?: [];
               $hash = Totp::hashRecovery($code);
               foreach ($hashes as $i => $stored) {
                  if (hash_equals($stored, $hash)) {
                     unset($hashes[$i]);
                     $db->update('UPDATE `users` SET `totp_recovery` = :r WHERE `id` = :id', [':r' => json_encode(array_values($hashes)), ':id' => $userId]);
                     $_SESSION['email'] = $user->email; // so the activity log shows who
                     log_activity('Signed in with a recovery code', count($hashes) . ' left');
                     $ok = true;
                     break;
                  }
               }
            }

            if ($ok) {
               rateLimitClear($userKey);
               unset($_SESSION['twostep_user'], $_SESSION['twostep_started']);
               $this->createLoggedinSession($user);
            }
            rateLimitHit($userKey, 15 * 60);
            rateLimitHit($ipKey, 15 * 60);
            alert('Error', 'That code is not right. Check that the time on your phone is set automatically, or use a recovery code.', 'danger');
         }
      }

      $this->view('users/twostep', $this->data);
   }

   // FORGOT PASSWORD: email a one-time reset link to a staff account
   public function forgot()
   {
      if (isStaff()) {
         redirect('admin/account');
      }
      $this->data = [
         'title' => 'Forgot your password?',
         'description' => "Enter your email and we'll send you a link to choose a new one.",
         'email' => '',
         'sent' => false,
      ];

      if ($_SERVER['REQUEST_METHOD'] === 'POST') {
         $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 200);
         $this->data['email'] = $email;
         $ipKey = 'reset-ip:' . clientIp();
         $emailKey = 'reset-email:' . strtolower($email);

         if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            alert('Error', 'Your session expired, please try again', 'danger');
         } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            alert('Error', 'Please, enter a valid email', 'danger');
         } elseif (!Notifier::emailConfigured()) {
            alert('Error', 'Password reset by email is not set up on this site yet. Please ask an administrator to reset your password.', 'danger');
         } elseif (rateLimitCount($ipKey) >= 5 || rateLimitCount($emailKey) >= 3) {
            alert('Error', 'Too many reset requests. Please try again in ' . minutesText(max(rateLimitRetryAfter($ipKey), rateLimitRetryAfter($emailKey))) . '.', 'danger');
         } else {
            rateLimitHit($ipKey, 3600);
            rateLimitHit($emailKey, 3600);
            $db = $this->model('Common');
            $user = $db->selectSingle("SELECT `id`, `name`, `email` FROM `users` WHERE `email` = :e AND `role` IN ('admin', 'editor') LIMIT 1", [':e' => $email]);
            if ($user) {
               $minutes = 60;
               $token = bin2hex(random_bytes(32));
               $db->delete('DELETE FROM `password_resets` WHERE `user_id` = :u', [':u' => $user->id]);
               $db->insert('INSERT INTO `password_resets` (`user_id`, `token_hash`, `expires_at`) VALUES (:u, :h, :x)', [
                  ':u' => $user->id,
                  ':h' => hash('sha256', $token),
                  ':x' => date('Y-m-d H:i:s', time() + $minutes * 60),
               ]);
               $name = html_entity_decode($user->name, ENT_QUOTES, 'UTF-8');
               if (!Notifier::sendPasswordReset($user->email, $name, URLROOT . '/users/reset/' . $token, $minutes)) {
                  app_log('Password reset email could not be sent');
               }
            }
            // Same answer whether or not the account exists
            $this->data['sent'] = true;
         }
      }

      $this->view('users/forgot', $this->data);
   }

   // RESET PASSWORD from the emailed link: /users/reset/{token}
   public function reset($token = '')
   {
      $token = (string) $token;
      $db = $this->model('Common');
      $row = null;
      if (preg_match('/^[a-f0-9]{64}$/', $token)) {
         $row = $db->selectSingle('SELECT r.`id`, r.`user_id`, r.`expires_at`, u.`email` FROM `password_resets` r JOIN `users` u ON u.`id` = r.`user_id` WHERE r.`token_hash` = :h LIMIT 1', [':h' => hash('sha256', $token)]);
         if ($row && strtotime($row->expires_at) < time()) {
            $db->delete('DELETE FROM `password_resets` WHERE `id` = :id', [':id' => $row->id]);
            $row = null;
         }
      }

      $this->data = [
         'title' => 'Choose a new password',
         'description' => $row ? 'For ' . $row->email : '',
         'valid' => (bool) $row,
         'token' => $token,
         'errors' => [],
      ];

      if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
         $new = (string) ($_POST['new_password'] ?? '');
         $confirm = (string) ($_POST['confirm_password'] ?? '');
         if (!csrf_verify($_POST['csrf_token'] ?? null)) {
            $this->data['errors']['form'] = 'Your session expired, please try again.';
         } elseif (strlen($new) < 8) {
            $this->data['errors']['new_password'] = 'Use at least 8 characters.';
         } elseif ($new !== $confirm) {
            $this->data['errors']['confirm_password'] = 'The passwords do not match.';
         } else {
            $this->userModel->updatePassword($row->user_id, $new);
            $this->userModel->bumpSessionVersion($row->user_id); // sign out anyone using the old password
            $db->delete('DELETE FROM `password_resets` WHERE `user_id` = :u', [':u' => $row->user_id]);
            rateLimitClear('login-email:' . strtolower($row->email));
            $_SESSION['email'] = $row->email; // so the activity log shows who
            log_activity('Reset password by email link');
            unset($_SESSION['email']);
            flashMsg('users_msg', '<strong>Password changed.</strong> You can sign in with your new password.');
            redirect('users/login');
         }
         alert('Error', reset($this->data['errors']), 'danger');
      }

      $this->view('users/reset', $this->data);
   }

   // CHECK LOGGED IN USER
   private function createLoggedinSession($user)
   {
      // New session id on login prevents session fixation
      session_regenerate_id(true);

      $_SESSION['userid'] = $user->id;
      $_SESSION['email'] = $user->email;
      $_SESSION['role'] = $user->role;
      $_SESSION['session_version'] = (int) ($user->session_version ?? 0);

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

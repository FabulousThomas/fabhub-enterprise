<?php
class Functions extends Controller
{
   private $formData;
   private $data = [];
   private $pageModel;
   protected $db;
   public function __construct()
   {
      $this->pageModel = $this->model('Common');

      $this->formData = filteration($_POST);

      if ($_SERVER['REQUEST_METHOD'] === 'POST') {
         $isForm = isset($this->formData['sendEnquiry']) || isset($this->formData['sendMessage']);
         if ($isForm && !csrf_verify($_POST['csrf_token'] ?? null)) {
            alert('Error', 'Your session expired, please refresh the page and try again', 'danger');
         } elseif ($isForm && looksLikeSpam($_POST)) {
            // Pretend it worked so bots get no signal; nothing is saved or sent
            flashToast('Thank you', 'Your message was sent. We will be in touch soon.', 'success');
            redirect('');
         } elseif ($isForm && rateLimitCount('form-ip:' . clientIp()) >= 5) {
            $wait = rateLimitRetryAfter('form-ip:' . clientIp());
            alert('Error', 'You have sent several messages already. Please try again in ' . minutesText($wait) . '.', 'danger');
         } elseif ($isForm && !filter_var($this->formData['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            alert('Error', 'Please enter a valid email address', 'danger');
         } elseif (isset($this->formData['sendEnquiry']) && trim($this->formData['category'] ?? '') === '') {
            alert('Error', 'Please choose what you need help with.', 'danger');
         } elseif ($isForm && $this->tooLong()) {
            alert('Error', 'Some fields are too long. Please shorten your message and try again.', 'danger');
         } elseif (isset($this->formData['sendEnquiry'])) {
            rateLimitHit('form-ip:' . clientIp(), 3600);
            $this->inquiry();
         } elseif (isset($this->formData['sendMessage'])) {
            rateLimitHit('form-ip:' . clientIp(), 3600);
            $this->contact();
         }
      }
   }

   // Reject oversized input (limits are generous for real people)
   private function tooLong()
   {
      $limits = ['name' => 150, 'email' => 200, 'phone' => 40, 'category' => 100, 'budget' => 100, 'timeline' => 100, 'subject' => 200, 'message' => 5000];
      foreach ($limits as $field => $max) {
         if (mb_strlen($this->formData[$field] ?? '') > $max) {
            return true;
         }
      }
      return false;
   }

   // === INQUIRY ===
   public function inquiry()
   {
       $query = 'INSERT INTO inquiry (invoice, name, email, phone, category, budget, timeline, message) VALUES (:invoice, :name, :email, :phone, :category, :budget, :timeline, :message)';
      $this->data = [
         ':invoice' => 'FE' . random_num(5),
         ':name' => $this->formData['name'],
         ':email' => $this->formData['email'],
         ':phone' => $this->formData['phone'],
         ':category' => $this->formData['category'] ?? '',
         ':budget' => $this->formData['budget'] ?? '',
         ':timeline' => $this->formData['timeline'] ?? '',
         ':message' => $this->formData['message'],
      ];

      // Your code goes here to process the inquiry form submission.
      if ($this->pageModel->insert($query, $this->data)) {
         $this->getEnquiry();
         // Redirect after a successful POST so refreshing the page doesn't send it again
         flashToast('Thank you', 'Your enquiry was sent. We will be in touch soon.', 'success');
         redirect('');
      } else {
         // Your code goes here to display any error messages if the form submission fails.
         alert('Error', 'Failed to send your enquiry, please try again', 'danger');
      }
   }

   // === SEND INQUIRY MAIL ===
   public function getEnquiry()
   {

      $ip = getVisitorIpAddress();

      $_date = date("Y-m-d h:i:sA");
      $_cip = $ip;
      $_name = $this->formData['name'];
      $_email = $this->formData['email'];
      $_phone = $this->formData['phone'];
      $_category = $this->formData['category'] ?? '';
      $_budget = $this->formData['budget'] ?? '';
      $_timeline = $this->formData['timeline'] ?? '';
      $_message = $this->formData['message'];

      // SENDS MESSAGE TO TELEGRAM BOT
      $apiToken = TELE_API_TOKEN;
      $data = [
         'chat_id' => TELE_CHAT_ID,
         'text' => "---YOU HAVE AN INQUIRY---" . PHP_EOL . "Date: $_date" . PHP_EOL . "Client IP: $_cip" . PHP_EOL . "Name: $_name" . PHP_EOL . "Email: $_email" . PHP_EOL . "Phone: $_phone" . PHP_EOL . "Category: $_category" . PHP_EOL . "Budget: $_budget" . PHP_EOL . "Timeline: $_timeline" . PHP_EOL . "Message: $_message" . PHP_EOL . "-------------------------------------------" . PHP_EOL,
      ];

      $this->sendTelegram($apiToken, $data);

      // SEND MAIL
      $toEmail = MY_EMAIL;
      $subject = 'CONGRATS';
      $body = "<h4>---YOU HAVE AN INQUIRY---</h4>
      <p class='m-0'>Date: $_date</p>
      <p class='m-0'>Client IP: $_cip</p>
      <p class='m-0'>Name: $_name</p>
      <p class='m-0'>Email: $_email</p>
      <p class='m-0'>Phone: $_phone</p>
      <p class='m-0'>Category: $_category</p>
      <p>Message: $_message</p>
      <h4>-----------------------------------</h4>";
      $headers = "MIME-Version: 1.0" . "\r\n";
      $headers .= "Content-Type:text/html;charset=UTF-8" . "\r\n";

      // mail($toEmail, $subject, $body, $headers);
      // $this->sendEnquiryMail();
   }

   // === CONTACT ===
   public function contact()
   {

      $query = 'INSERT INTO contact (invoice, name, email, subject, message) VALUES (:invoice, :name, :email, :subject, :message)';
      $this->data = [
         ':invoice' => 'FE' . random_num(5),
         ':name' => $this->formData['name'],
         ':email' => $this->formData['email'],
         ':subject' => $this->formData['subject'],
         ':message' => $this->formData['message'],
      ];

      // Your code goes here to process the inquiry form submission.
      if ($this->pageModel->insert($query, $this->data)) {
         $this->getMessage();
         // Redirect after a successful POST so refreshing the page doesn't send it again
         flashToast('Thank you', 'Your message was sent. We will reply soon.', 'success');
         redirect('#contact');
      } else {
         // Your code goes here to display any error messages if the form submission fails.
         alert('Error', 'Failed to send your message, please try again', 'danger');
      }
   }

   // === SEND CONTACT MAIL ===
   public function getMessage()
   {

      $ip = getVisitorIpAddress();

      $_date = date("Y-m-d h:i:sA");
      $_cip = $ip;
      $_name = $this->formData['name'];
      $_email = $this->formData['email'];
      $_subject = $this->formData['subject'];
      $_message = $this->formData['message'];

      // SENDS MESSAGE TO TELEGRAM BOT
      $apiToken = TELE_API_TOKEN;
      $data = [
         'chat_id' => TELE_CHAT_ID,
         'text' => "----YOU HAVE A MESSAGE----" . PHP_EOL . "Date: $_date" . PHP_EOL . PHP_EOL . "Client IP: $_cip" . PHP_EOL . "Name: $_name" . PHP_EOL . "Email: $_email" . PHP_EOL . "Subject: $_subject" . PHP_EOL . "Message: $_message" . PHP_EOL . "-------------------------------------------" . PHP_EOL,
      ];

      $this->sendTelegram($apiToken, $data);

      // SEND MAIL
      $toEmail = MY_EMAIL;
      $subject = $_subject;
      $body = "<h4>----YOU HAVE A MESSAGE----</h4>
      <p class='m-0'>Date: $_date</p>
      <p class='m-0'>Client IP: $_cip</p>
      <p class='m-0'>Email: $_email</p>
      <p class='m-0'>Name: $_name</p>
      <p class='m-0'>Subject: $_subject</p>
      <p>Message: $_message</p>
      <h4>-----------------------------------</h4>";
      $headers = "MIME-Version: 1.0" . "\r\n";
      $headers .= "Content-Type:text/html;charset=UTF-8" . "\r\n";

      // mail($toEmail, $subject, $body, $headers);
      // $this->sendContactdMail();
   }

   // === TELEGRAM NOTIFICATION ===
   // Skipped when no token is configured; a slow or failing Telegram never blocks the form.
   private function sendTelegram($apiToken, array $data)
   {
      if (empty($apiToken) || empty($data['chat_id'])) {
         return false;
      }

      $context = stream_context_create([
         'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded
",
            'content' => http_build_query($data),
            'timeout' => 5,
         ],
      ]);

      $response = @file_get_contents("https://api.telegram.org/bot$apiToken/sendMessage", false, $context);
      if ($response === false) {
         error_log('Telegram notification failed');
      }
      return $response !== false;
   }
}

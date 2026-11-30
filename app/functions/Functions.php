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
         } elseif ($isForm && ($spamReason = spam_reason($_POST)) !== '') {
            // Pretend it worked so bots get no signal; nothing is saved or sent.
            // Logged so a real visitor caught by mistake can be spotted in app/logs/error.log.
            app_log('Form submission dropped as spam (' . (isset($this->formData['sendEnquiry']) ? 'quote' : 'contact') . '): ' . $spamReason);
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

   // Where the visitor came from (see lead_source_capture()), as insert parameters
   private function sourceParams(): array
   {
      $params = [];
      foreach (lead_source() as $col => $value) {
         $params[':' . $col] = $value;
      }
      return $params;
   }

   // === INQUIRY ===
   public function inquiry()
   {
      $query = 'INSERT INTO inquiry (invoice, name, email, phone, category, budget, timeline, message, source, medium, campaign, referrer, landing)
         VALUES (:invoice, :name, :email, :phone, :category, :budget, :timeline, :message, :source, :medium, :campaign, :referrer, :landing)';
      $this->data = [
         ':invoice' => 'FE' . random_num(5),
         ':name' => $this->formData['name'],
         ':email' => $this->formData['email'],
         ':phone' => $this->formData['phone'],
         ':category' => $this->formData['category'] ?? '',
         ':budget' => $this->formData['budget'] ?? '',
         ':timeline' => $this->formData['timeline'] ?? '',
         ':message' => $this->formData['message'],
      ] + $this->sourceParams();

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

   // === NOTIFY ABOUT A NEW ENQUIRY (email, receipt, Telegram; see app/libraries/Notifier.php) ===
   public function getEnquiry()
   {
      $id = $this->pageModel->lastInsertId();
      $lead = [
         'name' => $this->formData['name'],
         'email' => $this->formData['email'],
         'reference' => $this->data[':invoice'],
         'fields' => [
            'Phone' => $this->formData['phone'] ?? '',
            'Service' => $this->formData['category'] ?? '',
            'Budget' => $this->formData['budget'] ?? '',
            'Timeline' => $this->formData['timeline'] ?? '',
            'Came from' => lead_source_text((object) lead_source()),
         ],
         'message' => $this->formData['message'],
      ];
      // Sent after the visitor sees "Thank you", so a slow mail server doesn't keep them waiting
      after_response(fn() => Notifier::newLead('enquiry', $lead, URLROOT . '/admin/item/enquiries/' . $id));
   }

   // === CONTACT ===
   public function contact()
   {

      $query = 'INSERT INTO contact (invoice, name, email, subject, message, source, medium, campaign, referrer, landing)
         VALUES (:invoice, :name, :email, :subject, :message, :source, :medium, :campaign, :referrer, :landing)';
      $this->data = [
         ':invoice' => 'FE' . random_num(5),
         ':name' => $this->formData['name'],
         ':email' => $this->formData['email'],
         ':subject' => $this->formData['subject'],
         ':message' => $this->formData['message'],
      ] + $this->sourceParams();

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

   // === NOTIFY ABOUT A NEW CONTACT MESSAGE ===
   public function getMessage()
   {
      $id = $this->pageModel->lastInsertId();
      $lead = [
         'name' => $this->formData['name'],
         'email' => $this->formData['email'],
         'reference' => $this->data[':invoice'],
         'fields' => ['Subject' => $this->formData['subject'] ?? '', 'Came from' => lead_source_text((object) lead_source())],
         'message' => $this->formData['message'],
      ];
      after_response(fn() => Notifier::newLead('message', $lead, URLROOT . '/admin/item/messages/' . $id));
   }
}

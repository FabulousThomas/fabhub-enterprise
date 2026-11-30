<?php
class Admin extends Controller
{
    private $data = [];
    private $commonModel;
    private $formData;
    public function __construct()
    {
        // Admins and editors may use the panel; some pages are admin-only (see requireAdmin)
        ifNot(isStaff(), 'users/login');

        $this->commonModel = $this->model("Common");

        // Re-check the account on every request, so a removed account or a changed role
        // takes effect immediately instead of at the next sign-in
        $me = $this->commonModel->selectSingle('SELECT `role`, `session_version` FROM `users` WHERE `id` = :id', [':id' => (int) ($_SESSION['userid'] ?? 0)]);
        $stale = $me && (int) $me->session_version !== (int) ($_SESSION['session_version'] ?? 0);
        if (!$me || !in_array($me->role, ['admin', 'editor'], true) || $stale) {
            $_SESSION = [];
            session_regenerate_id(true);
            if ($stale) {
                flashMsg('users_msg', 'You were signed out because the password was changed or all devices were signed out. Please sign in again.', 'alert alert-warning');
            }
            redirect('users/login');
        }
        $_SESSION['role'] = $me->role;

        // Daily automatic backup, done after the page has been sent
        after_response(fn() => Backup::runAutomaticIfDue());
    }

    // Stop editors at admin-only pages (users, notification settings, activity log)
    private function requireAdmin(): void
    {
        if (!isAdmin()) {
            flashToast('Admins only', 'Only administrators can open that page.', 'danger');
            redirect('admin');
        }
    }

    // Inbox types => database tables (whitelist; never build table names from input)
    private const INBOX = [
        'enquiries' => ['table' => 'inquiry', 'label' => 'Enquiries', 'single' => 'Enquiry'],
        'messages' => ['table' => 'contact', 'label' => 'Messages', 'single' => 'Message'],
    ];

    public function index()
    {
        $count = fn($sql) => (int) $this->commonModel->selectSingle($sql)->n;

        $this->data = [
            'title' => 'Dashboard',
            'stats' => [
                'newEnquiries' => $count('SELECT COUNT(*) AS n FROM `inquiry` WHERE `status` = 0'),
                'newMessages' => $count('SELECT COUNT(*) AS n FROM `contact` WHERE `status` = 0'),
                'totalEnquiries' => $count('SELECT COUNT(*) AS n FROM `inquiry`'),
                'totalMessages' => $count('SELECT COUNT(*) AS n FROM `contact`'),
                'monthEnquiries' => $count('SELECT COUNT(*) AS n FROM `inquiry` WHERE `date` >= DATE_SUB(NOW(), INTERVAL 30 DAY)'),
                'monthMessages' => $count('SELECT COUNT(*) AS n FROM `contact` WHERE `date` >= DATE_SUB(NOW(), INTERVAL 30 DAY)'),
            ],
            'recentEnquiries' => $this->commonModel->select('SELECT * FROM `inquiry` ORDER BY `date` DESC, `id` DESC LIMIT 5'),
            'recentMessages' => $this->commonModel->select('SELECT * FROM `contact` ORDER BY `date` DESC, `id` DESC LIMIT 5'),
            // Where leads came from in the last 90 days, with how many were won
            'sources' => $this->commonModel->select("SELECT `source`, SUM(`t` = 'e') AS enquiries, SUM(`t` = 'm') AS messages, SUM(`stage` = 'won') AS won, COUNT(*) AS total
                FROM (SELECT `source`, `stage`, 'e' AS t FROM `inquiry` WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
                      UNION ALL SELECT `source`, `stage`, 'm' AS t FROM `contact` WHERE `date` >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)) AS x
                GROUP BY `source` ORDER BY total DESC, `source` LIMIT 8"),
            // Security reminders shown on the dashboard until done
            'twostepOn' => (bool) $this->commonModel->selectSingle("SELECT `totp_secret` <> '' AS on2 FROM `users` WHERE `id` = :id", [':id' => (int) ($_SESSION['userid'] ?? 0)])->on2,
            'lastBackup' => isAdmin() ? Backup::lastTime() : null,
        ];

        $this->view('admin/index', $this->data);
    }

    // /admin/enquiries and /admin/messages (optional ?status=new|handled)
    public function enquiries()
    {
        $this->inbox('enquiries');
    }

    public function messages()
    {
        $this->inbox('messages');
    }

    private const PER_PAGE = 20;

    // Read the list filters from the query string; shared by the inbox and the CSV export.
    // Returns [whereSql, params, filters].
    private function inboxFilters($type): array
    {
        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $status = in_array($_GET['status'] ?? '', ['new', 'handled'], true) ? $_GET['status'] : 'all';
        $stage = array_key_exists($_GET['stage'] ?? '', lead_stages()) ? $_GET['stage'] : '';
        $category = $type === 'enquiries' ? mb_substr(trim((string) ($_GET['category'] ?? '')), 0, 100) : '';
        $source = mb_substr(trim((string) ($_GET['source'] ?? '')), 0, 100);

        $where = [];
        $params = [];
        if ($status !== 'all') {
            $where[] = '`status` = :status';
            $params[':status'] = $status === 'new' ? 0 : 1;
        }
        if ($stage !== '') {
            $where[] = '`stage` = :stage';
            $params[':stage'] = $stage;
        }
        if ($q !== '') {
            // Stored text is HTML-escaped, so search for both the typed and the escaped form
            $cols = $type === 'enquiries'
                ? ['name', 'email', 'phone', 'category', 'message', 'invoice']
                : ['name', 'email', 'subject', 'message', 'invoice'];
            $like = [];
            foreach ($cols as $i => $col) {
                $like[] = "`$col` LIKE :q$i OR `$col` LIKE :qe$i";
                $params[":q$i"] = '%' . addcslashes($q, '%_\\') . '%';
                $params[":qe$i"] = '%' . addcslashes(htmlspecialchars($q), '%_\\') . '%';
            }
            $where[] = '(' . implode(' OR ', $like) . ')';
        }
        if ($category !== '') {
            $where[] = '`category` = :category';
            $params[':category'] = $category;
        }
        if ($source !== '') {
            $where[] = '`source` = :source';
            $params[':source'] = $source;
        }
        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params,
            ['q' => $q, 'status' => $status, 'stage' => $stage, 'category' => $category, 'source' => $source]];
    }

    // List with search (?q=), status (?status=new|handled), stage (?stage=), category and paging (?page=)
    private function inbox($type)
    {
        $cfg = self::INBOX[$type];
        $table = $cfg['table'];
        [$whereSql, $params, $f] = $this->inboxFilters($type);

        $total = (int) $this->commonModel->selectSingle("SELECT COUNT(*) AS n FROM `$table` $whereSql", $params)->n;
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = $this->commonModel->selects(
            "SELECT * FROM `$table` $whereSql ORDER BY `date` DESC, `id` DESC LIMIT " . self::PER_PAGE . " OFFSET $offset",
            $params
        );

        $categories = $type === 'enquiries'
            ? array_column($this->commonModel->select("SELECT DISTINCT `category` FROM `inquiry` WHERE `category` <> '' ORDER BY `category`"), 'category')
            : [];

        $sources = array_column($this->commonModel->select("SELECT DISTINCT `source` FROM `$table` WHERE `source` <> '' ORDER BY `source`"), 'source');

        // Count per stage, for the stage tabs
        $stageCounts = [];
        foreach ($this->commonModel->select("SELECT `stage`, COUNT(*) AS n FROM `$table` GROUP BY `stage`") as $r) {
            $stageCounts[$r->stage] = (int) $r->n;
        }

        $this->view('admin/inbox', [
            'title' => $cfg['label'],
            'type' => $type,
            'filter' => $f['status'],
            'stage' => $f['stage'],
            'q' => $f['q'],
            'category' => $f['category'],
            'categories' => $categories,
            'source' => $f['source'],
            'sources' => $sources,
            'stageCounts' => $stageCounts,
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    // GET /admin/export/{enquiries|messages}?filters : download the (filtered) list as CSV
    public function export($type = '')
    {
        if (!isset(self::INBOX[$type])) {
            throw new Exception('Unknown inbox type');
        }
        $cfg = self::INBOX[$type];
        [$whereSql, $params] = $this->inboxFilters($type);
        $rows = $this->commonModel->selects("SELECT * FROM `{$cfg['table']}` $whereSql ORDER BY `date` DESC, `id` DESC", $params);

        $columns = $type === 'enquiries'
            ? ['invoice' => 'Reference', 'date' => 'Date', 'stage' => 'Stage', 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone',
               'category' => 'Service', 'budget' => 'Budget', 'timeline' => 'Timeline', 'message' => 'Message']
            : ['invoice' => 'Reference', 'date' => 'Date', 'stage' => 'Stage', 'name' => 'Name', 'email' => 'Email',
               'subject' => 'Subject', 'message' => 'Message'];
        $columns += ['source' => 'Source', 'medium' => 'Medium', 'campaign' => 'Campaign', 'referrer' => 'Referring site', 'landing' => 'Landing page'];
        $stages = lead_stages();

        log_activity('Exported ' . strtolower($cfg['label']) . ' to CSV', count($rows) . ' rows');

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $type . '-' . date('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // so Excel opens UTF-8 (e.g. the Naira sign) correctly
        fputcsv($out, array_values($columns));
        foreach ($rows as $row) {
            $line = [];
            foreach (array_keys($columns) as $col) {
                $v = html_entity_decode((string) ($row->$col ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($col === 'stage') {
                    $v = $stages[$v]['label'] ?? $v;
                }
                // Stop spreadsheet apps from running visitor text as a formula
                if ($v !== '' && strpos('=+-@', $v[0]) !== false) {
                    $v = "'" . $v;
                }
                $line[] = $v;
            }
            fputcsv($out, $line);
        }
        fclose($out);
        exit;
    }

    // POST /admin/stage : move an enquiry/message to another pipeline stage
    public function stage()
    {
        [$type, $id, $item, $cfg] = $this->postedItem();
        $stage = $_POST['stage'] ?? '';
        if (!array_key_exists($stage, lead_stages())) {
            redirect("admin/item/$type/$id");
        }
        $this->setStage($cfg['table'], $id, $stage);
        log_activity('Changed ' . strtolower($cfg['single']) . ' stage', $item->invoice . ': ' . lead_stages()[$stage]['label']);
        flashToast('Updated', 'Stage set to ' . lead_stages()[$stage]['label'] . '.', 'success');
        redirect("admin/item/$type/$id");
    }

    // POST /admin/note : add an internal note (op=delete with note_id removes one)
    public function note()
    {
        [$type, $id, $item, $cfg] = $this->postedItem();
        if (($_POST['op'] ?? '') === 'delete') {
            $this->commonModel->delete('DELETE FROM `lead_notes` WHERE `id` = :n AND `item_type` = :t AND `item_id` = :i',
                [':n' => (int) ($_POST['note_id'] ?? 0), ':t' => $type, ':i' => $id]);
            log_activity('Deleted a note', $item->invoice);
            flashToast('Deleted', 'Note deleted.', 'success');
            redirect("admin/item/$type/$id#notes");
        }
        $note = mb_substr(trim(str_replace("\r\n", "\n", (string) ($_POST['note'] ?? ''))), 0, 5000);
        if ($note === '') {
            flashToast('Not saved', 'Write a note first.', 'danger');
            redirect("admin/item/$type/$id#notes");
        }
        $this->commonModel->insert('INSERT INTO `lead_notes` (`item_type`, `item_id`, `note`, `author`) VALUES (:t, :i, :n, :a)',
            [':t' => $type, ':i' => $id, ':n' => $note, ':a' => (string) ($_SESSION['email'] ?? '')]);
        log_activity('Added a note', $item->invoice);
        flashToast('Saved', 'Note added.', 'success');
        redirect("admin/item/$type/$id#notes");
    }

    // Validate a POSTed type/id + CSRF token and load the item; returns [type, id, item, cfg]
    private function postedItem(): array
    {
        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null) || !isset(self::INBOX[$type])) {
            flashToast('Error', 'That action could not be completed. Please try again.', 'danger');
            redirect('admin');
        }
        $cfg = self::INBOX[$type];
        $item = $this->commonModel->selectSingle("SELECT * FROM `{$cfg['table']}` WHERE `id` = :id", [':id' => $id]);
        if (!$item) {
            flashToast('Not found', 'That ' . strtolower($cfg['single']) . ' no longer exists.', 'danger');
            redirect("admin/$type");
        }
        return [$type, $id, $item, $cfg];
    }

    // Stage and the older new/handled status are kept in step: "new" = not handled
    private function setStage(string $table, int $id, string $stage): void
    {
        $this->commonModel->update("UPDATE `$table` SET `stage` = :s, `status` = :st WHERE `id` = :id",
            [':s' => $stage, ':st' => $stage === 'new' ? 0 : 1, ':id' => $id]);
    }

    // POST /admin/bulk : mark handled / mark new / delete several inbox items at once
    public function bulk()
    {
        $type = $_POST['type'] ?? '';
        $op = $_POST['op'] ?? '';
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn($id) => $id > 0)));
        // Return to the same filtered list afterwards (only our own query keys are kept)
        $back = http_build_query(array_intersect_key((array) ($_POST['back'] ?? []), array_flip(['q', 'status', 'stage', 'category', 'source', 'page'])));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null) || !isset(self::INBOX[$type])) {
            flashToast('Error', 'That action could not be completed. Please try again.', 'danger');
            redirect('admin');
        }
        $cfg = self::INBOX[$type];
        $target = "admin/$type" . ($back ? "?$back" : '');

        // "stage:won" etc. moves the selected items to that stage
        $toStage = strpos($op, 'stage:') === 0 ? substr($op, 6) : '';
        if ($toStage !== '' && !array_key_exists($toStage, lead_stages())) {
            $toStage = '';
            $op = '';
        }
        if (!$ids || (!in_array($op, ['handled', 'reopen', 'delete'], true) && $toStage === '')) {
            flashToast('Nothing changed', 'Select at least one item first.', 'dark');
            redirect($target);
        }

        $placeholders = [];
        $params = [];
        foreach (array_slice($ids, 0, 500) as $i => $id) {
            $placeholders[] = ":id$i";
            $params[":id$i"] = $id;
        }
        $in = implode(',', $placeholders);
        $n = count($placeholders);
        $noun = $n === 1 ? strtolower($cfg['single']) : strtolower($cfg['label']);

        $table = $cfg['table'];
        if ($op === 'delete') {
            $this->commonModel->delete("DELETE FROM `$table` WHERE `id` IN ($in)", $params);
            $this->commonModel->delete("DELETE FROM `sent_emails` WHERE `item_type` = :t AND `item_id` IN ($in)", $params + [':t' => $type]);
            $this->commonModel->delete("DELETE FROM `lead_notes` WHERE `item_type` = :t AND `item_id` IN ($in)", $params + [':t' => $type]);
            log_activity("Deleted $n $noun");
            flashToast('Deleted', "$n $noun deleted.", 'success');
        } elseif ($toStage !== '') {
            $this->commonModel->update("UPDATE `$table` SET `stage` = :stg, `status` = :st WHERE `id` IN ($in)",
                $params + [':stg' => $toStage, ':st' => $toStage === 'new' ? 0 : 1]);
            $label = lead_stages()[$toStage]['label'];
            log_activity("Moved $n $noun to $label");
            flashToast('Updated', "$n $noun moved to $label.", 'success');
        } elseif ($op === 'handled') {
            // Handled = no longer new; new ones move on to "contacted", later stages stay as they are
            $this->commonModel->update("UPDATE `$table` SET `status` = 1, `stage` = IF(`stage` = 'new', 'contacted', `stage`) WHERE `id` IN ($in)", $params);
            log_activity("Marked $n $noun as handled");
            flashToast('Updated', "$n $noun marked as handled.", 'success');
        } else {
            $this->commonModel->update("UPDATE `$table` SET `status` = 0, `stage` = 'new' WHERE `id` IN ($in)", $params);
            log_activity("Marked $n $noun as new");
            flashToast('Updated', "$n $noun marked as new.", 'success');
        }
        redirect($target);
    }

    // /admin/item/enquiries/5
    public function item($type = '', $id = 0)
    {
        if (!isset(self::INBOX[$type])) {
            throw new Exception('Unknown inbox type');
        }
        $cfg = self::INBOX[$type];
        $item = $this->commonModel->selectSingle("SELECT * FROM `{$cfg['table']}` WHERE `id` = :id", [':id' => (int) $id]);
        if (!$item) {
            throw new Exception('Inbox item not found');
        }

        // A reply that failed to send is kept so it can be retried without retyping
        $draft = $_SESSION['email_draft'] ?? null;
        unset($_SESSION['email_draft']);

        $this->view('admin/item', [
            'title' => $cfg['single'] . ' ' . $item->invoice,
            'type' => $type,
            'item' => $item,
            'replies' => $this->commonModel->selects(
                'SELECT * FROM `sent_emails` WHERE `item_type` = :t AND `item_id` = :i ORDER BY `created_at`, `id`',
                [':t' => $type, ':i' => (int) $item->id]
            ),
            'notes' => $this->commonModel->selects(
                'SELECT * FROM `lead_notes` WHERE `item_type` = :t AND `item_id` = :i ORDER BY `created_at` DESC, `id` DESC',
                [':t' => $type, ':i' => (int) $item->id]
            ),
            'draft' => $draft,
        ]);
    }

    // POST /admin/update : mark handled / reopen / delete
    public function update()
    {
        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        $op = $_POST['op'] ?? '';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null) || !isset(self::INBOX[$type]) || $id < 1) {
            flashToast('Error', 'That action could not be completed. Please try again.', 'danger');
            redirect('admin');
        }

        $cfg = self::INBOX[$type];
        $table = $cfg['table'];

        if ($op === 'handled' || $op === 'reopen') {
            if ($op === 'handled') {
                $this->commonModel->update("UPDATE `$table` SET `status` = 1, `stage` = IF(`stage` = 'new', 'contacted', `stage`) WHERE `id` = :id", [':id' => $id]);
            } else {
                $this->setStage($table, $id, 'new');
            }
            log_activity(($op === 'handled' ? 'Marked as handled: ' : 'Marked as new: ') . strtolower($cfg['single']), '#' . $id);
            flashToast('Updated', $op === 'handled' ? 'Marked as handled.' : 'Marked as new.', 'success');
            redirect("admin/item/$type/$id");
        }

        if ($op === 'delete') {
            $ref = $this->commonModel->selectSingle("SELECT `invoice` FROM `$table` WHERE `id` = :id", [':id' => $id]);
            $this->commonModel->delete("DELETE FROM `$table` WHERE `id` = :id", [':id' => $id]);
            $this->commonModel->delete('DELETE FROM `sent_emails` WHERE `item_type` = :t AND `item_id` = :id', [':t' => $type, ':id' => $id]);
            $this->commonModel->delete('DELETE FROM `lead_notes` WHERE `item_type` = :t AND `item_id` = :id', [':t' => $type, ':id' => $id]);
            log_activity('Deleted ' . strtolower($cfg['single']), $ref->invoice ?? ('#' . $id));
            flashToast('Deleted', $cfg['single'] . ' deleted.', 'success');
            redirect("admin/$type");
        }

        redirect('admin');
    }

    /* ================= EMAIL FROM THE DASHBOARD ================= */

    // POST /admin/reply : answer an enquiry or message by email
    public function reply()
    {
        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null) || !isset(self::INBOX[$type])) {
            flashToast('Error', 'That action could not be completed. Please try again.', 'danger');
            redirect('admin');
        }
        $cfg = self::INBOX[$type];
        $item = $this->commonModel->selectSingle("SELECT * FROM `{$cfg['table']}` WHERE `id` = :id", [':id' => $id]);
        if (!$item) {
            flashToast('Not found', 'That ' . strtolower($cfg['single']) . ' no longer exists.', 'danger');
            redirect("admin/$type");
        }

        [$subject, $body, $error] = $this->cleanEmailInput($_POST['subject'] ?? '', $_POST['body'] ?? '');
        $back = "admin/item/$type/$id#reply";
        if ($error) {
            $_SESSION['email_draft'] = ['subject' => $subject, 'body' => $body];
            flashToast('Not sent', $error, 'danger');
            redirect($back);
        }

        $decode = fn($v) => html_entity_decode((string) $v, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        [$ok, $err] = Notifier::sendDirect($decode($item->email), $decode($item->name), $subject, $body, [
            'name' => $decode($item->name),
            'date' => date('j M Y', strtotime($item->date)),
            'text' => $decode($item->message),
        ]);
        $this->logSentEmail($type, $id, $decode($item->email), $decode($item->name), $subject, $body, $ok, $err);

        if (!$ok) {
            $_SESSION['email_draft'] = ['subject' => $subject, 'body' => $body];
            flashToast('Not sent', 'The email could not be sent: ' . $err, 'danger');
            redirect($back);
        }
        if (!empty($_POST['mark_handled']) && (int) $item->status === 0) {
            $this->setStage($cfg['table'], $id, 'contacted');
        }
        flashToast('Sent', 'Your reply was emailed to ' . $decode($item->email) . '.', 'success');
        redirect($back);
    }

    // /admin/compose : write a new email to anyone; also lists recently sent emails
    public function compose()
    {
        $values = [
            'to' => mb_substr(trim((string) ($_GET['to'] ?? '')), 0, 255),
            'name' => '',
            'subject' => '',
            'body' => '',
        ];
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                flashToast('Error', 'Your session expired, please try again.', 'danger');
                redirect('admin/compose');
            }
            $values['to'] = mb_substr(trim((string) ($_POST['to'] ?? '')), 0, 255);
            $values['name'] = mb_substr(trim(preg_replace('/[\r\n]+/', ' ', (string) ($_POST['name'] ?? ''))), 0, 150);
            [$values['subject'], $values['body'], $error] = $this->cleanEmailInput($_POST['subject'] ?? '', $_POST['body'] ?? '');

            if (!filter_var($values['to'], FILTER_VALIDATE_EMAIL)) {
                $errors['to'] = 'Enter a valid email address.';
            }
            if ($error) {
                $errors['form'] = $error;
            }

            if (!$errors) {
                [$ok, $err] = Notifier::sendDirect($values['to'], $values['name'], $values['subject'], $values['body']);
                $this->logSentEmail('', 0, $values['to'], $values['name'], $values['subject'], $values['body'], $ok, $err);
                if ($ok) {
                    flashToast('Sent', 'Your email was sent to ' . $values['to'] . '.', 'success');
                    redirect('admin/compose');
                }
                $errors['form'] = 'The email could not be sent: ' . $err;
            }
            alert('Not sent', e($errors['form'] ?? reset($errors)), 'danger');
        }

        $this->view('admin/compose', [
            'title' => 'Send an email',
            'values' => $values,
            'errors' => $errors,
            'sent' => $this->commonModel->select('SELECT * FROM `sent_emails` ORDER BY `created_at` DESC, `id` DESC LIMIT 25'),
        ]);
    }

    // Trim and limit a subject/body pair; returns [subject, body, errorOrEmpty]
    private function cleanEmailInput($subject, $body): array
    {
        $subject = mb_substr(trim(preg_replace('/[\r\n]+/', ' ', (string) $subject)), 0, 200);
        $body = mb_substr(trim(str_replace("\r\n", "\n", (string) $body)), 0, 10000);
        $error = $subject === '' ? 'Please add a subject.' : ($body === '' ? 'Please write a message.' : '');
        return [$subject, $body, $error];
    }

    private function logSentEmail($type, $id, $to, $name, $subject, $body, $ok, $error): void
    {
        $this->commonModel->insert(
            'INSERT INTO `sent_emails` (`item_type`, `item_id`, `to_email`, `to_name`, `subject`, `body`, `sent_by`, `status`, `error`)
             VALUES (:t, :i, :to, :n, :s, :b, :by, :st, :er)',
            [':t' => $type, ':i' => (int) $id, ':to' => $to, ':n' => $name, ':s' => $subject, ':b' => $body,
             ':by' => (string) ($_SESSION['email'] ?? ''), ':st' => $ok ? 'sent' : 'failed', ':er' => mb_substr((string) $error, 0, 500)]
        );
        log_activity(($ok ? 'Sent ' : 'Failed to send ') . ($type ? 'a reply' : 'an email'), 'To ' . $to . ': ' . $subject);
    }

    // POST /admin/testemail : send a test notification email
    public function testemail()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
            redirect('admin');
        }
        [$ok, $message] = Notifier::sendTest();
        log_activity('Sent a test email', $ok ? 'delivered' : 'failed');
        flashToast($ok ? 'Email sent' : 'Email not sent', $message, $ok ? 'success' : 'danger');
        redirect(($_POST['back'] ?? '') === 'notifications' ? 'admin/site/notifications' : 'admin');
    }

    // POST /admin/testtelegram : send a test Telegram message
    public function testtelegram()
    {
        $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
            redirect('admin/site/notifications');
        }
        [$ok, $message] = Notifier::sendTelegramTest();
        log_activity('Sent a test Telegram message', $ok ? 'delivered' : 'failed');
        flashToast($ok ? 'Telegram sent' : 'Telegram not sent', $message, $ok ? 'success' : 'danger');
        redirect('admin/site/notifications');
    }

    // Old settings page now lives under Site › Home page
    public function settings()
    {
        redirect('admin/site/home');
    }

    /* ================= SITE SETTINGS ================= */

    // /admin/site/{group} : contact, home, about, sections, seo
    public function site($group = 'contact')
    {
        $groups = fh_site_settings();
        if (!isset($groups[$group])) {
            throw new Exception('Unknown settings group');
        }
        if ($group === 'notifications') {
            $this->requireAdmin(); // SMTP password and Telegram token: admins only
        }
        $def = $groups[$group];
        $errors = [];
        $values = [];
        foreach ($def['fields'] as $key => $field) {
            $values[$key] = setting($key);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                flashToast('Error', 'Your session expired, please try again.', 'danger');
                redirect("admin/site/$group");
            }
            [$clean, $errors] = $this->validateFields($def['fields'], $_POST['f'] ?? [], $values, 'site');
            if (!$errors) {
                // Log which settings changed (names only; values may be secret)
                $changed = [];
                foreach ($clean as $key => $value) {
                    if ((string) $value !== (string) ($values[$key] ?? '')) {
                        $changed[] = $def['fields'][$key]['label'] ?? $key;
                    }
                    $this->commonModel->saveSetting($key, $value, $group);
                }
                log_activity('Updated ' . $def['label'], $changed ? 'Changed: ' . implode(', ', $changed) : 'No changes');
                flashToast('Saved', $def['label'] . ' updated.', 'success');
                redirect("admin/site/$group");
            }
            $values = array_merge($values, $clean);
            alert('Error', 'Please fix the highlighted fields.', 'danger');
        }

        $this->view('admin/site', [
            'title' => $def['label'],
            'group' => $group,
            'def' => $def,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    /* ================= CONTENT LISTS ================= */

    // /admin/content/{type}            list
    // /admin/content/{type}/new        add form
    // /admin/content/{type}/edit/{id}  edit form
    public function content($type = '', $action = '', $id = 0)
    {
        $types = fh_content_types();
        if (!isset($types[$type])) {
            throw new Exception('Unknown content type');
        }
        $def = $types[$type];

        if ($action === '') {
            $this->view('admin/content_list', [
                'title' => $def['label'],
                'type' => $type,
                'def' => $def,
                'items' => content_items($type, true),
            ]);
            return;
        }

        if ($action !== 'new' && $action !== 'edit') {
            throw new Exception('Unknown content action');
        }

        $item = null;
        if ($action === 'edit') {
            $row = $this->commonModel->selectSingle('SELECT * FROM `content_items` WHERE `id` = :id AND `type` = :t', [':id' => (int) $id, ':t' => $type]);
            if (!$row) {
                throw new Exception('Content item not found');
            }
            $item = ['id' => (int) $row->id, 'visible' => (int) $row->visible] + (json_decode($row->data, true) ?: []);
        }

        $values = [];
        foreach ($def['fields'] as $key => $field) {
            $values[$key] = $item[$key] ?? '';
        }
        $visible = $item['visible'] ?? 1;
        $errors = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                flashToast('Error', 'Your session expired, please try again.', 'danger');
                redirect("admin/content/$type");
            }
            [$clean, $errors] = $this->validateFields($def['fields'], $_POST['f'] ?? [], $values, $type);
            $visible = !empty($_POST['visible']) ? 1 : 0;

            if (!$errors) {
                $json = json_encode($clean, JSON_UNESCAPED_UNICODE);
                if ($item) {
                    $this->commonModel->update('UPDATE `content_items` SET `data` = :d, `visible` = :v WHERE `id` = :id', [':d' => $json, ':v' => $visible, ':id' => $item['id']]);
                } else {
                    $next = (int) $this->commonModel->selectSingle('SELECT COALESCE(MAX(`sort_order`), 0) + 1 AS n FROM `content_items` WHERE `type` = :t', [':t' => $type])->n;
                    $this->commonModel->insert('INSERT INTO `content_items` (`type`, `sort_order`, `visible`, `data`) VALUES (:t, :o, :v, :d)', [':t' => $type, ':o' => $next, ':v' => $visible, ':d' => $json]);
                }
                $title = $clean[$def['title']] ?? '';
                log_activity(($item ? 'Edited ' : 'Added ') . $def['single'] . ' (' . $def['label'] . ')', is_array($title) ? implode(', ', $title) : (string) $title);
                flashToast('Saved', ucfirst($def['single']) . ($item ? ' updated.' : ' added.'), 'success');
                redirect("admin/content/$type");
            }
            $values = array_merge($values, $clean);
            alert('Error', 'Please fix the highlighted fields.', 'danger');
        }

        $this->view('admin/content_form', [
            'title' => ($item ? 'Edit ' : 'Add ') . $def['single'],
            'type' => $type,
            'def' => $def,
            'item' => $item,
            'visible' => $visible,
            'values' => $values,
            'errors' => $errors,
        ]);
    }

    // POST /admin/contentaction : move up/down, show/hide, delete
    public function contentaction()
    {
        $types = fh_content_types();
        $type = $_POST['type'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        $op = $_POST['op'] ?? '';

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null) || !isset($types[$type])) {
            flashToast('Error', 'That action could not be completed. Please try again.', 'danger');
            redirect('admin');
        }

        $items = content_items($type, true);
        $index = array_search($id, array_column($items, 'id'), true);
        if ($index === false) {
            redirect("admin/content/$type");
        }

        $itemTitle = $items[$index][$types[$type]['title']] ?? ('#' . $id);
        $itemTitle = is_array($itemTitle) ? implode(', ', $itemTitle) : (string) $itemTitle;
        $what = $types[$type]['single'] . ' (' . $types[$type]['label'] . ')';
        if (in_array($op, ['up', 'down', 'toggle', 'delete'], true)) {
            $verb = ['up' => 'Moved up', 'down' => 'Moved down', 'delete' => 'Deleted',
                'toggle' => $items[$index]['visible'] ? 'Hid' : 'Showed'][$op];
            log_activity("$verb $what", $itemTitle);
        }

        if ($op === 'up' || $op === 'down') {
            $swap = $op === 'up' ? $index - 1 : $index + 1;
            if (isset($items[$swap])) {
                // Rewrite the order cleanly (1..n) with the two items swapped
                [$items[$index], $items[$swap]] = [$items[$swap], $items[$index]];
                foreach ($items as $pos => $it) {
                    $this->commonModel->update('UPDATE `content_items` SET `sort_order` = :o WHERE `id` = :id', [':o' => $pos + 1, ':id' => $it['id']]);
                }
            }
        } elseif ($op === 'toggle') {
            $this->commonModel->update('UPDATE `content_items` SET `visible` = 1 - `visible` WHERE `id` = :id', [':id' => $id]);
            flashToast('Updated', $items[$index]['visible'] ? 'Hidden from the site.' : 'Now shown on the site.', 'success');
        } elseif ($op === 'delete') {
            $this->commonModel->delete('DELETE FROM `content_items` WHERE `id` = :id', [':id' => $id]);
            flashToast('Deleted', ucfirst($types[$type]['single']) . ' deleted.', 'success');
        }

        redirect("admin/content/$type");
    }

    /*
     * Validate submitted fields against their definitions.
     * $current holds existing values (used to keep an image when no new file is uploaded).
     * Returns [cleanValues, errors].
     */
    private function validateFields(array $fields, $input, array $current, string $uploadFolder): array
    {
        $input = is_array($input) ? $input : [];
        $clean = [];
        $errors = [];

        foreach ($fields as $key => $field) {
            $type = $field['type'];
            $raw = $input[$key] ?? '';
            $raw = is_string($raw) ? trim(str_replace("\r\n", "\n", $raw)) : '';

            switch ($type) {
                case 'checkbox':
                    $value = !empty($input[$key]) ? '1' : '0';
                    break;
                case 'tags':
                    $value = array_values(array_filter(array_map('trim', explode(',', $raw)), 'strlen'));
                    $value = array_map(fn($t) => mb_substr($t, 0, 60), array_slice($value, 0, 12));
                    break;
                case 'image':
                    $value = (string) ($current[$key] ?? '');
                    try {
                        $uploaded = save_uploaded_image('img_' . $key, $uploadFolder);
                        if ($uploaded) {
                            $value = $uploaded;
                        }
                    } catch (RuntimeException $e) {
                        $errors[$key] = $e->getMessage();
                    }
                    break;
                case 'secret':
                    // Blank keeps the saved (encrypted) value; "Remove" clears it; anything typed is checked, then encrypted
                    $value = (string) ($current[$key] ?? '');
                    if (!empty($_POST['clear'][$key])) {
                        $value = '';
                    } elseif ($raw !== '') {
                        if (!empty($field['pattern']) && !preg_match($field['pattern'], $raw)) {
                            $errors[$key] = $field['pattern_error'] ?? 'That value is not valid.';
                        } else {
                            $value = secret_encrypt(mb_substr($raw, 0, 500));
                        }
                    }
                    break;
                case 'select':
                    $value = array_key_exists($raw, $field['options']) ? $raw : (string) ($field['default'] ?? '');
                    break;
                case 'number':
                    $value = $raw;
                    if ($raw !== '' && (!ctype_digit($raw) || (int) $raw < ($field['min'] ?? 0) || (int) $raw > ($field['max'] ?? PHP_INT_MAX))) {
                        $errors[$key] = 'Enter a number between ' . ($field['min'] ?? 0) . ' and ' . ($field['max'] ?? PHP_INT_MAX) . '.';
                    }
                    break;
                case 'emails':
                    $list = array_values(array_filter(array_map('trim', explode(',', $raw)), 'strlen'));
                    foreach ($list as $addr) {
                        if (!filter_var($addr, FILTER_VALIDATE_EMAIL)) {
                            $errors[$key] = '"' . mb_substr($addr, 0, 60) . '" is not a valid email address.';
                            break;
                        }
                    }
                    $value = implode(', ', array_slice($list, 0, 10));
                    break;
                case 'date':
                    $value = $raw === '' ? date('Y-m-d') : $raw;
                    $d = DateTime::createFromFormat('Y-m-d', $value);
                    if (!$d || $d->format('Y-m-d') !== $value) {
                        $errors[$key] = 'Enter a date like 2026-12-31.';
                    }
                    break;
                default:
                    $max = (int) ($field['max'] ?? ($type === 'textarea' ? 5000 : 300));
                    $value = mb_substr($raw, 0, $max);
                    if ($value !== '' && !empty($field['pattern']) && !preg_match($field['pattern'], $value)) {
                        $errors[$key] = $field['pattern_error'] ?? 'That value is not valid.';
                    }
            }

            $isEmpty = $value === '' || $value === [];
            if (!empty($field['required']) && $isEmpty && empty($errors[$key])) {
                $errors[$key] = 'This field is required.';
            } elseif (!$isEmpty && $type === 'url' && !preg_match('#^https?://\S+$#i', $value)) {
                $errors[$key] = 'Enter a full link starting with https://';
            } elseif (!$isEmpty && $type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$key] = 'Enter a valid email address.';
            } elseif (!$isEmpty && $type === 'icon') {
                $icon = icon_class($value, '');
                if ($icon === '') {
                    $errors[$key] = 'Use a Bootstrap Icons name, e.g. bi-stars';
                } else {
                    $value = $icon;
                }
            }

            $clean[$key] = $value;
        }

        return [$clean, $errors];
    }

    /* ================= SITE HEALTH ================= */

    // /admin/health : checklist of what is set up and what needs attention (admins only)
    public function health($action = '')
    {
        $this->requireAdmin();
        // POST /admin/health/clearlog : empty app/logs/error.log
        if ($action === 'clearlog') {
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
                @file_put_contents(APPROOT . '/logs/error.log', '');
                log_activity('Cleared the error log');
                flashToast('Cleared', 'The error log is empty. New warnings will show here.', 'success');
            }
            redirect('admin/health');
        }
        $health = new SiteHealth($this->commonModel);
        $this->view('admin/health', [
            'title' => 'Site health',
            'groups' => $health->run(),
            'local' => $health->isLocal(),
        ]);
    }

    /* ================= BACKUPS ================= */

    // /admin/backups                  list, "Back up now", settings (admins only)
    // /admin/backups/download/{name}  download one backup
    // POST /admin/backups/{create|delete|email|settings}
    public function backups($action = '', $name = '')
    {
        $this->requireAdmin();

        if ($action === 'download') {
            $path = Backup::path((string) $name);
            if (!$path) {
                flashToast('Not found', 'That backup no longer exists.', 'danger');
                redirect('admin/backups');
            }
            log_activity('Downloaded backup', $name);
            while (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . basename($path) . '"');
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: no-store');
            readfile($path);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                flashToast('Error', 'Your session expired, please try again.', 'danger');
                redirect('admin/backups');
            }
            $name = (string) ($_POST['name'] ?? '');
            switch ($action) {
                case 'create':
                    [$ok, $result] = Backup::create();
                    if ($ok) {
                        log_activity('Made a backup', $result);
                        flashToast('Backup ready', 'The backup was created. Download it to keep a copy off the server.', 'success');
                    } else {
                        flashToast('Backup failed', $result, 'danger');
                    }
                    break;
                case 'delete':
                    if (Backup::delete($name)) {
                        log_activity('Deleted backup', $name);
                        flashToast('Deleted', 'The backup was deleted.', 'success');
                    }
                    break;
                case 'email':
                    [$ok, $message] = Backup::emailCopy($name);
                    if ($ok) {
                        log_activity('Emailed backup', $name);
                    }
                    flashToast($ok ? 'Sent' : 'Not sent', $message, $ok ? 'success' : 'danger');
                    break;
                case 'settings':
                    $on = !empty($_POST['backup_email']) ? '1' : '0';
                    $this->commonModel->saveSetting('backup_email', $on, 'backups');
                    log_activity('Updated backup settings', 'Email a copy: ' . ($on === '1' ? 'on' : 'off'));
                    flashToast('Saved', 'Backup settings updated.', 'success');
                    break;
            }
            redirect('admin/backups');
        }

        $this->view('admin/backups', [
            'title' => 'Backups',
            'backups' => Backup::all(),
            'emailOn' => setting('backup_email') === '1',
            'emailReady' => Notifier::emailConfigured(),
        ]);
    }

    /* ================= ACCOUNTS ================= */

    // /admin/account : change your own password
    public function account()
    {
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userModel = $this->model('User');
            $me = $userModel->getUserById((int) ($_SESSION['userid'] ?? 0));
            $current = (string) ($_POST['current_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');

            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                $errors['form'] = 'Your session expired, please try again.';
            } elseif (!$me || !password_verify($current, $me->password)) {
                $errors['current_password'] = 'Your current password is incorrect.';
            } elseif (strlen($new) < 8) {
                $errors['new_password'] = 'Use at least 8 characters.';
            } elseif ($new !== $confirm) {
                $errors['confirm_password'] = 'The passwords do not match.';
            } else {
                $userModel->updatePassword($me->id, $new);
                // Sign out other devices; this one stays signed in
                $_SESSION['session_version'] = $userModel->bumpSessionVersion($me->id);
                session_regenerate_id(true);
                log_activity('Changed own password');
                flashToast('Saved', 'Your password has been changed. Any other devices were signed out.', 'success');
                redirect('admin/account');
            }
            alert('Error', $errors['form'] ?? reset($errors), 'danger');
        }

        $me = $this->commonModel->selectSingle('SELECT `email`, `totp_secret`, `totp_recovery` FROM `users` WHERE `id` = :id', [':id' => (int) ($_SESSION['userid'] ?? 0)]);
        $setupSecret = $_SESSION['totp_setup'] ?? '';
        $newCodes = $_SESSION['totp_show_codes'] ?? [];
        unset($_SESSION['totp_show_codes']); // recovery codes are shown once

        $this->view('admin/account', [
            'title' => 'My account',
            'errors' => $errors,
            'totpOn' => !empty($me->totp_secret),
            'recoveryLeft' => count(json_decode((string) ($me->totp_recovery ?? ''), true) ?: []),
            'setupSecret' => $setupSecret,
            'setupUri' => $setupSecret ? Totp::uri($setupSecret, html_entity_decode($me->email ?? '', ENT_QUOTES, 'UTF-8'), preg_replace('/\s+(ENTERPRISE\s+)?LIMITED$/i', '', SITENAME)) : '',
            'newCodes' => $newCodes,
        ]);
    }

    // POST /admin/signout : sign out every other device signed in to your account
    public function signout()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify($_POST['csrf_token'] ?? null)) {
            $_SESSION['session_version'] = $this->model('User')->bumpSessionVersion((int) ($_SESSION['userid'] ?? 0));
            session_regenerate_id(true);
            log_activity('Signed out other devices');
            flashToast('Done', 'All other devices have been signed out.', 'success');
        }
        redirect('admin/account');
    }

    /*
     * Two-step login for your own account (POST only):
     *   start    make a secret and show the QR code      confirm  check the first code, then turn it on
     *   cancel   stop setting up                          codes    new recovery codes (needs password)
     *   disable  turn it off (needs password)
     */
    public function twostep($action = '')
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null)) {
            redirect('admin/account');
        }
        $myId = (int) ($_SESSION['userid'] ?? 0);
        $me = $this->commonModel->selectSingle('SELECT * FROM `users` WHERE `id` = :id', [':id' => $myId]);
        $passwordOk = fn() => password_verify((string) ($_POST['password'] ?? ''), $me->password);
        $saveCodes = function () use ($myId) {
            $codes = Totp::newRecoveryCodes();
            $this->commonModel->update('UPDATE `users` SET `totp_recovery` = :r WHERE `id` = :id', [':r' => json_encode(array_map([Totp::class, 'hashRecovery'], $codes)), ':id' => $myId]);
            $_SESSION['totp_show_codes'] = $codes;
        };

        switch ($action) {
            case 'start':
                if (empty($me->totp_secret)) {
                    $_SESSION['totp_setup'] = Totp::newSecret();
                }
                break;
            case 'cancel':
                unset($_SESSION['totp_setup']);
                break;
            case 'confirm':
                $secret = $_SESSION['totp_setup'] ?? '';
                $step = $secret ? Totp::verify($secret, (string) ($_POST['code'] ?? '')) : 0;
                if (!$step) {
                    flashToast('Not turned on', 'That code did not match. Scan the QR code again and enter the newest code.', 'danger');
                    break;
                }
                $this->commonModel->update('UPDATE `users` SET `totp_secret` = :s, `totp_last` = :t WHERE `id` = :id', [':s' => secret_encrypt($secret), ':t' => $step, ':id' => $myId]);
                unset($_SESSION['totp_setup']);
                $saveCodes();
                log_activity('Turned on two-step login');
                flashToast('Two-step login is on', 'Save your recovery codes somewhere safe.', 'success');
                break;
            case 'codes':
                if (empty($me->totp_secret)) break;
                if (!$passwordOk()) {
                    flashToast('Not changed', 'Your password is incorrect.', 'danger');
                    break;
                }
                $saveCodes();
                log_activity('Made new recovery codes');
                flashToast('New recovery codes', 'Your old recovery codes no longer work.', 'success');
                break;
            case 'disable':
                if (empty($me->totp_secret)) break;
                if (!$passwordOk()) {
                    flashToast('Not changed', 'Your password is incorrect.', 'danger');
                    break;
                }
                $this->commonModel->update("UPDATE `users` SET `totp_secret` = '', `totp_recovery` = NULL, `totp_last` = 0 WHERE `id` = :id", [':id' => $myId]);
                log_activity('Turned off two-step login');
                flashToast('Two-step login is off', 'You now sign in with your password only.', 'success');
                break;
        }
        redirect('admin/account');
    }

    // /admin/users : list accounts, add admins/editors, change roles, remove accounts (admins only)
    public function users()
    {
        $this->requireAdmin();
        $roles = ['admin' => 'Admin', 'editor' => 'Editor'];
        $errors = [];
        $old = ['name' => '', 'username' => '', 'email' => '', 'role' => 'editor'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userModel = $this->model('User');
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                flashToast('Error', 'Your session expired, please try again.', 'danger');
                redirect('admin/users');
            }
            $op = $_POST['op'] ?? '';
            $myId = (int) ($_SESSION['userid'] ?? 0);
            $admins = (int) $this->commonModel->selectSingle("SELECT COUNT(*) AS n FROM `users` WHERE `role` = 'admin'")->n;

            if ($op === 'reset2fa') {
                $id = (int) ($_POST['id'] ?? 0);
                $target = $userModel->getUserById($id);
                if ($target && $id !== $myId && !empty($target->totp_secret)) {
                    $this->commonModel->update("UPDATE `users` SET `totp_secret` = '', `totp_recovery` = NULL, `totp_last` = 0 WHERE `id` = :id", [':id' => $id]);
                    log_activity('Reset two-step login', html_entity_decode($target->name, ENT_QUOTES, 'UTF-8') . ' (' . $target->email . ')');
                    flashToast('Reset', 'Two-step login is off for that account. They sign in with their password and can set it up again.', 'success');
                }
                redirect('admin/users');
            }

            if ($op === 'delete' || $op === 'role') {
                $id = (int) ($_POST['id'] ?? 0);
                $target = $userModel->getUserById($id);
                $newRole = $_POST['role'] ?? '';
                if (!$target) {
                    redirect('admin/users');
                }
                $targetName = html_entity_decode($target->name, ENT_QUOTES, 'UTF-8');
                if ($id === $myId) {
                    flashToast('Not changed', "You can't remove or change your own account here.", 'danger');
                } elseif ($target->role === 'admin' && $admins <= 1 && ($op === 'delete' || $newRole !== 'admin')) {
                    flashToast('Not changed', 'There must be at least one admin.', 'danger');
                } elseif ($op === 'delete') {
                    $this->commonModel->delete('DELETE FROM `users` WHERE `id` = :id', [':id' => $id]);
                    $this->commonModel->delete('DELETE FROM `password_resets` WHERE `user_id` = :id', [':id' => $id]);
                    log_activity('Removed account', $targetName . ' (' . $target->email . ')');
                    flashToast('Removed', 'Account removed.', 'success');
                } elseif (isset($roles[$newRole]) && $newRole !== $target->role) {
                    $this->commonModel->update('UPDATE `users` SET `role` = :r WHERE `id` = :id', [':r' => $newRole, ':id' => $id]);
                    log_activity('Changed role', $targetName . ': ' . ($roles[$target->role] ?? $target->role) . ' → ' . $roles[$newRole]);
                    flashToast('Updated', $targetName . ' is now ' . strtolower($roles[$newRole]) . '.', 'success');
                }
                redirect('admin/users');
            }

            // Add an account
            $old = [
                'name' => mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 150),
                'username' => mb_substr(trim((string) ($_POST['username'] ?? '')), 0, 60),
                'email' => mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 200),
                'role' => isset($roles[$_POST['role'] ?? '']) ? $_POST['role'] : 'editor',
            ];
            $password = (string) ($_POST['password'] ?? '');
            if ($old['name'] === '') {
                $errors['name'] = 'Enter a name.';
            }
            if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $old['username'])) {
                $errors['username'] = 'Use 3+ letters, numbers, dots, dashes or underscores.';
            } elseif ($userModel->checkUsername($old['username'])) {
                $errors['username'] = 'That username is taken.';
            }
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Enter a valid email.';
            } elseif ($userModel->checkEmail($old['email'])) {
                $errors['email'] = 'An account with that email already exists.';
            }
            if (strlen($password) < 8) {
                $errors['password'] = 'Use at least 8 characters.';
            }

            if (!$errors) {
                $this->commonModel->insert(
                    'INSERT INTO `users` (`name`, `username`, `email`, `role`, `password`) VALUES (:n, :u, :e, :r, :p)',
                    [':n' => $old['name'], ':u' => $old['username'], ':e' => $old['email'], ':r' => $old['role'], ':p' => password_hash($password, PASSWORD_DEFAULT)]
                );
                log_activity('Added ' . strtolower($roles[$old['role']]) . ' account', $old['name'] . ' (' . $old['email'] . ')');
                flashToast('Added', $old['name'] . ' can now sign in as ' . ($old['role'] === 'admin' ? 'an admin' : 'an editor') . '.', 'success');
                redirect('admin/users');
            }
            alert('Error', 'Please fix the highlighted fields.', 'danger');
        }

        $this->view('admin/users', [
            'title' => 'Users',
            'roles' => $roles,
            'users' => $this->commonModel->select("SELECT `id`, `name`, `username`, `email`, `role`, `created_at`, `totp_secret` <> '' AS has_2fa FROM `users` ORDER BY FIELD(`role`, 'admin', 'editor') = 0, FIELD(`role`, 'admin', 'editor'), `name`"),
            'errors' => $errors,
            'old' => $old,
        ]);
    }

    // /admin/activity : who changed what (admins only), 50 per page, optional ?user=
    public function activity()
    {
        $this->requireAdmin();
        $user = mb_substr(trim((string) ($_GET['user'] ?? '')), 0, 255);
        $where = $user !== '' ? 'WHERE `user_email` = :u' : '';
        $params = $user !== '' ? [':u' => $user] : [];
        $total = (int) $this->commonModel->selectSingle("SELECT COUNT(*) AS n FROM `activity_log` $where", $params)->n;
        $perPage = 50;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
        $offset = ($page - 1) * $perPage;

        $this->view('admin/activity', [
            'title' => 'Activity',
            'rows' => $this->commonModel->selects("SELECT * FROM `activity_log` $where ORDER BY `id` DESC LIMIT $perPage OFFSET $offset", $params),
            'people' => array_column($this->commonModel->select('SELECT DISTINCT `user_email` FROM `activity_log` WHERE `user_email` <> \'\' ORDER BY `user_email`'), 'user_email'),
            'user' => $user,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }
}

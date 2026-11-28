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

    // List with search (?q=), status (?status=new|handled), category (?category=, enquiries only) and paging (?page=)
    private function inbox($type)
    {
        $cfg = self::INBOX[$type];
        $table = $cfg['table'];

        $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
        $status = in_array($_GET['status'] ?? '', ['new', 'handled'], true) ? $_GET['status'] : 'all';
        $category = $type === 'enquiries' ? mb_substr(trim((string) ($_GET['category'] ?? '')), 0, 100) : '';

        $where = [];
        $params = [];
        if ($status !== 'all') {
            $where[] = '`status` = :status';
            $params[':status'] = $status === 'new' ? 0 : 1;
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
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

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

        $this->view('admin/inbox', [
            'title' => $cfg['label'],
            'type' => $type,
            'filter' => $status,
            'q' => $q,
            'category' => $category,
            'categories' => $categories,
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    // POST /admin/bulk : mark handled / mark new / delete several inbox items at once
    public function bulk()
    {
        $type = $_POST['type'] ?? '';
        $op = $_POST['op'] ?? '';
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])), fn($id) => $id > 0)));
        // Return to the same filtered list afterwards (only our own query keys are kept)
        $back = http_build_query(array_intersect_key((array) ($_POST['back'] ?? []), array_flip(['q', 'status', 'category', 'page'])));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify($_POST['csrf_token'] ?? null) || !isset(self::INBOX[$type])) {
            flashToast('Error', 'That action could not be completed. Please try again.', 'danger');
            redirect('admin');
        }
        $cfg = self::INBOX[$type];
        $target = "admin/$type" . ($back ? "?$back" : '');

        if (!$ids || !in_array($op, ['handled', 'reopen', 'delete'], true)) {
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

        if ($op === 'delete') {
            $this->commonModel->delete("DELETE FROM `{$cfg['table']}` WHERE `id` IN ($in)", $params);
            flashToast('Deleted', "$n $noun deleted.", 'success');
        } else {
            $params[':s'] = $op === 'handled' ? 1 : 0;
            $this->commonModel->update("UPDATE `{$cfg['table']}` SET `status` = :s WHERE `id` IN ($in)", $params);
            flashToast('Updated', "$n $noun marked as " . ($op === 'handled' ? 'handled' : 'new') . '.', 'success');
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

        $this->view('admin/item', [
            'title' => $cfg['single'] . ' ' . $item->invoice,
            'type' => $type,
            'item' => $item,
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
            $this->commonModel->update("UPDATE `$table` SET `status` = :s WHERE `id` = :id", [':s' => $op === 'handled' ? 1 : 0, ':id' => $id]);
            flashToast('Updated', $op === 'handled' ? 'Marked as handled.' : 'Marked as new.', 'success');
            redirect("admin/item/$type/$id");
        }

        if ($op === 'delete') {
            $this->commonModel->delete("DELETE FROM `$table` WHERE `id` = :id", [':id' => $id]);
            flashToast('Deleted', $cfg['single'] . ' deleted.', 'success');
            redirect("admin/$type");
        }

        redirect('admin');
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
                foreach ($clean as $key => $value) {
                    $this->commonModel->saveSetting($key, $value, $group);
                }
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
                default:
                    $max = $type === 'textarea' ? 5000 : 300;
                    $value = mb_substr($raw, 0, $max);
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
                session_regenerate_id(true);
                flashToast('Saved', 'Your password has been changed.', 'success');
                redirect('admin/account');
            }
            alert('Error', $errors['form'] ?? reset($errors), 'danger');
        }

        $this->view('admin/account', ['title' => 'My password', 'errors' => $errors]);
    }

    // /admin/users : list, add and remove accounts
    public function users()
    {
        $errors = [];
        $old = ['name' => '', 'username' => '', 'email' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $userModel = $this->model('User');
            if (!csrf_verify($_POST['csrf_token'] ?? null)) {
                flashToast('Error', 'Your session expired, please try again.', 'danger');
                redirect('admin/users');
            }

            if (($_POST['op'] ?? '') === 'delete') {
                $id = (int) ($_POST['id'] ?? 0);
                $admins = (int) $this->commonModel->selectSingle("SELECT COUNT(*) AS n FROM `users` WHERE `role` = 'admin'")->n;
                $target = $userModel->getUserById($id);
                if ($id === (int) ($_SESSION['userid'] ?? 0)) {
                    flashToast('Not removed', "You can't remove your own account.", 'danger');
                } elseif ($target && $target->role === 'admin' && $admins <= 1) {
                    flashToast('Not removed', 'There must be at least one admin.', 'danger');
                } elseif ($target) {
                    $this->commonModel->delete('DELETE FROM `users` WHERE `id` = :id', [':id' => $id]);
                    flashToast('Removed', 'Account removed.', 'success');
                }
                redirect('admin/users');
            }

            // Add an admin
            $old = [
                'name' => mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 150),
                'username' => mb_substr(trim((string) ($_POST['username'] ?? '')), 0, 60),
                'email' => mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 200),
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
                    "INSERT INTO `users` (`name`, `username`, `email`, `role`, `password`) VALUES (:n, :u, :e, 'admin', :p)",
                    [':n' => $old['name'], ':u' => $old['username'], ':e' => $old['email'], ':p' => password_hash($password, PASSWORD_DEFAULT)]
                );
                flashToast('Added', $old['name'] . ' can now sign in as an admin.', 'success');
                redirect('admin/users');
            }
            alert('Error', 'Please fix the highlighted fields.', 'danger');
        }

        $this->view('admin/users', [
            'title' => 'Admin users',
            'users' => $this->commonModel->select("SELECT `id`, `name`, `username`, `email`, `role`, `created_at` FROM `users` ORDER BY `role` = 'admin' DESC, `name`"),
            'errors' => $errors,
            'old' => $old,
        ]);
    }
}

<?php
// Exercise the KYC controller and rendered form with simulated uploads, no storage or email.
if (PHP_SAPI !== 'cli') exit;
define('BASEPATH', dirname(__DIR__) . '/system/');
define('VERIFY_PENDING', 1);
define('VERIFY_APPROVED', 2);
function base_url($path) { return '/' . $path; }
function html_escape($text) { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function sender_support_url() { return ''; }
function send_email_notification(...$args) {}
function check_kyc($ok, $message) { if (!$ok) throw new RuntimeException($message); }

class MY_Controller
{
    public $users_model, $user_read_model, $session, $user_details, $security, $load, $form_validation, $input, $upload;
    public $saved, $file;
    public function __construct()
    {
        $this->load = $this->users_model = $this->user_read_model = $this->security = $this->form_validation = $this->input = $this->upload = $this;
        $this->session = (object)['email'=>'test@example.invalid'];
    }
    public function user_restricted() {}
    public function model($name) {}
    public function helper($name) {}
    public function library($name) {}
    public function get_user_details($email) { return (object)['id'=>1, 'email'=>$email, 'firstname'=>'Test', 'is_verified'=>0]; }
    public function is_profile_incomplete($id) { return false; }
    public function view($view, $data) {
        if ($view !== 'users/kyc') return;
        extract($data);
        require dirname(__DIR__) . '/application/views/users/kyc.php';
    }
    public function get_csrf_hash() { return 'test'; }
    public function set_rules(...$args) {}
    public function run() { return true; }
    public function post($key) { return 'Passport'; }
    public function upload_file($field, $path, $allowed) { $this->file = $_FILES[$field]['name']; return ''; }
    public function data() { return ['file_name'=>$this->file]; }
    public function verify_document($id, $photo, $selfie, $proof) { $this->saved = $proof; return true; }
}
require dirname(__DIR__) . '/application/controllers/Kyc.php';
foreach (['Nigeria', 'United Kingdom', 'Canada', 'Ghana', ''] as $country) {
    $kyc = new Kyc();
    $kyc->user_details->country = $country;
    ob_start();
    $kyc->index();
    $form = ob_get_clean();
    check_kyc(strpos(html_entity_decode($form), '["id","address","social","selfie"]') !== false, 'Four steps for ' . $country);
    check_kyc(preg_match('/name="utility"[^>]*required/', $form), 'Required address input');
    check_kyc(strpos($form, $country === 'Nigeria' ? 'NIN Slip' : 'Biometric Card') !== false, 'Local ID options');
    $photo = ['name'=>'test.jpg','type'=>'image/jpeg','size'=>123,'error'=>UPLOAD_ERR_OK];
    $pdf = ['name'=>'address.pdf','type'=>'application/pdf','size'=>5242880,'error'=>UPLOAD_ERR_OK];
    foreach ([null, ['error'=>UPLOAD_ERR_NO_FILE], ['error'=>UPLOAD_ERR_PARTIAL], ['size'=>0], ['size'=>5242881], ['name'=>'file.exe'], ['type'=>'text/plain'], [], $photo] as $override) {
        $_FILES = ['id_photo'=>$photo, 'selfie'=>$photo];
        if ($override !== null) $_FILES['utility'] = array_replace($pdf, $override);
        $kyc->saved = null;
        ob_start();
        $kyc->verify_ajax();
        $result = json_decode(ob_get_clean(), true);
        if ($override === [] || $override === $photo) {
            check_kyc($result['status'] && $kyc->saved === $_FILES['utility']['name'], 'Valid proof accepted');
        } else {
            check_kyc(!$result['status'] && $kyc->saved === null && $result['error_steps'] === [2] && $result['error_fields'] === ['utility'], 'Invalid proof must stop submission at Address');
        }
    }
}
echo "PASS: proof of address required across countries, upload validation and regional IDs.\n";

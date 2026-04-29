<?php
/**
 * Blocksy functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package Blocksy
 */

if (version_compare(PHP_VERSION, '5.7.0', '<')) {
	require get_template_directory() . '/inc/php-fallback.php';
	return;
}

require get_template_directory() . '/inc/init.php';

// Redirect logged-in users away from /manager page to /forms
function redirect_manager_if_logged_in() {
    if (is_user_logged_in() && is_page('manager')) { // replace 'manager' with your page slug
        wp_redirect(home_url('/forms'));
        exit;
    }
}
add_action('template_redirect', 'redirect_manager_if_logged_in');



function create_manager_role() {

    $role = get_role('manager');

    if (!$role) {
        $role = add_role('manager', 'Manager');
    }

    if ($role) {

        $role->add_cap('read');

        // ✅ REQUIRED for private pages
        $role->add_cap('read_private_pages');
        $role->add_cap('read_private_posts');

        // your custom permission
        $role->add_cap('manage_documents');
    }

    // Admin fix
    $admin = get_role('administrator');
    if ($admin && !$admin->has_cap('manage_documents')) {
        $admin->add_cap('manage_documents');
    }
}
add_action('init', 'create_manager_role');





function protect_forms_page() {

    if (is_page('forms')) {

        if (!is_user_logged_in()) {
            wp_redirect(home_url());
            exit;
        }

        if (!current_user_can('manage_documents') && !current_user_can('manage_options')) {
            wp_redirect(home_url());
            exit;
        }
    }
}
add_action('template_redirect', 'protect_forms_page');



function restrict_admin_access() {

    if (is_admin() && !defined('DOING_AJAX')) {

        if (current_user_can('manage_documents') && !current_user_can('manage_options')) {
            wp_redirect(home_url('/forms'));
            exit;
        }
    }
}
add_action('init', 'restrict_admin_access');






function create_documents_table() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'documents';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        form_type varchar(100) NOT NULL,
        code varchar(100) NOT NULL,
        doc_date date NOT NULL,
        doc_time time NOT NULL,
        title text NOT NULL,
        file_url text,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

add_action('after_setup_theme', 'create_documents_table');






function document_upload_form() {

if (!current_user_can('manage_documents')) {
return "Only admins can upload documents.";
}

ob_start();
?>

<div class="doc-container">
<div class="doc-form">

<h3>Add Document</h3>

<form method="post" enctype="multipart/form-data">

<select name="form_type" required>
    <option value="Procurement">Procurement</option>
    <option value="Projects">Projects</option>
    <option value="Division Advisories">Division Advisories</option>
    <option value="Division Memorandum">Division Memorandum</option>
    <option value="Downloadables">Downloadables</option>
</select>

<label>Code *</label>
<input type="text" name="doc_code" required>

<label>Title *</label>
<input type="text" name="doc_title" required>

<label>File</label>
<input type="file" name="doc_file">

<label>Date *</label>
<input type="date" name="doc_date" required>

<label>Time *</label>
<input type="time" name="doc_time" required>

<button type="submit" name="submit_document">
Submit
</button>

</form>

</div>
</div>

<?php
return ob_get_clean();
}

add_shortcode('document_form', 'document_upload_form');




function save_document_form() {

if (isset($_POST['submit_document'])) {

    global $wpdb;
    $table_name = $wpdb->prefix . 'documents';

    $form_type = sanitize_text_field($_POST['form_type']);
    $code = sanitize_text_field($_POST['doc_code']);
    $title = sanitize_text_field($_POST['doc_title']);
    $date = sanitize_text_field($_POST['doc_date']);
    $time = sanitize_text_field($_POST['doc_time']);

    $file_url = '';

    if (!empty($_FILES['doc_file']['name'])) {

        require_once(ABSPATH . 'wp-admin/includes/file.php');

        $uploadedfile = $_FILES['doc_file'];
        $movefile = wp_handle_upload($uploadedfile, ['test_form' => false]);

        if ($movefile && !isset($movefile['error'])) {
            $file_url = $movefile['url'];
        }
    }

    $wpdb->insert($table_name, [
        'form_type' => $form_type,
        'code' => $code,
        'title' => $title,
        'doc_date' => $date,
        'doc_time' => $time,
        'file_url' => $file_url
    ]);
}
}

add_action('init', 'save_document_form');



function display_documents_table() {

global $wpdb;

$table_name = $wpdb->prefix . 'documents';

/* GET FILTER VALUES */
$search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
$type   = isset($_GET['type']) ? sanitize_text_field($_GET['type']) : '';

/* PAGINATION */
$page = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

/* WHERE CLAUSE */
$where = "WHERE 1=1";

if (!empty($search)) {
    $where .= $wpdb->prepare(" AND (title LIKE %s OR code LIKE %s)", "%$search%", "%$search%");
}

if (!empty($type)) {
    $where .= $wpdb->prepare(" AND form_type = %s", $type);
}

/* GET DATA */
$results = $wpdb->get_results("
    SELECT * FROM $table_name 
    $where
    ORDER BY doc_date DESC, doc_time DESC
    LIMIT $limit OFFSET $offset
");

/* COUNT TOTAL */
$total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name $where");
$total_pages = ceil($total / $limit);

ob_start();
?>

<div class="doc-container">

<!-- 🔍 SEARCH + FILTER -->
<form method="get" class="doc-filter">

<input type="text" name="search" placeholder="Search title or code..." value="<?php echo esc_attr($search); ?>">

<select name="type">
    <option value="">All Types</option>
    <option value="Procurement" <?php selected($type, 'Procurement'); ?>>Procurement</option>
    <option value="Projects" <?php selected($type, 'Projects'); ?>>Projects</option>
    <option value="Division Advisories" <?php selected($type, 'Division Advisories'); ?>>Division Advisories</option>
    <option value="Division Memorandum" <?php selected($type, 'Division Memorandum'); ?>>Division Memorandum</option>
    <option value="Downloadables" <?php selected($type, 'Downloadables'); ?>>Downloadables</option>
</select>

<button type="submit">Filter</button>

</form>

<!-- 📋 TABLE -->
<table class="doc-table">

<tr>
<th>Type</th>
<th>Code</th>
<th>Title</th>
<th>Date</th>
<th>Time</th>
<th>File</th>
<th>Actions</th>
</tr>

<?php foreach ($results as $row){ ?>

<tr>
<td><?php echo esc_html($row->form_type); ?></td>
<td><?php echo esc_html($row->code); ?></td>
<td><?php echo esc_html($row->title); ?></td>
<td><?php echo esc_html($row->doc_date); ?></td>
<td><?php echo esc_html($row->doc_time); ?></td>

<td>
<?php if ($row->file_url){ ?>
<a class="btn-download" href="<?php echo esc_url($row->file_url); ?>" target="_blank">Download</a>
<?php } else { echo "-"; } ?>
</td>

<td>
<?php if(current_user_can('manage_documents')){ ?>
<a class="btn-edit" href="?edit_doc=<?php echo $row->id; ?>">Edit</a>
<a class="btn-delete" href="?delete_doc=<?php echo $row->id; ?>" onclick="return confirm('Delete?')">Delete</a>
<?php } ?>
</td>

</tr>

<?php } ?>

</table>

<!-- 📄 PAGINATION -->
<div class="doc-pagination">

<?php for ($i = 1; $i <= $total_pages; $i++) { 

$url = add_query_arg([
    'paged' => $i,
    'search' => $search,
    'type' => $type
]);

?>

<a href="<?php echo esc_url($url); ?>" class="<?php echo ($i == $page) ? 'active' : ''; ?>">
<?php echo $i; ?>
</a>

<?php } ?>

</div>

</div>

<?php

return ob_get_clean();
}

add_shortcode('documents_table', 'display_documents_table');







function delete_document() {

    if (!current_user_can('manage_documents')) return;

    if (isset($_GET['delete_doc'])) {

        global $wpdb;

        $table_name = $wpdb->prefix . 'documents';

        $id = intval($_GET['delete_doc']);

        /* GET FILE URL FIRST */

        $file = $wpdb->get_row("SELECT file_url FROM $table_name WHERE id=$id");

        if($file && $file->file_url){

            $upload_dir = wp_upload_dir();

            $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $file->file_url);

            if(file_exists($file_path)){
                unlink($file_path);
            }

        }

        /* DELETE RECORD */

        $wpdb->delete(
            $table_name,
            array('id'=>$id)
        );

        wp_redirect(remove_query_arg('delete_doc'));
        exit;
    }
}

add_action('init', 'delete_document');






function edit_document_form() {

    if (!current_user_can('manage_documents')) {
        return;
    }

    if (!isset($_GET['edit_doc'])) {
        return;
    }

    global $wpdb;

    $table_name = $wpdb->prefix . 'documents';

    $id = intval($_GET['edit_doc']);

    $document = $wpdb->get_row("SELECT * FROM $table_name WHERE id=$id");

    if (!$document) {
        return "Document not found.";
    }

ob_start();
?>

<div class="doc-container">

<div class="doc-form">

<h3>Edit Document</h3>

<form method="post" enctype="multipart/form-data">

<select name="form_type" required>
    <option value="Procurement" <?php selected($document->form_type, 'Procurement'); ?>>Procurement</option>
    <option value="Projects" <?php selected($document->form_type, 'Projects'); ?>>Projects</option>
    <option value="Division Advisories" <?php selected($document->form_type, 'Division Advisories'); ?>>Division Advisories</option>
    <option value="Division Memorandum" <?php selected($document->form_type, 'Division Memorandum'); ?>>Division Memorandum</option>
    <option value="Downloadables" <?php selected($document->form_type, 'Downloadables'); ?>>Downloadables</option>
</select>
	
<label>Code</label>
<input type="text" name="doc_code" value="<?php echo esc_attr($document->code); ?>" required>

<label>Title</label>
<input type="text" name="doc_title" value="<?php echo esc_attr($document->title); ?>" required>
	
<label>Date</label>
<input type="date" name="doc_date" value="<?php echo esc_attr($document->doc_date); ?>" required>

<label>Time</label>
<input type="time" name="doc_time" value="<?php echo esc_attr($document->doc_time); ?>">
	


<label>Current File</label>

<?php if($document->file_url){ ?>

<a class="btn-download" href="<?php echo esc_url($document->file_url); ?>" target="_blank">
Download Current File
</a>

<?php } else { ?>

<p>No file uploaded</p>

<?php } ?>

<label>Replace File (optional)</label>
<input type="file" name="doc_file">

<input type="hidden" name="doc_id" value="<?php echo $document->id; ?>">

<br><br>

<button type="submit" name="update_document">
Update Document
</button>

</form>

</div>

</div>

<?php
return ob_get_clean();
}

add_shortcode('edit_document_form', 'edit_document_form');






function update_document_data() {

    if (!isset($_POST['update_document'])) return;

    if (!current_user_can('manage_documents')) return;

    global $wpdb;

    $table_name = $wpdb->prefix . 'documents';

    $id = intval($_POST['doc_id']);

	$form_type = sanitize_text_field($_POST['form_type']);
    $code = sanitize_text_field($_POST['doc_code']);
    $title = sanitize_text_field($_POST['doc_title']);
	$date = sanitize_text_field($_POST['doc_date']);
	$time = sanitize_text_field($_POST['doc_time']);


$data = [
    'form_type' => $form_type,
    'code' => $code,
    'doc_date' => $date,
    'doc_time' => $time,
    'title' => $title
];
    /* CHECK IF NEW FILE IS UPLOADED */

    if (!empty($_FILES['doc_file']['name'])) {

        require_once(ABSPATH . 'wp-admin/includes/file.php');

        $uploadedfile = $_FILES['doc_file'];

        $upload_overrides = array('test_form' => false);

        $movefile = wp_handle_upload($uploadedfile, $upload_overrides);

        if ($movefile && !isset($movefile['error'])) {

            $data['file_url'] = $movefile['url'];

        }

    }

    $wpdb->update(
        $table_name,
        $data,
        array('id'=>$id)
    );

	wp_redirect(home_url('/forms'));
exit;
}

add_action('init', 'update_document_data');


function display_documents_public(){

global $wpdb;

$table_name = $wpdb->prefix . 'documents';

$results = $wpdb->get_results("SELECT * FROM $table_name ORDER BY doc_date DESC");

ob_start();

echo "<div class='doc-container'>";

echo "<table class='doc-table'>";

echo "<tr>
<th>Code</th>
<th>Date</th>
<th>Title</th>
<th>File</th>
</tr>";

foreach ($results as $row){

echo "<tr>";

echo "<td>".esc_html($row->code)."</td>";
echo "<td>".esc_html($row->doc_date)."</td>";
echo "<td>".esc_html($row->title)."</td>";

if ($row->file_url){

echo "<td>
<a class='btn-download' href='".$row->file_url."' target='_blank'>
Download
</a>
</td>";

}else{

echo "<td>-</td>";

}

echo "</tr>";

}

echo "</table>";

echo "</div>";

return ob_get_clean();

}

add_shortcode('documents_public','display_documents_public');




function custom_login_form_shortcode() {

    if (is_user_logged_in()) {
        $forms_url = home_url('/forms');
        return "<div class='doc-container'>
                    <a href='".esc_url($forms_url)."' class='btn-go-forms'>
                        Go to Forms
                    </a>
                </div>";
    }

    ob_start();

    echo "<div class='login-container'>";
    echo "<div class='login-form'>";

    

    if (isset($_GET['login']) && $_GET['login'] == 'failed') {
        echo "<p>Invalid username or password</p>";
    }
	if (isset($_GET['login']) && $_GET['login'] == 'empty') {
    echo "<p>Please enter username and password</p>";
}

    // Custom wp_login_form arguments
    wp_login_form(array(
        'redirect' => home_url('/forms'),
        'label_username' => '', // hide label
        'label_password' => '', // hide label
        'remember' => false, // remove remember me checkbox
        'value_username' => '', 
        'form_id' => 'custom_loginform'
    ));

    // Add placeholders using JS (since wp_login_form doesn't support placeholder directly)
    ?>
    <script>
        document.addEventListener('DOMContentLoaded', function(){
            var loginForm = document.getElementById('custom_loginform');
            if(loginForm){
                var userInput = loginForm.querySelector('input[name="log"]');
                var passInput = loginForm.querySelector('input[name="pwd"]');
                if(userInput) userInput.setAttribute('placeholder', 'Username');
                if(passInput) passInput.setAttribute('placeholder', 'Password');
            }
        });
    </script>
    <?php

	echo "<p class='login-footer'>© 2024 Department of Education Pangasinan II</p>";
    echo "</div>"; // close login-form
	
	echo "</div>"; // close login-container

    return ob_get_clean();
}

add_shortcode('custom_login_form', 'custom_login_form_shortcode');


function minimal_login_styles() {
    ?>
    <style>
    .login-container {
        max-width: 420px;
        margin: 60px auto;
        font-family: Arial, sans-serif;
    }

    .login-form {
        background: #fff;
        padding: 28px;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        text-align: center;
    }

    .login-form input {
        width: 100%;
        padding: 11px;
        margin-bottom: 12px;
        border: 1px solid #d1d5db;
        border-radius: 6px;
        font-size: 14px;
        outline: none;
        transition: border 0.2s ease;
    }

    .login-form input:focus {
        border-color: #2563eb;
    }

    .login-form button {
        width: 100%;
        padding: 11px;
        background: #2563eb;
        color: #fff;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
    }

    .login-form button:hover {
        background: #1e40af;
    }

    .login-form p {
        color: #dc2626;
        font-size: 13px;
        margin-bottom: 10px;
    }

    .login-footer {
        margin-top: 15px;
        font-size: 12px;
        color: #6b7280;
    }
    </style>
    <?php
}
add_action('wp_head', 'minimal_login_styles');




function display_documents_procurement(){

global $wpdb;

$table_name = $wpdb->prefix . 'documents';

$results = $wpdb->get_results("
    SELECT * FROM $table_name 
    WHERE form_type = 'Procurement'
    ORDER BY doc_date DESC, doc_time DESC
");

$logo_url = "http://localhost/deped/wp-content/uploads/2026/02/Transparency-seal.png";

ob_start();

echo "<div class='doc-container'>";
echo "<table class='doc-table'>";

echo "<tr>
<th>Date</th>
<th>Logo</th>
<th>Title</th>
<th>File</th>
</tr>";

foreach ($results as $row){

echo "<tr>";

echo "<td>".esc_html($row->doc_date)."</td>";

echo "<td>
<img src='".esc_url($logo_url)."' alt='Logo' style='width:60px; height:auto;'>
</td>";

echo "<td>".esc_html($row->title)."</td>";

if ($row->file_url){
    echo "<td>
    <a class='btn-download' href='".esc_url($row->file_url)."' target='_blank'>
    Download
    </a>
    </td>";
}else{
    echo "<td>-</td>";
}

echo "</tr>";
}

echo "</table>";
echo "</div>";

return ob_get_clean();
}

add_shortcode('documents_procurement','display_documents_procurement');




function display_documents_projects(){

global $wpdb;

$table_name = $wpdb->prefix . 'documents';

$results = $wpdb->get_results("
    SELECT * FROM $table_name 
    WHERE form_type = 'Projects'
    ORDER BY doc_date DESC, doc_time DESC
");

$logo_url = "http://depedpang2.local/wp-content/uploads/2026/02/Transparency-seal.png";

ob_start();

echo "<div class='doc-container'>";
echo "<table class='doc-table'>";

echo "<tr>
<th>Date</th>
<th>Logo</th>
<th>Title</th>
<th>File</th>
</tr>";

foreach ($results as $row){

echo "<tr>";

echo "<td>".esc_html($row->doc_date)."</td>";

echo "<td>
<img src='".esc_url($logo_url)."' alt='Logo' style='width:60px; height:auto;'>
</td>";

echo "<td>".esc_html($row->title)."</td>";

if ($row->file_url){
    echo "<td>
    <a class='btn-download' href='".esc_url($row->file_url)."' target='_blank'>
    Download
    </a>
    </td>";
}else{
    echo "<td>-</td>";
}

echo "</tr>";
}

echo "</table>";
echo "</div>";

return ob_get_clean();
}

add_shortcode('documents_projects','display_documents_projects');








function display_documents_division_advisories(){

global $wpdb;

$table_name = $wpdb->prefix . 'documents';

$results = $wpdb->get_results("
    SELECT * FROM $table_name 
    WHERE form_type = 'Division Advisories'
    ORDER BY doc_date DESC, doc_time DESC
");

ob_start();

echo "<div class='doc-container'>";
echo "<table class='doc-table'>";

echo "<tr>
<th>Code</th>
<th>Date</th>
<th>Title</th>
<th>File</th>
</tr>";

foreach ($results as $row){

echo "<tr>";

echo "<td>".esc_html($row->code)."</td>";
echo "<td>".esc_html($row->doc_date)."</td>";
echo "<td>".esc_html($row->title)."</td>";

if ($row->file_url){
    echo "<td><a class='btn-download' href='".esc_url($row->file_url)."' target='_blank'>Download</a></td>";
}else{
    echo "<td>-</td>";
}

echo "</tr>";
}

echo "</table>";
echo "</div>";

return ob_get_clean();
}

add_shortcode('documents_division_advisories','display_documents_division_advisories');



function display_documents_division_memorandum(){

global $wpdb;

$table_name = $wpdb->prefix . 'documents';

$results = $wpdb->get_results("
    SELECT * FROM $table_name 
    WHERE form_type = 'Division Memorandum'
    ORDER BY doc_date DESC, doc_time DESC
");

ob_start();

echo "<div class='doc-container'>";
echo "<table class='doc-table'>";

echo "<tr>
<th>Code</th>
<th>Date</th>
<th>Title</th>
<th>File</th>
</tr>";

foreach ($results as $row){

echo "<tr>";

echo "<td>".esc_html($row->code)."</td>";
echo "<td>".esc_html($row->doc_date)."</td>";
echo "<td>".esc_html($row->title)."</td>";

if ($row->file_url){
    echo "<td><a class='btn-download' href='".esc_url($row->file_url)."' target='_blank'>Download</a></td>";
}else{
    echo "<td>-</td>";
}

echo "</tr>";
}

echo "</table>";
echo "</div>";

return ob_get_clean();
}

add_shortcode('documents_division_memorandum','display_documents_division_memorandum');



function display_documents_downloadables(){

global $wpdb;

$table_name = $wpdb->prefix . 'documents';

$results = $wpdb->get_results("
    SELECT * FROM $table_name 
    WHERE form_type = 'Downloadables'
    ORDER BY doc_date DESC, doc_time DESC
");

ob_start();

echo "<div class='doc-container'>";
echo "<table class='doc-table'>";

echo "<tr>
<th>Code</th>
<th>Date</th>
<th>Title</th>
<th>File</th>
</tr>";

foreach ($results as $row){

echo "<tr>";

echo "<td>".esc_html($row->code)."</td>";
echo "<td>".esc_html($row->doc_date)."</td>";
echo "<td>".esc_html($row->title)."</td>";

if ($row->file_url){
    echo "<td><a class='btn-download' href='".esc_url($row->file_url)."' target='_blank'>Download</a></td>";
}else{
    echo "<td>-</td>";
}

echo "</tr>";
}

echo "</table>";
echo "</div>";

return ob_get_clean();
}

add_shortcode('documents_downloadables','display_documents_downloadables');





function add_user_form_shortcode() {

if (!current_user_can('create_users')) {
    return "Only admins can add users.";
}

ob_start();
?>

<div class="doc-container">
<div class="doc-form">

<h3>Add User</h3>

<form method="post">
	
<?php wp_nonce_field('create_user_action', 'create_user_nonce'); ?>
	
<label>Full Name *</label>
<input type="text" name="full_name" required>

<label>Username *</label>
<input type="text" name="new_username" required>

<label>Email *</label>
<input type="email" name="new_email" required>

<label>Password *</label>
<input type="password" name="new_password" required>

<label>Role</label>
<select name="new_role">
    <option value="administrator">Administrator</option>
    <option value="manager">Manager</option>
</select>

<button type="submit" name="create_user">
Create User
</button>

</form>

</div>
</div>

<?php
return ob_get_clean();
}

add_shortcode('add_user_form', 'add_user_form_shortcode');




function handle_create_user() {

if (!isset($_POST['create_user'])) return;

if (!current_user_can('create_users')) return;

	/* ✅ NONCE CHECK */
if (!isset($_POST['create_user_nonce']) || 
    !wp_verify_nonce($_POST['create_user_nonce'], 'create_user_action')) {
    wp_die('Security check failed');
}
	
$full_name = sanitize_text_field($_POST['full_name']);
$username = sanitize_user($_POST['new_username']);
$email = sanitize_email($_POST['new_email']);
$password = $_POST['new_password'];
$role = sanitize_text_field($_POST['new_role']);

if (username_exists($username) || email_exists($email)) {
    wp_redirect(add_query_arg('user', 'exists'));
    exit;
}

$user_id = wp_create_user($username, $password, $email);

if (!is_wp_error($user_id)) {
   /*wp_update_user([
        'ID' => $user_id,
        'role' => $role
    ]);*/
	
	wp_update_user([
    'ID' => $user_id,
    'role' => $role,
    'display_name' => $full_name,
    'first_name' => $full_name
]);

    wp_redirect(add_query_arg('user', 'created'));
    exit;
}
}

add_action('init', 'handle_create_user');





function users_table_shortcode() {

if (!current_user_can('create_users')) return;

$users = get_users();

ob_start();

echo "<div class='doc-container'>";
echo "<table class='doc-table'>";

echo "<tr>
<th>Name</th>
<th>Username</th>
<th>Email</th>
<th>Role</th>
<th>Action</th>
</tr>";

foreach ($users as $user){

echo "<tr>";

echo "<td>".esc_html($user->display_name)."</td>";
echo "<td>".esc_html($user->user_login)."</td>";
echo "<td>".esc_html($user->user_email)."</td>";
echo "<td>".esc_html(implode(', ', $user->roles))."</td>";

echo "<td>";

if ($user->ID != get_current_user_id()) {

    $delete_url = wp_nonce_url(
        add_query_arg('delete_user', $user->ID),
        'delete_user_' . $user->ID
    );

    echo "<a class='btn-delete' href='$delete_url' onclick='return confirm(\"Delete user?\")'>Delete</a>";
}

echo "</td>";

echo "</tr>";
}

echo "</table>";
echo "</div>";

return ob_get_clean();
}

add_shortcode('users_table', 'users_table_shortcode');




function delete_user_custom() {

if (!current_user_can('manage_documents')) return;

if (
    isset($_GET['delete_user']) &&
    isset($_GET['_wpnonce']) &&
    wp_verify_nonce($_GET['_wpnonce'], 'delete_user_' . $_GET['delete_user'])
) {

    $user_id = intval($_GET['delete_user']);

    if ($user_id != get_current_user_id()) {

        require_once(ABSPATH . 'wp-admin/includes/user.php');
        wp_delete_user($user_id);
    }

    wp_redirect(remove_query_arg(['delete_user', '_wpnonce']));
    exit;
}
}

add_action('init', 'delete_user_custom');



function admin_logout_button_shortcode() {
    // Only show to logged-in users in admin
    if (!is_user_logged_in()) return;

    $logout_url = wp_logout_url(admin_url('/manager')); // Redirect back to dashboard after logout

    return '<a class="btn-delete" href="' . esc_url($logout_url) . '" style="display:inline-block; padding:8px 15px; background:#dc2626; color:#fff; border-radius:5px; text-decoration:none; font-weight:600;">Logout</a>';
}
add_shortcode('admin_logout_button', 'admin_logout_button_shortcode');








function documents_manager_page() {

    ob_start();

    $is_edit = isset($_GET['edit_doc']);

    echo "<div class='doc-container'>";

    // ✅ Indicator
    if ($is_edit) {
        echo "<p style='font-weight:600; margin-bottom:15px;'>/forms/edit document/</p>";
    } else {
        echo "<p style='font-weight:600; margin-bottom:15px;'>/forms/add document/</p>";
    }

    // ✅ Conditional display
    if ($is_edit) {
        echo do_shortcode('[edit_document_form]');
    } else {
        echo do_shortcode('[document_form]');
    }

    echo "</div>";

    return ob_get_clean();
}

add_shortcode('documents_manager', 'documents_manager_page');


function custom_login_failed() {

    $login_page = home_url('/manager'); // palitan kung saan page mo nilagay login form

    wp_redirect($login_page . '?login=failed');
    exit;
}
add_action('wp_login_failed', 'custom_login_failed');

function verify_login_fields($user, $username, $password) {

    if (empty($username) || empty($password)) {

        $login_page = home_url('/manager');
        wp_redirect($login_page . '?login=empty');
        exit;
    }

    return $user;
}
add_filter('authenticate', 'verify_login_fields', 1, 3);


<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

function submissions_table(): string {
    global $wpdb;
    return $wpdb->prefix.'ytf_submissions';
}

function storage_ready(): bool {
    global $wpdb;
    $table = submissions_table();
    return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))===$table;
}

function ensure_storage(): bool {
    global $wpdb;
    if (storage_ready()) return true;
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    $table = submissions_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $table (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        created_at datetime NOT NULL,
        expires_at datetime NOT NULL,
        form_label varchar(400) NOT NULL,
        body longtext NOT NULL,
        mail_status varchar(16) NOT NULL,
        confirmation_status varchar(16) NOT NULL,
        PRIMARY KEY  (id),
        KEY expires_at (expires_at)
    ) $charset;");
    return storage_ready();
}

function schedule_cleanup(): void {
    if (!wp_next_scheduled('ytf_cleanup_submissions')) wp_schedule_event(time()+HOUR_IN_SECONDS,'daily','ytf_cleanup_submissions');
}

function store_submission(string $label,string $body,int $days,bool $confirmation): int {
    global $wpdb;
    $old = $wpdb->suppress_errors(true);
    try {
        if (!in_array($days,RETENTION_DAYS,true) || !ensure_storage()) return 0;
        schedule_cleanup();
        $now = time();
        $ok = $wpdb->insert(submissions_table(), [
            'created_at'=>gmdate('Y-m-d H:i:s',$now),
            'expires_at'=>gmdate('Y-m-d H:i:s',$now+$days*DAY_IN_SECONDS),
            'form_label'=>$label,'body'=>$body,'mail_status'=>'pending',
            'confirmation_status'=>$confirmation?'pending':'disabled',
        ],array_fill(0,6,'%s'));
        return $ok===1 ? (int)$wpdb->insert_id : 0;
    } catch (\Throwable $e) { return 0; } finally { $wpdb->suppress_errors($old); }
}

function update_submission_status(int $id,string $mail,string $confirmation): bool {
    global $wpdb;
    $old = $wpdb->suppress_errors(true);
    try {
        return $wpdb->update(submissions_table(),['mail_status'=>$mail,'confirmation_status'=>$confirmation],['id'=>$id],['%s','%s'],['%d'])!==false;
    } catch (\Throwable $e) { return false; } finally { $wpdb->suppress_errors($old); }
}

function cleanup_submissions(): void {
    global $wpdb;
    if (storage_ready()) {
        $table = submissions_table();
        $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE expires_at <= %s",gmdate('Y-m-d H:i:s')));
    }
}
function storage_admin_init(): void {
    if (current_user_can('manage_options') && storage_ready()) schedule_cleanup();
}
function storage_menu(): void {
    add_management_page(visitor_text('YT Forms Submissions'),visitor_text('YT Forms Submissions'),'manage_options','ytf-submissions',__NAMESPACE__.'\\storage_page');
}
function storage_page(): void {
    if (!current_user_can('manage_options')) return;
    global $wpdb;
    echo '<div class="wrap"><h1>'.esc_html(visitor_text('YT Forms Submissions')).'</h1><p>'.esc_html(visitor_text('Only forms with storage enabled are saved. Times are UTC. Expired records are removed automatically while the plugin and WordPress scheduling are active.')).'</p>';
    if (!storage_ready()) { echo '<p>'.esc_html(visitor_text('No submissions have been stored.')).'</p></div>'; return; }
    cleanup_submissions();
    $table = submissions_table();
    $now = gmdate('Y-m-d H:i:s');
    $id = isset($_GET['submission']) && is_scalar($_GET['submission']) ? absint($_GET['submission']) : 0;
    $base = admin_url('tools.php?page=ytf-submissions');
    if ($id) {
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d AND expires_at > %s",$id,$now),ARRAY_A);
        echo '<p><a href="'.esc_url($base).'">'.esc_html(visitor_text('Back to submissions')).'</a></p>';
        if (!$row) { echo '<p>'.esc_html(visitor_text('Submission unavailable.')).'</p></div>'; return; }
        echo '<h2>'.esc_html($row['form_label']).'</h2><p>'.esc_html(visitor_text('Received:')).' '.esc_html($row['created_at']).' · '.esc_html(visitor_text('Expires:')).' '.esc_html($row['expires_at']).'</p>';
        echo '<p>'.esc_html(visitor_text('Notification:')).' '.esc_html(storage_status_label($row['mail_status'])).' · '.esc_html(visitor_text('Confirmation:')).' '.esc_html(storage_status_label($row['confirmation_status'])).'</p>';
        echo '<pre style="white-space:pre-wrap;overflow-wrap:anywhere;background:white;padding:16px">'.esc_html($row['body']).'</pre>';
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ytf_delete_submission"><input type="hidden" name="id" value="'.esc_attr($id).'">';
        wp_nonce_field('ytf_delete_submission_'.$id);
        submit_button(visitor_text('Delete permanently'),'delete');
        echo '</form></div>';
        return;
    }
    $page = isset($_GET['paged']) && is_scalar($_GET['paged']) ? max(1,min(1000000,absint($_GET['paged']))) : 1;
    $count = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE expires_at > %s",$now));
    $pages = max(1,(int)ceil($count/50));
    $page = min($page,$pages);
    $rows = $wpdb->get_results($wpdb->prepare("SELECT id, created_at, expires_at, form_label, mail_status, confirmation_status FROM $table WHERE expires_at > %s ORDER BY id DESC LIMIT 50 OFFSET %d",$now,($page-1)*50),ARRAY_A);
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="ytf_export_submissions">';
    wp_nonce_field('ytf_export_submissions');
    submit_button(visitor_text('Export all saved submissions (CSV)'),'secondary','submit',false);
    echo '</form><p>'.esc_html(visitor_text('CSV files contain personal information. Store and share them securely.')).'</p>';
    echo '<p>'.esc_html(sprintf(visitor_text('Saved submissions: %s'),$count)).'</p><table class="widefat striped"><thead><tr><th>'.esc_html(visitor_text('Form')).'</th><th>'.esc_html(visitor_text('Received (UTC)')).'</th><th>'.esc_html(visitor_text('Expires (UTC)')).'</th><th>'.esc_html(visitor_text('Notification')).'</th><th>'.esc_html(visitor_text('Confirmation')).'</th></tr></thead><tbody>';
    foreach ((array)$rows as $row) {
        echo '<tr><td><a href="'.esc_url(add_query_arg('submission',$row['id'],$base)).'">'.esc_html($row['form_label']).'</a></td>';
        foreach (['created_at','expires_at','mail_status','confirmation_status'] as $field) echo '<td>'.esc_html(in_array($field,['mail_status','confirmation_status'],true)?storage_status_label($row[$field]):$row[$field]).'</td>';
        echo '</tr>';
    }
    echo '</tbody></table><p>'.esc_html(sprintf(visitor_text('Page %1$s of %2$s'),$page,$pages)).' ';
    if ($page>1) echo '<a href="'.esc_url(add_query_arg('paged',$page-1,$base)).'">'.esc_html(visitor_text('Previous')).'</a> ';
    if ($page<$pages) echo '<a href="'.esc_url(add_query_arg('paged',$page+1,$base)).'">'.esc_html(visitor_text('Next')).'</a>';
    echo '</p></div>';
}
function delete_submission_action(): void {
    if (!current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die(visitor_text('Not allowed.'),'',['response'=>403]);
    $id = isset($_POST['id']) && is_scalar($_POST['id']) ? absint($_POST['id']) : 0;
    check_admin_referer('ytf_delete_submission_'.$id);
    global $wpdb;
    if (!$id || !storage_ready() || $wpdb->delete(submissions_table(),['id'=>$id],['%d'])===false) wp_die(visitor_text('Could not delete the submission.'));
    wp_safe_redirect(admin_url('tools.php?page=ytf-submissions'));
    exit;
}

function storage_status_label(string $status): string {
    $labels=['pending'=>'Pending','sent'=>'Sent','failed'=>'Failed','disabled'=>'Disabled','skipped'=>'Skipped','rate'=>'Rate limited'];
    return isset($labels[$status])?visitor_text($labels[$status]):$status;
}

<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

/** Reduce formula injection risk when a CSV is opened in spreadsheet software. */
function csv_cell($value): string {
    $value=(string)$value;
    // Treat spreadsheet-significant leading control characters and formulas as text.
    if (preg_match('/^(?:[\x00-\x1f\x7f]|[\s\p{Z}\x{FEFF}]*[=+@\-＝＋＠－])/u',$value)) return "'".$value;
    return $value;
}
function write_submissions_csv($stream, iterable $rows): void {
    if (fwrite($stream,"\xEF\xBB\xBF")===false ||
        fputcsv($stream,['ID','Form','Received (UTC)','Expires (UTC)','Notification','Confirmation','Submission'],',','"','')===false) {
        throw new \RuntimeException('CSV write failed');
    }
    foreach ($rows as $row) {
        $cells=[];
        foreach (['id','form_label','created_at','expires_at','mail_status','confirmation_status','body'] as $key) $cells[]=csv_cell($row[$key]??'');
        if (fputcsv($stream,$cells,',','"','')===false) throw new \RuntimeException('CSV write failed');
    }
}
function export_rows(): iterable {
    global $wpdb;
    if (!storage_ready()) {
        if ($wpdb->last_error) throw new \RuntimeException('CSV database read failed');
        return;
    }
    $table=submissions_table();
    $max=(int)$wpdb->get_var("SELECT MAX(id) FROM $table");
    if ($wpdb->last_error) throw new \RuntimeException('CSV database read failed');
    $last=0;
    while ($last<$max) {
        $rows=$wpdb->get_results($wpdb->prepare("SELECT id, form_label, created_at, expires_at, mail_status, confirmation_status, body FROM $table WHERE id > %d AND id <= %d AND expires_at > %s ORDER BY id ASC LIMIT 100",$last,$max,gmdate('Y-m-d H:i:s')),ARRAY_A);
        if (!is_array($rows) || $wpdb->last_error) throw new \RuntimeException('CSV database read failed');
        if (!$rows) break;
        foreach ($rows as $row) { $last=(int)$row['id']; yield $row; }
    }
}
function export_submissions_action(): void {
    if (!current_user_can('manage_options') || ($_SERVER['REQUEST_METHOD']??'')!=='POST') wp_die(visitor_text('Not allowed.'),'',['response'=>403]);
    check_admin_referer('ytf_export_submissions');
    // Build before sending headers, so database failures cannot look like successful exports.
    $stream=fopen('php://temp/maxmemory:2097152','w+b');
    if (!$stream) wp_die(visitor_text('Could not prepare the CSV export.'));
    $old=$GLOBALS['wpdb']->suppress_errors(true);
    try {
        write_submissions_csv($stream,export_rows());
        rewind($stream);
    } catch (\Throwable $e) {
        fclose($stream);
        wp_die(visitor_text('Could not export submissions. Check the database or server storage.'), '', ['response'=>500]);
    } finally { $GLOBALS['wpdb']->suppress_errors($old); }
    nocache_headers();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="yt-forms-submissions-'.gmdate('Y-m-d').'.csv"');
    header('X-Content-Type-Options: nosniff');
    fpassthru($stream);
    fclose($stream);
    exit;
}

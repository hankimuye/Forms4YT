<?php
namespace YTForms;
if (!defined('ABSPATH')) exit;

const UPLOAD_MAX_FILES=3;
const UPLOAD_TOTAL_BYTES=5*1024*1024;
const UPLOAD_PROFILES=[
    'pdf'=>['pdf'=>'application/pdf'],
    'images'=>['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'],
    'documents_images'=>['pdf'=>'application/pdf','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png'],
];

function valid_upload_settings(array $field): bool {
    return is_string($field['upload_profile']??null) && isset(UPLOAD_PROFILES[$field['upload_profile']])
        && in_array($field['upload_mb']??null,[1,2,5],true);
}
function upload_available(): bool {
    return function_exists('finfo_open') && function_exists('finfo_file') && private_upload_root()!==null;
}
/** Refuse a system temp directory within known public roots. */
function private_upload_root(): ?string {
    $root=realpath(sys_get_temp_dir());
    if ($root===false || !is_dir($root) || !is_writable($root)) return null;
    foreach ([ABSPATH,$_SERVER['DOCUMENT_ROOT']??''] as $candidate) {
        if (!is_string($candidate) || $candidate==='') continue;
        $public=realpath($candidate);
        if ($public!==false && ($root===$public || strpos($root,rtrim($public,DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)===0)) return null;
    }
    return $root;
}
/** Validate contents independently of browser-supplied filename/MIME/size. */
function inspect_upload(array $file,array $field): ?array {
    if (!valid_upload_settings($field) || ($file['error']??null)!==UPLOAD_ERR_OK || !is_string($file['tmp_name']??null)
        || !is_string($file['name']??null) || strlen($file['name'])>255 || !is_uploaded_file($file['tmp_name'])) return null;
    $name=$file['name'];
    if ($name==='' || preg_match('/[\x00-\x1f\x7f\\\\\/]/',$name)) return null;
    $ext=strtolower((string)pathinfo($name,PATHINFO_EXTENSION));
    $mime=UPLOAD_PROFILES[$field['upload_profile']][$ext]??null;
    $size=@filesize($file['tmp_name']);
    if (!$mime || !is_int($size) || $size<1 || $size>$field['upload_mb']*1024*1024 || $size>UPLOAD_TOTAL_BYTES
        || !is_int($file['size']??null) || $file['size']!==$size || !function_exists('finfo_open')) return null;
    $info=@finfo_open(FILEINFO_MIME_TYPE);
    if (!$info) return null;
    $actual=@finfo_file($info,$file['tmp_name']);
    unset($info); // PHP 7.4 resources and PHP 8.x objects are released automatically.
    if ($actual!==$mime) return null;
    if ($mime==='image/jpeg' || $mime==='image/png') {
        $image=@getimagesize($file['tmp_name']);
        if (!$image || ($image['mime']??'')!==$mime) return null;
    } elseif (@file_get_contents($file['tmp_name'],false,null,0,5)!=='%PDF-') return null;
    // Use a single safe extension and a bounded ASCII basename, never a path from the visitor.
    $stem=preg_replace('/[^a-zA-Z0-9_-]+/','-',pathinfo($name,PATHINFO_FILENAME));
    $stem=trim(substr($stem??'',0,100),'-_') ?: 'attachment';
    $safe=$field['id'].'-'.$stem.'.'.$ext;
    return ['tmp'=>$file['tmp_name'],'name'=>$safe,'size'=>$size,'description'=>$safe.' ('.sprintf(site_locale_messages(['%d bytes'])['%d bytes'],$size).')'];
}

/** Parse the PHP multipart structure; only known file fields are allowed. */
function parse_uploads(array $config,array $files): ?array {
    if (!$files) return [];
    if (array_keys($files)!==['ytf_files'] || !is_array($files['ytf_files'])) return null;
    $raw=$files['ytf_files']; $fields=array_column($config['fields'],null,'id');
    $keys=['name','tmp_name','error','size','type'];
    foreach ($keys as $key) if (!is_array($raw[$key]??null)) return null;
    $ids=array_keys($raw['name']);
    if (count($ids)>UPLOAD_MAX_FILES) return null;
    foreach ($keys as $key) if (array_diff($ids,array_keys($raw[$key])) || array_diff(array_keys($raw[$key]),$ids)) return null;
    $result=[];$total=0;
    foreach ($ids as $id) {
        if (!is_string($id) || ($fields[$id]['type']??'')!=='file') return null;
        $file=[];
        foreach ($keys as $key) $file[$key]=$raw[$key][$id];
        if (!is_string($file['name']) || !is_string($file['tmp_name']) || !is_string($file['type']) || !is_int($file['error']) || !is_int($file['size'])) return null;
        if ($file['error']===UPLOAD_ERR_NO_FILE) {
            if ($file['name']!=='' || $file['tmp_name']!=='' || $file['size']!==0) return null;
            continue;
        }
        try { $valid=inspect_upload($file,$fields[$id]); } catch (\Throwable $e) { return null; }
        if (!$valid || ($total+=$valid['size'])>UPLOAD_TOTAL_BYTES) return null;
        $result[$id]=$valid;
    }
    return $result;
}
function cleanup_uploads(string $directory,array $paths): void {
    foreach ($paths as $path) if (is_file($path)) @unlink($path);
    if ($directory!=='') @rmdir($directory);
}
/** Stage uploads in a unique private directory only for the synchronous mail call. */
function stage_uploads(array $uploads): ?array {
    if (!$uploads) return ['directory'=>'','paths'=>[]];
    $root=private_upload_root();
    if ($root===null) return null;
    $dir=$root.DIRECTORY_SEPARATOR.'ytf-'.bin2hex(random_bytes(16));
    if (!@mkdir($dir,0700)) return null;
    $paths=[];
    try {
        foreach ($uploads as $file) {
            $path=$dir.DIRECTORY_SEPARATOR.$file['name'];
            if (!@move_uploaded_file($file['tmp'],$path)) { cleanup_uploads($dir,$paths); return null; }
            $paths[]=$path;
            if (!@chmod($path,0600)) { cleanup_uploads($dir,$paths); return null; }
        }
        return ['directory'=>$dir,'paths'=>$paths];
    } catch (\Throwable $e) { cleanup_uploads($dir,$paths); return null; }
}

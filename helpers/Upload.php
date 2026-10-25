<?php
final class Upload {
    public static function save(array $file,string $directory,bool $imageOnly=false): ?string {
        if (($file['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return null;
        if (($file['error']??-1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']??'') || ($file['size']??0)>5*1024*1024) throw new RuntimeException('ไฟล์อัปโหลดไม่ถูกต้องหรือมีขนาดเกิน 5 MB');
        $types=['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif'];
        if (!$imageOnly) $types['application/pdf']='pdf';
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset($types[$mime])) throw new RuntimeException($imageOnly?'รองรับรูป JPG, PNG, GIF เท่านั้น':'รองรับ PDF, JPG, PNG, GIF เท่านั้น');
        if (str_starts_with($mime,'image/')) {
            $size=getimagesize($file['tmp_name']);
            if (!$size || $size[0]>10000 || $size[1]>10000) throw new RuntimeException('ขนาดรูปภาพไม่ถูกต้อง');
        }
        if (!is_dir($directory) && !mkdir($directory,0755,true)) throw new RuntimeException('ไม่สามารถสร้างโฟลเดอร์อัปโหลด');
        $filename=bin2hex(random_bytes(16)).'.'.$types[$mime];
        if (!move_uploaded_file($file['tmp_name'],rtrim($directory,'/\\').DIRECTORY_SEPARATOR.$filename)) throw new RuntimeException('ไม่สามารถบันทึกไฟล์อัปโหลด');
        return $filename;
    }
}
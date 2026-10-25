<?php
final class SystemLog {
    public static function path(): string {return __DIR__.'/../storage/app.log';}
    public static function recent(int $limit=500): array {
        if(!is_readable(self::path())) return [];
        $file=new SplFileObject(self::path(),'r');
        $file->seek(PHP_INT_MAX);$last=$file->key();$file->seek(max(0,$last-$limit));
        $lines=[];while(!$file->eof()) {$line=trim($file->fgets());if($line!=='') $lines[]=$line;}
        return array_reverse(array_slice($lines,-$limit));
    }
}
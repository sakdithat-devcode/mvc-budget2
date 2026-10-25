<?php
final class Request {
    public static function isJson(): bool {
        return !empty($_POST['ajax']) || !empty($_GET['ajax']) || str_contains($_SERVER['HTTP_ACCEPT']??'','application/json') || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='xmlhttprequest' || str_contains($_SERVER['SCRIPT_NAME']??'','/actions/api/') || str_contains($_SERVER['SCRIPT_NAME']??'','/actions/notifications/');
    }
    public static function basePath(): string {
        $script=str_replace('\\','/',$_SERVER['SCRIPT_NAME']??'');
        foreach (['/actions/','/views/','/auth/'] as $segment) {
            $pos=strpos($script,$segment); if ($pos!==false) return substr($script,0,$pos);
        }
        return rtrim(str_replace('\\','/',dirname($script)),'/.');
    }
    public static function fail(int $status,string $message): never {
        http_response_code($status);
        if (self::isJson()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success'=>false,'status'=>'error','message'=>$message],JSON_UNESCAPED_UNICODE);
        } else echo htmlspecialchars($message,ENT_QUOTES,'UTF-8');
        exit;
    }
    public static function back(string $fallback): string {
        $ref=$_SERVER['HTTP_REFERER']??''; $parts=parse_url($ref);
        if (!$parts || preg_match('/[\r\n]/',$ref)) return $fallback;
        if (isset($parts['host']) && strcasecmp($parts['host'],parse_url('http://'.($_SERVER['HTTP_HOST']??''),PHP_URL_HOST)??'')!==0) return $fallback;
        $path=$parts['path']??''; $base=self::basePath();
        if (!str_starts_with($path,$base.'/views/') || str_starts_with($path,'//')) return $fallback;
        return $path.(isset($parts['query'])?'?'.$parts['query']:'');
    }
}
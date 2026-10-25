param([string]$BaseUrl='http://127.0.0.1:8097')
$ErrorActionPreference='Stop'
$script:passed=0
function Check([bool]$ok,[string]$label) {if(-not $ok){throw ('FAIL: '+$label)};$script:passed++;Write-Output ('PASS: '+$label)}
function Get-Response([string]$url,$session,[string]$method='GET',$body=$null,$headers=@{}) {
 try {return Invoke-WebRequest -Uri ($BaseUrl+$url) -WebSession $session -Method $method -Body $body -Headers $headers -UseBasicParsing}
 catch {if($_.Exception.Response){return [pscustomobject]@{StatusCode=[int]$_.Exception.Response.StatusCode;Content=''}};throw}
}
$routes=@{
 admin=@('/views/admin/index_admin.php','/views/admin/users.php','/views/admin/settings.php','/views/admin/logs.php','/views/shared/error_log.php')
 director=@('/views/director/index_director.php','/views/director/drill_down.php?category_id=1','/views/director/audit.php','/views/director/audit_log.php')
 plan=@('/views/plan/manage_actual.php','/views/plan/manage_estimated.php','/views/plan/installments.php','/views/plan/cut_budget.php','/views/plan/approve_borrow.php','/views/plan/clear_borrow.php')
 finance=@('/views/finance/loans.php','/views/finance/transfer.php','/views/finance/manage_incomes.php','/views/finance/receipts.php')
 supply=@('/views/supply/purchases.php','/views/supply/borrows_clear.php','/views/supply/purchase_history.php')
}
foreach($role in @('admin','director','plan','finance','supply')) {
 $session=New-Object Microsoft.PowerShell.Commands.WebRequestSession
 $login=Get-Response '/auth/login.php' $session
 Check ($login.StatusCode -eq 200) ('Login form: '+$role)
 $token=[regex]::Match($login.Content,'name="csrf_token" value="([^"]+)"').Groups[1].Value
 Check ($token.Length -eq 64) ('Login CSRF rendered: '+$role)
 $response=Get-Response '/auth/process.php' $session 'POST' @{username=('test_'+$role);password='Test-only-password-2026!';csrf_token=$token}
 Check ($response.StatusCode -eq 200 -and $response.Content -notmatch 'id="loginForm"') ('Authenticated: '+$role)
 foreach($url in ($routes[$role]+@('/views/settings/index_setting.php','/views/shared/projects.php','/views/shared/tracking.php'))) {
  $page=Get-Response $url $session
  Check ($page.StatusCode -eq 200 -and ($url -like '*error_log.php' -or $page.Content -notmatch '(?i)(fatal error|warning:|parse error|ไม่สามารถแสดงข้อมูลได้)')) ($role+' '+$url)
  if ($url -like '*settings/index_setting.php') { Check ($page.Content -match 'name="current_password"') ('Personal settings rendered: '+$role) }
  if($page.StatusCode -eq 200 -and $url -notlike '*error_log.php') {
   $inline=[regex]::Matches($page.Content,'(?is)<script\b(?![^>]*\bsrc=)[^>]*>(.*?)</script>')
   $index=0
   foreach($js in $inline) {
    $scriptPath=Join-Path $PSScriptRoot ('../storage/http-'+$role+'-'+$index+'.js')
    [IO.File]::WriteAllText($scriptPath,$js.Groups[1].Value,[Text.UTF8Encoding]::new($false))
    $result=& 'C:/Program Files/nodejs/node.exe' --check $scriptPath 2>&1
    if($LASTEXITCODE -ne 0) {throw ('Invalid rendered JavaScript '+$url+': '+$result)}
    $index++
   }
  }
  if($url -like '*manage_estimated*') {
   Check ($page.Content -notmatch 'Upload::save\(<\?php') 'Project page contains no malformed code'
   $token=[regex]::Match($page.Content,'name="csrf_token" value="([^"]+)"').Groups[1].Value
   $bad=Get-Response '/actions/plan/delete_project.php?id=1' $session 'GET' $null @{'Accept'='application/json'}
   Check ($bad.StatusCode -eq 405) 'GET cannot delete projects'
   $bad=Get-Response '/actions/plan/add_category.php' $session 'POST' @{name='Unprotected'} @{'Accept'='application/json'}
   Check ($bad.StatusCode -eq 403) 'Missing CSRF rejected'
   $bad=Get-Response '/actions/plan/add_category.php' $session 'POST' @{name='Invalid icon';icon='x" onclick="alert(1)';csrf_token=$token} @{'Accept'='application/json'}
   Check ($bad.StatusCode -eq 422) 'Invalid icon rejected'
   $formMatches=[regex]::Matches($page.Content,'(?is)<form\b[^>]*method="POST"[^>]*>.*?</form>')
   $missingTokens=@($formMatches | Where-Object {$_.Value -notmatch 'name="csrf_token"'})
   Check ($formMatches.Count -gt 0 -and $missingTokens.Count -eq 0) 'Every POST form has CSRF token'
  }
 }
 $api=Get-Response '/actions/api/get_pending_counts.php' $session
 Check ($api.StatusCode -eq 200 -and ($api.Content|ConvertFrom-Json).status -eq 'success') ('Pending API: '+$role)
 if($role -ne 'admin') {Check ((Get-Response '/views/admin/users.php' $session).StatusCode -eq 403) ('Admin access denied: '+$role)}
 if($role -eq 'admin') {
  $page=Get-Response '/views/admin/users.php' $session
  $token=[regex]::Match($page.Content,'name="csrf_token" value="([^"]+)"').Groups[1].Value
  $bad=Get-Response '/actions/admin/save_user.php' $session 'POST' @{action='add';username='bad';password='';role='admin';status='active';csrf_token=$token}
  Check ($bad.StatusCode -eq 200 -and $bad.Content -match '12') 'Admin form rejects empty password'
  $off=Get-Response '/actions/settings/save_preferences.php' $session 'POST' @{font='sarabun';theme='light';language='th';notif_system='0';csrf_token=$token} @{'Accept'='application/json'}
  Check ($off.StatusCode -eq 200 -and ($off.Content|ConvertFrom-Json).success) 'Save notification preference'
  $offCounts=Get-Response '/actions/api/get_pending_counts.php' $session
  Check (($offCounts.Content|ConvertFrom-Json).counts.unread_notifications -eq 0) 'Disabled notifications suppress live count'
  $on=Get-Response '/actions/settings/save_preferences.php' $session 'POST' @{font='sarabun';theme='light';language='th';notif_system='1';csrf_token=$token} @{'Accept'='application/json'}
  Check ($on.StatusCode -eq 200 -and ($on.Content|ConvertFrom-Json).success) 'Restore notification preference'
 }
}
$guest=New-Object Microsoft.PowerShell.Commands.WebRequestSession
Check ((Get-Response '/actions/api/get_pending_counts.php' $guest).StatusCode -eq 401) 'Anonymous API rejected'
Check ((Get-Response '/actions/notifications/mark_as_read.php' $guest 'POST' @{action='mark_all'}).StatusCode -eq 401) 'Anonymous notification mutation rejected'
Write-Output ("`nHTTP checks passed: "+$script:passed)
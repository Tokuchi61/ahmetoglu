param(
    [ValidateSet('browser','capacity','smoke','normal','stress','spike','soak','breakpoint')]
    [string]$ProfileName='stress',
    [string]$NginxDirectory='C:/laragon/bin/nginx/nginx-1.28.2'
)
$ErrorActionPreference='Stop'
Set-Location (Resolve-Path "$PSScriptRoot/../..")
$root=(Get-Location).Path
$base="$root/storage/framework/audit-run"
foreach($dir in 'temp','logs','cache','views','sessions','app/public','framework/cache/data','framework/views','framework/sessions','bootstrap','nginx'){
    New-Item -Path "$base/$dir" -ItemType Directory -Force | Out-Null
}
$env:APP_ENV='benchmark'
$env:APP_DEBUG='false'
$env:APP_URL='http://127.0.0.1:18761'
$env:LARAVEL_STORAGE_PATH=$base
$env:DB_DATABASE='ahmetoglu_app_benchmark'
$env:DB_HOST='127.0.0.1'
$env:DB_CONNECTION='mysql'
$env:DB_PORT='3306'
$env:DB_URL=''
$env:SESSION_DRIVER='array'
$env:MAIL_MAILER='array'
$env:CACHE_STORE='file'
$env:CACHE_PREFIX='audit_test_'
$env:VIEW_COMPILED_PATH="$base/views"
foreach($key in 'CONFIG','ROUTES','EVENTS','PACKAGES','SERVICES'){[Environment]::SetEnvironmentVariable("APP_${key}_CACHE","storage/framework/audit-run/bootstrap/$key.php",'Process')}
php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if(config("database.connections.mysql.host")!=="127.0.0.1"||!app()->environment("benchmark")||DB::selectOne("select database() as db")->db!=="ahmetoglu_app_benchmark"||!str_ends_with(storage_path(),"audit-run"))exit(1); echo "DB OK";'; if($LASTEXITCODE -ne 0){throw 'Test ortamı doğrulanamadı'};
$ng=$NginxDirectory; $path=$base.Replace('\','/'); $public="$($root.Replace('\','/'))/public"; $env:PHP_FCGI_MAX_REQUESTS='2000'
@"
worker_processes 1;
pid logs/audit.pid;
events { worker_connections 1024; }
http { include "$ng/conf/mime.types"; access_log off; upstream bench { server 127.0.0.1:18762; server 127.0.0.1:18763; server 127.0.0.1:18764; server 127.0.0.1:18765; }
server { listen 127.0.0.1:18761; root "$public";
location = /favicon.ico { try_files `$uri =204; }
location ^~ /build/ { try_files `$uri =404; }
location ^~ /images/ { try_files `$uri =404; }
location ^~ /storage/images/product/ { rewrite ^ /images/home/catalog-sample.webp last; }
location / {
limit_except GET { deny all; }
include "$ng/conf/fastcgi_params";
fastcgi_param SCRIPT_FILENAME "$public/index.php";
fastcgi_param SCRIPT_NAME /index.php;
fastcgi_param APP_ENV benchmark;
fastcgi_param DB_DATABASE ahmetoglu_app_benchmark;
fastcgi_param LARAVEL_STORAGE_PATH "$path";
fastcgi_param APP_DEBUG false;
fastcgi_param MAIL_MAILER array;
add_header X-Audit isolated;
fastcgi_pass bench; } } }
"@ | Set-Content "$base/bench.conf" -Encoding ascii
$children=@()
try {
    foreach($port in 18762..18765){$children+=Start-Process php-cgi.exe -WindowStyle Hidden -PassThru -ArgumentList "-d variables_order=EGPCS -d opcache.enable=1 -b 127.0.0.1:$port"}
$web=Start-Process "$ng/nginx.exe" -ArgumentList "-p $path/ -c bench.conf" -WindowStyle Hidden -PassThru
Start-Sleep -Seconds 2
if ($web.HasExited -or ($children | Where-Object HasExited)) { throw 'Yerel ölçüm sunucusu başlatılamadı.' }
if ($ProfileName -eq 'browser') {
    node tests/Performance/browser.mjs
} else {
    node tests/Performance/load.mjs $ProfileName 2>&1 | Tee-Object -FilePath "$base/latest.log"
}
if ($LASTEXITCODE -ne 0) { throw "Yük ölçümü durduruldu." }
$children|Select-Object Id,CPU,WorkingSet
} finally {
    foreach ($p in $children) {
        if (!$p.HasExited) { $p.Kill() }
    }
    if ($web -and !$web.HasExited) {
        & "$ng/nginx.exe" -p "$path/" -c bench.conf -s quit
    }
}

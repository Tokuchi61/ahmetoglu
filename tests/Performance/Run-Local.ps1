param(
    [ValidateSet('browser','capacity','smoke','normal','stress','spike','soak','breakpoint')]
    [string]$ProfileName='stress',
    [ValidateSet(4,8)]
    [int]$Workers=4,
    [ValidateRange(128,512)]
    [int]$MemoryLimitMB=256,
    [switch]$Baseline,
    [ValidateSet('file','database')]
    [string]$CacheDriver='file',
    [ValidateSet('array','database')]
    [string]$SessionDriver='array',
    [string]$NginxDirectory='C:/laragon/bin/nginx/nginx-1.28.2'
)
$ErrorActionPreference='Stop'
if ($PSVersionTable.PSVersion.Major -lt 7) { throw 'Bu aracı PowerShell 7 (pwsh) ile çalıştırın.' }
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
$env:SESSION_DRIVER=$SessionDriver
$env:MAIL_MAILER='array'
$env:CACHE_STORE=$CacheDriver
$env:CACHE_PREFIX='audit_test_'
$env:VIEW_COMPILED_PATH="$base/views"
foreach($key in 'CONFIG','ROUTES','EVENTS','PACKAGES','SERVICES'){[Environment]::SetEnvironmentVariable("APP_${key}_CACHE","storage/framework/audit-run/bootstrap/$key.php",'Process')}
if (!$Baseline) {
    $profileId=[guid]::NewGuid().ToString('N')
    $env:APP_CONFIG_CACHE="storage/framework/audit-run/bootstrap/config-$profileId.php"
    $env:APP_ROUTES_CACHE="storage/framework/audit-run/bootstrap/routes-$profileId.php"
}
php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if(config("database.connections.mysql.host")!=="127.0.0.1"||!app()->environment("benchmark")||DB::selectOne("select database() as db")->db!=="ahmetoglu_app_benchmark"||!str_ends_with(storage_path(),"audit-run"))exit(1); echo "DB OK";'; if($LASTEXITCODE -ne 0){throw 'Test ortamı doğrulanamadı'};
php artisan migrate --force --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'İzole ölçüm şeması güncellenemedi.' }
php artisan view:cache --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Ölçüm görünümleri derlenemedi.' }
# Yalnızca izole FastCGI süreçlerinde Nginx gönderimi ile PHP başlangıcı arasındaki süreyi ölç.
@'
<?php
$dispatch = (float) ($_SERVER['BENCH_DISPATCH'] ?? 0);
if ($dispatch > 0) {
    header('X-Bench-Wait: '.max(0, round(1000 * ($_SERVER['REQUEST_TIME_FLOAT'] - $dispatch), 2)));
}
'@ | Set-Content "$base/timing.php" -Encoding ascii
$ports=18762..(18761+$Workers)
$servers=($ports | ForEach-Object { "server 127.0.0.1:$_;" }) -join ' '
if (!$Baseline) { $servers="least_conn; $servers" }
$ng=$NginxDirectory; $path=$base.Replace('\','/'); $public="$($root.Replace('\','/'))/public"; $env:PHP_FCGI_MAX_REQUESTS='2000'
@"
worker_processes 1;
pid logs/audit.pid;
events { worker_connections 1024; }
http { include "$ng/conf/mime.types"; access_log off; upstream bench { $servers }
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
fastcgi_param BENCH_DISPATCH `$msec;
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
    if (!$Baseline) {
        php artisan config:cache --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Ayar önbelleği hazırlanamadı.' }
        php artisan route:cache --no-interaction
        if ($LASTEXITCODE -ne 0) { throw 'Rota önbelleği hazırlanamadı.' }
    }
    foreach($port in $ports){$children+=Start-Process php-cgi.exe -WindowStyle Hidden -PassThru -ArgumentList "-d memory_limit=$($MemoryLimitMB)M -d auto_prepend_file=`"$path/timing.php`" -d variables_order=EGPCS -d opcache.enable=1 -b 127.0.0.1:$port"}
$web=Start-Process "$ng/nginx.exe" -ArgumentList "-p $path/ -c bench.conf" -WindowStyle Hidden -PassThru
Start-Sleep -Seconds 2
if ($web.HasExited -or ($children | Where-Object HasExited)) { throw 'Yerel ölçüm sunucusu başlatılamadı.' }
foreach($warmPath in '/','/urunler','/urun/item-1','/urunler/grup-1','/urunler?q=Kablo','/urunler?sort=az&per_page=24','/urunler?page=3','/sayfa/sayfa-1','/iletisim','/kataloglar','/referanslar') {
    $warm=Invoke-WebRequest -Uri ("http://127.0.0.1:18761"+$warmPath) -UseBasicParsing -TimeoutSec 30
    if ($warm.StatusCode -ne 200 -or $warm.Headers['X-Audit'] -ne 'isolated') { throw "Ölçüm hazırlığı başarısız: $warmPath" }
}
Write-Output "Sürücüler: cache=$CacheDriver session=$SessionDriver. Veri ve görseller değiştirilmedi."
if ($ProfileName -eq 'browser') {
    node tests/Performance/browser.mjs
} else {
    node tests/Performance/load.mjs $ProfileName 2>&1 | Tee-Object -FilePath "$base/latest.log"
}
if ($LASTEXITCODE -ne 0) { throw "Yük ölçümü durduruldu." }
$children | ForEach-Object { $_.Refresh() }
$children | Select-Object Id,CPU,WorkingSet64,PeakWorkingSet64,PrivateMemorySize64 | Format-Table -AutoSize
$peak=($children | Measure-Object PeakWorkingSet64 -Maximum).Maximum
$private=($children | Measure-Object PrivateMemorySize64 -Sum).Sum
Write-Output ("Bellek (MiB) · süreç sınırı {0} · en yüksek çalışma kümesi {1:N1} · son toplam özel bellek {2:N1}" -f $MemoryLimitMB,($peak/1MB),($private/1MB))
} finally {
    foreach ($p in $children) {
        if (!$p.HasExited) { $p.Kill() }
    }
    if ($web -and !$web.HasExited) {
        & "$ng/nginx.exe" -p "$path/" -c bench.conf -s quit
    }
    if (!$Baseline) {
        php artisan route:clear --no-interaction
        php artisan config:clear --no-interaction
    }
}

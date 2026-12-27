<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

class SendDatabaseBackup extends Command
{
    protected $signature = 'ads:backup {--check}';
    protected $description = 'Verify and send a MySQL snapshot to the Telegram admin';
    private string $stage = 'initialization';

    private function ensure(bool $ok): void
    {
        if (!$ok) throw new \RuntimeException($this->stage);
    }

    public function handle(): int
    {
        $mask = umask(0077);
        $url = $admin = $tmp = null;
        $send = !$this->option('check');
        try {
            $this->stage = 'private backup directory (HOME)';
            $home = getenv('HOME');
            $this->ensure($home && is_dir($home));
            $dir = $home.'/.ads-backup-'.substr(hash('sha256', base_path()), 0, 12);
            $this->ensure(!is_link($dir) && (is_dir($dir) || mkdir($dir, 0700)) && chmod($dir, 0700));
            $lock = fopen($dir.'/run.lock', 'c');
            $this->ensure((bool)$lock);
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                $this->error('Another backup is running.');
                return 1;
            }
            $this->stage = 'Telegram admin ID or token';
            $id = (string) config('services.telegram.admin_id');
            $token = (string) config('services.telegram.bot_token');
            $this->ensure((bool)preg_match('/^[1-9][0-9]+$/D', $id) && (bool)preg_match('/^[0-9]+:[a-zA-Z0-9_-]+$/D', $token));
            $admin = $id;
            $url = "https://api.telegram.org/bot{$token}/";
            $this->stage = 'PHP zip extension';
            $this->ensure(class_exists(ZipArchive::class));
            $this->stage = 'temporary directory';
            $tmp = $dir.'/work';
            $this->ensure(!is_link($tmp) && (is_dir($tmp) || mkdir($tmp,0700)));
            $this->clean($tmp);
            $this->stage = 'database connection';
            $db = DB::connection();
            $pdo = $db->getPdo();
            $driver = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $this->info("Database: $driver");
            $this->stage = 'expected MySQL connection';
            $this->ensure($driver === 'mysql');
            $name = 'database.sql';
            $file = "$tmp/$name";
            $archive = "$tmp/backup.zip";
            $this->dumpMysql($db->getConfig(), $file, $tmp);
            $this->stage = 'empty database dump';
            clearstatcache();
            $this->ensure(is_file($file) && filesize($file)>0);
            $this->stage = 'ZIP compression';
            $zip = new ZipArchive();
            $this->ensure($zip->open($archive,ZipArchive::CREATE|ZipArchive::EXCL) === true);
            $this->ensure($zip->addFile($file,$name) && $zip->close());
            $this->stage = 'ZIP integrity check';
            $this->ensure($zip->open($archive) === true);
            $in = $zip->getStream($name);
            $ctx = hash_init('sha256');
            $this->ensure(hash_update_stream($ctx,$in) === filesize($file) && hash_final($ctx) === hash_file('sha256',$file));
            fclose($in);
            $zip->close();
            unlink($file);
            $size = filesize($archive);
            $this->info("Verified ZIP: $size bytes");
            $this->stage = 'archive exceeds 49 MB; Telegram upload skipped';
            $this->ensure($size <= 49000000);
            if (!$send) {
                $this->info("CHECK OK. No upload. Admin ID: $admin");
                return 0;
            }
            $this->stage = 'Telegram delivery';
            $date = now('Asia/Tehran')->format('Y-m-d_H-i-s');
            $stream = fopen($archive,'rb');
            $response = Http::withoutRedirecting()->connectTimeout(15)->timeout(240)
                ->attach('document',$stream,"ads-$date.zip")
                ->post($url.'sendDocument',['chat_id'=>$admin,'caption'=>"📦 بکاپ دیتابیس ادز با ما\n$date | تهران"]);
            $this->ensure($response->successful() && $response->json('ok') === true
                && (string)$response->json('result.chat.id') === $admin && $response->json('result.document.file_id'));
            $this->info('Telegram delivery confirmed: '.$date);
            return 0;
        } catch (Throwable $e) {
            $msg = 'Ads backup failed: '.$this->stage;
            $this->error($msg);
            if ($send && $url && $admin) {
                try {
                    Http::withoutRedirecting()->timeout(15)->post($url.'sendMessage',['chat_id'=>$admin,'text'=>$msg]);
                } catch (Throwable) {}
            }
            return 1;
        } finally {
            if (isset($stream) && is_resource($stream)) fclose($stream);
            unset($zip);
            if ($tmp && is_dir($tmp) && !is_link($tmp)) $this->clean($tmp);
            umask($mask);
        }
    }

    private function clean(string $dir): void
    {
        foreach (['database.sql','backup.zip','client.cnf'] as $name) {
            if (is_file("$dir/$name")) unlink("$dir/$name");
        }
    }

    private function dumpMysql(array $cfg,string $file,string $dir): void
    {
        $this->stage = 'mysqldump or mariadb-dump / proc_open';
        $finder = new ExecutableFinder();
        $bin = $finder->find('mysqldump') ?: $finder->find('mariadb-dump');
        $this->ensure($bin && function_exists('proc_open'));
        $this->stage = 'MySQL dump: check permissions and client options';
        $cnf = "$dir/client.cnf";
        $opts = ['user'=>$cfg['username'],'password'=>$cfg['password'],'host'=>$cfg['host'],'port'=>$cfg['port']??3306];
        if (!empty($cfg['unix_socket'])) $opts['socket']=$cfg['unix_socket'];
        $text="[client]\n";
        foreach ($opts as $k=>$v) $text.=$k.'="'.addcslashes((string)$v,"\\\"\n\r\t")."\"\n";
        $this->ensure(file_put_contents($cnf,$text) === strlen($text));
        $args=[$bin,"--defaults-file=$cnf",'--single-transaction','--quick','--skip-lock-tables','--no-tablespaces','--hex-blob','--default-character-set=utf8mb4',"--result-file=$file",'--',$cfg['database']];
        $process=new Process($args);
        $process->setTimeout(900);
        $process->disableOutput();
        $process->run();
        $this->ensure($process->isSuccessful());
        unlink($cnf);
    }
}

<?php
/**
 * created by 罗林欣
 * 2021-07-30
 */


namespace app\admin\command;


use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;
use think\db\exception\BindParamException;
use think\Exception;
use think\exception\PDOException;
use think\view\driver\Think;

class Migration extends Command
{


    protected $sqlDir = 'migration';
    protected $lockDir = 'migration_lock';


    protected function configure()
    {
        $this
            ->setName('migration')
            ->addOption('release', 'r', Option::VALUE_OPTIONAL, 'release(folder) name, scan all sql if it\'s empty', null)
            ->addOption('extension', 'e', Option::VALUE_OPTIONAL, 'sql file extension, default is ".sql"', '.sql')
            ->addOption('force', 'f', Option::VALUE_OPTIONAL, 'force override', null)
            ->addOption('ignore-error', 'i', Option::VALUE_OPTIONAL, 'ignore sql error and continue to execute next sql', null)
            ->addOption('display-sql', 'd', Option::VALUE_OPTIONAL, 'display the SQL to be executed', null)
            ->setDescription('Migration manager');
    }

    protected function execute(Input $input, Output $output)
    {
        $this->input = $input;
        //版本
        $release = $input->getOption('release') ?: '';
        // sql文件后缀
        $ext = $input->getOption('extension') ?: '.sql';

        $path = ROOT_PATH . $this->sqlDir;
        if (!is_dir($path) && !mkdir($path, 0777, true)){
            throw new Exception("migration root path not exists and created failed");
        }

        $sqlFiles = [];
        if ($release) {
            $release = 'r' . ltrim($release, 'r');
            if (!is_dir($path . DS . $release)) {
                throw new Exception("folder '{$path}{$release}' not exists");
            }
            searchDir($path . DS .$release, $sqlFiles, '', $ext);
        }else{
            searchDir($path, $sqlFiles, '', $ext);
        }
        $this->parseSqlFiles($sqlFiles);
    }

    /**
     * 根据扫描目录得到的sql文件进行解析并执行
     * @param $sqlFiles
     * @throws Exception
     */
    private function parseSqlFiles($sqlFiles){
        if (!$sqlFiles) {
            throw new Exception("sql folder is empty");
        }
        foreach ($sqlFiles as $sqlFile) {
            // 检查是否可执行（强制模式会返回true）
            if (!$this->checkExecutable($sqlFile)) {
                continue;
            }
            if (!is_readable($sqlFile)){
                throw new Exception("sql file '{$sqlFile}' is not readable");
            }
            $lock_file = $this->getLockFilePath($sqlFile);
            // 执行前存在锁文件，则sql执行失败后不删除此文件
            $has_lock_file = is_file($lock_file);

            // 为字符串时，可能是生成目录失败或者创建文件失败
            $generate = $this->generateLockFile($lock_file);
            if ($generate !== true && is_string($generate)){
                throw new Exception($generate);
            }
            $isForce = $has_lock_file ? '强制' : '';
            try{
                $this->doSql($sqlFile);
            }catch (Exception $e){
                echo "sql文件'{$sqlFile}' 执行失败！ \r\n";
                if (!$has_lock_file){
                    @unlink($lock_file);
                }
                if ($this->input->getOption('ignore-error')){
                    echo "失败原因：{$e->getMessage()} \r\n";
                    continue;
                }
                throw new Exception($e->getMessage());
            }
            echo "sql文件'{$sqlFile}' {$isForce}执行成功 \r\n";
        }
    }

    /**
     * 根据sqlFile获取对应锁文件地址
     * @param $sqlFile
     * @return string
     */
    private function getLockFilePath($sqlFile): string
    {
        $lock_path = ROOT_PATH . $this->lockDir;
        $dir = dirname($sqlFile);
        $dir = substr($dir, strrpos($dir, DS));
        $basename = basename($sqlFile);
        return $lock_path . $dir . DS . $basename . '.lock';
    }

    /**
     * 是否存在该sql文件对应的锁文件
     * @param $sqlFile
     * @return bool
     */
    private function hasLockFile($sqlFile): bool
    {
        return is_file($this->getLockFilePath($sqlFile));
    }

    /**
     * 检查该sql文件是否可执行
     * @param $sqlFile
     * @return bool
     */
    private function checkExecutable($sqlFile): bool
    {
        return !$this->hasLockFile($sqlFile) || $this->input->getOption('force');
    }

    /**
     * 生成锁文件
     * @param $lockFile
     * @return bool|string
     */
    private function generateLockFile($lockFile)
    {
        if (is_file($lockFile)){
            return true;
        }
        $dirname = dirname($lockFile);
        if (!is_dir($dirname) && !mkdir($dirname, 0777, true)){
            return "create lock file path {$dirname} failed";
        }
        if (!touch($lockFile)){
            return "create lock file {$lockFile} failed";
        }
        return true;
    }

    /**
     * 执行sql文件里面的sql语句
     * @param $sqlFile
     * @throws Exception
     */
    private function doSql($sqlFile){
        $sqls = explode(';', file_get_contents($sqlFile));
        $display = $this->input->getOption('display-sql');
        foreach ($sqls as $sql){
            $sql = trim($sql);
            if (!$sql){
                continue;
            }
            $display && (print_r("\r\n待执行sql：{$sql}\r\n"));
            try {
                db('admin')->execute($sql);
            } catch (BindParamException | PDOException $e) {
                throw new Exception($e->getMessage());
            }
            $display && (print_r("sql执行成功！\r\n"));;
        }
    }
}
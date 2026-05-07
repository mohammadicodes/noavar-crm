<?php
namespace Utils;

class CronJobs
{
    public function forceFilePutContents($filepath, $message)
    {
        $filepath = str_replace('|','-',$filepath);
        try {
            $isInFolder = preg_match("/^(.*)\/([^\/]+)$/", $filepath, $filepathMatches);
            if ($isInFolder) {
                $folderName = $filepathMatches[1];
                $fileName = $filepathMatches[2];
                if (!is_dir($folderName)) {
                    mkdir($folderName, 0777, true);
                }
            }
            return file_put_contents($filepath, $message);
        } catch (\Exception $e) {
            return "ERR: error writing '$message' to '$filepath', " . $e->getMessage();
        }
    }
    
    public function getCronjobsTasksListDir() {
        return $_SERVER["DOCUMENT_ROOT"] . "/storage/tasks/cronjobs/list/";
    }

    public function createTaskWithURL($name, $url, $priority = "low", $allowed_runnig_hour_start = 0, $allowed_runnig_hour_end = 23, $cronfile_name_key_at_the_end = "", $cronjob_additional_Path = "")
    {
        // $priority = low, medium, high, instant
        $cronjobsTasksListDir = $this->getCronjobsTasksListDir();
        
        $cronjobPath = $cronjobsTasksListDir . $cronjob_additional_Path;
        // for example: "/alisol_plugins/cronjobs/core/"
        // or
        // for example: "/alisol_plugins/cronjobs/core/sendsmslist_paused/(ads_sms_send_id-2-)/"

        $microtime_for_preventing_duplicate_filenames = floor(microtime("now") * 10000);
        // for example: 16357840916235

        $currentdate = date("YmdHis");
        // for example: 20211101195609

        $currentTime = $currentdate . $microtime_for_preventing_duplicate_filenames;
        // for example: "2021110119560916357840916235"

        // $name = strtolower($name); // kavenegar, telegram, custom
        $tasksWithSameNameCount = count(glob($cronjobPath . "/job-" . $currentTime . "*")); // اگر دو تا تسک با یه تایم‌استمپ بودن، عدد آخرشو متفاوت کن

        $allowed_running_hour_range = "(running_hour_range-" . $allowed_runnig_hour_start . "-" . $allowed_runnig_hour_end . "-)";
        // for example: "(running_hour_range-0-23-)"

        $cron_file_full_path =
            $cronjobPath .
            "job-" .
            $currentTime .
            "-" .
            $name .
            "-" .
            $priority .
            "-" .
            $tasksWithSameNameCount .
            $allowed_running_hour_range .
            $cronfile_name_key_at_the_end .
            ".txt";
        // for example: "/home/noavar/webapps/noavar/alisol_plugins/cronjobs/core/job-2021110119560916357840916235-kavenegar-low-0(running_hour_range-0-23-).txt"

        return $this->forceFilePutContents($cron_file_full_path, $url);
    }
}
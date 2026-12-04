<?php

namespace XoopsModules\Tad_uploader;

use XoopsModules\Tadtools\Utility;

/*
Update Class Definition

You may not change or alter any portion of this comment or credits of
supporting developers from this source code or any supporting source code
which is considered copyrighted (c) material of the original comment or credit
authors.

This program is distributed in the hope that it will be useful, but
WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 */

/**
 * @license      http://www.fsf.org/copyleft/gpl.html GNU public license
 * @copyright    https://xoops.org 2001-2017 &copy; XOOPS Project
 * @author       Mamba <mambax7@gmail.com>
 */

/**
 * Class Update
 */
class Update
    {

    //新增檔案欄位
    public static function chk_fc_tag()
    {
        global $xoopsDB;
        $sql = 'SELECT count(`tag`) FROM ' . $xoopsDB->prefix('tad_uploader_files_center');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return true;
        }

        return false;
    }

    public static function go_fc_tag()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_uploader_files_center') . "
        ADD `upload_date` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' COMMENT '上傳時間',
        ADD `uid` MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0 COMMENT '上傳者',
        ADD `tag` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '註記'
        ";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());
    }

    //刪除錯誤的重複欄位及樣板檔
    public static function chk_tad_uploader_block()
    {
        global $xoopsDB;
        //die(var_export($xoopsConfig));
        require XOOPS_ROOT_PATH . '/modules/tad_uploader/xoops_version.php';

        //先找出該有的區塊以及對應樣板
        foreach ($modversion['blocks'] as $i => $block) {
            $show_func = $block['show_func'];
            $tpl_file_arr[$show_func] = $block['template'];
            $tpl_desc_arr[$show_func] = $block['description'];
        }

        //找出目前所有的樣板檔
        $sql = 'SELECT bid,name,visible,show_func,template FROM `' . $xoopsDB->prefix('newblocks') . '`  WHERE `dirname` = "tad_uploader" ORDER BY `func_num`';
        $result = $xoopsDB->query($sql);
        while (list($bid, $name, $visible, $show_func, $template) = $xoopsDB->fetchRow($result)) {
            //假如現有的區塊和樣板對不上就刪掉
            if ($template != $tpl_file_arr[$show_func]) {
                $sql = 'delete from ' . $xoopsDB->prefix('newblocks') . " where bid='{$bid}'";
                $xoopsDB->queryF($sql);

                //連同樣板以及樣板實體檔案也要刪掉
                $sql = 'delete from ' . $xoopsDB->prefix('tplfile') . ' as a
                left join ' . $xoopsDB->prefix('tplsource') . "  as b on a.tpl_id=b.tpl_id
                where a.tpl_refid='$bid' and a.tpl_module='tad_uploader' and a.tpl_type='block'";
                $xoopsDB->queryF($sql);
            } else {
                $sql = 'update ' . $xoopsDB->prefix('tplfile') . "
                set tpl_file='{$template}' , tpl_desc='{$tpl_desc_arr[$show_func]}'
                where tpl_refid='{$bid}'";
                $xoopsDB->queryF($sql);
            }
        }
    }

    //檢查是否需要更新
    public static function chk_chk1()
    {
        global $xoopsDB;
        $sql = 'select count(*) from ' . $xoopsDB->prefix('tad_uploader_dl_log');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return true;
        }

        return false;
    }

    //執行更新到 1.2
    public static function go_update1()
    {
        global $xoopsDB;
        $sql = 'CREATE TABLE IF NOT EXISTS ' . $xoopsDB->prefix('tad_uploader_dl_log') . ' (
        `log_sn` smallint(5) unsigned NOT NULL auto_increment,
        `uid` smallint(5) unsigned NOT NULL,
        `dl_time` datetime NOT NULL,
        `from_ip` varchar(45) NOT NULL,
        `cfsn` smallint(5) unsigned NOT NULL,
        PRIMARY KEY  (`log_sn`)
        )';
        $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        return true;
    }

    //新增連結欄位
    public static function chk_chk2()
    {
        global $xoopsDB;
        $sql = 'select count(`file_url`) from ' . $xoopsDB->prefix('tad_uploader_file');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return false;
        }

        return true;
    }

    public static function go_update2()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_uploader_file') . " ADD `file_url` varchar(255) NOT NULL  default '' after `up_date`";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }

    //新增排序欄位
    public static function chk_chk3()
    {
        global $xoopsDB;
        $sql = 'select count(`cf_sort`) from ' . $xoopsDB->prefix('tad_uploader_file');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return false;
        }

        return true;
    }

    public static function go_update3()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_uploader_file') . " ADD `cf_sort` smallint(5) unsigned NOT NULL default '0'";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }

    public static function chk_chk4()
    {
        if (is_dir(XOOPS_ROOT_PATH . '/uploads/tad_uploader_batch')) {
            return true;
        }

        return false;
    }

    public static function go_update4()
    {
        global $xoopsDB;
        $dir = XOOPS_ROOT_PATH . '/uploads/tad_uploader';
        Utility::mk_dir($dir . '_batch');

        $sql = 'select cfsn,uid,cf_name from ' . $xoopsDB->prefix('tad_uploader_file') . " where file_url=''";
        $result = $xoopsDB->query($sql) or die($sql);

        while (list($cfsn, $uid, $cf_name) = $xoopsDB->fetchRow($result)) {
            //搬移影片檔
            if (!is_dir($dir . "/user_{$uid}")) {
                Utility::mk_dir($dir . "/user_{$uid}");
            }
            Utility::rename_win("{$dir}/{$cfsn}_{$cf_name}", "{$dir}/user_{$uid}/{$cfsn}_{$cf_name}");
        }

        return true;
    }

    //檢查是否有不目錄的檔案
    public static function chk_chk5()
    {
        global $xoopsDB;
        $sql = 'select count(*) from ' . $xoopsDB->prefix('tad_uploader_file') . ' where cat_sn=0';
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return false;
        }

        return true;
    }

    public static function go_update5()
    {
        global $xoopsDB, $xoopsUser;
        $uid = $xoopsUser->uid();
        $sql = 'insert into ' . $xoopsDB->prefix('tad_uploader') . " (`cat_title`, `cat_desc`, `cat_enable`, `uid`, `of_cat_sn`, `cat_share`, `cat_sort`, `cat_count`) VALUES ('" . _MD_TADUP_ROOT . "' , '' , '1' , '$uid' , 0 , 1 , 0 , 0)";
        $xoopsDB->queryF($sql);
        $cat_sn = $xoopsDB->getInsertId();

        $sql = 'update ' . $xoopsDB->prefix('tad_uploader_file') . " set `cat_sn`='$cat_sn' where `cat_sn`= 0 ";
        $xoopsDB->queryF($sql);

        return true;
    }

    //檢查是否需要建立tad_uploader_files_center
    public static function chk_chk6()
    {
        global $xoopsDB;
        $sql = 'select count(*) from ' . $xoopsDB->prefix('tad_uploader_files_center');
        $result = $xoopsDB->query($sql);
        if (empty($result)) {
            return true;
        }

        return false;
    }

    //建立tad_uploader_files_center
    public static function go_update6()
    {
        global $xoopsDB;

        //取消上傳時間限制
        set_time_limit(0);

        $sql = 'CREATE TABLE IF NOT EXISTS `' . $xoopsDB->prefix('tad_uploader_files_center') . "` (
        `files_sn` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
        `col_name` varchar(255) NOT NULL default '',
        `col_sn` smallint(5) unsigned NOT NULL default '0',
        `sort` smallint(5) unsigned NOT NULL default '1',
        `kind` enum('img','file') NOT NULL default 'img',
        `file_name` varchar(255) NOT NULL default '',
        `file_type` varchar(255) NOT NULL default '',
        `file_size` int(10) unsigned NOT NULL default '0',
        `description` text NOT NULL,
        `counter` mediumint(8) unsigned NOT NULL default '0',
        `original_filename` varchar(255) NOT NULL default '',
        `hash_filename` varchar(255) NOT NULL default '',
        `sub_dir` varchar(255) NOT NULL default '',
        PRIMARY KEY (`files_sn`)
        ) ENGINE=MyISAM ";
        $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        $os = (PATH_SEPARATOR === ':') ? 'linux' : 'win';

        $sql = 'select * from ' . $xoopsDB->prefix('tad_uploader_file') . " where `cf_name`!=''";
        $result = $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        while ($all = $xoopsDB->fetchArray($result)) {
            ['cfsn' => $cfsn, 'uid' => $uid, 'cf_name' => $cf_name, 'cf_desc' => $cf_desc, 'cf_type' => $cf_type, 'cf_size' => $cf_size, 'cf_count' => $cf_count] = $all;
            if (empty($cf_name)) {
                continue;
            }

            $type = explode('/', $cf_type);
            $kind = ('image' === $type[0]) ? 'img' : 'file';
            $kind_dir = ('img' === $kind) ? 'image' : 'file';
            $extarr = explode('.', $cf_name);
            $ext = '';
            foreach ($extarr as $val) {
                $ext = mb_strtolower($val);
            }

            $safe_file_name = "cfsn_{$cfsn}_1.{$ext}";
            $new_file_name = md5(mt_rand(0, 1000) . $cf_name);
            $from = XOOPS_ROOT_PATH . "/uploads/tad_uploader/user_{$uid}/{$cfsn}_{$cf_name}";
            $to = XOOPS_ROOT_PATH . "/uploads/tad_uploader/user_{$uid}/{$kind_dir}/{$new_file_name}.{$ext}";
            $readme = XOOPS_ROOT_PATH . "/uploads/tad_uploader/user_{$uid}/{$kind_dir}/{$new_file_name}_info.txt";

            Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_uploader/user_{$uid}/{$kind_dir}");
            if ('img' === $kind) {
                Utility::mk_dir(XOOPS_ROOT_PATH . "/uploads/tad_uploader/user_{$uid}/{$kind_dir}/.thumbs");
            }

            if ('win' === $os and _CHARSET === 'UTF-8') {
                $from = iconv(_CHARSET, 'Big5', $from);
                $to = iconv(_CHARSET, 'Big5', $to);
            } elseif ('linux' === $os and _CHARSET === 'Big5') {
                $from = iconv(_CHARSET, 'UTF-8', $from);
                $to = iconv(_CHARSET, 'UTF-8', $to);
            }

            if (file_exists($from)) {
                if (rename($from, $to)) {
                    $sql2 = 'insert into ' . $xoopsDB->prefix('tad_uploader_files_center') . " (`col_name`, `col_sn`, `sort`, `kind`, `file_name`, `file_type`, `file_size`, `description`, `counter`, `original_filename` , `hash_filename` , `sub_dir`) values('cfsn', ?, '1', ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                    Utility::query($sql2, 'isssisisss', [(int) $cfsn, $kind, $safe_file_name, $cf_type, (int) $cf_size, $cf_desc, (int) $cf_count, $cf_name, "{$new_file_name}.{$ext}", "/user_{$uid}"]) or Utility::web_error($sql2);
                    $fp = fopen($readme, 'wb');
                    if (is_resource($fp)) {
                        fwrite($fp, $cf_name);
                        fclose($fp);
                    }
                }
            }
        }

        return true;
    }

    //修改分類名稱欄位名稱
    public static function chk_chk7()
    {
        global $xoopsDB;
        $sql = 'SHOW Fields FROM ' . $xoopsDB->prefix('tad_uploader_file') . " where `Field`='cf_size' and `Type` like 'bigint%'";
        $result = $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);
        list($Fields) = $xoopsDB->fetchRow($result);

        if (empty($Fields)) {
            return true;
        }

        return false;
    }

    public static function go_update7()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_uploader_file') . " CHANGE `cf_size` `cf_size` bigint unsigned NOT NULL DEFAULT '0'";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }

    //from_ip 加寬為 varchar(45)，可完整記錄 IPv6
    public static function chk_from_ip()
    {
        global $xoopsDB;
        $sql = 'SHOW Fields FROM ' . $xoopsDB->prefix('tad_uploader_dl_log') . " where `Field`='from_ip' and `Type`='varchar(15)'";
        $result = $xoopsDB->queryF($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        return (bool) $xoopsDB->fetchRow($result);
    }

    public static function go_from_ip()
    {
        global $xoopsDB;
        $sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_uploader_dl_log') . " CHANGE `from_ip` `from_ip` varchar(45) NOT NULL DEFAULT ''";
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }

    //舊版批次匯入把伺服器絕對路徑（.../uploads/tad_uploader/user_{uid}/{cfsn}_檔名）存進 original_filename
    private static $original_filename_where = "`col_name` = 'cfsn'
        AND `original_filename` LIKE '%/uploads/tad\\_uploader/user\\_%/%'
        AND SUBSTRING_INDEX(`original_filename`, '/', -1) LIKE CONCAT(`col_sn`, '\\_%')";

    public static function chk_original_filename()
    {
        global $xoopsDB;
        $sql    = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_uploader_files_center') . '` WHERE ' . self::$original_filename_where;
        $result = $xoopsDB->query($sql);
        if (!$result) {
            return false;
        }
        list($count) = $xoopsDB->fetchRow($result);

        return $count > 0;
    }

    //改回純檔名：取路徑最後一段並去掉「{cfsn}_」前綴
    public static function go_original_filename()
    {
        global $xoopsDB;
        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_uploader_files_center') . "`
        SET `original_filename` = SUBSTRING(SUBSTRING_INDEX(`original_filename`, '/', -1), CHAR_LENGTH(`col_sn`) + 2)
        WHERE " . self::$original_filename_where;
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }

    //主鍵、關聯欄與計數欄原為 smallint（上限 65535／32767），超過後寫入或 +1 會失敗，改為 int
    private static $int_cols = [
        'tad_uploader'              => [
            'cat_sn'    => "int(10) unsigned NOT NULL AUTO_INCREMENT",
            'of_cat_sn' => "int(10) unsigned NOT NULL DEFAULT '0'",
            'cat_count' => "int(11) NOT NULL DEFAULT '0'",
        ],
        'tad_uploader_file'         => [
            'cfsn'     => "int(10) unsigned NOT NULL AUTO_INCREMENT",
            'cat_sn'   => "int(10) unsigned NOT NULL DEFAULT '0'",
            'cf_count' => "int(10) unsigned NOT NULL DEFAULT '0'",
        ],
        'tad_uploader_dl_log'       => [
            'log_sn' => "int(10) unsigned NOT NULL AUTO_INCREMENT",
            'cfsn'   => "int(10) unsigned NOT NULL DEFAULT '0'",
        ],
        'tad_uploader_files_center' => [
            'files_sn' => "int(10) unsigned NOT NULL AUTO_INCREMENT",
            'col_sn'   => "int(10) unsigned NOT NULL DEFAULT '0'",
        ],
    ];

    //列出仍為 smallint 的欄位：[資料表 => [欄位, ...]]
    private static function get_smallint_cols()
    {
        global $xoopsDB;
        $todo = [];
        foreach (self::$int_cols as $table => $cols) {
            foreach (array_keys($cols) as $col) {
                $sql    = 'SHOW COLUMNS FROM `' . $xoopsDB->prefix($table) . "` LIKE '{$col}'";
                $result = $xoopsDB->queryF($sql);
                if (!$result) {
                    continue;
                }
                $row = $xoopsDB->fetchArray($result);
                if (!empty($row['Type']) && 0 === stripos((string) $row['Type'], 'smallint')) {
                    $todo[$table][] = $col;
                }
            }
        }

        return $todo;
    }

    public static function chk_int_cols()
    {
        return !empty(self::get_smallint_cols());
    }

    public static function go_int_cols()
    {
        global $xoopsDB;
        foreach (self::get_smallint_cols() as $table => $cols) {
            $modify = [];
            foreach ($cols as $col) {
                $modify[] = "MODIFY `{$col}` " . self::$int_cols[$table][$col];
            }
            $sql = 'ALTER TABLE `' . $xoopsDB->prefix($table) . '` ' . implode(', ', $modify);
            $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());
        }

        return true;
    }

    //files_center 以 (col_name, col_sn) 查詢，補索引避免每個檔案都全表掃描
    public static function chk_fc_index()
    {
        global $xoopsDB;
        $sql    = 'SHOW INDEX FROM `' . $xoopsDB->prefix('tad_uploader_files_center') . "` WHERE `Key_name` = 'col_name_sn'";
        $result = $xoopsDB->queryF($sql);
        if (!$result) {
            return false;
        }

        return empty($xoopsDB->fetchArray($result));
    }

    public static function go_fc_index()
    {
        global $xoopsDB;
        //col_name 為 varchar(255)，MyISAM 索引上限 1000 bytes，故只取前綴
        $sql = 'ALTER TABLE `' . $xoopsDB->prefix('tad_uploader_files_center') . '` ADD INDEX `col_name_sn` (`col_name`(50), `col_sn`)';
        $xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());

        return true;
    }
}

<?php

namespace XoopsModules\Tad_uploader;

use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadUpFilesMime;
use XoopsModules\Tadtools\Utility;

/**
 * Class Tools
 */
class Tools
{
    //附件工具：檔案存放在上傳者的目錄，並加密檔名；tadtools 版本不足時提示升級
    public static function tad_files($uid = 0)
    {
        if (!class_exists(TadFiles::class)) {
            $autoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
            if (is_file($autoloader)) {
                require $autoloader;
            }
        }
        if (!class_exists(TadFiles::class)) {
            redirect_header(XOOPS_URL . '/', 5, _MD_TADUP_NEED_TADTOOLS);
        }

        return TadFiles::module('tad_uploader', '/user_' . (int) $uid, hashed: true);
    }

    //偏好設定允許上傳的副檔名；留空或尚未更新模組時使用 tadtools 的預設清單
    public static function allow_exts(): array
    {
        global $xoopsModuleConfig;

        $setting = strtolower((string) ($xoopsModuleConfig['allow_exts'] ?? ''));
        $exts    = preg_split('/[^a-z0-9_+-]+/', $setting, -1, PREG_SPLIT_NO_EMPTY);
        if (empty($exts)) {
            $exts = explode(';', TadUpFilesMime::DEFAULT_ALLOW_EXTS);
        }

        //php 等伺服器可執行的類型，即使填入設定也不接受
        return array_values(array_unique(array_filter($exts, static fn($ext) => TadUpFilesMime::isAllowedUploadName("file.{$ext}"))));
    }

    //選檔視窗的篩選，例如 .pdf,.exe
    public static function accept_exts(): string
    {
        return implode(',', array_map(static fn($ext) => ".{$ext}", self::allow_exts()));
    }

    //依檔名決定 TadFiles 儲存時的 allow／deny
    public static function upload_rules(string $filename): array
    {
        $exts = self::allow_exts();
        $ext  = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        //管理員額外開放的類型（如 exe）在 tadtools 的 MIME 對照表不完整，各 PHP 版本辨識結果也不同，故只比對副檔名；
        //伺服器可執行的檔名（含 x.php.exe）與 PHP 內容仍由 tadtools 擋下
        if (in_array($ext, $exts, true) && !in_array($ext, explode(';', TadUpFilesMime::DEFAULT_ALLOW_EXTS), true)) {
            return ['allow' => "{$ext};all", 'deny' => ''];
        }

        return ['allow' => implode(';', $exts), 'deny' => TadUpFilesMime::DEFAULT_DENY_EXTS];
    }

    //檢查有無權限
    public static function check_up_power($kind = 'catalog', $cat_sn = '')
    {
        global $xoopsUser;

        //取得目前使用者的群組編號
        $uid = $xoopsUser ? $xoopsUser->uid() : 0;
        $groups = $xoopsUser ? $xoopsUser->getGroups() : [XOOPS_GROUP_ANONYMOUS];
        // die("{$kind}-{$cat_sn}");
        //若沒分享，則看看是否是自己的資料夾即可。
        $tad_uploader = self::get_tad_uploader($cat_sn);
        if (!empty($cat_sn) && empty($tad_uploader)) {
            return false;
        }
        $is_adm = !empty($_SESSION['tad_upload_adm']);
        if (!empty($tad_uploader) && $tad_uploader['cat_share'] == '0' && $tad_uploader['uid'] != $uid && !$is_adm) {
            return false;
        }

        //取得模組編號
        $moduleHandler = xoops_getHandler('module');
        $xoopsModule = $moduleHandler->getByDirname('tad_uploader');
        $module_id = $xoopsModule->mid();

        //取得群組權限功能
        $gpermHandler = xoops_getHandler('groupperm');

        //依據該群組是否對該權限項目有使用權之判斷 ，做不同之處理

        if (empty($cat_sn)) {
            if ($kind === 'catalog') {
                return true;
            }
            if ($is_adm) {
                return true;
            }
        } else {
            if ($is_adm || $gpermHandler->checkRight($kind, $cat_sn, $groups, $module_id)) {
                return true;
            }
        }

        return false;
    }

    //資料夾是否啟用（根目錄視為啟用）；停用資料夾的內容不提供瀏覽與下載
    public static function is_cat_enabled($cat_sn = 0)
    {
        if (empty($cat_sn)) {
            return true;
        }
        $cat = self::get_tad_uploader($cat_sn);

        return !empty($cat) && '1' === (string) $cat['cat_enable'];
    }

//以流水號取得某目錄資料
    public static function get_tad_uploader($cat_sn = '')
    {
        global $xoopsDB;
        if (empty($cat_sn)) {
            return;
        }

        $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `cat_sn`=?';
        $result = Utility::query($sql, 'i', [$cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR1);

        $data = $xoopsDB->fetchArray($result);

        return $data;
    }

}

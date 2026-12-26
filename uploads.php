<?php
use Xmf\Request;
use XoopsModules\Tadtools\EasyResponsiveTabs;
use XoopsModules\Tadtools\TadFiles;
use XoopsModules\Tadtools\TadFiles\TadFilesException;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tad_uploader\Tools;

/*-----------引入檔案區--------------*/
require __DIR__ . '/header.php';
$GLOBALS['xoopsOption']['template_main'] = 'tad_uploader_index.tpl';

if (count($upload_powers) <= 0 or empty($xoopsUser)) {
    redirect_header(XOOPS_URL . '/user.php', 3, _MD_TADUP_NO_EDIT_POWER);
}
require XOOPS_ROOT_PATH . '/header.php';

/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$cfsn = Request::getInt('cfsn');
$cat_sn = Request::getInt('cat_sn');

if (in_array($op, ['insert_tad_uploader', 'update_tad_uploader', 'import'], true)) {
    chk_post_token();
}

switch ($op) {
    //新增資料
    case 'insert_tad_uploader':
        $cat_sn = add_tad_uploader_file();

        if (Tools::check_up_power('catalog', $cat_sn)) {
            header("location: index.php?of_cat_sn={$cat_sn}");
            exit;
        }
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_UPLOADED_AND_NO_POWER);
        break;

    //更新資料
    case 'update_tad_uploader':
        $cat_sn = update_tad_uploader($cfsn);
        if (Tools::check_up_power('catalog', $cat_sn)) {
            header("location: index.php?of_cat_sn={$cat_sn}");
            exit;
        }
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_UPLOADED_AND_NO_POWER);
        break;

    case 'import':
        $cat_sn = tad_uploader_batch_import();
        header("location:index.php?of_cat_sn=$cat_sn");
        exit;

    default:
        uploads_tabs($cat_sn, $cfsn);
        batch_upload_form($cat_sn);
        $op = 'uploads_tabs';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign("now_op", $op);
$xoopsTpl->assign('tad_upload_adm', !empty($_SESSION['tad_upload_adm']));
Utility::token_form();
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoTheme->addStylesheet('modules/tad_uploader/css/module.css');
require_once XOOPS_ROOT_PATH . '/footer.php';

/*-----------function區--------------*/

function uploads_tabs($cat_sn = '', $cfsn = '')
{
    global $xoopsTpl;
    require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';

    //抓取預設值
    if (!empty($cfsn)) {
        $DBV = get_tad_uploader_file($cfsn);
        //編輯表單與更新同樣須為該檔擁有者（或管理員）且有該資料夾上傳權限
        if (!empty($DBV)) {
            chk_file_power($DBV);
        }
    } else {
        $DBV = [];
    }

    //預設值設定
    $cfsn = (!isset($DBV['cfsn'])) ? $cfsn : $DBV['cfsn'];
    $cat_sn = (!isset($DBV['cat_sn'])) ? $cat_sn : $DBV['cat_sn'];
    $cf_desc = (!isset($DBV['cf_desc'])) ? '' : $DBV['cf_desc'];
    $file_url = (!isset($DBV['file_url'])) ? '' : $DBV['file_url'];
    $cf_sort = (!isset($DBV['cf_sort'])) ? '' : $DBV['cf_sort'];

    $cate_select = get_tad_uploader_cate_option(0, 0, $cat_sn, 1, false);

    $op = (empty($cfsn)) ? 'insert_tad_uploader' : 'update_tad_uploader';

    $upform = Tools::tad_files()->item('cfsn', $cfsn)->form('upfile', edit: 'none', accept: Tools::accept_exts());
    $xoopsTpl->assign('upform', $upform);

    $xoopsTpl->assign('cate_select', $cate_select);
    $xoopsTpl->assign('file_url', $file_url);
    $xoopsTpl->assign('cf_desc', $cf_desc);
    $xoopsTpl->assign('op', $op);
    $xoopsTpl->assign('cfsn', $cfsn);

    $EasyResponsiveTabs = new EasyResponsiveTabs('#uploadTab');
    $EasyResponsiveTabs->render();
}

//更新資料到tad_uploader中
function update_tad_uploader($cfsn = '')
{
    global $xoopsDB;

    //只能改自己有權限的檔案
    $file = get_file((int) $cfsn);
    if (empty($file)) {
        redirect_header('index.php', 3, _MD_TADUP_NO_POWER);
    }
    chk_file_power($file);

    $creat_new_cat = Request::getString('creat_new_cat');
    if ('' !== $creat_new_cat) {
        $cat_sn = add_tad_uploader('', $creat_new_cat, '', '1', 0, Request::getInt('add_to_cat'));
    } else {
        $cat_sn = Request::getInt('add_to_cat', 0, 'POST');
        chk_cat_up_power($cat_sn);
    }

    //檔案存放在原上傳者目錄
    $uid = (int) $file['uid'];

    $file_url = chk_file_url(Request::getText('file_url', '', 'POST'));
    $cf_desc = Request::getText('cf_desc', '', 'POST');

    if ('1' === Request::getString('new_date', '', 'POST')) {
        $now = date('Y-m-d H:i:s');
        $uptime = ", `up_date`='{$now}'";
    } else {
        $uptime = '';
    }

    $tad_files    = Tools::tad_files($uid)->item('cfsn', $cfsn);
    $upload_files = TadFiles::uploadedFiles('upfile');
    if (!empty($upload_files)) {
        //先記下舊檔，等新檔上傳成功才刪除；新檔被拒收時，舊檔與紀錄都保留（MC-023）
        $old_files     = $tad_files->files();
        $upload_errors = [];

        foreach ($upload_files as $upload_file) {
            try {
                $tad_files->store($upload_file, ...Tools::upload_rules($upload_file['name']), maxWidth: 1280, thumbWidth: 120, description: $cf_desc);
            } catch (TadFilesException $e) {
                $upload_errors[] = $e->getMessage();
                continue;
            }

            $sql = 'UPDATE `' . $xoopsDB->prefix('tad_uploader_file') . '` SET `cat_sn`=?, `cf_name`=?, `cf_desc`=?, `cf_type`=?, `cf_size`=?, `file_url`=\'\' ' . $uptime . ' WHERE `cfsn`=?';
            Utility::query($sql, 'isssii', [$cat_sn, $upload_file['name'], $cf_desc, $upload_file['type'], $upload_file['size'], $cfsn]) or Utility::web_error($sql, __FILE__, __LINE__);

            //新檔已寫入，才刪除舊檔；權限已由 chk_file_power() 把關
            $tad_files->delete(array_keys($old_files), force: true);
            $old_files = [];
        }
        show_upload_errors($upload_errors, $cat_sn);
    } elseif (!empty($file_url)) {
        $size = remote_file_size($file_url);
        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_uploader_file') . '` SET `cat_sn`=?, `cf_name`=?, `cf_desc`=?, `cf_size`=? ' . $uptime . ', `file_url`=? WHERE `cfsn`=?';
        Utility::query($sql, 'issisi', [$cat_sn, Utility::get_basename($file_url), $cf_desc, $size, $file_url, $cfsn]) or Utility::web_error($sql, __FILE__, __LINE__);
    } else {
        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_uploader_file') . '` SET `cat_sn`=?, `cf_desc`=? ' . $uptime . ' WHERE `cfsn`=?';
        Utility::query($sql, 'isi', [$cat_sn, $cf_desc, $cfsn]) or Utility::web_error($sql, __FILE__, __LINE__);
    }

    return $cat_sn;
}

//批次匯入
function tad_uploader_batch_import()
{
    global $xoopsDB, $xoopsUser;

    //new_cat_sn 是新資料夾「名稱」，不是編號
    $new_cat_title = Request::getString('new_cat_sn');
    $cat_sn = Request::getInt('cat_sn');

    if ('' !== $new_cat_title) {
        $cat_sn = add_tad_uploader('', $new_cat_title, '', '1', $cat_sn);
    } else {
        chk_cat_up_power($cat_sn);
    }

    $uid = $xoopsUser->uid();
    $batch_dir = realpath(Utility::auto_charset(_TAD_UPLOADER_BATCH_DIR, 'os'));

    set_time_limit(0);
    $tad_files     = Tools::tad_files($uid);
    $upload_errors = [];
    $allow_exts    = Tools::allow_exts();
    $cf_descs      = Request::getArray('cf_desc', [], 'POST');
    foreach (Request::getArray('files', [], 'POST') as $filename => $file_path) {
        //只接受批次目錄下的單層檔名，阻擋 ../ 等路徑穿越
        //不用 basename()：它受 locale 影響，可能截掉中文檔名開頭
        $file_path = (string) $file_path;
        if ('' === $file_path || '.' === $file_path || '..' === $file_path || strpbrk($file_path, "/\\\0") !== false) {
            continue;
        }
        //與表單上傳使用同一份允許清單，擋掉 .php 等可執行檔
        $ext = strtolower((string) pathinfo($file_path, PATHINFO_EXTENSION));
        if (!in_array($ext, $allow_exts, true)) {
            //列為錯誤，讓使用者知道原因，並保留批次目錄內的原檔
            $upload_errors[] = sprintf(_TADFILES_ERR_FILE, $file_path, _TADFILES_ERR_TYPE);
            continue;
        }

        $file_src = _TAD_UPLOADER_BATCH_DIR . "/{$file_path}";

        $file_src = Utility::auto_charset($file_src, 'os');
        $real_src = realpath($file_src);
        if (false === $batch_dir || false === $real_src || dirname($real_src) !== $batch_dir || !is_file($real_src)) {
            continue;
        }

        $cf_desc = is_string($cf_descs[$filename] ?? null) ? $cf_descs[$filename] : '';
        $type = mime_content_type($file_src);
        $cf_sort = get_file_max_sort($cat_sn);
        $size = filesize($file_src);

        $now = date('Y-m-d H:i:s');
        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_uploader_file') . '` (`cat_sn`,`uid`,`cf_name`,`cf_desc`,`cf_type`,`cf_size`,`up_date`,`cf_sort`) VALUES (?,?,?,?,?,?,?,?)';
        Utility::query($sql, 'iisssisi', [$cat_sn, $uid, $file_path, $cf_desc, $type, $size, $now, $cf_sort]) or Utility::web_error($sql, __FILE__, __LINE__);
        //取得最後新增資料的流水編號
        $cfsn = $xoopsDB->getInsertId();

        $file_src = Utility::auto_charset($file_src, 'web');

        //複製匯入單一檔案：第二參數是「新檔名」（存入 original_filename），不可傳伺服器路徑
        cleanup_if_no_file($cfsn);
        try {
            $tad_files->item('cfsn', $cfsn)->import($file_src, $file_path, ...Tools::upload_rules($file_path), description: '' !== $cf_desc ? $cf_desc : null);
        } catch (TadFilesException $e) {
            $upload_errors[] = $e->getMessage();
            continue;
        }

        unlink($file_src);
    }

    //有檔案匯入失敗時保留批次目錄，修正後可再次匯入
    show_upload_errors($upload_errors, $cat_sn);

    //刪除其他多餘檔案
    Utility::rrmdir(_TAD_UPLOADER_BATCH_DIR);

    return $cat_sn;
}

//批次上傳表單
function batch_upload_form($cat_sn = '')
{
    global $xoopsDB, $xoopsTpl;

    $i = 0;
    $all_file = [];
    if ($dh = opendir(_TAD_UPLOADER_BATCH_DIR)) {
        while (false !== ($file = readdir($dh))) {
            if (mb_strlen($file) <= 2) {
                continue;
            }

            $file = Utility::auto_charset($file, 'web');

            $f = explode('.', $file);
            foreach ($f as $part) {
                $ext = mb_strtolower($part);
            }
            $len = (mb_strlen($ext) + 1) * -1;
            $filename = mb_substr($file, 0, $len);
            $all_file[$i]['filename'] = $filename;
            $all_file[$i]['file'] = $file;
            $i++;
        }
        closedir($dh);
    }
    $xoopsTpl->assign('all_file', $all_file);
}

<?php
use Xmf\Request;
use XoopsModules\Tadtools\CategoryHelper;
use XoopsModules\Tadtools\TadUpFiles;
use XoopsModules\Tadtools\Utility;
if (!class_exists('XoopsModules\Tadtools\TadUpFiles') or !class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

use XoopsModules\Tad_uploader\Tools;
if (!class_exists('XoopsModules\Tad_uploader\Tools')) {
    require XOOPS_ROOT_PATH . '/modules/tad_uploader/preloads/autoloader.php';
}

$TadUpFiles = new TadUpFiles('tad_uploader');

$uid_dir = 0;
if ($xoopsUser) {
    $uid_dir = $xoopsUser->uid();
}
define('_TAD_UPLOADER_DIR', XOOPS_ROOT_PATH . "/uploads/tad_uploader/user_{$uid_dir}");
define('_TAD_UPLOADER_BATCH_DIR', XOOPS_ROOT_PATH . "/uploads/tad_uploader_batch/user_{$uid_dir}");
define('_TAD_UPLOADER_URL', XOOPS_URL . '/uploads/tad_uploader');
Utility::mk_dir(_TAD_UPLOADER_BATCH_DIR);

//寫入動作只接受 POST，並驗證 XOOPS token
function chk_post_token()
{
    if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '')) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
    }
    // ponytail: 不用 Utility::xoops_security_check()，其錯誤訊息含實體路徑（MC-013）
    if (!$GLOBALS['xoopsSecurity']->check()) {
        redirect_header($_SERVER['PHP_SELF'], 3, 'Token Validation Error');
    }
}

//新增資料到tad_uploader中
function add_tad_uploader_file()
{
    global $xoopsDB, $xoopsUser, $TadUpFiles;

    $file_url      = chk_file_url(Request::getText('file_url', '', 'POST'));
    $creat_new_cat = Request::getText('creat_new_cat', '', 'POST');
    $add_to_cat    = Request::getInt('add_to_cat', 0, 'POST');

    if (!empty($creat_new_cat)) {
        //表單沒有 cat_sn 欄位，新資料夾的上層即 add_to_cat
        $cat_sn = add_tad_uploader('', $creat_new_cat, '', '1', 0, $add_to_cat);
    } else {
        $cat_sn = $add_to_cat;
        chk_cat_up_power($cat_sn);
    }

    if (empty($_FILES['upfile']['name'][0]) and empty($file_url)) {
        return $cat_sn;
    }

    $uid     = $xoopsUser->uid();
    $cf_sort = 1;

    $post_desc = Request::getText('cf_desc', '', 'POST');
    $cf_desc   = $post_desc;
    $now     = date('Y-m-d H:i:s');
    $cat_sn  = (int) $cat_sn;

    if (!empty($file_url)) {
        $size = remote_file_size($file_url);
        $name = Utility::get_basename($file_url);
        $name = urldecode($name);
        if (empty($cf_desc)) {
            $cf_desc = $name;
        }

        $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_uploader_file') . '` (`cat_sn`,`uid`,`cf_name`,`cf_desc`,`cf_type`,`cf_size`,`up_date`,`file_url`,`cf_sort`) VALUES (?,?,?,?,?,?,?,?,?)';
        Utility::query($sql, 'iisssissi', [$cat_sn, $uid, $name, $cf_desc, '', $size, $now, $file_url, $cf_sort]) or Utility::web_error($sql, __FILE__, __LINE__);
    } else {
        // die(var_export($_FILES));
        foreach ($_FILES['upfile']['name'] as $i => $name) {
            if (empty($post_desc)) {
                $cf_desc = $name;
            }

            $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_uploader_file') . '` (`cat_sn`, `uid`, `cf_name`, `cf_desc`, `cf_type`, `cf_size`, `up_date`, `cf_sort`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)';
            Utility::query($sql, 'iisssisi', [$cat_sn, $uid, $name, $cf_desc, $_FILES['upfile']['type'][$i], $_FILES['upfile']['size'][$i], $now, $cf_sort]) or Utility::web_error($sql, __FILE__, __LINE__);

            //取得最後新增資料的流水編號
            $cfsn = $xoopsDB->getInsertId();

            cleanup_if_no_file($cfsn);
            $TadUpFiles->set_dir('subdir', "/user_{$uid}");
            $TadUpFiles->set_col('cfsn', $cfsn);
            $TadUpFiles->upload_one_file($name, $_FILES['upfile']['tmp_name'][$i], $_FILES['upfile']['type'][$i], $_FILES['upfile']['size'][$i], null, null, '', $cf_desc, true, true);
        }
    }

    return $cat_sn;
}

//上傳被 TadUpFiles 拒絕時會 redirect_header() 直接結束，無法事後處理；
//故先登記收尾：請求結束時該筆若沒有實體檔紀錄，就刪除，避免留下孤兒資料
function cleanup_if_no_file($cfsn)
{
    register_shutdown_function(static function () use ($cfsn) {
        global $xoopsDB;
        $sql    = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_uploader_files_center') . "` WHERE `col_name`='cfsn' AND `col_sn`=?";
        $result = Utility::query($sql, 'i', [$cfsn]);
        if ($result && 0 === (int) $xoopsDB->fetchRow($result)[0]) {
            Utility::query('DELETE FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` WHERE `cfsn`=?', 'i', [$cfsn]);
        }
    });
}

//外部連結只接受 http／https，避免 javascript:、file:// 等協定
function chk_file_url($url = '')
{
    $url = trim((string) $url);
    if ('' === $url) {
        return '';
    }
    //不用 FILTER_VALIDATE_URL：它拒絕未編碼的中文網址
    $parts = parse_url($url);
    if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) || preg_match('/[\s\x00-\x1f\x7f]/', $url)) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_INPUT_LINK);
    }

    return $url;
}

//解析主機並確認都是公開 IPv4（排除內網、保留、CGNAT 等位址），回傳第一個 IP；不符回傳 false
//只接受 IPv4：IPv6 字面值有 ::ffff:127.0.0.1、6to4、NAT64 等可繞過檢查的寫法，一律拒絕（只有 IPv6 的主機就不取大小）
function get_public_host_ip($host)
{
    $host = (string) $host;
    if ('' === $host || false !== strpos($host, ':') || false !== strpos($host, '[')) {
        return false;
    }
    $ips = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? [$host] : (gethostbynamel($host) ?: []);
    if (empty($ips)) {
        return false;
    }
    //filter_var 旗標未涵蓋的特殊網段
    $blocked = ['0.0.0.0/8', '100.64.0.0/10', '192.0.0.0/24', '192.0.2.0/24', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4'];
    foreach ($ips as $ip) {
        if (false === filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
        $long = ip2long($ip);
        foreach ($blocked as $cidr) {
            [$net, $bits] = explode('/', $cidr);
            $mask = -1 << (32 - (int) $bits);
            if (($long & $mask) === (ip2long($net) & $mask)) {
                return false;
            }
        }
    }

    return $ips[0];
}
//取得遠端檔案的大小：只連公開 IP、設逾時，避免伺服器被利用來請求內網（SSRF）
//轉址由程式自行跟隨（最多 $hops 次），每一站都重新檢查；取不到大小時回傳 false（存成 0）
function remote_file_size($url, $hops = 3)
{
    // 檢查URL格式
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parts  = parse_url($url);
    $scheme = strtolower($parts['scheme'] ?? '');
    $host   = (string) ($parts['host'] ?? '');
    if (!in_array($scheme, ['http', 'https'], true) || '' === $host) {
        return false;
    }
    $ip = get_public_host_ip($host);
    if (false === $ip) {
        return false;
    }

    // 方法1: 使用 curl，並把主機釘選到已檢查的 IP，避免 DNS 重新綁定
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        if ($ch !== false) {
            $opts = [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HEADER         => true,
                CURLOPT_NOBODY         => true,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            ];
            if (!filter_var($host, FILTER_VALIDATE_IP)) {
                $port                  = (int) ($parts['port'] ?? ('https' === $scheme ? 443 : 80));
                $opts[CURLOPT_RESOLVE] = ["{$host}:{$port}:{$ip}"];
            }
            curl_setopt_array($ch, $opts);

            curl_exec($ch);
            $code     = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $size     = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
            $location = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            //PHP 8.0 起 curl_close() 無作用，8.5 起棄用
            if (PHP_VERSION_ID < 80000) {
                curl_close($ch);
            }

            if ($code >= 300 && $code < 400) {
                return ($hops > 0 && '' !== $location) ? remote_file_size($location, $hops - 1) : false;
            }

            return (200 === $code && $size >= 0) ? (int) $size : false;
        }
    }

    // 方法2: 沒有 curl 時用 get_headers（不跟隨轉址、設逾時）
    $context = stream_context_create([
        'http' => [
            'method'          => 'HEAD',
            'follow_location' => 0,
            'timeout'         => 10,
            'ignore_errors'   => true,
        ],
        'ssl'  => [
            'verify_peer'      => false,
            'verify_peer_name' => false,
        ],
    ]);
    //外部連結失效是預期情況，抑制連線警告以免輸出在 header() 轉址之前
    $headers = @get_headers($url, true, $context);
    if (is_array($headers) && preg_match('#^HTTP/\S+\s+(\d{3})#', (string) ($headers[0] ?? ''), $m)) {
        $code    = (int) $m[1];
        $headers = array_change_key_case($headers, CASE_LOWER);
        $location = $headers['location'] ?? '';
        if ($code >= 300 && $code < 400) {
            //相對路徑的轉址不處理
            return ($hops > 0 && is_string($location) && preg_match('#^https?://#i', $location)) ? remote_file_size($location, $hops - 1) : false;
        }
        if (200 === $code && isset($headers['content-length']) && !is_array($headers['content-length'])) {
            return (int) $headers['content-length'];
        }
    }

    return false;
}

//找出目前資料夾應設順序
function get_cat_max_sort($of_cat_sn = '')
{
    global $xoopsDB;
    $sql    = 'SELECT MAX(`cat_sort`) FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn`=?';
    $result = Utility::query($sql, 'i', [$of_cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR1);

    list($max_sort) = $xoopsDB->fetchRow($result);

    return $max_sort + 1;
}

//找出目前資料夾應設順序
function get_file_max_sort($cat_sn = '')
{
    global $xoopsDB;
    $sql            = 'SELECT MAX(`cf_sort`) FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` WHERE `cat_sn`=?';
    $result         = Utility::query($sql, 'i', [$cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR1);
    list($max_sort) = $xoopsDB->fetchRow($result);

    return $max_sort + 1;
}

//取得類別下拉選單
function get_cata_select($disable_cat_sn = [], $dbv = 0, $of_cat_sn = 0, $tab = '')
{
    global $xoopsDB;
    $sql    = 'SELECT `cat_sn`, `cat_title` FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn`=? AND `cat_enable`=1';
    $result = Utility::query($sql, 'i', [$of_cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR1);

    $option             = $disabled             = '';
    $sub_disable_cat_sn = [];
    if ($of_cat_sn) {
        $tab .= '----';
    }

    $categoryHelper = new CategoryHelper('tad_uploader', 'cat_sn', 'of_cat_sn', 'cat_title');

    while (list($cat_sn, $cat_title) = $xoopsDB->fetchRow($result)) {
        $cat_title = htmlspecialchars((string) $cat_title, ENT_QUOTES, 'UTF-8');
        //目前所屬的上層（$dbv）不可 disabled，否則表單送不出 of_cat_sn，資料夾會被移到根目錄
        if (is_array($disable_cat_sn) && in_array($cat_sn, $disable_cat_sn)) {
            $disabled           = 'disabled';
            $sub_disable_cat_sn = array_keys($categoryHelper->getSubCategories($cat_sn));
            $new_disable_cat_sn = array_merge($disable_cat_sn, $sub_disable_cat_sn);
        } else {
            $disabled           = '';
            $new_disable_cat_sn = $disable_cat_sn;
        }

        if (!Tools::check_up_power('catalog_up', $cat_sn)) {
            continue;
        }

        $option .= "<option value='$cat_sn' " . Utility::chk($cat_sn, $dbv, '', 'selected') . " $disabled>{$tab} {$cat_title}</option>\n";
        $option .= get_cata_select($new_disable_cat_sn, $dbv, $cat_sn, $tab);
    }

    return $option;
}

//取得目錄下拉選單
function get_tad_uploader_cate_option($of_cat_sn = 0, $level = 0, $v = '', $show_dot = '1', $optgroup = true, $chk_view = '1')
{
    global $xoopsDB;
    $dot = ($show_dot == '1') ? str_repeat('--', $level) : '';
    $level += 1;

    $cate_count = [];
    $sql        = 'SELECT COUNT(*), `cat_sn` FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` GROUP BY `cat_sn`';
    $result     = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($count, $cat_sn) = $xoopsDB->fetchRow($result)) {
        $cate_count[$cat_sn] = $count;
    }

    $option = '';
    $sql    = 'SELECT `cat_sn`,`cat_title` FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn`=? ORDER BY `cat_sort`';
    $result = Utility::query($sql, 'i', [$of_cat_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $ok_cat = ($chk_view) ? Utility::get_gperm_cate_arr('catalog_up', 'tad_uploader') : [];

    while (list($cat_sn, $cat_title) = $xoopsDB->fetchRow($result)) {
        $cat_title = htmlspecialchars((string) $cat_title, ENT_QUOTES, 'UTF-8');
        $selected  = ($v == $cat_sn) ? 'selected' : '';
        if (empty($cate_count[$cat_sn]) and $optgroup) {
            $option .= ($chk_view and !in_array($cat_sn, $ok_cat)) ? '' : "<optgroup label='{$cat_title}' style='font-style: normal;color:black;'>" . get_tad_uploader_cate_option($cat_sn, $level, $v, '0') . '</optgroup>';
        } else {
            $counter = (empty($cate_count[$cat_sn])) ? 0 : $cate_count[$cat_sn];
            $option .= ($chk_view and !in_array($cat_sn, $ok_cat)) ? '' : "<option value='{$cat_sn}' $selected >{$dot}{$cat_title} ($counter)</option>";
            $option .= get_tad_uploader_cate_option($cat_sn, $level, $v, $show_dot, $optgroup, $chk_view);
        }
    }

    return $option;
}

//取代/新增tad_uploader現有資料
function add_tad_uploader($the_cat_sn = 0, $cat_title = '', $cat_desc = '', $cat_enable = '1', $of_cat_sn = '0', $cat_add_form = 0, $cat_share = 'auto', $cat_sort = '0', $cat_count = '0', $catalog = [1, 2, 3], $catalog_up = [1], $is_back = 0)
{
    global $xoopsDB, $xoopsUser, $xoopsModule;
    // die('the_cat_sn=' . $the_cat_sn);
    if (!empty($the_cat_sn) && !Tools::check_up_power('catalog_up', $the_cat_sn)) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
    }

    $uid = ($xoopsUser) ? $xoopsUser->uid() : 0;

    //$of_cat_sn=0;
    if (!empty($cat_add_form)) {
        $of_cat_sn = $cat_add_form;
    }

    //新增目錄或變更上層目錄時，須有目標上層目錄的上傳權限（根目錄僅模組管理員）
    if (empty($the_cat_sn)) {
        chk_cat_up_power($of_cat_sn);
    } else {
        $old_cat = Tools::get_tad_uploader($the_cat_sn);
        //編輯時保留原擁有者（私人資料夾依 uid 判斷存取）
        $uid = (int) $old_cat['uid'];
        if ((int) $old_cat['of_cat_sn'] !== (int) $of_cat_sn) {
            chk_cat_up_power($of_cat_sn);
            //不可移到自己或子孫目錄下，否則形成循環，CategoryHelper 取路徑會無限迴圈
            $categoryHelper = new CategoryHelper('tad_uploader', 'cat_sn', 'of_cat_sn', 'cat_title');
            $sub_cat_sns    = array_map('intval', array_keys($categoryHelper->getSubCategories($the_cat_sn)));
            if ((int) $of_cat_sn === (int) $the_cat_sn || in_array((int) $of_cat_sn, $sub_cat_sns, true)) {
                redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
            }
        }
    }
    //有上層目錄，新增目錄時，而且在前台時($is_back=0) , 依上層權限
    if ($of_cat_sn and $the_cat_sn == 0 and $is_back == 0) {
        $catalog    = Utility::get_perm($of_cat_sn, 'catalog');
        $catalog_up = Utility::get_perm($of_cat_sn, 'catalog_up');
    }

    if ($cat_share === 'auto') {
        if (empty($of_cat_sn)) {
            $cat_share = 1;
        } else {
            $cat       = Tools::get_tad_uploader($of_cat_sn);
            $cat_share = $cat['cat_share'];
        }
    }
    $the_cat_sn = (int) $the_cat_sn;
    $of_cat_sn  = (int) $of_cat_sn;
    $cat_count  = (int) $cat_count;

    $sql = 'REPLACE INTO `' . $xoopsDB->prefix('tad_uploader') . '` (`cat_sn`, `cat_title`, `cat_desc`, `cat_enable`, `uid`, `of_cat_sn`, `cat_share`, `cat_sort`, `cat_count`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)';
    Utility::query($sql, 'isssiisii', [$the_cat_sn, $cat_title, $cat_desc, $cat_enable, $uid, $of_cat_sn, $cat_share, $cat_sort, $cat_count]) or Utility::web_error($sql, __FILE__, __LINE__);

    //取得最後新增資料的流水編號
    $cat_sn = $xoopsDB->getInsertId();
    if (empty($cat_sn)) {
        $cat_sn = $the_cat_sn;
    }

    //寫入權限
    Utility::save_perm($catalog, $cat_sn, 'catalog');
    Utility::save_perm($catalog_up, $cat_sn, 'catalog_up');

    get_path_belong($cat_sn, $catalog, $catalog_up, $cat_enable, $cat_share);

    return $cat_sn;
}

//以下目錄屬性相同
function get_path_belong($cat_sn, $tad_uploader, $tad_uploader_up, $cat_enable, $cat_share)
{
    global $xoopsDB;
    $sql    = 'SELECT `cat_sn` FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn`=?';
    $result = Utility::query($sql, 'i', [$cat_sn]) or die($sql);

    while (false !== ($row = $xoopsDB->fetchArray($result))) {
        $sn = $row['cat_sn'];

        $sql2 = 'UPDATE `' . $xoopsDB->prefix('tad_uploader') . '` SET `cat_enable`=?, `cat_share`=? WHERE `cat_sn`=?';
        Utility::query($sql2, 'ssi', [$cat_enable, $cat_share, $sn]) or Utility::web_error($sql2);

        //寫入權限（權限名稱須與 add_tad_uploader()、check_up_power() 一致）
        Utility::save_perm($tad_uploader, $sn, 'catalog');
        Utility::save_perm($tad_uploader_up, $sn, 'catalog_up');
        get_path_belong($sn, $tad_uploader, $tad_uploader_up, $cat_enable, $cat_share);
    }
}

/********************檔案處理******************
 * @param string $real_file_name
 * @param string $cfsn
 * @return string
 */

//取得上傳檔名
function get_file_name($real_file_name = '', $cfsn = '')
{
    $f   = explode('.', $real_file_name);
    $ln  = count($f) - 1;
    $sub = $f[$ln];
    if ($sub === 'php') {
        $real_file_name .= 's';
    }

    $uploadfile = "{$cfsn}_{$real_file_name}";
    //die($uploadfile);
    return $uploadfile;
}

//判別格式圖檔
function file_pic($file)
{
    $extarr = explode('.', $file);
    foreach ($extarr as $val) {
        $ext = mb_strtolower($val);
    }
    if (!file_exists(XOOPS_ROOT_PATH . "/modules/tadtools/images/mimetype/{$ext}.png")) {
        return 'none.png';
    }

    return "{$ext}.png";
}

//以流水號取得某筆檔案資料
function get_file($cfsn = '')
{
    global $xoopsDB;
    if (empty($cfsn)) {
        return;
    }

    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` WHERE `cfsn` =?';
    $result = Utility::query($sql, 'i', [$cfsn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR1);

    $data = $xoopsDB->fetchArray($result);

    return $data;
}

//刪除檔案
function delfile($select_files, $of_cat_sn = '')
{
    global $xoopsDB, $TadUpFiles;
    if (empty($select_files)) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_SELECTED_FILE);
    }
    foreach ($select_files as $cfsn => $cf_name) {
        del_file($cfsn, true, $of_cat_sn);
    }
}

//檢查能否修改／刪除某檔案：需有檔案實際所屬目錄的上傳權限，且為上傳者本人或模組管理員；不符即導回
function chk_file_power($file)
{
    global $xoopsUser;
    $uid = $xoopsUser ? (int) $xoopsUser->uid() : 0;
    if (empty($uid)) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_LOGIN);
    }
    if (!Tools::check_up_power('catalog_up', $file['cat_sn'])) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
    }
    if (empty($_SESSION['tad_upload_adm']) && (int) $file['uid'] !== $uid) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
    }
}

//檢查目標目錄的上傳權限（根目錄僅模組管理員）
function chk_cat_up_power($cat_sn)
{
    if (!Tools::check_up_power('catalog_up', (int) $cat_sn)) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
    }
}

//刪除一個檔案
function del_file($cfsn = '', $del_sql = true, $of_cat_sn = '')
{
    global $xoopsDB, $TadUpFiles, $xoopsUser;
    if (empty($cfsn)) {
        return;
    }

    if ($xoopsUser) {
        $uid = $xoopsUser->uid();
    } else {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_LOGIN);
    }

    $file = get_file($cfsn);
    if (empty($file)) {
        return;
    }

    chk_file_power($file);

    if ($del_sql) {
        $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` WHERE `cfsn`=?';
        Utility::query($sql, 'i', [$cfsn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR7);
    }
    del_tad_uploader_physical($cfsn);
    $TadUpFiles->set_dir('subdir', "/user_{$file['uid']}");
    $TadUpFiles->set_col('cfsn', $cfsn); //若要整個刪除
    //權限已由 chk_file_power() 把關；del_files() 自己比對 files_center.uid／isAdmin，不一致時會留下孤兒紀錄
    $TadUpFiles->del_files('', '', true);
}

//刪除某 cfsn 的實體檔（含縮圖、_info.txt）；須在 del_files() 刪除 files_center 紀錄之前呼叫
//TadUpFiles::del_files() 以 sub_dir 取代 /image、/file 組路徑，且 hash 圖檔只刪縮圖，實體檔會殘留
function del_tad_uploader_physical($cfsn, $files_sn = 0)
{
    global $xoopsDB;
    $sql    = 'SELECT `kind`, `file_name`, `hash_filename`, `sub_dir` FROM `' . $xoopsDB->prefix('tad_uploader_files_center') . "` WHERE `col_name`='cfsn' AND `col_sn`=?";
    $types  = 'i';
    $params = [(int) $cfsn];
    //只刪指定的一筆（替換檔案時保留新上傳的那筆）
    if (!empty($files_sn)) {
        $sql .= ' AND `files_sn`=?';
        $types .= 'i';
        $params[] = (int) $files_sn;
    }
    $result = Utility::query($sql, $types, $params) or Utility::web_error($sql, __FILE__, __LINE__);
    while (list($kind, $file_name, $hash_filename, $sub_dir) = $xoopsDB->fetchRow($result)) {
        $name = '' !== (string) $hash_filename ? (string) $hash_filename : (string) $file_name;
        //路徑來自資料庫，仍防範 ../ 等跳出上傳目錄
        if ('' === $name || strpbrk($name . $sub_dir, "\\\0") !== false || false !== strpos($name, '/') || false !== strpos($sub_dir, '..')) {
            continue;
        }
        $base  = XOOPS_ROOT_PATH . "/uploads/tad_uploader{$sub_dir}";
        $dir   = 'img' === $kind ? "{$base}/image" : "{$base}/file";
        $paths = ["{$dir}/{$name}", $dir . '/' . pathinfo($name, PATHINFO_FILENAME) . '_info.txt'];
        if ('img' === $kind) {
            $paths[] = "{$base}/image/.thumbs/{$name}";
        }
        foreach ($paths as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }
}

//取得某 cfsn 目前所有的 files_center 編號
function get_files_sns_by_cfsn($cfsn)
{
    global $xoopsDB;
    $sql    = 'SELECT `files_sn` FROM `' . $xoopsDB->prefix('tad_uploader_files_center') . "` WHERE `col_name`='cfsn' AND `col_sn`=?";
    $result = Utility::query($sql, 'i', [(int) $cfsn]) or Utility::web_error($sql, __FILE__, __LINE__);
    $sns    = [];
    while (list($files_sn) = $xoopsDB->fetchRow($result)) {
        $sns[] = (int) $files_sn;
    }

    return $sns;
}

//下載檔案
function dlfile($cfsn = '', $name = '')
{
    global $xoopsUser, $xoopsDB, $TadUpFiles;
    if (empty($cfsn)) {
        return;
    }

    $cf = get_tad_uploader_file($cfsn);
    if (empty($cf) || !Tools::check_up_power('catalog', $cf['cat_sn'])) {
        redirect_header('index.php', 3, _MD_TADUP_NO_ACCESS_POWER);
    }
    //停用資料夾內的檔案不提供下載（模組管理員除外）
    if (!Tools::is_cat_enabled($cf['cat_sn']) && empty($_SESSION['tad_upload_adm'])) {
        redirect_header('index.php', 3, _MD_TADUP_NO_ACCESS_POWER);
    }
    if ($xoopsUser) {
        $uid = $xoopsUser->uid();
        add_dl_log($cfsn, $uid);
    }
    //更新人氣值
    update_tad_uploader_file_count($cfsn);

    if (!empty($cf['file_url'])) {
        header("location: {$cf['file_url']}");
        exit;
    } else {
        $sql    = 'SELECT `uid`, `cf_type` FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` WHERE `cfsn` = ?';
        $result = Utility::query($sql, 'i', [$cfsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        list($uid, $cf_type) = $xoopsDB->fetchRow($result);
        $TadUpFiles->set_dir('subdir', "/user_{$uid}");

        $sql    = 'SELECT `files_sn`,`kind` FROM `' . $xoopsDB->prefix('tad_uploader_files_center') . '` WHERE `col_name`="cfsn" AND `col_sn`=?';
        $result = Utility::query($sql, 'i', [$cfsn]) or Utility::web_error($sql, __FILE__, __LINE__);

        list($files_sn, $kind) = $xoopsDB->fetchRow($result);

        $force_arr = ['application/pdf', 'audio/mp3', 'video/mp4'];
        $force     = ($kind == 'img' or in_array($cf_type, $force_arr)) ? true : false;
        $TadUpFiles->add_file_counter($files_sn, true, $force, '', [], [], '', $name);
        // add_file_counter($files_sn = '', $hash = false, $force = false, $path = '', $can_groupid = [], $can_uid = [], $prefix = '', $fn = '')
    }
}

function get_file_by_cfsn($cfsn = '')
{
    global $xoopsDB;
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_uploader_files_center') . '` WHERE `col_name`=? AND `col_sn`=?';
    $result = Utility::query($sql, 'si', ['cfsn', $cfsn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $file = $xoopsDB->fetchArray($result);

    return $file;
}

//下載紀錄
function add_dl_log($cfsn = '', $uid = '')
{
    global $xoopsDB;
    if (empty($cfsn)) {
        return;
    }

    $myip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $xff = trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (false !== filter_var($xff, FILTER_VALIDATE_IP)) {
            $myip = $xff;
        }
    }
    // ponytail: XFF 只驗格式、不驗來源，可被偽造；放在反向代理後再加信任清單
    $myip = substr($myip, 0, 45);

    $now = date('Y-m-d H:i:s');
    $sql = 'INSERT INTO `' . $xoopsDB->prefix('tad_uploader_dl_log') . '` (`uid`, `dl_time`, `from_ip`, `cfsn`) VALUES (?, ?, ?, ?)';
    Utility::query($sql, 'issi', [$uid, $now, $myip, $cfsn]) or redirect_header($_SERVER['PHP_SELF'], 3, 'add log error');
}

//以流水號取得某筆tad_uploader_file資料
function get_tad_uploader_file($cfsn = '')
{
    global $xoopsDB;
    if (empty($cfsn)) {
        return;
    }

    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` WHERE `cfsn` =?';
    $result = Utility::query($sql, 'i', [$cfsn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR2);

    $data = $xoopsDB->fetchArray($result);

    return $data;
}

//更新檔案人氣值
function update_tad_uploader_file_count($cfsn = '')
{
    global $xoopsDB;
    $sql = 'UPDATE `' . $xoopsDB->prefix('tad_uploader_file') . '` SET `cf_count` = `cf_count`+1 WHERE `cfsn`=?';
    Utility::query($sql, 'i', [$cfsn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR6);

    return $cfsn;
}

//更新檔案資料
function update_tad_uploader_file($cfsn = '', $col_name = '', $col_value = '')
{
    global $xoopsDB;

    $allow_col_name = ['cf_desc', 'cat_sn'];
    if (in_array($col_name, $allow_col_name)) {
        $sql = 'UPDATE `' . $xoopsDB->prefix('tad_uploader_file') . '` SET `' . $col_name . '`=? WHERE `cfsn`=?';
        Utility::query($sql, 'si', [$col_value, $cfsn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR6);
    }

    return $cfsn;
}

//刪除目錄
function delete_tad_uploader($cat_sn = '')
{
    global $xoopsDB, $xoopsUser, $xoopsModule;

    $power = Tools::check_up_power('catalog_up', $cat_sn);

    if (!$power) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
    }
    $where = '';
    if ($xoopsUser) {
        $uid   = $xoopsUser->uid();
        $where = !empty($_SESSION['tad_upload_adm']) ? '' : ' and uid=' . (int) $uid;
    } else {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_LOGIN);
    }

    //資料夾（含子孫）仍有檔案就不刪，避免連帶刪掉檔案
    $file_num = get_catfile_num($cat_sn);
    if ($file_num > 0) {
        redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MD_TADUP_CANT_DELETE1, get_subcat_num($cat_sn), $file_num));
    }

    //非管理員：整棵資料夾（含自己）都須為本人建立，否則整個不刪，避免只刪掉一部分（MC-022）
    if ('' !== $where && count_others_cats($cat_sn, (int) $uid) > 0) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_CANT_DELETE_OTHERS);
    }

    //找出所屬資料夾（皆已確認無檔案）
    $sql    = 'SELECT `cat_sn` FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn`=? ' . $where;
    $result = Utility::query($sql, 'i', [$cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR2);

    while (list($sub_cat_sn) = $xoopsDB->fetchRow($result)) {
        delete_tad_uploader($sub_cat_sn);
    }

    //取得某資料夾檔案數
    $get_catfile_num = get_catfile_num($cat_sn);
    //取得某資料夾檔案數
    $get_subcat_num = get_subcat_num($cat_sn);
    $total          = $get_catfile_num + $get_subcat_num;

    if ($total > 0) {
        redirect_header($_SERVER['PHP_SELF'], 3, sprintf(_MD_TADUP_CANT_DELETE1, $get_subcat_num, $get_catfile_num));
    } else {
        //刪掉指定資料夾
        $sql = 'DELETE FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `cat_sn`=? ' . $where;
        Utility::query($sql, 'i', [$cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR8);
        //資料夾確實刪除才一併移除其群組權限
        if (empty(Tools::get_tad_uploader($cat_sn))) {
            xoops_groupperm_deletebymoditem($xoopsModule->getVar('mid'), 'catalog', $cat_sn);
            xoops_groupperm_deletebymoditem($xoopsModule->getVar('mid'), 'catalog_up', $cat_sn);
        }
    }
}

//計算某資料夾（含自己與所有子孫）中不是 $uid 建立的資料夾數
function count_others_cats($cat_sn, $uid)
{
    global $xoopsDB;
    $cat = Tools::get_tad_uploader($cat_sn);
    if (empty($cat)) {
        return 0;
    }
    $total = ((int) $cat['uid'] !== (int) $uid) ? 1 : 0;

    $sql    = 'SELECT `cat_sn` FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn`=?';
    $result = Utility::query($sql, 'i', [(int) $cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR2);
    while (list($sub_cat_sn) = $xoopsDB->fetchRow($result)) {
        $total += count_others_cats($sub_cat_sn, $uid);
    }

    return $total;
}

//取得某資料夾檔案數
function get_catfile_num($cat_sn = 0)
{
    global $xoopsDB;
    if (empty($cat_sn)) {
        return;
    }

    //含所有子孫資料夾的檔案數
    $sql    = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` WHERE `cat_sn`=?';
    $result = Utility::query($sql, 'i', [$cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR2);
    list($total) = $xoopsDB->fetchRow($result);
    $total = (int) $total;

    $sql    = 'SELECT `cat_sn` FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn`=?';
    $result = Utility::query($sql, 'i', [$cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR2);
    while (list($sub_cat_sn) = $xoopsDB->fetchRow($result)) {
        $total += get_catfile_num($sub_cat_sn);
    }

    return $total;
}

//取得某資料夾目錄數
function get_subcat_num($cat_sn = 0)
{
    global $xoopsDB;

    $sql    = 'SELECT COUNT(*) FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `of_cat_sn` =?';
    $result = Utility::query($sql, 'i', [$cat_sn]) or redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_DB_ERROR2);

    list($data) = $xoopsDB->fetchRow($result);

    return $data;
}

//tad_uploader編輯表單
function tad_uploader_cate_form($cat_sn = '')
{
    global $xoopsDB, $xoopsModule, $xoopsTpl;
    require_once XOOPS_ROOT_PATH . '/class/xoopsformloader.php';

    if (!Tools::check_up_power('catalog_up', $cat_sn) and $cat_sn != 0) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MD_TADUP_NO_POWER);
    }

    //抓取預設值
    if (!empty($cat_sn)) {
        $DBV = Tools::get_tad_uploader($cat_sn);
    } else {
        $DBV = [];
    }

    //預設值設定
    $cat_sn      = (!isset($DBV['cat_sn'])) ? $cat_sn : $DBV['cat_sn'];
    $cat_title   = (!isset($DBV['cat_title'])) ? '' : $DBV['cat_title'];
    $cat_desc    = (!isset($DBV['cat_desc'])) ? '' : $DBV['cat_desc'];
    $cat_enable  = (!isset($DBV['cat_enable'])) ? '1' : $DBV['cat_enable'];
    $of_cat_sn   = (!isset($DBV['of_cat_sn'])) ? '' : $DBV['of_cat_sn'];
    $cata_select = get_cata_select([(int) $cat_sn], $of_cat_sn);
    $cat_share   = (!isset($DBV['cat_share'])) ? '1' : $DBV['cat_share'];
    $cat_count   = (!isset($DBV['cat_count'])) ? '' : $DBV['cat_count'];

    $cat_max_sort = get_cat_max_sort();
    $cat_sort     = (!isset($DBV['cat_sort'])) ? $cat_max_sort : $DBV['cat_sort'];

    $mod_id            = $xoopsModule->getVar('mid');
    $modulepermHandler = xoops_getHandler('groupperm');

    $read_group = $modulepermHandler->getGroupIds('catalog', $cat_sn, $mod_id);

    $post_group = $modulepermHandler->getGroupIds('catalog_up', $cat_sn, $mod_id);

    if (empty($read_group)) {
        $read_group = [1, 2, 3];
    }

    if (empty($post_group)) {
        $post_group = [1];
    }

    //可見群組
    $SelectGroup_name = new \XoopsFormSelectGroup('view_group', 'catalog', true, $read_group, 6, true);
    $SelectGroup_name->setExtra("class='form-select' id='view_group'");
    $enable_group = $SelectGroup_name->render();

    //可上傳群組
    $SelectGroup_name = new \XoopsFormSelectGroup('upload_group', 'catalog_up', true, $post_group, 6, true);
    $SelectGroup_name->setExtra("class='form-select' id='upload_group'");
    $enable_upload_group = $SelectGroup_name->render();

    $xoopsTpl->assign('cata_select', $cata_select);
    $xoopsTpl->assign('cat_title', $cat_title);
    //sprintf 不是 Smarty 內建修飾器（Smarty 5 需註冊），標題在 PHP 端組好
    $xoopsTpl->assign('cate_form_title', '' !== (string) $cat_title ? sprintf(_MD_TADUP_ADD_FORM, $cat_title) : '');
    $xoopsTpl->assign('cat_desc', $cat_desc);
    $xoopsTpl->assign('enable_group', $enable_group);
    $xoopsTpl->assign('enable_upload_group', $enable_upload_group);
    $xoopsTpl->assign('cat_sn', $cat_sn);
    $xoopsTpl->assign('cat_count', $cat_count);
    $xoopsTpl->assign('cat_sort', $cat_sort);
    $xoopsTpl->assign('cat_enable', $cat_enable);
    $xoopsTpl->assign('cat_share', $cat_share);
}

if (!function_exists('mime_content_type')) {
    function mime_content_type($filename)
    {
        $mime_types = [
            'txt' => 'text/plain',
            'htm' => 'text/html',
            'html' => 'text/html',
            'php' => 'text/html',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'json' => 'application/json',
            'xml' => 'application/xml',
            'swf' => 'application/x-shockwave-flash',
            'flv' => 'video/x-flv',

            // images
            'png' => 'image/png',
            'jpe' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'jpg' => 'image/jpeg',
            'gif' => 'image/gif',
            'bmp' => 'image/bmp',
            'ico' => 'image/vnd.microsoft.icon',
            'tiff' => 'image/tiff',
            'tif' => 'image/tiff',
            'svg' => 'image/svg+xml',
            'svgz' => 'image/svg+xml',

            // archives
            'zip' => 'application/zip',
            'rar' => 'application/x-rar-compressed',
            'exe' => 'application/x-msdownload',
            'msi' => 'application/x-msdownload',
            'cab' => 'application/vnd.ms-cab-compressed',

            // audio/video
            'mp3' => 'audio/mpeg',
            'qt' => 'video/quicktime',
            'mov' => 'video/quicktime',

            // adobe
            'pdf' => 'application/pdf',
            'psd' => 'image/vnd.adobe.photoshop',
            'ai' => 'application/postscript',
            'eps' => 'application/postscript',
            'ps' => 'application/postscript',

            // ms office
            'doc' => 'application/msword',
            'rtf' => 'application/rtf',
            'xls' => 'application/vnd.ms-excel',
            'ppt' => 'application/vnd.ms-powerpoint',

            // open office
            'odt' => 'application/vnd.oasis.opendocument.text',
            'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        ];

        $ext = mb_strtolower(array_pop(explode('.', $filename)));
        if (array_key_exists($ext, $mime_types)) {
            return $mime_types[$ext];
        } elseif (function_exists('finfo_open')) {
            $finfo    = finfo_open(FILEINFO_MIME);
            $mimetype = finfo_file($finfo, $filename);
            finfo_close($finfo);

            return $mimetype;
        }

        return 'application/octet-stream';
    }
}

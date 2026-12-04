<?php
use Xmf\Request;
use XoopsModules\Tadtools\CategoryHelper;
use XoopsModules\Tadtools\SweetAlert2;
use XoopsModules\Tadtools\Utility;
use XoopsModules\Tadtools\Ztree;
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'tad_uploader_admin.tpl';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$cat_sn = Request::getInt('cat_sn');
$of_cat_sn = Request::getInt('of_cat_sn');
$cfsn = Request::getInt('cfsn');

if (in_array($op, ['add_tad_uploader', 'delete_tad_uploader', 'del_file'], true)) {
    chk_post_token();
}

switch ($op) {
    case 'add_tad_uploader':
        list_tad_uploader_cate_tree($cat_sn);
        //表單沒有 add_to_cat；群組全不勾時 catalog／catalog_up 不會送出（save_perm() 對 [] 與 null 處理相同）
        add_tad_uploader($cat_sn, Request::getText('cat_title', '', 'POST'), Request::getText('cat_desc', '', 'POST'), Request::getString('cat_enable', '1', 'POST'), $of_cat_sn, Request::getInt('add_to_cat', 0, 'POST'), Request::getString('cat_share', 'auto', 'POST'), Request::getInt('cat_sort', 0, 'POST'), Request::getInt('cat_count', 0, 'POST'), Request::getArray('catalog', [], 'POST'), Request::getArray('catalog_up', [], 'POST'), 'admin');
        header('location: ' . $_SERVER['PHP_SELF']);
        exit;

    //刪除資料
    case 'delete_tad_uploader':
        delete_tad_uploader($cat_sn);
        header('location: ' . $_SERVER['PHP_SELF']);
        exit;

    //分類設定
    case 'tad_uploader_cate_form':
        list_tad_uploader_cate_tree($cat_sn);
        tad_uploader_cate_form($cat_sn);
        break;

    case 'del_file':
        del_file($cfsn, true, $of_cat_sn);
        header("location: {$_SERVER['PHP_SELF']}?of_cat_sn={$of_cat_sn}");
        exit;

    default:
        list_tad_uploader_cate_tree($cat_sn);
        list_tad_uploader($cat_sn);
        $op = 'list_tad_uploader';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('now_op', $op);
Utility::token_form();
require_once __DIR__ . '/footer.php';

/*-----------function區--------------*/

//列出所有tad_uploader_cate資料
function list_tad_uploader_cate_tree($def_cat_sn = '')
{
    global $xoopsDB, $xoopsTpl;

    $sql = 'SELECT `cat_sn`, COUNT(*) FROM `' . $xoopsDB->prefix('tad_uploader_file') . '` GROUP BY `cat_sn`';
    $result = Utility::query($sql);

    while (list($cat_sn, $counter) = $xoopsDB->fetchRow($result)) {
        $cate_count[$cat_sn] = $counter;
    }
    $categoryHelper = new CategoryHelper('tad_uploader', 'cat_sn', 'of_cat_sn', 'cat_title');
    $path = $categoryHelper->getCategoryPath($def_cat_sn);

    $data[] = "{ id:0, pId:0, name:'All', url:'main.php', target:'_self', open:true}";

    $sql = 'SELECT `cat_sn`, `of_cat_sn`, `cat_title` FROM `' . $xoopsDB->prefix('tad_uploader') . '` ORDER BY `cat_sort`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    while (list($cat_sn, $of_cat_sn, $cat_title) = $xoopsDB->fetchRow($result)) {
        $font_style = $def_cat_sn == $cat_sn ? ", font:{'background-color':'yellow', 'color':'black'}" : '';
        //$open            = in_array($cat_sn, $path_arr) ? 'true' : 'false';
        $display_counter = empty($cate_count[$cat_sn]) ? '' : " ({$cate_count[$cat_sn]})";
        $js_name = json_encode($cat_title . $display_counter,JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
        $data[] = "{ id:{$cat_sn}, pId:{$of_cat_sn}, name:{$js_name}, url:'main.php?cat_sn={$cat_sn}', open: true ,target:'_self' {$font_style}}";
    }

    $json = implode(",\n", $data);

    $Ztree = new Ztree('news_tree', $json, 'save_drag.php', 'save_sort.php', 'of_cat_sn', 'cat_sn');
    $ztree_code = $Ztree->render();
    //TadTools Ztree 的 onDrop 每個節點各 POST 一次 save_sort.php，節點多或連續拖曳會超過 Protector dos_f5count 被靜默中止；
    //改為每次拖曳只送 save_drag.php 與整批順序的 save_sort.php 兩個請求（須在 zTree 初始化後覆寫）
    $token = $GLOBALS['xoopsSecurity']->createToken();
    $ztree_code .= "<script>
    $(function () {
        var tree = $.fn.zTree.getZTreeObj('news_tree');
        tree.setting.callback.onDrop = function (event, treeId, treeNodes, targetNode, moveType) {
            if (!moveType || !treeNodes || !treeNodes.length) {
                return;
            }
            var ids = $.map(tree.transformToArray(tree.getNodes()), function (n) { return n.id; });
            $.post('save_drag.php', {of_cat_sn: treeNodes[0].pId, cat_sn: treeNodes[0].id, XOOPS_TOKEN_REQUEST: '{$token}'}, function (msg) {
                $('#save_msg').html(msg);
                $.post('save_sort.php', {cat_sn: ids, XOOPS_TOKEN_REQUEST: '{$token}'}, function (msg2) {
                    $('#save_msg').append(' ' + msg2);
                });
            });
        };
    });
    </script>";
    $xoopsTpl->assign('ztree_code', $ztree_code);

    return $data;
}

//列出所有tad_uploader資料
function list_tad_uploader($cat_sn = '')
{
    global $xoopsDB, $xoopsTpl;

    $and = !empty($cat_sn) ? "and a.cat_sn='{$cat_sn}'" : '';
    Utility::get_jquery(true);
    $sql = 'select a.*,b.cat_title from ' . $xoopsDB->prefix('tad_uploader_file') . ' as a left join  ' . $xoopsDB->prefix('tad_uploader') . " as b on a.cat_sn=b.cat_sn where 1 $and order by up_date desc";

    //getPageBar($原sql語法, 每頁顯示幾筆資料, 最多顯示幾個頁數選項);
    $PageBar = Utility::getPageBar($sql, 20, 10);
    $bar = $PageBar['bar'];
    $sql = $PageBar['sql'];
    $total = $PageBar['total'];

    $result = $xoopsDB->query($sql) or Utility::web_error($sql, __FILE__, __LINE__);
    $files = [];
    while (false !== ($all = $xoopsDB->fetchArray($result))) {
        $files[] = $all;
    }
    $cate = get_cate_data($cat_sn);
    $xoopsTpl->assign('files', $files);
    $xoopsTpl->assign('cate', $cate);
    $xoopsTpl->assign('cat_sn', $cat_sn);
    $xoopsTpl->assign('bar', $bar);
    $xoopsTpl->assign('total', $total);

    //刪除改以 POST＋token 送出
    $token       = $GLOBALS['xoopsSecurity']->createToken();
    $SweetAlert  = new SweetAlert2();
    $SweetAlert->setVar('method', 'post');
    $SweetAlert->render('delete_tad_uploader_func', "main.php?op=delete_tad_uploader&XOOPS_TOKEN_REQUEST={$token}&cat_sn=", 'cat_sn');
    $SweetAlert2 = new SweetAlert2();
    $SweetAlert2->setVar('method', 'post');
    $SweetAlert2->render('delete_file_func', "main.php?op=del_file&cat_sn={$cat_sn}&XOOPS_TOKEN_REQUEST={$token}&cfsn=", 'cfsn');

}

//取得所有資料夾列表
function get_cate_data($cat_sn = 0)
{
    global $xoopsDB;

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('tad_uploader') . '` WHERE `cat_sn` =?';
    $result = Utility::query($sql, 'i', [$cat_sn]) or Utility::web_error($sql, __FILE__, __LINE__);

    $data = [];

    list($cat_sn, $cat_title, $cat_desc, $cat_enable, $uid, $of_cat_sn, $cat_share, $cat_sort, $cat_count) = $xoopsDB->fetchRow($result);

    if ($cat_desc) {
        $cat_desc = nl2br(htmlspecialchars((string) $cat_desc, ENT_QUOTES, 'UTF-8'));
    }

    $uid_name = \XoopsUser::getUnameFromId($uid, 1);
    $uid_name = (empty($uid_name)) ? XoopsUser::getUnameFromId($uid, 0) : $uid_name;

    $enable = ('1' == $cat_enable) ? '<i class="fa fa-check-circle" aria-hidden="true"></i>' : '<i class="fa fa-times-circle" aria-hidden="true"></i>';
    $share = ('1' == $cat_share) ? '<i class="fa fa-unlock" aria-hidden="true"></i>' : '<i class="fa fa-lock" aria-hidden="true"></i>';

    $data['cat_sort'] = $cat_sort;
    $data['cat_title'] = $cat_title;
    $data['cat_desc'] = $cat_desc;
    $data['uid_name'] = $uid_name;
    $data['enable'] = $enable;
    $data['share'] = $share;
    $data['cat_count'] = $cat_count;
    $data['count'] = get_catfile_num($cat_sn);
    $data['cat_enable'] = $cat_enable;
    $data['cat_share'] = $cat_share;

    $data['cat_sn'] = $cat_sn;

    return $data;
}

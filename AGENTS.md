# tad_uploader（網路硬碟）開發指引

## 模組概述

- 用途：依資料夾分類上傳、下載與管理檔案的網路硬碟，具群組權限、下載記錄、批次匯入與全站搜尋。
- 命名空間：`XoopsModules\Tad_uploader`（`class/Helper.php`、`class/Tools.php`、`class/Update.php`）。
- 前台入口：`index.php`（列表、下載、刪除、批次工具）、`uploads.php`（上傳、編輯、批次匯入）、`op.php`（切換列表模式）、`save_dir_sort.php`／`save_file_sort.php`（排序 AJAX）；共用函式在 `function.php`、`interface.php`。
- 後台入口：`admin/main.php`（ztree 分類管理）、`admin/power.php`、`admin/ajax_get_permit.php`、`admin/save_drag.php`、`admin/save_sort.php`。
- 安裝／更新：`include/onInstall.php`、`include/onUpdate.php`、`include/onUninstall.php`；搜尋：`include/tad_uploader_search.php`。
- 資料表：`tad_uploader`、`tad_uploader_file`、`tad_uploader_dl_log`、`tad_uploader_files_center`（`sql/mysql.sql`）。
- Session：`$_SESSION['tad_upload_adm']`（`interface.php` 依 `isAdmin()` 設定；`admin/header.php` 直接設 `true`）、`$_SESSION['list_mode']`（`op.php`）。
- 群組權限：`catalog`（瀏覽／下載）、`catalog_up`（上傳／管理），以 `cat_sn` 為 item，檢查走 `Tools::check_up_power()`。
- 上傳目錄：`uploads/tad_uploader/user_{uid}`（一律由 `Tools::tad_files($uid)` 取得 TadFiles，加密檔名；`files_center` 以 `col_name='cfsn'` 對應）；批次匯入暫存 `uploads/tad_uploader_batch/user_{uid}`。

## 上層 XOOPS 開發指引

- 網站層共用規範：`../../CLAUDE.md`（相對於本檔）。已在 context 中就不重讀；否則在修改程式／樣板／資料表或安排測試前先讀。
- 讀不到時明確回報；與本檔規則衝突時先指出，不自行取捨。

## 開工前讀什麼

| 任務主題 | 先讀文件 |
|---|---|
| 版本與更新記錄 | `README`、`xoops_version.php` |
| 資料表異動 | `sql/mysql.sql`、`include/onUpdate.php`、`class/Update.php` |
| 舊版安裝說明 | `docs/install.txt`、`docs/readme.txt` |

## 編碼慣例

- **CSRF**：寫入 op 一律先呼叫 `chk_post_token()`（`function.php`，POST＋`$xoopsSecurity->check()`）；勿改回 TadTools `xoops_security_check()`（其訊息含實體路徑）。表單用 `<{$token_form}>`，刪除用 SweetAlert2 POST 模式；排序 AJAX 用 `check(false)` 不清 token。
- **分類權限繼承**：`add_tad_uploader()` 在有上層分類時沿用上層 `catalog`／`catalog_up`，並呼叫 `get_path_belong()` 同步子孫分類。
- **刪除檔案**：`del_file` 需同時刪 `tad_uploader_file` 紀錄與附件（`Tools::tad_files($uid)->item('cfsn', $cfsn)->deleteAll(force: true)`）；`force` 會略過附件的上傳者檢查，須先由 `chk_file_power()` 把關。替換檔案時，新檔存好才刪舊檔。
- **刪除資料夾**：`delete_tad_uploader()` 確認刪除後以 `xoops_groupperm_deletebymoditem()` 移除 `catalog`／`catalog_up`。
- **批次匯入**：`import()` 第二參數是原始檔名（存 `original_filename`），不可傳路徑；副檔名須過白名單。
- **後台 ztree 排序**：`admin/main.php` 覆寫 TadTools Ztree 的 `onDrop`，每次拖曳只送 `admin/save_drag.php` 與 `admin/save_sort.php`（`cat_sn[]` 整批順序）；勿改回逐節點 POST（會觸發 Protector `dos_f5count`）。

## 邊界

- 高風險入口：`uploads.php`（`insert_/update_tad_uploader`、`import`）、`index.php`（`dlfile`、`del_file`、`batch_*_tools`、`delete_tad_uploader`）、`admin/ajax_get_permit.php`、`admin/save_drag.php`、`admin/save_sort.php`；修改時須同時檢查權限、token 與路徑處理。
- 不讀取或修改 `uploads/tad_uploader*/` 內的使用者檔案。

## 驗證

- 改完 PHP 檔：用 PHP 8.3 與 8.5 各執行一次 `php -l`，應顯示 `No syntax errors detected`。
- 前台：開 `http://localhost/modules/tad_uploader/`，確認資料夾列表、上傳、下載與刪除正常，無 Smarty 錯誤或警告。
- 後台：開 `http://localhost/modules/tad_uploader/admin/main.php`，拖曳分類後重新整理，順序應保留且不被 Protector 擋下。

## 瀏覽網站

需要瀏覽或操作網頁時使用 ego-browser skill。需要登入時記下 TaskSpace ID，呼叫 `handOff()` 後停下（不呼叫 `finish()`），等我回覆「已登入」或「登入完成」再接回同一個 TaskSpace。

## 修補追蹤與交接

若模組根目錄有 `MODULE-CHECK.md`，接手稽核或修補前先讀問題清單與最近一筆紀錄（最新在最上方），再依問題編號核對原始碼及驗證結果。「已修正但未驗證」不等於結案。追蹤檔不是開發指引，也不構成修改授權。

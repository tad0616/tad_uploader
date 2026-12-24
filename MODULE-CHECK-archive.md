# XOOPS 模組修補追蹤（封存）

## 稽核紀錄

### 2026-12-04（續）｜依使用者決定處理 MC-018、MC-020、MC-021，README 開 5.2

- 新發現：無
- 已修正：MC-018（`function.php`）、MC-020、MC-021（`sql/mysql.sql`、`class/Update.php`、`include/onUpdate.php`）；`README` 新增 5.2（尚未釋出），`xoops_version.php` 版本改為 5.2
- 已驗證：全模組 37 個 PHP 檔以 PHP 8.3／8.4／8.5 執行 `php -l` 全部通過；MC-018 以 CLI 抽出函式實測（結果見問題清單）
- 重新開啟：無
- 未執行的驗證與原因：localhost 已切換為其他站台，無法實測模組更新（ALTER 與索引）與前台流程；資料庫無連線設定
- 建議接手順序：切回有安裝本模組的站台 → 執行模組更新並 SHOW COLUMNS／SHOW INDEX 確認 → 查明前台上傳失敗 → 實測 MC-014、MC-016、MC-018、MC-026


### 2026-12-04｜全模組檢查（資安、PHP 8.3～8.5、Smarty、Bootstrap 5、資料表）

- 新發現：MC-014～MC-026
- 已修正：MC-014（`index.php`、`blocks/tad_uploader_block_1.php`、`include/tad_uploader_search.php`、`templates/sub_list_all_data.tpl`、`templates/sub_list_all_data_icon.tpl`、`templates/blocks/tad_uploader_block_1.tpl`）、MC-015（`admin/main.php`）、MC-016（`uploads.php`、`function.php`、`admin/ajax_get_permit.php`）、MC-017（`xoops_version.php`）、MC-026（`templates/op_tad_uploader_cate_form.tpl`、`function.php`）
- 已驗證：全模組 37 個 PHP 檔以 PHP 8.3.36、8.4.27、8.5.12 執行 `php -l`，全部通過。瀏覽器實測（永福國小站）：後台新增資料夾成功；說明 `<b>`、`&`、引號原樣儲存，前台跳脫顯示
- 重新開啟：無
- 未執行的驗證與原因：前台單檔上傳實測時，送出後導回 uploads.php 且沒有新增檔案，原因未查明（一般檔名 audit.txt 也一樣）；之後 localhost 被切換成另一個站台（票選系統，未安裝本模組），無法繼續。MC-014 的下載、MC-016 的上傳與編輯都未實測。資料庫沒有 `mysql.cnf`，未連線、未做 EXPLAIN。未讀：onInstall、onUninstall、admin/menu、language、class/Update.php 全文。xoops-smarty-template-fix 只掃描：除 MC-026 外無其他項目
- 建議接手順序：先查明前台上傳失敗是否為本次修改造成（疑似回歸、未排除；可先備份新版 function.php、uploads.php，用 git checkout 還原原版測一次，再換回新版測一次，比對導向前的訊息）（比對 `git diff function.php uploads.php`）→ 實測 MC-014 下載 → MC-019、MC-018 由使用者決定 → MC-020、MC-021 資料表升級
- 測試資料：永福國小站建立了資料夾「稽核測試資料夾」（cat_sn=1），尚未刪除

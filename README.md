# 管院空間與排課系統

軟體工程學期專案。三個模組共用同一套帳號與同一個 PostgreSQL 資料庫。

**線上網站：** https://software-project-ylbe.onrender.com （免費方案閒置後第一次打開要等約 50 秒；線上的管理員密碼已更換，需要請洽組員）

- 技術：Laravel 13（PHP 8.3）+ PostgreSQL
- 頁面：Blade 樣板 + 純 CSS（`public/css/app.css`），不需要 Node.js 或打包工具
- SQL 檔：[`database/software_project.sql`](database/software_project.sql)（資料表結構＋範例資料，可直接匯入）

目錄：[組員與分工](#組員與分工)｜[專案內容與功能](#專案內容與功能)｜[操作方式](#操作方式)｜[本機安裝](#本機安裝)｜[測試帳號](#本機測試帳號)｜[資料表與 SQL 檔](#資料表與-sql-檔)｜[部署](#部署neon--render)

## 組員與分工

<!-- 繳交前請把所有「【待填】」換成正確資料 -->

| 學號 | 姓名 | GitHub 帳號 | 負責項目 |
|---|---|---|---|
| 【待填】 | 【待填】（Ryan Chung） | [Spinach-45](https://github.com/Spinach-45) | 共用帳號、模組二：空間／物品預約借用、部署 |
| 【待填】 | 【待填】（klar） | [klarcauw](https://github.com/klarcauw) | 模組一：管院空間查詢 |
| 【待填】 | 【待填】（shawn） | [shawn-tsai](https://github.com/shawn-tsai) | 模組三：志願排課 |

各部分的工作內容與主要檔案：

| 部分 | 負責人 | 工作內容 | 主要檔案 |
|---|---|---|---|
| 共用帳號 | Ryan Chung | 註冊、審核、登入登出、角色權限 | `app/Http/Controllers/Auth/`、`Admin/UserController.php`、`app/Http/Middleware/EnsureRole.php` |
| 模組一：管院空間查詢 | klar | 教室查詢、平面圖、360 全景、管理員維護教室資料 | `Spaces/SpaceController.php`、`Admin/RoomController.php`、`resources/views/spaces/` |
| 模組二：空間／物品預約借用 | Ryan Chung | 預約表單、週借用表、衝突檢查、審核與借還 | `Reservations/ReservationController.php`、`Admin/ReservationReviewController.php`、`resources/views/reservations/` |
| 模組三：志願排課 | shawn-tsai | 課程新增修改刪除、週日曆、拖拉調整、衝突清單 | `Courses/CourseController.php`、`Admin/CourseAdminController.php`、`resources/views/courses/` |

## 專案內容與功能

讓師生查詢暨大管院的教室、線上預約借用教室與物品，並讓老師登記想排課的時段，由管理員統一審核與調整。

| 部分 | 誰可以用 | 功能 |
|---|---|---|
| 共用帳號 | 所有人 | 用 Google 註冊（一般使用者／老師，需填電話）、新帳號待審核、管理員審核與調整角色、帳號搜尋、退回要填原因並寄信通知、退回後可重新申請、封鎖帳號、登入登出（連續失敗會暫時鎖定） |
| 模組一：空間查詢 | 不須登入 | B1～5F 樓層平面圖（點房號看教室）、教室列表與篩選、教室照片與設備、360 全景（沒有實景的教室顯示示意圖）、各教室使用情況（含管院課表）；管理員可新增／編輯／刪除教室 |
| 模組二：預約借用 | 登入後 | 預約表單（含物品、月曆選日期）、時段與物品數量衝突檢查（含管院課表、不能預約已過的時段）、取消預約、週借用表、借用紀錄；管理員審核／借出／歸還、設定可借用設備與數量 |
| 模組三：志願排課 | 老師、管理員 | 新增／編輯／刪除自己的課程（選教室與日期時即時顯示當天使用情形）、排課週日曆、檢查管院課表與已通過的預約、和其他老師選到同教室同時段時顯示對方的聯絡資訊；管理員可管理所有課程、拖拉調整時間、查看衝突清單 |

三個模組互相整合的部分：

- 空間查詢 ↔ 借用：教室使用情況頁同時列出預約、排課與管院課表
- 排課 ↔ 借用：預約時檢查是否和已排的課程衝突，排課時檢查已通過的預約，週借用表同時顯示課程
- 三個模組都會讀取管院公開課表（`app/Services/CollegeSchedule.php`），讀不到時放行並提醒

## 操作方式

### 訪客（不須登入）

1. 點上方「空間查詢」，在平面圖切換樓層、點房號，就能看教室的照片、設備與 360 全景。
2. 也可以切換到教室列表，用關鍵字、空間類型、最低容納人數搜尋，或查看各教室某一天的使用情況。

### 註冊與登入

1. 點「註冊」並選擇 Google 帳號，填姓名、電話號碼與身分後送出。
2. 管理員審核通過後就能登入。測試帳號不用註冊，直接在「登入」頁輸入 Email 與密碼。

### 一般使用者：預約教室與物品

1. 登入後點「預約借用」，再點「查看教室週借用狀況」，選教室與週次。
2. 點空白格子，會帶入教室、日期與時段；填用途、勾選要借的物品後按「送出預約」。
3. 在「我的借用紀錄」看審核結果與審核意見。待審核的，或已通過但還沒開始的預約可以取消。

### 老師：登記排課

1. 登入後點「排課」，可以新增、編輯、刪除自己的課程。
2. 在排課週日曆檢視所有課程，點空白格子可直接新增課程。
3. 如果同教室同時段已有其他老師選擇，畫面會顯示對方的姓名、Email 與電話，請自行聯絡協調；仍可先送出。

### 管理員

上方導覽列「管理」後面有五個頁面：

| 頁面 | 操作 |
|---|---|
| 帳號 | 審核新帳號、調整角色、退回（要填原因）、封鎖 |
| 教室 | 新增、編輯、刪除教室，上傳 360 全景 |
| 預約 | 填審核意見後按「通過」或「退件」；領用時按「註記借出」，歸還時按「確認歸還」 |
| 設備 | 設定可借用的設備與總數量 |
| 課程 | 管理所有課程並指派老師、查看時間衝突的課程 |

管理員也可以在「排課」的週日曆用滑鼠拖拉課程，修改日期與時間。

## 本機安裝

需要先安裝 PHP 8.3 以上、Composer、PostgreSQL。

```bash
git clone https://github.com/Spinach-45/software-project.git
cd software-project
composer install
cp .env.example .env
php artisan key:generate
```

在 PostgreSQL 建立資料庫與帳號（和 `.env` 的設定一致，可自行修改）：

```sql
CREATE USER sp WITH PASSWORD 'sp' CREATEDB;
CREATE DATABASE software_project OWNER sp;
```

建立資料表與範例資料，下面兩種方式**擇一**：

```bash
# 方式一：匯入 SQL 檔（資料庫要是空的）
psql -h 127.0.0.1 -U sp -d software_project -v ON_ERROR_STOP=1 -f database/software_project.sql

# 方式二：用 Laravel 建立（會清空原本的資料）
php artisan migrate:fresh --seed
```

啟動網站：

```bash
php artisan storage:link   # 讓管理員上傳的全景照片可以顯示
php artisan serve
```

打開 http://localhost:8000

### 本機測試帳號

上面兩種方式都會建立這些帳號，密碼都是 `password`，只供本機測試：

| Email | 身分 |
|---|---|
| admin@example.com | 管理員 |
| teacher@example.com | 老師（王老師） |
| teacher2@example.com | 老師（李老師） |
| user@example.com | 一般使用者 |
| pending@example.com | 待審核，無法登入 |

### 執行測試

```bash
php artisan test
```

模組二的設計與任務拆解在 [`docs/模組二實作計畫.md`](docs/模組二實作計畫.md)。

## 資料表與 SQL 檔

| 資料表 | 用途 | 使用的模組 |
|---|---|---|
| users | 帳號，`role` = admin / teacher / user，`status` = pending / approved / rejected / blocked | 全部 |
| rooms | 教室：編號、名稱、樓層、類型、容納人數、設備、全景照片、平面圖座標 | 全部 |
| items | 可借用物品：鑰匙、投影筆、筆電… | 模組二 |
| reservations | 預約單：教室、日期、時段、狀態、審核意見、借出與歸還時間 | 模組二 |
| item_reservation | 預約單借了哪些物品、幾個 | 模組二 |
| courses | 課程：老師、希望教室、日期、時段 | 模組三 |

[`database/software_project.sql`](database/software_project.sql) 是由上面的 migration 與 seeder 建立資料庫後，用 `pg_dump` 匯出整理的，內容包含：

- 全部資料表、主鍵、外鍵與索引（另有 `sessions`、`cache`、`jobs` 等 Laravel 系統用的資料表）
- 範例資料：5 個測試帳號、管院教室、可借用物品、預約單與課程。預約與課程的日期會自動落在匯入當週，不含任何真實使用者的資料

要改資料表時，請新增一個 migration（`php artisan make:migration ...`），不要直接改別人的 migration，以免組員的資料庫對不上。

## Git 分支與 PR 規則

老師會看每個人的 commit 紀錄，所以請各自用自己的帳號 commit。

### 分支

| 分支 | 用途 |
|---|---|
| `main` | 可以正常執行的整合版本，**不要直接 push** |
| `feature/module1-space` | 模組一：管院空間查詢 |
| `feature/module2-booking` | 模組二：空間/物品預約借用 |
| `feature/module3-course` | 模組三：志願排課 |

每個人在自己模組的分支上開發。如果想同時做好幾件事，也可以從自己的分支再開小分支，例如 `feature/module2-booking-form`。

### 第一次設定

```bash
git fetch origin
git switch feature/module1-space   # 換成自己的分支
```

### 日常流程

1. 開始工作前，先把最新的 `main` 拉進自己的分支：
   ```bash
   git switch main && git pull
   git switch feature/module1-space
   git merge main
   ```
2. 小步 commit，訊息寫清楚做了什麼，例如「預約表單：加入物品多選」。
3. `git push` 推到自己的分支。
4. 完成一段可以用的功能（例如一個頁面、一個表單）就開 Pull Request 合併到 `main`，不要等到最後才一次合併。
5. PR 至少要有**一位其他組員 review 並 approve** 才能合併。合併前確認 `php artisan test` 會過。
6. 合併後再做一次步驟 1，讓自己的分支跟上 `main`。

### 共用檔案

下面這些檔案大家都會用到，最容易衝突。**要改之前先在群組說一聲**，改完盡快開 PR 合併：

- `database/migrations/`：要改資料表就新增一個 migration，不要改已經存在的 migration
- `database/seeders/`
- `public/css/app.css`
- `resources/views/layouts/`（版面樣板）
- `routes/web.php`
- 共用帳號相關：`app/Http/Controllers/Auth/`、`app/Http/Middleware/`、`app/Models/User.php`

### 遇到衝突

`git merge main` 出現衝突時，打開有衝突的檔案，保留雙方需要的程式碼，刪掉 `<<<<<<<`、`=======`、`>>>>>>>` 標記，再 `git add` 和 `git commit`。不確定別人的程式碼要不要留，就先問寫那段的組員。

## Google 註冊／登入

註冊帳號只能透過 Google。第一次使用要先填電話號碼、選身分（老師或一般使用者），管理員審核通過後才能登入。上面的測試帳號仍可用密碼登入。

需要三個環境變數（在 Render 介面設定，不要寫進 repo）：`GOOGLE_CLIENT_ID`、`GOOGLE_CLIENT_SECRET`、`GOOGLE_REDIRECT_URI`（`https://software-project-ylbe.onrender.com/auth/google/callback`）。

以前用密碼註冊的帳號，第一次用同一個 Email 的 Google 登入時會自動綁定，原本的密碼會失效。

## 部署（Neon + Render）

資料庫放在 [Neon](https://neon.com)，網站放在 [Render](https://render.com)，設定在 `Dockerfile`、`docker/entrypoint.sh`、`render.yaml`。

1. 在 Neon 建立專案，複製連線字串（`postgresql://...?sslmode=require`）。
2. 在 Render 選 **New → Blueprint**，連上這個 GitHub repo，Render 會讀 `render.yaml` 建立網站。
3. 建立時 Render 會要求填 `DB_URL`，貼上 Neon 的連線字串。
4. 每次 `main` 有新的 commit，Render 會自動重新部署。啟動時會自動跑 migration；資料庫裡還沒有帳號時（第一次部署），會自動寫入上面的測試帳號與教室資料。

Render 免費方案閒置 15 分鐘後會休眠，下次打開要等大約一分鐘。

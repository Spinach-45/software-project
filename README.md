# 管院空間與排課系統

軟體工程學期專案。三個模組共用同一套帳號與同一個 PostgreSQL 資料庫。

**線上網站：** https://software-project-ylbe.onrender.com （免費方案閒置後第一次打開要等約 50 秒；線上的管理員密碼已更換，需要請洽組員）

- 技術：Laravel 13（PHP 8.3）+ PostgreSQL
- 頁面：Blade 樣板 + 純 CSS（`public/css/app.css`），不需要 Node.js 或打包工具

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

建立資料表與測試資料，然後啟動：

```bash
php artisan migrate:fresh --seed
php artisan serve
```

打開 http://localhost:8000

### 本機測試帳號（`php artisan migrate:fresh --seed` 建立，密碼都是 `password`）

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

## 分工

| 模組 | 負責人 | 主要檔案 |
|---|---|---|
| 共用：帳號註冊、審核、登入登出 | Ryan Chung | `app/Http/Controllers/Auth/`、`Admin/UserController.php`、`app/Http/Middleware/EnsureRole.php` |
| 模組一：管院空間查詢 | klar | `Spaces/SpaceController.php`、`Admin/RoomController.php`、`resources/views/spaces/` |
| 模組二：空間/物品預約借用 | Ryan Chung | `Reservations/ReservationController.php`、`Admin/ReservationReviewController.php`、`resources/views/reservations/` |
| 模組三：志願排課 | shawn-tsai | `Courses/CourseController.php`、`Admin/CourseAdminController.php`、`resources/views/courses/` |

## 目前進度

| 部分 | 狀態 | 內容 |
|---|---|---|
| 共用帳號 | ✅ 完成 | 用 Google 註冊（一般使用者／老師，需填電話）、新帳號待審核、管理員審核與調整角色、帳號搜尋、退回要填原因並寄信通知、退回後可重新申請、封鎖帳號、登入登出（連續失敗會暫時鎖定） |
| 模組一：空間查詢 | ✅ 完成 | B1～5F 樓層平面圖（點房號看教室）、教室列表與篩選、教室照片與設備、360 全景（沒有實景的教室顯示示意圖）、各教室使用情況（含管院課表）、管理員新增／編輯／刪除教室 |
| 模組二：預約借用 | ✅ 完成 | 預約表單（含物品、月曆選日期）、時段與物品數量衝突檢查（含管院課表、不能預約已過的時段）、取消預約、週借用表、管理員審核／借出／歸還 |
| 模組三：志願排課 | ✅ 完成 | 新增／編輯／刪除課程（選教室與日期時即時顯示當天使用情形）、排課週日曆（管理員可拖拉調整）、管理員課程管理、排課衝突頁、檢查管院課表與已通過的預約 |
| 部署 | ✅ 完成 | Neon（資料庫）+ Render（網站），`main` 更新後自動部署 |

模組二的設計與任務拆解在 [`docs/模組二實作計畫.md`](docs/模組二實作計畫.md)。

## 資料表

| 資料表 | 用途 | 使用的模組 |
|---|---|---|
| users | 帳號，`role` = admin / teacher / user，`status` = pending / approved / rejected / blocked | 全部 |
| rooms | 教室：編號、名稱、樓層、類型、容納人數、設備、全景照片、平面圖座標 | 全部 |
| items | 可借用物品：鑰匙、投影筆、筆電… | 模組二 |
| reservations | 預約單：教室、日期、時段、狀態、審核意見、借出與歸還時間 | 模組二 |
| item_reservation | 預約單借了哪些物品、幾個 | 模組二 |
| courses | 課程：老師、希望教室、日期、時段 | 模組三 |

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

## 模組之間的整合

- 空間查詢 ↔ 借用：教室使用情況頁同時列出預約、排課與管院課表
- 排課 ↔ 借用：預約時檢查是否和已排的課程衝突，排課時檢查已通過的預約，週借用表同時顯示課程
- 三個模組都會讀取管院公開課表（`app/Services/CollegeSchedule.php`），讀不到時放行並提醒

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

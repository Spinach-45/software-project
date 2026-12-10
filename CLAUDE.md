# CLAUDE.md：專案共用筆記

這份檔案是雲端 Claude 專案和本機（PowerShell）Claude Code 共用的記憶。
兩邊開工前都先讀這份，做完重要的事都回來更新這份。

**全部用繁體中文溝通、寫註解、寫 commit 訊息。**

## 專案是什麼

軟體工程期末專案「管院空間與排課系統」，三個人分工，每人負責一個模組，三個模組共用同一套帳號和同一個資料庫。

- 技術：Laravel 13（PHP 8.3）+ PostgreSQL
- 頁面：Blade 樣板 + 純 CSS（`public/css/app.css`），不用 Node.js 或打包工具
- 詳細的安裝方式、資料表、分工表在 `README.md`

## 三個模組與分支

| 模組 | 分支 | 負責人 | 狀態 |
|---|---|---|---|
| 模組一：管院空間查詢 | `feature/module1-space` | klar | ✅ 完成（`main` 上保留 klar 的原版） |
| 模組二：空間/物品預約借用 | `feature/module2-booking` | Ryan Chung | ✅ 完成（預約表單、衝突檢查、週借用表、管理員審核／借出／歸還） |
| 模組三：志願排課 | `feature/module3-course` | （待填） | ⬜ 未開始 |

注意事項：

- 模組一：Ryan 曾經改過模組一（PR #4），後來已在 `main` 撤回（PR #7），`main` 上的模組一是 klar 的原版。`feature/module1-space` 分支上還留有那次修改，不要再把它合回 `main`。
- 三個 feature 分支目前都落後 `main`，要在某個分支上繼續做之前，先把 `main` 合進來（`git merge origin/main`）。
- 還沒做的地方在程式裡標了 `TODO(模組三)` 等字樣，搜尋就找得到。
- 模組二的設計與任務拆解在 `docs/模組二實作計畫.md`。

## 部署

- 網站：Render，https://software-project-ylbe.onrender.com （免費方案閒置後第一次打開要等約 50 秒）
- 資料庫：Neon（PostgreSQL）
- 合併進 `main` 後 Render 會自動部署，所以進 `main` 的東西要先確認過。
- 部署設定在 `Dockerfile`、`render.yaml`、`docker/entrypoint.sh`。
- **不要把任何密碼、API 金鑰、資料庫連線字串寫進 repo**（包含這份檔案）。這些只放在 Render 的環境變數和本機的 `.env`。

## 測試帳號

密碼都是 `password`（只是測試資料，不是真的密碼）：

- `admin@example.com`：管理員
- `teacher@example.com`：老師
- `user@example.com`：一般使用者

完整清單在 `README.md`。

## 工作流程

1. **開工先 `git pull`**，再讀這份 `CLAUDE.md`。
2. 只在自己負責的 feature 分支上改，不要直接改 `main`。
3. 小步 commit，一次一件事，commit 訊息用繁體中文寫清楚做了什麼。
4. 做完推上 GitHub，開 PR 進 `main`，review 過再合併。
5. 本機不跑網站，只改程式碼；要看效果就看 Render 上部署後的網站。

## 更新規則（很重要）

每次完成重要的工作（做完一個功能、改了設計、做了決定、遇到要記住的問題），都要：

1. 更新下面的「目前進度」和「重要決定」。
2. `git commit` 並 `git push`，讓另一邊拉得到。

只記重點，不要貼大段程式碼或對話紀錄。

## 目前進度

- 2026-12-10：共用帳號、模組一、模組二、部署都已完成並在 `main` 上。模組三尚未開始。
- 2026-12-10：整理過 repo（移除沒用的 Vite/Node 檔案，PR #10）。
- 2026-12-10：建立這份 `CLAUDE.md`，工作重心轉到本機 PowerShell 的 Claude Code。

## 重要決定

- `main` 上的模組一保留 klar 原版，Ryan 的模組一修改已撤回。
- 資料庫用 Neon、網站用 Render，`main` 自動部署。
- 本機不跑網站，只改程式碼。

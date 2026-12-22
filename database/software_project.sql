-- 管院空間與排課系統：資料表結構＋範例資料（PostgreSQL）
--
-- 匯入到空的資料庫：
--   psql -h 127.0.0.1 -U sp -d software_project -v ON_ERROR_STOP=1 -f database/software_project.sql
--
-- 內容等同 php artisan migrate:fresh --seed 的結果，兩種方式擇一即可。
-- 測試帳號（密碼都是 password，只供本機測試）：admin@example.com、teacher@example.com、
-- teacher2@example.com、user@example.com、pending@example.com
-- 範例預約與課程的日期會落在匯入當週（以星期一為第一天）。

BEGIN;

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TABLE: cache
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);

--
-- TABLE: cache_locks
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);

--
-- TABLE: courses
--

CREATE TABLE public.courses (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    teacher_id bigint,
    room_id bigint,
    date date NOT NULL,
    start_time time(0) without time zone NOT NULL,
    end_time time(0) without time zone NOT NULL,
    note text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

--
-- SEQUENCE: courses_id_seq
--

CREATE SEQUENCE public.courses_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: courses_id_seq
--

ALTER SEQUENCE public.courses_id_seq OWNED BY public.courses.id;

--
-- TABLE: failed_jobs
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection character varying(255) NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);

--
-- SEQUENCE: failed_jobs_id_seq
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: failed_jobs_id_seq
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;

--
-- TABLE: item_reservation
--

CREATE TABLE public.item_reservation (
    id bigint NOT NULL,
    reservation_id bigint NOT NULL,
    item_id bigint NOT NULL,
    quantity integer DEFAULT 1 NOT NULL
);

--
-- SEQUENCE: item_reservation_id_seq
--

CREATE SEQUENCE public.item_reservation_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: item_reservation_id_seq
--

ALTER SEQUENCE public.item_reservation_id_seq OWNED BY public.item_reservation.id;

--
-- TABLE: items
--

CREATE TABLE public.items (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    quantity integer DEFAULT 1 NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

--
-- SEQUENCE: items_id_seq
--

CREATE SEQUENCE public.items_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: items_id_seq
--

ALTER SEQUENCE public.items_id_seq OWNED BY public.items.id;

--
-- TABLE: job_batches
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);

--
-- TABLE: jobs
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);

--
-- SEQUENCE: jobs_id_seq
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: jobs_id_seq
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;

--
-- TABLE: migrations
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);

--
-- SEQUENCE: migrations_id_seq
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: migrations_id_seq
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;

--
-- TABLE: password_reset_tokens
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);

--
-- TABLE: reservations
--

CREATE TABLE public.reservations (
    id bigint NOT NULL,
    user_id bigint NOT NULL,
    room_id bigint NOT NULL,
    date date NOT NULL,
    start_time time(0) without time zone NOT NULL,
    end_time time(0) without time zone NOT NULL,
    purpose character varying(255),
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    review_note text,
    reviewed_by bigint,
    reviewed_at timestamp(0) without time zone,
    checked_out_at timestamp(0) without time zone,
    returned_at timestamp(0) without time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

--
-- SEQUENCE: reservations_id_seq
--

CREATE SEQUENCE public.reservations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: reservations_id_seq
--

ALTER SEQUENCE public.reservations_id_seq OWNED BY public.reservations.id;

--
-- TABLE: rooms
--

CREATE TABLE public.rooms (
    id bigint NOT NULL,
    code character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    floor character varying(255),
    type character varying(255),
    capacity integer,
    equipment text,
    description text,
    panorama_path character varying(255),
    map_x numeric(5,2),
    map_y numeric(5,2),
    is_reservable boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);

--
-- SEQUENCE: rooms_id_seq
--

CREATE SEQUENCE public.rooms_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: rooms_id_seq
--

ALTER SEQUENCE public.rooms_id_seq OWNED BY public.rooms.id;

--
-- TABLE: sessions
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);

--
-- TABLE: users
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255),
    role character varying(255) DEFAULT 'user'::character varying NOT NULL,
    status character varying(255) DEFAULT 'pending'::character varying NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    google_id character varying(255),
    phone character varying(30),
    rejection_reason character varying(500),
    reapplied_at timestamp(0) without time zone
);

--
-- SEQUENCE: users_id_seq
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;

--
-- SEQUENCE OWNED BY: users_id_seq
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;

--
-- DEFAULT: courses id
--

ALTER TABLE ONLY public.courses ALTER COLUMN id SET DEFAULT nextval('public.courses_id_seq'::regclass);

--
-- DEFAULT: failed_jobs id
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);

--
-- DEFAULT: item_reservation id
--

ALTER TABLE ONLY public.item_reservation ALTER COLUMN id SET DEFAULT nextval('public.item_reservation_id_seq'::regclass);

--
-- DEFAULT: items id
--

ALTER TABLE ONLY public.items ALTER COLUMN id SET DEFAULT nextval('public.items_id_seq'::regclass);

--
-- DEFAULT: jobs id
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);

--
-- DEFAULT: migrations id
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);

--
-- DEFAULT: reservations id
--

ALTER TABLE ONLY public.reservations ALTER COLUMN id SET DEFAULT nextval('public.reservations_id_seq'::regclass);

--
-- DEFAULT: rooms id
--

ALTER TABLE ONLY public.rooms ALTER COLUMN id SET DEFAULT nextval('public.rooms_id_seq'::regclass);

--
-- DEFAULT: users id
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);

--
-- TABLE DATA: cache
--

--
-- TABLE DATA: cache_locks
--

--
-- TABLE DATA: courses
--

INSERT INTO public.courses (id, name, teacher_id, room_id, date, start_time, end_time, note, created_at, updated_at) VALUES (1, '軟體工程', 2, 33, date_trunc('week', CURRENT_DATE)::date + 0, '09:00:00', '12:00:00', NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.courses (id, name, teacher_id, room_id, date, start_time, end_time, note, created_at, updated_at) VALUES (2, '資料庫系統', 2, 31, date_trunc('week', CURRENT_DATE)::date + 3, '14:00:00', '17:00:00', NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.courses (id, name, teacher_id, room_id, date, start_time, end_time, note, created_at, updated_at) VALUES (3, '管理學', 3, 33, date_trunc('week', CURRENT_DATE)::date + 0, '10:00:00', '12:00:00', NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09');

--
-- TABLE DATA: failed_jobs
--

--
-- TABLE DATA: item_reservation
--

INSERT INTO public.item_reservation (id, reservation_id, item_id, quantity) VALUES (1, 1, 1, 1);
INSERT INTO public.item_reservation (id, reservation_id, item_id, quantity) VALUES (2, 1, 2, 1);

--
-- TABLE DATA: items
--

INSERT INTO public.items (id, name, quantity, created_at, updated_at) VALUES (1, '教室鑰匙', 10, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.items (id, name, quantity, created_at, updated_at) VALUES (2, '投影筆', 5, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.items (id, name, quantity, created_at, updated_at) VALUES (3, '筆電', 3, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.items (id, name, quantity, created_at, updated_at) VALUES (4, '延長線', 5, '2026-12-22 15:55:09', '2026-12-22 15:55:09');

--
-- TABLE DATA: job_batches
--

--
-- TABLE DATA: jobs
--

--
-- TABLE DATA: migrations
--

INSERT INTO public.migrations (id, migration, batch) VALUES (1, '0001_01_01_000000_create_users_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (2, '0001_01_01_000001_create_cache_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (3, '0001_01_01_000002_create_jobs_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (4, '2026_11_20_000001_create_rooms_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (5, '2026_11_20_000002_create_reservations_tables', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (6, '2026_11_20_000003_create_courses_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (7, '2026_12_10_000001_add_google_id_to_users_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (8, '2026_12_12_000001_import_college_rooms', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (9, '2026_12_12_000002_rename_rooms_260_427', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (10, '2026_12_12_000003_add_phone_to_users_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (11, '2026_12_12_000004_fill_room_equipment', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (12, '2026_12_12_000005_restore_reservable_rooms', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (13, '2026_12_12_000006_add_rejection_reason_to_users_table', 1);
INSERT INTO public.migrations (id, migration, batch) VALUES (14, '2026_12_13_000001_add_reapplied_at_to_users_table', 1);

--
-- TABLE DATA: password_reset_tokens
--

--
-- TABLE DATA: reservations
--

INSERT INTO public.reservations (id, user_id, room_id, date, start_time, end_time, purpose, status, review_note, reviewed_by, reviewed_at, checked_out_at, returned_at, created_at, updated_at) VALUES (1, 4, 31, date_trunc('week', CURRENT_DATE)::date + 2, '13:00:00', '15:00:00', '社團會議', 'pending', NULL, NULL, NULL, NULL, NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.reservations (id, user_id, room_id, date, start_time, end_time, purpose, status, review_note, reviewed_by, reviewed_at, checked_out_at, returned_at, created_at, updated_at) VALUES (2, 4, 34, date_trunc('week', CURRENT_DATE)::date + 1, '10:00:00', '12:00:00', '專題討論', 'approved', '請準時歸還鑰匙', 1, '2026-12-22 15:55:09', NULL, NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09');

--
-- TABLE DATA: rooms
--

INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (21, 'M441', '研討室 441（資管系）', '4F', '研討室', 10, NULL, NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (23, 'MB13', '前瞻網路與系統管理實驗室、物聯網安全與食安研究室', 'B1', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (24, 'M103', '系統思考與創新實驗室', '1F', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (25, 'M104', '資料分析實驗室', '1F', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (26, 'M106', '人工智慧與物聯網實驗室、人工智慧與智慧型系統實驗室', '1F', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (27, 'M107', '智慧型資訊系統與管理實驗室', '1F', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (28, 'M135', '計算機系統實驗室、電子化企業實驗室', '1F', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (29, 'M136', '資訊科技與組織經濟實驗室', '1F', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (30, 'M304', '知識管理研究中心', '3F', '實驗室', NULL, NULL, NULL, NULL, NULL, NULL, false, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (1, 'MB11', '袁頌西講堂', 'B1', '講堂', 100, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (2, 'MB15', '未來教室', 'B1', '一般教室', 40, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (3, 'M112', '一般教室 112', '1F', '一般教室', 50, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (5, 'M213', '一般教室 213', '2F', '一般教室', 50, '投影機、布幕、無線麥克風、擴大機', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (6, 'M215', '一般教室 215', '2F', '一般教室', 100, '投影機、布幕、資訊講桌、無線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (7, 'M226', '一般教室 226', '2F', '一般教室', 80, '投影機、布幕、資訊講桌、無線麥克風、冷氣', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (8, 'M228', '一般教室 228', '2F', '一般教室', 80, '投影機、布幕、資訊講桌、無線麥克風、冷氣、擴大機', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (10, 'M255', '會議室 255', '2F', '會議室', 30, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (11, 'M260', '會議廳 260', '2F', '會議廳', 120, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (13, 'M312', '一般教室 312', '3F', '一般教室', 40, '白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (14, 'M352', '默契咖啡', '3F', '其他', 40, '咖啡機、冰箱、沙發', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (16, 'M427', '會議室 427', '4F', '會議室', 40, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (17, 'M443', '一般教室 443', '4F', '一般教室', 50, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (18, 'M457', '一般教室 457', '4F', '一般教室', 60, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (19, 'M203', '一般教室 203（資管系）', '2F', '一般教室', 40, '白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (20, 'M204', '一般教室 204（資管系）', '2F', '一般教室', 40, '白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (22, 'M451', '研討室 451（資管系）', '4F', '研討室', 12, '移動式白板、冷氣與電扇、無線網路、投影機、布幕、智慧講桌', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (4, 'M115', '一般教室 115', '1F', '一般教室', 50, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (9, 'M241', '一般教室 241', '2F', '一般教室', 100, '投影機、布幕、資訊講桌、無線麥克風、冷氣', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (12, 'M268', '會議廳 268', '2F', '會議廳', 270, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (15, 'M371', '會議廳 371', '3F', '會議廳', 250, '投影機、投影螢幕、無線網路、白板、冷氣與電扇、有線麥克風', NULL, NULL, NULL, NULL, true, '2026-12-22 15:55:08', '2026-12-22 15:55:08');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (31, 'M101', '一般教室 101', '1F', '一般教室', 60, '投影機、麥克風', NULL, NULL, 20.00, 30.00, true, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (32, 'M102', '一般教室 102', '1F', '一般教室', 60, '投影機、麥克風', NULL, NULL, 40.00, 30.00, true, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (33, 'M201', '電腦教室 201', '2F', '電腦教室', 50, '電腦 50 台、投影機', NULL, NULL, 20.00, 60.00, true, '2026-12-22 15:55:09', '2026-12-22 15:55:09');
INSERT INTO public.rooms (id, code, name, floor, type, capacity, equipment, description, panorama_path, map_x, map_y, is_reservable, created_at, updated_at) VALUES (34, 'M301', '會議室 301', '3F', '會議室', 20, '大型螢幕、視訊設備', NULL, NULL, 60.00, 60.00, true, '2026-12-22 15:55:09', '2026-12-22 15:55:09');

--
-- TABLE DATA: sessions
--

--
-- TABLE DATA: users
--

INSERT INTO public.users (id, name, email, email_verified_at, password, role, status, remember_token, created_at, updated_at, google_id, phone, rejection_reason, reapplied_at) VALUES (1, '管理員', 'admin@example.com', NULL, '$2y$12$QqFlUeTtbCP85k42aI/Z4Omwk1JaEKv2CCvGH3Q0DOz02ehaiZYny', 'admin', 'approved', NULL, '2026-12-22 15:55:08', '2026-12-22 15:55:08', NULL, NULL, NULL, NULL);
INSERT INTO public.users (id, name, email, email_verified_at, password, role, status, remember_token, created_at, updated_at, google_id, phone, rejection_reason, reapplied_at) VALUES (2, '王老師', 'teacher@example.com', NULL, '$2y$12$lzQcqjH4wWSgUHGnQ04WPepVdyhrRO7nSqwMr5bVpsIEfCdu6/JDW', 'teacher', 'approved', NULL, '2026-12-22 15:55:08', '2026-12-22 15:55:08', NULL, NULL, NULL, NULL);
INSERT INTO public.users (id, name, email, email_verified_at, password, role, status, remember_token, created_at, updated_at, google_id, phone, rejection_reason, reapplied_at) VALUES (3, '李老師', 'teacher2@example.com', NULL, '$2y$12$vX844zrS5HbT8tb/QFemdOo8huO.xBd9UB6Zp3wjp/QTThzWazC56', 'teacher', 'approved', NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09', NULL, NULL, NULL, NULL);
INSERT INTO public.users (id, name, email, email_verified_at, password, role, status, remember_token, created_at, updated_at, google_id, phone, rejection_reason, reapplied_at) VALUES (4, '陳同學', 'user@example.com', NULL, '$2y$12$dPE53/LoqlUPAsfAxGsTDOSXy45SrZeORwrWTd/0ncCPsPSOkPMxy', 'user', 'approved', NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09', NULL, NULL, NULL, NULL);
INSERT INTO public.users (id, name, email, email_verified_at, password, role, status, remember_token, created_at, updated_at, google_id, phone, rejection_reason, reapplied_at) VALUES (5, '待審核同學', 'pending@example.com', NULL, '$2y$12$UHSAtuvRMwZ1D0.pnEoFzOq/MGiPk0KOGq.HFqLL18WFzhGFu6lyS', 'user', 'pending', NULL, '2026-12-22 15:55:09', '2026-12-22 15:55:09', NULL, NULL, NULL, NULL);

--
-- SEQUENCE SET: courses_id_seq
--

SELECT pg_catalog.setval('public.courses_id_seq', 3, true);

--
-- SEQUENCE SET: failed_jobs_id_seq
--

SELECT pg_catalog.setval('public.failed_jobs_id_seq', 1, false);

--
-- SEQUENCE SET: item_reservation_id_seq
--

SELECT pg_catalog.setval('public.item_reservation_id_seq', 2, true);

--
-- SEQUENCE SET: items_id_seq
--

SELECT pg_catalog.setval('public.items_id_seq', 4, true);

--
-- SEQUENCE SET: jobs_id_seq
--

SELECT pg_catalog.setval('public.jobs_id_seq', 1, false);

--
-- SEQUENCE SET: migrations_id_seq
--

SELECT pg_catalog.setval('public.migrations_id_seq', 14, true);

--
-- SEQUENCE SET: reservations_id_seq
--

SELECT pg_catalog.setval('public.reservations_id_seq', 2, true);

--
-- SEQUENCE SET: rooms_id_seq
--

SELECT pg_catalog.setval('public.rooms_id_seq', 34, true);

--
-- SEQUENCE SET: users_id_seq
--

SELECT pg_catalog.setval('public.users_id_seq', 5, true);

--
-- CONSTRAINT: cache_locks cache_locks_pkey
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);

--
-- CONSTRAINT: cache cache_pkey
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);

--
-- CONSTRAINT: courses courses_pkey
--

ALTER TABLE ONLY public.courses
    ADD CONSTRAINT courses_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: failed_jobs failed_jobs_pkey
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: failed_jobs failed_jobs_uuid_unique
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);

--
-- CONSTRAINT: item_reservation item_reservation_pkey
--

ALTER TABLE ONLY public.item_reservation
    ADD CONSTRAINT item_reservation_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: items items_pkey
--

ALTER TABLE ONLY public.items
    ADD CONSTRAINT items_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: job_batches job_batches_pkey
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: jobs jobs_pkey
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: migrations migrations_pkey
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: password_reset_tokens password_reset_tokens_pkey
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);

--
-- CONSTRAINT: reservations reservations_pkey
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: rooms rooms_code_unique
--

ALTER TABLE ONLY public.rooms
    ADD CONSTRAINT rooms_code_unique UNIQUE (code);

--
-- CONSTRAINT: rooms rooms_pkey
--

ALTER TABLE ONLY public.rooms
    ADD CONSTRAINT rooms_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: sessions sessions_pkey
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);

--
-- CONSTRAINT: users users_email_unique
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);

--
-- CONSTRAINT: users users_google_id_unique
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_google_id_unique UNIQUE (google_id);

--
-- CONSTRAINT: users users_pkey
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);

--
-- INDEX: cache_expiration_index
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);

--
-- INDEX: cache_locks_expiration_index
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);

--
-- INDEX: failed_jobs_connection_queue_failed_at_index
--

CREATE INDEX failed_jobs_connection_queue_failed_at_index ON public.failed_jobs USING btree (connection, queue, failed_at);

--
-- INDEX: jobs_queue_index
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);

--
-- INDEX: sessions_last_activity_index
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);

--
-- INDEX: sessions_user_id_index
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);

--
-- FK CONSTRAINT: courses courses_room_id_foreign
--

ALTER TABLE ONLY public.courses
    ADD CONSTRAINT courses_room_id_foreign FOREIGN KEY (room_id) REFERENCES public.rooms(id) ON DELETE SET NULL;

--
-- FK CONSTRAINT: courses courses_teacher_id_foreign
--

ALTER TABLE ONLY public.courses
    ADD CONSTRAINT courses_teacher_id_foreign FOREIGN KEY (teacher_id) REFERENCES public.users(id) ON DELETE SET NULL;

--
-- FK CONSTRAINT: item_reservation item_reservation_item_id_foreign
--

ALTER TABLE ONLY public.item_reservation
    ADD CONSTRAINT item_reservation_item_id_foreign FOREIGN KEY (item_id) REFERENCES public.items(id) ON DELETE CASCADE;

--
-- FK CONSTRAINT: item_reservation item_reservation_reservation_id_foreign
--

ALTER TABLE ONLY public.item_reservation
    ADD CONSTRAINT item_reservation_reservation_id_foreign FOREIGN KEY (reservation_id) REFERENCES public.reservations(id) ON DELETE CASCADE;

--
-- FK CONSTRAINT: reservations reservations_reviewed_by_foreign
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_reviewed_by_foreign FOREIGN KEY (reviewed_by) REFERENCES public.users(id) ON DELETE SET NULL;

--
-- FK CONSTRAINT: reservations reservations_room_id_foreign
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_room_id_foreign FOREIGN KEY (room_id) REFERENCES public.rooms(id) ON DELETE CASCADE;

--
-- FK CONSTRAINT: reservations reservations_user_id_foreign
--

ALTER TABLE ONLY public.reservations
    ADD CONSTRAINT reservations_user_id_foreign FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;

COMMIT;

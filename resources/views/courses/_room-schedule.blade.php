{{-- 排課表單：選好教室和日期後，列出這間教室當天的管院課表、借用和其他排課，選的時段撞到就即時提醒 --}}
<section class="room-schedule" id="room-schedule"
         data-url="{{ route('courses.room-schedule') }}"
         data-course="{{ $course->id ?? '' }}"
         aria-live="polite">
    <h2>這間教室當天的使用情形</h2>
    <p class="muted js-rs-hint">選好希望教室和日期後，這裡會顯示管院課表與既有借用。</p>
    <div class="js-rs-alert"></div>
    <ul class="room-schedule-list js-rs-list"></ul>
    <p class="js-rs-foot muted"></p>
</section>

{{-- 送出時若已有其他老師選了同教室同時段，跳出對方的聯絡資訊 --}}
<dialog class="conflict-dialog" id="conflict-dialog" aria-labelledby="conflict-dialog-title">
    <h2 id="conflict-dialog-title">這個時段已有其他老師選擇</h2>
    <div class="js-cd-body"></div>
    <div class="conflict-dialog-actions">
        <button type="button" class="js-cd-back">返回修改</button>
        <button type="button" class="secondary js-cd-submit">仍要送出</button>
    </div>
</dialog>

<script>
(function () {
    var box = document.getElementById('room-schedule');
    var form = box.closest('form');
    var room = form.querySelector('[name=room_id]');
    var date = form.querySelector('[name=date]');
    var start = form.querySelector('[name=start_time]');
    var end = form.querySelector('[name=end_time]');
    var hint = box.querySelector('.js-rs-hint');
    var alertBox = box.querySelector('.js-rs-alert');
    var list = box.querySelector('.js-rs-list');
    var foot = box.querySelector('.js-rs-foot');
    var teacher = form.querySelector('[name=teacher_id]'); // 只有管理員的表單有
    var dialog = document.getElementById('conflict-dialog');
    var data = null;
    var request = 0;

    function el(tag, cls, text) {
        var node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function overlaps(e) {
        return e.start < end.value && start.value < e.end;
    }

    // 選的時段撞到的其他老師課程（同一位老師自己的課沒有 contact）
    function teacherConflicts() {
        if (!data || start.value >= end.value) return [];
        return data.events.filter(function (e) { return e.contact && overlaps(e); });
    }

    function contactList(events) {
        var ul = el('ul', 'conflict-contacts');
        events.forEach(function (e) {
            var li = el('li');
            li.appendChild(el('strong', '', e.contact.name));
            li.appendChild(el('span', 'muted', '（' + e.start + '–' + e.end + '）'));
            var mail = el('a', '', e.contact.email);
            mail.href = 'mailto:' + e.contact.email;
            var line = el('div', '', 'Email：');
            line.appendChild(mail);
            li.appendChild(line);
            line = el('div', '', '電話：' + (e.contact.phone ? '' : '未填寫'));
            if (e.contact.phone) {
                var tel = el('a', '', e.contact.phone);
                tel.href = 'tel:' + e.contact.phone.replace(/[^\d+#]/g, '').replace('#', ',');
                line.appendChild(tel);
            }
            li.appendChild(line);
            ul.appendChild(li);
        });
        return ul;
    }

    // 只重畫衝突標示（改時間時不用重新抓資料）
    function render() {
        list.innerHTML = '';
        alertBox.innerHTML = '';
        foot.innerHTML = '';
        if (!data) return;

        if (data.college_failed) {
            alertBox.appendChild(el('div', 'alert todo', '管院課表暫時讀不到，請自行確認沒有和管院課程衝堂。'));
        }

        var blocking = [], warning = [];
        data.events.forEach(function (e) {
            var hit = start.value < end.value && overlaps(e);
            if (hit) (e.blocking ? blocking : warning).push(e);
            var li = el('li', 'rs-item rs-' + e.kind + (hit ? (e.blocking ? ' rs-conflict' : ' rs-warn') : ''));
            li.appendChild(el('span', 'rs-time', e.start + '–' + e.end));
            li.appendChild(el('span', 'rs-label', e.label));
            li.appendChild(el('span', 'rs-title', e.title));
            list.appendChild(li);
        });

        if (!data.events.length) {
            list.appendChild(el('li', 'muted', data.college_failed ? '沒有找到借用或其他排課。' : '這天整天都沒有管院課程或借用。'));
        }

        var describe = function (e) { return e.label + '「' + e.title + '」（' + e.start + '–' + e.end + '）'; };
        if (blocking.length) {
            alertBox.appendChild(el('div', 'alert error', '選的時段和' + blocking.map(describe).join('、') + '衝突，送出會被擋下，請換時間或教室。'));
        } else if (warning.length) {
            alertBox.appendChild(el('div', 'alert todo', '提醒：選的時段和' + warning.map(describe).join('、') + '重疊。'));
        } else if (start.value < end.value) {
            alertBox.appendChild(el('div', 'alert success', '選的時段（' + start.value + '–' + end.value + '）沒有和管院課表或已通過的借用衝突。'));
        }

        var others = teacherConflicts();
        if (others.length) {
            var notice = el('div', 'alert todo');
            notice.appendChild(el('div', '', '已有其他老師選了這個時段，請先自行聯絡對方協調：'));
            notice.appendChild(contactList(others));
            alertBox.appendChild(notice);
        }

        if (data.week_url) {
            var link = el('a', '', '查看這間教室整週的借用週表');
            link.href = data.week_url;
            link.target = '_blank';
            foot.appendChild(link);
        }
    }

    function load() {
        data = null;
        if (!room.value || !date.value) {
            hint.textContent = '選好希望教室和日期後，這裡會顯示管院課表與既有借用。';
            render();
            return;
        }
        hint.textContent = '讀取中…';
        var id = ++request;
        var params = new URLSearchParams({ room_id: room.value, date: date.value });
        if (box.dataset.course) params.set('course', box.dataset.course);
        if (teacher && teacher.value) params.set('teacher', teacher.value);

        fetch(box.dataset.url + '?' + params, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw r; return r.json(); })
            .then(function (json) {
                if (id !== request) return;
                data = json;
                hint.textContent = json.room + '，' + date.value;
                render();
            })
            .catch(function () {
                if (id !== request) return;
                hint.textContent = '讀不到這間教室的使用情形，請稍後再試。';
                render();
            });
    }

    room.addEventListener('change', load);
    date.addEventListener('change', load);
    start.addEventListener('change', render);
    end.addEventListener('change', render);
    if (teacher) teacher.addEventListener('change', load);

    form.addEventListener('submit', function (event) {
        var others = teacherConflicts();
        // 撞到管院課表或借用時伺服器會擋下，不用先問
        var blocked = data && data.events.some(function (e) { return e.blocking && overlaps(e); });
        if (!others.length || blocked || !dialog.showModal) return;
        event.preventDefault();
        var body = dialog.querySelector('.js-cd-body');
        body.innerHTML = '';
        body.appendChild(el('p', '', data.room + '，' + date.value + ' ' + start.value + '–' + end.value + ' 已經有以下老師選擇，請自行聯絡對方協調：'));
        body.appendChild(contactList(others));
        body.appendChild(el('p', 'muted', '志願可以重疊，仍可先送出再協調。'));
        dialog.showModal();
    });
    dialog.querySelector('.js-cd-back').addEventListener('click', function () { dialog.close(); });
    dialog.querySelector('.js-cd-submit').addEventListener('click', function () {
        dialog.close();
        form.submit(); // 不會再觸發 submit 事件
    });
    load();
})();
</script>

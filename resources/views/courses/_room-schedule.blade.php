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
    load();
})();
</script>

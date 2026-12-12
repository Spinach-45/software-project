{{-- 空間查詢的分頁：$active 是 map、list 或 usage --}}
<style>
    .space-tabs { display: flex; gap: 8px; border-bottom: 2px solid var(--border); margin-bottom: 20px; }
    .space-tabs a { padding: 8px 18px; font-weight: 600; color: var(--text); border-bottom: 3px solid transparent; margin-bottom: -2px; }
    .space-tabs a:hover { color: var(--primary); text-decoration: none; }
    .space-tabs a.active { color: var(--primary-dark); border-bottom-color: var(--primary); }
</style>
<nav class="space-tabs">
    <a href="{{ route('spaces.index') }}" @class(['active' => $active === 'map'])>樓層平面圖</a>
    <a href="{{ route('spaces.index', ['view' => 'list']) }}" @class(['active' => $active === 'list'])>教室列表</a>
    <a href="{{ route('spaces.usage') }}" @class(['active' => $active === 'usage'])>使用情況</a>
</nav>

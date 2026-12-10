{{-- Shell controls of the top bar: panels, shortcuts help, theme. --}}
<div class="flex items-center">
    <button type="button" class="tr-icon-btn" @click="togglePanel('left')" :aria-pressed="!leftCollapsed" :title="leftCollapsed ? t.panel_show_left : t.panel_hide_left" :aria-label="leftCollapsed ? t.panel_show_left : t.panel_hide_left">
        <svg class="size-4" aria-hidden="true"><use href="#tr-i-panel-left"/></svg>
    </button>
    <button type="button" class="tr-icon-btn" @click="togglePanel('right')" :aria-pressed="!rightCollapsed" :title="rightCollapsed ? t.panel_show_right : t.panel_hide_right" :aria-label="rightCollapsed ? t.panel_show_right : t.panel_hide_right">
        <svg class="size-4" aria-hidden="true"><use href="#tr-i-panel-right"/></svg>
    </button>
    <button type="button" class="tr-icon-btn" @click="shortcutsOpen = true" :title="t.shortcuts + ' (?)'" :aria-label="t.shortcuts">
        <svg class="size-4" aria-hidden="true"><use href="#tr-i-keyboard"/></svg>
    </button>
    <button type="button" class="tr-icon-btn" @click="toggleTheme()" :title="darkTheme ? t.theme_light : t.theme_dark" :aria-label="darkTheme ? t.theme_light : t.theme_dark">
        <svg class="size-4" aria-hidden="true"><use :href="darkTheme ? '#tr-i-sun' : '#tr-i-moon'"/></svg>
    </button>
</div>

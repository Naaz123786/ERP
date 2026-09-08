<?php
/**
 * action_menu_fn.php — Shared action menu PHP function.
 * 
 * Uses strict CSS Grid and unique 'sw-' classes to guarantee the
 * icon and text are perfectly side-by-side, ignoring ALL global theme CSS.
 */
function actionMenu(
    int    $id,
    string $module,
    string $editUrl,
    string $printUrl      = '',
    string $duplicateUrl  = '',
    string $deleteUrl     = ''
): string {
    static $stylesInjected = false;
    $styleBlock = '';
    
    // Inject the CSS only once per page
    if (!$stylesInjected) {
        $styleBlock = '<style>
            .sw-wrap { position: relative; display: inline-block; }
            .sw-trigger { background: none; border: none; font-size: 20px; font-weight: bold; color: #8792a2; cursor: pointer; padding: 4px 10px; }
            .sw-dropdown {
                display: none; position: fixed; background: #fff; border: 1px solid #e2e8f0;
                border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); z-index: 999999 !important;
                min-width: 160px; overflow: hidden; padding: 8px 0;
            }
            .sw-dropdown.open { display: block; }
            
            /* UNBREAKABLE CSS GRID - FORCES 2 COLUMNS (Icon | Text) */
            .sw-dropdown .sw-menu-item {
                display: grid !important;
                grid-template-columns: 24px 1fr !important;
                align-items: center !important;
                gap: 8px !important;
                width: 100% !important;
                text-align: left !important;
                padding: 10px 18px !important;
                background: transparent !important;
                border: none !important;
                cursor: pointer !important;
                box-sizing: border-box !important;
                text-decoration: none !important;
                margin: 0 !important;
            }
            .sw-dropdown .sw-menu-item:hover { background: #f8fafc !important; }
            
            .sw-dropdown .sw-icon {
                display: flex !important;
                align-items: center !important;
                justify-content: flex-start !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .sw-dropdown .sw-icon i {
                font-size: 18px !important;
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                line-height: 1 !important;
            }
            
            .sw-dropdown .sw-text {
                font-size: 13.5px !important;
                font-weight: 500 !important;
                color: #333 !important;
                font-family: inherit !important;
                margin: 0 !important;
                padding: 0 !important;
                line-height: 1 !important;
                white-space: nowrap !important;
                text-align: left !important;
                display: block !important;
            }
            
            .sw-dropdown .sw-delete { border-top: 1px solid #f1f5f9 !important; margin-top: 4px !important; padding-top: 14px !important; }
            .sw-dropdown .sw-delete .sw-text, .sw-dropdown .sw-delete .sw-icon i { color: #ef4444 !important; }
        </style>
        <script>
            function swToggleAction(e, id) {
                e.stopPropagation();
                e.preventDefault();
                document.querySelectorAll(".sw-dropdown").forEach(b => { if(b.id !== id) b.classList.remove("open"); });
                const menu = document.getElementById(id);
                if(!menu) return;
                const rect = e.target.getBoundingClientRect();
                menu.style.top = (rect.bottom + 4) + "px";
                menu.style.right = (window.innerWidth - rect.right) + "px";
                menu.style.left = "auto";
                menu.classList.toggle("open");
            }
            document.addEventListener("click", () => {
                document.querySelectorAll(".sw-dropdown").forEach(b => b.classList.remove("open"));
            });
            window.addEventListener("scroll", () => {
                document.querySelectorAll(".sw-dropdown").forEach(b => b.classList.remove("open"));
            }, true);
        </script>';
        $stylesInjected = true;
    }

    $ddId = "sw-dd-{$module}-{$id}";
    $edit = htmlspecialchars($editUrl);
    
    // Resolve Delete URL properly
    $delLink = $deleteUrl ? htmlspecialchars($deleteUrl) : "delete_{$module}.php?id={$id}";

    $printMenuItem = '';
    if ($printUrl) {
        $p = htmlspecialchars($printUrl);
        $printMenuItem = "
        <div class='sw-menu-item' onclick=\"event.stopPropagation(); window.open('{$p}', '_blank');\">
            <span class='sw-icon'><i class='ph ph-eye' style='color: #8b5cf6;'></i></span>
            <span class='sw-text'>Preview</span>
        </div>";
    }

    $dupMenuItem = '';
    if ($duplicateUrl) {
        $d = htmlspecialchars($duplicateUrl);
        $dupMenuItem = "
        <div class='sw-menu-item' onclick=\"event.stopPropagation(); window.location.href='{$d}';\">
            <span class='sw-icon'><i class='ph ph-copy' style='color: #f59e0b;'></i></span>
            <span class='sw-text'>Duplicate</span>
        </div>";
    }

    return <<<HTML
{$styleBlock}
<div style="display:flex;align-items:center;justify-content:flex-end;white-space:nowrap;" onclick="event.stopPropagation()">
    <div class="sw-wrap" onclick="event.stopPropagation()">
        <button type="button" class="sw-trigger" onclick="swToggleAction(event, '{$ddId}')">⋮</button>
        <div class="sw-dropdown" id="{$ddId}" onclick="event.stopPropagation()">
            <div class="sw-menu-item" onclick="event.stopPropagation(); window.location.href='{$edit}';">
                <span class="sw-icon"><i class="ph ph-note-pencil" style="color: #3b82f6;"></i></span>
                <span class="sw-text">View / Edit</span>
            </div>
            {$dupMenuItem}
            {$printMenuItem}
            <div class="sw-menu-item sw-delete" onclick="event.stopPropagation(); if(confirm('Are you sure you want to delete this record?')) window.location.href='{$delLink}';">
                <span class="sw-icon"><i class="ph ph-trash"></i></span>
                <span class="sw-text">Delete</span>
            </div>
        </div>
    </div>
</div>
HTML;
}
?>
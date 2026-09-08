<?php
/**
 * action_menu_fn.php — PHP helper function only
 * Include this at the TOP of every list page (before any HTML output)
 */

if (!function_exists('svg_icon_am')) {
    function svg_icon_am($name, $size=16, $color='currentColor') {
        $icons = [
            'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
            'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
            'share'   => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
            'copy'    => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
            'refresh' => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
            'package' => '<line x1="16.5" y1="9.4" x2="7.5" y2="4.21"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
            'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        ];
        $path = $icons[$name] ?? '';
        // min-width is the secret ingredient for flawless alignment!
        return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:20px;">'.$path.'</svg>';
    }
}

if (!function_exists('actionMenu')) {
    function actionMenu(int $id, string $module = 'record', string $editUrl = '', string $printUrl = '', string $duplicateUrl = '', string $deleteUrl = '', string $phoneNo = '', float $totalAmount = 0.0, string $invoiceNumber = ''): string
    {
        $opts = [];

        if ($editUrl !== '') {
            $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>" . svg_icon_am('edit', 16, '#3b82f6') . "<span>View / Edit</span></a>";
        }

        // Print
        if ($printUrl) {
            $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($printUrl) . "' target='_blank' onclick='event.stopPropagation()'>" . svg_icon_am('print', 16, '#10b981') . "<span>Print</span></a>";
        }

        // WhatsApp Share (Only shows up for Sales)
        if ($module === 'sale') {
            $phoneJs = json_encode($phoneNo);
            $invJs = json_encode($invoiceNumber);
            $amtJs = json_encode($totalAmount);
            
            $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); if(typeof shareInvoiceWhatsApp === \"function\") { shareInvoiceWhatsApp({$phoneJs}, {$invJs}, {$amtJs}); } else { alert(\"Share function not loaded on this page.\"); }'>" . svg_icon_am('share', 16, '#16a34a') . "<span>Share</span></a>";
        }

        // Duplicate or Convert
        if ($duplicateUrl !== '') {
            $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($duplicateUrl) . "' onclick='event.stopPropagation()'>" . svg_icon_am('copy', 16, '#64748b') . "<span>Duplicate</span></a>";
        } else {
            switch ($module) {
                case 'sale':
                    $opts[] = "<a class='am-item am-safe-item' href='sale_invoice_new.php?duplicate={$id}' onclick='event.stopPropagation()'>" . svg_icon_am('copy', 16, '#64748b') . "<span>Duplicate</span></a>";
                    break;
                case 'estimate':
                    $opts[] = "<a class='am-item am-safe-item' href='sale_invoice_new.php?from_estimate={$id}' onclick='event.stopPropagation()'>" . svg_icon_am('refresh', 16, '#8b5cf6') . "<span>Convert to Sale</span></a>";
                    break;
                case 'proforma':
                    $opts[] = "<a class='am-item am-safe-item' href='sale_invoice_new.php?from_proforma={$id}' onclick='event.stopPropagation()'>" . svg_icon_am('refresh', 16, '#8b5cf6') . "<span>Convert to Sale</span></a>";
                    break;
                case 'sale_order':
                    $opts[] = "<a class='am-item am-safe-item' href='delivery_challan_new.php?from_order={$id}' onclick='event.stopPropagation()'>" . svg_icon_am('package', 16, '#f59e0b') . "<span>Make Delivery Challan</span></a>";
                    break;
            }
        }

        // Divider
        $opts[] = "<div class='am-divider'></div>";

        // Delete (Always red, always at the bottom)
        $deleteModuleArg = $deleteUrl !== '' ? $deleteUrl : $module;
        $opts[] = "<button class='am-item am-safe-item am-delete' onclick=\"event.stopPropagation();confirmDelete({$id},'" . htmlspecialchars($deleteModuleArg, ENT_QUOTES) . "')\" style='color:#ef4444;'>" . svg_icon_am('trash', 16, '#ef4444') . "<span>Delete</span></button>";

        $items = implode("\n", $opts);
        
        // Sanitize module for safe use inside an HTML id="" attribute
        $safeModule = preg_replace('/[^a-zA-Z0-9_-]/', '', $module) ?: 'record';
        $ddId = 'am-dd-' . $safeModule . '-' . $id;

        return <<<HTML
<div class="am-wrap" onclick="event.stopPropagation()">
    <button class="am-trigger" data-target="{$ddId}" onclick="event.stopPropagation();toggleMenu(this)" title="More actions" style="background:none; border:none; color:#64748b; cursor:pointer; font-size:22px; font-weight:700; padding:2px 8px; border-radius:6px;">⋮</button>
    <div class="am-dropdown" id="{$ddId}">
        {$items}
    </div>
</div>
HTML;
    }
}
?>
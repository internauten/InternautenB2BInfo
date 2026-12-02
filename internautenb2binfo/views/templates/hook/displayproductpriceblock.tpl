{*
 * Renders the group message or the original selling price and margin in the product price block.
 * Copyright (c) 2026 die.internauten.ch GmbH
 * License: MIT
 *}
{if isset($group_message) && $group_message}
    <div class="group-price-text alert alert-info" style="margin-top: 10px;">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor" style="vertical-align: middle;" role="img" aria-label="{l s='Special pricing for your group extended' mod='internautenb2binfo'}"><title>{l s='Special pricing for your group extended' mod='internautenb2binfo'}</title><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z"/></svg>
        <span>{$group_message nofilter}</span>
    </div>
{/if}

{if isset($regular_price) && $regular_price}
    <br>
    <strong>{l s='Regular price:' mod='internautenb2binfo'} {$regular_price}</strong>
    {if isset($price_diff) && $price_diff}
        <br>
        <span>{l s='Your margin:' mod='internautenb2binfo'} {$price_diff}</span>
    {/if}
{/if}
{if isset($stock_show) && $stock_show}
    <div class="b2binfo-stock mt-2">
        <strong>{l s='Stock:' mod='internautenb2binfo'}</strong>
        {if isset($stock_quantity) && $stock_quantity !== null}
            {$stock_quantity|intval}
        {elseif $stock_available}
            {l s='In stock' mod='internautenb2binfo'}
        {else}
            {l s='Out of stock' mod='internautenb2binfo'}
        {/if}
    </div>
{/if}
